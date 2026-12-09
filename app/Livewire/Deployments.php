<?php

namespace App\Livewire;

use App\Support\DeployLog;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Global Settings › Deployment tab (2026-12-01): the git version that is live, when cron last checked GitHub,
 * and every auto-deploy run (scripts/deploy.sh) with its commits, steps and full output.
 * Read only. Same access as Global Settings (permission "settings": System Admin by default).
 */
class Deployments extends Component
{
    public const STATUS = [
        'success' => ['Deployed', 'c-green', 'circle-check'],
        'warning' => ['Deployed with a warning', 'c-amber', 'triangle-alert'],
        'failed' => ['Failed', 'c-red', 'circle-x'],
    ];

    public const STEPS = ['git' => 'Update code', 'composer' => 'PHP packages', 'build' => 'Front-end build', 'migrate' => 'Database', 'optimize' => 'Cache'];

    public const STEP_RESULT = [
        'ok' => ['Done', 'c-green'], 'skipped' => ['Not needed', 'c-gray'], 'no_node' => ['No Node.js', 'c-amber'], 'failed' => ['Failed', 'c-red'],
    ];

    /** Short line for the list, in everyday words (user 2026-12-01). */
    public static function headline(array $r): string
    {
        $n = count($r['commits'] ?? []);
        $changes = $n === 1 ? '1 change' : "{$n} changes";
        $steps = $r['steps'] ?? [];
        $extra = array_filter([
            ($steps['migrate'] ?? '') === 'ok' ? 'database updated' : null,
            ($steps['build'] ?? '') === 'ok' ? 'screens rebuilt' : null,
        ]);

        return match ($r['status'] ?? '') {
            'failed' => 'Stopped at "'.(self::STEPS[$r['failed_step'] ?? ''] ?? 'an unknown step').'"'.(($r['rolled_back'] ?? false) ? ' · went back to the previous version' : ' · could not go back by itself'),
            'warning' => "Updated with {$changes} · needs a look",
            default => ($n ? "Updated with {$changes}" : 'Same version run again').($extra ? ' · '.implode(' · ', $extra) : ''),
        };
    }

    /** What happened, for people who do not read code (drawer "What happened"). */
    public static function story(array $r): string
    {
        $to = substr((string) ($r['to'] ?? ''), 0, 7);
        $from = substr((string) ($r['from'] ?? ''), 0, 7);
        $subjects = collect($r['commits'] ?? [])->pluck('subject')->filter();
        $list = $subjects->take(3)->map(fn ($s) => '"'.$s.'"')->implode(', ').($subjects->count() > 3 ? ' and '.($subjects->count() - 3).' more' : '');
        $steps = $r['steps'] ?? [];
        $s = ($r['forced'] ?? false) ? 'Someone ran the update again by hand. ' : '';

        if (($r['status'] ?? '') === 'failed') {
            $step = self::STEPS[$r['failed_step'] ?? ''] ?? 'an unknown step';
            $s .= "The update to version {$to} stopped at the \"{$step}\" step. ";
            $s .= ($r['rolled_back'] ?? false)
                ? "The server went back to the previous version ({$from}) by itself, so nothing changed for users. "
                : 'The server could not go back to the previous version by itself: open the site now and check that it works. ';
            $s .= 'It will not try this version again. A developer should read the output below, fix the problem and push a new version.';

            return $s;
        }

        $s .= $subjects->isEmpty() ? "The server ran version {$to} again." : "The server updated from {$from} to {$to} with ".($subjects->count() === 1 ? 'this change' : 'these changes').": {$list}.";
        $did = array_filter([
            ($steps['composer'] ?? '') === 'ok' ? 'installed new PHP packages' : null,
            ($steps['build'] ?? '') === 'ok' ? 'rebuilt the screens and styles' : null,
            ($steps['migrate'] ?? '') === 'ok' ? 'updated the database' : null,
        ]);
        if ($did) {
            $s .= ' It '.preg_replace('/, ([^,]+)$/', ' and $1', implode(', ', $did)).'.';
        }
        if (($steps['build'] ?? '') === 'no_node') {
            $s .= ' Node.js was not found on the server, so the screens were not rebuilt: if this version changed how pages look, a developer must run "npm run build" on the server.';
        }
        if (($r['status'] ?? '') === 'warning' && ($r['warning'] ?? '') !== '') {
            $s .= ' Warning: '.$r['warning'];
        }
        $dur = (int) ($r['duration'] ?? 0);
        $s .= ' It took '.($dur >= 60 ? intdiv($dur, 60).' min '.($dur % 60).' s' : "{$dur} seconds").'. The site was briefly in maintenance mode and is live again with the new version.';

        return $s;
    }

    /** Open run in the drawer (history id like 20261201-031500). */
    #[Locked]
    public ?string $open = null;

    private function log(): DeployLog
    {
        return app(DeployLog::class);
    }

    #[Computed]
    public function runs(): Collection
    {
        return $this->log()->history();
    }

    #[Computed]
    public function current(): array
    {
        return $this->log()->current();
    }

    #[Computed]
    public function check(): ?array
    {
        return $this->log()->lastCheck();
    }

    #[Computed]
    public function cronOk(): ?bool
    {
        return $this->log()->cronHealthy();
    }

    #[Computed]
    public function run(): ?array
    {
        return $this->open ? $this->log()->run($this->open) : null;
    }

    #[Computed]
    public function output(): ?string
    {
        return $this->run ? $this->log()->output((string) ($this->run['log'] ?? '')) : null;
    }

    public function view(string $id): void
    {
        $this->open = $id;
        unset($this->run, $this->output);
        if (! $this->run) {
            $this->open = null;
        }
    }

    public function closeModal(): void
    {
        $this->open = null;
    }

    /** When the page last read the deploy records (shown next to Refresh, so a click visibly does something). */
    public string $readAt = '';

    public function mount(): void
    {
        $this->readAt = now()->format('H:i:s');
    }

    /** Re-read the files (the page does not change by itself). */
    public function refresh(): void
    {
        unset($this->runs, $this->current, $this->check, $this->cronOk, $this->run, $this->output);
        $this->readAt = now()->format('H:i:s');
        $check = $this->check;
        $this->dispatch('toast', message: $check
            ? 'Checked again. Last server check: '.\Illuminate\Support\Carbon::parse($check['checked_at'] ?? 'now')->timezone(config('app.timezone'))->diffForHumans().'.'
            : 'Checked again. The server has not run the auto-deploy yet.', icon: 'check');
    }

    public function render()
    {
        return view('livewire.deployments');   // shown inside Global Settings › Deployment (/global-settings/deployments)
    }
}
