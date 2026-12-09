<?php

namespace App\Support;

/**
 * Audit log in everyday words (user 2026-12-01): one sentence per entry that says who did what, to what, and what it
 * means for people, so anyone (not only developers) understands what happened. Shown under each row, at the top of the
 * detail drawer and in the CSV export. The original action and details stay as they were.
 *
 * Entry: ['action', 'item', 'detail', 'result', 'who', 'type'] (see AuditLogPage::entries()).
 */
class AuditStory
{
    public static function tell(array $e): string
    {
        $action = (string) ($e['action'] ?? '');
        $who = ($e['who'] ?? 'Visitor') === 'Visitor' ? 'Someone who was not signed in' : (string) $e['who'];
        $item = trim((string) ($e['item'] ?? ''));
        $d = trim((string) ($e['detail'] ?? ''));
        $failed = ($e['result'] ?? 'Success') === 'Failed';
        $what = self::subject($item);
        $changes = self::changes($d);
        $with = $changes !== '' ? ": {$changes}." : '.';

        if ($action === 'Sign-in') {
            if ($failed) {
                $s = 'Someone tried to sign in as "'.$item.'" but it did not work'.($d !== '' ? ': '.self::lc($d) : '').'.';
                if (str_contains($d, 'switched off after')) {
                    $s .= ' The account is now switched off until a System Admin switches it back on.';
                } elseif (str_contains($d, 'Account is locked')) {
                    $s .= ' The account was already switched off.';
                } elseif (str_contains($d, 'Unknown username')) {
                    $s .= ' No account has that username.';
                }

                return $s;
            }

            return str_contains($d, 'Remember me')
                ? "{$who} was signed in again automatically, on a device where they had ticked Remember me."
                : "{$who} signed in.";
        }
        if ($action === 'Sign-out') {
            return "{$who} signed out.";
        }
        if ($failed) {
            return match ($action) {
                'Password change' => "{$who} tried to change their password, but nothing was changed".($d !== '' ? ': '.self::lc($d) : '').'.',
                default => "{$who} tried to do \"".self::lc($action).'" on '.$what.', but it did not work'.($d !== '' ? ': '.self::lc($d) : '').'. Nothing was changed.',
            };
        }

        $s = match ($action) {
            // System
            'Settings changed' => match ($item) {
                'Timezone' => "{$who} changed the timezone{$with} Every date and time in the system now shows in the new timezone.",
                'Two-factor authentication' => "{$who} turned two-factor sign-in ".(str_ends_with($d, 'on') ? 'on. People in the chosen roles must set up an authenticator app at their next sign-in.' : 'off. Nobody is asked for an authenticator code any more.'),
                'Must use 2FA' => "{$who} changed which roles must use two-factor sign-in{$with}",
                'Session timeout' => "{$who} changed how long people stay signed in without activity{$with}",
                'Password length' => "{$who} changed the shortest password allowed{$with} It applies the next time someone chooses a password.",
                'Wrong passwords allowed' => "{$who} changed how many wrong passwords are allowed before an account is switched off{$with}",
                'Company details' => "{$who} changed the company details{$with}",
                'Employee numbers' => "{$who} changed how new employee numbers are made{$with} Existing numbers stay the same.",
                default => "{$who} changed a system setting (".($item ?: 'unnamed').")".$with,
            },
            'Page access changed' => "{$who} changed which pages the {$item} role can open{$with}",
            'Page access reset' => "{$who} put the pages the {$item} role can open back to the default.",
            'Action permission changed' => "{$who} changed what the {$item} role is allowed to do{$with}",
            'Action permissions reset' => "{$who} put what the {$item} role is allowed to do back to the default.",
            'Access role changed' => "{$who} changed the access role of {$item}{$with} This changes which pages they can open.",

            // People
            'Employee added' => "{$who} added a new employee, {$item}.",
            'Employee updated' => "{$who} changed the details of {$item}{$with}",
            'Employees imported' => "{$who} imported employees from a file".($d !== '' ? " ({$d})" : '').'.',
            'Account switched off' => "{$who} switched off the account of {$item}. They can no longer sign in.",
            'Account switched on' => "{$who} switched the account of {$item} back on. They can sign in again.",
            'Password reset' => "{$who} gave {$item} a temporary password. They must choose their own at their next sign-in.",
            'Password changed' => "{$who} changed their own password. Every other device they were signed in on was signed out.",
            'Username changed' => "{$who} changed a username{$with} The person must use the new username to sign in.",
            'Department added' => "{$who} added the department {$item}.",
            'Department updated' => "{$who} changed the department {$item}{$with}",
            'Department moved' => "{$who} moved the department {$item} in the list ({$d}). Departments now show in this order everywhere.",
            'Department deleted' => "{$who} deleted the department {$item}.",
            'Designation renamed' => "{$who} renamed a designation{$with}",
            'Designation added' => "{$who} added the designation {$item} to the career ladder ({$d}).",
            'Designation updated' => "{$who} changed the designation {$item}{$with} This changes what people with it may do.",
            'Designation moved' => "{$who} moved the designation {$item} on the career ladder ({$d}).",
            'Designation deleted' => "{$who} deleted the designation {$item} (nobody had it).",
            'Group deleted' => "{$who} deleted the group {$item}.",
            'Team lead added' => "{$who} made someone a team lead of {$item}{$with}",
            'Team lead removed' => "{$who} removed a team lead from {$item}{$with}",
            'Removed from group' => "{$who} removed someone from the group {$item}{$with}",

            // Clients
            'Client added' => "{$who} added a new client, {$item}.",
            'Client edited' => "{$who} changed the details of the client {$item}{$with}",
            'Client deleted' => "{$who} deleted the client {$item}. Their people can no longer sign in.",
            'Brand added' => "{$who} added a brand to {$what}{$with}",
            'Brand edited' => "{$who} changed a brand of {$what}{$with}",
            'Brand removed' => "{$who} removed a brand from {$what}{$with}",
            'Domains updated' => "{$who} changed the website addresses of {$what}{$with}",
            'PIC added' => "{$who} added a contact person for {$what}{$with}",
            'PIC edited' => "{$who} changed a contact person of {$what}{$with}",
            'PIC removed' => "{$who} removed a contact person from {$what}{$with}",
            'Sign-in switched off' => "{$who} stopped {$item} from signing in to the client portal.",

            // Work
            'Created' => "{$who} created {$what}{$with}",
            'Started' => "{$who} started {$what}{$with}",
            'Confirmed' => "{$who} confirmed their part in {$what}{$with}",
            'Archived' => "{$who} moved {$what} to the Archive".($d !== '' ? '. Reason: '.$d : '').'. It can be restored later.',
            'Restored from the Archive' => "{$who} brought {$what} back from the Archive.",
            'Deleted permanently' => "{$who} permanently deleted {$what}. This cannot be undone.",
            'Stage moved', 'Stage changed' => "{$what} moved to the next stage{$with}",
            'Stage finished early' => "{$who} finished a stage of {$what} early{$with}",
            'Dates brought forward' => "{$who} moved the dates of {$what} earlier{$with}",
            'Task added' => "{$who} added a task to {$what}{$with}",
            'Brand task added' => "{$who} added a brand task to {$what}{$with}",
            'Milestone added' => "{$who} added a milestone to {$what}{$with}",
            'Members updated', 'People & roles updated' => "{$who} changed who works on {$what}{$with}",
            'Template applied' => "{$who} used a template to set up {$what}{$with}",
            'Prerequisite added' => "{$who} added something the client must provide for {$what}{$with}",
            'Prerequisite removed' => "{$who} removed something the client had to provide for {$what}{$with}",
            'Attached to prerequisite' => "A file was attached to {$what}{$with}",
            'Requirements updated' => "The requirements of {$what} were updated{$with}",
            'Feature added' => "{$who} added a feature to {$what}{$with}",
            'Feature renamed' => "{$who} renamed a feature{$with}",
            'Feature archived' => "{$who} archived a feature{$with}",
            'Feature restored' => "{$who} restored a feature{$with}",
            'Template added', 'Template created' => "{$who} created the template {$item}.",
            'Template edited' => "{$who} changed the template {$item}{$with}",
            'Template renamed' => "{$who} renamed a template{$with}",
            'Template archived' => "{$who} archived the template {$item}. It is no longer offered for new work.",
            'Template restored' => "{$who} restored the template {$item}.",

            // Data (Global Settings › Data)
            'Export all data' => "{$who} downloaded all the organisation data as a file ($d). The file has password hashes, so it must be kept private.",
            'Data imported' => "{$who} imported organisation data from a file. $d.",
            'Sample imported' => "{$who} imported sample data. $d.",
            default => null,
        };
        if ($s !== null) {
            return $s;
        }
        if (str_starts_with($action, 'Export')) {
            return "{$who} downloaded the ".self::lc(trim(substr($action, 6))).' as a file'.($d !== '' ? " ({$d})" : '').'. Downloads are always logged.';
        }

        return "{$who}: ".self::lc($action).($item !== '' ? " on {$what}" : '').$with;
    }

    /** "Project: Booking" → the project "Booking" */
    private static function subject(string $item): string
    {
        if (preg_match('/^(Project|Campaign|Template|Client): (.+)$/u', $item, $m)) {
            return 'the '.strtolower($m[1]).' "'.$m[2].'"';
        }

        return $item !== '' ? $item : 'an item';
    }

    /** "Session timeout: 30 min → 60 min; X: a → b" → "Session timeout from 30 min to 60 min; X from a to b" */
    private static function changes(string $d): string
    {
        if ($d === '') {
            return '';
        }

        return collect(explode('; ', $d))->filter()->map(function ($p) {
            if (preg_match('/^(.*?): (.*) → (.*)$/u', $p, $m)) {
                return "{$m[1]} from {$m[2]} to {$m[3]}";
            }

            return str_replace(' → ', ' to ', $p);
        })->implode('; ');
    }

    private static function lc(string $s): string
    {
        return $s === '' ? '' : mb_strtolower(mb_substr($s, 0, 1)).mb_substr($s, 1);
    }
}
