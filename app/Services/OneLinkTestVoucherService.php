<?php

namespace App\Services;

use App\Http\Controllers\Api\OneLinkController;
use App\Models\ChallanPayment;
use App\Models\FeeChallan;
use App\Models\FeeChallanItem;
use App\Models\GeneralSetting;
use App\Models\Parant;
use App\Models\Student;
use App\Support\OneLinkResponse as R;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Creates the dummy vouchers BOP asked for to test the 1LINK API (test environments only).
 *
 *   valid    20000001-20000010  pending, due date in the future
 *   invalid  90000001-90000010  deliberately NOT created
 *   expired  30000001-30000010  status "expired"
 *   late     40000001-40000010  pending, due date passed (late fee applies)
 *
 * Portal challan numbers start with 1 (FeeChallan::formatChallanNo), so these never clash.
 * Only records owned by the dummy "UAT-" students are ever changed.
 */
class OneLinkTestVoucherService
{
    public const PER_SCENARIO = 10;

    private const FIRST_NUMBER = [
        'valid'   => 20000001,
        'invalid' => 90000001,
        'expired' => 30000001,
        'late'    => 40000001,
    ];

    private const EXPECTED_CODE = [
        'valid'   => R::SUCCESS,
        'invalid' => R::VOUCHER_INVALID,
        'expired' => R::VOUCHER_EXPIRED,
        'late'    => R::SUCCESS,
    ];

    private const DEFAULT_LATE_FEE = 500;

    public function __construct(private OneLinkBillService $bills, private OneLinkController $api)
    {
    }

    /**
     * Create the vouchers, or refresh the existing ones. Vouchers BOP has already paid stay
     * paid unless $reset is true, which removes their test payments and makes them unpaid again.
     */
    public function generate(bool $reset = false): array
    {
        DB::transaction(function () use ($reset) {
            foreach (['valid', 'expired', 'late'] as $scenario) {
                for ($i = 1; $i <= self::PER_SCENARIO; $i++) {
                    $this->saveVoucher($scenario, $i, $reset);
                }
            }
        });

        return $this->payloads();
    }

    private function saveVoucher(string $scenario, int $i, bool $reset): void
    {
        $student = $this->student($scenario, $i);
        $number  = $this->number($scenario, $i);
        $challan = FeeChallan::withTrashed()->where('challan_no', $number)->first();

        if ($challan && (int) $challan->student_id !== (int) $student->id) {
            throw new RuntimeException("Challan number {$number} belongs to a real student. Nothing was changed.");
        }

        if ($challan && $challan->status === 'approved' && !$challan->trashed() && !$reset) {
            return;
        }

        $challan ??= new FeeChallan(['student_id' => $student->id, 'challan_no' => $number]);

        if ($challan->exists) {
            ChallanPayment::withTrashed()->where('fee_challan_id', $challan->id)->forceDelete();
        }

        $today = $this->bills->now()->startOfDay();
        [$month, $dueDate] = match ($scenario) {
            'valid'   => [$today->copy()->startOfMonth(), $today->copy()->addMonthsNoOverflow(3)],
            'late'    => [$today->copy()->startOfMonth()->subMonth(), $today->copy()->startOfMonth()->subDay()],
            'expired' => [$today->copy()->startOfMonth()->subMonths(2), $today->copy()->startOfMonth()->subMonth()->subDay()],
        };

        $amount  = 25000 + ($i * 100); // a different amount per voucher, so mix-ups are easy to spot
        $lateFee = (float) (GeneralSetting::first()?->late_fee_fine ?? 0) ?: self::DEFAULT_LATE_FEE;

        $challan->fill([
            'month'                 => $month->format('Y-m'),
            'include_admission_fee' => false,
            'status'                => $scenario === 'expired' ? FeeChallan::STATUS_EXPIRED : 'pending',
            'issue_date'            => $month->toDateString(),
            'due_date'              => $dueDate->toDateString(),
            'total_amount'          => $amount,
            'amount_after_due_date' => $amount + $lateFee,
            'note'                  => 'BOP / 1LINK test voucher',
        ]);
        $challan->deleted_at = null;
        $challan->save();

        FeeChallanItem::updateOrCreate(
            ['fee_challan_id' => $challan->id, 'fee_item_id' => 0],
            ['fee_item_name' => 'Tuition Fee (test)', 'amount' => $amount],
        );
    }

    /**
     * One student per voucher: fee_challans is unique on (student_id, month).
     * "inactive" keeps them out of the daily fee:generate run.
     */
    private function student(string $scenario, int $i): Student
    {
        $no = str_pad((string) $i, 2, '0', STR_PAD_LEFT);

        $parent = Parant::firstOrCreate(['father_nic' => "UAT-{$no}"], [
            'father_name' => "Test Father {$no}",
            'password'    => Hash::make(Str::random(40)), // nobody can sign in with it
            'occupation'  => 'Test',
            'address'     => 'Test data for BOP',
            'contact_no'  => "UAT-{$no}",
        ]);

        return Student::firstOrCreate(['register_no' => 'UAT-' . strtoupper($scenario) . "-{$no}"], [
            'parent_id'     => $parent->id,
            'name'          => 'Test ' . ucfirst($scenario) . " {$no}",
            'date_of_birth' => '2015-01-01',
            'gender'        => 'Male',
            'status'        => 'inactive',
        ]);
    }

    private function number(string $scenario, int $i): string
    {
        return (string) (self::FIRST_NUMBER[$scenario] + $i - 1);
    }

    /**
     * Sample request and response per voucher. Responses come from the real inquiry code.
     */
    private function payloads(): array
    {
        $now       = $this->bills->now();
        $scenarios = [];

        foreach (array_keys(self::FIRST_NUMBER) as $scenario) {
            $vouchers = [];

            for ($i = 1; $i <= self::PER_SCENARIO; $i++) {
                $number   = $this->number($scenario, $i);
                $request  = [
                    'consumer_number' => $number,
                    'bank_mnemonic'   => (string) (config('onelink.bank_mnemonic') ?: 'BOP'),
                    'channel'         => 1,
                ];
                $response = $this->inquire($request);
                $code     = $response['response_code'];

                if ($code !== self::EXPECTED_CODE[$scenario] && $code !== R::ALREADY_PAID) {
                    throw new RuntimeException("Voucher {$number} ({$scenario}) answers {$code} instead of " . self::EXPECTED_CODE[$scenario] . '.');
                }

                $vouchers[] = [
                    'consumer_number'  => $number,
                    'inquiry_request'  => $request,
                    'inquiry_response' => $response,
                    'payment_request'  => $code === R::SUCCESS ? $this->paymentRequest($request, $response, $now) : null,
                ];
            }

            $scenarios[$scenario] = [
                'expected_response_code' => self::EXPECTED_CODE[$scenario],
                'count'                  => count($vouchers),
                'vouchers'               => $vouchers,
            ];
        }

        return $scenarios;
    }

    /**
     * Ask the live inquiry endpoint code, then roll back so onelink_logs only holds BOP's calls.
     */
    private function inquire(array $payload): array
    {
        DB::beginTransaction();

        try {
            return $this->api->inquiry(Request::create('/api/onelink/inquiry', 'POST', $payload))->getData(true);
        } finally {
            DB::rollBack();
        }
    }

    private function paymentRequest(array $inquiry, array $response, Carbon $now): array
    {
        return [
            'consumer_number'    => $inquiry['consumer_number'],
            'bank_mnemonic'      => $inquiry['bank_mnemonic'],
            'transaction_amount' => $response['amount_receivable'],
            'tran_auth_id'       => 'TEST' . $inquiry['consumer_number'],
            'tran_date'          => $now->format('Ymd'),
            'tran_time'          => $now->format('His'),
            'channel'            => $inquiry['channel'],
        ];
    }
}
