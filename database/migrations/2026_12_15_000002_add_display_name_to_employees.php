<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Display Name (Nickname) on the Employee pop-up (PM-mock-people). Optional. */
    public function up(): void
    {
        if (! Schema::hasColumn('employees', 'display_name')) {
            Schema::table('employees', fn (Blueprint $t) => $t->string('display_name', 60)->nullable()->after('staff_no'));
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('employees', 'display_name')) {
            Schema::table('employees', fn (Blueprint $t) => $t->dropColumn('display_name'));
        }
    }
};
