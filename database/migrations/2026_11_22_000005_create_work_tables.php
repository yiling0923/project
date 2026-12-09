<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Work › Projects & Campaigns, the client requirements forms and the notification bell (mock js/work-list.js, project*.js,
 * milestones.js, tasks.js, campaign*.js, notify.js), 2026-11-22.
 *
 * Note on projects.stage (the old comment in 2026_11_20_000002 is wrong): 1 = Waiting for confirmation, 2 = not used,
 * 3 = Planning, 4 = Development (dev_stage 0–4 = Foundation … Launch and close), 5 = Closed.
 *
 * Existing tables get:
 *  - projects: client link, template used, archive (= mock "cancelled"), "features finished", close note, live date, skipped stages
 *  - milestones: template used · task_delays: task name snapshot · activity_logs: campaign history
 * New tables: campaigns (+ members, brands with go-live / deadline, features, brand tasks = rollouts, their people,
 * requirement-form versions, brand-task log), requirements (links / files), prerequisites (+ files), staging / live links,
 * notifications. Requirements, prerequisites and links belong to a project OR a campaign.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->foreignId('client_id')->nullable()->after('client_name')->constrained()->nullOnDelete();
            $table->foreignId('template_id')->nullable()->after('client_id')->constrained('project_templates')->nullOnDelete();
            $table->boolean('is_archived')->default(false)->after('status');
            $table->string('prev_status', 20)->nullable()->after('is_archived');       // active | paused, for Restore
            $table->date('archived_on')->nullable();
            $table->string('archive_category')->nullable();
            $table->text('archive_note')->nullable();
            $table->foreignId('features_done_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('features_done_on')->nullable();
            $table->text('features_done_note')->nullable();
            $table->text('close_note')->nullable();
            $table->date('live_on')->nullable();                                         // reached "Launch and close"
            $table->json('skipped_stages')->nullable();                                  // stage-bar steps with no milestones
        });

        Schema::table('milestones', function (Blueprint $table) {
            $table->foreignId('template_id')->nullable()->after('stage_index')->constrained('project_templates')->nullOnDelete();
        });

        Schema::table('task_delays', function (Blueprint $table) {
            $table->string('task_name')->nullable()->after('task_id');                 // kept when the task is removed
        });

        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 20)->default('active');                            // active | paused | cancelled ("Done" is worked out)
            $table->string('priority', 10)->default('normal');                         // urgent | normal | low
            $table->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('opened_on');
            $table->date('hold_since')->nullable();
            $table->string('hold_category')->nullable();
            $table->text('hold_note')->nullable();
            $table->date('hold_until')->nullable();
            $table->boolean('is_archived')->default(false);
            $table->string('prev_status', 20)->nullable();
            $table->date('archived_on')->nullable();
            $table->string('archive_category')->nullable();
            $table->text('archive_note')->nullable();
            $table->foreignId('features_done_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('features_done_on')->nullable();
            $table->text('features_done_note')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->foreignId('campaign_id')->nullable()->after('project_id')->constrained()->cascadeOnDelete();
        });

        Schema::create('campaign_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20);                                                  // pm | pic | designer
            $table->timestamps();

            $table->unique(['campaign_id', 'user_id', 'role']);
        });

        Schema::create('campaign_brands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->restrictOnDelete();          // a brand in a campaign cannot be removed on Clients
            $table->dateTime('go_live_at')->nullable();
            $table->dateTime('deadline_at')->nullable();
            $table->timestamps();

            $table->unique(['campaign_id', 'brand_id']);
        });

        Schema::create('campaign_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->timestamps();
        });

        // Brand tasks: one feature for one brand (mock "rollouts")
        Schema::create('campaign_rollouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('campaign_feature_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->restrictOnDelete();
            $table->string('title', 150);                                                // the name the brand uses
            $table->string('stage', 20)->default('To do');                              // To do | In progress | Client testing | Scheduled | Live | On hold
            $table->dateTime('publish_at')->nullable();                                 // go-live
            $table->string('staging_url', 500)->nullable();
            $table->string('live_url', 500)->nullable();
            $table->text('note')->nullable();                                           // also the hold reason
            $table->date('hold_since')->nullable();
            $table->dateTime('lived_at')->nullable();
            $table->foreignId('copied_from_id')->nullable()->constrained('campaign_rollouts')->nullOnDelete();
            $table->foreignId('client_ok_by')->nullable()->constrained('users')->nullOnDelete();   // client approved it for go-live
            $table->dateTime('client_ok_at')->nullable();
            $table->timestamps();

            $table->unique(['campaign_feature_id', 'brand_id']);
            $table->index('stage');
        });

        Schema::create('rollout_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rollout_id')->constrained('campaign_rollouts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['rollout_id', 'user_id']);
        });

        // Client requirements form: every save is a new version (never edited or deleted)
        Schema::create('rollout_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rollout_id')->constrained('campaign_rollouts')->cascadeOnDelete();
            $table->unsignedSmallInteger('version');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();  // staff or client PIC
            $table->json('fields');                                                     // objective, mechanics, period, rewards, audience, languages, assets, notes
            $table->foreignId('copied_from_rollout_id')->nullable()->constrained('campaign_rollouts')->nullOnDelete();
            $table->timestamps();

            $table->unique(['rollout_id', 'version']);
        });

        Schema::create('rollout_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rollout_id')->constrained('campaign_rollouts')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('text', 500);
            $table->timestamps();
        });

        // Requirements of a project or campaign: links (https) and files (stored privately)
        Schema::create('work_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('campaign_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('kind', 10);                                                  // link | file
            $table->string('note', 300)->nullable();
            $table->string('url', 1000)->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('file_mime', 120)->nullable();
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('added_on');
            $table->timestamps();
        });

        Schema::create('prerequisites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('campaign_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('item', 150);
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('owner_label', 40)->nullable();                              // "External / client"
            $table->date('due_date');
            $table->string('status', 20)->default('Pending');                          // Pending | In progress | Blocked | Done
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('prerequisite_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prerequisite_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10);                                                  // link | file
            $table->string('note', 300)->nullable();
            $table->string('url', 1000)->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('file_mime', 120)->nullable();
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('added_on');
            $table->timestamps();
        });

        // Staging and live site links (one of each per project or campaign)
        Schema::create('work_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('campaign_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('kind', 10);                                                  // staging | live
            $table->string('url', 1000);
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('added_on');
            $table->timestamps();

            $table->unique(['project_id', 'kind']);
            $table->unique(['campaign_id', 'kind']);
        });

        // The bell's "Updates" (the "Waiting for you" list is worked out live, not stored)
        Schema::create('user_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10);                                                  // act | good | warn | bad | info
            $table->string('title', 200);
            $table->string('sub', 300)->nullable();
            $table->string('link_type', 20)->nullable();                                // confirm | project | campaign | roll | task
            $table->unsignedBigInteger('link_id')->nullable();
            $table->dateTime('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_notifications');
        Schema::dropIfExists('work_links');
        Schema::dropIfExists('prerequisite_files');
        Schema::dropIfExists('prerequisites');
        Schema::dropIfExists('work_requirements');
        Schema::dropIfExists('rollout_logs');
        Schema::dropIfExists('rollout_requirements');
        Schema::dropIfExists('rollout_user');
        Schema::dropIfExists('campaign_rollouts');
        Schema::dropIfExists('campaign_features');
        Schema::dropIfExists('campaign_brands');
        Schema::dropIfExists('campaign_members');
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('campaign_id');
        });
        Schema::dropIfExists('campaigns');
        Schema::table('task_delays', fn (Blueprint $table) => $table->dropColumn('task_name'));
        Schema::table('milestones', fn (Blueprint $table) => $table->dropConstrainedForeignId('template_id'));
        Schema::table('projects', function (Blueprint $table) {
            $table->dropConstrainedForeignId('client_id');
            $table->dropConstrainedForeignId('template_id');
            $table->dropConstrainedForeignId('features_done_by');
            $table->dropColumn(['is_archived', 'prev_status', 'archived_on', 'archive_category', 'archive_note', 'features_done_on', 'features_done_note', 'close_note', 'live_on', 'skipped_stages']);
        });
    }
};
