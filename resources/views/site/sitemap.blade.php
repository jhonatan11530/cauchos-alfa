{!! '<' . '?xml version="1.0" encoding="UTF-8"?' . '>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
    <url>
        <loc>{{ route('site.home') }}</loc>
        <lastmod>{{ $siteLastMod }}</lastmod>
        <changefreq>daily</changefreq>
        <priority>1.0</priority>
    </url>
    <url>
        <loc>{{ route('site.catalog') }}</loc>
        <lastmod>{{ $siteLastMod }}</lastmod>
        <changefreq>daily</changefreq>
        <priority>0.9</priority>
    </url>
@foreach($categories as $category)
    <url>
        <loc>{{ route('site.catalog.category', ['slug' => \Illuminate\Support\Str::slug($category->name), 'categoriaId' => $category->id]) }}</loc>
        <lastmod>{{ $category->updated_at ? $category->updated_at->tz('UTC')->toAtomString() : $siteLastMod }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>
@endforeach
@foreach($products as $product)
    <url>
        <loc>{{ route('site.product', ['slug' => \Illuminate\Support\Str::slug($product->name), 'id' => $product->id]) }}</loc>
        <lastmod>{{ $product->updated_at ? $product->updated_at->tz('UTC')->toAtomString() : $siteLastMod }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.9</priority>
@foreach($product->imageUrls() as $imgUrl)
@php
    $absoluteImgUrl = (str_starts_with($imgUrl, 'http://') || str_starts_with($imgUrl, 'https://')) ? $imgUrl : url($imgUrl);
@endphp
@if(!str_starts_with($absoluteImgUrl, 'data:'))
        <image:image>
            <image:loc>{{ $absoluteImgUrl }}</image:loc>
            <image:title>{{ $product->name }}</image:title>
        </image:image>
@endif
@endforeach
    </url>
@endforeach
</urlset>
