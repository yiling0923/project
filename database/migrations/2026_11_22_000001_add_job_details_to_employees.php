<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * People › Employees, full version (mock js/people.js employee form): the job details the mock shows
 * but the database did not have yet. All optional, so existing rows stay valid.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->foreignId('reports_to_id')->nullable()->after('department_id')->constrained('users')->nullOnDelete();   // direct superior
            $table->string('employment_type', 20)->nullable()->after('reports_to_id');   // Permanent | Contract | Internship
            $table->string('status', 20)->nullable()->after('employment_type');          // Permanent | Probation | Internship | Contract
            $table->date('joined_on')->nullable()->after('status');                      // employment start date
            $table->text('job_description')->nullable()->after('joined_on');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reports_to_id');
            $table->dropColumn(['employment_type', 'status', 'joined_on', 'job_description']);
        });
    }
};
