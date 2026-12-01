<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Console\Commands\GenerateMonthlyInvoices;
use App\Models\Contract;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Room;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Illuminate\Support\Carbon;
use Tests\TestCase;

final class TenantContextRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_owned_queries_fail_closed_when_context_is_empty(): void
    {
        $tenantA = Tenant::query()->create(['name' => 'Scope A', 'status' => 'active']);
        $tenantB = Tenant::query()->create(['name' => 'Scope B', 'status' => 'active']);
        $this->createInvoice($tenantA, 'INV-SCOPE-A');
        $this->createInvoice($tenantB, 'INV-SCOPE-B');

        app(TenantContext::class)->set(null);

        $this->assertSame(0, Invoice::query()->count());
        $this->assertSame(0, Invoice::query()->whereNotNull('tenant_id')->count());
    }

    public function test_tenant_context_scopes_queries_and_system_access_must_be_explicit(): void
    {
        $tenantA = Tenant::query()->create(['name' => 'Scope A', 'status' => 'active']);
        $tenantB = Tenant::query()->create(['name' => 'Scope B', 'status' => 'active']);
        $this->createInvoice($tenantA, 'INV-SCOPE-A');
        $this->createInvoice($tenantB, 'INV-SCOPE-B');

        app(TenantContext::class)->set($tenantA);
        $this->assertSame(1, Invoice::query()->count());
        $this->assertSame($tenantA->id, Invoice::query()->value('tenant_id'));

        app(TenantContext::class)->set(null);
        $this->assertSame(2, Invoice::query()->withoutGlobalScope('tenant')->count());
    }

    public function test_tenant_context_overrides_a_submitted_tenant_id(): void
    {
        $tenantA = Tenant::query()->create(['name' => 'Write Scope A', 'status' => 'active']);
        $tenantB = Tenant::query()->create(['name' => 'Write Scope B', 'status' => 'active']);
        app(TenantContext::class)->set($tenantA);

        $invoice = Invoice::query()->create([
            'tenant_id' => $tenantB->id,
            'total_amount' => 1000,
            'due_date' => '2026-04-05',
        ]);

        $this->assertSame($tenantA->id, $invoice->tenant_id);
    }

    public function test_tenant_owned_record_without_context_or_tenant_id_is_rejected(): void
    {
        app(TenantContext::class)->set(null);

        $this->expectException(LogicException::class);

        Invoice::withoutGlobalScopes()->create([
            'total_amount' => 1000,
            'due_date' => '2026-04-05',
        ]);
    }

    public function test_monthly_invoice_command_sets_and_clears_tenant_context_for_each_tenant(): void
    {
        Carbon::setTestNow('2026-04-01 08:00:00');

        $tenantA = $this->createTenantWithActiveContract('Job Scope A', 'JOB-A-101');
        $tenantB = $this->createTenantWithActiveContract('Job Scope B', 'JOB-B-101');
        app(TenantContext::class)->set(null);

        $this->artisan(GenerateMonthlyInvoices::class, ['--month' => '2026-04'])->assertSuccessful();

        $this->assertSame(1, Invoice::withoutGlobalScope('tenant')->where('tenant_id', $tenantA->id)->count());
        $this->assertSame(1, Invoice::withoutGlobalScope('tenant')->where('tenant_id', $tenantB->id)->count());
        $this->assertNull(app(TenantContext::class)->id());
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        app(TenantContext::class)->set(null);

        parent::tearDown();
    }

    private function createInvoice(Tenant $tenant, string $invoiceNo): Invoice
    {
        app(TenantContext::class)->set($tenant);

        return Invoice::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'invoice_no' => $invoiceNo,
            'total_amount' => 1000,
            'water_fee' => 0,
            'electricity_fee' => 0,
            'service_fee' => 0,
            'status' => 'sent',
            'due_date' => '2026-04-05',
        ]);
    }

    private function createTenantWithActiveContract(string $name, string $roomNumber): Tenant
    {
        $tenant = Tenant::query()->create([
            'name' => $name,
            'status' => 'active',
            'plan' => 'trial',
        ]);
        app(TenantContext::class)->set($tenant);

        $room = Room::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'room_number' => $roomNumber,
            'floor' => 1,
            'room_type' => 'Standard',
            'price' => 5000,
            'status' => 'occupied',
        ]);

        $customer = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'room_id' => $room->id,
            'name' => 'Resident '.$roomNumber,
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
}
