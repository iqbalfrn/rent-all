<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Seed the approved RENT-ALL category taxonomy (spec §9).
     *
     * Slug-keyed firstOrCreate: existing records are never modified, so
     * Admin customizations and intentional deactivations are preserved
     * and repeated runs are idempotent.
     */
    public function run(): void
    {
        foreach ($this->taxonomy() as $root) {
            $parent = Category::firstOrCreate(
                ['slug' => $root['slug']],
                [
                    'parent_id' => null,
                    'name' => $root['name'],
                    'description' => $root['description'],
                    'icon' => $root['icon'],
                    'status' => 'active',
                ],
            );

            foreach ($root['children'] as $child) {
                Category::firstOrCreate(
                    ['slug' => $child['slug']],
                    [
                        'parent_id' => $parent->id,
                        'name' => $child['name'],
                        'description' => $child['description'],
                        'icon' => $child['icon'],
                        'status' => 'active',
                    ],
                );
            }
        }
    }

    /**
     * @return array<int, array{slug: string, name: string, description: string, icon: string, children: array<int, array{slug: string, name: string, description: string, icon: string}>}>
     */
    private function taxonomy(): array
    {
        return [
            [
                'slug' => 'peralatan-memasak',
                'name' => 'Peralatan Memasak',
                'description' => 'Peralatan untuk memasak dan mengolah makanan secara langsung, seperti kompor, oven, fryer, dan grill.',
                'icon' => 'flame',
                'children' => [
                    ['slug' => 'kompor', 'name' => 'Kompor', 'description' => 'Kompor gas, kompor listrik, dan kompor tekanan tinggi untuk memasak.', 'icon' => 'flame'],
                    ['slug' => 'oven', 'name' => 'Oven', 'description' => 'Oven listrik dan oven gas untuk memanggang roti, kue, dan makanan.', 'icon' => 'flame'],
                    ['slug' => 'fryer', 'name' => 'Fryer', 'description' => 'Mesin penggorengan (deep fryer) untuk usaha kuliner.', 'icon' => 'droplets'],
                    ['slug' => 'grill', 'name' => 'Grill', 'description' => 'Pemanggang dan panggangan untuk daging, ikan, dan makanan lainnya.', 'icon' => 'flame'],
                ],
            ],
            [
                'slug' => 'peralatan-persiapan',
                'name' => 'Peralatan Persiapan',
                'description' => 'Peralatan untuk menyiapkan dan mengolah bahan makanan sebelum dimasak.',
                'icon' => 'settings',
                'children' => [
                    ['slug' => 'mixer', 'name' => 'Mixer', 'description' => 'Mixer adonan dan kue untuk kebutuhan usaha roti dan kue.', 'icon' => 'settings'],
                    ['slug' => 'blender', 'name' => 'Blender', 'description' => 'Blender untuk menghaluskan bumbu, buah, dan bahan makanan.', 'icon' => 'fan'],
                    ['slug' => 'food-processor', 'name' => 'Food Processor', 'description' => 'Food processor untuk mencacah, mengiris, dan mengolah bahan makanan.', 'icon' => 'box'],
                ],
            ],
            [
                'slug' => 'sistem-pendingin',
                'name' => 'Sistem Pendingin',
                'description' => 'Peralatan pendingin untuk menyimpan bahan dan produk makanan agar tetap segar.',
                'icon' => 'snowflake',
                'children' => [
                    ['slug' => 'freezer', 'name' => 'Freezer', 'description' => 'Freezer untuk menyimpan bahan makanan beku dalam jangka panjang.', 'icon' => 'snowflake'],
                    ['slug' => 'chiller', 'name' => 'Chiller', 'description' => 'Chiller untuk mendinginkan bahan makanan dan minuman tanpa membekukan.', 'icon' => 'snowflake'],
                    ['slug' => 'showcase-pendingin', 'name' => 'Showcase Pendingin', 'description' => 'Etalase pendingin untuk menampilkan makanan dan minuman dingin.', 'icon' => 'container'],
                ],
            ],
            [
                'slug' => 'peralatan-minuman-dan-makanan',
                'name' => 'Peralatan Minuman dan Makanan',
                'description' => 'Mesin dan peralatan untuk menyiapkan serta menyajikan minuman dan makanan.',
                'icon' => 'droplets',
                'children' => [
                    ['slug' => 'mesin-kopi', 'name' => 'Mesin Kopi', 'description' => 'Mesin kopi dan espresso untuk kedai dan usaha minuman.', 'icon' => 'droplets'],
                    ['slug' => 'dispenser', 'name' => 'Dispenser', 'description' => 'Dispenser air panas dan dingin untuk kebutuhan acara dan usaha.', 'icon' => 'droplets'],
                    ['slug' => 'mesin-es', 'name' => 'Mesin Es', 'description' => 'Mesin pembuat es batu dan es serut untuk usaha minuman.', 'icon' => 'snowflake'],
                ],
            ],
            [
                'slug' => 'peralatan-berjualan',
                'name' => 'Peralatan Berjualan',
                'description' => 'Perlengkapan untuk memajang barang dagangan dan berjualan, baik di toko maupun berkeliling.',
                'icon' => 'warehouse',
                'children' => [
                    ['slug' => 'etalase', 'name' => 'Etalase', 'description' => 'Etalase kaca dan aluminium untuk memajang barang dagangan.', 'icon' => 'container'],
                    ['slug' => 'meja-display', 'name' => 'Meja Display', 'description' => 'Meja display dan meja pameran untuk menata produk jualan.', 'icon' => 'box'],
                    ['slug' => 'gerobak', 'name' => 'Gerobak', 'description' => 'Gerobak dan booth jualan untuk berdagang keliling atau di lokasi tetap.', 'icon' => 'truck'],
                ],
            ],
        ];
    }
}
