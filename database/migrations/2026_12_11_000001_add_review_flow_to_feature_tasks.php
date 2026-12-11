<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Campaign feature tasks get the same life as project tasks: Not started → In progress → In review → Done (or Rework). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('feature_tasks', function (Blueprint $table) {
            $table->string('status', 20)->default('Not started')->after('due_date');   // TaskStatus value
            $table->timestamp('submitted_at')->nullable()->after('status');
            $table->unsignedSmallInteger('rework_count')->default(0)->after('submitted_at');
            $table->text('return_note')->nullable()->after('rework_count');          // why it was returned / reopened
        });
        DB::table('feature_tasks')->whereNotNull('done_at')->update(['status' => 'Done']);   // what was already ticked stays done
    }

    public function down(): void
    {
        Schema::table('feature_tasks', function (Blueprint $table) {
            $table->dropColumn(['status', 'submitted_at', 'rework_count', 'return_note']);
        });
    }
};
