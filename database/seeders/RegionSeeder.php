<?php

namespace Database\Seeders;

use App\Models\Region;
use Illuminate\Database\Seeder;

class RegionSeeder extends Seeder
{
    /**
     * Seed the approved Jawa Timur pilot region hierarchy.
     *
     * Official Kemendagri names (Permendagri 137/2017, area code 35),
     * title-cased; kabupaten-/kota- slug prefixes keep slugs globally
     * unique. Slug-keyed firstOrCreate preserves Admin customizations
     * and intentional deactivations; repeated runs are idempotent.
     */
    public function run(): void
    {
        $province = Region::firstOrCreate(
            ['slug' => 'jawa-timur'],
            [
                'parent_id' => null,
                'name' => 'Jawa Timur',
                'status' => 'active',
            ],
        );

        foreach ($this->regencies() as $regency) {
            Region::firstOrCreate(
                ['slug' => $regency['slug']],
                [
                    'parent_id' => $province->id,
                    'name' => $regency['name'],
                    'status' => 'active',
                ],
            );
        }
    }

    /**
     * @return array<int, array{slug: string, name: string}>
     */
    private function regencies(): array
    {
        $kabupaten = [
            'Pacitan', 'Ponorogo', 'Trenggalek', 'Tulungagung', 'Blitar',
            'Kediri', 'Malang', 'Lumajang', 'Jember', 'Banyuwangi',
            'Bondowoso', 'Situbondo', 'Probolinggo', 'Pasuruan', 'Sidoarjo',
            'Mojokerto', 'Jombang', 'Nganjuk', 'Madiun', 'Magetan',
            'Ngawi', 'Bojonegoro', 'Tuban', 'Lamongan', 'Gresik',
            'Bangkalan', 'Sampang', 'Pamekasan', 'Sumenep',
        ];

        $kota = [
            'Kediri', 'Blitar', 'Malang', 'Probolinggo', 'Pasuruan',
            'Mojokerto', 'Madiun', 'Surabaya', 'Batu',
        ];

        $regencies = [];

        foreach ($kabupaten as $name) {
            $regencies[] = [
                'slug' => 'kabupaten-'.strtolower($name),
                'name' => 'Kabupaten '.$name,
            ];
        }

        foreach ($kota as $name) {
            $regencies[] = [
                'slug' => 'kota-'.strtolower($name),
                'name' => 'Kota '.$name,
            ];
        }

        return $regencies;
    }
}
