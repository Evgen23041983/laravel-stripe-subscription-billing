<?php

namespace App\Services\sub;

use App\Jobs\insertEventJob;
use App\Repositories\Interfaces\BlackListRepositoryInterface;
use App\Repositories\Interfaces\ClickIdRepositoryInterface;
use App\Repositories\Interfaces\DeliveryChargeSMSRepositoryInterface;
use App\Repositories\Interfaces\PartnerHashRepositoryInterface;
use App\Repositories\Interfaces\ServiceRepositoryInterface;
use App\Repositories\Interfaces\SessionClickIdRepositoryInterface;
use App\Repositories\Interfaces\UserFlagRepositoryInterface;
use App\Services\Interfaces\CheckDataServiceInterface;
use App\Services\MainService;
use Illuminate\Http\JsonResponse;
use Stripe\Customer;
use Stripe\Invoice;
use Stripe\Stripe;
use Stripe\Subscription;

/**
 * Class CheckDataService
 */
class CheckDataService extends MainService implements CheckDataServiceInterface
{
    private UserFlagRepositoryInterface $userFlagRepository;

    private ServiceRepositoryInterface $serviceRepository;

    private BlackListRepositoryInterface $blackListRepository;

    private ClickIdRepositoryInterface $clickIdRepository;

    private SessionClickIdRepositoryInterface $sessionClickIdRepository;

    private PartnerHashRepositoryInterface $partnerHashRepository;

    private DeliveryChargeSMSRepositoryInterface $deliveryChargeSMSRepository;

    public function __construct(
        UserFlagRepositoryInterface $userFlagRepository,
        ServiceRepositoryInterface $serviceRepository,
        BlackListRepositoryInterface $blackListRepository,
        ClickIdRepositoryInterface $clickIdRepository,
        SessionClickIdRepositoryInterface $sessionClickIdRepository,
        PartnerHashRepositoryInterface $partnerHashRepository,
        DeliveryChargeSMSRepositoryInterface $deliveryChargeSMSRepository
    ) {
        parent::__construct();
        $this->userFlagRepository = $userFlagRepository;
        $this->serviceRepository = $serviceRepository;
        $this->blackListRepository = $blackListRepository;
        $this->clickIdRepository = $clickIdRepository;
        $this->sessionClickIdRepository = $sessionClickIdRepository;
        $this->partnerHashRepository = $partnerHashRepository;
        $this->deliveryChargeSMSRepository = $deliveryChargeSMSRepository;
    }

    /**
     * Checks whether the given email has an active/trialing Stripe
     * subscription, used to grant/deny access to paid content on Lumora,
     * and returns billing/trial/card details for the customer's most
     * recent subscription (whatever its status) alongside the legacy
     * code/text/message fields.
     */
    public function checkEmailSubscription($request): bool|string
    {
        // getLatestSubscriptionDetails()/getLandingData() require a string —
        // $request->input('email') can come back as an array (e.g. a caller
        // sending email[]=...), which would otherwise TypeError uncaught.
        // Same class of bug as getLumoraEmail() — see that fix's comment.
        $email = $request->input('email');
        $email = is_string($email) ? $email : '';
        $this->saveLog('input data', 'user_flag', $request->all());

        $subscription = $this->getLatestSubscriptionDetails($email);
        $isActive = $subscription && in_array($subscription['status'], ['active', 'trialing'], true);
        $smsStatus = $this->getSmsUnsubscribeStatus($email);

        $payload = [
            'code' => $isActive ? 200 : 401,
            'text' => $isActive ? 'OK' : null,
            'message' => $isActive ? null : 'User is not subscribed',
            'subscription' => $subscription,
            'landingData' => $this->getLandingData($email),
            'isUnsubscribed' => $smsStatus['isUnsubscribed'] ?? null,
            'unsubscriptionTime' => $smsStatus['unsubscriptionTime'] ?? null,
        ];

        $this->saveLog('code', 'user_flag', json_encode(['code' => $payload['code']]));

        return json_encode(array_filter($payload, fn ($value) => $value !== null));
    }

    /**
     * Данные, которые пришли с лендинга партнёрской сети при регистрации
     * (см. PinSubscribeService::addEmailLumora) — берём ВСЕ записи
     * session_click_ids для этого email (лид мог вводить email несколько
     * раз, под разными partner hash'ами), последняя по времени задаёт
     * clickId/service/name/etc., а design собирается по hash'ам всех
     * найденных строк. Не зависит от наличия Stripe-подписки — лид мог
     * зарегистрироваться и так и не дойти до оплаты.
     */
    private function getLandingData(string $email): ?array
    {
        $rows = $this->sessionClickIdRepository->getAllByEmail($email);
        if (! $rows) {
            return null;
        }

        $latest = $rows[0];

        return [
            'clickId' => $latest['click_id'] ?? null,
            'service' => $latest['service'] ?? null,
            'name' => $latest['name'] ?? null,
            'userIp' => $latest['user_ip'] ?? null,
            'registeredAt' => $latest['time'] ?? null,
            'registrationStatus' => $latest['description'] ?? null,
            'total' => $latest['total'] ?? null,
            'design' => $this->getDesignsForRows($rows),
        ];
    }

    /**
     * "Раздел Readings" + подразделы для этого лида — на деле lp_url
     * партнёров, под чьими hash'ами лид регистрировался (hash пишется
     * напрямую в session_click_ids.hash, см.
     * PinSubscribeService::addEmailLumora), вместе с total (sub4) той
     * же строки. Один email может быть привязан к нескольким hash'ам
     * (повторные вводы email на разных заходах) — поэтому одна запись на
     * каждую строку session_click_ids, без схлопывания повторов lp_url,
     * порядок — от новых к старым. Если hash не резолвится — строка
     * пропускается; если строк не было вовсе — пустой массив.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array{lpUrl: string, total: mixed}>
     */
    private function getDesignsForRows(array $rows): array
    {
        $designs = [];
        foreach ($rows as $row) {
            $hash = $row['hash'] ?? null;
            if (! $hash) {
                continue;
            }

            $partnerHash = $this->partnerHashRepository->findActiveHash($hash);
            $lpUrl = $partnerHash['lpUrl'] ?? null;
            if ($lpUrl) {
                $designs[] = [
                    'lpUrl' => $lpUrl,
                    'total' => $row['total'] ?? null,
                ];
            }
        }

        return $designs;
    }

    /**
     * is_unsubscribed/unsubscription_time — не из Stripe, а из
     * delivery_charge_smses_sbs (msisdn = email в этом флоу), той же
     * таблицы, куда PinSubscribeService::sendCloseSubscriptionRequest и
     * ReportService::handleStripeSubscriptionDeleted пишут через
     * updateIsUnsubscribedMsisdn(). Берём последнюю по id строку — лид мог
     * подписаться/отписаться несколько раз.
     */
    private function getSmsUnsubscribeStatus(string $email): ?array
    {
        $row = $this->deliveryChargeSMSRepository->findLatestByMsisdn($email);
        if (! $row) {
            return null;
        }

        return [
            'isUnsubscribed' => (bool) $row['is_unsubscribed'],
            'unsubscriptionTime' => $row['unsubscription_time'],
        ];
    }

    /**
     * Забирает данные по биллингу/триалу/карте для самой последней подписки
     * клиента (в любом статусе), плюс сумму, реально списанную с него за
     * всё время по всем оплаченным инвойсам.
     */
    private function getLatestSubscriptionDetails(string $email): ?array
    {
        Stripe::setApiKey(config('services.stripe.secret'));

        $customer = Customer::all(['email' => $email, 'limit' => 1])->first();
        if (! $customer) {
            return null;
        }

        // Stripe в списке по умолчанию исключает отменённые подписки, пока
        // явно не указать status = 'all' — без этого checkEmail становился
        // бы пустым (никаких subscribedAt/canceledAt/totalChargedAmount и
        // т.д.) в тот же момент, как подписку отменили, хотя как раз самая
        // последняя подписка (отменённая или нет) и нужна, чтобы ответить
        // на вопрос "когда оформил / когда отписался".
        $subscriptions = Subscription::all([
            'customer' => $customer->id,
            'status' => 'all',
            'limit' => 100,
            'expand' => ['data.default_payment_method', 'data.latest_invoice'],
        ]);

        // Stripe сортирует список по дате создания, самые новые первыми —
        // но "самая новая" подписка не значит "самая важная". Ищем в три
        // захода, по приоритету:
        //
        // 1) active/trialing — подписка прямо сейчас платит/в триале.
        //
        // 2) canceled/past_due — подписки с оплатой, которую потом отменили.
        //    Важно для subscribedAt: доступ на стороне Lumora после
        //    отписки даётся ещё N дней именно от даты ОПЛАЧЕННОЙ подписки,
        //    а не от даты, когда юзер просто зашёл на оплату ещё раз и не
        //    завершил её. Subscription не может попасть в canceled/past_due
        //    без успешной первой оплаты — неподтверждённая (incomplete)
        //    подписка при отмене становится incomplete_expired, а не
        //    canceled (проверено эмпирически: Subscription::cancel() на
        //    unconfirmed-подписке даёт именно incomplete_expired). Поэтому
        //    canceled/past_due — надёжный маркер "тут реально платили".
        //
        // 3) иначе — просто самая свежая по любому статусу (нужно, чтобы
        //    видеть детали заброшенной попытки, если оплаты не было вообще
        //    ни разу — см. реальный кейс dev@novacore.example).
        $subscription = null;
        foreach ($subscriptions->data as $candidate) {
            if (in_array($candidate->status, ['active', 'trialing'], true)) {
                $subscription = $candidate;
                break;
            }
        }
        if (! $subscription) {
            foreach ($subscriptions->data as $candidate) {
                if (in_array($candidate->status, ['canceled', 'past_due'], true)) {
                    $subscription = $candidate;
                    break;
                }
            }
        }
        $subscription ??= $subscriptions->data[0] ?? null;

        if (! $subscription) {
            return null;
        }

        $card = $subscription->default_payment_method->card ?? null;
        $subscriptionItem = $subscription->items->data[0] ?? null;
        $latestInvoice = $subscription->latest_invoice ?? null;
        $trialEnd = $subscription->trial_end;
        $isTrialing = $subscription->status === 'trialing';

        return [
            'status' => $subscription->status,
            'subscribedAt' => $subscription->created ? date('Y-m-d H:i:s', $subscription->created) : null,
            'isTrial' => $isTrialing,
            'trialEndsAt' => $trialEnd ? date('Y-m-d H:i:s', $trialEnd) : null,
            'trialSecondsLeft' => ($isTrialing && $trialEnd) ? max(0, $trialEnd - time()) : 0,
            'nextChargeAt' => $subscriptionItem?->current_period_end
                ? date('Y-m-d H:i:s', $subscriptionItem->current_period_end)
                : null,
            'cardBrand' => $card->brand ?? null,
            'cardLast4' => $card->last4 ?? null,
            'totalChargedAmount' => $this->getTotalAmountPaid($customer->id),
            'currentSubscriptionChargedAmount' => $this->getTotalAmountPaid($customer->id, $subscription->id),
            'cancelAtPeriodEnd' => (bool) $subscription->cancel_at_period_end,
            'canceledAt' => $subscription->canceled_at ? date('Y-m-d H:i:s', $subscription->canceled_at) : null,
            'endedAt' => $subscription->ended_at ? date('Y-m-d H:i:s', $subscription->ended_at) : null,
            'lastInvoiceStatus' => $latestInvoice->status ?? null,
            'paymentAttemptCount' => $latestInvoice->attempt_count ?? null,
            'nextPaymentAttemptAt' => $latestInvoice?->next_payment_attempt
                ? date('Y-m-d H:i:s', $latestInvoice->next_payment_attempt)
                : null,
        ];
    }

    /**
     * Суммирует amount_paid (в базовой единице валюты, т.е. в долларах) по
     * всем оплаченным инвойсам клиента — за всё время по всем его подпискам
     * (lifetime), либо только по одной, если передан $subscriptionId
     * (нужно, чтобы показать сумму именно текущей/последней подписки
     * отдельно от lifetime-суммы, так как клиент мог оформлять подписку
     * несколько раз). Готового паттерна для агрегации по инвойсам в этом
     * коде не было, поэтому здесь ручная постраничная выборка.
     */
    private function getTotalAmountPaid(string $customerId, ?string $subscriptionId = null): float
    {
        Stripe::setApiKey(config('services.stripe.secret'));

        $total = 0;
        $startingAfter = null;

        do {
            $params = ['customer' => $customerId, 'status' => 'paid', 'limit' => 100];
            if ($subscriptionId !== null) {
                $params['subscription'] = $subscriptionId;
            }
            if ($startingAfter) {
                $params['starting_after'] = $startingAfter;
            }

            $invoices = Invoice::all($params);
            foreach ($invoices->data as $invoice) {
                $total += $invoice->amount_paid ?? 0;
            }

            $startingAfter = $invoices->has_more ? end($invoices->data)->id : null;
        } while ($startingAfter);

        return $total / 100;
    }

    public function checkUniqueId($request)
    {
        if (empty($request['uniqueid'])) {
            return response()->json(['code' => 400, 'text' => 'The uniqueid field is required.'], 400);
        }
        $userFlag = $this->userFlagRepository->getUserFlagData($request['uniqueid']);

        $this->saveLog('input UNIQUE _ID', 'user_flag', ['ALL' => $request->all(), 'userFlag' => $userFlag]);

        if ($userFlag) {

            $this->userFlagRepository->updateUserFlag($userFlag['id']);

            if ($userFlag['is_active'] == 1) {
                return response()->json(['code' => 200, 'text' => 'OK']);
            } else {
                return response()->json(['code' => 401, 'text' => 'Unauthorized'], 401);
            }
        } else {
            return response()->json(['code' => 400, 'text' => 'Error uniqueid '.$request['uniqueid']], 400);
        }
    }

    public function addBlackList($request): JsonResponse
    {
        $this->blackListRepository->addBlackList($request['number']);

        return response()->json(['code' => 200, 'text' => 'OK']);
    }

    public function updateClickButton($request): JsonResponse
    {
        if (isset($request->clickId)) {
            $clickId = $request->clickId;
            $this->clickIdRepository->updateClickButton($clickId);

            return response()->json(['response' => 'ok', 'code' => 200, 'message' => 'Correct data']);
        } elseif (isset($request->partnerClickId)) {
            $clickId = $request->partnerClickId;
            $this->clickIdRepository->updateClickButtonApi($clickId);

            return response()->json(['response' => 'ok', 'code' => 200, 'message' => 'Correct data']);
        } else {
            return response()->json(['response' => 'ok', 'code' => 500, 'message' => 'Correct data']);
        }
    }

    public function blockNumber($request): JsonResponse
    {
        $this->saveLog('input', 'blocked', $request);
        $isUserBlocked['is_blocked'] = '';
        $isContentBlocked = '';
        $otUserId = '';
        $subUserId = '';
        $number = $request['number'];
        if (substr($number, 0, 2) === '00') {
            $number = substr($number, 2);
        }
        $this->saveLog('input', 'blocked', $number);
        if ($number && isset($request['is_user_active']) !== null && $request['type_sub'] == 'onetime') {
            $isUserBlocked = $this->blackListRepository->blockNumber($number, $request['is_user_active'], 'onetime');
        }

        if ($number && isset($request['is_user_active']) !== null && $request['type_sub'] == 'subscription') {
            $isUserBlocked = $this->blackListRepository->blockNumber($number, $request['is_user_active'], 'subscription');
        }

        if ($number && isset($request['is_content_allowed']) !== null && $request['type_sub'] == 'onetime') {

            $otUserId = $this->userFlagRepository->getUserFlagIdOt($number, $request['serviceName']);

            if ($otUserId) {
                $isContentBlocked = $this->userFlagRepository->updateUserFlagNoActive($otUserId, $request['is_content_allowed']);
            }

        }

        if ($number && isset($request['is_content_allowed']) !== null && $request['type_sub'] == 'subscription') {
            $subUserId = $this->userFlagRepository->getUserFlagIdSub($number, $request['serviceName']);

            if ($subUserId) {
                $isContentBlocked = $this->userFlagRepository->updateUserFlagNoActive($subUserId, $request['is_content_allowed']);
            }
        }

        return response()->json(['status' => 200, 'is_user_active' => $isUserBlocked['is_blocked'], 'is_content_allowed' => $isContentBlocked]);
    }

    public function insertEvents($request)
    {
        insertEventJob::dispatchAfterResponse([
            'pub_id' => $request->input('pub_id'),
            'partner_id' => $request->input('partner_id'),
            'event_type' => $request->input('event_type'),
            'company' => $request->input('company'),
            'os' => $request->input('os') ?? 'unknown',
        ]);

        return response()->json(['status' => 200, 'code' => 'SUCCESS']);
    }
}
