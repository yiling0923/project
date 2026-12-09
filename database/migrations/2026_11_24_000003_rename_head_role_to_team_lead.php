<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Access roles are CEO, GM, Product Team, Team lead, Partner, Staff (user 2026-11-24). "Head of Dept" is only a position;
 * the role with key 'head' becomes "Team lead" and follows the crown in People › Teams (People::syncLeadRoles).
 * Only the name changes; the key and every permission stay.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('roles')->where('key', 'head')->update(['name' => 'Team lead']);
    }

    public function down(): void
    {
        DB::table('roles')->where('key', 'head')->update(['name' => 'Head of Dept']);
    }
};
