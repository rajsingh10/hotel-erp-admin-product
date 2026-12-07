<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Transaction;
use App\Services\BillingAnchorService;
use Carbon\Carbon;
use Tests\TestCase;

class RenewalFlowTest extends TestCase
{
    public function test_three_month_overdue_renewal_preserves_anchor_and_active_cycle(): void
    {
        $plan = new Plan([
            'name' => 'hotel-test-basic',
            'duration' => 'month',
            'billing_anchor_day' => 1,
            'start_date' => '2026-09-01',
            'end_date' => '2026-10-01',
            'renewal_price' => 290.00,
            'price' => 290.00,
        ]);

        $service = new BillingAnchorService();
        $schedule = $service->calculateRenewalSchedule($plan, Carbon::parse('2026-12-04'));

        $this->assertSame(1, $schedule['billing_anchor_day']);
        $this->assertSame('2026-10-01', $schedule['previous_end_date']);
        $this->assertSame('2026-12-01', $schedule['suggested_start_date']);
        $this->assertSame('2027-01-01', $schedule['suggested_end_date']);
        $this->assertSame('2026-10-01', $schedule['coverage_start_date']);
        $this->assertSame('2027-01-01', $schedule['coverage_end_date']);
        $this->assertSame(3, $schedule['total_cycles']);
        $this->assertSame(2, $schedule['overdue_cycles']);
        $this->assertSame(290.0, $schedule['unit_renewal_price']);
        $this->assertSame(870.0, $schedule['expected_base_amount']);
        $this->assertNotSame($schedule['suggested_start_date'], $schedule['suggested_end_date']);
    }

    public function test_plan_and_transaction_date_casts_use_ymd_without_utc_shift(): void
    {
        $plan = new Plan([
            'start_date' => '2026-09-01',
            'end_date' => '2027-01-01',
        ]);
        $planArr = $plan->toArray();
        $this->assertSame('2026-09-01', $planArr['start_date']);
        $this->assertSame('2027-01-01', $planArr['end_date']);

        $tx = new Transaction([
            'cycles_charged' => 3,
            'unit_amount' => 290.00,
            'discount_amount' => 0.00,
            'anchor_mode' => 'keep_anchor_charge_all',
            'period_start' => '2026-10-01',
            'period_end' => '2027-01-01',
            'payment_date' => '2026-12-04',
        ]);
        $txArr = $tx->toArray();
        $this->assertSame('2026-10-01', $txArr['period_start']);
        $this->assertSame('2027-01-01', $txArr['period_end']);
        $this->assertSame('2026-12-04', $txArr['payment_date']);
        $this->assertSame(3, $txArr['cycles_charged']);
    }
}
