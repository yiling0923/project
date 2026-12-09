<?php

namespace App\Support;

use App\Models\Designation;
use App\Models\Employee;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Shared rules for People (mock js/people.js and js/profile.js helpers):
 * employee numbers from Global Settings, usernames, temporary passwords, reporting loops, the role a new person gets.
 */
class People
{
    public const USERNAME_RE = '/^[a-z0-9]+(\.[a-z0-9]+)*$/';

    /* ---------- employee numbers (Global Settings › Employee numbers) ---------- */

    public static function numberSettings(): array
    {
        return SystemSetting::get('employee_number', ['pattern' => 'LN-{seq}', 'digits' => 4, 'next' => 1]);
    }

    public static function formatNumber(int $n, ?array $c = null): string
    {
        $c ??= self::numberSettings();

        return str_replace('{seq}', str_pad((string) $n, (int) $c['digits'], '0', STR_PAD_LEFT), $c['pattern']);
    }

    public static function numberRegex(?array $c = null): string
    {
        $c ??= self::numberSettings();

        return '/^'.implode('\d{'.(int) $c['digits'].'}', array_map(fn ($p) => preg_quote($p, '/'), explode('{seq}', $c['pattern']))).'$/';
    }

    /** The next number nobody has yet (mock nextEmpNo). */
    public static function nextNumber(): string
    {
        $c = self::numberSettings();
        $used = Employee::pluck('staff_no')->filter()->flip();
        for ($n = max(1, (int) $c['next']); $used->has(self::formatNumber($n, $c)); $n++);

        return self::formatNumber($n, $c);
    }

    /** After a number in the pattern is used, the counter moves past it (mock: empNo.next = max(next, seq + 1)). */
    public static function advanceNumber(string $no, ?User $by = null): void
    {
        $c = self::numberSettings();
        if (preg_match(self::numberRegex($c), $no) && preg_match_all('/\d+/', $no, $m)) {
            $seq = (int) end($m[0]);
            if ($seq + 1 > (int) $c['next']) {
                SystemSetting::put('employee_number', array_merge($c, ['next' => $seq + 1]), $by);
            }
        }
    }

    /* ---------- usernames ---------- */

    public static function slugName(string $name): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', '.', mb_strtolower(trim(preg_replace('/\(.*?\)/', '', $name)))), '.');
    }

    /** A free username made from the name: jeff.yeoh, jeff.yeoh2 … (mock freeUsername). */
    public static function freeUsername(string $name, array $alsoTaken = []): string
    {
        $base = self::slugName($name) ?: 'user';
        $taken = User::pluck('username')->map(fn ($u) => mb_strtolower($u))->merge($alsoTaken)->flip();
        for ($u = $base, $i = 2; $taken->has($u); $u = $base.$i++);

        return $u;
    }

    /* ---------- passwords ---------- */

    /** A temporary password that meets the password rule (upper, lower, number, symbol; 14 characters). */
    /** A 6-digit PIN for a client PIC: not all the same digit and not a run like 123456 / 654321. */
    public static function tempPin(): string
    {
        do {
            $pin = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (preg_match('/^(\d)\1{5}$/', $pin) || str_contains('0123456789', $pin) || str_contains('9876543210', $pin));

        return $pin;
    }

    public static function tempPassword(): string
    {
        do {
            $pw = Str::password(14, true, true, true, false);
        } while (Validator::make(['p' => $pw], ['p' => [Password::min(8)->mixedCase()->numbers()->symbols()]])->fails());

        return $pw;
    }

    /* ---------- reporting lines ---------- */

    /** True if making $userId report to $superiorId would make a loop (mock wouldLoop). */
    public static function wouldLoop(?int $userId, ?int $superiorId, array $pending = []): bool
    {
        $reports = Employee::pluck('reports_to_id', 'user_id')->all();
        foreach ($pending as $u => $s) {
            $reports[$u] = $s;
        }
        for ($x = $superiorId, $i = 0; $x && $i < 500; $x = $reports[$x] ?? null, $i++) {
            if ($x === $userId) {
                return true;
            }
        }

        return false;
    }

    /* ---------- email ---------- */

    /** Same pattern the forms check while you type (resources/views/components/email-check.blade.php). */
    public const EMAIL_JS = '^[^\\s@]+@[^\\s@]+\\.[A-Za-z]{2,}$';

    /**
     * A real-looking email (user 2026-11-24): PHP's email check, at most 255 characters, and a domain ending in at least
     * two letters (so "dax@ln.t" or "dax@ln" are refused; "dax@ln.test", "a@b.com.my" are fine).
     */
    public static function isEmail(string $email): bool
    {
        return $email !== '' && mb_strlen($email) <= 255 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false
            && preg_match('/@[^@]+\.[A-Za-z]{2,}$/', $email) === 1;
    }

    /* ---------- names ---------- */

    /**
     * Full name with every word starting with a capital (user 2026-11-24): "low chon wai" → "Low Chon Wai".
     * Only first letters change, so "KY", "McDonald" and "Kai Seng (KS)" stay as typed. Also after - ' ( and spaces.
     */
    public static function titleName(string $name): string
    {
        $name = preg_replace('/\s+/u', ' ', trim($name));

        return preg_replace_callback('/(^|[\s\-\'(])(\p{Ll})/u', fn ($m) => $m[1].mb_strtoupper($m[2]), $name);
    }

    /* ---------- "Reports to" choices (user 2026-11-24) ---------- */

    /**
     * Who this person may report to:
     *  - a team lead (crown) → only the company-wide designations (CEO, GM by default);
     *  - anyone else → the crowned people of their department and those whose designation "can be reported to"
     *    (Head of Dept, Senior 2 / 1 by default); when the department has no crown, also the company-wide ones.
     * The switches are per designation in Organization › Designations (user 2026-12-01).
     * Never themselves. $keepId (their superior today) stays in the list even if it no longer fits.
     * @param  Collection<int, User>  $staff  Org::staff() (with employee + teamMember)
     * @return Collection<int, User>
     */
    public static function reportOptions(\Illuminate\Support\Collection $staff, ?int $userId, ?int $deptId, bool $isLead, ?int $keepId = null): \Illuminate\Support\Collection
    {
        $top = fn (User $x) => (bool) Designation::of($x->employee?->level)?->company_wide;
        $sameDept = $staff->filter(fn (User $x) => $deptId && $x->employee?->department_id === $deptId && $x->id !== $userId);
        $crowned = $sameDept->filter(fn (User $x) => (bool) $x->teamMember?->is_lead);

        $pick = $isLead
            ? $staff->filter($top)
            : $crowned->merge($sameDept->filter(fn (User $x) => (bool) Designation::of($x->employee?->level)?->reported_to))
                ->merge($crowned->isEmpty() ? $staff->filter($top) : collect());
        if ($keepId && ! $pick->contains('id', $keepId) && ($keep = $staff->firstWhere('id', $keepId))) {
            $pick->push($keep);
        }
        return $pick->reject(fn (User $x) => $x->id === $userId)->unique('id')
            ->sortBy(fn (User $x) => [$x->teamMember?->is_lead ? 0 : 1, Designation::order($x->employee?->level), $x->name])
            ->values();
    }

    /* ---------- the role a new employee gets (mock empRole) ---------- */

    public static function roleKeyFor(?string $level, ?string $department): string
    {
        // the designation can bring its own access role (CEO → CEO, GM → GM by default; Organization › Designations)
        if ($role = Designation::of($level)?->access_role) {
            return $role;
        }

        return match (true) {
            // Head of Dept is only a position now: the Team lead role comes with the crown (user 2026-11-24)
            $department === 'Product Team' => 'prod',
            default => 'staff',
        };
    }

    /**
     * Team lead = wears the crown in People › Teams (user 2026-11-24). Only Staff and Team lead roles follow the
     * crown; CEO, GM, Product Team, Partner, System Admin and clients keep their own role. Call after crowns change.
     * @param  array<int|string>  $userIds
     */
    public static function syncLeadRoles(array $userIds): void
    {
        $roles = \App\Models\Role::whereIn('key', ['head', 'staff'])->pluck('id', 'key');
        if ($roles->count() < 2) {
            return;
        }
        $ids = array_values(array_unique(array_map('intval', $userIds)));
        foreach (User::with('role', 'teamMember')->whereIn('id', $ids)->get() as $u) {
            $key = $u->role?->key;
            if (! in_array($key, ['staff', 'head'], true)) {
                continue;
            }
            $want = $u->teamMember?->is_lead ? 'head' : 'staff';
            if ($key !== $want) {
                $u->forceFill(['role_id' => $roles[$want]])->save();
                \App\Models\AuditLog::record('Access role changed', $u->name, ($want === 'head' ? 'Staff → Team lead' : 'Team lead → Staff').' (team lead crown)');
            }
        }
    }
}
