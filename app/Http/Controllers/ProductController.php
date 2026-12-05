<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\WebpImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::orderBy('name')->get();
        $availabilityOptions = ['disponible', 'agotado', 'bajo pedido'];

        $products = Product::with(['category', 'images'])
            ->when($request->filled('category_id'), function ($query) use ($request) {
                $query->where('category_id', $request->input('category_id'));
            })
            ->when($request->filled('availability') && in_array($request->input('availability'), $availabilityOptions, true), function ($query) use ($request) {
                $query->where('availability', $request->input('availability'));
            })
            ->when($request->filled('is_active') && in_array((string) $request->input('is_active'), ['0', '1'], true), function ($query) use ($request) {
                $query->where('is_active', (string) $request->input('is_active') === '1');
            })
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q').'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)
                    ->orWhere('reference', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhereHas('category', fn ($c) => $c->where('name', 'like', $term)));
            })
            ->latest();

        return view('admin.products.index', [
            'products' => $products->paginate(10)->withQueryString(),
            'categories' => $categories,
            'availabilityOptions' => $availabilityOptions,
            'showStatusFilter' => true,
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', $this->formData(new Product));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $data['is_active'] = $request->boolean('is_active');
        $data['is_featured'] = $request->boolean('is_featured');
        $data['image_path'] = $this->storeImage($request);
        $product = Product::create($data);
        $this->storeImages($request, $product);

        return redirect()->route('productos.index')->with('success', 'Producto creado correctamente.');
    }

    public function edit(Product $producto): View
    {
        return view('admin.products.form', ['product' => $producto->load('images')] + $this->formData($producto));
    }

    public function update(Request $request, Product $producto): RedirectResponse
    {
        $data = $this->validatedData($request);
        $data['is_active'] = $request->boolean('is_active');
        $data['is_featured'] = $request->boolean('is_featured');

        if ($path = $this->storeImage($request)) {
            $data['image_path'] = $path;
            $data['flyer_path'] = null;

            if ($producto->image_path && $producto->image_path !== $path && Storage::disk('public')->exists($producto->image_path)) {
                Storage::disk('public')->delete($producto->image_path);
            }

            if ($producto->flyer_path && Storage::disk('public')->exists($producto->flyer_path)) {
                Storage::disk('public')->delete($producto->flyer_path);
            }
        }

        $producto->update($data);
        $this->storeImages($request, $producto);

        return redirect()->route('productos.edit', $producto)->with('success', 'Producto actualizado correctamente.');
    }

    public function destroy(Product $producto): RedirectResponse
    {
        $producto->update(['is_active' => ! $producto->is_active]);

        return back()->with('success', 'Estado del producto actualizado.');
    }

    public function toggleFeatured(Product $producto): RedirectResponse
    {
        $producto->update(['is_featured' => ! $producto->is_featured]);

        return back()->with('success', $producto->is_featured
            ? 'Producto marcado como destacado en la página principal.'
            : 'Producto retirado de Cauchos Destacadas.');
    }

    public function downloadExtension(): BinaryFileResponse|RedirectResponse
    {
        $extensionDir = base_path('extension-gemini-bridge');
        if (! is_dir($extensionDir)) {
            return back()->with('error', 'No se encontró la carpeta de la extensión.');
        }

        $tmpDir = storage_path('app/temp-extensions');
        if (! is_dir($tmpDir)) {
            @mkdir($tmpDir, 0755, true);
        }

        $zipBase = $tmpDir.DIRECTORY_SEPARATOR.'ext_'.Str::random(16);
        $zipPath = $zipBase.'.zip';

        $files = [];
        $normalizedDir = rtrim(str_replace('\\', '/', $extensionDir), '/').'/';
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($extensionDir, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $fileInfo) {
            if (! $fileInfo->isFile()) {
                continue;
            }
            $basename = $fileInfo->getBasename();
            if (in_array($basename, ['.DS_Store', 'Thumbs.db'], true)) {
                continue;
            }
            $normalizedFile = str_replace('\\', '/', $fileInfo->getPathname());
            $relative = str_starts_with($normalizedFile, $normalizedDir)
                ? substr($normalizedFile, strlen($normalizedDir))
                : $basename;
            $files[$relative] = $fileInfo->getRealPath();
        }

        if (empty($files)) {
            return back()->with('error', 'La extensión no contiene archivos para descargar.');
        }

        if (class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive;
            if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                return back()->with('error', 'No se pudo crear el archivo ZIP de la extensión.');
            }
            foreach ($files as $relative => $realPath) {
                $zip->addFile($realPath, $relative);
            }
            $zip->close();
        } else {
            $phar = new \PharData($zipPath, 0, null, \Phar::ZIP);
            foreach ($files as $relative => $realPath) {
                $phar->addFile($realPath, $relative);
            }
        }

        return response()
            ->download($zipPath, 'cauchos-alfa-extension-ia.zip', [
                'Content-Type' => 'application/zip',
            ])
            ->deleteFileAfterSend(true);
    }

    public function forceDelete(Product $producto): RedirectResponse
    {
        if ($producto->orderItems()->exists()) {
            return back()->with('error', 'No se puede eliminar este producto porque tiene pedidos registrados. Puedes desactivarlo en su lugar.');
        }

        $imagePaths = array_filter([
            $producto->image_path,
            $producto->flyer_path,
            ...$producto->images->pluck('path')->all(),
        ]);

        try {
            $producto->delete();
        } catch (\Illuminate\Database\QueryException $e) {
            return back()->with('error', 'No se puede eliminar el producto porque tiene registros asociados.');
        }

        foreach ($imagePaths as $path) {
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }

        return back()->with('success', 'Producto eliminado definitivamente.');
    }

    private function formData(Product $product): array
    {
        return [
            'product' => $product,
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'availabilityOptions' => ['disponible', 'agotado', 'bajo pedido'],
        ];
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'category_id' => ['nullable', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:100'],
            'image' => ['nullable', 'image', 'max:20480'],
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => ['image', 'max:20480'],
            'description' => ['nullable', 'string'],
            'features' => ['nullable', 'string'],
            'availability' => ['required', 'string', 'max:50'],
        ]);
    }

    private function storeImage(Request $request): ?string
    {
        return $request->hasFile('image')
            ? app(WebpImageService::class)->storeAsWebp($request->file('image'), 'products')
            : null;
    }

    /**
     * Guarda cada archivo del input múltiple "images[]" en product_images en formato WebP (75%).
     */
    private function storeImages(Request $request, Product $product): void
    {
        if (! $request->hasFile('images')) {
            return;
        }

        $webpService = app(WebpImageService::class);
        $sortOrder = (int) $product->images()->max('sort_order');

        foreach ($request->file('images') as $file) {
            $product->images()->create([
                'path' => $webpService->storeAsWebp($file, 'products'),
                'sort_order' => ++$sortOrder,
            ]);
        }
    }

    /**
     * Elimina una imagen de la galería y su archivo físico.
     */
    public function destroyImage(Product $producto, ProductImage $imagen): RedirectResponse
    {
        abort_unless((int) $imagen->product_id === (int) $producto->id, 404);

        Storage::disk('public')->delete($imagen->path);
        $imagen->delete();

        return back()->with('success', 'Imagen eliminada correctamente.');
    }

    public function replaceMainImage(Request $request, Product $producto)
    {
        $request->validate(['image' => ['required', 'image', 'max:20480']]);

        if ($producto->image_path) {
            Storage::disk('public')->delete($producto->image_path);
        }
        if ($producto->flyer_path) {
            Storage::disk('public')->delete($producto->flyer_path);
        }

        $producto->update([
            'image_path' => app(WebpImageService::class)->storeAsWebp($request->file('image'), 'products'),
            'flyer_path' => null,
        ]);

        $this->sweepOrphanedImages();

        return response()->json([
            'success' => true,
            'path' => Product::getStorageUrl($producto->image_path),
        ]);
    }

    public function uploadFlyer(Request $request, Product $producto)
    {
        $request->validate(['flyer' => ['required', 'image', 'max:20480']]);

        if ($producto->flyer_path) {
            Storage::disk('public')->delete($producto->flyer_path);
        }

        $producto->update([
            'flyer_path' => app(WebpImageService::class)->storeAsWebp($request->file('flyer'), 'products/flyers'),
        ]);

        return response()->json([
            'success' => true,
            'path' => Product::getStorageUrl($producto->flyer_path),
        ]);
    }

    /**
     * Sistema de Barrido: Borra fotos antiguas que no usa el sistema.
     */
    private function sweepOrphanedImages()
    {
        $filesOnDisk = Storage::disk('public')->files('products');

        $mainImages = Product::pluck('image_path')->filter()->toArray();
        $galleryImages = ProductImage::pluck('path')->filter()->toArray();
        $usedFiles = array_merge($mainImages, $galleryImages);

        $orphans = array_diff($filesOnDisk, $usedFiles);
        foreach ($orphans as $orphan) {
            Storage::disk('public')->delete($orphan);
        }
    }

    public function replaceGalleryImage(Request $request, ProductImage $imagen)
    {
        $request->validate(['image' => ['required', 'image', 'max:20480']]);

        Storage::disk('public')->delete($imagen->path);

        $imagen->update([
            'path' => app(WebpImageService::class)->storeAsWebp($request->file('image'), 'products'),
        ]);

        $this->sweepOrphanedImages();

        return response()->json([
            'success' => true,
            'path' => Product::getStorageUrl($imagen->path),
        ]);
    }
}
