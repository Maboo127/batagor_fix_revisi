<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\ProductCustomization;
use Illuminate\Database\Seeder;

class CatalogAndInventorySeeder extends Seeder
{
    public function run(): void
    {
        // Data awal bahan hanya dibuat jika belum ada. Stok yang sudah dicatat
        // Admin tidak akan ditimpa saat seeder dijalankan kembali.
        $ingredients = [
            ['sku' => 'BHN-IKN', 'name' => 'Ikan Tenggiri Giling', 'unit' => 'kg', 'current_stock' => 15, 'minimum_stock' => 3, 'last_purchase_price' => 85000, 'average_unit_cost' => 85000],
            ['sku' => 'BHN-TPG', 'name' => 'Tepung Tapioka', 'unit' => 'kg', 'current_stock' => 25, 'minimum_stock' => 5, 'last_purchase_price' => 14000, 'average_unit_cost' => 14000],
            ['sku' => 'BHN-KLT', 'name' => 'Kulit Pangsit', 'unit' => 'pack', 'current_stock' => 40, 'minimum_stock' => 8, 'last_purchase_price' => 12000, 'average_unit_cost' => 12000],
            ['sku' => 'BHN-THU', 'name' => 'Tahu Putih', 'unit' => 'pcs', 'current_stock' => 180, 'minimum_stock' => 30, 'last_purchase_price' => 800, 'average_unit_cost' => 800],
            ['sku' => 'BHN-KCG', 'name' => 'Kacang Tanah Kupas', 'unit' => 'kg', 'current_stock' => 12, 'minimum_stock' => 3, 'last_purchase_price' => 32000, 'average_unit_cost' => 32000],
            ['sku' => 'BHN-MYK', 'name' => 'Minyak Goreng', 'unit' => 'liter', 'current_stock' => 18, 'minimum_stock' => 4, 'last_purchase_price' => 18000, 'average_unit_cost' => 18000],
            ['sku' => 'BHN-TLR', 'name' => 'Telur Ayam', 'unit' => 'butir', 'current_stock' => 90, 'minimum_stock' => 15, 'last_purchase_price' => 2000, 'average_unit_cost' => 2000],
        ];

        foreach ($ingredients as $ingredient) {
            Ingredient::query()->firstOrCreate(
                ['sku' => $ingredient['sku']],
                array_merge($ingredient, ['is_active' => true])
            );
        }

        $batagor = Category::query()->updateOrCreate(
            ['slug' => 'batagor'],
            [
                'name' => 'Batagor',
                'description' => 'Batagor khas Pak No dengan bumbu kacang.',
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        $siomay = Category::query()->updateOrCreate(
            ['slug' => 'siomay'],
            [
                'name' => 'Siomay',
                'description' => 'Siomay khas Pak No dengan pelengkap pilihan.',
                'sort_order' => 2,
                'is_active' => true,
            ]
        );

        // Nonaktifkan hanya produk contoh lama dari seeder sebelumnya.
        // Produk lain yang mungkin sudah ditambahkan Admin tidak disentuh.
        Product::query()
            ->whereIn('slug', [
                'batagor-spesial-pak-no',
                'batagor-kuah-hangat',
                'siomay-komplit-pak-no',
                'siomay-original-ikan-tenggiri',
                'paket-campur-batagor-siomay',
                'es-teh-manis',
                'es-jeruk-peras-segar',
            ])
            ->update([
                'is_active' => false,
                'is_available' => false,
            ]);

        $products = [
            [
                'category_id' => $batagor->id,
                'name' => 'Batagor Komplit',
                'slug' => 'batagor-komplit',
                'description' => 'Batagor komplit khas Pak No dengan bumbu kacang. Harga dasar Rp12.000.',
                'price' => 12000,
                'image_path' => 'menu/batagor-komplit.svg',
                'is_popular' => true,
                'sort_order' => 1,
            ],
            [
                'category_id' => $batagor->id,
                'name' => 'Batagor Tanpa Telor',
                'slug' => 'batagor-tanpa-telor',
                'description' => 'Batagor tanpa telur dengan bumbu kacang khas Pak No. Harga dasar Rp10.000.',
                'price' => 10000,
                'image_path' => 'menu/batagor-tanpa-telor.svg',
                'is_popular' => false,
                'sort_order' => 2,
            ],
            [
                'category_id' => $siomay->id,
                'name' => 'Siomay Komplit',
                'slug' => 'siomay-komplit',
                'description' => 'Siomay komplit dengan pelengkap dan bumbu kacang khas Pak No. Harga dasar Rp12.000.',
                'price' => 12000,
                'image_path' => 'menu/siomay-komplit.svg',
                'is_popular' => true,
                'sort_order' => 3,
            ],
            [
                'category_id' => $siomay->id,
                'name' => 'Siomay Tanpa Telor',
                'slug' => 'siomay-tanpa-telor',
                'description' => 'Siomay tanpa telur dengan bumbu kacang khas Pak No. Harga dasar Rp10.000.',
                'price' => 10000,
                'image_path' => 'menu/siomay-tanpa-telor.svg',
                'is_popular' => false,
                'sort_order' => 4,
            ],
        ];

        $productIds = [];

        foreach ($products as $data) {
            $product = Product::query()->updateOrCreate(
                ['slug' => $data['slug']],
                array_merge($data, [
                    'cost_price' => 0,
                    'is_available' => true,
                    'is_active' => true,
                ])
            );

            $productIds[] = $product->id;

            // Harga tambahan mengikuti daftar harga pada foto gerobak.
            $customizations = [
                ['group_name' => 'Level Pedas', 'group_type' => 'single', 'option_name' => 'Tidak Pedas', 'extra_price' => 0, 'is_required' => false, 'sort_order' => 1],
                ['group_name' => 'Level Pedas', 'group_type' => 'single', 'option_name' => 'Sedang', 'extra_price' => 0, 'is_required' => false, 'sort_order' => 2],
                ['group_name' => 'Level Pedas', 'group_type' => 'single', 'option_name' => 'Pedas', 'extra_price' => 0, 'is_required' => false, 'sort_order' => 3],
                ['group_name' => 'Level Pedas', 'group_type' => 'single', 'option_name' => 'Ekstra Pedas', 'extra_price' => 0, 'is_required' => false, 'sort_order' => 4],

                ['group_name' => 'Tambahan', 'group_type' => 'multiple', 'option_name' => 'Batagor', 'extra_price' => 1000, 'is_required' => false, 'sort_order' => 10],
                ['group_name' => 'Tambahan', 'group_type' => 'multiple', 'option_name' => 'Siomay', 'extra_price' => 1000, 'is_required' => false, 'sort_order' => 11],
                ['group_name' => 'Tambahan', 'group_type' => 'multiple', 'option_name' => 'Telur', 'extra_price' => 4000, 'is_required' => false, 'sort_order' => 12],
                ['group_name' => 'Tambahan', 'group_type' => 'multiple', 'option_name' => 'Tahu', 'extra_price' => 1000, 'is_required' => false, 'sort_order' => 13],
                ['group_name' => 'Tambahan', 'group_type' => 'multiple', 'option_name' => 'Kentang', 'extra_price' => 1000, 'is_required' => false, 'sort_order' => 14],
                ['group_name' => 'Tambahan', 'group_type' => 'multiple', 'option_name' => 'Pangsit', 'extra_price' => 1000, 'is_required' => false, 'sort_order' => 15],
                ['group_name' => 'Tambahan', 'group_type' => 'multiple', 'option_name' => 'Pare', 'extra_price' => 1000, 'is_required' => false, 'sort_order' => 16],
                ['group_name' => 'Tambahan', 'group_type' => 'multiple', 'option_name' => 'Kol', 'extra_price' => 1000, 'is_required' => false, 'sort_order' => 17],
            ];

            foreach ($customizations as $option) {
                ProductCustomization::query()->updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'group_name' => $option['group_name'],
                        'option_name' => $option['option_name'],
                    ],
                    [
                        'group_type' => $option['group_type'],
                        'extra_price' => $option['extra_price'],
                        'is_required' => $option['is_required'],
                        'is_available' => true,
                        'sort_order' => $option['sort_order'],
                    ]
                );
            }
        }
    }
}
