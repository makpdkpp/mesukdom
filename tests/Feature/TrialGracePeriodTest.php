<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrialGracePeriodTest extends TestCase
{
    use RefreshDatabase;

    public function test_trial_owner_can_write_before_trial_ends(): void
    {
        $tenant = $this->trialTenant(now()->addDay()->toDateString());
        $owner = $this->owner($tenant);

        $this->assertTrue($tenant->hasPortalAccess());
        $this->assertTrue($tenant->canWrite());

        $this->actingAs($owner)
            ->withSession(['tenant_id' => $tenant->id])
            ->post(route('app.buildings.store'), [
                'name' => 'Trial Building',
                'floor_count' => 3,
                'room_types' => [
                    ['name' => 'Standard', 'price' => 4500],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('buildings', [
            'tenant_id' => $tenant->id,
            'name' => 'Trial Building',
        ]);
    }

    public function test_trial_owner_has_read_only_portal_during_seven_day_grace_period(): void
    {
        $tenant = $this->trialTenant(now()->subDay()->toDateString());
        $owner = $this->owner($tenant);

        $this->actingAs($owner)
            ->withSession(['tenant_id' => $tenant->id])
            ->get('/app/dashboard')
            ->assertOk();

        $this->actingAs($owner)
            ->withSession(['tenant_id' => $tenant->id])
            ->post(route('app.buildings.store'), [])
            ->assertForbidden();

        $this->assertTrue($tenant->isTrialReadOnlyPeriod());
        $this->assertFalse($tenant->canWrite());
    }

    public function test_trial_owner_is_limited_to_billing_after_seven_day_grace(): void
    {
        $tenant = $this->trialTenant(now()->subDays(8)->toDateString());
        $owner = $this->owner($tenant);

        $this->actingAs($owner)
            ->withSession(['tenant_id' => $tenant->id])
            ->get('/app/dashboard')
            ->assertRedirect(route('app.billing'));

        $this->actingAs($owner)
            ->withSession(['tenant_id' => $tenant->id])
            ->get(route('app.billing'))
            ->assertOk();
    }

    public function test_active_paid_subscription_is_not_limited_by_old_trial_end_date(): void
    {
        $plan = Plan::query()->create([
            'name' => 'Paid',
            'slug' => 'paid',
            'price_monthly' => 499,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $tenant = Tenant::query()->create([
            'name' => 'Paid Dorm',
            'plan_id' => $plan->id,
            'plan' => 'paid',
            'status' => 'active',
            'subscription_status' => 'active',
            'trial_ends_at' => now()->subDays(30)->toDateString(),
        ]);
        $owner = $this->owner($tenant);

        $this->assertTrue($tenant->hasPortalAccess());
        $this->assertTrue($tenant->canWrite());

        $this->actingAs($owner)
            ->withSession(['tenant_id' => $tenant->id])
            ->get('/app/dashboard')
            ->assertOk();

        $this->actingAs($owner)
            ->withSession(['tenant_id' => $tenant->id])
            ->post(route('app.buildings.store'), [
                'name' => 'Paid Building',
                'floor_count' => 2,
                'room_types' => [
                    ['name' => 'Standard', 'price' => 5000],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('buildings', [
            'tenant_id' => $tenant->id,
            'name' => 'Paid Building',
        ]);
    }

    public function test_staff_can_view_billing_but_cannot_start_checkout_or_open_stripe_portal(): void
    {
        $tenant = $this->trialTenant(now()->addDay()->toDateString());
        $staff = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'staff',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($staff)
            ->withSession(['tenant_id' => $tenant->id])
            ->get(route('app.billing'))
            ->assertOk();

        $this->actingAs($staff)
            ->withSession(['tenant_id' => $tenant->id])
            ->get(route('app.billing.packages'))
            ->assertOk();

        $this->actingAs($staff)
            ->withSession(['tenant_id' => $tenant->id])
            ->post(route('app.billing.checkout'), [])
            ->assertForbidden();

        $this->actingAs($staff)
            ->withSession(['tenant_id' => $tenant->id])
            ->post(route('app.billing.portal'))
            ->assertForbidden();

        $this->actingAs($staff)
            ->withSession(['tenant_id' => $tenant->id])
            ->get(route('app.billing.success', ['session_id' => 'cs_test_session']))
            ->assertForbidden();
    }

    public function test_staff_can_record_and_approve_resident_payment(): void
    {
        $tenant = Tenant::query()->create([
            'name' => 'Payment Staff Dorm',
            'plan' => 'trial',
            'status' => 'active',
        ]);
        $staff = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'staff',
            'email_verified_at' => now(),
        ]);
        $room = Room::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'room_number' => 'STAFF-101',
            'floor' => 1,
            'room_type' => 'Standard',
            'price' => 4000,
            'status' => 'occupied',
        ]);
        $customer = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'room_id' => $room->id,
            'name' => 'Payment Resident',
        ]);
        $invoice = Invoice::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'room_id' => $room->id,
            'invoice_no' => 'INV-STAFF-001',
            'total_amount' => 4000,
            'status' => 'sent',
            'due_date' => now()->addDays(5)->toDateString(),
        ]);

        $this->actingAs($staff)
            ->withSession(['tenant_id' => $tenant->id])
            ->post(route('app.payments.store'), [
                'invoice_id' => $invoice->id,
                'amount' => 4000,
                'payment_date' => now()->toDateString(),
                'method' => 'manual',
                'status' => 'pending',
            ])
            ->assertRedirect();

        $payment = Payment::withoutGlobalScope('tenant')
            ->where('invoice_id', $invoice->id)
            ->firstOrFail();

        $this->actingAs($staff)
            ->withSession(['tenant_id' => $tenant->id])
            ->patch(route('app.payments.approve', $payment->id))
            ->assertRedirect();

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'tenant_id' => $tenant->id,
            'status' => 'approved',
        ]);
        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'status' => 'paid',
        ]);
    }

    private function trialTenant(string $trialEndsAt): Tenant
    {
        $plan = Plan::query()->create([
            'name' => 'Trial',
            'slug' => 'trial',
            'price_monthly' => 0,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        return Tenant::query()->create([
            'name' => 'Trial Dorm',
            'plan_id' => $plan->id,
            'plan' => 'trial',
            'status' => 'active',
            'subscription_status' => 'trialing',
            'trial_ends_at' => $trialEndsAt,
        ]);
    }

    private function owner(Tenant $tenant): User
    {
        return User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'owner',
            'email_verified_at' => now(),
        ]);
    }
}
