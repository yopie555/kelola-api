<?php

namespace Database\Seeders;

use App\Enums\ItemStatus;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Seeder;

class SampleDataSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@kelola.test')->first();
        $user = User::where('email', 'user@kelola.test')->first();

        if (! $admin || ! $user) {
            return;
        }

        $categories = collect([
            ['name' => 'Elektronik', 'slug' => 'elektronik', 'description' => 'Perangkat elektronik dan perlengkapan IT'],
            ['name' => 'Perlengkapan Kantor', 'slug' => 'perlengkapan-kantor', 'description' => 'Kebutuhan operasional kantor harian'],
            ['name' => 'Operasional Lapangan', 'slug' => 'operasional-lapangan', 'description' => 'Peralatan pendukung aktivitas lapangan'],
        ])->map(fn (array $data) => Category::updateOrCreate(
            ['slug' => $data['slug']],
            ['name' => $data['name'], 'description' => $data['description'], 'is_active' => true],
        ));

        $sampleItems = [
            [
                'code' => 'KLL-001',
                'name' => 'Laptop Operasional',
                'description' => 'Unit laptop untuk tim admin dan operasional.',
                'category_id' => $categories[0]->id,
                'user_id' => $admin->id,
                'status' => ItemStatus::Active,
                'quantity' => 5,
                'unit' => 'unit',
                'price' => 12500000,
                'metadata' => ['location' => 'Kantor Pusat'],
            ],
            [
                'code' => 'KLL-002',
                'name' => 'Printer Thermal Mobile',
                'description' => 'Printer bluetooth untuk pencetakan bukti transaksi.',
                'category_id' => $categories[2]->id,
                'user_id' => $user->id,
                'status' => ItemStatus::Active,
                'quantity' => 8,
                'unit' => 'unit',
                'price' => 750000,
                'metadata' => ['location' => 'Gudang A'],
            ],
            [
                'code' => 'KLL-003',
                'name' => 'Kertas HVS A4',
                'description' => 'Stok kertas administrasi bulanan.',
                'category_id' => $categories[1]->id,
                'user_id' => $user->id,
                'status' => ItemStatus::Draft,
                'quantity' => 24,
                'unit' => 'rim',
                'price' => 55000,
                'metadata' => ['location' => 'Rak Arsip'],
            ],
        ];

        foreach ($sampleItems as $itemData) {
            Item::updateOrCreate(
                ['code' => $itemData['code']],
                $itemData,
            );
        }
    }
}
