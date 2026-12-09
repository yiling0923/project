<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Brand;
use App\Models\Campaign;
use App\Models\Rollout;
use App\Models\RolloutLog;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * The mock's campaign (js/seed.js campaigns c1 "Christmas Event" + its brand-task details), added 2026-11-22. Demo data; runs once
 * (skipped when a campaign with this name exists, or when the mock brands are missing).
 */
class CampaignsSeeder extends Seeder
{
    /** Mock market id => [brand, region] */
    private const M = ['M1' => ['Neko89', 'VN'], 'M2' => ['B789', 'VN'], 'M3' => ['H5', 'VN'], 'M4' => ['EU9', 'VN'], 'M5' => ['E9', 'VN'],
        'M6' => ['EU9', 'SG'], 'M7' => ['77W', 'SG'], 'M8' => ['EU9', 'MY'], 'M9' => ['DJ8', 'MY']];

    public function run(): void
    {
        if (Campaign::where('name', 'Christmas Event')->exists()) {
            return;
        }
        $brand = [];
        foreach (self::M as $k => [$n, $r]) {
            $brand[$k] = Brand::where('name', $n)->where('region', $r)->first();
            if (! $brand[$k]) {
                return;
            }
        }
        $u = fn (string $name) => User::where('name', $name)->first();
        $c = Campaign::create(['name' => 'Christmas Event', 'description' => 'Christmas and New Year events across Vietnam, Singapore and Malaysia brands. Each brand goes live on the date agreed with its client.',
            'start_date' => '2026-10-20', 'end_date' => '2027-01-02', 'status' => 'active', 'priority' => 'normal', 'opened_by' => $u('Leon Ong')?->id, 'opened_on' => '2026-10-15']);
        foreach ([['Tee Chien Yap', 'pm'], ['Angie', 'pic'], ['Aaron Tan', 'designer']] as [$n, $role]) {
            if ($x = $u($n)) {
                $c->members()->create(['user_id' => $x->id, 'role' => $role]);
            }
        }
        $feat = [];
        foreach (['F1' => 'Attendance Map', 'F2' => 'Lucky Spin', 'F3' => 'Christmas Gift Box', 'F4' => 'Turnover Leaderboard', 'F5' => 'Countdown & Lucky Hour', 'F6' => 'Secret Vault (28-day login)', 'F7' => 'Chest Open (CS:GO style)'] as $k => $n) {
            $feat[$k] = $c->features()->create(['name' => $n]);
        }
        // [id, feature, market, title, stage, publishAt, who]
        $rows = [
            ['R01', 'F1', 'M1', 'Attendance Map (Old)', 'Live', '2026-11-01 10:00', ['Sin Yee', 'Aaron Tan']],
            ['R02', 'F1', 'M4', 'Attendance Map (Old)', 'Live', '2026-11-01 10:00', ['Sin Yee']],
            ['R03', 'F1', 'M2', 'Attendance Map (Old)', 'Scheduled', '2026-12-01 10:00', ['Sin Yee']],
            ['R04', 'F1', 'M3', 'Attendance Map Island', 'In progress', '2026-12-01 10:00', ['KY', 'Aaron Tan']],
            ['R05', 'F2', 'M1', 'Lucky Spin', 'Client testing', '2026-12-10 12:00', ['Jeff Yeoh', 'Rex', 'Aaron Tan']],
            ['R06', 'F2', 'M2', 'Lucky Spin', 'In progress', '2026-12-12 12:00', ['Jeff Yeoh']],
            ['R07', 'F2', 'M8', "Santa's Lucky Wheel", 'In progress', '2026-12-15 12:00', ['Aaron Tan', 'Jeff Yeoh']],
            ['R08', 'F3', 'M1', 'Unbox Christmas Mystery Gift', 'In progress', '2026-12-18 10:00', ['KY', 'Rex']],
            ['R09', 'F3', 'M2', 'Lucky Christmas Stocking', 'In progress', '2026-12-18 10:00', ['Aaron Tan']],
            ['R10', 'F3', 'M8', "SANTA'S GIFT GIVEAWAY", 'To do', '2026-12-20 10:00', []],
            ['R11', 'F4', 'M4', 'Christmas Tournament (Turnover leaderboard)', 'Client testing', '2026-12-08 12:00', ['Gan Siong Yi', 'Jeff Yeoh']],
            ['R12', 'F4', 'M5', "Leaderboard Challenge (Santa's Last Drop)", 'In progress', '2026-12-10 12:00', ['Gan Siong Yi']],
            ['R13', 'F4', 'M9', 'Christmas Champions (turnover leaderboard)', 'In progress', '2026-12-12 12:00', ['Aaron Tan']],
            ['R14', 'F4', 'M7', 'Festive Fortune Race', 'To do', '2026-12-14 12:00', []],
            ['R15', 'F5', 'M1', 'Open your Fortune (Countdown to Lucky Open your Fortune)', 'In progress', '2026-12-24 20:00', ['Aaron Tan']],
            ['R16', 'F5', 'M4', 'New Year to Lucky Hour', 'To do', '2026-12-31 20:00', []],
            ['R17', 'F6', 'M6', 'Secret Vault – 28-day design replaces Login & Huat', 'In progress', '2026-12-05 09:00', ['Jeff Yeoh', 'Gan Siong Yi']],
            ['R18', 'F7', 'M3', 'H5 Chest Open (CS:GO)', 'On hold', null, []],
            ['R19', 'F7', 'M7', '77W Chest Open (CS:GO)', 'On hold', null, []],
            ['R20', 'F7', 'M9', 'DJ8 Chest Open (CS:GO)', 'On hold', null, []],
        ];
        $extra = [
            'R01' => ['lived_at' => '2026-11-01 10:00', 'staging_url' => 'https://staging.neko89.example/attendance', 'live_url' => 'https://neko89.example/events/attendance'],
            'R02' => ['lived_at' => '2026-11-01 10:00', 'copy' => 'R01', 'staging_url' => 'https://staging.eu9vn.example/attendance', 'live_url' => 'https://eu9vn.example/events/attendance'],
            'R03' => ['copy' => 'R01', 'staging_url' => 'https://staging.b789.example/attendance', 'note' => 'Client asked to go live with their December promotion.', 'ok' => ['Minh Anh', '2026-10-30 15:40']],
            'R04' => ['copy' => 'R01', 'note' => 'Island theme: new background and path art.'],
            'R05' => ['staging_url' => 'https://staging.neko89.example/lucky-spin', 'note' => 'Waiting for the client to test and approve.'],
            'R06' => ['copy' => 'R05', 'note' => 'Same build as Neko89; B789 masking only.'], 'R07' => ['copy' => 'R05'],
            'R09' => ['copy' => 'R08'], 'R10' => ['copy' => 'R08'],
            'R11' => ['staging_url' => 'https://staging.eu9vn.example/tournament'], 'R12' => ['copy' => 'R11'], 'R13' => ['copy' => 'R11'], 'R14' => ['copy' => 'R11'],
            'R15' => ['note' => 'Name to double-confirm with Marketing; other parts can go ahead.'],
            'R18' => ['hold_since' => '2026-10-23', 'note' => 'Kept in view since 23 Oct.'], 'R19' => ['hold_since' => '2026-10-23', 'note' => 'Kept in view since 23 Oct.'], 'R20' => ['hold_since' => '2026-10-23', 'note' => 'Kept in view since 23 Oct.'],
        ];
        $ids = [];
        foreach ($rows as [$id, $f, $m, $title, $stage, $pub, $who]) {
            $x = $extra[$id] ?? [];
            $r = Rollout::create(['campaign_id' => $c->id, 'campaign_feature_id' => $feat[$f]->id, 'brand_id' => $brand[$m]->id, 'title' => $title, 'stage' => $stage, 'publish_at' => $pub,
                'staging_url' => $x['staging_url'] ?? null, 'live_url' => $x['live_url'] ?? null, 'note' => $x['note'] ?? null, 'hold_since' => $x['hold_since'] ?? null,
                'lived_at' => $x['lived_at'] ?? null, 'copied_from_id' => isset($x['copy']) ? ($ids[$x['copy']] ?? null) : null,
                'client_ok_by' => isset($x['ok']) ? $u($x['ok'][0])?->id : null, 'client_ok_at' => $x['ok'][1] ?? null]);
            $r->people()->sync(collect($who)->map(fn ($n) => $u($n)?->id)->filter()->all());
            $ids[$id] = $r->id;
            if ($stage === 'Live') {
                RolloutLog::forceCreate(['rollout_id' => $r->id, 'text' => 'Went live', 'created_at' => '2026-11-01 10:00', 'updated_at' => '2026-11-01 10:00']);
            }
        }
        $minh = $u('Minh Anh')?->id;
        $v = fn ($rid, $n, $at, $fields) => Rollout::find($ids[$rid])->requirements()->forceCreate(['version' => $n, 'user_id' => $minh, 'fields' => $fields, 'created_at' => $at, 'updated_at' => $at]);
        $v('R05', 1, '2026-10-28 15:10', ['objective' => 'Raise daily logins over the Christmas period.', 'mechanics' => '1 free spin per day. +1 spin for every 500k VND turnover, max 5 a day.', 'period' => '10 Dec – 31 Dec 2026',
            'rewards' => 'Free spins and bonus credit; total budget 120m VND.', 'audience' => 'All active players in Vietnam', 'languages' => 'Vietnamese and English', 'assets' => 'Logo pack sent by email on 27 Oct', 'notes' => '']);
        $v('R05', 2, '2026-11-02 14:20', ['objective' => 'Raise daily logins over the Christmas period.', 'mechanics' => '1 free spin per day. +1 spin for every 300k VND turnover, max 8 a day.', 'period' => '10 Dec 2026 – 3 Jan 2027',
            'rewards' => 'Free spins and bonus credit; total budget 150m VND.', 'audience' => 'All active players in Vietnam', 'languages' => 'Vietnamese and English', 'assets' => 'Logo pack sent by email on 27 Oct', 'notes' => 'Top prize must show on the wheel.']);
        $v('R08', 1, '2026-10-29 11:00', ['objective' => 'Reward depositors during Christmas week.', 'mechanics' => 'Deposit 1m VND to open one gift.', 'period' => '18 Dec – 25 Dec 2026',
            'rewards' => 'Random bonus 20k–2m VND', 'audience' => 'Depositors', 'languages' => 'Vietnamese', 'assets' => '', 'notes' => '']);
        // brand dates: go-live = the brand's earliest go-live, deadline = 3 days before at 18:00 (mock)
        foreach (self::M as $k => $_) {
            $first = Rollout::where('campaign_id', $c->id)->where('brand_id', $brand[$k]->id)->whereNotNull('publish_at')->min('publish_at');
            if (Rollout::where('campaign_id', $c->id)->where('brand_id', $brand[$k]->id)->exists()) {
                $c->campaignBrands()->create(['brand_id' => $brand[$k]->id, 'go_live_at' => $first, 'deadline_at' => $first ? Carbon::parse($first)->subDays(3)->setTime(18, 0) : null]);
            }
        }
        ActivityLog::create(['campaign_id' => $c->id, 'user_id' => $u('Leon Ong')?->id, 'action' => 'Created', 'detail' => 'Christmas Event · 7 features · 20 brand tasks',
            'created_at' => '2026-10-15 09:00', 'updated_at' => '2026-10-15 09:00']);
    }
}
