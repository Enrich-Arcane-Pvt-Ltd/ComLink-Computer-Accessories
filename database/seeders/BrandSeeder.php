<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;

class BrandSeeder extends Seeder
{
    /**
     * Seed all hardware and accessory brands used across the catalog.
     */
    public function run(): void
    {
        $brands = [
            ['name' => 'AOAS', 'slug' => 'aoas', 'primary_hex' => '#0284c7'],
            ['name' => 'WEIBO', 'slug' => 'weibo', 'primary_hex' => '#0f766e'],
            ['name' => 'Meetion', 'slug' => 'meetion', 'primary_hex' => '#dc2626'],
            ['name' => 'EZVIZ', 'slug' => 'ezviz', 'primary_hex' => '#0ea5e9'],
            ['name' => 'HIKVISION', 'slug' => 'hikvision', 'primary_hex' => '#b91c1c'],
            ['name' => 'WD', 'slug' => 'wd', 'primary_hex' => '#1d4ed8'],
            ['name' => 'Seagate', 'slug' => 'seagate', 'primary_hex' => '#15803d'],
            ['name' => 'TP-LINK', 'slug' => 'tp-link', 'primary_hex' => '#0d9488'],
            ['name' => 'RUIJIE', 'slug' => 'ruijie', 'primary_hex' => '#2563eb'],
            ['name' => 'A&G', 'slug' => 'ag', 'primary_hex' => '#475569'],
            ['name' => 'REDLINK', 'slug' => 'redlink', 'primary_hex' => '#e11d48'],
            ['name' => 'OKOP', 'slug' => 'okop', 'primary_hex' => '#7c3aed'],
            ['name' => 'XPRINTER', 'slug' => 'xprinter', 'primary_hex' => '#0369a1'],
            ['name' => 'EPSON', 'slug' => 'epson', 'primary_hex' => '#1e40af'],
            ['name' => 'ZEBRA', 'slug' => 'zebra', 'primary_hex' => '#334155'],
            ['name' => 'DBL', 'slug' => 'dbl', 'primary_hex' => '#4f46e5'],
            ['name' => 'EP-INK', 'slug' => 'ep-ink', 'primary_hex' => '#0891b2'],
            ['name' => 'Refill-Ink', 'slug' => 'refill-ink', 'primary_hex' => '#059669'],
            ['name' => 'Kiyo', 'slug' => 'kiyo', 'primary_hex' => '#d97706'],
            ['name' => 'PELCCO', 'slug' => 'pelcco', 'primary_hex' => '#334155'],
            ['name' => 'ACL', 'slug' => 'acl', 'primary_hex' => '#b45309'],
            ['name' => 'Kingston', 'slug' => 'kingston', 'primary_hex' => '#be123c'],
            ['name' => 'KSTAR', 'slug' => 'kstar', 'primary_hex' => '#1d4ed8'],
            ['name' => 'Hiksemi', 'slug' => 'hiksemi', 'primary_hex' => '#dc2626'],
            ['name' => 'Blackbox', 'slug' => 'blackbox', 'primary_hex' => '#1e293b'],
            ['name' => 'ViewTech', 'slug' => 'viewtech', 'primary_hex' => '#0284c7'],
            ['name' => 'Canon', 'slug' => 'canon', 'primary_hex' => '#b91c1c'],
            ['name' => 'Oscoo', 'slug' => 'oscoo', 'primary_hex' => '#2563eb'],
            ['name' => 'Verbatim', 'slug' => 'verbatim', 'primary_hex' => '#0369a1'],
            ['name' => 'MemoryGhost', 'slug' => 'memoryghost', 'primary_hex' => '#6d28d9'],
            ['name' => 'Samsung', 'slug' => 'samsung', 'primary_hex' => '#1e3a8a'],
            ['name' => 'UltraHero', 'slug' => 'ultrahero', 'primary_hex' => '#4338ca'],
            ['name' => 'Pantum', 'slug' => 'pantum', 'primary_hex' => '#0f766e'],
            ['name' => 'Monova', 'slug' => 'monova', 'primary_hex' => '#475569'],
            ['name' => 'Htech Power', 'slug' => 'htech-power', 'primary_hex' => '#d97706'],
            ['name' => 'HP', 'slug' => 'hp', 'primary_hex' => '#0284c7'],
            ['name' => 'DELL', 'slug' => 'dell', 'primary_hex' => '#0369a1'],
            ['name' => 'Lenovo', 'slug' => 'lenovo', 'primary_hex' => '#dc2626'],
            ['name' => 'Gigabyte', 'slug' => 'gigabyte', 'primary_hex' => '#ea580c'],
            ['name' => 'Smart View', 'slug' => 'smart-view', 'primary_hex' => '#0891b2'],
            ['name' => 'V-TEK', 'slug' => 'v-tek', 'primary_hex' => '#4f46e5'],
            ['name' => 'Warner', 'slug' => 'warner', 'primary_hex' => '#334155'],
            ['name' => 'Intel', 'slug' => 'intel', 'primary_hex' => '#0284c7'],
            ['name' => 'NVIDIA', 'slug' => 'nvidia', 'primary_hex' => '#15803d'],
            ['name' => 'Others', 'slug' => 'others', 'primary_hex' => '#475569'],
        ];

        $sortOrder = 1;
        foreach ($brands as $brand) {
            $existing = Brand::where('slug', $brand['slug'])
                ->orWhereRaw('LOWER(name) = ?', [strtolower($brand['name'])])
                ->first();

            if (! $existing) {
                Brand::create([
                    'name' => $brand['name'],
                    'slug' => $brand['slug'],
                    'primary_hex' => $brand['primary_hex'],
                    'is_visible' => true,
                    'sort_order' => $sortOrder++,
                ]);
            } else {
                $sortOrder++;
            }
        }
    }
}
