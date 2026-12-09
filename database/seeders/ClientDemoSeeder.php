<?php

namespace Database\Seeders;

use App\Models\Client;
use Illuminate\Database\Seeder;

/**
 * Adds the mock's clients and client accounts to an existing database (staff already seeded).
 * Safe to run more than once: it does nothing when clients already exist.
 *   php artisan db:seed --class=ClientDemoSeeder
 */
class ClientDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Client::exists()) {
            $this->command?->info('Clients already exist. Nothing to do.');

            return;
        }
        (new PmsDemoSeeder)->seedClientsOnly();
    }
}
