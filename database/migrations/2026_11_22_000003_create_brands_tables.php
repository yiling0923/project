<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Work › Clients: brands and their domains (mock js/clients.js "markets" + domains), 2026-11-22.
 *  - brands: one brand in one region belongs to one client (the same brand name can run in several regions, each for a different client).
 *  - brand_domains: the brand's websites (Live / Staging / Other), one primary live domain, domain and SSL expiry dates.
 *    A domain belongs to one brand only.
 * Deleting a client removes its brands; removing a brand removes its domains.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);                                   // EU9, Neko89 …
            $table->string('region', 4);                                  // VN, SG, MY, TH, ID, PH
            $table->string('site', 253)->nullable();                      // the primary live domain (copy for quick display)
            $table->timestamps();

            $table->unique(['name', 'region']);
        });

        Schema::create('brand_domains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->string('domain', 253)->unique();                      // brand.com (no https://)
            $table->string('type', 10)->default('Live');                  // Live | Staging | Other
            $table->boolean('is_primary')->default(false);
            $table->date('expires_on')->nullable();                       // domain registration expires
            $table->date('ssl_expires_on')->nullable();
            $table->string('registrar', 100)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_domains');
        Schema::dropIfExists('brands');
    }
};
