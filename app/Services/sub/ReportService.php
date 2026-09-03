<?php

namespace App\Services\sub;

use App\Mail\LumoraWelcomeFullAccessMail;
use App\Mail\WelcomeMail;
use App\Repositories\Interfaces\ClickIdRepositoryInterface;
use App\Repositories\Interfaces\DeliveryChargeSMSRepositoryInterface;
use App\Repositories\Interfaces\DeliveryMessageSMSRepositoryInterface;
use App\Repositories\Interfaces\LumoraDisputeEventRepositoryInterface;
use App\Repositories\Interfaces\LumoraEmailLogRepositoryInterface;
use App\Repositories\Interfaces\MessageStatusRepositoryInterface;
use App\Repositories\Interfaces\MessageTypeRepositoryInterface;
use App\Repositories\Interfaces\OperatorRepositoryInterface;
use App\Repositories\Interfaces\RebillRepositoryInterface;
use App\Repositories\Interfaces\ServiceRepositoryInterface;
use App\Repositories\Interfaces\SessionClickIdRepositoryInterface;
use App\Repositories\Interfaces\UserFlagRepositoryInterface;
use App\Services\LumoraCancellationMailer;
use App\Services\Interfaces\sub_interfaces\ReportServiceInterface;
use App\Services\MainService;
use App\Support\LumoraSubscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Stripe\Charge;
use Stripe\Checkout\Session as CheckoutSession;
use Stripe\Customer;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Invoice;
use Stripe\PaymentIntent;
use Stripe\Stripe;
use Stripe\Subscription as StripeSubscription;
use Stripe\Webhook;

/**
 * Сервис обработки входящих нотификаций на роут /sub/notification.
 *
 * Этот эндпоинт исторически принимал колбэки от SMS-агрегатора IDEX
 * (подписка/списание/отписка по номеру телефона), а теперь на тот же
 * URL настроен и вебхук Stripe (подписки/оплаты по email). Поэтому
 * весь класс фактически обслуживает два разных потока данных —
 * IDEX-ветка сейчас закомментирована, Stripe-ветка активна.
 */
class ReportService extends MainService implements ReportServiceInterface
{
    public function __construct(
        private ServiceRepositoryInterface $serviceRepository,
        private DeliveryChargeSMSRepositoryInterface $deliveryChargeSMSRepository,
        private SessionClickIdRepositoryInterface $sessionClickIdRepository,
        private MessageStatusRepositoryInterface $messageStatusRepository,
        private OperatorRepositoryInterface $operatorRepository,
        private DeliveryMessageSMSRepositoryInterface $deliveryMessageSMSRepository,
        private RebillRepositoryInterface $rebillRepository,
        private ClickIdRepositoryInterface $clickIdRepository,
        private UserFlagRepositoryInterface $userFlagRepository,
        private MessageTypeRepositoryInterface $messageTypeRepository,
        private LumoraEmailLogRepositoryInterface $lumoraEmailLogRepository,
        private LumoraCancellationMailer $lumoraCancellationMailer,
        private LumoraDisputeEventRepositoryInterface $lumoraDisputeEventRepository,
    ) {
        parent::__construct();
    }

    /**
     * Точка входа для роута /sub/notification (см. routes/api.php).
     */
    public function notification($request): string|JsonResponse
    {
        $this->saveLog('input', 'notification', $request->all());
        if ($request->header('Stripe-Signature')) {
            return $this->handleStripeWebhook($request);
        }

        return 'OK';
    }

    /**
     * Обработка вебхуков Stripe, прилетающих на destination "notification"
     * (см. Stripe Dashboard → Webhooks). На этот destination подписаны
     * ВСЕ события категорий customer.* и charge.* (36 штук — включая
     * диспуты, tax_id, discount, source, paused/resumed и т.д.), а также
     * invoice.paid и invoice.payment_failed.
     *
     * Реально обрабатываются только 10 нужных нам событий (см. switch
     * ниже), остальные ~29 сознательно просто логируются через default —
     * под них нет бизнес-логики, но Stripe всё равно будет их присылать,
     * раз они отмечены в настройках вебхука.
     *
     * ВАЖНО: checkout.session.completed — событие категории checkout.*,
     * НЕ входит в customer.* / charge.* / invoice.paid / invoice.payment_failed
     * из абзаца выше. Чтобы handleStripeCheckoutSessionCompleted() вообще
     * начал получать вызовы, это событие нужно вручную добавить в список
     * подписанных на destination "notification" в Stripe Dashboard (test
     * и live режимы отдельно) — одного этого кода недостаточно.
     */
    private function handleStripeWebhook($request): string|JsonResponse
    {
        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');

        // Webhook::constructEvent() actually verifies the HMAC signature
        // against services.stripe.webhook_secret — the previous
        // StripeEvent::constructFrom(json_decode($payload, true)) just
        // deserialized whatever JSON was posted, with zero verification
        // that it came from Stripe. Anyone who knew this URL could POST an
        // arbitrary event (fake invoice.paid to grant free access, fake
        // customer.subscription.deleted to cancel a real one, etc.) as
        // long as *some* non-empty Stripe-Signature header was present —
        // notification() above only checked the header existed, never
        // that it was valid.
        try {
            $event = Webhook::constructEvent($payload, $sigHeader, config('services.stripe.webhook_secret'));
        } catch (SignatureVerificationException $e) {
            // Реальный инцидент 2026-08-20: Stripe шлёт сюда события ОБОИХ
            // режимов (test и live) постоянно — оба webhook_endpoint у него
            // зарегистрированы на этот же URL и живут независимо от того,
            // что стоит в STRIPE_MODE. STRIPE_MODE решает только то, каким
            // ключом мы сами ходим В Stripe (Checkout, Payment Links); он
            // никак не мешает Stripe слать нам события другого режима сюда.
            // Раньше здесь проверялся только секрет активного режима —
            // события неактивного режима считались невалидными (400) и
            // Stripe пересылал их 18 раз за несколько дней, пока не начал
            // присылать предупреждение об отключении эндпоинта. Пробуем
            // секрет второго режима, прежде чем реально признать подпись
            // недействительной.
            $otherSecret = config('services.stripe.mode') === 'live'
                ? config('services.stripe.webhook_secret_test')
                : config('services.stripe.webhook_secret_live');

            try {
                $event = Webhook::constructEvent($payload, $sigHeader, $otherSecret);
            } catch (SignatureVerificationException $e2) {
                $this->saveLog('webhook_signature_error', 'notification', $e2->getMessage());

                return response()->json(['error' => 'Invalid signature'], 400);
            }
        }

        $this->saveLog('stripe_webhook_event', 'notification', ['type' => $event->type, 'livemode' => $event->livemode]);

        // Ключ нужен для последующих обращений к Stripe API внутри
        // обработчиков (Customer::retrieve, Checkout\Session::all и т.д.).
        // Берём его из $event->livemode, а не из STRIPE_MODE — событие
        // может быть в режиме, отличном от текущего активного (см. коммент
        // выше), и тогда обращения к API этим не тем ключом просто упадут.
        Stripe::setApiKey($event->livemode ? config('services.stripe.secret_live') : config('services.stripe.secret_test'));

        switch ($event->type) {
            case 'customer.subscription.created':
                // Юзер оформил подписку — фиксируем в БД + шлём welcome-письмо.
                $this->handleStripeSubscriptionCreated($event->data->object);
                break;
            case 'customer.subscription.deleted':
                // Подписка отменена (в т.ч. через sendCloseSubscriptionRequest
                // или руками из Stripe Dashboard) — помечаем юзера отписанным.
                $this->handleStripeSubscriptionDeleted($event->data->object);
                break;
            case 'checkout.session.completed':
                // Восстанавливает clickid для подписок, оформленных через
                // внешний статичный Stripe Payment Link (не через
                // PinSubscribeService::createStripeSubscription) — см.
                // handleStripeCheckoutSessionCompleted().
                $this->handleStripeCheckoutSessionCompleted($event->data->object);
                break;
            case 'charge.succeeded':
                // Успешное списание денег — пишем в delivery_message_smses_sbs.
                $this->handleStripeChargeSucceeded($event->data->object);
                break;
            case 'invoice.paid':
                // Оплаченный инвойс (обычно идёт вместе с charge.succeeded
                // для одного и того же платежа) — отдельно пишем в rebills.
                $this->handleStripeInvoicePaid($event->data->object);
                break;
            case 'invoice.payment_failed':
                // Списание не прошло ("не чардж") — тоже фиксируем в rebills,
                // но с другим статусом (stripe_failed).
                $this->handleStripeInvoicePaymentFailed($event->data->object);
                break;
            case 'charge.refunded':
                // Возврат денег (полный или частичный) — отдельный канал
                // логирования 'refund' + evidence-трейл для Lumora.
                $this->handleStripeChargeRefunded($event->data->object);
                break;
            case 'charge.dispute.created':
            case 'charge.dispute.updated':
            case 'charge.dispute.closed':
                // Чарджбэк — плательщик оспорил платёж через банк. Объект
                // события тут Dispute, а не Charge, поэтому отдельный
                // обработчик, хоть и тот же лог-канал 'refund'.
                $this->handleStripeChargeDispute($event->type, $event->data->object);
                break;
            default:
                // Остальные 34 подписанных события — просто логируем.
                $this->saveLog('stripe_webhook_unhandled', 'notification', ['type' => $event->type]);
        }

        return 'OK';
    }

    /**
     * Событие customer.subscription.created — подписка заведена в Stripe.
     *
     * С payment_behavior=default_incomplete (см. PinSubscribeService::
     * createStripeSubscription) это событие прилетает СРАЗУ при создании
     * подписки, ДО того как юзер реально подтвердил карту на ленде —
     * поэтому здесь только логируем факт, без записи в БД и без письма.
     * Реальная бизнес-логика (welcome-письмо, запись в
     * delivery_charge_smses_sbs) перенесена на invoice.paid — см.
     * handleStripeInvoicePaid(), где она выполняется один раз, при
     * billing_reason === 'subscription_create' (первый успешно оплаченный
     * инвойс подписки).
     */
    private function handleStripeSubscriptionCreated($subscription): void
    {
        $this->saveLog('stripe_subscription_created', 'notification', [
            'subscription_id' => $subscription->id,
            'customer_id' => $subscription->customer,
            'clickid' => $subscription->metadata->clickid ?? null,
        ]);
    }

    /**
     * Бэкфиллит clickid в metadata подписки для подписок, оформленных через
     * внешний статичный Stripe Payment Link, а не через собственный
     * PinSubscribeService::createStripeSubscription (см. докблок
     * App\Support\LumoraSubscription — такие подписки реально
     * прилетали в проде 2026-07-28 с metadata вида
     * {"ab_variant":"A","project":"lumora"}, без clickid вообще).
     * AffNet передаёт клик на сам Payment Link через
     * ?client_reference_id=..., а Stripe кладёт это значение только на
     * Checkout Session, не на Subscription — поэтому переносим его сюда
     * вручную, чтобы handleStripeInvoiceFirstPayment() и остальной код,
     * читающий subscription->metadata->clickid, продолжали работать
     * без изменений для обоих флоу.
     *
     * Порядок событий Stripe для Checkout Session в режиме subscription:
     * subscription.created -> checkout.session.completed -> invoice.paid.
     * То есть это гарантированно происходит раньше, чем
     * handleStripeInvoiceFirstPayment() свежим Subscription::retrieve()
     * читает clickid для первого платежа.
     */
    private function handleStripeCheckoutSessionCompleted(CheckoutSession $session): void
    {
        if (($session->mode ?? null) !== 'subscription' || empty($session->subscription)) {
            return;
        }

        $clickReferenceId = $session->client_reference_id ?? null;
        if (! $clickReferenceId) {
            return;
        }

        try {
            $subscription = StripeSubscription::retrieve($session->subscription);

            // Наш собственный флоу (PinSubscribeService::createStripeSubscription)
            // проставляет clickid сразу при создании подписки — не перезаписываем
            // его тут значением с Checkout Session.
            if (! empty($subscription->metadata->clickid)) {
                return;
            }

            StripeSubscription::update($session->subscription, [
                'metadata' => ['clickid' => $clickReferenceId],
            ]);

            $this->saveLog('checkout_session_clickid_backfilled', 'notification', [
                'subscription_id' => $session->subscription,
                'clickid' => $clickReferenceId,
            ]);
        } catch (\Throwable $e) {
            $this->saveLog('checkout_session_clickid_backfill_error', 'notification', $e->getMessage());
        }
    }

    /**
     * Первая успешная оплата новой подписки (billing_reason ==
     * 'subscription_create') — сюда переехала логика, которая раньше жила
     * в handleStripeSubscriptionCreated: запись в delivery_charge_smses_sbs
     * + welcome-письмо. Перенесена сюда намеренно, чтобы это происходило
     * ПОСЛЕ реального списания денег, а не в момент создания
     * default_incomplete-подписки (когда юзер ещё мог не пройти оплату).
     *
     * clickid достаём через отдельный Stripe API запрос за Subscription —
     * в Invoice его нет, только в metadata подписки (см.
     * PinSubscribeService::createStripeSubscription).
     */
    private function handleStripeInvoiceFirstPayment($invoice, string $email): void
    {
        $subscriptionId = $this->getInvoiceSubscriptionId($invoice);
        $subscription = $subscriptionId ? StripeSubscription::retrieve($subscriptionId) : null;
        $clickid = $subscription->metadata->clickid ?? null;

        // session_id в таблице NOT NULL — если clickid не нашёлся,
        // подставляем id подписки Stripe, чтобы insert не упал.
        // id_operator_code/id_user_flag тоже NOT NULL + FK — для Stripe-флоу
        // нет реального оператора/SMS-флага, поэтому используем общую
        // Stripe-заглушку оператора и создаём новый user_flag на подписку
        // (так же, как это делает IDEX-флоу в handleIdexActivate).
        $operatorId = $this->operatorRepository->getOrCreateStripeOperatorId();
        $userFlagId = $this->userFlagRepository->addAndGetUserFlag(self::getRandomString(6));
        $sessionId = $clickid ?? $subscriptionId ?? $invoice->id;
        $this->deliveryChargeSMSRepository->createDeliveryChargeSmsSbs($email, $sessionId, $operatorId, $userFlagId);

        if ($clickid) {
            $this->postBackLumoraLands($clickid, ($invoice->amount_paid ?? 0) / 100);
        }

        // Тот же паттерн, что и IDEX-флоу в handleIdexActivate: по clickid
        // поднимаем click_ids_log и заводим "финальную" запись в click_ids
        // (конвертнувшийся лид), её id прописываем в
        // delivery_charge_smses_sbs.id_click_id — используем createClickIdSub/
        // updateIdClickIdSub (Sub-варианты для этого, Stripe-based, флоу).
        // Без этого CheckDataService::checkEmailSubscription не сможет
        // определить партнёра лида и, соответственно, дизайн лендинга.
        $clickIdLog = $clickid ? $this->clickIdRepository->getClickIdFromLog($clickid) : null;
        if ($clickIdLog) {
            $clickIdId = $this->clickIdRepository->createClickIdSub(
                $clickIdLog['core_click_id'],
                $clickIdLog['binom_click_id'],
                $clickIdLog['partner_click_id'],
                $clickIdLog['partner_id'],
                $clickIdLog['pub_id'],
                $clickIdLog['source_id'],
                $clickIdLog['company_id'],
                $clickIdLog['come_in_time'],
                now()->toDateTimeString(),
                $clickIdLog['sub_1'],
                $clickIdLog['sub_2'],
                $clickIdLog['sub_3'],
                $clickIdLog['sub_4'],
                $clickIdLog['sub_5'],
                // click_ids_log has only sub_1..sub_5 (click_ids has 6) —
                // same gap exists in the (currently dormant) IDEX path,
                // handleIdexActivate.
                $clickIdLog['sub_6'] ?? null,
                $clickIdLog['is_api'],
                $clickIdLog['os'],
            );
            $this->deliveryChargeSMSRepository->updateIdClickIdSub($sessionId, $clickIdId);
        }

        $this->saveLog('stripe_subscription_first_payment', 'notification', [
            'email' => $email,
            'subscription_id' => $subscriptionId,
            'clickid' => $clickid,
        ]);

        // Lumora получает свой брендированный welcome-имейл; любой
        // другой service (или его отсутствие) — старое generic-письмо,
        // чтобы не менять поведение для остальных потоков.
        if ($subscription && LumoraSubscription::isLumora($subscription)) {
            // Третья и главная точка dispute evidence audit trail — реальный
            // момент оплаты (invoice.paid, billing_reason=subscription_create),
            // а не момент создания default_incomplete-подписки, когда деньги
            // ещё не списаны. IP берём из metadata подписки, куда его в своё
            // время положил PinSubscribeService::createStripeSubscription —
            // в самом Invoice/Charge IP плательщика не передаётся.
            try {
                $this->lumoraDisputeEventRepository->logEvent([
                    'email' => $email,
                    'event_type' => 'payment_succeeded',
                    'stripe_customer_id' => $subscription->customer,
                    'stripe_subscription_id' => $subscription->id,
                    'ip' => $subscription->metadata->userip ?? null,
                    'payload' => [
                        'invoice_id' => $invoice->id,
                        'amount' => ($invoice->amount_paid ?? 0) / 100,
                        'billing_reason' => $invoice->billing_reason ?? null,
                    ],
                ]);
            } catch (\Throwable $e) {
                $this->saveLog('lumora_dispute_event_error', 'notification', $e->getMessage());
            }

            $this->sendLumoraWelcomeFullAccessEmail($email, $subscription, $invoice);
        } else {
            $this->sendWelcomeEmail($email, $clickid);
        }
    }

    /**
     * Lumora-брендированное welcome-письмо после первой успешной
     * оплаты — шаблон/копирайт из ClickUp-задачи 869e9nrca
     * ("Настройка отписки и писем"). Ссылка логина несёт email в query,
     * чтобы поле почты было запрефилено на lumora.example.
     */
    private function sendLumoraWelcomeFullAccessEmail(string $email, StripeSubscription $subscription, $invoice): void
    {
        // Atomic claim (unique DB index), not a plain check-then-insert —
        // Stripe can redeliver the same webhook event, and a race here would
        // double-send exactly like the cancellation one did in production
        // (see LumoraCancellationMailer).
        if (! $this->lumoraEmailLogRepository->claim($email, 'welcome_full_access', $subscription->id)) {
            return;
        }

        $subscriptionItem = $subscription->items->data[0] ?? null;
        $nextBillingDate = $subscriptionItem?->current_period_end
            ? date('m.d.Y', $subscriptionItem->current_period_end)
            : 'your next billing date';
        $amount = ($invoice->amount_paid ?? 0) / 100;
        // Set on the Customer at signup time from the affiliate LP's
        // optional name field (see PinSubscribeService::addEmailLumora /
        // createStripeSubscription) — null if the LP never collected one.
        $userName = Customer::retrieve($subscription->customer)->name ?? null;

        try {
            Mail::to($email)->send(new LumoraWelcomeFullAccessMail(
                'https://lumora.example/?email='.urlencode($email),
                'Lumora Monthly',
                $nextBillingDate,
                $amount,
                $userName,
            ));
        } catch (\Throwable $e) {
            // \Throwable, not \Exception — a claim() left un-released by an
            // uncaught \Error (e.g. a stray TypeError) would be permanently
            // stuck once the unique index is in place, since nothing else
            // ever frees that (email, type, subscription_id) slot.
            $this->saveLog('lumora_welcome_email_error', 'notification', $e->getMessage());
            $this->lumoraEmailLogRepository->release($email, 'welcome_full_access', $subscription->id);

            return;
        }

        $this->saveLog('lumora_welcome_email_sent', 'notification', ['email' => $email, 'subscription_id' => $subscription->id]);
    }

    /**
     * Отправка welcome-письма юзеру после успешной подписки.
     *
     * $clickid (= core_click_id), если есть, используется, чтобы вытянуть
     * из click_ids_log данные по партнёру/бренду (partner_id, company_id) —
     * они передаются в письмо, чтобы можно было подобрать нужный
     * брендированный шаблон (см. ClickUp-задачу 869cn0zfp: дизайн писем
     * для разных сервисов/брендов, например Lumora). Если clickid нет —
     * письмо всё равно уходит, просто с $partnerData = null (дефолтный бренд).
     *
     * ВАЖНО: сам шаблон письма (resources/views/emails/welcome.blade.php)
     * сейчас плейсхолдер — финальный дизайн/копирайт ещё не готов
     * (задача в ClickUp в статусе "on hold").
     */
    private function sendWelcomeEmail(string $email, ?string $clickid): void
    {
        $partnerData = $clickid ? $this->clickIdRepository->getClickIdFromLog($clickid) : null;

        try {
            Mail::to($email)->send(new WelcomeMail($partnerData));
        } catch (\Exception $e) {
            // Ошибку отправки не считаем фатальной для всего обработчика
            // подписки — просто логируем и продолжаем.
            $this->saveLog('stripe_welcome_email_error', 'notification', $e->getMessage());

            return;
        }

        $this->saveLog('stripe_welcome_email_sent', 'notification', [
            'email' => $email,
            'clickid' => $clickid,
            'partner_id' => $partnerData['partner_id'] ?? null,
            'company_id' => $partnerData['company_id'] ?? null,
        ]);
    }

    /**
     * Событие charge.succeeded — успешное списание денег со стороны Stripe.
     *
     * Пишем информацию об оплате в delivery_message_smses_sbs.
     *
     * session_id тут берём не из события Stripe (в Charge его нет),
     * а через lookup по email в delivery_charge_smses_sbs — эта строка
     * создаётся в handleStripeInvoiceFirstPayment (invoice.paid). Stripe
     * не гарантирует порядок доставки вебхуков, так что charge.succeeded
     * теоретически может прийти раньше invoice.paid — тогда lookup ничего
     * не найдёт и sessionId уйдёт NULL (столбец nullable, инсерт не упадёт,
     * просто эта запись останется без привязки к session_id).
     */
    private function handleStripeChargeSucceeded($charge): void
    {
        $email = $charge->billing_details->email ?? $charge->receipt_email ?? null;

        if (! $email) {
            $this->saveLog('stripe_charge_succeeded_no_email', 'notification', ['charge_id' => $charge->id]);

            return;
        }

        $sessionId = $this->deliveryChargeSMSRepository->getSessionIdByMsisdn($email);
        // Stripe хранит суммы в минимальных единицах валюты (центах) —
        // делим на 100, чтобы получить сумму в обычном виде.
        $amount = ($charge->amount ?? 0) / 100;

        $this->deliveryMessageSMSRepository->createDeliveryMessageSMSSub(
            $charge->id,
            $sessionId,
            // 'stripe_success' — статус из таблицы message_statuses,
            // добавлен туда отдельно (id_message_status резолвится по нему).
            $this->messageStatusRepository->getMesaageStatus('stripe_success'),
            // id_message_type — тоже NOT NULL + FK на message_types(id).
            // 'stripe_charge' — отдельная запись, добавленная в справочник
            // специально для Stripe-платежей (IDEX использует свои типы).
            $this->messageTypeRepository->getMessageTypeId('stripe_charge'),
            now()->toDateTimeString(),
            $amount,
            0, // welcome_charge — везде в проекте передаётся 0
        );

        $this->saveLog('stripe_charge_succeeded', 'notification', [
            'email' => $email,
            'charge_id' => $charge->id,
            'amount' => $amount,
        ]);

        // Было скопировано из IDEX-флоу sendPostBack() (softcap-алерт) с
        // неопределёнными переменными ($clickIdLog/$serviceData/$result не
        // существуют в этом методе — упало бы Undefined variable) и
        // невалидным chat_id ('-778842455test' — не число). Заменено на
        // реальные Stripe-данные, доступные в этом методе.
        $name = $charge->billing_details->name ?? null;

        $mess = "\n💳 <b>Stripe</b>" .
            "\nService: 🔮 <b>Lumora</b>" .
            ($name ? "\nName: " . $name : '') .
            "\nEmail: " . $email .
            "\nCharge: <b>" . number_format($amount, 2) . ' ' . strtoupper($charge->currency ?? 'usd') . "</b>" .
            "\nCharge ID: " . $charge->id;
        $this->sendTelegramMessage($mess, env('TELEGRAM_CHAT_ID_OVERALL_NOTIFICATION', '-778842455'));
    }

    /**
     * Событие customer.subscription.deleted — подписка отменена
     * (руками через sendCloseSubscriptionRequest, из Stripe Dashboard,
     * из-за окончательного отказа от оплаты и т.д.).
     *
     * Просто помечаем юзера отписанным в delivery_charge_smses_sbs —
     * та же логика, что и в PinSubscribeService::sendCloseSubscriptionRequest().
     */
    private function handleStripeSubscriptionDeleted($subscription): void
    {
        $email = $subscription->customer_email ?? Customer::retrieve($subscription->customer)->email ?? null;

        if (! $email) {
            $this->saveLog('stripe_subscription_deleted_no_email', 'notification', ['customer_id' => $subscription->customer]);

            return;
        }

        $this->deliveryChargeSMSRepository->updateIsUnsubscribedMsisdn($email);

        $this->saveLog('stripe_subscription_deleted', 'notification', [
            'email' => $email,
            'subscription_id' => $subscription->id,
        ]);

        if (LumoraSubscription::isLumora($subscription)) {
            $this->sendLumoraCancellationEmail($email, $subscription);
        }
    }

    /**
     * Lumora-брендированное письмо об отмене подписки — задача
     * ClickUp 869e9nrca. Отправляется независимо от того, кто инициировал
     * отмену (наш sendCloseSubscriptionRequest, Stripe Dashboard, финальный
     * отказ от оплаты) — этот webhook срабатывает во всех случаях.
     */
    private function sendLumoraCancellationEmail(string $email, StripeSubscription $subscription): void
    {
        // Almost always a no-op by the time this webhook arrives:
        // PinSubscribeService::sendCloseSubscriptionRequest() already sends
        // this immediately, in the same request that cancels the
        // subscription, so the user isn't waiting on Stripe's webhook
        // latency. This stays as a fallback for cancellations that happen
        // outside that endpoint (Stripe Dashboard, dunning exhausting
        // retries, etc) — LumoraCancellationMailer's own dedup check
        // prevents a double-send either way.
        $sent = $this->lumoraCancellationMailer->send($email, $subscription);

        $this->saveLog(
            $sent ? 'lumora_cancellation_email_sent' : 'lumora_cancellation_email_skipped_or_failed',
            'notification',
            ['email' => $email, 'subscription_id' => $subscription->id]
        );
    }

    /**
     * Событие invoice.paid — успешно оплаченный инвойс подписки.
     *
     * billing_reason === 'subscription_create' — это самый первый инвойс
     * подписки (первая реальная оплата картой на ленде через Payment
     * Element) — на этом шаге, а не раньше (см. handleStripeSubscriptionCreated),
     * заводим запись в delivery_charge_smses_sbs и шлём welcome-письмо.
     * Для последующих рено (billing_reason 'subscription_cycle' и т.п.)
     * этот блок не выполняется — только запись в rebills ниже, как раньше.
     */
    private function handleStripeInvoicePaid($invoice): void
    {
        $email = $invoice->customer_email;
        $amount = ($invoice->amount_paid ?? 0) / 100;

        if ($invoice->billing_reason === 'subscription_create' && $email) {
            $this->handleStripeInvoiceFirstPayment($invoice, $email);
        }

        $this->rebillRepository->createRebill(
            $email,
            $invoice->id,
            $this->getInvoiceSubscriptionId($invoice) ?? $invoice->id,
            $this->messageStatusRepository->getMesaageStatus('stripe_success'),
            $amount,
            now()->toDateTimeString(),
        );

        $this->saveLog('stripe_invoice_paid', 'notification', [
            'email' => $email,
            'invoice_id' => $invoice->id,
            'amount' => $amount,
        ]);
    }

    /**
     * Событие invoice.payment_failed — списание не прошло ("не чардж",
     * например карта заблокирована/недостаточно средств).
     *
     * Пишем в rebills так же, как и invoice.paid, но со статусом
     * 'stripe_failed' — по amount_due (сколько должны были списать),
     * а не amount_paid (сколько реально списали, тут это 0).
     */
    private function handleStripeInvoicePaymentFailed($invoice): void
    {
        $email = $invoice->customer_email;
        $amount = ($invoice->amount_due ?? 0) / 100;

        $this->rebillRepository->createRebill(
            $email,
            $invoice->id,
            $this->getInvoiceSubscriptionId($invoice) ?? $invoice->id,
            $this->messageStatusRepository->getMesaageStatus('stripe_failed'),
            $amount,
            now()->toDateTimeString(),
        );

        $this->saveLog('stripe_invoice_payment_failed', 'notification', [
            'email' => $email,
            'invoice_id' => $invoice->id,
            'amount' => $amount,
        ]);
    }

    /**
     * В API-версии аккаунта (2026-05-27.dahlia) Stripe убрал плоское поле
     * Invoice->subscription (см. также аналогичный кейс с
     * invoice.payment_intent → invoice.confirmation_secret в
     * PinSubscribeService::createStripeSubscription) — теперь id подписки
     * лежит в Invoice->parent->subscription_details->subscription. Баг был
     * обнаружен по реальному платежу (см. ClickUp/логи от 2026-07-28):
     * subscription_id уходил пустым, guard на metadata->service падал в
     * null, и вместо брендированного Lumora-письма уходил старый
     * generic WelcomeMail. Проверяем оба варианта на случай отката/смены
     * API-версии.
     */
    private function getInvoiceSubscriptionId($invoice): ?string
    {
        return $invoice->subscription ?? $invoice->parent->subscription_details->subscription ?? null;
    }

    /**
     * Событие charge.refunded — Stripe вернул деньги плательщику (полностью
     * или частично, event->data->object тут — сам Charge). Пока это только
     * логирование + запись в evidence-трейл — никакой другой бизнес-логики
     * (обновление статусов rebills, письма и т.п.) здесь нет.
     */
    private function handleStripeChargeRefunded(Charge $charge): void
    {
        $email = $this->resolveChargeEmail($charge);
        $amountRefunded = ($charge->amount_refunded ?? 0) / 100;

        $this->saveLog('stripe_charge_refunded', 'refund', [
            'email' => $email,
            'charge_id' => $charge->id,
            'customer_id' => $charge->customer ?? null,
            'amount_refunded' => $amountRefunded,
            'currency' => $charge->currency ?? null,
            'fully_refunded' => $charge->refunded ?? null,
        ]);

        $this->logLumoraRefundEvent(
            $email,
            'refund_issued',
            $charge->customer ?? null,
            $this->getChargeSubscriptionId($charge),
            [
                'charge_id' => $charge->id,
                'amount_refunded' => $amountRefunded,
                'currency' => $charge->currency ?? null,
            ],
        );
    }

    /**
     * События charge.dispute.created/updated/closed — плательщик оспорил
     * платёж через свой банк (чарджбэк). event->data->object тут — Dispute,
     * а не Charge, и в нём нет email/customer напрямую — только
     * $dispute->charge (id), поэтому подтягиваем сам Charge отдельным
     * запросом.
     */
    private function handleStripeChargeDispute(string $eventType, $dispute): void
    {
        $charge = $this->retrieveChargeForDispute($dispute->charge ?? null);
        $email = $charge ? $this->resolveChargeEmail($charge) : null;
        // 'charge.dispute.created' -> 'created'
        $shortType = str_replace('charge.dispute.', '', $eventType);

        $this->saveLog('stripe_dispute_'.$shortType, 'refund', [
            'email' => $email,
            'dispute_id' => $dispute->id,
            'charge_id' => $dispute->charge ?? null,
            'customer_id' => $charge?->customer ?? null,
            'amount' => ($dispute->amount ?? 0) / 100,
            'currency' => $dispute->currency ?? null,
            'reason' => $dispute->reason ?? null,
            'status' => $dispute->status ?? null,
        ]);

        $this->logLumoraRefundEvent(
            $email,
            'dispute_'.$shortType,
            $charge?->customer ?? null,
            $charge ? $this->getChargeSubscriptionId($charge) : null,
            [
                'dispute_id' => $dispute->id,
                'charge_id' => $dispute->charge ?? null,
                'amount' => ($dispute->amount ?? 0) / 100,
                'reason' => $dispute->reason ?? null,
                'status' => $dispute->status ?? null,
            ],
        );
    }

    /**
     * Общая точка записи refund/dispute-событий в lumora_dispute_events.
     * В отличие от остальных мест, где эта таблица уже пишется (они
     * вызываются только из Lumora-специфичного кода — addEmailLumora,
     * createStripeSubscription, handleStripeInvoiceFirstPayment),
     * charge.refunded/charge.dispute.* прилетают на ВСЕ платежи аккаунта,
     * не только Lumora — поэтому явно резолвим Subscription и проверяем
     * LumoraSubscription::isLumora(), чтобы не засорять
     * Lumora-evidence-трейл чужими рефандами/чарджбэками.
     */
    private function logLumoraRefundEvent(?string $email, string $eventType, ?string $customerId, ?string $subscriptionId, array $payload): void
    {
        if (! $email || ! $subscriptionId) {
            return;
        }

        try {
            $subscription = StripeSubscription::retrieve($subscriptionId);
        } catch (\Throwable $e) {
            $this->saveLog('lumora_dispute_event_error', 'refund', $e->getMessage());

            return;
        }

        if (! LumoraSubscription::isLumora($subscription)) {
            return;
        }

        try {
            $this->lumoraDisputeEventRepository->logEvent([
                'email' => $email,
                'event_type' => $eventType,
                'stripe_customer_id' => $customerId,
                'stripe_subscription_id' => $subscriptionId,
                'payload' => $payload,
            ]);
        } catch (\Throwable $e) {
            $this->saveLog('lumora_dispute_event_error', 'refund', $e->getMessage());
        }
    }

    /**
     * В API-версии аккаунта (2026-05-27.dahlia) у Charge/PaymentIntent
     * больше нет прямого поля invoice (тот же класс проблемы, что и с
     * Invoice->subscription — см. getInvoiceSubscriptionId). Id инвойса
     * теперь лежит в PaymentIntent->payment_details->order_reference —
     * обнаружено по реальному Charge/PaymentIntent на этом аккаунте, где
     * ни charge->invoice, ни paymentIntent->invoice не существуют вовсе.
     * Charge без payment_intent или без order_reference-инвойса (разовый
     * платёж вне подписки) — легитимный случай, возвращаем null.
     */
    private function getChargeSubscriptionId(Charge $charge): ?string
    {
        if (empty($charge->payment_intent)) {
            return null;
        }

        try {
            $paymentIntent = PaymentIntent::retrieve($charge->payment_intent);
            $invoiceId = $paymentIntent->payment_details->order_reference ?? null;

            if (! $invoiceId || ! str_starts_with($invoiceId, 'in_')) {
                return null;
            }

            $invoice = Invoice::retrieve($invoiceId);

            return $this->getInvoiceSubscriptionId($invoice);
        } catch (\Throwable $e) {
            $this->saveLog('stripe_dispute_invoice_retrieve_error', 'refund', $e->getMessage());

            return null;
        }
    }

    private function retrieveChargeForDispute(?string $chargeId): ?Charge
    {
        if (! $chargeId) {
            return null;
        }

        try {
            return Charge::retrieve($chargeId);
        } catch (\Throwable $e) {
            $this->saveLog('stripe_dispute_charge_retrieve_error', 'refund', $e->getMessage());

            return null;
        }
    }

    /**
     * billing_details->email/receipt_email часто пустые для подписочных
     * платежей (карта собрана через Payment Element без явного email на
     * самом Charge — см. handleStripeChargeSucceeded, где та же пара полей
     * используется без доп. фолбэка). Для refund/dispute evidence-трейла
     * это критичнее, чем для обычного лога успешного списания, поэтому
     * дополнительно подтягиваем email с Customer.
     */
    private function resolveChargeEmail(Charge $charge): ?string
    {
        if ($email = $charge->billing_details->email ?? $charge->receipt_email ?? null) {
            return $email;
        }

        if (empty($charge->customer)) {
            return null;
        }

        try {
            return Customer::retrieve($charge->customer)->email ?? null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function handleIdexActivate($msisdn, $msisdnAlias, $operatorData, $serviceData, $price, $requestId, $coreClickId, $statusId): void
    {
        $userFlagId = $this->userFlagRepository->addAndGetUserFlag(self::getRandomString(6));
        $lidId = $this->deliveryChargeSMSRepository->createDeliveryChargeSms(
            $serviceData['serviceId'],
            1,
            $requestId,
            $coreClickId['session_id'],
            $msisdn,
            $msisdnAlias,
            $serviceData['keyword'],
            'U '.$serviceData['keyword'],
            $operatorData['id'],
            $userFlagId,
            now(),
        );

        $this->deliveryMessageSMSRepository->createDeliveryMessageSMSSub(
            $requestId,
            $coreClickId['session_id'],
            $statusId,
            1,
            now(),
            $price,
            0,
        );

        $clickIdLog = $this->clickIdRepository->getClickIdFromLog($coreClickId['click_id'] ?? null);
        if (isset($clickIdLog)) {
            $clickIdId = $this->clickIdRepository->createClickId(
                $clickIdLog['core_click_id'],
                $clickIdLog['binom_click_id'],
                $clickIdLog['partner_click_id'],
                $clickIdLog['partner_id'],
                $clickIdLog['pub_id'],
                $clickIdLog['source_id'],
                $clickIdLog['company_id'],
                $clickIdLog['come_in_time'],
                now()->toDateTimeString(),
                $clickIdLog['sub_1'],
                $clickIdLog['sub_2'],
                $clickIdLog['sub_3'],
                $clickIdLog['sub_4'],
                $clickIdLog['sub_5'],
                $clickIdLog['sub_6'],
                $clickIdLog['is_api'],
                $clickIdLog['os'],
            );

            $this->deliveryChargeSMSRepository->updateIdClickId($coreClickId['session_id'], $clickIdId);
            $this->sendPostBack($clickIdLog, $serviceData, $operatorData['code'], $lidId, $coreClickId['disable_postback'] ?? 0);
        }
    }

    /**
     * Отписка/блокировка подписки IDEX (статус BLD-SB).
     *
     * Пишет запись в историю сообщений с типом 4 ("отписка") и
     * помечает сессию отписанной через updateIsUnsubscribed.
     */
    private function handleDeactivate($price, $requestId, $coreClickId, $statusId): void
    {
        $this->deliveryMessageSMSRepository->createDeliveryMessageSMSSub(
            $requestId,
            $coreClickId['session_id'],
            $statusId,
            4,
            now(),
            $price,
            0,
        );

        $this->deliveryChargeSMSRepository->updateIsUnsubscribed($coreClickId['session_id']);
    }

    /**
     * Отправка постбэка партнёру/аффилиату о конверсии (аналог того,
     * что для Stripe-флоу пока не реализовано — там письмо уходит юзеру,
     * а не постбэк партнёру, см. sendWelcomeEmail выше).
     *
     * Общая логика:
     * 1. Собирает payload и запрашивает у "capa"-сервиса (capa.novacore.example)
     *    актуальную ставку (rate) за лид — если конверсия не скрытая ($hidden).
     * 2. Проверяет softcap/hardcap партнёра — при достижении софткапа шлёт
     *    уведомление в Telegram, при превышении хардкапа обнуляет ставку
     *    и отключает постбэк (чтобы не платить сверх лимита).
     * 3. Сохраняет итоговую ставку в click_ids (updateClickIdsRate).
     * 4. В зависимости от того, пришёл ли клик через API (is_api) или
     *    через обычный лендинг, шлёт постбэк на разные партнёрские URL
     *    (svc-b.example для API-кликов, svc-w.example — для остальных).
     */
    private function sendPostBack(?array $clickIdLog, array $serviceData, string $operatorName, int|string $lidId, int|bool $hidden): void
    {
        $this->saveLog('postBackApi'.__CLASS__.', method: '.__FUNCTION__, 'post_back', [
            'clickIdLog' => $clickIdLog,
            'serviceData' => $serviceData,
            'operatorName' => $operatorName,
            'lidId' => $lidId,
        ]);

        // Payload для capa-сервиса: страна/агрегатор/оператор/сервис/партнёр.
        $payload = implode('|', [
            env('AGGREGATOR_NAME', 'Idex'),
            env('COUNTRY_NAME', 'KSA'),
            $operatorName,
            $serviceData['businessNumber'],
            $serviceData['serviceName'],
            $clickIdLog['company_id'],
            $clickIdLog['partner_id'],
            $clickIdLog['pub_id'],
        ]);

        $this->saveLog('payload'.__CLASS__.', method: '.__FUNCTION__, 'post_back', $payload);

        $disable_postback = 0;
        $event30 = 0;
        $result = [];

        if ($hidden) {
            // Скрытая конверсия (например, дубль/подозрительный трафик) —
            // постбэк не отправляем и ставку не запрашиваем.
            $disable_postback = 1;
            $event30 = 1;
        } else {
            // Спрашиваем у capa-сервиса, какая ставка полагается за этот лид
            // (с учётом текущих капов партнёра).
            $result = Http::asForm()->post('https://capa.novacore.example/api/pb/rate', [
                'key' => config('capa.key'),
                'payload' => $payload,
            ])->json() ?? [];
        }

        $rate = $result['rate'] ?? 0;

        // Софткап достигнут — предупреждаем в Telegram (но постбэк
        // продолжаем слать как обычно).
        if (! empty($result['soft_cap']) && $result['leads'] == $result['soft_cap']) {
            $mess = "\nCountry: KSA Idex".
                "\nAffiliate: ".$clickIdLog['partner_id'].
                "\naff_pid: ".$clickIdLog['pub_id'].
                "\nMessage: softcap is reached  = ".$result['soft_cap'].
                "\nhardcap  = ".$result['hard_cap'];
            $this->sendTelegramMessage($mess, '-778842455');
            if ($clickIdLog['partner_id'] == 3) {
                $this->sendTelegramMessage($mess, '');
            }
        }

        // Хардкап превышен — обнуляем ставку и полностью отключаем постбэк
        // по этому лиду (чтобы не платить партнёру сверх лимита).
        if (! empty($result['hard_cap']) && ($result['leads'] > $result['hard_cap'])) {
            $disable_postback = 1;
            $event30 = 1;
            $rate = 0;
        }

        $this->clickIdRepository->updateClickIdsRate($rate, $lidId, $disable_postback, 1);

        if ($clickIdLog['is_api']) {
            // Клик пришёл через API-интеграцию (is_api=1) — постбэк
            // уходит на svc-b.example, используя binom_click_id.
            $postBackLink = str_replace(
                ['{cnv_id}', '{payout}', '{disable_postback}', '{event30}'],
                [$clickIdLog['binom_click_id'], $rate, $disable_postback, $event30],
                'https://svc-b.example/c2bpl8k.php?cnv_id={cnv_id}&payout={payout}&disable_postback={disable_postback}&event30={event30}',
            );

            Http::get($postBackLink);
            $this->saveLog('postBackApi'.__CLASS__.', method: '.__FUNCTION__, 'post_back', $postBackLink);

            if (! $disable_postback) {
                // Дополнительно отправляем данные о ставке во внутренний
                // сервис учёта ставок rates-admin.example (не для партнёра,
                // а для собственной аналитики/админки).
                $dataPostback = [
                    'country' => 'KSA',
                    'services' => $serviceData['serviceName'],
                    'partner' => $clickIdLog['partner_id'],
                    'pub' => $clickIdLog['pub_id'],
                    'clickId' => $clickIdLog['partner_click_id'],
                    'rate' => $rate,
                    'operatorName' => $operatorName,
                    'service_id' => $serviceData['serviceName'],
                ];

                $json = Http::post('https://rates-admin.example/api/get_rate', $dataPostback)->json();
                $this->saveLog('postBackApi'.__CLASS__.', method: '.__FUNCTION__, 'post_back', $json);
            }

        } else {
            // Клик пришёл не через API (обычный лендинг) — постбэк
            // уходит на другой партнёрский URL — svc-w.example.
            $postBackLink = str_replace(
                ['{network_token}', '{payout}', '{disable_postback}', '{event30}'],
                [$clickIdLog['binom_click_id'], $rate, $disable_postback, $event30],
                'https://svc-w.example/click?cnv_id={network_token}&payout={payout}&disable_postback={disable_postback}&event30={event30}',
            );

            $this->saveLog('input', 'post_back', $postBackLink);
            $output = Http::get($postBackLink)->body();
            $this->saveLog('output'.__CLASS__.', method: '.__FUNCTION__, 'post_back', json_encode($output));
        }
    }
}
