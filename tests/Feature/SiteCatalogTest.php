<?php

namespace Tests\Feature;

use App\Models\Catalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Tests\Support\CreatesSystemData;
use Tests\TestCase;

class SiteCatalogTest extends TestCase
{
    use CreatesSystemData;
    use RefreshDatabase;

    /** Caso positivo: el catálogo carga y muestra los productos activos */
    public function test_el_catalogo_carga_y_muestra_productos_activos(): void
    {
        $product = $this->createProduct();
        $this->createProduct(null, ['is_active' => false]);

        $response = $this->get(route('site.catalog'));

        $response->assertOk();
        $response->assertViewHas('products', fn ($products) => $products->count() === 1 && $products->first()->id === $product->id);
        $response->assertViewHas('categories');
    }

    /** Caso positivo: filtra por categoría */
    public function test_filtra_productos_por_categoria(): void
    {
        $llantas = $this->createCategory(['name' => 'Llantas']);
        $aceites = $this->createCategory(['name' => 'Aceites']);

        $llanta = $this->createProduct($llantas, ['name' => 'Llanta A']);
        $this->createProduct($aceites, ['name' => 'Aceite B']);

        $response = $this->get(route('site.catalog', ['categoria' => $llantas->id]));

        $response->assertOk();
        $response->assertViewHas('products', fn ($products) => $products->contains('id', $llanta->id) && ! $products->contains('name', 'Aceite B'));
        $response->assertViewHas('selectedCategory', fn ($c) => $c && $c->id === $llantas->id);
    }

    /** Caso positivo: filtra por ruta SEO de categoría y marca visualmente la categoría seleccionada en lugar de Todos */
    public function test_filtra_por_ruta_seo_de_categoria_y_selecciona_la_categoria_activa(): void
    {
        $llantas = $this->createCategory(['name' => 'Llantas de Moto']);
        $aceites = $this->createCategory(['name' => 'Aceites']);

        $llanta = $this->createProduct($llantas, ['name' => 'Llanta A']);
        $this->createProduct($aceites, ['name' => 'Aceite B']);

        $response = $this->get(route('site.catalog.category', [
            'categoriaId' => $llantas->id,
            'slug' => Str::slug($llantas->name),
        ]));

        $response->assertOk();
        $response->assertViewHas('products', fn ($products) => $products->contains('id', $llanta->id) && ! $products->contains('name', 'Aceite B'));
        $response->assertViewHas('selectedCategory', fn ($c) => $c && $c->id === $llantas->id);

        $html = $response->getContent();
        $dom = new \DOMDocument;
        @$dom->loadHTML($html);
        $xpath = new \DOMXPath($dom);

        // La píldora "Todos" no debe tener la clase border-danger cuando hay una categoría seleccionada
        $todosPill = $xpath->query("//a[contains(concat(' ', normalize-space(@class), ' '), ' category-pill-all ')]")->item(0);
        $this->assertNotNull($todosPill);
        $this->assertStringNotContainsString('border-danger', $todosPill->getAttribute('class'));

        // La píldora de la categoría seleccionada sí debe tener border-danger
        $selectedPill = $xpath->query("//a[contains(concat(' ', normalize-space(@class), ' '), ' category-pill-item ')][@data-category-name='llantas de moto']")->item(0);
        $this->assertNotNull($selectedPill);
        $this->assertStringContainsString('border-danger', $selectedPill->getAttribute('class'));

        // Otra categoría no seleccionada no debe tener border-danger
        $otherPill = $xpath->query("//a[contains(concat(' ', normalize-space(@class), ' '), ' category-pill-item ')][@data-category-name='aceites']")->item(0);
        $this->assertNotNull($otherPill);
        $this->assertStringNotContainsString('border-danger', $otherPill->getAttribute('class'));
    }

    /** Caso positivo: página de inicio con productos destacados */
    public function test_la_pagina_de_inicio_muestra_productos_destacados(): void
    {
        $product = $this->createProduct(null, ['name' => 'Llanta Destacada']);

        $response = $this->get(route('site.home'));

        $response->assertOk();
        $this->assertInstanceOf(View::class, $response->original);
        $this->assertTrue($response->original->featured->contains('id', $product->id));
    }

    /** Caso positivo: recibe catálogos activos para la vista */
    public function test_el_catalogo_recibe_catalogos_activos(): void
    {
        Catalog::create(['name' => 'Catálogo Activo', 'is_active' => true]);
        Catalog::create(['name' => 'Catálogo Inactivo', 'is_active' => false]);

        $this->get(route('site.catalog'))
            ->assertOk()
            ->assertViewHas('activeCatalogs', fn ($catalogs) => $catalogs->count() === 1);
    }

    /** Caso límite: sin productos la página no falla */
    public function test_el_catalogo_vacio_no_falla(): void
    {
        $this->get(route('site.catalog'))->assertOk();
        $this->get(route('site.home'))->assertOk();
    }

    /** Caso límite: categoría inexistente en la query no rompe la página */
    public function test_categoria_inexistente_en_query_no_rompe_la_pagina(): void
    {
        $this->createProduct();

        $this->get(route('site.catalog', ['categoria' => 9999]))->assertOk();
    }

    /** Caso positivo: todas las etiquetas <img> en las vistas de la página web pública tienen loading="lazy" */
    public function test_todas_las_imagenes_de_la_pagina_web_publica_tienen_loading_lazy(): void
    {
        $category = $this->createCategory(['name' => 'Llantas']);

        // Producto con 1 sola imagen (cubre rama @elseif (count($urls) === 1))
        $singleImgProduct = $this->createProduct($category, [
            'name' => 'Producto Una Imagen',
            'image_path' => 'products/single.jpg',
        ]);

        // Producto con múltiples imágenes (cubre rama @if (count($urls) > 1))
        $multiImgProduct = $this->createProduct($category, [
            'name' => 'Producto Galeria',
            'image_path' => 'products/main.jpg',
        ]);
        $multiImgProduct->images()->createMany([
            ['path' => 'products/gal1.jpg', 'sort_order' => 1],
            ['path' => 'products/gal2.jpg', 'sort_order' => 2],
        ]);

        $publicUrls = [
            route('site.home'),
            route('site.catalog'),
            route('site.product', ['id' => $singleImgProduct->id, 'slug' => 'producto-una-imagen']),
            route('site.product', ['id' => $multiImgProduct->id, 'slug' => 'producto-galeria']),
        ];

        foreach ($publicUrls as $url) {
            $response = $this->get($url);
            $response->assertOk();
            $this->assertAllImagesHaveLazyLoading($response->getContent(), $url);
        }

        // Vista pública de pedido de vendedor (/vendedor/pedido)
        $seller = $this->createSeller();
        $this->actingAs($seller)
            ->withSession(['seller_cart' => [$singleImgProduct->id => 2]])
            ->get(route('site.seller.order'))
            ->assertOk()
            ->tap(fn ($res) => $this->assertAllImagesHaveLazyLoading($res->getContent(), route('site.seller.order')));
    }

    /** Caso positivo: el buscador del catálogo busca por nombre, referencia y descripción, excluyendo inactivos */
    public function test_buscador_filtra_productos_por_nombre_referencia_y_descripcion(): void
    {
        $llantas = $this->createCategory(['name' => 'Llantas']);
        $aceites = $this->createCategory(['name' => 'Aceites']);

        $byName = $this->createProduct($llantas, [
            'name' => 'Coraza Pistera 700x25',
            'reference' => 'COR-700',
            'description' => 'Caucho liviano de ruta',
        ]);
        $byRef = $this->createProduct($aceites, [
            'name' => 'Lubricante Sintético',
            'reference' => 'REF-XZ99',
            'description' => 'Aceite para motor 4T',
        ]);
        $byDesc = $this->createProduct($llantas, [
            'name' => 'Neumático Todo Terreno',
            'reference' => 'NEU-29',
            'description' => 'Ideal para trocha y barro extremo',
        ]);
        $this->createProduct($llantas, [
            'name' => 'Coraza Inactiva',
            'reference' => 'COR-000',
            'is_active' => false,
        ]);

        // Búsqueda por nombre
        $this->get(route('site.catalog', ['q' => 'Pistera']))
            ->assertOk()
            ->assertViewHas('products', fn ($p) => $p->count() === 1 && $p->contains('id', $byName->id));

        // Búsqueda por referencia
        $this->get(route('site.catalog', ['q' => 'XZ99']))
            ->assertOk()
            ->assertViewHas('products', fn ($p) => $p->count() === 1 && $p->contains('id', $byRef->id));

        // Búsqueda por descripción
        $this->get(route('site.catalog', ['q' => 'trocha']))
            ->assertOk()
            ->assertViewHas('products', fn ($p) => $p->count() === 1 && $p->contains('id', $byDesc->id));

        // Productos inactivos no aparecen en la búsqueda
        $this->get(route('site.catalog', ['q' => 'Coraza']))
            ->assertOk()
            ->assertViewHas('products', fn ($p) => $p->count() === 1 && $p->contains('id', $byName->id));
    }

    /** Caso positivo: el buscador respeta la categoría seleccionada y la vista usa el buscador de producto */
    public function test_buscador_respeta_categoria_y_renderiza_input_de_producto(): void
    {
        $llantas = $this->createCategory(['name' => 'Llantas']);
        $aceites = $this->createCategory(['name' => 'Aceites']);

        $llantaAlfa = $this->createProduct($llantas, ['name' => 'Llanta Alfa Pro']);
        $this->createProduct($aceites, ['name' => 'Aceite Alfa Pro']);

        $response = $this->get(route('site.catalog.category', [
            'categoriaId' => $llantas->id,
            'slug' => Str::slug($llantas->name),
            'q' => 'Alfa Pro',
        ]));

        $response->assertOk();
        $response->assertViewHas('products', fn ($p) => $p->count() === 1 && $p->contains('id', $llantaAlfa->id));
        $response->assertSee('id="productSearchInput"', false);
        $response->assertDontSee('id="categorySearchInput"', false);
    }

    /** Caso positivo: petición AJAX devuelve JSON con HTML de productos e imágenes con loading="lazy" */
    public function test_buscador_ajax_devuelve_json_con_html_y_conteo(): void
    {
        $category = $this->createCategory(['name' => 'Llantas']);
        $matching = $this->createProduct($category, [
            'name' => 'Llanta Urbana 26',
            'reference' => 'URB-26',
            'image_path' => 'products/urbana.jpg',
        ]);
        $this->createProduct($category, ['name' => 'Pastilla Freno']);

        $response = $this->withHeaders([
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json',
        ])->get(route('site.catalog', ['q' => 'URB-26']));

        $response->assertOk()
            ->assertJsonStructure(['html', 'total', 'results_text'])
            ->assertJson([
                'total' => 1,
                'results_text' => '1 resultado',
            ]);

        $html = $response->json('html');
        $this->assertStringContainsString($matching->name, $html);
        $this->assertStringNotContainsString('Pastilla Freno', $html);
        $this->assertAllImagesHaveLazyLoading($html, 'AJAX catalog search');
    }

    /** Caso positivo: búsqueda flexible por similitud encuentra productos aunque el usuario agregue palabras extra o quite espacios */
    public function test_buscador_flexible_encuentra_productos_con_palabras_extra_y_sin_espacios(): void
    {
        $category = $this->createCategory(['name' => 'Repuestos']);

        $target = $this->createProduct($category, [
            'name' => 'Campana AX 100',
            'reference' => 'CMP-AX100',
            'description' => 'Campana trasera para motocicleta',
        ]);
        $partial = $this->createProduct($category, [
            'name' => 'Campana RX 115',
            'reference' => 'CMP-RX115',
            'description' => 'Campana estándar',
        ]);
        $unrelated = $this->createProduct($category, [
            'name' => 'Espejo Retrovisor',
            'reference' => 'ESP-01',
            'description' => 'Espejo izquierdo',
        ]);

        // "caucho campana ax 100" incluye "caucho" que no existe, pero debe encontrar "Campana AX 100" primero
        $response = $this->get(route('site.catalog', ['q' => 'caucho campana ax 100']));
        $response->assertOk();
        $response->assertViewHas('products', function ($products) use ($target, $unrelated) {
            return $products->first()?->id === $target->id
                && ! $products->contains('id', $unrelated->id);
        });

        // Búsqueda compacta sin espacios "ax100" también encuentra "Campana AX 100"
        $this->get(route('site.catalog', ['q' => 'ax100']))
            ->assertOk()
            ->assertViewHas('products', fn ($p) => $p->contains('id', $target->id) && ! $p->contains('id', $partial->id));
    }

    /** Caso positivo: la bandera exclusiva en catálogos ordena categorías y productos en la web pública */
    public function test_bandera_exclusiva_de_catalogo_ordena_categorias_y_productos_en_web_publica(): void
    {
        $admin = $this->createAdmin();

        $aceites = $this->createCategory(['name' => 'Aceites']);
        $calapies = $this->createCategory(['name' => 'Calapies']);
        $llantas = $this->createCategory(['name' => 'Llantas']);

        $aceite1 = $this->createProduct($aceites, ['name' => 'Aceite Z']);
        $calapieB = $this->createProduct($calapies, ['name' => 'Calapie B']);
        $calapieA = $this->createProduct($calapies, ['name' => 'Calapie A']);
        $llanta1 = $this->createProduct($llantas, ['name' => 'Llanta 1']);

        // Crear primer catálogo marcado para orden web
        $this->actingAs($admin)->post(route('catalogos.store'), [
            'name' => 'Catálogo Web 1',
            'template' => 'default',
            'is_active' => '1',
            'use_for_public_order' => '1',
            'category_order' => [(string) $calapies->id, (string) $llantas->id],
            'products' => [$calapieB->id, $calapieA->id, $llanta1->id],
        ])->assertRedirect(route('catalogos.index'));

        $catalog1 = Catalog::where('name', 'Catálogo Web 1')->firstOrFail();
        $this->assertTrue($catalog1->use_for_public_order);

        // Crear segundo catálogo también marcando la bandera: debe desactivar la bandera del primero
        $this->actingAs($admin)->post(route('catalogos.store'), [
            'name' => 'Catálogo Web 2',
            'template' => 'default',
            'is_active' => '1',
            'use_for_public_order' => '1',
            'category_order' => [(string) $llantas->id, (string) $calapies->id],
            'products' => [$llanta1->id, $calapieB->id, $calapieA->id],
        ])->assertRedirect(route('catalogos.index'));

        $catalog2 = Catalog::where('name', 'Catálogo Web 2')->firstOrFail();
        $this->assertFalse($catalog1->fresh()->use_for_public_order);
        $this->assertTrue($catalog2->use_for_public_order);

        // Reactivar bandera en catalog1 usando togglePublicOrder: Calapies primero, luego Llantas, luego Aceites al final
        $this->actingAs($admin)
            ->patch(route('catalogos.togglePublicOrder', $catalog1))
            ->assertRedirect();

        $this->assertTrue($catalog1->fresh()->use_for_public_order);
        $this->assertFalse($catalog2->fresh()->use_for_public_order);

        $response = $this->get(route('site.catalog'));
        $response->assertOk();

        // Orden de píldoras de categorías: Calapies -> Llantas -> Aceites
        $response->assertViewHas('categories', function ($categories) use ($calapies, $llantas, $aceites) {
            return $categories->pluck('id')->all() === [$calapies->id, $llantas->id, $aceites->id];
        });

        // Orden de productos: primero Calapies en orden del catálogo (Calapie B luego Calapie A), luego Llanta 1, luego Aceite Z
        $response->assertViewHas('products', function ($products) use ($calapieB, $calapieA, $llanta1, $aceite1) {
            $this->assertSame(
                [$calapieB->id, $calapieA->id, $llanta1->id, $aceite1->id],
                $products->pluck('id')->all()
            );

            return true;
        });
    }

    private function assertAllImagesHaveLazyLoading(string $html, string $contextUrl): void
    {
        $dom = new \DOMDocument;
        @$dom->loadHTML($html);
        $xpath = new \DOMXPath($dom);
        $images = $xpath->query('//img');

        $this->assertGreaterThan(0, $images->length, "Se esperaba al menos una etiqueta <img> en {$contextUrl}");

        foreach ($images as $img) {
            /** @var \DOMElement $img */
            $src = $img->getAttribute('src');
            $this->assertSame(
                'lazy',
                $img->getAttribute('loading'),
                "La imagen con src '{$src}' en {$contextUrl} no tiene loading=\"lazy\"."
            );
        }
    }
}
