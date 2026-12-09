<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Reads what scripts/deploy.sh (cron auto-deploy, 2026-12-01) writes to storage/logs/deploy/:
 *   history.jsonl   one line per deploy run (newest last)
 *   last-check.json the latest cron check (every run, also when nothing changed)
 *   <id>.log        full output of one run
 * Read only: the page never runs git or the deploy itself.
 */
class DeployLog
{
    public function __construct(private ?string $dir = null)
    {
        $this->dir ??= (string) config('pms.deploy.log_dir');
    }

    /** All runs, newest first. */
    public function history(): Collection
    {
        $file = $this->dir.'/history.jsonl';
        if (! is_file($file)) {
            return collect();
        }

        return collect(file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES))
            ->map(fn ($line) => json_decode($line, true))
            ->filter(fn ($r) => is_array($r) && ! empty($r['id']))
            ->map(fn (array $r) => $r + ['commits' => [], 'steps' => [], 'warning' => '', 'failed_step' => '', 'rolled_back' => false, 'forced' => false])
            ->reverse()
            ->values();
    }

    public function run(string $id): ?array
    {
        return $this->history()->firstWhere('id', $id);
    }

    public function lastCheck(): ?array
    {
        $file = $this->dir.'/last-check.json';
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        return is_array($data) ? $data : null;
    }

    /** Full output of one run (only names the script writes: 20261201-031500.log). Last 300 KB, colour codes removed. */
    public function output(string $log): ?string
    {
        if (! preg_match('/^\d{8}-\d{6}\.log$/', $log) || ! is_file($file = $this->dir.'/'.$log)) {
            return null;
        }
        $size = filesize($file);
        $max = 300 * 1024;
        $text = $size > $max ? "… (only the last 300 KB)\n".file_get_contents($file, false, null, $size - $max) : file_get_contents($file);

        return preg_replace('/\e\[[0-9;?]*[A-Za-z]/', '', (string) $text);
    }

    /**
     * The code that is live now: branch + commit from .git (no shell needed), and its message when a deploy run knows it.
     *
     * @return array{branch: ?string, hash: ?string, short: ?string, subject: ?string, date: ?string}
     */
    public function current(): array
    {
        [$branch, $hash] = $this->gitHead(base_path('.git'));
        $subject = $date = null;
        foreach ($this->history() as $r) {
            foreach ($r['commits'] as $c) {
                if (($c['hash'] ?? '') === $hash) {
                    [$subject, $date] = [$c['subject'] ?? null, $c['date'] ?? null];
                    break 2;
                }
            }
        }

        return ['branch' => $branch, 'hash' => $hash, 'short' => $hash ? substr($hash, 0, 7) : null, 'subject' => $subject, 'date' => $date];
    }

    /** Is cron still checking? false when the last check is older than two intervals (+5 min). null = never ran. */
    public function cronHealthy(): ?bool
    {
        $at = $this->lastCheck()['checked_at'] ?? null;
        if (! $at) {
            return null;
        }
        $every = max(1, (int) config('pms.deploy.every_minutes', 15));

        return Carbon::parse($at)->greaterThan(now()->subMinutes($every * 2 + 5));
    }

    /** @return array{0: ?string, 1: ?string} [branch, commit hash] */
    private function gitHead(string $git): array
    {
        $head = is_file("$git/HEAD") ? trim((string) file_get_contents("$git/HEAD")) : '';
        if ($head === '') {
            return [null, null];
        }
        if (! str_starts_with($head, 'ref: ')) {
            return [null, preg_match('/^[0-9a-f]{40}$/', $head) ? $head : null];   // detached
        }
        $ref = substr($head, 5);
        $branch = str_starts_with($ref, 'refs/heads/') ? substr($ref, 11) : $ref;
        if (is_file("$git/$ref")) {
            return [$branch, trim((string) file_get_contents("$git/$ref"))];
        }
        foreach (is_file("$git/packed-refs") ? file("$git/packed-refs", FILE_IGNORE_NEW_LINES) : [] as $line) {
            if (str_ends_with($line, ' '.$ref)) {
                return [$branch, substr($line, 0, 40)];
            }
        }

        return [$branch, null];
    }
}
