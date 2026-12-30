<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $resolveImage = static function (?string $relativePath): ?string {
            if (! $relativePath) {
                return null;
            }

            if (file_exists(public_path($relativePath)) || file_exists(storage_path('app/public/' . $relativePath))) {
                return $relativePath;
            }

            return null;
        };

        $catalog = [
            [
                'name' => 'Laptops',
                'slug' => 'laptops',
                'image' => 'images/categories/laptops.png',
                'description' => 'High-performance gaming, business, and ultrabook laptops.',
                'sort_order' => 1,
                'subcategories' => [],
            ],
            [
                'name' => 'PC Components',
                'slug' => 'pc-components',
                'image' => 'images/categories/PCComponents.png',
                'description' => 'Core hardware, processors, graphics cards, motherboards and internal components.',
                'sort_order' => 2,
                'subcategories' => [
                    ['name' => 'Processors', 'slug' => 'processors', 'image' => 'images/categories/processors.webp'],
                    ['name' => 'Processor Fans', 'slug' => 'processor-fans', 'image' => 'images/categories/coolers.webp'],
                    ['name' => 'Motherboards', 'slug' => 'motherboards', 'image' => 'images/categories/motherboards.webp'],
                    ['name' => 'Coolers', 'slug' => 'coolers', 'image' => 'images/categories/coolers.webp'],
                    ['name' => 'RAM', 'slug' => 'ram', 'image' => 'images/categories/memory.webp'],
                    ['name' => 'Memory Cards', 'slug' => 'memory-cards', 'image' => 'images/categories/memory.webp'],
                    ['name' => 'SSD', 'slug' => 'ssd', 'image' => 'images/categories/ssd.webp'],
                    ['name' => 'Hard Disk', 'slug' => 'hard-disk', 'image' => 'images/categories/hard-disk.webp'],
                    ['name' => 'Graphic Cards', 'slug' => 'graphic-cards', 'image' => 'images/categories/graphic-cards.webp'],
                    ['name' => 'Power Supply', 'slug' => 'power-supply', 'image' => 'images/categories/power-supply.webp'],
                    ['name' => 'Thermal Paste', 'slug' => 'thermal-paste', 'image' => 'images/categories/thermal-paste.webp'],
                    ['name' => 'PC Cases', 'slug' => 'pc-cases', 'image' => 'images/categories/pc-cases.webp'],
                ],
            ],
            [
                'name' => 'Peripherals',
                'slug' => 'peripherals',
                'image' => 'images/categories/peripherals.png',
                'description' => 'Gaming and office peripherals, keyboards, mice, headsets, and creator accessories.',
                'sort_order' => 3,
                'subcategories' => [
                    ['name' => 'Headsets', 'slug' => 'headsets', 'image' => 'images/categories/headsets.webp'],
                    ['name' => 'Keyboards', 'slug' => 'keyboards', 'image' => 'images/categories/keyboards.webp'],
                    ['name' => 'Mouse', 'slug' => 'mouse', 'image' => 'images/categories/mouse.webp'],
                    ['name' => 'Mouse Pad', 'slug' => 'mouse-pad', 'image' => 'images/categories/mouse-pad.webp'],
                    ['name' => 'Speakers', 'slug' => 'speakers', 'image' => 'images/categories/speakers.webp'],
                    ['name' => 'Webcam', 'slug' => 'webcam', 'image' => 'images/categories/webcam.webp'],
                    ['name' => 'Cables', 'slug' => 'cables', 'image' => 'images/categories/cables.webp'],
                    ['name' => 'Cooling Pads', 'slug' => 'cooling-pads', 'image' => 'images/categories/cooling-pads.webp'],
                    ['name' => 'Gaming Kits', 'slug' => 'gaming-kits', 'image' => 'images/categories/gaming-kits.webp'],
                    ['name' => 'Combo Packs', 'slug' => 'combo-packs', 'image' => 'images/categories/combo-packs.webp'],
                    ['name' => 'Converters', 'slug' => 'converters', 'image' => 'images/categories/converters.webp'],
                    ['name' => 'Adapters', 'slug' => 'adapters', 'image' => 'images/categories/adapters.webp'],
                    ['name' => 'Video & Creator Equipments', 'slug' => 'video-creator-equipments', 'image' => 'images/categories/video-creator-equipments.webp'],
                ],
            ],
            [
                'name' => 'Monitors & Displays',
                'slug' => 'monitors-displays',
                'image' => 'images/categories/displays.png',
                'description' => 'High-refresh rate gaming monitors, 4K displays, and dual-monitor accessories.',
                'sort_order' => 4,
                'subcategories' => [
                    ['name' => 'Displays', 'slug' => 'displays', 'image' => 'images/categories/displays.png'],
                    ['name' => 'Monitors', 'slug' => 'monitors', 'image' => 'images/categories/displays.png'],
                ],
            ],
            [
                'name' => 'Gaming',
                'slug' => 'gaming',
                'image' => 'images/categories/gaming.png',
                'description' => 'Dedicated gaming equipment, consoles, controllers, and battle station essentials.',
                'sort_order' => 5,
                'subcategories' => [
                    ['name' => 'Laptops', 'slug' => 'gaming-laptops', 'image' => 'images/categories/gaming-laptops.webp'],
                    ['name' => 'Consoles', 'slug' => 'consoles', 'image' => 'images/categories/consoles.webp'],
                    ['name' => 'Controllers', 'slug' => 'controllers', 'image' => 'images/categories/controllers.webp'],
                ],
            ],
            [
                'name' => 'Products',
                'slug' => 'products',
                'image' => 'images/categories/products.png',
                'description' => 'Complete desktop computers, power backup systems, ergonomic desks, networking, and office equipment.',
                'sort_order' => 6,
                'subcategories' => [
                    ['name' => 'System Units', 'slug' => 'system-units', 'image' => null],
                    ['name' => 'Computers', 'slug' => 'computers', 'image' => null],
                    ['name' => 'Laptops & Notebooks', 'slug' => 'laptops-notebooks', 'image' => 'images/categories/laptops.png'],
                    ['name' => 'Laptop Bags & Backpacks', 'slug' => 'laptop-bags-backpacks', 'image' => null],
                    ['name' => 'Laptop Stands', 'slug' => 'laptop-stands', 'image' => null],
                    ['name' => 'Monitors', 'slug' => 'monitors-products', 'image' => 'images/categories/displays.png'],
                    ['name' => 'Flash Drives', 'slug' => 'flash-drives', 'image' => null],
                    ['name' => 'Solid State Drives (SSD)', 'slug' => 'ssd-storage', 'image' => null],
                    ['name' => 'UPS', 'slug' => 'ups', 'image' => null],
                    ['name' => 'Power Banks', 'slug' => 'power-banks', 'image' => null],
                    ['name' => 'Power Supplies', 'slug' => 'power-supplies', 'image' => null],
                    ['name' => 'Batteries', 'slug' => 'batteries', 'image' => null],
                    ['name' => 'Extension Cards', 'slug' => 'extension-cards', 'image' => null],
                    ['name' => 'Chairs', 'slug' => 'chairs', 'image' => null],
                    ['name' => 'Tables', 'slug' => 'tables', 'image' => null],
                    ['name' => 'Wall Mounts', 'slug' => 'wall-mounts', 'image' => null],
                    ['name' => 'Printers', 'slug' => 'printers', 'image' => null],
                    ['name' => 'POS Printers & Accessories', 'slug' => 'pos-printers-accessories', 'image' => null],
                    ['name' => 'Toners and Cartridges', 'slug' => 'toners-cartridges', 'image' => null],
                    ['name' => 'Ink & Ribbons', 'slug' => 'ink-ribbons', 'image' => null],
                    ['name' => 'Scanners', 'slug' => 'scanners', 'image' => null],
                    ['name' => 'Routers & Adapters', 'slug' => 'routers-adapters', 'image' => null],
                    ['name' => 'Range Extenders', 'slug' => 'range-extenders', 'image' => null],
                    ['name' => 'Access Points', 'slug' => 'access-points', 'image' => null],
                    ['name' => 'Switches', 'slug' => 'switches', 'image' => null],
                    ['name' => 'Rack & Network Accessories', 'slug' => 'rack-network-accessories', 'image' => null],
                    ['name' => 'Bluetooth Speakers', 'slug' => 'bluetooth-speakers', 'image' => null],
                    ['name' => 'Earbuds', 'slug' => 'earbuds', 'image' => null],
                ],
            ],
            [
                'name' => 'Cameras',
                'slug' => 'cameras',
                'image' => null,
                'description' => 'CCTV surveillance cameras, DVRs, NVRs, smart Wi-Fi cameras, and security accessories.',
                'sort_order' => 7,
                'subcategories' => [
                    ['name' => 'DVRs', 'slug' => 'dvrs', 'image' => null],
                    ['name' => 'Value Series TVI Cameras', 'slug' => 'value-series-tvi-cameras', 'image' => null],
                    ['name' => 'Dual Light Live Guard Cameras', 'slug' => 'dual-light-live-guard-cameras', 'image' => null],
                    ['name' => 'Silver ColorVu Cameras', 'slug' => 'silver-colorvu-cameras', 'image' => null],
                    ['name' => 'Gold ColorVu Cameras', 'slug' => 'gold-colorvu-cameras', 'image' => null],
                    ['name' => 'Multi Color Cameras', 'slug' => 'multi-color-cameras', 'image' => null],
                    ['name' => 'HD Cameras Value Series 3K', 'slug' => 'hd-cameras-value-series-3k', 'image' => null],
                    ['name' => 'Value Series 3K ColorVu', 'slug' => 'value-series-3k-colorvu', 'image' => null],
                    ['name' => '3K Stitching Cameras', 'slug' => '3k-stitching-cameras', 'image' => null],
                    ['name' => 'CCTV Accessories', 'slug' => 'cctv-accessories', 'image' => null],
                    ['name' => 'DVR Accessories', 'slug' => 'dvr-accessories', 'image' => null],
                ],
            ],
            [
                'name' => 'Networking',
                'slug' => 'networking',
                'image' => null,
                'description' => 'Enterprise network cabinets, racks, and structured cabling equipment.',
                'sort_order' => 8,
                'subcategories' => [
                    ['name' => 'Network Cabinets', 'slug' => 'network-cabinets', 'image' => null],
                ],
            ],
            [
                'name' => 'Software',
                'slug' => 'software',
                'image' => null,
                'description' => 'Operating systems, antivirus security, and creative productivity software suites.',
                'sort_order' => 9,
                'subcategories' => [],
            ],
        ];

        foreach ($catalog as $catData) {
            $mainCat = Category::where('slug', $catData['slug'])
                ->orWhere(function ($q) use ($catData) {
                    $q->whereNull('parent_id')
                        ->whereRaw('LOWER(name) = ?', [strtolower($catData['name'])]);
                })
                ->first();

            if (! $mainCat) {
                $mainCat = Category::create([
                    'name' => $catData['name'],
                    'slug' => $catData['slug'],
                    'parent_id' => null,
                    'image' => $resolveImage($catData['image']),
                    'description' => $catData['description'],
                    'sort_order' => $catData['sort_order'],
                    'is_visible' => true,
                ]);
            }

            $subOrder = 1;
            foreach ($catData['subcategories'] as $sub) {
                $subCat = Category::where('slug', $sub['slug'])
                    ->orWhere(function ($q) use ($mainCat, $sub) {
                        $q->where('parent_id', $mainCat->id)
                            ->whereRaw('LOWER(name) = ?', [strtolower($sub['name'])]);
                    })
                    ->first();

                if (! $subCat) {
                    Category::create([
                        'name' => $sub['name'],
                        'slug' => $sub['slug'],
                        'parent_id' => $mainCat->id,
                        'image' => $resolveImage($sub['image']),
                        'description' => "{$sub['name']} under {$catData['name']}",
                        'sort_order' => $subOrder++,
                        'is_visible' => true,
                    ]);
                } else {
                    $subOrder++;
                }
            }
        }
    }
}
