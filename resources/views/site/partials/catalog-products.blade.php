<div class="row">
    @if (count($products) > 0)
        @foreach ($products as $product)
            <div class="col-12 col-sm-6 col-lg-3 mb-4">
                <div class="product-card h-100 shadow-sm">
                    <div class="bg-graphite d-flex align-items-center justify-content-center"
                        style="height: 220px; overflow: hidden; background: var(--bike-graphite) !important;">
                        {{-- Galería de producto: carousel si hay varias imágenes, imagen simple si hay una --}}
                        @php
                            $urls = $product->imageUrls();
                        @endphp
                        @if (count($urls) > 1)
                            <div id="gallery-{{ $product->id }}" class="carousel slide carousel-fade w-100"
                                data-ride="carousel">
                                <div class="carousel-inner">
                                    @foreach ($urls as $i => $url)
                                        <div class="carousel-item {{ $i === 0 ? 'active' : '' }}">
                                            <img src="{{ $url }}" class="d-block w-100 card-img-top"
                                                alt="{{ $product->name }} - imagen {{ $i + 1 }}"
                                                loading="lazy"
                                                style="aspect-ratio: 4 / 3; object-fit: cover;max-height: 100%; transition: 0.3s;"
                                                onmouseover="this.style.transform='scale(1.1)'"
                                                onmouseout="this.style.transform='scale(1)'">
                                        </div>
                                    @endforeach
                                </div>
                                <button class="carousel-control-prev" type="button"
                                    data-target="#gallery-{{ $product->id }}" data-slide="prev">
                                    <span class="bg-dark rounded-circle d-flex align-items-center justify-content-center" style="width: 35px; height: 35px; opacity: 0.8;">
                                        <span class="carousel-control-prev-icon" style="width: 15px; height: 15px;" aria-hidden="true"></span>
                                    </span>
                                    <span class="sr-only">Anterior</span>
                                </button>
                                <button class="carousel-control-next" type="button"
                                    data-target="#gallery-{{ $product->id }}" data-slide="next">
                                    <span class="bg-dark rounded-circle d-flex align-items-center justify-content-center" style="width: 35px; height: 35px; opacity: 0.8;">
                                        <span class="carousel-control-next-icon" style="width: 15px; height: 15px;" aria-hidden="true"></span>
                                    </span>
                                    <span class="sr-only">Siguiente</span>
                                </button>
                                <ol class="carousel-indicators">
                                    @foreach ($urls as $i => $url)
                                        <li data-target="#gallery-{{ $product->id }}"
                                            data-slide-to="{{ $i }}"
                                            class="{{ $i === 0 ? 'active' : '' }}"
                                            aria-label="Imagen {{ $i + 1 }}"></li>
                                    @endforeach
                                </ol>
                            </div>
                        @elseif (count($urls) === 1)
                            <img src="{{ $urls[0] }}" class="card-img-top w-100" alt="{{ $product->name }}"
                                loading="lazy"
                                style="aspect-ratio: 4 / 3; object-fit: cover;max-height: 100%; transition: 0.3s;"
                                onmouseover="this.style.transform='scale(1.1)'"
                                onmouseout="this.style.transform='scale(1)'">
                        @else
                            <svg class="card-img-top w-100" style="aspect-ratio: 4 / 3; background-color: #2b3035;" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 300">
                                <rect width="100%" height="100%" fill="#2b3035"/>
                                <text x="50%" y="50%" fill="#6c757d" font-family="sans-serif" font-size="18" text-anchor="middle" dominant-baseline="middle">Sin Imagen</text>
                            </svg>
                        @endif
                    </div>
                    <div class="p-3">
                        <p class="text-red font-weight-bold mb-1" style="font-size:.75rem; letter-spacing:.05em;">
                            {{ $product->category->name ?? 'General' }}
                        </p>
                        <h5 class="font-weight-bold mb-2">
                            <a href="{{ route('site.product', ['slug' => \Illuminate\Support\Str::slug($product->name), 'id' => $product->id]) }}" class="text-white text-decoration-none">
                                {{ $product->name }}
                            </a>
                        </h5>
                        <p class="text-muted-custom small mb-2">{{ \Illuminate\Support\Str::limit($product->description, 60) }}</p>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="small font-weight-bold text-white">Ref:
                                {{ $product->reference ?? 'N/A' }}</span>
                            <span
                                class="badge {{ $product->availability === 'disponible' ? 'badge-success' : 'badge-secondary' }}"
                                style="font-size: .7rem;">
                                {{ $product->availability === 'disponible' ? 'Disponible' : 'No disponible' }}
                            </span>
                        </div>
                        <div class="mb-3">
                            <a href="{{ route('site.product', ['slug' => \Illuminate\Support\Str::slug($product->name), 'id' => $product->id]) }}" class="btn btn-sm btn-outline-danger w-100" style="border-radius: 20px;">Ver más detalles</a>
                        </div>

                        @auth
                            @if (auth()->user()->isSeller())
                                <form method="POST" action="{{ route('site.seller.add') }}" id="form-add-to-cart-{{ $product->id }}" class="mt-2 form-seller-add-to-cart">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                                    <div class="input-group input-group-sm">
                                        <input type="number" name="quantity" value="1" min="1"
                                            class="form-control bg-dark text-white border-secondary"
                                            style="max-width: 60px" required>
                                        <div class="input-group-append">
                                            <button type="submit" class="btn btn-red"
                                                {{ $product->availability !== 'disponible' ? 'disabled' : '' }}>
                                                <i class="bi bi-cart-plus"></i>
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            @endif
                        @endauth
                    </div>
                </div>
            </div>
        @endforeach
    @else
        <div class="col-12 text-center py-5">
            @if (! empty($search))
                <p class="text-muted-custom mb-3">
                    No se encontraron productos que coincidan con <strong>&ldquo;{{ $search }}&rdquo;</strong>{{ $selectedCategory ? ' en '.$selectedCategory->name : '' }}.
                </p>
                <a href="{{ $selectedCategory ? route('site.catalog.category', ['slug' => \Illuminate\Support\Str::slug($selectedCategory->name), 'categoriaId' => $selectedCategory->id]) : route('site.catalog') }}"
                   class="btn btn-sm btn-outline-light js-clear-product-search"
                   style="border-radius: 9999px; padding: 0.45rem 1.25rem;">
                    <i class="bi bi-arrow-counterclockwise mr-1"></i> Limpiar búsqueda
                </a>
            @else
                <p class="text-muted-custom">No se encontraron productos en esta categoría.</p>
            @endif
        </div>
    @endif
</div>

<div class="mt-4 d-flex justify-content-center catalog-pagination">
    {{ $products->appends(request()->query())->links() }}
</div>
