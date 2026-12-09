<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\ClientContact;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Role;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskDelay;
use App\Models\TaskUpdate;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Demo data copied from docs/PM-mock.html (js/data.js + js/seed.js).
 * Every demo account signs in with the mock's demo password: demo1234
 */
class PmsDemoSeeder extends Seeder
{
    /** Mock ORG: [department, [[name, level]]] */
    private const ORG = [
        ['General', [['Wilson Chia', 'S1'], ['Jasper', 'J2'], ['Winson', 'S1'], ['Joseph', 'J1'], ['Yau Long', 'J1']]],
        ['Back End', [['Gan Siong Yi', 'HEAD'], ['Rex', 'S2'], ['Chris', 'S2'], ['Kai Seng (KS)', 'S1'], ['Yu Hang', 'S1'], ['Adam Lai', 'S1'], ['Leng', 'S1'], ['Gary', 'J2'], ['Adam Koh', 'J2'], ['Zhong Lin', 'J2'], ['Jun Onn', 'J2'], ['JY', 'J2'], ['Darren', 'J1']]],
        ['WordPress', [['Wong Wei Yee', 'HEAD'], ['Tang Sheng', 'S1'], ['James', 'J1'], ['Yi Ling', 'J1'], ['Oswald', 'IN'], ['Ryan', 'J1']]],
        ['Front End', [['Tee Chien Yap', 'HEAD'], ['Jeff Yeoh', 'S2'], ['KY', 'S1'], ['AK', 'S1'], ['Ivan', 'J1'], ['Sin Yee', 'J1'], ['Syndy', 'IN']]],
        ['Mobile', [['Nicholas', 'S2'], ['Szen Yew', 'S1'], ['Mei Yi', 'S1'], ['Jonathan', 'J2']]],
        ['Product Team', [['Joe Ho', 'S2'], ['Ee Xin', 'S1']]],
        ['Admin', [['Ellie', 'S1']]],
        ['Customer Service', [['Angie', 'HEAD'], ['Edwind', 'S1'], ['Brian', 'S1'], ['Iryse', 'J2'], ['Ryu', 'J2'], ['Carmen', 'J2'], ['Adrian', 'J1'], ['Catherine', 'J1'], ['Ronnie', 'J1']]],
        ['System', [['Jun Yee', 'S1'], ['Baefynne', 'J1']]],
    ];

    /** Mock ACCOUNTS (demo sign-ins), in order — this order also fixes their avatar colours. */
    private const ACCOUNTS = [
        ['tang', 'tang@ln.test', 'Tang', 'System Admin', 'Developer team', 'sysadmin'],
        ['ahfa', 'ahfa@ln.test', 'Ah Fa', 'CEO', 'C-Level', 'ceo'],
        ['leon.ong', 'leon@ln.test', 'Leon Ong', 'General Manager', 'General Manager', 'gm'],
        ['joe.ho', 'joeho@ln.test', 'Joe Ho', 'Senior 2', 'Product Team', 'prod'],
        ['designer.a', 'designer@ln.test', 'Designer partner A', 'Partner (Designer)', 'External partner', 'partner'],
        ['gan.siong.yi', 'siongyi@ln.test', 'Gan Siong Yi', 'Head of Dept', 'Back End', 'head'],
        ['rex', 'rex@ln.test', 'Rex', 'Senior 2', 'Back End', 'staff'],
        ['kai.seng', 'kaiseng@ln.test', 'Kai Seng (KS)', 'Senior 1', 'Back End', 'staff'],
        ['gary', 'gary@ln.test', 'Gary', 'Junior 2', 'Back End', 'staff'],
        ['ivan', 'ivan@ln.test', 'Ivan', 'Junior 1', 'Front End', 'staff'],
        ['syndy', 'syndy@ln.test', 'Syndy', 'Intern', 'Front End', 'staff'],
    ];

    /** Mock EMP_ROWS order → staff numbers LN-0001, LN-0002 … */
    private const STAFF_ORDER = ['Ah Fa', 'Leon Ong', 'Wilson Chia', 'Jasper', 'Winson', 'Joseph', 'Yau Long', 'Jun Yee', 'Baefynne', 'Gan Siong Yi',
        'Rex', 'Chris', 'Kai Seng (KS)', 'Yu Hang', 'Adam Lai', 'Leng', 'Gary', 'Adam Koh', 'Zhong Lin', 'Jun Onn', 'JY', 'Darren', 'Wong Wei Yee',
        'Tang Sheng', 'James', 'Yi Ling', 'Oswald', 'Ryan', 'Tee Chien Yap', 'Jeff Yeoh', 'KY', 'AK', 'Ivan', 'Sin Yee', 'Syndy', 'Nicholas',
        'Szen Yew', 'Mei Yi', 'Jonathan', 'Joe Ho', 'Ee Xin', 'Ellie', 'Angie', 'Edwind', 'Brian', 'Iryse', 'Ryu', 'Carmen', 'Adrian', 'Catherine', 'Ronnie'];

    /** Client people (client accounts). They also take avatar colour slots in the mock. */
    private const CLIENT_NAMES = ['Minh Anh', 'Quoc Bao', 'Linh', 'Jasmine Koh', 'Darren Teo', 'Hafiz'];

    /** @var array<string, User> */
    private array $u = [];

    public function run(): void
    {
        $this->seedUsers();
        $this->call(PeopleDetailsSeeder::class);   // job details + groups from the mock (2026-11-22)
        $this->call(BrandsSeeder::class);          // brands per client from the mock (2026-11-22)
        $this->call(TemplatesSeeder::class);       // project / prerequisite templates + campaign features (2026-11-22)
        $this->call(CampaignsSeeder::class);       // the mock's Christmas Event campaign (2026-11-22)
        $p = $this->seedProjects();
        $m = $this->seedMilestones($p);
        $this->seedTasks($p, $m);
        $this->seedHistory($p);
        $this->call(NotificationsSeeder::class);   // sample bell updates, like the mock's seedNotes (2026-11-22)
    }

    /**
     * Add only the clients and client accounts to a database that already has the staff
     * (used once by ClientDemoSeeder when the login system was added).
     */
    public function seedClientsOnly(): void
    {
        $this->u = User::all()->keyBy('name')->all();
        $levelOf = [];
        foreach (self::ORG as [, $people]) {
            foreach ($people as [$n]) {
                $levelOf[$n] = true;
            }
        }
        $levelOf['Ah Fa'] = $levelOf['Leon Ong'] = true;
        $first = array_merge(array_column(self::ACCOUNTS, 2), ['Minh Anh']);
        $rest = collect(array_keys($levelOf))->merge(self::CLIENT_NAMES)->unique()
            ->reject(fn ($n) => in_array($n, $first, true))->sort(fn ($a, $b) => strcasecmp($a, $b))->values()->all();
        $this->seedClients(Hash::make('demo1234'), array_flip(array_merge($first, $rest)), Role::where('key', 'client')->value('id'));
    }

    private function seedUsers(): void
    {
        $levelOf = [];
        $deptOf = [];
        foreach (self::ORG as [$dept, $people]) {
            foreach ($people as [$n, $lv]) {
                $levelOf[$n] = $lv;
                $deptOf[$n] = $dept;
            }
        }
        $levelOf['Ah Fa'] = 'CEO';
        $levelOf['Leon Ong'] = 'GM';

        // Avatar order: accounts first, then Minh Anh (client sign-in), then everyone else A→Z
        $first = array_merge(array_column(self::ACCOUNTS, 2), ['Minh Anh']);
        $rest = collect(array_keys($levelOf))->merge(self::CLIENT_NAMES)->unique()
            ->reject(fn ($n) => in_array($n, $first, true))
            ->sort(fn ($a, $b) => strcasecmp($a, $b))->values()->all();
        $slot = array_flip(array_merge($first, $rest));

        $password = Hash::make('demo1234');
        $roles = Role::pluck('id', 'key');
        $staffNo = array_flip(self::STAFF_ORDER);
        $make = function (array $a) use ($password, $slot, $roles, $staffNo) {
            $user = User::create([
                'name' => $a['name'], 'username' => $a['username'], 'email' => $a['email'],
                'account_type' => 'employee', 'role_id' => $roles[$a['role']],
                'password' => $password, 'password_changed_at' => now(), 'email_verified_at' => now(),
                'avatar_index' => $slot[$a['name']] ?? null,
            ]);
            Employee::create([
                'user_id' => $user->id,
                'staff_no' => isset($staffNo[$a['name']]) ? sprintf('LN-%04d', $staffNo[$a['name']] + 1) : null,
                'position' => $a['position'], 'level' => $a['level'] ?? null,
                'department_id' => $a['department'] ? Department::firstOrCreate(['name' => $a['department']])->id : null,
                'is_partner' => $a['is_partner'] ?? false, 'company' => $a['company'] ?? null,
            ]);

            return $this->u[$a['name']] = $user;
        };

        foreach (self::ACCOUNTS as [$username, $email, $name, $pos, $dept, $role]) {
            $make([
                'name' => $name, 'username' => $username, 'email' => $email, 'position' => $pos,
                'level' => $levelOf[$name] ?? null, 'department' => $dept, 'role' => $role,
                'is_partner' => $role === 'partner', 'company' => $role === 'partner' ? 'Designer partner' : null,
            ]);
        }

        foreach ($levelOf as $name => $lv) {
            if (isset($this->u[$name])) {
                continue;
            }
            $dept = $deptOf[$name] ?? null;
            $make([
                'name' => $name,
                'username' => Str::slug(preg_replace('/\(.*?\)/', '', $name), '.'),
                'email' => Str::slug(preg_replace('/\(.*?\)/', '', $name), '.').'@ln.test',
                'position' => User::levels()[$lv], 'level' => $lv, 'department' => $dept,
                'role' => match (true) {
                    $lv === 'HEAD' => 'head',
                    $dept === 'Product Team' => 'prod',
                    default => 'staff',
                },
            ]);
        }

        // External partner from the Christmas campaign (P1)
        $make(['name' => 'Aaron Tan', 'username' => 'aaron.tan', 'email' => 'aaron.tan@ln.test', 'position' => 'Partner (Designer)',
            'department' => 'External partner', 'role' => 'partner', 'is_partner' => true, 'company' => 'Pixelfold Studio']);

        $this->seedClients($password, $slot, $roles['client']);
    }

    /** Mock P1 clients and their people (client accounts). They use the same login page as staff. */
    private function seedClients(string $password, array $slot, int $clientRole): void
    {
        // [code, name, account manager, note, [[username, name, title, must change password, wrong tries, locked, last sign-in]]]
        $rows = [
            ['C1', 'Orchid Lane Holdings', 'Angie', 'Vietnam merchant group. Weekly call on Tuesdays.', [
                ['orchid.minhanh', 'Minh Anh', 'Marketing Lead', false, 0, false, '2026-11-02'],
                ['orchid.quocbao', 'Quoc Bao', 'Operations Executive', true, 0, false, null]]],
            ['C2', 'Silver Junk Entertainment', 'Angie', 'Two brands in Vietnam.', [
                ['sje.linh', 'Linh', 'Brand Manager', true, 3, false, null]]],
            ['C3', 'Merlion Reach Pte Ltd', 'Joe Ho', 'Singapore. Approvals need their compliance team; allow 2 working days.', [
                ['merlion.jasmine', 'Jasmine Koh', 'Product Owner', false, 0, false, '2026-10-30'],
                ['merlion.darren', 'Darren Teo', 'Compliance', false, 5, true, '2026-10-21']]],
            ['C4', 'Straits Play Sdn Bhd', 'Joe Ho', 'Malaysia. Single PIC.', [
                ['straits.hafiz', 'Hafiz', 'Campaign Manager', true, 0, false, null]]],
        ];
        foreach ($rows as [$code, $name, $am, $note, $people]) {
            $client = Client::create(['code' => $code, 'name' => $name, 'account_manager_id' => $this->u[$am]->id, 'note' => $note]);
            foreach ($people as [$username, $display, $title, $mustChange, $tries, $locked, $last]) {
                $user = User::create([
                    'name' => $display, 'username' => $username, 'email' => null, 'account_type' => 'client', 'role_id' => $clientRole,
                    'password' => $password, 'must_change_password' => $mustChange, 'avatar_index' => $slot[$display] ?? null,
                ]);
                $user->forceFill([
                    'failed_login_count' => $tries, 'locked_at' => $locked ? now() : null,
                    'last_login_at' => $last ? Carbon::parse($last)->setTime(10, 0) : null,
                ])->save();
                ClientContact::create(['client_id' => $client->id, 'user_id' => $user->id, 'title' => $title]);
                $this->u[$display] = $user;
            }
        }
    }

    /** @return array<string, Project> */
    private function seedProjects(): array
    {
        $rows = [
            'p1' => ['Client website rebuild', 'Sample client A', ['Back End', 'Front End', 'Mobile'], 4, 1, 'Leon Ong', '2026-11-02', ['Joe Ho' => 'accepted', 'Ee Xin' => 'accepted'], ['Gan Siong Yi' => 'accepted'], [], '2026-11-03', '2027-01-30', 'normal', 'active'],
            'p2' => ['Mobile app phase 2', 'Sample client B', ['Mobile', 'Back End'], 3, 0, 'Joe Ho', '2026-11-09', ['Joe Ho' => 'accepted'], ['Gan Siong Yi' => 'accepted'], [], '2026-11-16', '2027-03-15', 'normal', 'active'],
            'p3' => ['WordPress migration', 'Sample client C', ['WordPress', 'System'], 3, 0, 'Ah Fa', '2026-11-06', ['Ee Xin' => 'accepted'], ['Wong Wei Yee' => 'accepted'], [], '2026-11-23', '2027-02-20', 'low', 'paused'],
            'p4' => ['Support portal revamp', 'Sample client D', ['Back End', 'Front End'], 1, 0, 'Designer partner A', '2026-11-07', ['Joe Ho' => 'pending'], ['Tee Chien Yap' => 'accepted'], ['Designer partner A'], '2026-12-01', '2027-03-31', 'normal', 'active'],
            'p5' => ['Booking integration', 'Sample client E', ['Back End'], 1, 0, 'Ee Xin', '2026-11-11', ['Ee Xin' => 'accepted', 'Joe Ho' => 'pending'], ['Gan Siong Yi' => 'pending'], [], '2026-11-30', '2027-02-26', 'urgent', 'active'],
            'p6' => ['Staff portal upgrade', 'Internal', ['Front End', 'System'], 4, 0, 'Leon Ong', '2026-10-20', ['Ee Xin' => 'accepted'], ['Tee Chien Yap' => 'accepted'], [], '2026-10-26', '2026-11-18', 'normal', 'active'],
        ];
        $out = [];
        foreach ($rows as $key => [$name, $client, $depts, $stage, $dev, $opener, $openedOn, $pms, $pics, $designers, $start, $end, $pri, $status]) {
            $p = Project::create([
                'name' => $name, 'client_name' => $client, 'departments' => $depts, 'stage' => $stage, 'dev_stage' => $dev,
                'opened_by' => $this->u[$opener]->id, 'opened_on' => $openedOn, 'start_date' => $start, 'end_date' => $end,
                'priority' => $pri, 'status' => $status,
                'description' => $key === 'p1' ? 'Rebuild the client website with a new design, CMS and booking API.' : null,
            ] + ($key === 'p3' ? ['hold_since' => '2026-11-09', 'hold_category' => 'Waiting for the client', 'hold_note' => 'Client has not sent the old site login', 'hold_until' => '2026-11-25'] : []));
            foreach ($pms as $n => $c) {
                $p->members()->create(['user_id' => $this->u[$n]->id, 'role' => 'pm', 'confirmation' => $c]);
            }
            foreach ($pics as $n => $c) {
                $p->members()->create(['user_id' => $this->u[$n]->id, 'role' => 'pic', 'confirmation' => $c]);
            }
            foreach ($designers as $n) {
                $p->members()->create(['user_id' => $this->u[$n]->id, 'role' => 'designer', 'confirmation' => 'accepted']);
            }
            $out[$key] = $p;
        }

        return $out;
    }

    /** @return array<string, Milestone> */
    private function seedMilestones(array $p): array
    {
        $rows = [
            'm1' => ['p1', 'Design sign-off', '2026-11-06', 'Tee Chien Yap', 0],
            'm7' => ['p1', 'Client content collected', '2026-11-09', 'Joe Ho', 0],
            'm2' => ['p1', 'Backend API ready', '2026-11-27', 'Gan Siong Yi', 2],
            'm3' => ['p1', 'Front-end pages', '2026-12-18', 'Tee Chien Yap', 2],
            'm4' => ['p1', 'User testing', '2027-01-15', 'Joe Ho', 4],
            'm5' => ['p1', 'Go-live', '2027-01-30', 'Joe Ho', 5],
            'm6' => ['p2', 'Reporting module', '2027-02-15', 'Joe Ho', 2],
        ];
        $out = [];
        foreach ($rows as $key => [$pid, $name, $due, $owner, $stg]) {
            $out[$key] = Milestone::create(['project_id' => $p[$pid]->id, 'name' => $name, 'due_date' => $due, 'owner_id' => $this->u[$owner]->id, 'stage_index' => $stg]);
        }

        return $out;
    }

    private function seedTasks(array $p, array $m): void
    {
        // [id, name, project, milestone, assignee, status, reviewer, due, progress, time used, priority, rework]
        $rows = [
            [1, 'Page wireframes', 'p1', 'm1', 'Jeff Yeoh', 'Done', 'Tee Chien Yap', '2026-11-06', 100, '7h 30m'],
            [2, 'Database schema', 'p1', 'm2', 'Kai Seng (KS)', 'Done', 'Gan Siong Yi', '2026-11-10', 100, '7h 20m'],
            [3, 'API endpoints', 'p1', 'm2', 'Gary', 'In progress', 'Gan Siong Yi', '2026-11-20', 60, '11h 05m', 'urgent'],
            [4, 'Auth token refresh', 'p1', 'm2', 'Gary', 'In review', 'Gan Siong Yi', '2026-11-09', 100, '5h 40m'],
            [5, 'Page templates', 'p1', 'm3', 'Ivan', 'In review', 'Tee Chien Yap', '2026-11-10', 100, '14h 30m'],
            [6, 'Mobile screens', 'p1', 'm3', 'Szen Yew', 'Not started', 'Joe Ho', '2026-11-12', 0, '0h'],
            [7, 'Icon set export', 'p1', 'm3', 'Syndy', 'In progress', 'Tee Chien Yap', '2026-11-11', 30, '2h 30m'],
            [8, 'Report export', 'p2', 'm6', 'Gary', 'In progress', 'Joe Ho', '2026-11-25', 10, '0h 40m', 'low'],
            [9, 'Approve client contract changes', 'p1', 'm2', 'Leon Ong', 'In progress', 'Joe Ho', '2026-11-13', 40, '1h 10m'],
            [10, 'Sign off brand direction', 'p1', 'm3', 'Ah Fa', 'Not started', 'Leon Ong', '2026-11-12', 0, '0h'],
            [11, 'Write the user stories', 'p1', 'm3', 'Joe Ho', 'In progress', 'Gan Siong Yi', '2026-11-20', 35, '3h'],
            [12, 'Review API design notes', 'p1', 'm2', 'Gan Siong Yi', 'Not started', 'Leon Ong', '2026-11-18', 0, '0h'],
            [13, 'Payment webhook', 'p1', 'm2', 'Gary', 'Rework', 'Gan Siong Yi', '2026-11-17', 90, '0h', 'normal', 1],
            [14, 'Email templates', 'p1', 'm2', 'Gary', 'In progress', 'Gan Siong Yi', '2026-11-19', 30, '0h'],
            [15, 'Search API', 'p1', 'm2', 'Gary', 'Not started', 'Gan Siong Yi', '2026-11-24', 0, '0h'],
            [16, 'Collect client content', 'p1', 'm7', 'Ee Xin', 'In progress', 'Joe Ho', '2026-11-09', 40, '0h'],
            [17, 'Cross-browser testing', 'p1', 'm3', 'Ivan', 'In progress', 'Tee Chien Yap', '2026-11-16', 60, '0h'],
            [18, 'Cross-browser testing', 'p1', 'm3', 'Syndy', 'In review', 'Tee Chien Yap', '2026-11-16', 100, '0h'],
            [19, 'Cross-browser testing', 'p1', 'm3', 'Jeff Yeoh', 'Not started', 'Tee Chien Yap', '2026-11-16', 0, '0h'],
            [20, 'Login page redesign', 'p6', null, 'Sin Yee', 'Done', 'Tee Chien Yap', '2026-11-06', 100, '9h'],
            [21, 'Leave balance widget', 'p6', null, 'KY', 'In progress', 'Tee Chien Yap', '2026-11-14', 70, '6h'],
        ];

        // [id, started, submitted, [[when, by, %, note] newest first]]
        $details = [
            1 => ['2026-11-03', '2026-11-05', [['05/11/2026 15:30', 'Jeff Yeoh', 100, 'Final layouts shared for review'], ['04/11/2026 12:10', 'Jeff Yeoh', 40, 'Homepage and listing layouts done']]],
            2 => ['2026-11-04', '2026-11-09', [['09/11/2026 16:40', 'Kai Seng (KS)', 100, 'Schema finished and migrations tested'], ['06/11/2026 11:00', 'Kai Seng (KS)', 60, 'Tables and relations created']]],
            3 => ['2026-11-09', '', [['19/11/2026 11:30', 'Gary', 60, 'Login and refresh endpoints tested'], ['18/11/2026 12:30', 'Gary', 55, 'User and booking endpoints finished, tests are next'], ['10/11/2026 12:40', 'Gary', 20, 'Project set up and login endpoint done']]],
            4 => ['2026-11-04', '2026-11-06', [['06/11/2026 10:05', 'Gary', 100, 'Token refresh working with tests'], ['05/11/2026 17:00', 'Gary', 50, 'Refresh flow built, tests still missing']]],
            5 => ['2026-11-04', '2026-11-09', [['09/11/2026 11:20', 'Ivan', 100, 'All page templates built'], ['07/11/2026 16:30', 'Ivan', 60, 'Home and list templates done']]],
            7 => ['2026-11-09', '', [['09/11/2026 15:40', 'Syndy', 30, 'Exported 12 of 40 icons']]],
            8 => ['2026-11-11', '', [['12/11/2026 16:00', 'Gary', 10, 'Report layout agreed with the PM']]],
            9 => ['2026-11-10', '', [['10/11/2026 17:00', 'Leon Ong', 40, 'Read the change list, waiting for comments from legal']]],
            11 => ['2026-11-09', '', [['10/11/2026 15:00', 'Joe Ho', 35, 'Personas done and 6 of 17 stories written']]],
            13 => ['2026-11-05', '', [['10/11/2026 16:00', 'Gan Siong Yi', 90, 'Returned for rework: Items missing. Add the refund event.'], ['07/11/2026 15:10', 'Gary', 100, 'Webhook receives payment events']]],
            14 => ['2026-11-06', '', [['09/11/2026 14:00', 'Gary', 30, 'Welcome and reset templates drafted']]],
            16 => ['2026-11-05', '', []],
            17 => ['2026-11-10', '', []],
            18 => ['2026-11-09', '2026-11-10', [['10/11/2026 16:30', 'Syndy', 100, 'Tested on Chrome and Safari, notes attached']]],
            20 => ['2026-10-28', '2026-11-05', []],
            21 => ['2026-11-02', '', [['14/11/2026 17:20', 'KY', 70, 'Widget shows balance, styling left']]],
        ];

        $blocks = [
            6 => ['Waiting for the client', 'Waiting for the client to send brand assets', '2026-11-09', 'Szen Yew'],
            14 => ['Waiting for another team', 'Waiting for the email account from the System team', '2026-11-10', 'Gary'],
        ];

        foreach ($rows as $r) {
            [$id, $name, $pid, $mid, $who, $st, $rev, $due, $progress, $act] = $r;
            [$started, $doneOn, $ups] = $details[$id] ?? [null, null, []];
            $started = $started ?: null;
            $tenBefore = Carbon::parse($due)->subDays(10)->toDateString();
            $created = $started && $started < $tenBefore ? $started : $tenBefore;
            $blk = $blocks[$id] ?? null;

            $task = Task::create([
                'project_id' => $p[$pid]->id,
                'milestone_id' => $mid ? $m[$mid]->id : null,
                'assignee_id' => $this->u[$who]->id,
                'reviewer_id' => $this->u[$rev]->id,
                'name' => $name, 'status' => $st, 'priority' => $r[10] ?? 'normal', 'progress' => $progress,
                'due_date' => $due, 'created_on' => $created, 'started_on' => $started, 'done_on' => $doneOn ?: null,
                'rework_count' => $r[11] ?? 0,
                'recorded_minutes' => $this->minutes($act),
                'group_key' => in_array($id, [17, 18, 19], true) ? 'g1' : null,
                'blocked_category' => $blk[0] ?? null, 'blocked_note' => $blk[1] ?? null,
                'blocked_since' => $blk[2] ?? null, 'blocked_by' => $blk ? $this->u[$blk[3]]->id : null,
                'accepted_by' => $st === 'Done' ? $this->u[$rev]->id : null,
            ]);
            $task->created_at = Carbon::parse($created)->setTime(9, 0);
            $task->save();

            foreach (array_reverse($ups) as [$when, $by, $pct, $note]) {
                $at = Carbon::createFromFormat('d/m/Y H:i', $when);
                TaskUpdate::create([
                    'task_id' => $task->id, 'user_id' => $this->u[$by]->id, 'progress' => $pct, 'note' => $note,
                    'kind' => str_starts_with($note, 'Returned for rework') ? 'return' : 'update',
                    'created_at' => $at, 'updated_at' => $at,
                ]);
            }
        }

        TaskDelay::create([
            'project_id' => $p['p1']->id,
            'task_id' => Task::where('project_id', $p['p1']->id)->where('name', 'Email templates')->value('id'),
            'responsible_id' => $this->u['Jun Yee']->id,
            'cause' => 'Waiting for another team', 'happened_on' => '2026-11-10', 'days_lost' => 1,
            'note' => 'Waiting for the email account from the System team', 'affected_user_ids' => [$this->u['Gary']->id],
            'recorded_by' => $this->u['Gary']->id, 'is_open' => true,
        ]);
    }

    private function seedHistory(array $p): void
    {
        $log = function (Project $proj, string $at, string $by, string $action, string $detail, string $reason = '') {
            $when = Carbon::createFromFormat('d/m/Y H:i', $at);
            ActivityLog::create(['project_id' => $proj->id, 'user_id' => $this->u[$by]->id, 'action' => $action,
                'detail' => $detail, 'reason' => $reason ?: null, 'created_at' => $when, 'updated_at' => $when]);
        };

        foreach ($p as $proj) {
            $proj->load('members.user', 'opener');
            $d = $proj->opened_on->format('d/m/Y');
            $pms = $proj->members->where('role', 'pm')->map(fn ($x) => $x->user->name)->implode(', ');
            $pics = $proj->members->where('role', 'pic')->map(fn ($x) => $x->user->name)->implode(', ');
            $log($proj, "$d 09:30", $proj->opener->name, 'Created', "PM: $pms · PIC: $pics · {$proj->start_date->format('d/m/Y')} → {$proj->end_date->format('d/m/Y')}");
            $proj->members->whereIn('role', ['pm', 'pic'])->where('confirmation', 'accepted')
                ->reject(fn ($x) => $x->user_id === $proj->opened_by)->values()
                ->each(fn ($x, $i) => $log($proj, "$d ".(10 + $i).':15', $x->user->name, 'Confirmed', 'as '.($x->role === 'pm' ? 'Project Manager' : 'PIC')));
        }

        $log($p['p1'], '10/11/2026 09:10', 'Gary', 'Delay recorded', 'Email templates · Waiting for another team · 1 day lost · responsible: Jun Yee', 'Waiting for the email account from the System team');
        $log($p['p1'], '10/11/2026 11:40', 'Tee Chien Yap', 'Work accepted', 'Page wireframes (Jeff Yeoh)');
        $log($p['p1'], '12/11/2026 10:05', 'Joe Ho', 'Milestone added', 'Client content collected (09/11/2026) · stage Preparation');
        $log($p['p1'], '18/11/2026 16:20', 'Gan Siong Yi', 'Returned for rework', 'Payment webhook (Gary) · Items missing', 'Add the refund event.');
    }

    /** "11h 05m" → 665 */
    private function minutes(string $act): int
    {
        return preg_match('/(\d+)h(?:\s*(\d+)m)?/', $act, $x) ? (int) $x[1] * 60 + (int) ($x[2] ?? 0) : 0;
    }
}
