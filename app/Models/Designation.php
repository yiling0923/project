<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * One rung of the career ladder (Organization › Designations), user 2026-12-01: kept in the database, not in code.
 * employees.level holds the code. Each row carries its own rules (see the migration 2026_12_01_000004 for the columns);
 * code everywhere asks these helpers instead of naming codes like 'HEAD' or 'S2'.
 */
class Designation extends Model
{
    public const TRACKS = ['Entry' => '#9aa3b5', 'Individual Contributor' => '#0B5D5E', 'Management' => '#D9583B', 'Executive' => '#7c5cff'];

    protected $fillable = ['code', 'name', 'rank', 'track', 'color', 'can_lead', 'reported_to', 'company_wide', 'top_only', 'can_be_pic', 'escalate_days', 'access_role', 'project_news'];

    /** "Project news": bell news about every project and campaign */
    public const NEWS = ['' => 'None', 'completed' => 'Only when one is completed', 'all' => 'All: opened, declined, on hold, archived, restored, completed'];

    protected function casts(): array
    {
        return ['rank' => 'integer', 'can_lead' => 'boolean', 'reported_to' => 'boolean', 'company_wide' => 'boolean', 'top_only' => 'boolean',
            'can_be_pic' => 'boolean', 'escalate_days' => 'integer'];
    }

    /** The bar colour on the Career Ladder: its own colour, else the colour of its track. */
    public function barColor(): string
    {
        return $this->color ?: (self::TRACKS[$this->track] ?? '#9aa3b5');
    }

    /** White or dark text, whichever reads better on a colour. */
    public static function textOn(string $hex): string
    {
        $m = ltrim($hex, '#');
        [$r, $g, $b] = [hexdec(substr($m, 0, 2)), hexdec(substr($m, 2, 2)), hexdec(substr($m, 4, 2))];

        return (0.299 * $r + 0.587 * $g + 0.114 * $b) > 170 ? '#1f2433' : '#ffffff';
    }

    /** @var Collection<string, Designation>|null code => row, highest first (once per request) */
    private static ?Collection $ladder = null;

    protected static function booted(): void
    {
        static::saved(fn () => self::flush());
        static::deleted(fn () => self::flush());
    }

    public static function flush(): void
    {
        self::$ladder = null;
    }

    /** @return Collection<string, Designation> */
    public static function ladder(): Collection
    {
        if (self::$ladder === null) {
            try {
                self::$ladder = static::orderBy('rank')->orderBy('id')->get()->keyBy('code');
            } catch (\Throwable) {
                return collect();   // table not there yet (first install, before migrations)
            }
        }

        return self::$ladder;
    }

    public static function of(?string $code): ?self
    {
        return $code ? self::ladder()->get($code) : null;
    }

    /** code => name, highest first */
    public static function names(): array
    {
        return self::ladder()->map->name->all();
    }

    /** codes that have a rule switched on, e.g. Designation::codes('can_lead') */
    public static function codes(string $flag): array
    {
        return self::ladder()->filter(fn (self $d) => (bool) $d->{$flag})->keys()->all();
    }

    /** sort position (0 = highest); unknown codes last */
    public static function order(?string $code): int
    {
        $i = $code === null ? false : self::ladder()->keys()->search($code, true);

        return $i === false ? 999 : $i;
    }

    /** The smallest "escalate after" of any designation (items waiting that long turn red); 2 if none is set. */
    public static function firstEscalation(): int
    {
        return (int) (self::ladder()->pluck('escalate_days')->filter()->min() ?? 2);
    }

    public function employees()
    {
        return $this->hasMany(Employee::class, 'level', 'code');
    }
}
