<?php

namespace Tests\Feature;

use App\Models\Manual;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\ManualSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CreatesSystemData;
use Tests\TestCase;

class ManualTest extends TestCase
{
    use CreatesSystemData;
    use RefreshDatabase;

    protected User $admin;

    protected User $seller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createRoles();
        $this->admin = $this->createAdmin();
        $this->seller = $this->createSeller();
    }

    public function test_guests_cannot_access_manuals_or_admin_management(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('manuals/test.pdf', '%PDF-1.4 test');

        $manual = Manual::create([
            'title' => 'Manual de Prueba',
            'category' => 'General',
            'file_path' => 'manuals/test.pdf',
            'original_filename' => 'test.pdf',
            'file_size' => 13,
            'is_active' => true,
        ]);

        $this->get(route('manuals.public.index'))->assertRedirect(route('login'));
        $this->get(route('manuals.view', $manual))->assertRedirect(route('login'));
        $this->get(route('manuals.download', $manual))->assertRedirect(route('login'));
        $this->get(route('manuales.index'))->assertRedirect(route('login'));
    }

    public function test_navbar_shows_manuals_link_only_when_authenticated(): void
    {
        $guestResponse = $this->get(route('site.home'));
        $guestResponse->assertOk();
        $guestResponse->assertDontSee(route('manuals.public.index'));

        $sellerResponse = $this->actingAs($this->seller)->get(route('site.home'));
        $sellerResponse->assertOk();
        $sellerResponse->assertSee(route('manuals.public.index'));

        $adminResponse = $this->actingAs($this->admin)->get(route('site.home'));
        $adminResponse->assertOk();
        $adminResponse->assertSee(route('manuals.public.index'));
    }

    public function test_authenticated_seller_can_list_view_and_download_active_manuals(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('manuals/activo.pdf', '%PDF-1.4 activo');
        Storage::disk('local')->put('manuals/inactivo.pdf', '%PDF-1.4 inactivo');

        $active = Manual::create([
            'title' => 'Manual Activo',
            'category' => 'Pedidos',
            'description' => 'Guía para tomar pedidos.',
            'file_path' => 'manuals/activo.pdf',
            'original_filename' => 'manual-activo.pdf',
            'file_size' => 15,
            'is_active' => true,
        ]);

        $inactive = Manual::create([
            'title' => 'Manual Inactivo',
            'category' => 'General',
            'file_path' => 'manuals/inactivo.pdf',
            'original_filename' => 'manual-inactivo.pdf',
            'file_size' => 17,
            'is_active' => false,
        ]);

        $indexResponse = $this->actingAs($this->seller)->get(route('manuals.public.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('Manual Activo');
        $indexResponse->assertDontSee('Manual Inactivo');

        $viewResponse = $this->actingAs($this->seller)->get(route('manuals.view', $active));
        $viewResponse->assertOk();
        $this->assertStringContainsString('application/pdf', $viewResponse->headers->get('Content-Type') ?? '');
        $this->assertStringContainsString('inline', $viewResponse->headers->get('Content-Disposition') ?? '');

        $downloadResponse = $this->actingAs($this->seller)->get(route('manuals.download', $active));
        $downloadResponse->assertOk();
        $this->assertStringContainsString('attachment', $downloadResponse->headers->get('Content-Disposition') ?? '');
        $this->assertStringContainsString('manual-activo.pdf', $downloadResponse->headers->get('Content-Disposition') ?? '');

        $this->actingAs($this->seller)->get(route('manuals.view', $inactive))->assertNotFound();
        $this->actingAs($this->seller)->get(route('manuals.download', $inactive))->assertNotFound();
    }

    public function test_non_admin_users_cannot_manage_manuals(): void
    {
        $this->actingAs($this->seller)->get(route('manuales.index'))->assertRedirect(route('site.catalog'));

        $staffRole = Role::firstOrCreate(['slug' => 'operador'], ['name' => 'Operador']);
        $staff = User::create([
            'role_id' => $staffRole->id,
            'name' => 'Operador',
            'email' => 'operador@test.com',
            'password' => 'secret-password',
            'is_active' => true,
        ]);

        $this->actingAs($staff)->get(route('manuales.index'))->assertForbidden();
    }

    public function test_admin_panel_manuals_uses_admin_layout_and_blocks_sellers(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('manuals/panel.pdf', '%PDF-1.4 panel');

        Manual::create([
            'title' => 'Manual del Panel',
            'category' => 'Administración',
            'file_path' => 'manuals/panel.pdf',
            'original_filename' => 'panel.pdf',
            'file_size' => 15,
            'is_active' => true,
        ]);

        $this->get(route('admin.manuals.browse'))->assertRedirect(route('login'));
        $this->actingAs($this->seller)->get(route('admin.manuals.browse'))->assertRedirect(route('site.catalog'));

        $adminResponse = $this->actingAs($this->admin)->get(route('admin.manuals.browse'));
        $adminResponse->assertOk();
        $adminResponse->assertSee('Panel Administrativo');
        $adminResponse->assertSee('Manual del Panel');
    }

    public function test_admin_can_create_update_toggle_and_force_delete_manual(): void
    {
        Storage::fake('local');

        $pdf1 = UploadedFile::fake()->create('guia-v1.pdf', 120, 'application/pdf');

        $storeResponse = $this->actingAs($this->admin)->post(route('manuales.store'), [
            'title' => 'Guía Operativa v1',
            'category' => 'General',
            'description' => 'Primera versión.',
            'sort_order' => 1,
            'is_active' => '1',
            'file' => $pdf1,
        ]);
        $storeResponse->assertRedirect(route('manuales.index'));

        $manual = Manual::firstOrFail();
        $this->assertTrue(Storage::disk('local')->exists($manual->file_path));
        $oldPath = $manual->file_path;

        $pdf2 = UploadedFile::fake()->create('guia-v2.pdf', 150, 'application/pdf');
        $updateResponse = $this->actingAs($this->admin)->put(route('manuales.update', $manual), [
            'title' => 'Guía Operativa v2',
            'category' => 'Pedidos',
            'description' => 'Segunda versión.',
            'sort_order' => 2,
            'is_active' => '1',
            'file' => $pdf2,
        ]);
        $updateResponse->assertRedirect(route('manuales.index'));

        $manual->refresh();
        $this->assertSame('Guía Operativa v2', $manual->title);
        $this->assertFalse(Storage::disk('local')->exists($oldPath));
        $this->assertTrue(Storage::disk('local')->exists($manual->file_path));

        $this->actingAs($this->admin)->delete(route('manuales.destroy', $manual))->assertRedirect();
        $this->assertFalse($manual->fresh()->is_active);

        $currentPath = $manual->file_path;
        $this->actingAs($this->admin)->delete(route('manuales.forceDelete', $manual))
            ->assertRedirect(route('manuales.index'));

        $this->assertDatabaseMissing('manuals', ['id' => $manual->id]);
        $this->assertFalse(Storage::disk('local')->exists($currentPath));
    }

    public function test_manual_seeder_generates_end_user_pdf_manuals_in_private_storage(): void
    {
        Storage::fake('local');

        Storage::disk('local')->put('manuals/manual-panel-administrativo.pdf', '%PDF-1.4 legacy');
        $legacyManual = Manual::create([
            'title' => 'Manual Antiguo Consolidado',
            'category' => 'Administración',
            'file_path' => 'manuals/manual-panel-administrativo.pdf',
            'original_filename' => 'manual-panel-administrativo.pdf',
            'file_size' => 15,
            'is_active' => true,
        ]);

        Storage::disk('local')->put('manuals/custom-admin-manual.pdf', '%PDF-1.4 custom');
        $customManual = Manual::create([
            'title' => 'Manual Personalizado',
            'category' => 'General',
            'file_path' => 'manuals/custom-admin-manual.pdf',
            'original_filename' => 'custom-admin-manual.pdf',
            'file_size' => 15,
            'is_active' => true,
        ]);

        $this->seed(ManualSeeder::class);

        $this->assertDatabaseMissing('manuals', ['id' => $legacyManual->id]);
        $this->assertFalse(Storage::disk('local')->exists('manuals/manual-panel-administrativo.pdf'));

        $this->assertDatabaseHas('manuals', ['id' => $customManual->id]);
        $this->assertTrue(Storage::disk('local')->exists('manuals/custom-admin-manual.pdf'));

        $seededManuals = Manual::where('id', '!=', $customManual->id)
            ->active()
            ->ordered()
            ->get();

        $this->assertCount(7, $seededManuals);
        $this->assertSame([
            'Primeros Pasos',
            'Ventas y Pedidos',
            'Entregas en Campo',
            'Panel Administrativo',
        ], $seededManuals->pluck('category')->unique()->values()->all());

        foreach ($seededManuals as $manual) {
            $this->assertTrue(Storage::disk('local')->exists($manual->file_path));
            $content = Storage::disk('local')->get($manual->file_path);
            $this->assertStringStartsWith('%PDF-', $content);
        }
    }
}
