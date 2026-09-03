<?php

namespace App\Jobs;

use App\Mail\LumoraWelcomeLeadRecoveryMail;
use App\Repositories\Interfaces\LumoraEmailLogRepositoryInterface;
use App\Support\StripeCustomerLookup;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Stripe\Stripe;
use Stripe\Subscription;

/**
 * Диспатчится (с задержкой) из PinSubscribeService::addEmailLumora()
 * сразу после того, как email лида зафиксирован в флоу lumora.example.
 * К моменту выполнения, если лид так и не оформил активную/триальную
 * Stripe-подписку (например, закрыл страницу оплаты), отправляем шаблон
 * "Welcome Email Lead Recovery" — задача ClickUp 869e9nrca.
 */
class SendLumoraLeadRecoveryEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public string $email, public ?string $name = null) {}

    public function handle(LumoraEmailLogRepositoryInterface $lumoraEmailLogRepository): void
    {
        if (! $lumoraEmailLogRepository->claim($this->email, 'lead_recovery')) {
            return;
        }

        if ($this->hasPaidOrTrialingSubscription()) {
            $lumoraEmailLogRepository->release($this->email, 'lead_recovery');

            return;
        }

        try {
            // `??`, а не прямое обращение: джобы, поставленные в очередь (с
            // задержкой в 1 час) до появления $name у этого класса,
            // сериализованы без него — при десериализации типизированное
            // свойство остаётся неинициализированным, и прямое чтение
            // бросает исключение. `??` работает по семантике isset() и
            // этого не делает.
            Mail::to($this->email)->send(new LumoraWelcomeLeadRecoveryMail($this->name ?? null));
        } catch (\Throwable $e) {
            // \Throwable, а не \Exception — необработанная \Error (вроде
            // той, что только что случилась из-за неинициализированного
            // свойства) оставила бы этот claim зависшим навсегда, поскольку
            // больше ничто его не освобождает после того, как уникальный
            // индекс уже выставлен.
            Log::channel('notification')->debug('lumora_lead_recovery_email_error'.PHP_EOL.$e->getMessage());
            $lumoraEmailLogRepository->release($this->email, 'lead_recovery');

            return;
        }

        Log::channel('notification')->debug('lumora_lead_recovery_email_sent'.PHP_EOL.$this->email);
    }

    private function hasPaidOrTrialingSubscription(): bool
    {
        Stripe::setApiKey(config('services.stripe.secret'));

        $customer = StripeCustomerLookup::findByEmail($this->email);
        if (! $customer) {
            return false;
        }

        $subscriptions = Subscription::all([
            'customer' => $customer->id,
            'limit' => 10,
        ]);

        foreach ($subscriptions->data as $subscription) {
            if (in_array($subscription->status, ['active', 'trialing', 'past_due'], true)) {
                return true;
            }
        }

        return false;
    }
}
