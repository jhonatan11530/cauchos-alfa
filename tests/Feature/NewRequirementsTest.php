<?php

namespace Tests\Feature;

use App\Models\Catalog;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\WebpImageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CreatesSystemData;
use Tests\TestCase;

class NewRequirementsTest extends TestCase
{
    use CreatesSystemData;
    use RefreshDatabase;

    public function test_chatgpt_button_and_extension_support_both_gemini_and_chatgpt(): void
    {
        $admin = $this->createAdmin();
        $product = $this->createProduct();

        $response = $this->actingAs($admin)->get(route('productos.edit', $product));
        $response->assertOk();
        $response->assertSee('id="btnGeminiExtension"', false);
        $response->assertSee('Generar todas con Gemini Pro (Automático)');
        $response->assertSee('id="btnChatGPTExtension"', false);
        $response->assertSee('Generar imagenes con ChatGPT (Automatico)');
        $response->assertSee('generateWithChatGPTExtension()');

        $manifest = json_decode(file_get_contents(base_path('extension-gemini-bridge/manifest.json')), true);
        $this->assertIsArray($manifest);
        $this->assertContains('https://gemini.google.com/*', $manifest['host_permissions']);
        $this->assertContains('https://chatgpt.com/*', $manifest['host_permissions']);
        $this->assertContains('https://chat.openai.com/*', $manifest['host_permissions']);

        $allScriptFiles = collect($manifest['content_scripts'])->pluck('js')->flatten()->all();
        $this->assertContains('content_cauchos.js', $allScriptFiles);
        $this->assertContains('content_gemini.js', $allScriptFiles);
        $this->assertContains('content_chatgpt.js', $allScriptFiles);

        $this->assertFileExists(base_path('extension-gemini-bridge/content_chatgpt.js'));
        $bgCode = file_get_contents(base_path('extension-gemini-bridge/background.js'));
        $cauchosCode = file_get_contents(base_path('extension-gemini-bridge/content_cauchos.js'));

        $this->assertStringContainsString('START_CHATGPT', $bgCode);
        $this->assertStringContainsString('EXECUTE_CHATGPT_PROMPT', $bgCode);
        $this->assertStringContainsString('CHATGPT_FINISHED', $bgCode);
        $this->assertStringContainsString('CAUCHOS_START_CHATGPT_AUTOMATION', $cauchosCode);
        $this->assertStringContainsString('data-providers', $cauchosCode);
    }

    public function test_admin_can_download_extension_zip_from_products_section(): void
    {
        $admin = $this->createAdmin();
        $seller = $this->createSeller();

        // Invitado y vendedor no tienen acceso
        $this->get(route('productos.extension.download'))->assertRedirect(route('login'));
        $this->actingAs($seller)->get(route('productos.extension.download'))->assertRedirect(route('site.catalog'));

        // El botón aparece en la sección de productos para administrador
        $indexRes = $this->actingAs($admin)->get(route('productos.index'));
        $indexRes->assertOk();
        $indexRes->assertSee(route('productos.extension.download'), false);
        $indexRes->assertSee('Descargar Extensión (.zip)');

        // Administrador descarga el ZIP válido con los archivos de la extensión
        $downloadRes = $this->actingAs($admin)->get(route('productos.extension.download'));
        $downloadRes->assertOk();
        $this->assertStringContainsString('application/zip', $downloadRes->headers->get('Content-Type') ?? '');

        $file = $downloadRes->getFile();
        $this->assertFileExists($file->getPathname());

        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($file->getPathname()) === true);
        $this->assertNotFalse($zip->locateName('manifest.json'));
        $this->assertNotFalse($zip->locateName('background.js'));
        $this->assertNotFalse($zip->locateName('content_cauchos.js'));
        $this->assertNotFalse($zip->locateName('content_gemini.js'));
        $this->assertNotFalse($zip->locateName('content_chatgpt.js'));
        $this->assertNotFalse($zip->locateName('popup.html'));
        $zip->close();
        @unlink($file->getPathname());
    }

    public function test_new_product_and_catalog_uploads_convert_to_webp_at_75_quality_and_render_in_pdf(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        $category = $this->createCategory(['name' => 'Repuestos WebP']);

        $mainImg = UploadedFile::fake()->image('principal.jpg', 400, 300);
        $galleryImg = UploadedFile::fake()->image('galeria.png', 400, 300);

        $storeRes = $this->actingAs($admin)->post(route('productos.store'), [
            'category_id' => $category->id,
            'name' => 'Caucho WebP Prueba',
            'reference' => 'WEBP-100',
            'availability' => 'disponible',
            'is_active' => '1',
            'image' => $mainImg,
            'images' => [$galleryImg],
        ]);
        $storeRes->assertRedirect(route('productos.index'));

        $product = Product::where('name', 'Caucho WebP Prueba')->firstOrFail();
        $this->assertStringEndsWith('.webp', (string) $product->image_path);
        Storage::disk('public')->assertExists($product->image_path);

        $galleryRecord = $product->images()->firstOrFail();
        $this->assertStringEndsWith('.webp', $galleryRecord->path);
        Storage::disk('public')->assertExists($galleryRecord->path);

        // Verificar que realmente es un binario WebP válido
        $fullPath = Storage::disk('public')->path($product->image_path);
        $info = getimagesize($fullPath);
        $this->assertNotFalse($info);
        $this->assertSame(IMAGETYPE_WEBP, $info[2]);

        // Verificar replaceMainImage, uploadFlyer y replaceGalleryImage también en WebP
        $replaceRes = $this->actingAs($admin)->postJson(route('productos.images.replaceMain', $product), [
            'image' => UploadedFile::fake()->image('new_main.png', 300, 300),
        ]);
        $replaceRes->assertOk()->assertJson(['success' => true]);

        $flyerRes = $this->actingAs($admin)->postJson(route('productos.images.uploadFlyer', $product), [
            'flyer' => UploadedFile::fake()->image('flyer.jpg', 500, 500),
        ]);
        $flyerRes->assertOk()->assertJson(['success' => true]);

        $replaceGalleryRes = $this->actingAs($admin)->postJson(route('productos.images.replaceGallery', $galleryRecord), [
            'image' => UploadedFile::fake()->image('new_gal.jpg', 300, 300),
        ]);
        $replaceGalleryRes->assertOk()->assertJson(['success' => true]);

        $product->refresh();
        $galleryRecord->refresh();
        $this->assertStringEndsWith('.webp', (string) $product->image_path);
        $this->assertStringEndsWith('.webp', (string) $product->flyer_path);
        $this->assertStringEndsWith('.webp', $galleryRecord->path);

        // Logo de catálogo en WebP y compatibilidad con DomPDF
        $logoFile = UploadedFile::fake()->image('logo.png', 200, 100);
        $catalogRes = $this->actingAs($admin)->post(route('catalogos.store'), [
            'name' => 'Catálogo WebP 75',
            'template' => 'default',
            'is_active' => '1',
            'logo' => $logoFile,
            'products' => [$product->id],
        ]);
        $catalogRes->assertRedirect(route('catalogos.index'));

        $catalog = Catalog::where('name', 'Catálogo WebP 75')->firstOrFail();
        $this->assertStringEndsWith('.webp', (string) $catalog->logo_path);
        $this->assertStringStartsWith('data:image/png;base64,', (string) $catalog->logoDataUri());
        $this->assertStringStartsWith('data:image/png;base64,', (string) $product->primaryImageDataUri());

        $pdfRes = $this->actingAs($admin)->get(route('catalogos.pdf', $catalog));
        $pdfRes->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());
    }

    public function test_artisan_command_converts_existing_storage_and_db_images_to_webp(): void
    {
        Storage::fake('public');

        $gd = imagecreatetruecolor(120, 120);
        $red = imagecolorallocate($gd, 220, 30, 30);
        imagefilledrectangle($gd, 0, 0, 120, 120, $red);

        ob_start();
        imagejpeg($gd, null, 95);
        $jpgBytes = ob_get_clean();

        ob_start();
        imagepng($gd);
        $pngBytes = ob_get_clean();
        imagedestroy($gd);

        Storage::disk('public')->put('products/legacy_main.jpg', $jpgBytes);
        Storage::disk('public')->put('products/flyers/legacy_flyer.jpg', $jpgBytes);
        Storage::disk('public')->put('products/legacy_gal.png', $pngBytes);
        Storage::disk('public')->put('catalogs/legacy_logo.png', $pngBytes);

        $category = $this->createCategory(['name' => 'Legacy']);
        $product = $this->createProduct($category, [
            'name' => 'Producto Legacy',
            'image_path' => 'products/legacy_main.jpg',
            'flyer_path' => 'products/flyers/legacy_flyer.jpg',
        ]);
        $gallery = ProductImage::create([
            'product_id' => $product->id,
            'path' => 'products/legacy_gal.png',
            'sort_order' => 1,
        ]);
        $catalog = Catalog::create([
            'name' => 'Catalogo Legacy',
            'logo_path' => 'catalogs/legacy_logo.png',
            'is_active' => true,
        ]);

        $this->artisan('images:convert-webp', ['--quality' => WebpImageService::DEFAULT_QUALITY])
            ->assertExitCode(0);

        $product->refresh();
        $gallery->refresh();
        $catalog->refresh();

        $this->assertSame('products/legacy_main.webp', $product->image_path);
        $this->assertSame('products/flyers/legacy_flyer.webp', $product->flyer_path);
        $this->assertSame('products/legacy_gal.webp', $gallery->path);
        $this->assertSame('catalogs/legacy_logo.webp', $catalog->logo_path);

        Storage::disk('public')->assertMissing('products/legacy_main.jpg');
        Storage::disk('public')->assertMissing('products/flyers/legacy_flyer.jpg');
        Storage::disk('public')->assertMissing('products/legacy_gal.png');
        Storage::disk('public')->assertMissing('catalogs/legacy_logo.png');

        Storage::disk('public')->assertExists('products/legacy_main.webp');
        Storage::disk('public')->assertExists('products/flyers/legacy_flyer.webp');
        Storage::disk('public')->assertExists('products/legacy_gal.webp');
        Storage::disk('public')->assertExists('catalogs/legacy_logo.webp');

        $this->assertSame(IMAGETYPE_WEBP, getimagesize(Storage::disk('public')->path('products/legacy_main.webp'))[2]);
    }

    public function test_admin_can_select_featured_products_for_public_cauchos_destacadas(): void
    {
        $admin = $this->createAdmin();
        $seller = $this->createSeller();
        $cat = $this->createCategory(['name' => 'Destacados']);

        $p1 = $this->createProduct($cat, ['name' => 'Prod Normal 1', 'is_active' => true, 'is_featured' => false]);
        $p2 = $this->createProduct($cat, ['name' => 'Prod Destacado Activo', 'is_active' => true, 'is_featured' => true]);
        $p3 = $this->createProduct($cat, ['name' => 'Prod Destacado Inactivo', 'is_active' => false, 'is_featured' => true]);

        // Cuando hay destacados activos, la home muestra solo esos
        $homeRes = $this->get(route('site.home'));
        $homeRes->assertOk();
        $homeRes->assertViewHas('featured', function ($featured) use ($p1, $p2, $p3) {
            return $featured->contains('id', $p2->id)
                && ! $featured->contains('id', $p1->id)
                && ! $featured->contains('id', $p3->id);
        });

        // Toggle rápido desde el panel admin
        $this->actingAs($seller)->patch(route('productos.toggleFeatured', $p1))->assertRedirect(route('site.catalog'));

        $this->actingAs($admin)->patch(route('productos.toggleFeatured', $p1))->assertRedirect();
        $this->assertTrue($p1->fresh()->is_featured);

        // Quitar ambos destacados -> respaldo muestra productos activos recientes
        $this->actingAs($admin)->patch(route('productos.toggleFeatured', $p1));
        $this->actingAs($admin)->patch(route('productos.toggleFeatured', $p2));

        $fallbackHome = $this->get(route('site.home'));
        $fallbackHome->assertOk();
        $fallbackHome->assertViewHas('featured', fn ($featured) => $featured->contains('id', $p1->id) && $featured->contains('id', $p2->id));
    }
}
