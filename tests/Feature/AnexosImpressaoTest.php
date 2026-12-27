<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Enums\CompanyRole;
use App\Modules\Core\Models\Attachment;
use App\Modules\Core\Models\Company;
use App\Modules\Core\Services\AttachmentService;
use App\Modules\OrdemServico\Enums\ServiceOrderItemType;
use App\Modules\OrdemServico\Filament\Resources\ServiceOrderResource\Pages\EditServiceOrder;
use App\Modules\OrdemServico\Filament\Resources\ServiceOrderResource\RelationManagers\AttachmentsRelationManager;
use App\Modules\OrdemServico\Services\ServiceOrderService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class AnexosImpressaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_order_attachment_is_stored_privately_downloaded_and_deleted(): void
    {
        Storage::fake('local');

        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $otherCompany = Company::factory()->create();
        $outsider = User::factory()->withCompany($otherCompany, CompanyRole::Admin)->create();
        $customer = $company->customers()->create(['name' => 'Cliente']);
        $this->actingAs($admin);

        $order = app(ServiceOrderService::class)->createServiceOrder($company, [
            'customer_id' => $customer->id,
        ], $admin);

        $file = UploadedFile::fake()->create('laudo.pdf', 120, 'application/pdf');
        $attachment = app(AttachmentService::class)->storeUploadedFile($order, $file, $admin);

        $this->assertSame($company->id, $attachment->company_id);
        $this->assertSame('laudo.pdf', $attachment->original_name);
        $this->assertSame('application/pdf', $attachment->mime_type);
        $this->assertSame($admin->id, $attachment->uploaded_by);
        $this->assertStringStartsWith("attachments/{$company->id}/service-orders/{$order->id}/", $attachment->path);
        Storage::disk('local')->assertExists($attachment->path);
        $this->assertSame(1, $order->attachments()->count());

        $this->actingAs($admin)
            ->get(route('attachments.download', $attachment))
            ->assertOk()
            ->assertDownload('laudo.pdf');

        $this->actingAs($outsider)
            ->get(route('attachments.download', $attachment))
            ->assertForbidden();

        $this->actingAs($admin)->get(route('attachments.download', $attachment))->assertOk();

        app(AttachmentService::class)->delete($attachment);
        Storage::disk('local')->assertMissing($attachment->path);
        $this->assertDatabaseMissing('attachments', ['id' => $attachment->id]);
    }

    public function test_service_order_attachment_upload_action_works_through_relation_manager(): void
    {
        Storage::fake('local');

        $company = Company::factory()->create();
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $customer = $company->customers()->create(['name' => 'Cliente']);
        $this->actingAs($admin);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant($company);

        $order = app(ServiceOrderService::class)->createServiceOrder($company, [
            'customer_id' => $customer->id,
        ], $admin);

        Livewire::test(AttachmentsRelationManager::class, [
            'ownerRecord' => $order,
            'pageClass' => EditServiceOrder::class,
        ])
            ->callTableAction('upload', data: [
                'path' => [UploadedFile::fake()->createWithContent('laudo.pdf', "%PDF-1.4\n%fake-pdf\n")],
            ])
            ->assertHasNoTableActionErrors();

        $attachment = Attachment::query()->first();

        $this->assertNotNull($attachment);
        $this->assertSame($order->id, $attachment->attachable_id);
        $this->assertSame('laudo.pdf', $attachment->original_name);
        $this->assertStringStartsWith("attachments/{$company->id}/service-orders/{$order->id}/", $attachment->path);
        Storage::disk('local')->assertExists($attachment->path);
    }

    public function test_attachment_service_rejects_disallowed_files_and_paths_outside_company(): void
    {
        Storage::fake('local');

        $company = Company::factory()->create();
        $otherCompany = Company::factory()->create();
        $customer = $company->customers()->create(['name' => 'Cliente']);
        $order = app(ServiceOrderService::class)->createServiceOrder($company, [
            'customer_id' => $customer->id,
        ]);

        $this->assertValidationError(fn () => app(AttachmentService::class)->storeUploadedFile(
            $order,
            UploadedFile::fake()->create('script.exe', 10, 'application/octet-stream'),
        ), 'path');

        $this->assertValidationError(fn () => app(AttachmentService::class)->storeUploadedFile(
            $order,
            UploadedFile::fake()->create('grande.pdf', 10241, 'application/pdf'),
        ), 'path');

        $this->assertValidationError(fn () => app(AttachmentService::class)->registerStoredFile(
            $order,
            "attachments/{$otherCompany->id}/service-orders/{$order->id}/arquivo.pdf",
            'arquivo.pdf',
        ), 'path');

        $this->assertSame(0, Attachment::query()->count());
    }

    public function test_service_order_print_page_renders_and_is_authorized(): void
    {
        $company = Company::factory()->create(['trade_name' => 'ACOtech']);
        $admin = User::factory()->withCompany($company, CompanyRole::Admin)->create();
        $otherCompany = Company::factory()->create();
        $outsider = User::factory()->withCompany($otherCompany, CompanyRole::Admin)->create();
        $customer = $company->customers()->create(['name' => 'Maria da Silva']);
        $this->actingAs($admin);

        $order = app(ServiceOrderService::class)->createServiceOrder($company, [
            'customer_id' => $customer->id,
            'equipment' => 'Notebook Dell',
            'reported_issue' => 'Não liga',
        ], $admin);

        app(ServiceOrderService::class)->addItem($order, [
            'type' => ServiceOrderItemType::Service->value,
            'description' => 'Mão de obra técnica',
            'quantity' => 1,
            'unit_price_cents' => 12000,
        ], $admin);

        $order = $order->fresh();

        $this->actingAs($admin)
            ->get(route('service-orders.print', $order))
            ->assertOk()
            ->assertSeeText('Ordem de Serviço #0001')
            ->assertSeeText('Maria da Silva')
            ->assertSeeText('Notebook Dell')
            ->assertSeeText('Mão de obra técnica')
            ->assertSeeText('R$ 120,00')
            ->assertSeeText('Imprimir / Salvar PDF');

        $this->actingAs($outsider)
            ->get(route('service-orders.print', $order))
            ->assertForbidden();

        auth()->logout();
        $this->get(route('service-orders.print', $order))
            ->assertRedirect('/admin/login');
    }

    private function assertValidationError(callable $callback, string $key): void
    {
        try {
            $callback();
            $this->fail("Expected ValidationException for field [{$key}].");
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($key, $exception->errors());
        }
    }
}
