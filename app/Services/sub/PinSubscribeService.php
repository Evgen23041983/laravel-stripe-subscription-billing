<?php

namespace App\Services\sub;

use App\Enums\StatusEnum;
use App\Jobs\SendLumoraLeadRecoveryEmailJob;
use App\Repositories\Interfaces\BlackListRepositoryInterface;
use App\Repositories\Interfaces\ClickIdRepositoryInterface;
use App\Repositories\Interfaces\DeliveryChargeSMSRepositoryInterface;
use App\Repositories\Interfaces\DeliveryMessageSMSRepositoryInterface;
use App\Repositories\Interfaces\LumoraDisputeEventRepositoryInterface;
use App\Repositories\Interfaces\PartnerHashRepositoryInterface;
use App\Repositories\Interfaces\PartnerRepositoryInterface;
use App\Repositories\Interfaces\ServiceRepositoryInterface;
use App\Repositories\Interfaces\SessionClickIdRepositoryInterface;
use App\Repositories\Interfaces\TestNumbersRepositoryInterface;
use App\Services\LumoraCancellationMailer;
use App\Services\Interfaces\ClickIdServiceInterface;
use App\Services\Interfaces\sub_interfaces\PinSubscribeServiceInterface;
use App\Services\MainService;
use App\Support\LumoraSubscription;
use App\Support\StripeCustomerLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Stripe\Customer;
use Stripe\Stripe;
use Stripe\Subscription;

class PinSubscribeService extends MainService implements PinSubscribeServiceInterface
{
    public function __construct(
        private readonly ServiceRepositoryInterface $serviceRepository,
        private readonly DeliveryChargeSMSRepositoryInterface $deliveryChargeSMSRepository,
        private readonly SessionClickIdRepositoryInterface $sessionClickIdRepository,
        private readonly ClickIdRepositoryInterface $clickIdRepository,
        private readonly TestNumbersRepositoryInterface $testNumbersRepository,
        private readonly DeliveryMessageSMSRepositoryInterface $deliveryMessageSMSRepository,
        private readonly BlackListRepositoryInterface $blackListRepository,
        private readonly LumoraCancellationMailer $lumoraCancellationMailer,
        private readonly LumoraDisputeEventRepositoryInterface $lumoraDisputeEventRepository,
        private readonly PartnerHashRepositoryInterface $partnerHashRepository,
        private readonly ClickIdServiceInterface $clickIdService,
        private readonly PartnerRepositoryInterface $partnerRepository,
    ) {
        parent::__construct();
    }

    /**
     * Создаёт Stripe-подписку в статусе `default_incomplete` и возвращает
     * client_secret её первого инвойса, чтобы лендинг мог собрать данные
     * карты прямо на странице через Stripe Elements (Payment Element),
     * без редиректа на Stripe-hosted Checkout.
     *
     * В текущей версии Stripe API (2026-05-27.dahlia) invoice.payment_intent
     * больше не отдаётся — client_secret теперь лежит в
     * invoice.confirmation_secret (по сути это тот же client_secret
     * PaymentIntent, так что stripe.confirmPayment() на фронте не меняется).
     *
     * clickid/userip/service кладутся в metadata подписки — в этом флоу нет
     * Checkout Session (а значит и client_reference_id), поэтому
     * ReportService::handleStripeInvoiceFirstPayment читает clickid именно
     * оттуда.
     *
     * $plan ('trial' | 'premium') определяет, какой Stripe Payment Link
     * повторяет этот код и на какую цену: 'trial' — recurring-цена
     * services.stripe.price_id с trial_period_days и разовым
     * add_invoice_item на services.stripe.price_id_trial, который
     * списывается сразу же первым инвойсом, а recurring-цена начинает
     * тарифицироваться по окончании триала. Это Variant B ($5 нед1 →
     * $20/мес, trial_period_days=7) — после QA-тестирования на дешёвом
     * Variant C ($2 1-день триал → $6/нед) переключили обратно, как и
     * планировалось. 'premium' — обычная подписка без триала на
     * services.stripe.price_id_premium — Variant A, $20/мес.
     */
    private function createStripeSubscription(string $email, string $clickId, ?string $userIp, string $service, ?string $name = null, string $plan = 'premium'): string
    {
        Stripe::setApiKey(config('services.stripe.secret'));

        $metadata = $this->filterNulls([
            'clickid' => $clickId,
            'userip' => $userIp,
            'service' => $service,
            'plan' => $plan,
        ]);

        // $name приходит из необязательного поля "имя" на аффилиатском
        // лендинге (см. addEmailLumora) — сохраняем его на Customer, а
        // не только в metadata этой подписки, чтобы оно было доступно позже
        // для любого письма Lumora этому клиенту (week-trial, отписка)
        // через обычный Customer::retrieve(), а не только для этой регистрации.
        $customer = StripeCustomerLookup::findByEmail($email);
        if ($customer) {
            // Тот же лид мог зайти в воронку повторно под другим/новым
            // именем (например, впервые указал его только сейчас) — не
            // обновляем лишний раз, если имя не пришло или совпадает.
            if ($name && $customer->name !== $name) {
                $customer = Customer::update($customer->id, ['name' => $name]);
            }
        } else {
            $customer = Customer::create($this->filterNulls(['email' => $email, 'name' => $name]));
        }

        // 'trial' и 'premium' — разные recurring-цены (services.stripe.price_id
        // / price_id_premium). 'trial' — Variant B, $20/мес после $5 нед1.
        // 'premium' — постоянно Variant A, без триала, $20/мес.
        $priceId = $plan === 'premium'
            ? config('services.stripe.price_id_premium')
            : config('services.stripe.price_id');

        // getLumoraEmail() может вызываться несколько раз для одного и
        // того же email (обновление страницы, двойной клик, повтор запроса
        // с фронта) до того, как юзер вообще оплатит. Без этой проверки
        // каждый вызов создавал бы новую default_incomplete Subscription +
        // Invoice, оставляя в Stripe висящие incomplete-подписки и отдавая
        // странице каждый раз новый clientSecret. Вместо этого переиспользуем
        // уже существующую incomplete-подписку на этот же price и план, чтобы
        // повторные вызовы были идемпотентны. Сверяем ещё и plan из
        // metadata — price теперь и так разный между 'trial'/'premium', но
        // держим обе проверки на случай, если когда-нибудь они снова
        // совпадут.
        $existingSubscriptions = Subscription::all([
            'customer' => $customer->id,
            'status' => 'incomplete',
            'expand' => ['data.latest_invoice.confirmation_secret'],
            'limit' => 10,
        ]);

        foreach ($existingSubscriptions->data as $existingSubscription) {
            $existingPriceId = $existingSubscription->items->data[0]->price->id ?? null;
            $existingPlan = $existingSubscription->metadata->plan ?? 'premium';
            if ($existingPriceId === $priceId && $existingPlan === $plan) {
                return $existingSubscription->latest_invoice->confirmation_secret->client_secret;
            }
        }

        $subscriptionParams = [
            'customer' => $customer->id,
            'items' => [[
                'price' => $priceId,
            ]],
            'payment_behavior' => 'default_incomplete',
            'payment_settings' => ['save_default_payment_method' => 'on_subscription'],
            'expand' => ['latest_invoice.confirmation_secret'],
            'metadata' => $metadata,
        ];

        if ($plan === 'trial') {
            $subscriptionParams['trial_period_days'] = config('services.stripe.trial_period_days');
            $subscriptionParams['add_invoice_items'] = [[
                'price' => config('services.stripe.price_id_trial'),
            ]];
        }

        $subscription = Subscription::create($subscriptionParams);

        // Вторая точка dispute evidence audit trail: подписка реально
        // заведена в Stripe (ещё не оплачена — payment_behavior
        // default_incomplete). Логируем только на свежем создании, не на
        // early-return переиспользования выше, чтобы не плодить дубли
        // события на каждый повторный вызов getLumoraEmail().
        try {
            $this->lumoraDisputeEventRepository->logEvent([
                'email' => $email,
                'event_type' => 'subscription_created',
                'stripe_customer_id' => $customer->id,
                'stripe_subscription_id' => $subscription->id,
                'ip' => $userIp,
                'payload' => array_filter([
                    'clickid' => $clickId,
                    'plan' => $plan,
                ], fn ($value) => $value !== null && $value !== ''),
            ]);
        } catch (\Throwable $e) {
            $this->logThrowable('createStripeSubscription', $e);
        }

        return $subscription->latest_invoice->confirmation_secret->client_secret;
    }

    /**
     * Шаг 1 флоу lumora.example: записываем email привязанным к click_id,
     * который лендинг уже отслеживает, и отдаём redirect-URL с sha256(email)
     * вместо самого адреса. Никакого обращения к Stripe здесь ещё нет — это
     * отложено до getLumoraEmail(), которая срабатывает, когда юзер
     * нажимает кнопку на странице оплаты lumora.
     */
    public function addEmailLumora(Request $request): JsonResponse
    {
        $this->saveLog('input addEmailLumora', 'smsAuthorize', json_encode(
            $request->all()
        ));
        $service = $request->input('service', 'lumora');
        $hash = $request->input('hash');
        // is_string() guard, not a direct read — $request->input('email')
        // can come back as an array (e.g. email[]=...), which would
        // otherwise reach createSessionClickId() as a raw array, fail the
        // insert with an uncaught-shaped QueryException, and leak that
        // exception's raw SQL/bindings into statusText via the catch below.
        // Same class of bug as checkEmailSubscription()/getLumoraEmail().
        $email = $request->input('email');
        $email = is_string($email) ? $email : '';
        $userIp = $request->input('ip');
        $os = $request->input('os');
        $sub1 = $request->input('sub1');
        $sub2 = $request->input('sub2');
        $sub3 = $request->input('sub3');
        $sub4 = $request->input('sub4');
        // Реальное имя лида приходит в sub2, не в sub3 (тема) и не в
        // отдельном поле 'name' — оба варианта были непроверенными
        // предположениями, опровергнутыми реальным трафиком Шарка
        // (ClickUp doc правки не отражал точный маппинг под капотом):
        // {"sub1":"<affiliateClickId>","sub2":"daria","sub3":"personal_dark",...}.
        // sub2 при этом всё равно передаётся в registerClick() как есть —
        // тот же самый параметр служит и трекингом, и именем.
        $name = $sub2;
        // Тема ЛП (light/dark) приходить не отдельным полем, а зашита в
        // sub3 — формат "personal_dark" / "compab_dark" / "personal_light"
        // (ClickUp doc "Lumora - Flow", kg9tf-54932). sub3 при этом
        // всё равно передаётся в registerClick() как есть (полное
        // значение, для трекинга) — вытаскивается только тема для
        // redirectUrl, последний сегмент шляху (.../dark/), не
        // query-параметр.
        $theme = $this->extractThemeFromSub3($sub3);

        $hashData = $this->resolveHash($hash);
        if (! $hashData) {
            return $this->errorResponse(StatusEnum::ERROR->value);
        }

        // Заменяет прежний общий X-Lumora-Api-Key (affnet) — теперь
        // каждый партнёр аутентифицируется своим собственным ключом,
        // выданным ему в /create_api (partners.api_key), и этот ключ
        // обязан принадлежать именно тому партнёру, которому принадлежит
        // hash в теле запроса (hashData['partnerId'] = partner_hashes.id_partner
        // -> partners.id), а не любому валидному партнёру вообще —
        // иначе один партнёр мог бы регистрировать клики под чужим hash'ем.
        //
        // Глобальный рубильник (config('services.partner_api_key.enabled'),
        // .env PARTNER_API_KEY_AUTH_ENABLED, по умолчанию true): выключает
        // эту проверку сразу для всех партнёров без редеплоя — роут
        // продолжает работать по одному только hash, как было до этой
        // проверки. Отдельно от partners.api_key_active (тот выключает
        // ключ одного конкретного партнёра, не трогая остальных).
        if (config('services.partner_api_key.enabled', true)) {
            $apiKey = $request->header('X-Partner-Api-Key');
            $partner = $apiKey ? $this->partnerRepository->findByApiKey($apiKey) : null;

            if (! $partner || (int) $partner['id'] !== (int) $hashData['partnerId']) {
                $this->saveLog('error', 'addEmailLumora', 'Partner API key auth failed (missing/invalid key, or key does not belong to this hash\'s partner)');

                return response()->json(['code' => 401, 'error' => 'Unauthorized'], 401);
            }
        }

        // Хеш прив'язаний до конкретного партнерського лендінгу, тому план
        // ('trial' | 'premium') визначається саме ним, а не тілом запиту —
        // сам лендінг про план нічого не передає.
        $plan = $hashData['plan'] ?? null;

        $clickId = $this->registerClick($hashData, $sub1, $sub2, $sub3, $os);

        $isValidEmail = $email && filter_var($email, FILTER_VALIDATE_EMAIL);
        $emailHash = $isValidEmail ? hash('sha256', $email) : null;
        $status = $isValidEmail ? StatusEnum::SUCCESS->value : StatusEnum::ERROR->value;
        $description = $isValidEmail ? 'Success' : 'Error - invalid or missing email';

        try {
            $this->sessionClickIdRepository->createSessionClickId(
                $clickId,
                $description,
                $clickId,
                $email,
                $userIp,
                $service,
                $emailHash,
                $name,
                $plan,
                $hash,
                $sub4
            );
        } catch (\Throwable $e) {
            $this->logThrowable('addEmailLumora', $e);
            $status = StatusEnum::ERROR->value;
            $description = 'Error - '.$e->getMessage();
        }

        // Письмо lead recovery (ClickUp 869e9nrca): если этот лид через час
        // всё ещё не оплатит, SendLumoraLeadRecoveryEmailJob отправит
        // письмо "возвращайся". Диспатч отложенный, к этому ответу не
        // привязан. $name передаётся сюда сразу (а не ищется позже), потому
        // что к моменту выполнения job'а Stripe Customer может ещё не
        // существовать — настоящий брошенный лид никогда не дойдёт до
        // getLumoraEmail().
        //
        // Задержка временно 10 минут вместо часа — для ручного тестирования
        // с QA, чтобы не ждать письмо реальный час. Вернуть addHour(), когда
        // тестирование завершится.
        if ($status === StatusEnum::SUCCESS->value) {
            SendLumoraLeadRecoveryEmailJob::dispatch($email, $name)->delay(now()->addMinutes(10));
        }

        $redirectUrl = null;
        if ($status === StatusEnum::SUCCESS->value && $emailHash) {
            $redirectUrl = $this->buildLumoraRedirectUrl($hashData['lpUrl'], $theme).'?email='.$emailHash;
        }

        $payload = [
            'status' => $status,
            'redirectUrl' => $redirectUrl,
            'statusText' => $description,
        ];

        return $this->respondWithLog('addEmailLumora', $payload, $status === StatusEnum::SUCCESS->value ? 200 : 400);
    }

    /**
     * Шаг 2 флоу lumora.example: юзер нажал кнопку на странице оплаты,
     * которая присылает обратно хэшированный email, отданный ему в
     * addEmailLumora(). Восстанавливаем по нему исходный email/строку
     * сессии и создаём Stripe-подписку прямо сейчас, возвращая её
     * clientSecret, чтобы страница могла собрать данные карты через
     * Stripe Elements.
     */
    public function getLumoraEmail(Request $request): JsonResponse
    {
        $this->saveLog('input getLumoraEmail', 'smsAuthorize', json_encode($request->all()));
        // getByEmailHash()/registerFallbackEmailSession() require a string —
        // $request->input('email') can come back as an array (e.g. a caller
        // sending email[]=...), which would otherwise TypeError uncaught.
        // Not hypothetical: hit in prod once this route stopped requiring
        // X-Lumora-Api-Key (services.lumora_api_key.enabled=false),
        // exposing it to arbitrary/malformed traffic.
        $emailHash = $request->input('email');

        $emailHash = is_string($emailHash) ? $emailHash : null;
        $sessionClickId = $emailHash ? $this->sessionClickIdRepository->getByEmailHash($emailHash) : null;

        // Хеш не нашёлся в session_click_ids (например, юзер попал сюда
        // напрямую, минуя addEmailLumora, и то, что пришло в 'email' —
        // на самом деле не sha256-хеш) — регистрируем сессию по этому же
        // значению как по email и всё равно идём дальше на создание
        // Stripe-подписки, вместо немедленного "email not found".
        if ((! $sessionClickId || empty($sessionClickId['email'])) && $emailHash) {
            $sessionClickId = $this->registerFallbackEmailSession($request, $emailHash);
        }

        if (! $sessionClickId || empty($sessionClickId['email'])) {
            $status = StatusEnum::ERROR->value;
            $descriptionPin = 'Error - email not found';

            try {
                $this->sessionClickIdRepository->createSessionClickId(
                    null,
                    $descriptionPin,
                    null,
                    null,
                    $request->ip(),
                    'lumora',
                    $emailHash
                );
            } catch (\Throwable $e) {
                $this->logThrowable('getLumoraEmail', $e);
            }

            $payload = [
                'status' => $status,
                'clientSecret' => null,
                'statusText' => $descriptionPin,
            ];

            return $this->respondWithLog('getLumoraEmail', $payload, 404);
        }

        $this->saveLog('payload createStripeSubscription', 'smsAuthorize', json_encode(
            [
                $sessionClickId['email'],
                (string) ($sessionClickId['click_id'] ?? ''),
                $sessionClickId['user_ip'] ?? null,
                $sessionClickId['service'] ?? 'lumora',
                $sessionClickId['name'] ?? null,
                $sessionClickId['plan'] ?? 'premium',
            ]
        ));

        try {
            $clientSecret = $this->createStripeSubscription(
                $sessionClickId['email'],
                (string) ($sessionClickId['click_id'] ?? ''),
                $sessionClickId['user_ip'] ?? null,
                $sessionClickId['service'] ?? 'lumora',
                $sessionClickId['name'] ?? null,
                $sessionClickId['plan'] ?? 'premium'
            );
            $status = StatusEnum::SUCCESS->value;
            $descriptionPin = 'Success';
        } catch (\Throwable $e) {
            $clientSecret = null;
            $status = StatusEnum::ERROR->value;
            $descriptionPin = 'Error - '.$e->getMessage();
            $this->logThrowable('getLumoraEmail', $e);
        }

        try {
            $this->sessionClickIdRepository->updateDescriptionPinById($sessionClickId['id'], $descriptionPin);
        } catch (\Throwable $e) {
            $this->logThrowable('getLumoraEmail', $e);
        }

        $payload = [
            'status' => $status,
            'clientSecret' => $clientSecret,
            'statusText' => $descriptionPin,
            'email' => $sessionClickId['email'],
        ];

        return $this->respondWithLog('getLumoraEmail', $payload, $status === StatusEnum::SUCCESS->value ? 200 : 400);
    }

    /**
     * Фолбэк для getLumoraEmail(), когда $emailHash не находится в
     * session_click_ids — это и есть вход через Google/напрямую: юзер
     * никогда не проходил addEmailLumora() (шаг 1), поэтому не
     * зашифрованный sha256, а обычный email пришёл прямо сюда. Регистрируем
     * сессию по этому же значению как по email, план принудительно
     * 'premium'. createSessionClickId() не возвращает реальный id вставленной
     * строки (insert(), а не insertGetId()), поэтому читаем её обратно через
     * getByEmail(), чтобы updateDescriptionPinById($row['id'], ...) дальше по
     * коду сработал.
     */
    private function registerFallbackEmailSession(Request $request, string $email): ?array
    {
        $clickId = $request->input('clickid') ?: rand(1000, 9999);
        $service = $request->input('service', 'lumora');
        $name = $request->input('name');

        try {
            $this->sessionClickIdRepository->createSessionClickId(
                $clickId,
                'Success',
                $clickId,
                $email,
                $request->ip(),
                $service,
                $email,
                $name,
                'premium',

            );
        } catch (\Throwable $e) {
            $this->logThrowable('registerFallbackEmailSession', $e);

            return null;
        }

        // Этот путь (Google/прямой вход) никогда не проходил
        // addEmailLumora() — там же обычно и ставится
        // SendLumoraLeadRecoveryEmailJob. Без этого юзер, зашедший через
        // Google и не оплативший default_incomplete-подписку, которую мы
        // только что создали, никогда не получил бы reminder вообще — та же
        // дыра, что была у Воронки 4 (StripeController::register()).
        SendLumoraLeadRecoveryEmailJob::dispatch($email, $name)->delay(now()->addMinutes(10));

        return $this->sessionClickIdRepository->getByEmail($email);
    }

    /**
     * Юзер нажимает "отписаться" на лендинге, мы получаем его email,
     * отменяем соответствующую активную Stripe-подписку (подписки) и
     * отмечаем его отписанным локально.
     */
    public function sendCloseSubscriptionRequest(Request $request): JsonResponse
    {
        $email = $request->input('email');
        $userName = $request->input('user_name');

        if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $payload = [
                'status' => StatusEnum::ERROR->value,
                'subscriptions' => null,
                'statusText' => 'Missing or invalid required parameter: email.',
            ];

            return $this->respondWithLog('sendCloseSubscriptionRequest', $payload, 400);
        }

        Stripe::setApiKey(config('services.stripe.secret'));

        $customer = StripeCustomerLookup::findByEmail($email);

        if (! $customer) {
            $payload = [
                'status' => StatusEnum::ERROR->value,
                'subscriptions' => null,
                'statusText' => 'No Stripe customer found for this email',
            ];

            return $this->respondWithLog('sendCloseSubscriptionRequest', $payload, 404);
        }

        // Одного 'active' недостаточно — пропускаются триальные подписки
        // (статус 'trialing') и те, что в процессе dunning'а ('past_due'/
        // 'unpaid'). Все они по-прежнему отменяемы, и реальный юзер вполне
        // законно хочет от них отписаться, а не только от полностью
        // 'active'.
        $subscriptions = Subscription::all([
            'customer' => $customer->id,
            'status' => 'all',
        ]);
        $cancellableSubscriptions = array_filter(
            $subscriptions->data,
            fn ($subscription) => in_array($subscription->status, ['active', 'trialing', 'past_due', 'unpaid', 'paused'], true)
        );

        if (count($cancellableSubscriptions) === 0) {
            $payload = [
                'status' => StatusEnum::ERROR->value,
                'subscriptions' => null,
                'statusText' => 'No active subscription found for this email',
            ];

            return $this->respondWithLog('sendCloseSubscriptionRequest', $payload, 404);
        }

        $cancelledSubscriptionIds = [];
        foreach ($cancellableSubscriptions as $subscription) {
            // Кладём имя в metadata самой подписки перед отменой: вебхук
            // customer.subscription.deleted, который прилетит сразу после,
            // получает только объект Subscription, а не этот HTTP-запрос —
            // так имя доходит до
            // ReportService::handleStripeSubscriptionDeleted() для
            // персонализации письма об отмене.
            if ($userName) {
                $subscription->metadata->user_name = $userName;
                $subscription->save();
            }

            $subscription->cancel();
            $cancelledSubscriptionIds[] = $subscription->id;

            // Отправляем письмо об отмене прямо здесь, в этом же запросе,
            // не дожидаясь вебхука customer.subscription.deleted от Stripe —
            // ReportService::handleStripeSubscriptionDeleted всё ещё
            // срабатывает позже, но теперь это просто fallback (защита от
            // дублей — через атомарный claim()/release() в
            // LumoraCancellationMailer).
            if (LumoraSubscription::isLumora($subscription)) {
                $this->lumoraCancellationMailer->send($email, $subscription);
            }
        }

        $this->deliveryChargeSMSRepository->updateIsUnsubscribedMsisdn($email);

        $responsePayload = [
            'status' => StatusEnum::SUCCESS->value,
            'subscriptions' => $cancelledSubscriptionIds,
            'statusText' => 'Subscription cancelled',
        ];

        return $this->respondWithLog('sendCloseSubscriptionRequest', $responsePayload, 200);
    }

    private function getCapaPin($coreClickId, $operatorData, $businessNumber, $serviceName)
    {
        $data = $this->fetchCapaData($coreClickId, $operatorData, $businessNumber, $serviceName);
        if (! $data) {
            return null;
        }

        $result = $data['result'];
        $payload = $data['payload'];

        if (! empty($result['hard_cap']) && $result['leads'] >= $result['hard_cap']) {
            $responsePayload = [
                'status' => StatusEnum::ERROR->value,
                'operatorResult' => ['status' => StatusEnum::ERROR->value, 'statusText' => StatusEnum::ERROR->text(), 'nwc' => 'Invalid nwc', 'operatorName' => 'Invalid operator'],
                'serviceConfiguration' => ['status' => StatusEnum::SERVICE_NOT_FOUND->value, 'statusText' => StatusEnum::SERVICE_NOT_FOUND->text()],
                'sendDataResult' => ['status' => StatusEnum::ERROR->value, 'statusText' => 'CAPA HARD'],
            ];
            $this->saveLog('response', 'smsAuthorize', json_encode($responsePayload));

            return response()->json($responsePayload);
        }

        if (! empty($result['hard_cap']) && $result['hard_cap'] == 99999999999 && $result['soft_cap'] == 99999999999) {
            $mess = "<b>EMPTY CAPA</b>\n".
                "Payload = $payload\n".
                "Leads = <b>{$result['leads']}</b> // {$result['entity']} cap\n".
                "softcapa = <b>{$result['soft_cap']}</b>\n".
                "hardcap = <b>{$result['hard_cap']}</b>";
            if ($data['company_id'] != 478) {
                $this->sendTelegramMessage($mess, '-1001942733039');
            }
        }

        return null;
    }

    private function fetchCapaData(string $coreClickId, string $operatorData, string $businessNumber, string $serviceName): ?array
    {
        $dataRow = $this->clickIdRepository->getClickIdLog($coreClickId);
        if (! $dataRow) {
            return null;
        }

        $payload = implode('|', [
            'Idex',
            'KSA',
            $operatorData,
            $businessNumber,
            $serviceName,
            $dataRow['company_id'],
            $dataRow['partner_id'],
            $dataRow['pub_id'],
        ]);
        $this->saveLog('payload', 'capa', json_encode($payload));

        $result = Http::post(config('capa.url', 'https://capa.novacore.example/api/pb/rate_before_mt'), [
            'key' => config('capa.key'),
            'payload' => $payload,
        ])->json();
        $this->saveLog('result', 'capa', json_encode($result));

        return ['payload' => $payload, 'result' => $result, 'company_id' => $dataRow['company_id']];
    }

    private function resolveHash(?string $hash): ?array
    {
        return $hash ? $this->partnerHashRepository->findActiveHash($hash) : null;
    }

    /**
     * partner_hashes.lp_url уже хранится с темой по умолчанию как
     * последним сегментом пути — ClickUp doc "Lumora - Flow"
     * (kg9tf-54932), реальный пример: партнёрский hash партнёрской сети
     * <partner-hash> -> lp_url
     * "https://lumora.example/payment-page/d1_nsyrkc/dark/". Значит
     * тему нужно не добавлять поверх, а ЗАМЕНЯТЬ этот последний сегмент —
     * иначе получилось бы ".../dark/light/" вместо ".../light/".
     * parse_url(), а не строковый rtrim+regex по всей строке — иначе для
     * lp_url без пути (только домен) регэксп по последнему "/" зацепил бы
     * слэш из "https://" и покалечил бы сам домен.
     */
    private function buildLumoraRedirectUrl(string $lpUrl, string $theme): string
    {
        $parts = parse_url($lpUrl);
        $origin = ($parts['scheme'] ?? 'https').'://'.($parts['host'] ?? '');
        if (isset($parts['port'])) {
            $origin .= ':'.$parts['port'];
        }

        $segments = array_filter(explode('/', trim($parts['path'] ?? '', '/')), fn ($segment) => $segment !== '');
        array_pop($segments);

        $path = implode('/', $segments);

        return $origin.($path !== '' ? '/'.$path : '').'/'.$theme.'/';
    }

    /**
     * sub3 приходит в формате "personal_dark" / "compab_dark" /
     * "personal_light" — тема всегда последний сегмент после "_". Любой
     * другой/неожиданный последний сегмент (включая отсутствие sub3
     * вообще, sub3 без "_", массив вместо строки) → дефолт 'dark',
     * совпадает с дефолтом lp_url в partner_hashes.
     */
    private function extractThemeFromSub3(mixed $sub3): string
    {
        if (! is_string($sub3) || $sub3 === '') {
            return 'dark';
        }

        $parts = explode('_', $sub3);
        $theme = end($parts);

        return in_array($theme, ['light', 'dark'], true) ? $theme : 'dark';
    }

    private function errorResponse(int $status): JsonResponse
    {
        return response()->json([
            'status' => $status,
            'sendDataResult' => ['status' => StatusEnum::ERROR->value, 'statusText' => StatusEnum::ERROR->text()],
            'serviceConfiguration' => ['status' => StatusEnum::SERVICE_NOT_FOUND->value, 'statusText' => StatusEnum::SERVICE_NOT_FOUND->text()],
        ]);
    }

    private function registerClick(array $hashData, ?string $sub1, ?string $sub2, ?string $sub3, ?string $os): string
    {
        $clickId = self::getRandomString(16);
        $binomClickId = self::getRandomString(16);

        $data = [
            'coreClickId' => $clickId,
            'binomClickId' => $binomClickId,
            'affiliateClickId' => $sub1,
            'partnerId' => $hashData['id'],
            'affiliateId' => $hashData['pubId'],
            'platformLpId' => $hashData['companyId'],
            'sub2' => $sub2,
            'sub3' => $sub3,
            'os' => $os,
            'clickType' => 1,
        ];
        // insertClickIdAPI() calls $request->all() internally (see its other
        // caller, ClickIdController::insertClickIdAPI) — it needs a Request,
        // not a plain array, or it fatals with "Call to a member function
        // all() on array".
        $clickResult = $this->clickIdService->insertClickIdAPI(Request::create('/', 'POST', $data));
        $this->saveLog('clickIdService result', 'addEmailLumora', $clickResult);

        return $clickId;
    }

    private function logThrowable(string $context, \Throwable $e): void
    {
        $this->saveLog('error', $context, $e->getMessage());
    }

    private function respondWithLog(string $context, array $payload, int $httpStatus): JsonResponse
    {
        $this->saveLog('response', $context, json_encode($payload));

        return response()->json($payload, $httpStatus);
    }

    private function filterNulls(array $data): array
    {
        return array_filter($data, fn ($value) => $value !== null);
    }
}
