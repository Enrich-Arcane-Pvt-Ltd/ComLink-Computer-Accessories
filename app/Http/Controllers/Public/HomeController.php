<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\GalleryItem;
use App\Models\Slide;
use App\Models\Testimonial;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * Method index
     */
    public function index(): Response
    {
        $homeData = Cache::remember('home_page_data', 300, function () {
            return $this->buildHomeData();
        });

        return Inertia::render('Home/Index', $homeData);
    }

    private function buildHomeData(): array
    {

        // Pre-fetch visible product associations so counts precisely reflect visible catalog products
        $productCategoryMap = \Illuminate\Support\Facades\DB::table('category_product')
            ->join('products', 'products.id', '=', 'category_product.product_id')
            ->where('products.is_visible', true)
            ->select('category_product.category_id', 'category_product.product_id')
            ->get()
            ->groupBy('category_id');

        // 1. Dynamic Categories Data Fetching (Main visible categories ordered by sort_order)
        $categories = Category::main()
            ->visible()
            ->with(['children' => fn ($q) => $q->visible()])
            ->orderBy('sort_order', 'asc')
            ->get()
            ->map(function ($category) use ($productCategoryMap) {
                $childIds = $category->children->pluck('id')->all();
                $allCategoryIds = array_merge([$category->id], $childIds);

                $allProductIds = collect();
                foreach ($allCategoryIds as $cid) {
                    if ($productCategoryMap->has($cid)) {
                        $allProductIds = $allProductIds->merge($productCategoryMap->get($cid)->pluck('product_id'));
                    }
                }

                return [
                    'id' => $category->id,
                    'name' => $category->name ?? 'Unknown Category',
                    'slug' => $category->slug,
                    'count' => $allProductIds->unique()->count(),
                    'image' => $category->image_url ?? url('/images/placeholder.png'),
                ];
            });

        // 2. Dynamic Testimonials Data Fetching
        $testimonials = Testimonial::where('is_active', true)
            ->latest()
            ->limit(12)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => (string) $item->id,
                    'name' => $item->name ?? 'Anonymous',
                    'location' => $item->location ?? 'Verified Buyer',
                    'avatar' => $item->avatar_url,
                    'rating' => (int) ($item->rating ?? 5),
                    'quote' => $item->quote ?? '',
                ];
            });

        $allSlides = Slide::where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->get();

        $heroSlides = $allSlides->where('location', 'hero')->values()->map(function ($slide) {
            return [
                'id' => $slide->id,
                'image' => $slide->image_url,
                'title' => $slide->title ?? 'Default Title',
                'subtitle' => $slide->subtitle ?? '',
                'description' => $slide->description ?? '',
                'cta' => $slide->button_text ?? 'Shop Now',
                'link' => $slide->button_url ?? '/',
            ];
        });

        if ($heroSlides->isEmpty()) {
            $heroSlides = collect([[
                'id' => 1,
                'image' => '/images/login-bg.png',
                'title' => 'EMPOWER YOUR DIGITAL WORKSPACE',
                'subtitle' => 'Genuine Hardware & Accessories',
                'description' => 'Discover cutting-edge computer components, high-speed storage, and gaming accessories with official warranty.',
                'cta' => 'Explore Products',
                'link' => '/shop',
            ]]);
        }

        // 3. Dynamic Products Data Fetching (Real products added by admin)
        $realProducts = \App\Models\Product::where('is_visible', true)
            ->with(['brand', 'categories'])
            ->latest()
            ->take(12)
            ->get();

        $formatCard = function (\App\Models\Product $p) {
            $cat = $p->categories->firstWhere('parent_id', null) ?? $p->categories->first();
            $subCat = $p->categories->firstWhere('parent_id', '!=', null);
            $rawImg = ! empty($p->images) && is_array($p->images) ? $p->images[0] : null;
            $image = $rawImg ? ((str_starts_with($rawImg, 'http') || str_starts_with($rawImg, '/')) ? $rawImg : asset('storage/'.$rawImg)) : '/images/placeholder.png';

            return [
                'id' => $p->id,
                'name' => $p->name,
                'image' => $image,
                'category' => $cat?->name ?? 'Hardware',
                'categorySlug' => $cat?->slug ?? '',
                'subCategory' => $subCat?->name,
                'subCategorySlug' => $subCat?->slug ?? '',
                'originalPrice' => (float) $p->price,
                'latestPrice' => $p->sale_price !== null ? (float) $p->sale_price : (float) $p->price,
                'discountPercent' => ($p->sale_price && $p->price > 0) ? max(0, round((($p->price - $p->sale_price) / $p->price) * 100)) : 0,
                'inStock' => ($p->quantity ?? 0) > 0,
                'condition' => $p->condition ?? 'Brand New',
                'brand' => $p->brand?->name ?? 'ComLink',
                'rating' => 4.9,
                'reviews' => 24,
            ];
        };

        if ($realProducts->isNotEmpty()) {
            $newestProducts = $realProducts->map($formatCard)->values()->all();

            $featured = \App\Models\Product::where('is_visible', true)
                ->where('is_featured', true)
                ->with(['brand', 'categories'])
                ->latest()
                ->take(12)
                ->get();

            if ($featured->isEmpty()) {
                $featured = $realProducts;
            }

            $bestSellerProducts = $featured->map($formatCard)->values()->all();
        } else {
            $newestProducts = [];
            $bestSellerProducts = [];
        }

        $instagramImages = GalleryItem::where('is_visible', true)
            ->where('is_featured_home', true)
            ->orderBy('sort_order', 'asc')
            ->get()
            ->map(function ($item) {
                return $item->image_url;
            })
            ->toArray();

        return [
            'title' => 'Home - ComLink Computer Accessories',
            'categories' => $categories,
            'products' => $newestProducts,
            'newestProducts' => $newestProducts,
            'bestSellerProducts' => $bestSellerProducts,
            'testimonials' => $testimonials,
            'slides' => $heroSlides,
            'instagramImages' => $instagramImages,
        ];
    }
}
