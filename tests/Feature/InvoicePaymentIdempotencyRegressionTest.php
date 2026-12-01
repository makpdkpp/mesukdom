<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Console\Commands\GenerateMonthlyInvoices;
use App\Models\Contract;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Http;
use Illuminate\Database\QueryException;
use Tests\TestCase;

final class InvoicePaymentIdempotencyRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_monthly_invoice_generation_skips_legacy_invoice_for_target_month(): void
    {
        // Simulate a late-entered legacy bill whose issue/creation date differs from its due month.
        Carbon::setTestNow('2026-12-01 08:00:00');
        $tenant = $this->createTenantWithActiveContract();
        $contract = Contract::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();

        $legacyInvoice = Invoice::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'contract_id' => $contract->id,
            'customer_id' => $contract->customer_id,
            'room_id' => $contract->room_id,
            'total_amount' => 5000,
            'water_fee' => 0,
            'electricity_fee' => 0,
            'service_fee' => 0,
            'status' => 'sent',
            'due_date' => '2026-04-05',
        ]);

        if (Schema::hasColumn('invoices', 'billing_month')) {
            DB::table('invoices')->where('id', $legacyInvoice->id)->update(['billing_month' => null]);
        }

        $this->artisan(GenerateMonthlyInvoices::class, ['--month' => '2026-04'])->assertSuccessful();
        $this->artisan(GenerateMonthlyInvoices::class, ['--month' => '2026-04'])->assertSuccessful();

        $this->assertSame(
            1,
            Invoice::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('contract_id', $contract->id)->count()
        );
    }

    public function test_resident_reposting_slip_reuses_the_pending_payment_record(): void
    {
        Storage::fake('local');
        Http::preventStrayRequests();
        $invoice = $this->createInvoice();

        $signedUrl = URL::temporarySignedRoute(
            'resident.invoice.pay-slip',
            now()->addMinutes(10),
            ['invoice' => $invoice->public_id]
        );

        foreach (['first.jpg', 'retry.jpg'] as $filename) {
            $this->post($signedUrl, [
                'amount' => '1500.00',
                'payment_date' => now()->toDateString(),
                'slip' => UploadedFile::fake()->image($filename),
            ])->assertRedirect();
        }

        $payments = Payment::withoutGlobalScopes()->where('invoice_id', $invoice->id)->get();
        $this->assertCount(1, $payments);
        $this->assertSame('pending', $payments->sole()->status);
        $this->assertSame('skipped', $payments->sole()->verification_status);
    }

    public function test_database_rejects_a_second_active_payment_for_the_same_invoice(): void
    {
        $invoice = $this->createInvoice();

        Payment::withoutGlobalScopes()->create([
            'tenant_id' => $invoice->tenant_id,
            'invoice_id' => $invoice->id,
            'amount' => 1500,
            'payment_date' => now()->toDateString(),
            'method' => 'manual',
            'status' => 'pending',
        ]);

        $this->expectException(QueryException::class);

        Payment::withoutGlobalScopes()->create([
            'tenant_id' => $invoice->tenant_id,
            'invoice_id' => $invoice->id,
            'amount' => 1500,
            'payment_date' => now()->toDateString(),
            'method' => 'manual',
            'status' => 'pending',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function createTenantWithActiveContract(): Tenant
    {
        $tenant = Tenant::query()->create([
            'name' => 'Legacy Invoice Dorm',
            'status' => 'active',
            'plan' => 'trial',
        ]);
        app(TenantContext::class)->set($tenant);

        $room = Room::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'room_number' => 'LEGACY-101',
            'floor' => 1,
            'room_type' => 'Standard',
            'price' => 5000,
            'status' => 'occupied',
        ]);

        $customer = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'room_id' => $room->id,
            'name' => 'Legacy Resident',
        ]);

        Contract::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'room_id' => $room->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'deposit' => 5000,
            'monthly_rent' => 5000,
            'status' => 'active',
        ]);

        return $tenant;
    }

    private function createInvoice(): Invoice
    {
        $tenant = Tenant::query()->create([
            'name' => 'Resident Retry Dorm',
            'status' => 'active',
            'plan' => 'trial',
        ]);
        app(TenantContext::class)->set($tenant);

        return Invoice::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'total_amount' => 1500,
            'water_fee' => 0,
            'electricity_fee' => 0,
            'service_fee' => 0,
            'status' => 'sent',
            'due_date' => now()->addDays(7)->toDateString(),
        ]);
    }
}
