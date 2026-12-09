<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Company › Templates (mock js/templates.js), 2026-11-22.
 *  - project_templates: milestones with their tasks, picked in New project (milestones json: [{name, stage, at, tasks: [[name, hours]]}];
 *    at = place between the project start (0) and end (1)). Saved from a planned project.
 *  - prerequisite_templates: lists of things to prepare before work starts (items json: ["Domain name", …]).
 *  - feature_library: campaign features that can be picked in New campaign.
 * All three can be archived (not deleted) and restored.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['project_templates', 'prerequisite_templates'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name) {
                $table->id();
                $table->string('name', 100)->unique();
                $table->text('description');
                $table->json($name === 'project_templates' ? 'milestones' : 'items');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->date('created_on');
                $table->date('archived_on')->nullable();
                $table->foreignId('archived_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('archive_reason')->nullable();
                $table->timestamps();
            });
        }

        Schema::create('feature_library', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('created_on');
            $table->date('archived_on')->nullable();
            $table->foreignId('archived_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feature_library');
        Schema::dropIfExists('prerequisite_templates');
        Schema::dropIfExists('project_templates');
    }
};
