@extends('site.layouts.app')

@section('title', 'Catálogo Mayorista | Cauchos para Motos y Bicicletas | Cauchos Alfa')

@section('schema')
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "CollectionPage",
  "name": "Catálogo de Cauchos para Motos y Bicicletas - Cauchos Alfa",
  "description": "Explora nuestro catálogo de fábrica e importación directa de cauchos, cauchos para motos, repuestos de bicicletas y bicicletas en Cali.",
  "url": {!! json_encode(url()->current()) !!},
  "mainEntity": {
    "@@type": "ItemList",
    "itemListElement": [
      @foreach($products as $index => $product)
      {
        "@@type": "ListItem",
        "position": {{ $index + 1 }},
        "item": {
          "@@type": "Product",
          "name": {!! json_encode($product->name) !!},
          "image": {!! json_encode(count($product->imageUrls()) > 0 ? $product->imageUrls()[0] : '') !!}
        }
      }@if(!$loop->last),@endif
      @endforeach
    ]
  }
}
</script>
@endsection

@section('content')
    <section class="bg-void text-white py-5 text-center" style="margin-top: 70px;">
        <div class="container">
            <h1 class="section-title">Catálogo de Cauchos para motos</h1>
            <p class="lead mb-0">Conoce nuestro catalogo de productos para motos de diferentes marcas.</p>
            @auth
                @if (auth()->user()->isSeller())
                    <div class="mt-3">
                        <a href="{{ route('site.seller.catalog.latest') }}" class="btn btn-red">
                            <i class="bi bi-file-earmark-pdf"></i> Descargar último catálogo (PDF)
                        </a>
                    </div>
                @endif
            @endauth
        </div>
    </section>

    <section class="container py-5">
        <div class="mb-3">
            <h3 class="font-weight-bold text-white mb-1">Categorías</h3>
            <p class="text-muted-custom small mb-0">Filtra por el tipo de neumático o repuesto que necesitas</p>
        </div>

        <div id="categoryPillsContainer" class="d-flex flex-nowrap flex-md-wrap overflow-auto pb-2 mb-4" style="gap: 8px;">
            <a href="{{ route('site.catalog', array_filter(['q' => $search])) }}"
                data-base-url="{{ route('site.catalog') }}"
                class="btn btn-sm d-inline-flex align-items-center category-pill-all {{ !$selectedCategory ? 'border-danger text-white' : 'text-white-50' }}"
                style="border-radius: 20px; white-space: nowrap; padding: 6px 14px; transition: 0.2s; {{ !$selectedCategory ? 'background: var(--bike-red); border: 1px solid var(--bike-red); font-weight: 600;' : 'background: var(--bike-charcoal); border: 1px solid rgba(255,255,255,0.15);' }}">
                <i class="bi bi-grid-3x3-gap-fill mr-1"></i> Todos
            </a>
            @foreach ($categories as $category)
                @php
                    $isActiveCat = $selectedCategory && $selectedCategory->id == $category->id;
                    $categoryBaseUrl = route('site.catalog.category', ['slug' => \Illuminate\Support\Str::slug($category->name), 'categoriaId' => $category->id]);
                @endphp
                <a href="{{ route('site.catalog.category', array_merge(['slug' => \Illuminate\Support\Str::slug($category->name), 'categoriaId' => $category->id], array_filter(['q' => $search]))) }}"
                    data-base-url="{{ $categoryBaseUrl }}"
                    class="btn btn-sm d-inline-flex align-items-center category-pill-item {{ $isActiveCat ? 'border-danger text-white' : 'text-white-50' }}"
                    data-category-name="{{ mb_strtolower($category->name) }}"
                    style="border-radius: 20px; white-space: nowrap; padding: 6px 14px; transition: 0.2s; {{ $isActiveCat ? 'background: var(--bike-red); border: 1px solid var(--bike-red); font-weight: 600;' : 'background: var(--bike-charcoal); border: 1px solid rgba(255,255,255,0.15);' }}">
                    <span>{{ $category->name }}</span>
                    <span class="badge ml-2" style="background: rgba(0,0,0,0.28); color: #fff; font-weight: 500;">{{ $category->products_count }}</span>
                </a>
            @endforeach
        </div>

        @php
            $searchActionUrl = $selectedCategory
                ? route('site.catalog.category', ['slug' => \Illuminate\Support\Str::slug($selectedCategory->name), 'categoriaId' => $selectedCategory->id])
                : route('site.catalog');
        @endphp
        <div id="productos-catalogo" class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4" style="gap: 12px;">
            <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
                <h3 class="font-weight-bold text-white mb-0">
                    @if ($selectedCategory)
                        {{ $selectedCategory->name }}
                    @else
                        Todos los productos
                    @endif
                </h3>
                <span id="catalogResultsCount" class="badge p-2" style="background: var(--bike-red); color: white;">
                    {{ $products->total() }} {{ $products->total() === 1 ? 'resultado' : 'resultados' }}
                </span>
            </div>

            <form id="productSearchForm" method="GET" action="{{ $searchActionUrl }}" class="catalog-search-form" style="min-width: 260px; max-width: 470px; width: 100%;">
                <div class="catalog-search-box d-flex align-items-center">
                    <span class="catalog-search-prefix d-flex align-items-center justify-content-center" aria-hidden="true">
                        <span id="productSearchSpinner" class="spinner-border spinner-border-sm text-danger d-none" role="status"></span>
                        <i id="productSearchIcon" class="bi bi-search"></i>
                    </span>
                    <input type="text"
                        id="productSearchInput"
                        name="q"
                        value="{{ $search ?? '' }}"
                        class="form-control catalog-search-input"
                        placeholder="Buscar producto por nombre, referencia..."
                        aria-label="Buscar producto"
                        autocomplete="off">
                    <div class="catalog-search-clear-wrap {{ empty($search) ? 'd-none' : '' }}" id="clearProductSearchWrap">
                        <button type="button" id="clearProductSearchBtn" class="btn btn-sm catalog-search-clear-btn" title="Limpiar búsqueda" aria-label="Limpiar búsqueda">
                            <i class="bi bi-x-lg"></i>
                            <span class="d-none d-sm-inline ml-1">Limpiar</span>
                        </button>
                    </div>
                    <button type="submit" class="btn catalog-search-submit-btn">
                        Buscar
                    </button>
                </div>
            </form>
        </div>

        <div id="catalogResultsContainer">
            @include('site.partials.catalog-products', [
                'products' => $products,
                'selectedCategory' => $selectedCategory,
                'search' => $search ?? '',
            ])
        </div>

        <!-- SEO Text Block -->
        <div class="row mt-5 pt-4 border-top">
            <div class="col-12">
                <h5>Fabricantes e Importadores de Cauchos para Motocicletas</h5>
                <p class="text-muted" style="font-size: 0.9rem;">
                En <strong>Cauchos Alfa</strong> nos especializamos en la <strong>fabricación de cauchos para motocicletas</strong>, así como en la importación y distribución mayorista y venta al detal de repuestos para motos en Cali, con envíos a toda Colombia. Contamos con un amplio portafolio de productos de caucho compatibles con diferentes marcas y modelos de motocicletas, diseñados para ofrecer resistencia, durabilidad y un óptimo rendimiento.</p>
                <p class="text-muted">Nuestro catálogo incluye cadenas, pastillas de freno, componentes de transmisión y una amplia variedad de repuestos para motocicletas, ofreciendo soluciones confiables para talleres, distribuidores, almacenes de repuestos y clientes particulares.</p>
                <p class="text-muted">En <strong>Cauchos Alfa</strong> trabajamos para satisfacer las necesidades del sector motociclista, ofreciendo productos de calidad, precios competitivos y soluciones especializadas que contribuyen al rendimiento, la seguridad y la durabilidad de las motocicletas.
                </p>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<style>
    .catalog-search-box {
        background: var(--bike-charcoal);
        border: 1px solid rgba(255, 255, 255, 0.16);
        border-radius: 9999px;
        padding: 4px 4px 4px 14px;
        gap: 6px;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .catalog-search-box:focus-within {
        border-color: var(--bike-red);
        box-shadow: 0 0 0 0.2rem rgba(230, 0, 18, 0.2);
    }
    .catalog-search-prefix {
        color: var(--bike-gray);
        font-size: 0.95rem;
        flex-shrink: 0;
    }
    .catalog-search-input {
        background: transparent !important;
        border: 0 !important;
        color: #ffffff !important;
        box-shadow: none !important;
        padding: 0.375rem 0.25rem;
        font-size: 0.92rem;
        height: 36px;
        min-width: 0;
    }
    .catalog-search-input::placeholder {
        color: rgba(255, 255, 255, 0.45);
    }
    .catalog-search-clear-wrap {
        flex-shrink: 0;
    }
    .catalog-search-clear-btn {
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.12);
        color: rgba(255, 255, 255, 0.85);
        border-radius: 9999px;
        padding: 0.3rem 0.7rem;
        font-size: 0.8rem;
        line-height: 1.2;
        display: inline-flex;
        align-items: center;
        transition: background-color 0.2s ease, color 0.2s ease;
    }
    .catalog-search-clear-btn:hover,
    .catalog-search-clear-btn:focus {
        background: rgba(255, 255, 255, 0.18);
        color: #ffffff;
        box-shadow: none;
    }
    .catalog-search-submit-btn {
        background-color: var(--bike-red);
        border: 1px solid var(--bike-red);
        color: #ffffff;
        border-radius: 9999px;
        padding: 0.4rem 1.15rem;
        font-size: 0.88rem;
        font-weight: 600;
        line-height: 1.25;
        height: 36px;
        flex-shrink: 0;
        transition: background-color 0.2s ease, border-color 0.2s ease;
    }
    .catalog-search-submit-btn:hover,
    .catalog-search-submit-btn:focus {
        background-color: var(--bike-red-hover);
        border-color: var(--bike-red-hover);
        color: #ffffff;
        box-shadow: none;
    }
</style>
<script>
$(document).ready(function () {
    const $searchForm = $('#productSearchForm');
    const $searchInput = $('#productSearchInput');
    const $clearWrap = $('#clearProductSearchWrap');
    const $resultsContainer = $('#catalogResultsContainer');
    const $resultsCount = $('#catalogResultsCount');
    const $searchIcon = $('#productSearchIcon');
    const $searchSpinner = $('#productSearchSpinner');
    let debounceTimer = null;
    let activeController = null;

    function scrollToProductsSection() {
        const productosSection = document.getElementById('productos-catalogo');
        if (!productosSection) {
            return;
        }
        const navbar = document.querySelector('nav.navbar, .navbar');
        const offset = (navbar ? navbar.offsetHeight : 70) + 16;
        const targetTop = productosSection.getBoundingClientRect().top + window.pageYOffset - offset;
        window.scrollTo({
            top: Math.max(0, targetTop),
            behavior: 'smooth'
        });
    }

    function updateClearButton() {
        const hasText = ($searchInput.val() || '').trim().length > 0;
        $clearWrap.toggleClass('d-none', !hasText);
    }

    function updateCategoryPillUrls(query) {
        const trimmed = (query || '').trim();
        $('#categoryPillsContainer a[data-base-url]').each(function () {
            const baseUrl = $(this).attr('data-base-url');
            const url = new URL(baseUrl, window.location.origin);
            if (trimmed !== '') {
                url.searchParams.set('q', trimmed);
            }
            $(this).attr('href', url.pathname + url.search);
        });
    }

    function setLoading(isLoading) {
        $searchIcon.toggleClass('d-none', isLoading);
        $searchSpinner.toggleClass('d-none', !isLoading);
    }

    function initSellerCartForms() {
        $('#catalogResultsContainer form.form-seller-add-to-cart').each(function () {
            if ($(this).data('validator')) {
                return;
            }
            $(this).validate({
                rules: {
                    quantity: {
                        required: true,
                        digits: true,
                        min: 1
                    }
                },
                messages: {
                    quantity: {
                        required: 'Ingresa la cantidad.',
                        digits: 'Solo se permiten números enteros.',
                        min: 'La cantidad mínima debe ser al menos {0}.'
                    }
                },
                errorElement: 'span',
                errorClass: 'invalid-feedback d-block',
                highlight: function (element) {
                    $(element).addClass('is-invalid').removeClass('is-valid');
                },
                unhighlight: function (element) {
                    $(element).removeClass('is-invalid');
                },
                errorPlacement: function (error, element) {
                    if (element.closest('.input-group').length) {
                        error.insertAfter(element.closest('.input-group'));
                    } else {
                        error.insertAfter(element);
                    }
                },
                submitHandler: function (form) {
                    form.submit();
                }
            });
        });
    }

    function fetchProducts(targetUrl, shouldScroll) {
        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();
        setLoading(true);

        fetch(targetUrl, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            signal: activeController.signal
        })
        .then(function (response) {
            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }
            return response.json();
        })
        .then(function (data) {
            $resultsContainer.html(data.html);
            if (data.results_text) {
                $resultsCount.text(data.results_text);
            }
            window.history.replaceState({}, '', targetUrl);
            initSellerCartForms();
            $('#catalogResultsContainer .carousel').carousel();
            if (shouldScroll) {
                scrollToProductsSection();
            }
        })
        .catch(function (error) {
            if (error.name !== 'AbortError') {
                window.location.href = targetUrl;
            }
        })
        .finally(function () {
            setLoading(false);
        });
    }

    function buildSearchUrl(page) {
        const baseAction = $searchForm.attr('action') || window.location.pathname;
        const url = new URL(baseAction, window.location.origin);
        const query = ($searchInput.val() || '').trim();
        if (query !== '') {
            url.searchParams.set('q', query);
        }
        if (page) {
            url.searchParams.set('page', page);
        }
        return url.pathname + url.search;
    }

    $searchInput.on('input', function () {
        updateClearButton();
        updateCategoryPillUrls($searchInput.val());
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(function () {
            fetchProducts(buildSearchUrl(), false);
        }, 300);
    });

    $searchForm.on('submit', function (e) {
        e.preventDefault();
        clearTimeout(debounceTimer);
        updateCategoryPillUrls($searchInput.val());
        fetchProducts(buildSearchUrl(), false);
    });

    $('#clearProductSearchBtn').on('click', function () {
        clearTimeout(debounceTimer);
        $searchInput.val('');
        updateClearButton();
        updateCategoryPillUrls('');
        fetchProducts(buildSearchUrl(), false);
        $searchInput.focus();
    });

    $resultsContainer.on('click', '.js-clear-product-search', function (e) {
        e.preventDefault();
        clearTimeout(debounceTimer);
        $searchInput.val('');
        updateClearButton();
        updateCategoryPillUrls('');
        fetchProducts(buildSearchUrl(), false);
        $searchInput.focus();
    });

    $resultsContainer.on('click', '.catalog-pagination a', function (e) {
        const href = $(this).attr('href');
        if (!href) {
            return;
        }
        e.preventDefault();
        const url = new URL(href, window.location.origin);
        fetchProducts(url.pathname + url.search, true);
    });

    @if ($selectedCategory || !empty($search) || request()->has('page'))
        scrollToProductsSection();
    @endif

    initSellerCartForms();
});
</script>
@endpush

