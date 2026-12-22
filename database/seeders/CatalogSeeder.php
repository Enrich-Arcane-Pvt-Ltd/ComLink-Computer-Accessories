<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    /**
     * Seed categories, brands, specifications, and all product catalogs safely.
     *
     * On production (APP_ENV=production):
     * - Mock GRNs are skipped ($seedGrns = false), so stock stays at 0.
     * - Newly seeded products are kept hidden from storefront (is_visible = false)
     *   unless SEED_PRODUCTS_VISIBLE=true, staging them cleanly in /admin/inventory-products.
     * - Existing live visibility flags on products, categories, and brands are preserved.
     */
    public function run(): void
    {
        $existingProductVisibility = Product::pluck('is_visible', 'id')->all();
        $existingCategoryVisibility = Category::pluck('is_visible', 'id')->all();
        $existingBrandVisibility = Brand::pluck('is_visible', 'id')->all();

        $this->call([
            CategorySeeder::class,
            BrandSeeder::class,
            ProductSpecificationSeeder::class,
            AoasWeiboProductsSeeder::class,
            CableProductsSeeder::class,
            EzvizCameraProductsSeeder::class,
            HardDiskProductsSeeder::class,
            HikvisionCameraProductsSeeder::class,
            HikvisionDppProductsSeeder::class,
            InkRibbonProductsSeeder::class,
            LaptopDisplayProductsSeeder::class,
            MeetionProductsSeeder::class,
            NetworkAccessoriesProductsSeeder::class,
            OkopBluetoothProductsSeeder::class,
            OtherItemsProductsSeeder::class,
            PosAccessoriesProductsSeeder::class,
            PostProductsSeeder::class,
            UsedProductsSeeder::class,
            WallMountProductsSeeder::class,
        ]);

        // Preserve any previously hidden categories/brands on live
        foreach ($existingCategoryVisibility as $catId => $wasVisible) {
            if (! $wasVisible) {
                Category::where('id', $catId)->update(['is_visible' => false]);
            }
        }
        foreach ($existingBrandVisibility as $brandId => $wasVisible) {
            if (! $wasVisible) {
                Brand::where('id', $brandId)->update(['is_visible' => false]);
            }
        }

        // Stage newly seeded products in /admin/inventory-products only (hidden from storefront) on production
        $keepVisible = filter_var(env('SEED_PRODUCTS_VISIBLE', app()->environment('local')), FILTER_VALIDATE_BOOLEAN);
        if (! $keepVisible) {
            $existingIds = array_keys($existingProductVisibility);
            $query = Product::query();
            if (! empty($existingIds)) {
                $query->whereNotIn('id', $existingIds);
            }
            $hiddenCount = $query->update(['is_visible' => false]);
            $this->command?->info("Staged {$hiddenCount} newly seeded products in /admin/inventory-products (hidden from storefront until GRN & publish).");

            // Also preserve visibility of any previously existing products
            foreach ($existingProductVisibility as $prodId => $wasVisible) {
                if (! $wasVisible) {
                    Product::where('id', $prodId)->update(['is_visible' => false]);
                }
            }
        }
    }
}
