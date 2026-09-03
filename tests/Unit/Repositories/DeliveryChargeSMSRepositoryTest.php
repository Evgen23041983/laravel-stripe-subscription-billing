<?php

namespace Tests\Unit\Repositories;

use App\Repositories\DeliveryChargeSMSRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DeliveryChargeSMSRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private function insertRow(string $msisdn, bool $isUnsubscribed, ?string $unsubscriptionTime = null): void
    {
        DB::table('delivery_charge_smses_sbs')->insert([
            'msisdn' => $msisdn,
            'is_unsubscribed' => $isUnsubscribed,
            'unsubscription_time' => $unsubscriptionTime,
        ]);
    }

    public function test_returns_null_when_no_row_for_msisdn(): void
    {
        $repository = new DeliveryChargeSMSRepository;

        $this->assertNull($repository->findLatestByMsisdn('nobody@example.com'));
    }

    public function test_returns_is_unsubscribed_and_unsubscription_time(): void
    {
        $this->insertRow('subscriber@example.com', true, '2026-08-17 07:24:46');
        $repository = new DeliveryChargeSMSRepository;

        $result = $repository->findLatestByMsisdn('subscriber@example.com');

        $this->assertNotNull($result);
        $this->assertSame(1, (int) $result['is_unsubscribed']);
        $this->assertSame('2026-08-17 07:24:46', $result['unsubscription_time']);
    }

    public function test_returns_the_latest_row_when_email_resubscribed(): void
    {
        $this->insertRow('resubscriber@example.com', true, '2026-08-01 00:00:00');
        $this->insertRow('resubscriber@example.com', false, null);
        $repository = new DeliveryChargeSMSRepository;

        $result = $repository->findLatestByMsisdn('resubscriber@example.com');

        $this->assertSame(0, (int) $result['is_unsubscribed']);
        $this->assertNull($result['unsubscription_time']);
    }
}
