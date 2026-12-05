<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    public const SITEMAP_CACHE_KEY = 'sitemap_xml_v1';

    public const SITEMAP_CACHE_TTL_SECONDS = 3600;

    public static function clearCache(): void
    {
        Cache::forget(self::SITEMAP_CACHE_KEY);
    }

    public function index(): Response
    {
        $content = Cache::remember(self::SITEMAP_CACHE_KEY, self::SITEMAP_CACHE_TTL_SECONDS, function (): string {
            $categories = Category::where('is_active', true)->orderBy('id')->get();
            $products = Product::where('is_active', true)->with('images')->orderBy('id')->get();

            $latestDates = collect([
                $categories->max('updated_at'),
                $products->max('updated_at'),
            ])->filter();

            $siteLastMod = $latestDates->isNotEmpty()
                ? Carbon::parse($latestDates->max())->tz('UTC')->toAtomString()
                : now()->tz('UTC')->toAtomString();

            return view('site.sitemap', compact('categories', 'products', 'siteLastMod'))->render();
        });

        return response($content)->header('Content-Type', 'text/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $sitemapUrl = route('site.sitemap');

        $lines = [
            'User-agent: *',
            'Allow: /',
            '',
            '# Permitir explícitamente rastreadores de IA (AI-SEO)',
            'User-agent: GPTBot',
            'Allow: /',
            'User-agent: ChatGPT-User',
            'Allow: /',
            'User-agent: ClaudeBot',
            'Allow: /',
            'User-agent: anthropic-ai',
            'Allow: /',
            'User-agent: PerplexityBot',
            'Allow: /',
            'User-agent: OmgiliBot',
            'Allow: /',
            '',
            '# Evitar rastreo de zonas privadas y administrativas',
            'Disallow: /login',
            'Disallow: /vendedor',
            'Disallow: /dashboard',
            'Disallow: /productos',
            'Disallow: /categoria',
            'Disallow: /pedidos',
            'Disallow: /clientes',
            'Disallow: /usuarios',
            'Disallow: /estados-pedido',
            'Disallow: /vendedores',
            'Disallow: /configuracion',
            'Disallow: /cartera',
            'Disallow: /despacho',
            'Disallow: /importar',
            'Disallow: /exportar',
            '',
            "Sitemap: {$sitemapUrl}",
        ];

        return response(implode("\n", $lines)."\n", 200)
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function feed(): Response
    {
        $products = Product::where('is_active', true)->with(['category', 'images'])->get();
        $content = view('site.feed', compact('products'))->render();

        return response($content)->header('Content-Type', 'text/xml; charset=UTF-8');
    }
}
