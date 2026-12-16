<?php

namespace Tests\Feature;

use App\Models\ChallanPayment;
use App\Models\FeeChallan;
use App\Models\GeneralSetting;
use App\Models\OneLinkLog;
use App\Models\Parant;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OneLinkTestVoucherTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'onelink.enabled' => true, 'onelink.token' => 'bank-token', 'onelink.allowed_ips' => ['*'],
            'onelink.bank_mnemonic' => '', 'onelink.rate_limit' => 500, 'onelink.test_key' => 'setup-key',
        ]);
        GeneralSetting::create(['name' => 'DPS', 'account_no' => '1', 'one_bill_prefix' => '10045', 'late_fee_fine' => 700]);
        Carbon::setTestNow(Carbon::create(2026, 12, 16, 10, 0, 0, 'Asia/Karachi'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function generate(array $body = [], string $key = 'setup-key')
    {
        return $this->postJson('/api/onelink-test/vouchers', $body, ['X-Test-Key' => $key]);
    }

    private function bank(string $endpoint, array $payload)
    {
        return $this->postJson("/api/onelink/{$endpoint}", $payload, ['Authorization' => 'Bearer bank-token']);
    }

    public function test_off_without_key_and_rejects_wrong_key(): void
    {
        $this->generate([], 'wrong')->assertStatus(401);
        config(['onelink.test_key' => '']);
        $this->generate([], '')->assertNotFound();
        $this->assertSame(0, FeeChallan::count());
    }

    public function test_refused_in_production(): void
    {
        $this->app['env'] = 'production';
        $this->generate()->assertForbidden();
        $this->assertSame(0, FeeChallan::count());
    }

    public function test_generated_payloads_work_against_the_real_endpoints(): void
    {
        $scenarios = $this->generate()->assertOk()->json('scenarios');

        $this->assertSame(['valid', 'invalid', 'expired', 'late'], array_keys($scenarios));
        $this->assertSame(30, FeeChallan::count());
        $this->assertSame(0, OneLinkLog::count());

        foreach ($scenarios as $name => $scenario) {
            $this->assertCount(10, $scenario['vouchers']);
            foreach ($scenario['vouchers'] as $v) {
                $this->bank('inquiry', $v['inquiry_request'])->assertOk()->assertExactJson($v['inquiry_response']);
                $this->assertSame($scenario['expected_response_code'], $v['inquiry_response']['response_code']);
                $this->assertSame(in_array($name, ['valid', 'late'], true), $v['payment_request'] !== null);
                if ($v['payment_request']) {
                    $this->bank('payment', $v['payment_request'])->assertJson(['response_code' => '00']);
                    $this->bank('inquiry', $v['inquiry_request'])->assertJson(['response_code' => '02']);
                }
            }
        }

        $late = $scenarios['late']['vouchers'][0]['inquiry_response'];
        $this->assertSame([25100, 25800, 700, '20261130'], [$late['amount_within_dueDate'], $late['amount_receivable'], $late['late_fee'], $late['due_date']]);
    }

    public function test_second_call_keeps_paid_vouchers_and_reset_reopens_them(): void
    {
        $pay = $this->generate()->json('scenarios.valid.vouchers.0.payment_request');
        $this->bank('payment', $pay)->assertJson(['response_code' => '00']);

        $this->generate()->assertOk()
            ->assertJsonPath('scenarios.valid.vouchers.0.inquiry_response.response_code', '02')
            ->assertJsonPath('scenarios.valid.vouchers.0.payment_request', null);
        $this->assertSame(1, ChallanPayment::count());

        // A month later the dates move on and nothing is duplicated.
        Carbon::setTestNow(Carbon::create(2027, 1, 31, 10, 0, 0, 'Asia/Karachi'));
        $this->generate(['reset' => true])->assertOk()
            ->assertJsonPath('scenarios.valid.vouchers.0.inquiry_response.response_code', '00')
            ->assertJsonPath('scenarios.valid.vouchers.0.inquiry_response.due_date', '20270430');
        $this->assertSame(0, ChallanPayment::withTrashed()->count());
        $this->assertSame([30, 30, 10], [FeeChallan::withTrashed()->count(), Student::count(), Parant::count()]);
    }

    public function test_never_touches_a_real_students_challan(): void
    {
        $parent  = Parant::create(['father_name' => 'Real', 'father_nic' => '3520112345671', 'password' => 'x', 'occupation' => 'x', 'address' => 'x', 'contact_no' => '03001234567']);
        $student = Student::create(['parent_id' => $parent->id, 'name' => 'Real', 'date_of_birth' => '2015-01-01', 'gender' => 'Male', 'status' => 'active']);
        FeeChallan::create(['student_id' => $student->id, 'month' => '2026-12', 'challan_no' => '40000003', 'status' => 'pending',
            'issue_date' => '2026-12-01', 'due_date' => '2026-12-10', 'total_amount' => 999, 'amount_after_due_date' => 999]);

        $this->generate(['reset' => true])->assertStatus(500)->assertJsonFragment(['message' => 'Challan number 40000003 belongs to a real student. Nothing was changed.']);
        $this->assertSame([1, 1], [FeeChallan::count(), Student::count()]);
        $this->assertEquals(999, FeeChallan::first()->total_amount);
    }
}
