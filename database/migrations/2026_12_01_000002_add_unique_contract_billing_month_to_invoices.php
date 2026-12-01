<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('invoices')
            ->select('tenant_id', 'contract_id', 'billing_month', DB::raw('COUNT(*) as invoice_count'))
            ->whereNotNull('contract_id')
            ->whereNotNull('billing_month')
            ->groupBy('tenant_id', 'contract_id', 'billing_month')
            ->havingRaw('COUNT(*) > 1')
            ->limit(10)
            ->get();

        if ($duplicates->isNotEmpty()) {
            $summary = $duplicates
                ->map(fn (object $row): string => sprintf(
                    'tenant=%d contract=%d month=%s count=%d',
                    $row->tenant_id,
                    $row->contract_id,
                    $row->billing_month,
                    $row->invoice_count,
                ))
                ->implode('; ');

            throw new RuntimeException(
                'Cannot enforce one invoice per tenant, contract, and billing month. Reconcile duplicate invoice records first. Sample groups: '.$summary
            );
        }

        Schema::table('invoices', function (Blueprint $table): void {
            $table->unique(['tenant_id', 'contract_id', 'billing_month'], 'invoices_tenant_contract_billing_month_unique');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropUnique('invoices_tenant_contract_billing_month_unique');
        });
    }
};
