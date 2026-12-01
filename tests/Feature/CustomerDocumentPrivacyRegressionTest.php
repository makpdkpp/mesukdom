<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Console\Commands\MigrateCustomerDocumentsToPrivate;
use App\Models\Customer;
use App\Models\CustomerDocument;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class CustomerDocumentPrivacyRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_document_upload_uses_private_storage_and_authorized_route(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        [$tenant, $customer, $owner] = $this->tenantCustomerAndOwner('Privacy A');

        $this->actingAs($owner)
            ->withSession(['tenant_id' => $tenant->id])
            ->post(route('app.customers.documents.store', $customer), [
                'document_type' => 'id_card',
                'file' => UploadedFile::fake()->createWithContent('identity.pdf', 'private document bytes'),
            ])
            ->assertRedirect();

        $document = CustomerDocument::withoutGlobalScopes()->where('customer_id', $customer->id)->firstOrFail();
        Storage::disk('local')->assertExists($document->file_path);
        Storage::disk('public')->assertMissing($document->file_path);

        $customersPage = $this->actingAs($owner)
            ->withSession(['tenant_id' => $tenant->id])
            ->get(route('app.customers'))
            ->assertOk();
        $customersPage->assertDontSee('/storage/documents/');

        $fileResponse = $this->actingAs($owner)
            ->withSession(['tenant_id' => $tenant->id])
            ->get(route('app.customers.documents.show', [$customer, $document]))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertInstanceOf(BinaryFileResponse::class, $fileResponse->baseResponse);
        $this->assertSame(
            'private document bytes',
            file_get_contents($fileResponse->baseResponse->getFile()->getPathname())
        );
    }

    public function test_guest_cannot_download_customer_document(): void
    {
        Storage::fake('local');
        [$tenant, $customer] = $this->tenantCustomerAndOwner('Privacy Guest');
        $document = $this->createDocument($tenant, $customer);

        $this->get(route('app.customers.documents.show', [$customer, $document]))
            ->assertRedirect();
    }

    public function test_another_tenant_cannot_download_customer_document(): void
    {
        Storage::fake('local');
        [$tenantA, $customerA] = $this->tenantCustomerAndOwner('Privacy Tenant A');
        [$tenantB, , $ownerB] = $this->tenantCustomerAndOwner('Privacy Tenant B');
        $document = $this->createDocument($tenantA, $customerA);

        $this->actingAs($ownerB)
            ->withSession(['tenant_id' => $tenantB->id])
            ->get(route('app.customers.documents.show', [$customerA->id, $document->id]))
            ->assertNotFound();
    }

    public function test_document_must_belong_to_the_customer_in_the_route(): void
    {
        Storage::fake('local');
        [$tenant, $customerA, $owner] = $this->tenantCustomerAndOwner('Privacy Parent');
        $customerB = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Other Resident',
        ]);
        $documentB = $this->createDocument($tenant, $customerB);

        $this->actingAs($owner)
            ->withSession(['tenant_id' => $tenant->id])
            ->get(route('app.customers.documents.show', [$customerA->id, $documentB->id]))
            ->assertNotFound();
    }

    public function test_missing_private_document_returns_not_found(): void
    {
        Storage::fake('local');
        [$tenant, $customer, $owner] = $this->tenantCustomerAndOwner('Privacy Missing');
        $document = $this->createDocument($tenant, $customer);
        Storage::disk('local')->delete($document->file_path);

        $this->actingAs($owner)
            ->withSession(['tenant_id' => $tenant->id])
            ->get(route('app.customers.documents.show', [$customer, $document]))
            ->assertNotFound();
    }

    public function test_legacy_document_migration_dry_run_does_not_change_files_or_record(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        [$tenant, $customer] = $this->tenantCustomerAndOwner('Legacy Dry Run');
        [$document, $publicPath] = $this->createLegacyDocument($tenant, $customer);

        $this->artisan(MigrateCustomerDocumentsToPrivate::class)
            ->expectsOutputToContain('Dry run: 1 migrated, 0 missing, 0 failed.')
            ->assertSuccessful();

        Storage::disk('public')->assertExists($publicPath);
        Storage::disk('local')->assertMissing($this->privateDocumentPath($document));
        $this->assertSame($publicPath, $document->fresh()->file_path);
    }

    public function test_legacy_document_migration_verifies_private_copy_then_removes_public_source(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        [$tenant, $customer] = $this->tenantCustomerAndOwner('Legacy Apply');
        [$document, $publicPath] = $this->createLegacyDocument($tenant, $customer);

        $this->artisan(MigrateCustomerDocumentsToPrivate::class, ['--apply' => true])
            ->expectsOutputToContain('Completed: 1 migrated, 0 missing, 0 failed.')
            ->assertSuccessful();

        Storage::disk('public')->assertMissing($publicPath);
        Storage::disk('local')->assertExists($this->privateDocumentPath($document));
        $this->assertSame($this->privateDocumentPath($document), $document->fresh()->file_path);
        $this->assertSame('legacy document content', Storage::disk('local')->get($this->privateDocumentPath($document)));

        $this->artisan(MigrateCustomerDocumentsToPrivate::class, ['--apply' => true])->assertSuccessful();
    }

    public function test_legacy_document_migration_reports_missing_source_without_rewriting_record(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        [$tenant, $customer] = $this->tenantCustomerAndOwner('Legacy Missing');
        $document = CustomerDocument::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'document_type' => 'contract',
            'original_name' => 'old-contract.pdf',
            'file_path' => 'documents/'.$tenant->id.'/'.$customer->id.'/gone.pdf',
        ]);

        $this->artisan(MigrateCustomerDocumentsToPrivate::class, ['--apply' => true])
            ->expectsOutputToContain('Document #'.$document->id.' is missing from both disks; record was not changed.')
            ->expectsOutputToContain('Completed: 0 migrated, 1 missing, 0 failed.')
            ->assertFailed();

        $this->assertSame('documents/'.$tenant->id.'/'.$customer->id.'/gone.pdf', $document->fresh()->file_path);
    }

    /** @return array{Tenant, Customer, User} */
    private function tenantCustomerAndOwner(string $name): array
    {
        $tenant = Tenant::query()->create([
            'name' => $name,
            'status' => 'active',
            'plan' => 'trial',
        ]);
        app(TenantContext::class)->set($tenant);
        $customer = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => $name.' Resident',
        ]);
        $owner = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'owner',
            'email_verified_at' => now(),
        ]);

        return [$tenant, $customer, $owner];
    }

    private function createDocument(Tenant $tenant, Customer $customer): CustomerDocument
    {
        app(TenantContext::class)->set($tenant);
        $path = 'documents/'.$tenant->id.'/'.$customer->id.'/private-id.pdf';
        Storage::disk('local')->put($path, 'private document bytes');

        return CustomerDocument::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'document_type' => 'id_card',
            'original_name' => 'identity.pdf',
            'file_path' => $path,
        ]);
    }

    /** @return array{CustomerDocument, string} */
    private function createLegacyDocument(Tenant $tenant, Customer $customer): array
    {
        app(TenantContext::class)->set($tenant);
        $path = 'documents/'.$tenant->id.'/'.$customer->id.'/legacy-contract.pdf';
        Storage::disk('public')->put($path, 'legacy document content');

        $document = CustomerDocument::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'document_type' => 'contract',
            'original_name' => 'legacy-contract.pdf',
            'file_path' => $path,
        ]);

        return [$document, $path];
    }

    private function privateDocumentPath(CustomerDocument $document): string
    {
        return sprintf(
            'customer-documents/%d/%d/%d.pdf',
            $document->tenant_id,
            $document->customer_id,
            $document->id
        );
    }
}
