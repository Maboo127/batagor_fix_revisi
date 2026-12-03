<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCustomization;
use Illuminate\Database\Seeder;

class PakNoOfficialMenuSeeder extends Seeder
{
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | 1. Kategori resmi
        |--------------------------------------------------------------------------
        */

        $batagor = Category::updateOrCreate(
            ['slug' => 'batagor'],
            [
                'name' => 'Batagor',
                'description' => 'Batagor khas Pak No dengan bumbu kacang.',
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        $siomay = Category::updateOrCreate(
            ['slug' => 'siomay'],
            [
                'name' => 'Siomay',
                'description' => 'Siomay khas Pak No dengan bumbu kacang.',
                'sort_order' => 2,
                'is_active' => true,
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | 2. Nonaktifkan kategori yang tidak ada di menu asli
        |--------------------------------------------------------------------------
        */

        Category::whereIn('slug', [
            'minuman',
            'paket-campur',
        ])->update([
            'is_active' => false,
        ]);

        /*
        |--------------------------------------------------------------------------
        | 3. Nonaktifkan produk lama yang tidak digunakan
        |--------------------------------------------------------------------------
        */

        Product::whereIn('slug', [
            'batagor-spesial-pak-no',
            'batagor-kuah-hangat',
            'siomay-komplit-pak-no',
            'siomay-original-ikan-tenggiri',
            'paket-campur-batagor-siomay',
            'es-teh-manis',
            'es-jeruk-peras-segar',
        ])->update([
            'is_active' => false,
            'is_available' => false,
        ]);

        /*
        |--------------------------------------------------------------------------
        | 4. Daftar produk resmi Pak No
        |--------------------------------------------------------------------------
        */

        $menus = [
            [
                'category_id' => $batagor->id,
                'name' => 'Batagor Komplit',
                'slug' => 'batagor-komplit',
                'description' => 'Batagor komplit dengan bumbu kacang khas Pak No.',
                'price' => 12000,
                'image_path' => 'menu/batagor-komplit.jpg',
                'is_popular' => true,
                'sort_order' => 1,
            ],
            [
                'category_id' => $batagor->id,
                'name' => 'Batagor Tanpa Telor',
                'slug' => 'batagor-tanpa-telor',
                'description' => 'Batagor tanpa telur dengan bumbu kacang khas Pak No.',
                'price' => 10000,
                'image_path' => 'menu/batagor-tanpa-telor.jpg',
                'is_popular' => false,
                'sort_order' => 2,
            ],
            [
                'category_id' => $siomay->id,
                'name' => 'Siomay Komplit',
                'slug' => 'siomay-komplit',
                'description' => 'Siomay komplit dengan pelengkap dan bumbu kacang.',
                'price' => 12000,
                'image_path' => 'menu/siomay-komplit.jpg',
                'is_popular' => true,
                'sort_order' => 3,
            ],
            [
                'category_id' => $siomay->id,
                'name' => 'Siomay Tanpa Telor',
                'slug' => 'siomay-tanpa-telor',
                'description' => 'Siomay tanpa telur dengan bumbu kacang khas Pak No.',
                'price' => 10000,
                'image_path' => 'menu/siomay-tanpa-telor.jpg',
                'is_popular' => false,
                'sort_order' => 4,
            ],
        ];

        $extraOptions = [
            ['name' => 'Batagor', 'price' => 1000],
            ['name' => 'Siomay', 'price' => 1000],
            ['name' => 'Telur', 'price' => 4000],
            ['name' => 'Tahu', 'price' => 1000],
            ['name' => 'Kentang', 'price' => 1000],
            ['name' => 'Pangsit', 'price' => 1000],
            ['name' => 'Pare', 'price' => 1000],
            ['name' => 'Kol', 'price' => 1000],
        ];

        foreach ($menus as $menu) {
            $product = Product::updateOrCreate(
                ['slug' => $menu['slug']],
                [
                    'category_id' => $menu['category_id'],
                    'name' => $menu['name'],
                    'description' => $menu['description'],
                    'price' => $menu['price'],
                    'image_path' => $menu['image_path'],
                    'is_popular' => $menu['is_popular'],
                    'is_active' => true,
                    'is_available' => true,
                    'sort_order' => $menu['sort_order'],
                ]
            );

            /*
             * Matikan pilihan lama agar tidak muncul pilihan
             * yang tidak sesuai daftar menu asli.
             */
            ProductCustomization::where('product_id', $product->id)
                ->update(['is_available' => false]);

            /*
             * Tambahan sesuai foto gerobak.
             */
            foreach ($extraOptions as $index => $option) {
                ProductCustomization::updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'group_name' => 'Tambahan',
                        'option_name' => $option['name'],
                    ],
                    [
                        'group_type' => 'multiple',
                        'extra_price' => $option['price'],
                        'is_required' => false,
                        'is_available' => true,
                        'sort_order' => $index + 1,
                    ]
                );
            }
        }
    }
}
