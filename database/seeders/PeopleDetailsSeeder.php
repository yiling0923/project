<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Job details and groups from the mock (js/data.js EMP_ROWS, js/seed.js SEED.teams), added 2026-11-22.
 * Safe to run on a database that already has data: it only fills EMPTY job fields (position stays unless it is
 * just the designation name), never changes accounts, and only creates groups that do not exist yet.
 */
class PeopleDetailsSeeder extends Seeder
{
    /** [staff no., name, position title, designation, department, employment type, status, start date, reports to] */
    public const EMP_ROWS = [
        ['LN-0001', 'Ah Fa', 'Chief Executive Officer', 'CEO', 'Management', 'Permanent', 'Permanent', '2019-01-01', ''],
        ['LN-0002', 'Leon Ong', 'General Manager', 'GM', 'Management', 'Permanent', 'Permanent', '2020-06-08', 'Ah Fa'],
        ['LN-0003', 'Wilson Chia', 'Software Engineer', 'S1', 'General', 'Permanent', 'Permanent', '2021-11-15', 'Leon Ong'],
        ['LN-0004', 'Jasper', 'Software Engineer', 'J2', 'General', 'Permanent', 'Permanent', '2022-04-22', 'Wilson Chia'],
        ['LN-0005', 'Winson', 'Software Engineer', 'S1', 'General', 'Permanent', 'Permanent', '2023-09-02', 'Leon Ong'],
        ['LN-0006', 'Joseph', 'Software Engineer', 'J1', 'General', 'Permanent', 'Permanent', '2024-02-09', 'Winson'],
        ['LN-0007', 'Yau Long', 'Full Stack Developer', 'J1', 'General', 'Permanent', 'Permanent', '2025-07-16', 'Leon Ong'],
        ['LN-0008', 'Jun Yee', 'System Engineer', 'S1', 'System', 'Permanent', 'Permanent', '2019-12-23', 'Leon Ong'],
        ['LN-0009', 'Baefynne', 'System Engineer', 'J1', 'System', 'Permanent', 'Permanent', '2020-05-03', 'Jun Yee'],
        ['LN-0010', 'Gan Siong Yi', 'Head of Back End', 'HEAD', 'Back End', 'Permanent', 'Permanent', '2021-10-10', 'Leon Ong'],
        ['LN-0011', 'Rex', 'Senior Backend Developer', 'S2', 'Back End', 'Permanent', 'Permanent', '2022-03-17', 'Gan Siong Yi'],
        ['LN-0012', 'Chris', 'Senior Backend Developer', 'S2', 'Back End', 'Permanent', 'Permanent', '2023-08-24', 'Rex'],
        ['LN-0013', 'Kai Seng (KS)', 'Backend Developer', 'S1', 'Back End', 'Permanent', 'Permanent', '2024-01-04', 'Rex'],
        ['LN-0014', 'Yu Hang', 'Backend Developer', 'S1', 'Back End', 'Permanent', 'Permanent', '2025-06-11', 'Rex'],
        ['LN-0015', 'Adam Lai', 'Backend Developer', 'S1', 'Back End', 'Permanent', 'Permanent', '2019-11-18', 'Kai Seng (KS)'],
        ['LN-0016', 'Leng', 'Backend Developer', 'S1', 'Back End', 'Permanent', 'Permanent', '2020-04-25', 'Kai Seng (KS)'],
        ['LN-0017', 'Gary', 'Backend Developer', 'J2', 'Back End', 'Permanent', 'Permanent', '2021-09-05', 'Rex'],
        ['LN-0018', 'Adam Koh', 'Backend Developer', 'J2', 'Back End', 'Permanent', 'Permanent', '2022-02-12', 'Rex'],
        ['LN-0019', 'Zhong Lin', 'Backend Developer', 'J2', 'Back End', 'Permanent', 'Permanent', '2023-07-19', 'Rex'],
        ['LN-0020', 'Jun Onn', 'Backend Developer', 'J2', 'Back End', 'Permanent', 'Permanent', '2024-12-26', 'Rex'],
        ['LN-0021', 'JY', 'Backend Developer', 'J2', 'Back End', 'Permanent', 'Permanent', '2025-05-06', 'Rex'],
        ['LN-0022', 'Darren', 'Backend Developer', 'J1', 'Back End', 'Permanent', 'Permanent', '2019-10-13', 'Kai Seng (KS)'],
        ['LN-0023', 'Wong Wei Yee', 'Head of WordPress', 'HEAD', 'WordPress', 'Permanent', 'Permanent', '2020-03-20', 'Leon Ong'],
        ['LN-0024', 'Tang Sheng', 'WordPress Developer', 'S1', 'WordPress', 'Contract', 'Contract', '2021-08-27', 'Wong Wei Yee'],
        ['LN-0025', 'James', 'WordPress Developer', 'J1', 'WordPress', 'Permanent', 'Probation', '2022-01-07', 'Tang Sheng'],
        ['LN-0026', 'Yi Ling', 'WordPress Developer', 'J1', 'WordPress', 'Permanent', 'Permanent', '2023-06-14', 'Tang Sheng'],
        ['LN-0027', 'Oswald', 'WordPress Intern', 'IN', 'WordPress', 'Internship', 'Internship', '2024-11-21', 'Tang Sheng'],
        ['LN-0028', 'Ryan', 'IT Support', 'J1', 'WordPress', 'Permanent', 'Permanent', '2025-04-01', 'Wong Wei Yee'],
        ['LN-0029', 'Tee Chien Yap', 'Head of Front End', 'HEAD', 'Front End', 'Permanent', 'Permanent', '2019-09-08', 'Leon Ong'],
        ['LN-0030', 'Jeff Yeoh', 'Senior Frontend Developer', 'S2', 'Front End', 'Permanent', 'Permanent', '2020-02-15', 'Tee Chien Yap'],
        ['LN-0031', 'KY', 'Frontend Developer', 'S1', 'Front End', 'Permanent', 'Permanent', '2021-07-22', 'Jeff Yeoh'],
        ['LN-0032', 'AK', 'Frontend Developer', 'S1', 'Front End', 'Permanent', 'Permanent', '2022-12-02', 'Jeff Yeoh'],
        ['LN-0033', 'Ivan', 'Frontend Developer', 'J1', 'Front End', 'Permanent', 'Permanent', '2023-05-09', 'Jeff Yeoh'],
        ['LN-0034', 'Sin Yee', 'Frontend Developer', 'J1', 'Front End', 'Permanent', 'Probation', '2024-10-16', 'Jeff Yeoh'],
        ['LN-0035', 'Syndy', 'Frontend Intern', 'IN', 'Front End', 'Internship', 'Internship', '2025-03-23', 'Jeff Yeoh'],
        ['LN-0036', 'Nicholas', 'Senior Mobile Developer', 'S2', 'Mobile', 'Permanent', 'Permanent', '2019-08-03', 'Leon Ong'],
        ['LN-0037', 'Szen Yew', 'Mobile Developer', 'S1', 'Mobile', 'Permanent', 'Permanent', '2020-01-10', 'Nicholas'],
        ['LN-0038', 'Mei Yi', 'Mobile Developer', 'S1', 'Mobile', 'Permanent', 'Permanent', '2021-06-17', 'Nicholas'],
        ['LN-0039', 'Jonathan', 'Mobile Developer', 'J2', 'Mobile', 'Permanent', 'Permanent', '2022-11-24', 'Nicholas'],
        ['LN-0040', 'Joe Ho', 'Product Lead', 'S2', 'Product Team', 'Permanent', 'Permanent', '2023-04-04', 'Leon Ong'],
        ['LN-0041', 'Ee Xin', 'Product Analyst', 'S1', 'Product Team', 'Permanent', 'Permanent', '2024-09-11', 'Leon Ong'],
        ['LN-0042', 'Ellie', 'Admin & HR Executive', 'S1', 'Admin', 'Permanent', 'Permanent', '2025-02-18', 'Leon Ong'],
        ['LN-0043', 'Angie', 'Head of Customer Service', 'HEAD', 'Customer Service', 'Permanent', 'Permanent', '2019-07-25', 'Leon Ong'],
        ['LN-0044', 'Edwind', 'Customer Service Executive', 'S1', 'Customer Service', 'Permanent', 'Permanent', '2020-12-05', 'Angie'],
        ['LN-0045', 'Brian', 'Customer Service Executive', 'S1', 'Customer Service', 'Permanent', 'Permanent', '2021-05-12', 'Angie'],
        ['LN-0046', 'Iryse', 'Customer Service Executive', 'J2', 'Customer Service', 'Permanent', 'Permanent', '2022-10-19', 'Angie'],
        ['LN-0047', 'Ryu', 'Customer Service Executive', 'J2', 'Customer Service', 'Permanent', 'Permanent', '2023-03-26', 'Angie'],
        ['LN-0048', 'Carmen', 'Customer Service Executive', 'J2', 'Customer Service', 'Permanent', 'Permanent', '2024-08-06', 'Angie'],
        ['LN-0049', 'Adrian', 'Customer Service Executive', 'J1', 'Customer Service', 'Permanent', 'Permanent', '2025-01-13', 'Angie'],
        ['LN-0050', 'Catherine', 'Customer Service Executive', 'J1', 'Customer Service', 'Permanent', 'Permanent', '2019-06-20', 'Angie'],
        ['LN-0051', 'Ronnie', 'Customer Service Executive', 'J1', 'Customer Service', 'Permanent', 'Permanent', '2020-11-27', 'Angie'],
    ];

    /** [group, department, members, team leads] — Product Team is fixed (owner rule) */
    public const TEAMS = [
        ['Team 1', 'General', ['Wilson Chia', 'Jasper'], ['Wilson Chia']],
        ['Team 2', 'General', ['Winson', 'Joseph'], ['Winson']],
        ['Full Stack', 'General', ['Yau Long'], []],
        ['Business Analyst', 'General', [], []],
        ['System', 'System', ['Jun Yee', 'Baefynne'], ['Jun Yee']],
        ['Back End', 'Back End', ['Rex', 'Chris', 'Kai Seng (KS)', 'Yu Hang', 'Adam Lai', 'Leng', 'Gary', 'Adam Koh', 'Zhong Lin', 'Jun Onn', 'JY', 'Darren'], ['Rex', 'Kai Seng (KS)']],
        ['WordPress', 'WordPress', ['Wong Wei Yee', 'Tang Sheng', 'James', 'Yi Ling', 'Oswald'], ['Wong Wei Yee']],
        ['IT Support', 'WordPress', ['Ryan'], []],
        ['FE Developer', 'Front End', ['Jeff Yeoh', 'KY', 'AK', 'Ivan', 'Sin Yee', 'Syndy'], ['Jeff Yeoh']],
        ['Mobile', 'Mobile', ['Nicholas', 'Szen Yew', 'Mei Yi', 'Jonathan'], ['Nicholas']],
        ['Product Team', 'Product Team', ['Joe Ho', 'Ee Xin'], []],
        ['Admin', 'Admin', ['Ellie'], []],
        ['Customer Service', 'Customer Service', ['Edwind', 'Brian', 'Iryse', 'Ryu', 'Carmen', 'Adrian', 'Catherine', 'Ronnie'], []],
    ];

    public function run(): void
    {
        $users = User::with('employee')->where('account_type', 'employee')->get()->keyBy('name');

        foreach (self::EMP_ROWS as [$no, $name, $title, $lv, $dept, $type, $status, $joined, $reports]) {
            $e = $users->get($name)?->employee;
            if (! $e) {
                continue;
            }
            $fill = [];
            if (! $e->position || $e->position === (User::levels()[$e->level] ?? null)) {
                $fill['position'] = $title;
            }
            $e->employment_type ??= $type;
            $e->status ??= $status;
            $e->joined_on ??= $joined;
            if (! $e->reports_to_id && $reports !== '' && ($boss = $users->get($reports))) {
                $fill['reports_to_id'] = $boss->id;
            }
            $e->forceFill($fill)->save();
        }

        foreach (self::TEAMS as [$name, $dept, $members, $leads]) {
            if (Team::where('name', $name)->exists()) {
                continue;
            }
            $team = Team::create([
                'name' => $name,
                'department_id' => Department::firstOrCreate(['name' => $dept])->id,
                'is_locked' => $name === Team::LOCKED,
            ]);
            foreach ($members as $m) {
                $u = $users->get($m);
                if ($u && ! TeamMember::where('user_id', $u->id)->exists()) {   // one group per person
                    TeamMember::create(['team_id' => $team->id, 'user_id' => $u->id, 'is_lead' => in_array($m, $leads, true)]);
                }
            }
        }
    }
}
