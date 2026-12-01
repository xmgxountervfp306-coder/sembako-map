<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\CitizenReport;
use App\Models\Commodity;
use App\Models\Market;
use App\Models\Price;
use App\Models\Region;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data uji SINTETIS (tidak memakai data pribadi nyata).
 * Harga acuan dan koordinat hanya untuk keperluan demonstrasi.
 * Akun uji: admin@sembako.test, petugas1@sembako.test, petugas2@sembako.test, warga@sembako.test (password: "password").
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2026); // hasil seeder deterministik

        $admin = User::create(['name' => 'Admin Sembako', 'email' => 'admin@sembako.test', 'password' => 'password', 'role' => 'admin']);
        $p1 = User::create(['name' => 'Petugas Satu', 'email' => 'petugas1@sembako.test', 'password' => 'password', 'role' => 'petugas', 'phone' => '081200000001']);
        $p2 = User::create(['name' => 'Petugas Dua', 'email' => 'petugas2@sembako.test', 'password' => 'password', 'role' => 'petugas', 'phone' => '081200000002']);
        User::create(['name' => 'Warga Contoh', 'email' => 'warga@sembako.test', 'password' => 'password', 'role' => 'masyarakat']);

        // --- Wilayah & pasar (id deterministik: 1..5) ---
        $regions = [];
        foreach (['Wara', 'Wara Utara', 'Wara Selatan', 'Bara'] as $name) {
            $regions[$name] = Region::create(['name' => $name, 'city' => 'Palopo']);
        }

        $marketData = [
            ['Pasar Sentral Palopo', 'Wara', 'pasar_tradisional', -2.9946, 120.1968, $p1->id],
            ['Pasar Andi Tadda', 'Wara Selatan', 'pasar_tradisional', -3.0021, 120.1997, $p1->id],
            ['Pasar Dangerakko', 'Wara Utara', 'pasar_tradisional', -2.9868, 120.2043, $p2->id],
            ['Grosir Bara Jaya', 'Bara', 'grosir', -2.9790, 120.1890, $p2->id],
            ['Toko Sembako Rakyat', 'Wara', 'toko_ritel', -2.9972, 120.2011, null],
        ];
        $markets = [];
        foreach ($marketData as [$name, $region, $type, $lat, $lng, $uid]) {
            $markets[] = Market::create([
                'name' => $name, 'region_id' => $regions[$region]->id, 'type' => $type,
                'address' => "Kec. {$region}, Kota Palopo (data contoh)",
                'latitude' => $lat, 'longitude' => $lng, 'user_id' => $uid,
            ]);
        }

        // --- Kategori & komoditas: [nama, satuan, kategori, harga acuan|null, harga dasar pasar] ---
        $cats = [];
        foreach ([
            'Beras & Serealia' => 'Beras dan tepung',
            'Minyak & Lemak' => 'Minyak goreng',
            'Gula & Pemanis' => 'Gula pasir',
            'Protein Hewani' => 'Telur dan daging',
            'Sayur & Bumbu' => 'Cabai dan bawang',
        ] as $n => $d) {
            $cats[$n] = Category::create(['name' => $n, 'description' => $d]);
        }

        $commodityData = [
            ['Beras Premium', 'kg', 'Beras & Serealia', 14900, 14700],
            ['Beras Medium', 'kg', 'Beras & Serealia', 12500, 12300],
            ['Tepung Terigu', 'kg', 'Beras & Serealia', null, 12000],
            ['Minyak Goreng Curah', 'liter', 'Minyak & Lemak', 15700, 15500],
            ['Gula Pasir', 'kg', 'Gula & Pemanis', 18500, 18200],
            ['Telur Ayam Ras', 'kg', 'Protein Hewani', 30000, 29500],
            ['Daging Ayam Ras', 'kg', 'Protein Hewani', 40000, 38500],
            ['Daging Sapi', 'kg', 'Protein Hewani', 140000, 135000],
            ['Cabai Rawit Merah', 'kg', 'Sayur & Bumbu', null, 65000],
            ['Cabai Merah Keriting', 'kg', 'Sayur & Bumbu', null, 45000],
            ['Bawang Merah', 'kg', 'Sayur & Bumbu', null, 38000],
            ['Bawang Putih', 'kg', 'Sayur & Bumbu', null, 36000],
        ];
        $commodities = [];
        foreach ($commodityData as [$n, $unit, $cat, $ref, $base]) {
            $c = Commodity::create(['name' => $n, 'unit' => $unit, 'category_id' => $cats[$cat]->id, 'reference_price' => $ref]);
            $commodities[] = [$c, $base];
        }

        // --- Harga 14 hari terakhir (kemarin ke belakang; hari ini dikosongkan untuk demo) & stok ---
        foreach ($markets as $mi => $market) {
            $marketFactor = 1 + (($mi % 3) - 1) * 0.015;
            foreach ($commodities as [$c, $base]) {
                for ($d = 14; $d >= 1; $d--) {
                    $noise = 1 + mt_rand(-30, 50) / 1000;
                    $price = round($base * $marketFactor * $noise / 100) * 100;
                    Price::create([
                        'market_id' => $market->id, 'commodity_id' => $c->id,
                        'recorded_by' => $market->user_id ?? $admin->id,
                        'price' => $price, 'recorded_at' => now()->subDays($d)->toDateString(),
                        'source' => 'petugas', 'is_above_reference' => Price::exceeds($c, $price),
                    ]);
                }

                Stock::create([
                    'market_id' => $market->id, 'commodity_id' => $c->id,
                    'quantity' => mt_rand(0, 6) === 0 ? 0 : mt_rand(10, 500),
                    'min_threshold' => 50, 'updated_by' => $market->user_id ?? $admin->id,
                ]);
            }
        }

        // --- Laporan warga contoh (id 1..3, semuanya pending) ---
        foreach ([
            [1, 1, 'Budi (contoh)', 15800, null, 'Harga naik sejak pagi'],
            [2, 5, 'Siti (contoh)', null, 'menipis', 'Gula sudah hampir habis'],
            [3, 9, 'Andi (contoh)', 72000, 'tersedia', null],
        ] as [$m, $c, $who, $price, $stock, $note]) {
            CitizenReport::create([
                'market_id' => $m, 'commodity_id' => $c, 'reporter_name' => $who,
                'reported_price' => $price, 'stock_status' => $stock, 'note' => $note,
            ]);
        }
    }
}
