<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OneLinkTestVoucherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * POST /api/onelink-test/vouchers - creates the BOP test vouchers. For our own use, not BOP's.
 *
 * Needs ONELINK_TEST_KEY in .env, sent as the X-Test-Key header. Never runs in production.
 */
class OneLinkTestVoucherController extends Controller
{
    public function store(Request $request, OneLinkTestVoucherService $vouchers): JsonResponse
    {
        $key = (string) config('onelink.test_key');

        // Not set up on this server: behave as if the endpoint does not exist.
        abort_if($key === '', 404);

        if (!hash_equals($key, (string) $request->header('X-Test-Key'))) {
            return response()->json(['message' => 'Invalid X-Test-Key'], 401);
        }

        if (app()->environment('production')) {
            return response()->json(['message' => 'Refused: APP_ENV is production. Test vouchers are only for staging or local.'], 403);
        }

        try {
            $scenarios = $vouchers->generate($request->boolean('reset'));
        } catch (RuntimeException $e) {
            report($e);

            // Database errors are RuntimeExceptions too; keep their SQL out of the reply.
            $message = $e instanceof \PDOException
                ? 'Database error. Run "php artisan migrate", then see storage/logs/laravel.log.'
                : $e->getMessage();

            return response()->json(['message' => $message], 500);
        }

        return response()->json([
            'message'     => 'Test vouchers are ready',
            'inquiry_url' => url('/api/onelink/inquiry'),
            'payment_url' => url('/api/onelink/payment'),
            'scenarios'   => $scenarios,
        ], 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
