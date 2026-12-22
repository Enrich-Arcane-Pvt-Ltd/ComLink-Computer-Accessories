<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    /**
     * Seed categories, brands, specifications, and all product catalogs.
     * On production (APP_ENV=production), mock GRNs are automatically skipped.
     */
    public function run(): void
    {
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
    }
}
