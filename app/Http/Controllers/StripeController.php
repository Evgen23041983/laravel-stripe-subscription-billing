<?php

namespace App\Http\Controllers;

use App\Jobs\SendLumoraLeadRecoveryEmailJob;
use App\Traits\LogsTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Stripe\Checkout\Session;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Stripe;
use Stripe\Webhook;

class StripeController extends Controller
{
    use LogsTrait;
    /**
     * Receives email from landing page, saves to delivery_charge_smses_sbs,
     * creates Stripe Checkout Session and returns its URL.
     */
    public function register(Request $request): JsonResponse
    {
        $request->validate(['email' => 'required|email|max:255']);

        $email   = $request->input('email');
        $clickid = $request->input('clickid') ?: Str::random(16);
        $userip  = $request->input('userip', $request->ip());
        $now     = now()->format('Y-m-d H:i:s');

        DB::table('delivery_charge_smses_sbs')->insert([
            'msisdn'             => $email,
            'session_id'         => $clickid,
            'id_service'         => 0,
            'id_command'         => 0,
            'message_id'         => 0,
            'content'            => 'Stripe subscription',
            'id_operator_code'   => 0,
            'id_user_flag'       => 0,
            'subscription_time'  => $now,
            'last_send_sms_time' => $now,
        ]);

        Stripe::setApiKey(config('services.stripe.secret'));

        $session = Session::create([
            'customer_email'       => $email,
            'payment_method_types' => ['card'],
            'line_items'           => [[
                'price'    => config('services.stripe.price_id'),
                'quantity' => 1,
            ]],
            'mode'        => 'subscription',
            'success_url' => config('services.stripe.success_url') . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url'  => config('services.stripe.cancel_url'),
            'metadata'    => [
                'clickid' => $clickid,
                'userip'  => $userip,
            ],
        ]);

        $this->saveLog('stripe_register', 'stripeSubscribe', [
            'email'        => $email,
            'clickid'      => $clickid,
            'checkout_url' => $session->url,
        ]);

        // Тот же reminder-механизм, что и в Воронке 1
        // (PinSubscribeService::addEmailLumora) — этой Checkout Session
        // здесь нет event'а "юзер закрыл страницу", поэтому просто ставим
        // джобу отложенно; SendLumoraLeadRecoveryEmailJob сама
        // проверяет hasPaidOrTrialingSubscription() и ничего не шлёт, если
        // юзер к этому моменту уже оплатил. Имени тут нет (эта страница его
        // не собирает) — джоба и письмо уже умеют фолбэкаться на email.
        SendLumoraLeadRecoveryEmailJob::dispatch($email)->delay(now()->addMinutes(10));

        return response()->json([
            'status'       => 'success',
            'checkout_url' => $session->url,
        ]);
    }

    /**
     * Handles Stripe webhook events.
     * Route must be excluded from CSRF — api.php routes are already exempt.
     */
    public function webhook(Request $request): JsonResponse
    {
        $payload   = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');
        $secret    = config('services.stripe.webhook_secret');

        try {
            $event = Webhook::constructEvent($payload, $sigHeader, $secret);
        } catch (SignatureVerificationException $e) {
            $this->saveLog('webhook_signature_error', 'stripeSubscribe', $e->getMessage());
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        $this->saveLog('webhook_event', 'stripeSubscribe', ['type' => $event->type]);

        if ($event->type === 'checkout.session.completed') {
            $session = $event->data->object;
            $email   = $session->customer_email;
            $clickid = $session->metadata->clickid ?? null;

            DB::table('delivery_charge_smses_sbs')
                ->where('msisdn', $email)
                ->whereNull('unsubscription_time')
                ->update(['is_unsubscribed' => 0]);

            $this->saveLog('checkout_completed', 'stripeSubscribe', [
                'email'      => $email,
                'clickid'    => $clickid,
                'session_id' => $session->id,
            ]);

            // TODO: Mail::to($email)->send(new WelcomeMail($session));
        }

        if ($event->type === 'customer.subscription.deleted') {
            $subscription = $event->data->object;
            $customerId   = $subscription->customer;

            $this->saveLog('subscription_cancelled', 'stripeSubscribe', [
                'customer_id' => $customerId,
            ]);
        }

        return response()->json(['status' => 'ok']);
    }
}
