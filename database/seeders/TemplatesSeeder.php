<?php

namespace Database\Seeders;

use App\Models\LibraryFeature;
use App\Models\PrerequisiteTemplate;
use App\Models\ProjectTemplate;
use App\Models\User;
use Illuminate\Database\Seeder;

/** The mock's templates (js/seed.js templates, preTemplates, featureLib), added 2026-11-22. Safe to run twice. */
class TemplatesSeeder extends Seeder
{
    public function run(): void
    {
        $by = fn (string $name) => User::where('name', $name)->value('id');
        $ms = fn (array $rows) => array_map(fn ($m) => ['name' => $m[0], 'stage' => $m[1], 'at' => $m[2], 'tasks' => $m[3]], $rows);

        $projects = [
            ['Website build', 'A company or marketing website: design, setup, pages, connect, test, launch.', 'Ah Fa', '2026-10-20', [
                ['Design sign-off', 0, .08, [['Collect client content', 6], ['Sitemap and wireframes', 12]]],
                ['Project setup', 1, .18, [['Repository and environments', 4], ['Database schema', 8]]],
                ['Core pages', 2, .5, [['Page templates', 16], ['Backend API', 20], ['CMS setup', 8]]],
                ['Connect and content', 3, .7, [['Connect front end and back end', 12], ['Add the content', 8], ['Internal code review', 6]]],
                ['Testing and fixes', 4, .86, [['Internal testing', 10], ['Bug fixing', 12], ['Client testing support', 6]]],
                ['Go-live', 5, .97, [['Deploy to live', 4], ['Handover documents', 6]]]]],
            ['Mobile app', 'A mobile app with a back end: screens, API, integration, testing and release.', 'Ah Fa', '2026-10-20', [
                ['Screens approved', 0, .1, [['App flow and screens', 16], ['Client approval of screens', 4]]],
                ['App and API base', 1, .22, [['App project setup', 6], ['API and database base', 14]]],
                ['Main features', 2, .55, [['Login and profile', 14], ['Core screens', 24], ['Push notifications', 10]]],
                ['Integration', 3, .72, [['Connect app to API', 12], ['Internal code review', 6]]],
                ['Testing and fixes', 4, .88, [['Device testing', 12], ['Bug fixing', 14]]],
                ['Store release', 5, .97, [['Submit to the stores', 6], ['Handover documents', 4]]]]],
            ['WordPress migration', 'Move an existing site to a new WordPress setup with content and redirects.', 'Leon Ong', '2026-10-27', [
                ['Audit and plan', 0, .1, [['Audit the current site', 8], ['Migration plan', 4]]],
                ['New site base', 1, .25, [['Install and configure WordPress', 6], ['Theme setup', 10]]],
                ['Content and plugins', 2, .55, [['Move the content', 16], ['Plugins and forms', 8]]],
                ['Checks', 4, .85, [['Redirects and SEO check', 6], ['Cross-browser testing', 6]]],
                ['Go-live', 5, .97, [['Switch the domain', 3], ['Handover and training', 4]]]]],
        ];
        foreach ($projects as [$name, $desc, $who, $on, $rows]) {
            ProjectTemplate::firstOrCreate(['name' => $name], ['description' => $desc, 'milestones' => $ms($rows), 'created_by' => $by($who), 'created_on' => $on]);
        }

        $pre = [
            ['Website / app launch', 'Prepare before development or go-live: domain, servers, certs, accounts, keys.',
                ['Domain name', 'Staging server', 'Production server + backups', 'SSL certificate', 'Git repository & CI', 'Design assets / Figma', 'Third-party API keys', 'App store accounts', 'Client sign-off on scope']],
            ['Campaign launch', 'What a campaign needs before brand tasks can go live.',
                ['Brand assets & copy', 'Promo terms & conditions', 'Reward budget approved', 'Translations', 'Banner sizes per brand', 'Tracking / UTM links', 'Client sign-off on mechanics']],
        ];
        foreach ($pre as [$name, $desc, $items]) {
            PrerequisiteTemplate::firstOrCreate(['name' => $name], ['description' => $desc, 'items' => $items, 'created_by' => $by('Leon Ong'), 'created_on' => '2026-10-20']);
        }

        foreach (['Attendance Map', 'Lucky Spin', 'Christmas Gift Box', 'Turnover Leaderboard', 'Countdown & Lucky Hour', 'Secret Vault (28-day login)', 'Chest Open (CS:GO style)', 'Deposit Bonus', 'Mission Board'] as $f) {
            LibraryFeature::firstOrCreate(['name' => $f], ['created_by' => $by('Leon Ong'), 'created_on' => '2026-10-15']);
        }
    }
}
