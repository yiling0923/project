<?php

/*
 * PMS settings. Menu copied from the mock (NAV in js/data.js): [group, [[page, lucide icon, label]]].
 * Phase 0 builds only "mytasks". Other pages show a "built in a later phase" card.
 */
return [
    'company' => ['name' => 'LN Worldwide', 'sub' => 'Project management', 'logo' => 'LN'],
    // Global Settings › General › Timezone starts here on a new install (user 2026-12-01: Singapore)
    'default_timezone' => env('APP_TIMEZONE', 'Asia/Singapore'),

    'nav' => [
        ['Overview', [['overview', 'layout-dashboard', 'Overview']]],
        ['Work', [['work', 'folder-kanban', 'Projects & Campaigns'], ['mytasks', 'list-todo', 'My tasks'], ['time', 'timer', 'Time report'], ['clients', 'building-2', 'Clients']]],
        ['Company', [['templates', 'copy', 'Templates']]],
        ['People', [['employees', 'users', 'Employees'], ['teams', 'users-round', 'Teams'], ['orgchart', 'network', 'Organization Chart']]],
        // Meridian mockup (user 2026-11-24)
        ['Organization', [['departments', 'building', 'Departments'], ['designations', 'layers', 'Designations']]],
        ['System', [['access', 'shield-check', 'Access Roles'], ['audit', 'scroll-text', 'Audit log'], ['settings', 'sliders-horizontal', 'Global Settings']]],
    ],

    // Client accounts see only this menu. 2026-11-23: Meridian mockup's client menu instead of the PM mock's
    // "Requirements forms" (docs/ui-standards.md #20). Every client page lives under /portal and needs permission "portal"
    // (4th item = the permission to check, when it is not the page key).
    'client_nav' => [
        ['Overview', [['portal', 'layout-dashboard', 'Dashboard']]],
        ['Work', [['cwork', 'folder-kanban', 'Campaigns', 'portal']]],   // clients have no projects (user 2026-11-25)
    ],

    // Pages that already exist (page key => route name)
    'built' => ['overview' => 'overview', 'work' => 'work', 'mytasks' => 'my-tasks', 'time' => 'time-report', 'clients' => 'clients', 'templates' => 'templates', 'portal' => 'portal', 'cwork' => 'client.work', 'settings' => 'global-settings', 'employees' => 'employees',
        'teams' => 'teams', 'orgchart' => 'org-chart', 'audit' => 'audit-log', 'access' => 'access-roles',
        'departments' => 'departments', 'designations' => 'designations'],

    /*
     * Teams and Organization Chart (mock js/org.js DEPT_C and js/data.js ORG order).
     * Departments that are not "real" departments there: the System Admin's, C-Level / GM (mock "Management") and external partners.
     * C-Level and General Manager use the mock's "Management" colour. Departments not listed come last, in database order, in grey.
     */
    'dept_colors' => ['C-Level' => '#0B3B3B', 'General Manager' => '#0B3B3B', 'General' => '#5B6CB8', 'Back End' => '#0B5D5E', 'WordPress' => '#21759B', 'Front End' => '#C2547A', 'Mobile' => '#D9773A',
        'Product Team' => '#7A5CC2', 'Admin' => '#6B7A3A', 'Customer Service' => '#B9452B', 'System' => '#3E7CB1'],
    'not_org_departments' => ['Developer team', 'C-Level', 'General Manager', 'External partner'],

    /*
     * Access Roles (mock js/data.js ROLES / ACCESS and js/seed.js PERMS / PERM_LEVELS, owner 19–20/11/2026).
     * Page access lives in permission_role (changed on the Access Roles page); these are the defaults for "Reset to default".
     * Action levels live in system_settings "action_permissions" ({action: {role: level}}, only the changes); these are the defaults.
     * Levels: 0 = Off, 1 = On / All, 'dept' = Own department, 'own' = Only their own. System Admin always has everything.
     */
    'role_info' => [
        'sysadmin' => 'Everything, including project work; cannot be changed.',
        'ceo' => 'Company-wide view and edit.',
        'gm' => 'Same rights as C-Level.',
        'prod' => 'Opens and runs projects and campaigns.',
        'head' => 'Own department: people, groups, work.',
        'partner' => 'External designers. Only their own work.',
        'staff' => 'Their own tasks and brand tasks.',
        'client' => 'Signs in to see only the requirements forms shared with them.',
    ],
    'always_pages' => ['overview'],
    // Live sync (user 2026-11-25): how often each open page asks "anything new?". 1 = every second (the user's choice);
    // each ask is one tiny query, but every open page asks: raise it (e.g. 3 or 5) if the server gets busy.
    'sync_seconds' => 1,

    // Behind Cloudflare / a proxy (staging 2026-12-01): "cloudflare", "*", or a comma list of proxy IPs / ranges. Empty = none (local).
    // See AppServiceProvider::configureProxies().
    'trusted_proxies' => env('TRUSTED_PROXIES', ''),

    // Global Settings › Deployment (2026-12-01): scripts/deploy.sh (cron) writes here; the tab only reads it.
    'deploy' => [
        'log_dir' => env('DEPLOY_LOG_DIR', storage_path('logs/deploy')),
        'branch' => env('DEPLOY_BRANCH', 'dev-staging'),
        'every_minutes' => (int) env('DEPLOY_EVERY_MINUTES', 15),
    ],
    'page_defaults' => [
        'ceo' => ['overview', 'work', 'mytasks', 'time', 'clients', 'templates', 'employees', 'teams', 'orgchart', 'audit', 'departments', 'designations'],
        'gm' => ['overview', 'work', 'mytasks', 'time', 'clients', 'templates', 'employees', 'teams', 'orgchart', 'audit', 'departments', 'designations'],
        'prod' => ['overview', 'work', 'mytasks', 'time', 'clients', 'templates', 'teams', 'orgchart'],
        'head' => ['overview', 'work', 'mytasks', 'time', 'clients', 'templates', 'employees', 'teams', 'orgchart'],
        'partner' => ['overview', 'work', 'mytasks'],
        'staff' => ['overview', 'work', 'mytasks', 'time', 'teams', 'orgchart'],
    ],
    // [key, group, label, kind, defaults]
    'perms' => [
        // CEO / GM can look at Departments and Designations; System Admin changes them (user 2026-11-24; System maintainer taken away again)
        ['org', 'Organization', 'Edit departments and designations', 'onoff', []],
        ['teams', 'Organization', 'Manage groups and team leads', 'dept', ['ceo' => 1, 'gm' => 1, 'head' => 'dept']],
        ['tpl', 'Company', 'Manage templates', 'onoff', ['ceo' => 1, 'gm' => 1, 'prod' => 1]],
        ['emp', 'People', 'Add and edit employees', 'dept', ['ceo' => 1, 'gm' => 1, 'head' => 'dept']],
        ['import', 'People', 'Import employees (CSV)', 'onoff', ['ceo' => 1, 'gm' => 1]],
        ['accounts', 'People', 'Switch accounts on / off and reset passwords', 'onoff', ['ceo' => 1, 'gm' => 1]],
        ['time', 'Work', 'See the time report', 'time', ['ceo' => 1, 'gm' => 1, 'prod' => 'own', 'head' => 'dept', 'partner' => 'own', 'staff' => 'own']],
        ['open', 'Work', 'Open projects and campaigns', 'onoff', ['ceo' => 1, 'gm' => 1, 'prod' => 1, 'partner' => 1]],
        ['seeall', 'Work', 'See all projects and campaigns', 'see', ['ceo' => 1, 'gm' => 1, 'prod' => 1, 'partner' => 1, 'head' => 'dept', 'staff' => 'own']],
        ['editwork', 'Work', 'Edit, hold and archive any project or campaign', 'onoff', ['ceo' => 1, 'gm' => 1, 'prod' => 1]],
        ['links', 'Work', 'Edit project links', 'onoff', ['ceo' => 1, 'gm' => 1]],
        ['assign', 'Work', 'Assign people on any project or campaign', 'onoff', ['ceo' => 1, 'gm' => 1]],
        ['plan', 'Work', 'Plan milestones and tasks on any project', 'dept', ['ceo' => 1, 'gm' => 1, 'head' => 'dept']],
        ['delwork', 'Work', 'Delete archived work', 'dept', ['ceo' => 1, 'gm' => 1, 'head' => 'dept']],
        ['clients', 'Work', 'Manage clients, brands and client PICs', 'onoff', ['ceo' => 1, 'gm' => 1, 'prod' => 1, 'head' => 1]],
        ['delclients', 'Work', 'Delete clients and client PICs', 'onoff', ['ceo' => 1, 'gm' => 1, 'head' => 1]],
    ],
    /*
     * What client accounts can do, shown in the Access Roles "Actions" table in its own Client column
     * (not in the PM mock; same row as the Meridian mockup, user 2026-11-23). [key, group, label]
     * Built in and locked "On": to stop one client, set it Inactive on the Clients page.
     */
    'client_perms' => [
        ['portal', 'Client', 'See own brands, test and update requirements'],
    ],
    'perm_levels' => [
        'onoff' => [[0, 'Off'], [1, 'On']],
        'dept' => [[0, 'Off'], ['dept', 'Own department'], [1, 'All']],
        'time' => [['own', 'Own time'], ['dept', 'Own department'], [1, 'Everyone']],
        'see' => [['own', 'Only their own'], ['dept', 'Own department'], [1, 'All']],
    ],

    // Task form choices (mock js/tasks.js)
    'rework_reasons' => ['Items missing', 'Does not match the requirement', 'Bugs found', 'Quality not good enough', 'Other (explain below)'],
    'ext_reasons' => [ 'Dependency late / incomplete', 'Technical issue', 'Underestimated effort', 'Leave / sick', 'Client / external'],
    // Report blocked work (staff, mock BLOCK_REASONS)
    // 🚩 Flag › Cause (user 2026-11-25: one list for everyone; Record delay is gone — "Late handover" and "Scope change" stay out;
    // old delay records and flags keep their text)
    'flag_causes' => ['Waiting for the client', 'Waiting for another team', 'Waiting for a decision or approval', 'Incomplete or wrong work',
        'Access or environment problem', 'Technical problem', 'Other'],
];
