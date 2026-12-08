<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A gateway transaction id (MoMo transId, VNPay vnp_TransactionNo) may be recorded only once per
 * gateway. This is the database backstop for IPN idempotency.
 *
 * Existing duplicates: the oldest row (lowest id) keeps the id; later rows are kept for audit (their
 * raw_response still contains the id) but their gateway_transaction_id is set to NULL, which the
 * unique index allows multiple times.
 */
return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('payment_transactions')
            ->select('gateway', 'gateway_transaction_id')
            ->whereNotNull('gateway_transaction_id')
            ->groupBy('gateway', 'gateway_transaction_id')
            ->havingRaw('count(*) > 1')
            ->get();

        foreach ($duplicates as $dup) {
            $keepId = DB::table('payment_transactions')
                ->where('gateway', $dup->gateway)
                ->where('gateway_transaction_id', $dup->gateway_transaction_id)
                ->min('id');

            DB::table('payment_transactions')
                ->where('gateway', $dup->gateway)
                ->where('gateway_transaction_id', $dup->gateway_transaction_id)
                ->where('id', '!=', $keepId)
                ->update(['gateway_transaction_id' => null]);
        }

        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->unique(['gateway', 'gateway_transaction_id'], 'payment_transactions_gateway_transaction_unique');
        });
    }

    public function down(): void
    {
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->dropUnique('payment_transactions_gateway_transaction_unique');
        });
    }
};
