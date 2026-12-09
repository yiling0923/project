<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Client;
use Illuminate\Database\Seeder;

/**
 * The mock's brands per client (js/seed.js markets), added 2026-11-22. Only adds brands that are not there yet,
 * and only for the mock clients (by code C1–C4), so it is safe to run twice.
 */
class BrandsSeeder extends Seeder
{
    /** [client code, brand, region] */
    private const BRANDS = [
        ['C1', 'Neko89', 'VN'], ['C1', 'B789', 'VN'], ['C1', 'H5', 'VN'],
        ['C2', 'EU9', 'VN'], ['C2', 'E9', 'VN'],
        ['C3', 'EU9', 'SG'], ['C3', '77W', 'SG'],
        ['C4', 'EU9', 'MY'], ['C4', 'DJ8', 'MY'],
    ];

    public function run(): void
    {
        $clients = Client::pluck('id', 'code');
        foreach (self::BRANDS as [$code, $name, $region]) {
            if ($clients->has($code)) {
                Brand::firstOrCreate(['name' => $name, 'region' => $region], ['client_id' => $clients[$code]]);
            }
        }
    }
}
