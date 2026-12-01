<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

final class ResidentPaySlipSecurityRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_unsigned_pay_slip_submission_is_rejected(): void
    {
        $invoice = $this->createInvoice();

        $this->post(route('resident.invoice.pay-slip', $invoice->public_id), [])
            ->assertForbidden();
    }

    public function test_signed_invoice_page_renders_a_signed_pay_slip_form_action(): void
    {
        $invoice = $this->createInvoice();
        $invoiceUrl = URL::signedRoute('resident.invoice', ['invoice' => $invoice->public_id]);

        $response = $this->get($invoiceUrl)->assertOk();

        $this->assertMatchesRegularExpression(
            '/action="[^"]*resident\/invoices\/[^"?]+\/pay-slip\?[^" ]*signature=[^" ]+/',
            html_entity_decode($response->getContent(), ENT_QUOTES)
        );
    }

    public function test_signature_for_another_invoice_cannot_authorize_pay_slip_submission(): void
    {
        $invoiceA = $this->createInvoice();
        $invoiceB = $this->createInvoice();
        $signedUrlForA = URL::signedRoute('resident.invoice.pay-slip', ['invoice' => $invoiceA->public_id]);
        $tamperedUrl = str_replace($invoiceA->public_id, $invoiceB->public_id, $signedUrlForA);

        $this->post($tamperedUrl, [])->assertForbidden();
    }

    public function test_pay_slip_submission_route_is_throttled(): void
    {
        $route = Route::getRoutes()->getByName('resident.invoice.pay-slip');

        $this->assertNotNull($route);
        $middleware = collect($route->gatherMiddleware());

        $this->assertTrue(
            $middleware->contains(fn (string $name): bool => str_starts_with($name, 'throttle:')),
            'Resident pay-slip route must have an explicit throttle middleware.'
        );
        $this->assertTrue(
            $middleware->contains('api.monitor'),
            'Resident pay-slip route must retain API monitoring middleware.'
        );
    }

    private function createInvoice(): Invoice
    {
        $tenant = Tenant::query()->create([
            'name' => 'Signed Slip Dorm',
            'status' => 'active',
            'plan' => 'trial',
        ]);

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
