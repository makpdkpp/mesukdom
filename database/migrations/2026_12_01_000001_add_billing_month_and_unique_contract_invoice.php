<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->string('billing_month', 7)->nullable()->after('invoice_no');
        });

        DB::table('invoices')
            ->whereNotNull('contract_id')
            ->orderBy('id')
            ->chunkById(500, function ($invoices): void {
                foreach ($invoices as $invoice) {
                    $issuedAt = $invoice->issued_at ?: $invoice->created_at;
                    $dueDate = $invoice->due_date;

                    // Old late-entered bills are best attributed to their due month;
                    // invoices due in a future month remain attributed to issue month.
                    $monthSource = $issuedAt;
                    if (! $monthSource || ($dueDate && Carbon::parse($monthSource)->gt(Carbon::parse($dueDate)))) {
                        $monthSource = $dueDate;
                    }

                    if (! $monthSource) {
                        continue;
                    }

                    $billingMonth = Carbon::parse($monthSource)->format('Y-m');
                    DB::table('invoices')->where('id', $invoice->id)->update(['billing_month' => $billingMonth]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropColumn('billing_month');
        });
    }
};
