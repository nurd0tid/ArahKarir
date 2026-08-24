<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class ReferenceProfileDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedRegions();
            $this->seedEducation();
            $this->seedSeason();
        });
    }

    private function seedRegions(): void
    {
        $provinces = $this->decode('indonesia_provinces_2025.json');
        $now = now();
        $provinceRows = array_map(fn (array $province): array => [
            'public_id' => (string) Str::ulid(),
            'code' => str_pad((string) $province['kode_provinsi'], 2, '0', STR_PAD_LEFT),
            'name' => trim((string) $province['nama_provinsi']),
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ], $provinces);
        DB::table('provinces')->upsert($provinceRows, ['code'], ['name', 'is_active', 'updated_at']);
        $provinceIds = DB::table('provinces')->pluck('id', 'code');

        $cities = $this->decode('indonesia_cities_2025.json');
        $cityRows = array_map(function (array $city) use ($provinceIds, $now): array {
            $provinceCode = str_pad((string) $city['kode_provinsi'], 2, '0', STR_PAD_LEFT);
            $provinceId = $provinceIds->get($provinceCode);

            if (! is_int($provinceId)) {
                throw new RuntimeException("Province {$provinceCode} is missing for city seed.");
            }

            $name = preg_replace('/\s+/', ' ', trim((string) $city['nama_kabupaten'])) ?? '';

            return [
                'public_id' => (string) Str::ulid(),
                'province_id' => $provinceId,
                'code' => number_format((float) $city['kode_kabupaten'], 2, '.', ''),
                'name' => $name,
                'type' => str_starts_with($name, 'Kota ') ? 'city' : 'regency',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }, $cities);

        foreach (array_chunk($cityRows, 100) as $chunk) {
            DB::table('cities')->upsert($chunk, ['code'], ['province_id', 'name', 'type', 'is_active', 'updated_at']);
        }
    }

    private function seedEducation(): void
    {
        $now = now();
        $universities = [
            ['UI', 'Universitas Indonesia'],
            ['UGM', 'Universitas Gadjah Mada'],
            ['ITB', 'Institut Teknologi Bandung'],
            ['IPB', 'IPB University'],
            ['UNAIR', 'Universitas Airlangga'],
            ['UNDIP', 'Universitas Diponegoro'],
            ['ITS', 'Institut Teknologi Sepuluh Nopember'],
            ['UNPAD', 'Universitas Padjadjaran'],
        ];
        $majors = [
            ['AKUNTANSI', 'Akuntansi'],
            ['MANAJEMEN', 'Manajemen'],
            ['ILMU_EKONOMI', 'Ilmu Ekonomi'],
            ['ILMU_HUKUM', 'Ilmu Hukum'],
            ['INFORMATIKA', 'Informatika'],
            ['SISTEM_INFORMASI', 'Sistem Informasi'],
            ['TEKNIK_INDUSTRI', 'Teknik Industri'],
            ['ILMU_KOMUNIKASI', 'Ilmu Komunikasi'],
            ['PSIKOLOGI', 'Psikologi'],
        ];

        DB::table('universities')->upsert(array_map(fn (array $row): array => [
            'public_id' => (string) Str::ulid(), 'code' => $row[0], 'name' => $row[1],
            'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ], $universities), ['code'], ['name', 'is_active', 'updated_at']);

        DB::table('majors')->upsert(array_map(fn (array $row): array => [
            'public_id' => (string) Str::ulid(), 'code' => $row[0], 'name' => $row[1],
            'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ], $majors), ['code'], ['name', 'is_active', 'updated_at']);
    }

    private function seedSeason(): void
    {
        DB::table('seasons')->upsert([
            [
                'public_id' => '01K3M9T7QK0000000000000219', 'code' => 'PCPM-40', 'name' => 'PCPM 40',
                'year' => 2025, 'status' => 'archived', 'is_default' => false, 'is_selectable' => true,
                'display_order' => 20, 'requires_entitlement' => true,
                'required_entitlement_code' => 'season.pcpm40.read',
                'starts_at' => '2025-01-01 00:00:00+07', 'ends_at' => '2025-12-31 23:59:59+07',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'public_id' => '01K3M9T7QK0000000000000220', 'code' => 'PCPM-41', 'name' => 'PCPM 41',
                'year' => 2026, 'status' => 'active', 'is_default' => true, 'is_selectable' => true,
                'display_order' => 10, 'requires_entitlement' => false, 'required_entitlement_code' => null,
                'starts_at' => '2026-01-01 00:00:00+07', 'ends_at' => '2026-12-31 23:59:59+07',
                'created_at' => now(), 'updated_at' => now(),
            ],
        ], ['code'], [
            'name', 'year', 'status', 'is_default', 'is_selectable', 'display_order',
            'requires_entitlement', 'required_entitlement_code', 'starts_at', 'ends_at', 'updated_at',
        ]);
    }

    /** @return array<int, array<string, mixed>> */
    private function decode(string $filename): array
    {
        $contents = file_get_contents(database_path('data/'.$filename));

        if (! is_string($contents)) {
            throw new RuntimeException("Unable to read {$filename}.");
        }

        $decoded = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);

        if (! is_array($decoded)) {
            throw new RuntimeException("Invalid region dataset {$filename}.");
        }

        return $decoded;
    }
}
