# Inventory: PM-mock.html lines 6499–7407 (org.js, system.js, tour.js, import.js)

All lines 6499–7407 read. For context I also looked at PERMS / PERM_LEVELS / permLv / hasPerm (2473–2500), LV (1479), NAV (1438–1439), canImportEmp (6068) and wouldLoop (6213).

**Permission terms used below:**
- `can(page)` checks page access for the current role.
- `hasPerm(k)` is true when `permLv(k) === 1` (the "All"/"On" level).
- `permLv(k, role)` returns `0`, `'own'`, `'dept'` or `1`. System Admin always gets `1`. Saved overrides live in `DB().actPerms[k][role]`.
- Designation levels (LV, line 1479): CEO, General Manager (GM), Head of Dept (HEAD), Senior 2 (S2), Senior 1 (S1), Junior 2 (J2), Junior 1 (J1), Intern (IN). There is no "Junior 3".

---
## 1. Teams page (`#teams`, js/org.js 6499–6622)

**Header comment (6500–6504).** Who can change groups:
- System Admin, C-Level and GM can change every group.
- Head of Dept can change only groups in their own department.
- "Product Team" (Joe Ho + Ee Xin) is fixed, so it can never be edited or deleted. This is an owner rule.

**Constants and helpers**
- `DEPT_C` (6506): department colours for Management, General, System, Back End, WordPress, Front End, Mobile, Product Team, Admin and Customer Service. Fallback colour is `#5b6b86`.
- `groupOf(name)`: the one group a person is in. A person belongs to at most one group.
- `isLead(name)`: true if the person leads any group.
- `LOCKED_TEAM = 'Product Team'`. A group is locked when its name matches this.
- `canTeam(dept)` (6515) = `hasPerm('teams') || (permLv('teams')==='dept' && dept===myDept())`. The permission is "Manage groups and team leads" (kind `dept`). Defaults: ceo 1, gm 1, head `'dept'`, sysadmin always. Everyone else is 0.
- `canLead(name)` (6517): the person must exist and their level must not be IN, J1 or J2.
- Saving a group always does Store.save, then re-renders the page, then shows a toast.

**Page (6522–6528)**
- **Header button "New group"** (icon `plus`) opens `editTeam()`. It shows when `permLv('teams') !== 0`.
- Groups are sorted by department order (`deptList()`).
- Empty state: icon `users-round`, "No groups yet", "Add a group to put people together under a team lead."
- Footer note: team leads are optional (none, one or several). Interns and Junior 1–2 cannot be team leads. "Reports to" is set per person, so a member can report to any colleague, a team lead, the Head of Dept or the GM.

**Group card (6529–6542)**
- **Header:**
  - Icon in the department colour.
  - Name.
  - Subtitle: "{dept} · N member(s) · N team lead(s) / no team lead".
  - Locked group: grey chip "Fixed group" (icon `lock`), tooltip "Fixed: Joe Ho and Ee Xin".
  - Otherwise, if the user may manage it (`mg = canTeam(dept) && !locked`): two icon buttons, **Edit group** (`square-pen`) and **Delete group** (`trash-2`).
- **Member row:**
  - Avatar and name. Leads get a crown icon.
  - Second line: "{designation} · Reports to {reports or —}".
  - If `mg`, the row has these actions:
    - Crown toggle. For a current lead it is on, tooltip "Team lead · click to remove". For an eligible person, tooltip "Make {n} a team lead". For an ineligible person it is disabled, tooltip "Interns and Junior 1–2 cannot be team leads".
    - **Remove from this group** (`user-minus`).
  - If not `mg`, leads just show an amber chip "Team lead".
- Empty group: "No members yet."

**Actions**

| Action | Lines | Guard | Effect | Audit (action, item, detail) | Toast |
|---|---|---|---|---|---|
| Crown toggle `toggleLead` | 6543 | `canTeam && !locked` | Adds or removes the person in `t.leads`. If they are not eligible, shows toast "`{n} is {desig}: interns and juniors cannot be team leads`" | `Team lead added` / `Team lead removed`, `t.name`, `n` | "`{n}: now a team lead`" / "`no longer a team lead`" (icon crown) |
| Remove member `rmMember` | 6551 | same | confirmBox: title "Remove {n} from {group}?", body "They stay employed and keep their tasks. Only the group changes.", danger button "Remove". On OK, removes the person from both members and leads | `Removed from group`, group, n | "Removed from group" |
| Delete group `delTeam` | 6557 | same | confirmBox: title "Delete {name}?", body "Members stay employed; only the grouping is removed. This cannot be undone.", danger button "Delete" | `Group deleted`, name, "`N members`" | "Group deleted" |

**New / Edit group popup (`editTeam`, 6566–6598).** XL modal. Title is "New group" or "Edit {name}". Submit button "Save group" (check icon), plus Cancel.
- It does not open for a locked group, or when the user cannot manage the group's department.
- Fields:

| Field | Type | Required | Default | Notes |
|---|---|---|---|---|
| Group name | text | * | existing name / '' | Placeholder "e.g. FE Developer" |
| Department | select | * | existing dept. New group: "General" if `hasPerm('teams')`, otherwise myDept | Options: all departments except Management (full permission), or only own department. Changing it clears members, leads and reporting edits |
| Per-person table | rows | – | – | Columns: Employee, In group, Team lead, Reports to |

- The per-person table lists everyone in the chosen department, sorted by level and then name.
  - "Employee" shows the name and level. If the person is in another group it adds "· now in {other group}".
  - **In group** checkbox. Unticking also removes the lead flag.
  - **Team lead** checkbox. It is disabled for people who cannot lead, with tooltip "Interns and juniors cannot be team leads". Ticking it also ticks In group.
  - **Reports to** select:
    - First option is "— None —". Then all other employees, same department first, then by level.
    - Labels read "{name} · {level}" for the same department, or "{name} · {dept}" otherwise.
    - The default is the person's current `reports`.
  - Note under the table: "Someone already in another group moves to this one when you tick them."
  - If the department has nobody: "Nobody works in this department yet."
- Section heading: "Members, team leads and reporting · team leads are optional (Senior 1 and above)".

**saveTeam validation (6599–6622).** Errors show in `#f-err`, checked in this order:
1. The name is trimmed and repeated spaces collapsed. If empty: `Fill in "Group name".`
2. Name equals "product team" (case-insensitive): `Product Team is fixed and cannot be made again.`
3. Name is already used (case-insensitive): `There is already a group called {name}.`
4. `!canTeam(dept)`: `You can only change groups in your own department.`
5. Leads are filtered down to members. If a lead is not eligible: `{n} cannot be a team lead: interns and juniors do not qualify.`
6. A ticked member is currently in Product Team: `{n} is in Product Team, which is fixed.`
7. Reporting changes are applied one by one. If `wouldLoop(n, s)` is true, all changes are rolled back and the error is `{n} cannot report to {s}: that would make a loop.`

What saving changes:
- Writes `emp.reports` for each changed person.
- Removes moved members, and their lead flags, from their old group.
- Updates the group, or pushes a new one `{id:'T'+Date.now(), name, dept, members, leads}`.
- Audit: `Group updated` / `Group added`, item = name, detail = "`N members · leads: a, b|none[ · reporting changed for x, y][ · moved in: x, y]`".
- Toast: "Group saved" / "Group added".

**Business rules**
- One group per person.
- Leads must be members, and must not be IN, J1 or J2.
- Reporting lines are per employee and must not form a loop.
- A group's department sets which people can be ticked (only staff of that department).
- Product Team is immutable.

**Group data:** `{id, name, dept, members:[names], leads:[names]}`. Members are stored by name, not by id. The real app should use ids.

---
## 2. Organization Chart (`#orgchart`, 6624–6750)

**State:** `OC = {view:'dept'|'tree', zoom:1}`. There are two tabs: "By department" (`building-2`) and "Reporting lines" (`git-fork`). The chart is read-only; there are no edit actions.

**By department (`orgBoard`, 6632–6651)**
- Top: the CEO ("Chief Executive Officer") and the GM ("General Manager"), joined by a stem line.
- Divider text: "{N} departments". Management is excluded.
- One column per department in the department colour. Each column shows:
  - The department name and "N person/people".
  - The Head of Dept card (level HEAD).
  - Each group in the department. A group-name label is shown only when the department has more than one group, or the group name differs from the department name.
  - Members of each group, excluding the HOD. Each member shows avatar, name, a "Team lead" badge if they lead a group, and their designation. An empty group shows "No members yet".
  - A "Not in a group" section for staff not in any group, sorted by level.
- Footer note: each department shows its HOD and then its groups, and points to the Reporting lines tab.

**Reporting lines (`orgTree`, 6652–6689)**
- The tree is built from `emp.reports`. Roots are employees whose `reports` is empty or points to an unknown name.
  - If there is a single root with exactly one direct report, that report is treated as the GM and placed under it.
- **Person card:** colour strip, crown if team lead, avatar, name, title, level, and status if not "Permanent".
- People with direct reports become branches. People without reports are "leaves", grouped in a box per unit under their superior.
  - The unit is the person's group, or their department if they have no group.
  - Units are sorted by department order, then group order, then branches before boxes.
  - A unit label is shown only when it differs from the parent's unit (always under the GM).
- **Toolbar:**
  - Legend: the departments that have staff, plus "Team lead".
  - Zoom out / Zoom in icon buttons (±0.1, range 0.4–2.5).
  - Zoom label: "Fit" at 1, otherwise a percentage.
  - "Fit to width" button (`maximize`): resets zoom to 1 and fits.
  - Export dropdown (`image-down`) with three options:
    - **PNG image**: "High resolution"
    - **JPG image**: "Smaller file for chat and email"
    - **PDF (A4 landscape)**: "Ready to print on one page"
- `fitOrg()` uses CSS zoom = (box width − 40) / tree width × user zoom. It runs again on window resize.
- `orgPanZoom()`:
  - Mouse drag pans the view (ignored on buttons, links and inputs).
  - The mouse wheel zooms around the cursor with factor `exp(-deltaY*.0015)`.
- Footer note: "Drag to move around and scroll to zoom. Built from each employee's Reports to…"

**Export (`exportOrg`, 6725–6749)**
- The export libraries are loaded from a CDN. If they are missing:
  - `Export library not loaded. Check the internet connection and try again.`
  - `PDF library not loaded. Check the internet connection and try again.`
- While working, toast "Making the {KIND}…". The zoom is set to 1 during capture.
- Image: html-to-image with pixelRatio 3 and a white background. JPG quality 0.92.
- File name: `LN-org-chart-{YYYY-MM-DD}.{ext}`.
- PDF: jsPDF, A4 landscape, 10 mm margin.
  - Title "{COMPANY.name} · Reporting lines".
  - Right side: "As of {date}".
  - The image is scaled to fit one page.
- Result popup (`exportResult`):
  - Title "Org chart exported".
  - Shows the image preview with "{KIND} · W×H px", or the PDF in an iframe with "A4 landscape, one page."
  - Buttons: Close and **Download PNG/JPG/PDF**.
- Audit: `Export org chart`, item `Reporting lines`, detail `PNG|JPG|PDF`. It is written before the PDF is built.
- On error, toast: `Export failed: {message}`.
- Only the Reporting lines view can be exported. There is no export for By department.

---
## 3. Access Roles (`#access`, js/system.js 6752–6856)

**Header comment (6753–6758).** The 8 roles are the owner's choice (19/11/2026). Both page access and actions really apply. System Admin always has everything.

**ROLES (6760–6769)**

| Key | Name | Description |
|---|---|---|
| sysadmin | System Admin | Developer team. Everything; cannot be changed. |
| ceo | C-Level | Company-wide view and edit. |
| gm | General Manager | Same rights as C-Level (P2). |
| prod | Product Team | Opens and runs projects and campaigns. |
| head | Head of Dept | Own department: people, groups, work. |
| partner | Partner | External designers. Only their own work. |
| staff | Staff | Their own tasks and brand tasks. |
| guest | Client | Signs in with username + PIN. Only the shared requirements forms. |

- `STAFF_ROLES` = every role except guest. These are the matrix columns.
- `ALWAYS = ['overview']`: the home page is always on for everyone.

**Page layout**
- A "howto" banner: page access and actions apply straight away; the PM, PIC and designer of a project or campaign can always work on it; every change is audited.
- **Role cards:** name, a lock icon for sysadmin ("Built in, cannot be changed"), the description, and "N demo account(s)" (counted from ACCOUNTS + CLIENT_LOGINS). The demo-account count is demo-only.
- **Page access matrix:**
  - Rows are the NAV pages, grouped by NAV group. Columns are the 7 staff roles.
  - Each cell is a switch.
  - Disabled cells: sysadmin ("System Admin always has every page") and the overview page ("Home page: always on").
  - Other cells have tooltip "On/Off · click to switch off/on".
  - Header button "Reset to default" (`rotate-ccw`).
  - Footer: "Clients do not use the staff menu: they only see the requirements forms shared with them."
- **Actions matrix:**
  - Rows are the PERMS entries, grouped by their group. Columns are the staff roles.
  - Each cell is a coloured chip: green "All"/"On" (value 1), blue "Dept"/"Own" (partial), grey "Off".
  - The sysadmin cell is a fixed "Always" chip.
  - Clicking a chip opens a fixed-position menu (`arMenuPos`, closes on scroll) with every level. The current level has a tick.
  - Header button "Reset to default".
  - Footer: "Own department = …, Own time = only their own tasks. Page access still applies… In the real app these rules must also be checked on the server."

**PERMS defaults (2473–2489, from the shared section, for reference)**

| Key | Group | Label | Kind | Defaults (sysadmin always All/On) |
|---|---|---|---|---|
| teams | Organization | Manage groups and team leads | dept | ceo 1, gm 1, head dept |
| tpl | Company | Manage templates | onoff | ceo, gm, prod |
| emp | People | Add and edit employees | dept | ceo 1, gm 1, head dept |
| import | People | Import employees (CSV) | onoff | ceo, gm |
| accounts | People | Switch accounts on / off and reset passwords | onoff | ceo, gm |
| time | Work | See the time report | time | ceo 1, gm 1, head dept, prod/partner/staff own |
| open | Work | Open projects and campaigns | onoff | ceo, gm, prod, partner |
| seeall | Work | See all projects and campaigns | see | ceo 1, gm 1, prod 1, partner 1, head dept, staff own |
| editwork | Work | Edit, hold and archive any project or campaign | onoff | ceo, gm, prod |
| links | Work | Edit project links | onoff | ceo, gm |
| assign | Work | Assign people on any project or campaign | onoff | ceo, gm |
| plan | Work | Plan milestones and tasks on any project | dept | ceo 1, gm 1, head dept |
| delwork | Work | Delete archived work | dept | ceo 1, gm 1, head dept |
| clients | Work | Manage clients, brands and client PICs | onoff | ceo, gm, prod, head |
| delclients | Work | Delete clients and client PICs | onoff | ceo, gm, head |

- Level sets:
  - onoff: Off / On
  - dept: Off / Own department / All
  - time: Own time / Own department / Everyone
  - see: Only their own / Own department / All
- If there is no default, the level is 0, except for the time/see kinds, which default to `'own'`.

**Actions on the page**

| Action | Lines | Guard | Effect | Audit | Toast |
|---|---|---|---|---|---|
| Page switch `setPageAccess(role,page,on)` | 6830 | not sysadmin, not overview, `can('access')` | Copies the ACCESS defaults into `Store.data.access` on first change, then adds or removes the page for the role | `Page access changed`, roleName, "`{Page}: off → on`" or "`on → off`" | "`{Role}: {Page} on/off`" |
| Level menu `setPermLv(role,k,val)` | 6838 | not sysadmin, `can('access')`, valid level, changed | Sets `Store.data.actPerms[k][role]=v`. Old array format is converted first | `Action permission changed`, roleName, "`{label}: {from} → {to}`" | "`{Role}: {label} · {level}`" |
| Reset to default (actions) `resetPerms` | 6849 | (none beyond page) | confirmBox: title "Reset actions?", body "Every action goes back to its default for every role. Changes made here are lost.", danger "Reset". Deletes actPerms | `Action permissions reset`, `All roles`, `Back to default` | "Actions reset to default" |
| Reset to default (page access) `resetAccess` | 6853 | (none) | confirmBox: title "Reset page access?", body "Every role goes back to the default pages. Changes made here are lost.", danger "Reset". Copies ACCESS without sysadmin | `Page access reset`, `All roles`, `Back to default` | "Page access reset to default" |

- Note: the reset functions have no `can('access')` check of their own; they rely on page access.
- Editing is allowed for whoever can open the page (`can('access')`). There is no separate permission for it.

---
## 4. Audit log (`#audit`, 6858–6930)

- Banner text: every sign-in, change and export is logged, with who did it and whether it succeeded or failed. Failed entries say why (for example, a wrong PIN). "Entries cannot be edited or deleted." Click a row for details.
- **Entry fields:** `{action, item, detail, who, pos, at ('DD/MM/YYYY HH:MM'), result ('Success'|'Failed', default Success)}`. The sort key is built from `at` as YYYY-MM-DD HH:MM.
- **Item type** is derived from the action text by regex (`AU_TYPES`, 6861), first match wins:
  - Sign-in: Sign-in, Sign-out, Client PIN
  - Client: Client, Brand, Domains, PIC, PIN, Unlocked, Sign-in switched
  - Employee: Employee, Account switched
  - Group: Group, Team lead, Removed from group
  - Work: Project, Campaign, Stage, Deleted, Archiv, Restor, Milestone, Task, Brand task, Feature, hold (case-insensitive)
  - System: Page access, Action permission, Settings, numbering, Demo data
  - Export: Export
  - Anything else: Other
  - The real app should store the type as a column instead of deriving it.
- **Toolbar:**
  - Search "Search action, item or person". It searches action, item, who and detail.
  - Select "Success and failed" with options Success / "Failed (N)".
  - Select "All items" with the item types present in the log.
  - Select "Everyone" with the distinct `who` values.
  - Button **Export CSV** (`download`).
- Paging: `listState('au', {sort:'def', size:25})`.
- **Sorts:** default is newest first. Sortable headers: Action (A–Z), Who, When (oldest first when chosen).
- **Columns:**
  - **Action:** bold, with the detail below, cut to 50 characters with a tooltip.
  - **Result:** chip, green "Success" (`circle-check`) or red "Failed" (`circle-x`).
  - **Item:** grey type chip plus the item text.
  - **Who:** avatar ("?" for Visitor), name, and pos or "Not signed in".
  - **When.**
  - Failed rows get the `fail` class. Rows open on click or Enter.
- Empty states:
  - "Nothing matches" / "Try clearing the search or a filter."
  - "No entries yet" / "Actions show up here as people use the system."
- **Detail drawer (`viewAudit`, 6915):**
  - Header: result chip, action, time.
  - Fields: Item (type chip + item), Who (+ pos), When, Result.
  - Section "What changed", or "Why it failed" for failed entries. The detail is split on "; ".
    - A part matching `label: old → new` shows the label, the old value struck through, and the new value in bold.
    - Other parts show as plain text.
    - If there are no parts: "No more details."
  - Optional link button (`auOpen`, 6867). The item name is the item with any "Project: " / "Campaign: " prefix removed, up to the first " · ".
    - **Open project** / **Open campaign**: needs `can('work')`.
    - **Open employee**: type Employee and `can('employees')`.
    - **Open client**: the name matches a client, or the item ends with " · {client}", and `can('clients')`. It pre-fills the client search.
    - **Open Teams**: needs `can('teams')`.
  - Footer: lock icon, "Audit entries cannot be edited or deleted."
- **CSV:** `csvOut('audit-log', …)` exports the current filtered list. Columns: When, Action, Result, Item type, Item, Details, Who, Position.
  - Exporting the audit CSV does not itself write an audit entry, although the banner says exports are logged.
- Access is page-level only (`can('audit')`). There are no write actions.

---
## 5. Global Settings (`#settings`, 6932–7002)

Data lives in `DB().settings`, seeded from `SEED.settings`: `{twoFA, twoFARoles[], session, empNo:{pattern, digits, next}}`.

**Security card**
- Info alert (demo-only): "Demo: these settings are saved, but the mock does not ask for a 2FA code or sign people out."
- Controls:

| Control | Type | Effect | Audit | Toast |
|---|---|---|---|---|
| Two-factor authentication ("Ask for an authenticator code at sign-in.") | switch | `setSetting('twoFA', bool)` | `Settings changed`, `Two-factor authentication`, "`2FA: off → on`" | "Settings saved" |
| Must use 2FA ("Roles that must use it when 2FA is on.") | chip toggles per staff role, disabled when 2FA is off | `toggle2faRole` (guard: twoFA on + `can('settings')`) | `Settings changed`, `Must use 2FA`, "`{Role}: off → on`" | "Settings saved" |
| Session timeout ("Sign out after this long without activity.") | select: 15 min, 30 min, 1 hour, 2 hours, 4 hours (values in minutes) | `setSetting('session', n)` | `Settings changed`, `Session timeout`, "`Session timeout: 30 min → 60 min`" | "Settings saved" |

- `setSetting` is guarded by `can('settings')`.

**Employee numbers card**
- Text: used by **Add employee** (and by the CSV import). Changing the format affects only new employees.
- Fields:

| Field | Type | Required | Default | Help |
|---|---|---|---|---|
| Format | text | * | current pattern | "Must contain {seq} once, e.g. LN-{seq}". A `{seq}` chip button appends the token |
| Digits | select 3/4/5/6 | – | current | – |
| Next number | number, min 1 | – | current | – |
| Preview | read-only | – | `fmtEmpNo(cfg, next)` | Shows "—" when invalid |

- Live validation (`enCheck`), messages:
  - `The format must contain {seq} exactly once.`
  - `Keep the format short (30 characters or less).`
  - `Next number must be a whole number, 1 or more.`
  - `Next number has more than {digits} digits.`
- **Save numbering** (`applyEmpNo`):
  - Audit: `Employee numbering changed`, item `Employee numbers`, detail "`Format: {old preview} → {new preview}`".
  - Toast: "`Saved. Next new employee gets {no}`", or, if that number is taken, "`Saved. {no} is taken, so the next free number is used.`"
  - Note: `applyEmpNo` has no `can('settings')` guard.

**Demo data card (demo-only)**
- Text: "Puts every project, campaign, client, employee, group, setting and audit entry back to how the demo started. You stay signed in."
- Button **Reset demo data** (`danger-o`) opens a confirmBox:
  - Title "Reset demo data?"
  - Body "Everything goes back to how the demo started: work, clients, employees, groups, settings and the audit log. This cannot be undone."
  - Danger button "Reset demo data"
- On OK: `Store.reset()`, audit `Demo data reset`, `Everything`, `Back to the starting demo data`, then reload to `#overview`.
- This card should not exist in production.

---
## 6. Presentation / tour (js/tour.js 7005–7242). The whole tour is demo-only, but its steps show the intended flows.

**Engine**
- Starting the tour (`tourStart`):
  - Puts the user's own data, people, account positions, signed-in user and current hash aside.
  - Sets `Store.paused = true` (nothing is saved).
  - Loads a fresh copy of SEED.
- The panel first shows a journey picker. Each journey card shows its label, a subtitle and the step count.
- Each step has: `u` (who is signed in for that step), `t` (title), `x` (explanation text), an optional `run` (does the action for real) and `show` (opens the page or popup).
- **Next** runs the step and saves a snapshot. **Prev** restores the previous snapshot.
- "All journeys" restores the first snapshot and goes back to the picker.
- **Finish** or ✕ (`tourEnd`) restores the user's own data, account and page, then toasts "Presentation ended · your own data is back".
- Panel contents: "Viewing as {name} · {position}", progress dots, Prev / Next / Finish buttons, and a minimise toggle.
- Keyboard: the ← and → keys move between steps when no field has focus.
- During the tour, clicking outside a popup does not close it (owner 19/11/2026).

**Project journey** (Joe Ho / Gan Siong Yi / Gary)
- 0: Intro ("From idea to done").
- 1: New → Project. Fields: name, client, start, deadline (+75 days), priority, template (`tp1`), description. People & roles: PM Joe Ho, PIC Gan Siong Yi, designer Aaron Tan. Also a list of prerequisites.
- 2: The project is created. The PM is auto-confirmed; the PIC must still confirm.
- 3: The PIC (Gan, Head of Back End) confirms. The project moves to Planning.
- 4: The milestones come from the template, spread between start and deadline. They can be edited. The project stage follows the milestones.
- 5: Add tasks: "Ordering API" (Gary, urgent) and "Order screens" (Ivan, normal). Each has a due date inside its milestone and reviewer Gan.
- 6: Gary opens My tasks and writes an update (60%, note). The task becomes In progress.
- 7: Gary submits with a note and a link. The task becomes In review.
- 8: The reviewer accepts (Overview shows "Waiting for your review"). Returning the work for rework requires a reason.
- Done: the Activity tab and the Audit log record every step.

**Campaign journey** (Joe Ho / client Minh Anh)
- 0: Intro.
- 1–5, the campaign wizard:
  - Step 1: details and people (PM, PIC, designer).
  - Step 2: brands (markets M1, M2), each with its own go-live and deadline datetimes.
  - Step 3: features (from a list or typed): Lucky Spin, Attendance Map.
  - Step 4: a brand × feature matrix. Each tick becomes one **brand task** (rollout).
  - Step 5: review and prerequisites (assets, terms, budget).
- 6: Create. The campaign grid has one box per feature and brand; prerequisites, requirements and history sit below it.
- 7: Assign developers. A brand task needs people before it can start. Status moves to In progress.
- 8: Share the requirements form. The client signs in with username + PIN and sees only their own brands.
- 9: The client fills in the form (objective, mechanics, rewards, period). Every version is kept and the team can see what changed.
- 10: Developers add a staging link. Status moves to Client testing.
- 11: The client approves in the app.
- 12: Production URL set. Status moves to Scheduled, at the brand's go-live time.
- 13: Live. When every brand task is Live, the campaign shows as complete.
- Done: each box keeps its history (assignments, requirement versions, status changes and who made them).

**System setup journey** (GM Leon Ong / Tang, System Admin)
- 1–2: Add client "Pearl Bay Gaming". Fields: company name, account manager, note.
- 3: Add brand PB88, region TH, website. The website becomes the live domain. Clicking a brand manages its domains, SSL and expiry dates.
- 4: Add a client login (PIC): display name, title, username `pearl.somchai`. The initial PIN is 0000. 5 wrong PINs lock the account.
- 5: First sign-in. The PIC must choose a 4-digit PIN that is not 0000, 1111 or 1234.
- 6: The client portal shows only the requirements forms shared with that company.
- 7–8: Add employee:
  - Fields: name, no (from Global Settings), email, title, level, dept, reports, type, status, joined, description.
  - Example: Nadia Lim, J1, Front End, reports to Jeff Yeoh, Permanent / Probation.
  - She gets an account and appears in pickers, Teams and the Org Chart.
- 9: Put her in group "FE Developer" (team lead Jeff Yeoh), via editTeam → saveTeam.
- 10: Access Roles, viewed as Tang (System Admin).
- Done: the Audit log, with filters cleared.

---
## 7. Employee import (js/import.js 7244–7402)

**Where and who**
- The button "Import employees (CSV)" sits on the Employees page, left of Add employee. That button itself is outside this range.
- Permission: `canImportEmp() = hasPerm('import')`. Default: sysadmin, ceo, gm.
- Without it, toast: `You do not have the "Import employees (CSV)" permission.`

**Format**
- 13 columns, UTF-8, first row is the header. The header is matched case-insensitively and column order is free.
- Columns: `employee_no, full_name, work_email, username, position, designation, department, team, reports_to_no, employment_type, status, join_date, job_description`.
- Only job details are imported: no ID numbers, salary or address.
- The parser `parseCSV` handles quoted fields, `""` escapes, commas and line breaks inside quotes, and CRLF. Blank rows are dropped.

**Column reference (rules shown in the popup)**
- employee_no: required; matches an existing person (update) or is new (create); new numbers follow Global Settings.
- full_name: required for new people; cannot change for an existing person (it links their tasks).
- work_email: required for new people; must be unique.
- username: optional; lowercase letters and numbers with dots between words; empty means it is made from the name.
- designation: one of the LV names.
- department: must match a department.
- team: optional; must match a group.
- reports_to_no: optional; the superior's employee_no, either an existing person or a row in this file.
- employment_type: one of EMP_TYPES.
- status: one of EMP_STATUS.
- join_date: YYYY-MM-DD.

**Popup** (XL modal, icon `file-spreadsheet`, title "Import employees (CSV)")
- **Blank template** button: loads the header row only and toasts "Header row loaded".
- **Upload .csv**: file input, accept `.csv,text/csv`, read with FileReader. Toasts "`{file} loaded`".
- "Column reference" expandable section.
- Textarea "CSV data (sample pre-filled: 1 update, 2 new, 1 with errors)".
  - The sample is demo-only: Ivan updated, Tan Wei Ming and Nor Syafiqah created, and Sarah Lim with errors (Junior 3 and QA Team do not exist).
  - Any edit to the text resets the preview and disables Import.
- Footer buttons: Cancel, **Validate** (`scan-search`), **Import** (`upload`). Import is disabled until a validation finds at least one OK row.

**Validation (`validateEmpCsv`)**
- Fewer than 2 rows: toast `Paste at least one data row`.
- Missing columns: warning "Missing columns: {list}".
- Per-row errors, all collected:
  - `employee_no empty`
  - `employee_no is twice in the file`
  - New person whose number does not match the numbering pattern: `employee_no must look like {example}`
  - New person: `full_name empty`
  - New person whose name is already used by an employee or partner: `someone is already called {name}`
  - Existing person: `full_name cannot change for an existing person`
  - New person: `work_email empty`
  - Bad email format, used by someone else, or repeated in the file: `work_email {email} is not valid or already used`
  - `designation "{x}" not found` (matched case-insensitively against the LV names)
  - `department "{x}" not found`
  - `team "{x}" not found`
  - `superior {no} not found`
  - `cannot report to themselves`
  - `employment_type invalid` (exact, case-sensitive match)
  - `status invalid` (exact, case-sensitive match)
  - `join_date must be YYYY-MM-DD`
  - New person, username fails USERNAME_RE: `username: lowercase letters and numbers, dots between words`
  - Username given and already taken, or repeated in the file (auto-generated via `freeUsername`): `username {u} is already used`
  - Existing person with a different username: `username of an existing person is changed on Employees, not by import`
- For existing people, the importer works out which fields differ: position, work_email, designation, department, employment_type, status, join_date, job_description. Only non-empty values count.
- **Preview:**
  - Chips: "N new" (green), "N update" (sky), "N with errors" (red).
  - Table columns: Action (Create / Update / Skip), Employee no., Name, Designation, Department, Notes.
  - Notes column shows one of: the errors joined with " · "; "Changes: a, b"; "No changes"; or "Username {u} · gets a temporary password".
  - Extra hint when there is a department error: "Unknown department? Departments come from the Organization Chart…"
  - The Import button label becomes "Import N row(s)".

**Commit (`commitEmpCsv`)**
- Guard: `canImportEmp()`. Rows with errors are skipped. The rest are imported in two passes.
- **Pass 1: create or update.**
  - Fields written: no, title (position, or the existing value), lv, dept (canonical case), type, status, joined, desc (or existing), and the lower-cased email if given.
  - Update: audit `Employee updated`, item "`{name} · {no}`", detail `By CSV import`.
  - Create:
    - Record: id `'E'+base36 time+n`, name with spaces collapsed, reports `''`, account `{on:true, last:'', username}`.
    - Gets a temporary password `genPw()`, saved with `setPw(e, pw, true)` (must change at first sign-in).
    - Audit `Employee added`, "`{name} · {no}`", "`By CSV import · {title} · {level} · {dept}`".
    - If the number matches the pattern, `empNo.next` is advanced to max(next, seq+1).
- **Pass 2: reporting and groups.**
  - Reporting is set if the superior exists and there is no loop. A loop is silently skipped with no error.
  - Team: the person is removed from every other group (members and leads) and added to the given group. This happens even for Product Team; the import has no locked-group check. That is a gap compared with saveTeam.
  - An empty team or reports_to_no leaves the existing values unchanged.
- Summary audit: `Employees imported`, item `CSV import`, detail "`{n} created, {u} updated, {skipped} skipped`".
- Toast: "`Imported: {n} created, {u} updated`".
- **Temporary passwords popup** (`impTempList`):
  - Title "N new person/people can sign in".
  - Subtitle "Share each password privately. They are shown only once, and everyone must choose their own at the first sign-in."
  - Table: Name, Username, Temporary password.
  - Buttons: **Copy all** (tab-separated text) and **Done**.
  - Clicking the overlay does not close it.

---
## 8. Gaps and notes for the Laravel rebuild

1. Members, leads and `reports` are stored by name. Use foreign keys instead.
2. Product Team is locked by name. Use an `is_locked` flag instead.
3. Several checks are client-side only. The footer itself says the server must check them too. Specific gaps:
   - resetPerms and resetAccess have no `can('access')` guard.
   - applyEmpNo has no `can('settings')` guard.
4. Audit item type is derived by regex. Store a `type` column. Store result Success/Failed and a failure reason.
5. Exporting the audit CSV is not itself audited. The org chart export is.
6. The 2FA and session timeout settings are stored only. The mock does not enforce them.
7. Everything below is demo-only: Reset demo data, the whole Presentation/tour, the sample CSV, and the demo-account counts on the role cards.
8. The import can move people into or out of Product Team, and it silently ignores reporting loops. saveTeam blocks both.
9. "Senior 1 and above" can lead a group. The code blocks IN, J1 and J2. There is no "Junior 3" level, although the sample CSV uses one.
