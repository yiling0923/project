<?php

/*
 * Writes the auto-deploy records that Global Settings › Deployment shows (called by scripts/deploy.sh).
 * Plain PHP on purpose: it must still work when the new code or vendor/ is broken.
 *
 *   php deploy-record.php <log dir> check key=value ...   → last-check.json (replaced every run)
 *   php deploy-record.php <log dir> run   key=value ...   → one line added to history.jsonl
 *                                          commits_file=…  (git log lines: hash \x1f short \x1f subject \x1f author \x1f date)
 */

[$dir, $kind] = [$argv[1] ?? '', $argv[2] ?? ''];
if ($dir === '' || ! in_array($kind, ['check', 'run'], true)) {
    fwrite(STDERR, "usage: php deploy-record.php <log dir> check|run key=value ...\n");
    exit(2);
}
is_dir($dir) || mkdir($dir, 0775, true);

$data = [];
foreach (array_slice($argv, 3) as $arg) {
    [$k, $v] = array_pad(explode('=', $arg, 2), 2, '');
    $data[$k] = $v;
}

if ($kind === 'check') {
    $data['message'] = mb_substr(trim($data['message'] ?? ''), 0, 2000);
    file_put_contents("$dir/last-check.json", json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);
    exit(0);
}

$commits = [];
$file = $data['commits_file'] ?? '';
unset($data['commits_file']);
if ($file !== '' && is_file($file)) {
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $p = explode("\x1f", $line);
        if (count($p) >= 5) {
            $commits[] = ['hash' => $p[0], 'short' => $p[1], 'subject' => $p[2], 'author' => $p[3], 'date' => $p[4]];
        }
    }
}

$steps = [];
foreach (array_filter(explode(',', $data['steps'] ?? '')) as $s) {
    [$name, $result] = array_pad(explode(':', $s, 2), 2, '');
    $steps[$name] = $result;
}

$row = [
    'id' => $data['id'] ?? date('Ymd-His'),
    'started_at' => $data['started_at'] ?? null,
    'finished_at' => $data['finished_at'] ?? null,
    'duration' => (int) ($data['duration'] ?? 0),
    'branch' => $data['branch'] ?? '',
    'from' => $data['from'] ?? '',
    'to' => $data['to'] ?? '',
    'live' => $data['live'] ?? '',
    'status' => $data['status'] ?? 'unknown',
    'failed_step' => $data['failed_step'] ?? '',
    'rolled_back' => ($data['rolled_back'] ?? '0') === '1',
    'forced' => ($data['forced'] ?? '0') === '1',
    'warning' => $data['warning'] ?? '',
    'files_changed' => (int) ($data['files_changed'] ?? 0),
    'steps' => $steps,
    'commits' => $commits,
    'log' => basename($data['log'] ?? ''),
];

file_put_contents("$dir/history.jsonl", json_encode($row, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n", FILE_APPEND | LOCK_EX);
