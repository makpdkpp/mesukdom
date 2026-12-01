<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('payments')
            ->select('invoice_id', DB::raw('COUNT(*) as payment_count'))
            ->whereIn('status', ['pending', 'approved'])
            ->groupBy('invoice_id')
            ->havingRaw('COUNT(*) > 1')
            ->limit(10)
            ->get();

        if ($duplicates->isNotEmpty()) {
            $summary = $duplicates
                ->map(fn (object $row): string => sprintf('invoice=%d count=%d', $row->invoice_id, $row->payment_count))
                ->implode('; ');

            throw new RuntimeException(
                'Cannot enforce one active payment per invoice. Reconcile duplicate pending/approved payments first. Sample groups: '.$summary
            );
        }

        Schema::table('payments', function (Blueprint $table): void {
            $table->unsignedBigInteger('active_invoice_id')->nullable()->after('invoice_id');
        });

        DB::table('payments')
            ->whereIn('status', ['pending', 'approved'])
            ->update(['active_invoice_id' => DB::raw('invoice_id')]);

        Schema::table('payments', function (Blueprint $table): void {
            $table->unique('active_invoice_id', 'payments_active_invoice_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropUnique('payments_active_invoice_id_unique');
            $table->dropColumn('active_invoice_id');
        });
    }
};
