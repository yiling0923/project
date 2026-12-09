# PM-mock.html inventory: lines 1393–2445 (js/data.js, js/seed.js, js/core.js, js/ui.js)

I read every line of the range. A few helpers are called here but defined in later files: `findLogin`, `checkPw`, `mustChangePw`, `pwChangeForm`, `accOff`, `markSignIn`, `syncPeople`, `seedNotes`, `syncAllStages`, `renderBell`, `toggleBell`, `tourStart`. This range checks `typeof X === 'function'` before calling each of them, and has fallbacks.

---

## 1. Data model

### 1.1 Constants (data.js)
- **COMPANY** (L1396): `{name:'LN Worldwide', sub:'Project management', logo:'LN'}`.
- **DEMO_PASSWORD** (L1399): `'demo1234'`. This is the fallback password. Clicking a demo account signs in with no password.
- **ACCOUNTS** (L1403–1415): staff demo logins. Fields are `username, email, name, pos` (position shown on screen), `dept`, `role` (decides page access).

| username | email | name | pos | dept | role |
|---|---|---|---|---|---|
| tang | tang@ln.test | Tang | System Admin | Developer team | sysadmin |
| ahfa | ahfa@ln.test | Ah Fa | CEO | C-Level | ceo |
| leon.ong | leon@ln.test | Leon Ong | General Manager | General Manager | gm |
| joe.ho | joeho@ln.test | Joe Ho | Senior 2 | Product Team | prod |
| designer.a | designer@ln.test | Designer partner A | Partner (Designer) | External partner | partner |
| gan.siong.yi | siongyi@ln.test | Gan Siong Yi | Head of Dept | Back End | head |
| rex | rex@ln.test | Rex | Senior 2 | Back End | staff |
| kai.seng | kaiseng@ln.test | Kai Seng (KS) | Senior 1 | Back End | staff |
| gary | gary@ln.test | Gary | Junior 2 | Back End | staff |
| ivan | ivan@ln.test | Ivan | Junior 1 | Front End | staff |
| syndy | syndy@ln.test | Syndy | Intern | Front End | staff |

- **CLIENT_LOGINS** (L1418–1420): one entry, `{username:'orchid.minhanh', pin:'2468', name:'Minh Anh', pos:'Client', dept:'Orchid Lane Holdings', role:'guest', clientId:'C1'}`. This list is only used for the demo buttons and avatar colours. The real client sign-in reads `clients[].pics`.
- **POS_TONE** (L1423): chip colour for each position.
  - System Admin = c-violet
  - CEO and General Manager = c-blue
  - Partner (Designer) = c-amber
  - Head of Dept = c-sky
  - Senior 2 and Senior 1 = c-green
  - Junior 2, Junior 1 and Intern = c-gray
  - Client = c-amber
  - Anything else = c-gray
- **Position helpers** (L1428–1431):
  - `posLabel`: shows "Product Team" for anyone in the Product Team dept, otherwise the position.
  - `posTone`: c-violet for the Product Team, otherwise from POS_TONE.
  - `posLine`: position and dept joined with " · ", with repeated words shown only once (e.g. "General Manager").
- **Roles (8):** `sysadmin, ceo, gm, prod, head, partner, staff, guest`.

### 1.2 People and levels (seed.js)
- **TODAY_ISO = '2026-11-19'** (L1475). The demo "today" is fixed, so overdue items always look the same.
- **LV levels** (L1479):

  | key | label |
  |---|---|
  | CEO | CEO |
  | GM | General Manager |
  | HEAD | Head of Dept |
  | S2 | Senior 2 |
  | S1 | Senior 1 |
  | J2 | Junior 2 |
  | J1 | Junior 1 |
  | IN | Intern |

- **ORG departments** (L1480–1490), in order: General, Back End, WordPress, Front End, Mobile, Product Team, Admin, Customer Service, System. Each has `[name, lv]` members.
- **PEOPLE** (L1491) = every ORG member as `{n, lv, dept}`, plus Ah Fa (CEO) and Leon Ong (GM), who have dept `''`.
- **PARTNERS** (L1494): `{n, lv:'', dept:'', partner:true, company}`. There are two: Designer partner A (company "Designer partner") and Aaron Tan (Pixelfold Studio).
- **Departments differ by source.** The Employees seed uses an extra dept, "Management" (for Ah Fa and Leon Ong). The accounts use "C-Level", "General Manager", "Developer team" and "External partner".

### 1.3 Employee (L1501–1560, `empSeed`)
Each row is `[no, name, title, lv, dept, type, status, joined, reports]`. There are 51 rows, LN-0001 to LN-0051.

| field | meaning / values |
|---|---|
| id | `'E' + digits`, e.g. E0001 |
| no | staff number `LN-0001` (pattern `LN-{seq}`, 4 digits) |
| name, title | name; position title (e.g. "Senior Backend Developer") |
| lv | designation, an LV key |
| dept | department |
| type | employment type, one of Permanent, Contract, Internship |
| status | Permanent, Contract, Probation or Internship. Seeded with Probation for James and Sin Yee. |
| joined | start date (ISO) |
| reports | name of the person they report to (Ah Fa has `''`) |
| desc | `''` |
| email | the account email if they have one, otherwise the name lower-cased, "(...)" removed, spaces turned into ".", plus `@ln.test` |
| account.on | true for everyone except **Ronnie** (switched off) |
| account.last | Last sign-in. Demo accounts: `'2026-11-18 09:'+(10+i)`. People who joined on or after 2025-06-01: `''` (never signed in). Everyone else: 2026-11-17 minus (i%9) days, at 09:30. |

### 1.4 Team (L1568–1582)
Fields are `{id:'T1'..'T13', name, dept, leads:[names], members:[names]}`.

Examples:
- T6 Back End has two leads: Rex and Kai Seng (KS).
- T11 Product Team is Joe Ho and Ee Xin. The comment says this is "fixed by the owner".
- T4 Business Analyst has no members.
- Leads are always also members.

### 1.5 Project (L1583–1597, plus additions at L1738–1790)

| field | meaning / values |
|---|---|
| id | p1..p6. Shown code `PRJ-001` (`pcode`) |
| name, client | client is free text, e.g. "Sample client A" or "Internal" |
| depts | departments involved |
| stage | **1 Waiting for confirmation · 2 Kickoff meeting · 3 Planning · 4 Development · 5 Closed** (L1563) |
| dev | sub-stage while in Development: **0 Foundation, 1 Features, 2 Integration, 3 Testing, 4 Launch and close** |
| opener, openedOn | who opened the project and when |
| pms | Project Managers |
| pmc | name → `'accepted'` or `'pending'` (has the PM confirmed?) |
| pics | Persons In Charge |
| picc | name → `'accepted'` or `'pending'` |
| designers | names |
| start, end | dates |
| pri | `urgent`, `normal` or `low` |
| status | **active, paused, completed, cancelled** |
| archived | true = shown only in the Archive filter (no seed project uses it) |
| hold | only when paused: `{since, cat, note, until}`. p3 has cat "Waiting for the client". |
| desc | text |
| reqs | Requirements. Each is `{id, kind:'link'\|'file', note, url \| file+size(bytes), by, on}`. In the mock a file is a name and size only. |
| prereq | Prerequisites. Each is `{id, item, owner, due, status:'Done'\|'In progress'\|'Pending', note, files:[]}`. Owner can be "External / client". |
| log | history, newest first. Each is `{at:'dd/mm/yyyy hh:mm', by, action, detail, reason}`. |
| delays | `{id, task, taskName, resp (who is responsible), cause, date, days, note, affected:[names], by, on, open:bool}` |
| links | `{staging:{url, by, on}}`. Added once by Store.load (L1868–1870): p1 gets staging.clienta.example. |

**Generated log** (L1779–1783):
- Every project starts with "Created", detail `PM: … · PIC: … · start → end`.
- Then one "Confirmed" entry for each accepted PM or PIC who is not the opener, detail "as Project Manager" or "as PIC".

**Other log actions seen on p1:**
- "Returned for rework"
- "Milestone added"
- "Work accepted"
- "Delay recorded", with detail `task · cause · N day lost · responsible: X`

### 1.6 Milestone (L1599–1607)
Fields are `{id, pid, name, due, owner, stg}`.

`stg` is the stage-bar index: **0 Preparation · 1 Foundation · 2 Features · 3 Integration · 4 Testing · 5 Launch and close**.

### 1.7 Template (project template, L1609–1630)
Fields are `{id:'tp1'.., name, desc, by, on, ms:[{name, stg, at, tasks:[[name, hours]]}]}`.

`at` is the milestone's position between project start (0) and end (1). There are three templates: Website build, Mobile app, WordPress migration.

### 1.8 Feature library (L1632)
Fields are `{id:'fl1'..'fl9', name, by:'Leon Ong', on}`. There are 9 campaign features:
- Attendance Map
- Lucky Spin
- Christmas Gift Box
- Turnover Leaderboard
- Countdown & Lucky Hour
- Secret Vault (28-day login)
- Chest Open (CS:GO style)
- Deposit Bonus
- Mission Board

### 1.9 Prerequisite templates (L1635–1640)
Fields are `{id, name, desc, by, on, items:[text]}`:
- **pt1 "Website / app launch"**: 9 items.
- **pt2 "Campaign launch"**: 7 items.

### 1.10 Task (L1642–1664, plus additions at L1755–1775)

| field | meaning / values |
|---|---|
| id | number. Shown code `TSK-001` |
| name, pid, mid | mid can be `''` (no milestone) |
| who | assignee |
| st | **Not started, In progress, In review, Rework, Blocked, Done** |
| rev | reviewer |
| due | due date |
| progress | 0–100 |
| act | actual time as text, e.g. "7h 30m" |
| pri | optional: urgent or low |
| rework | number of rework rounds |
| started, doneOn | dates |
| updates | newest first. Each is `{when:'dd/mm/yyyy hh:mm', by, pct, note}` |
| created | `started` if it is before due−10 days, otherwise due−10 days |
| blk | when Blocked: `{cat, note, since, by}`. Categories seen: "Waiting for the client", "Waiting for another team" |
| grp | shared-task group id. Tasks 17, 18 and 19 share `g1`: one task done by 3 people |

**Rework note format:** "Returned for rework: Items missing. Add the refund event."

### 1.11 Client (L1666–1677, L1821)
Fields are `{id:'C1'..'C4', name, am (account manager), note, status:'Active', pics:[...]}`.

**Client PIC** (the client's own person who signs in):

| field | meaning |
|---|---|
| id | CP1.. |
| username | sign-in name |
| display | name shown on screen |
| title | job title |
| pin | starts as `'0000'` |
| mustChange | true = must choose a new PIN at first sign-in |
| tries | wrong PINs so far |
| locked | true after 5 wrong PINs |
| disabled | optional, account switched off |
| last | last sign-in date, or null |

Seed edge cases:
- CP3 already has tries 3.
- CP5 is locked with tries 5.

### 1.12 Market (brand + region, L1678–1683, L1822–1825)
Fields are `{id:'M1'..'M9', brand, region:'VN'|'SG'|'MY', client, site, domains:[...]}`.

Each domain is `{d, type:'Live'|'Staging', primary, expires, ssl, registrar}`. Registrar is one of Exabytes, Shinjiru or Namecheap. The staging domain has no expiry and no registrar.

### 1.13 Campaign (L1685–1713, L1794–1818)
Campaign `c1` "Christmas Event" has these fields:
- `desc, start, end, pms, pics, designers, openedOn, opener, pri, status`
- `features:[{id:'F1'..,name}]`
- `rollouts`
- `mdates`, `prereq`, `reqs`, `log`, `links`

Shown code `CMP-001`.

**Rollout (brand task)** fields:

| field | meaning / values |
|---|---|
| id | R01..R20. Shown code `BRT-001` |
| feature | feature id |
| market | market id |
| title | brand task title |
| stage | **To do, In progress, Client testing, Scheduled, Live, On hold** |
| publishAt | `'YYYY-MM-DD HH:mm'` or `''` |
| who | names |
| staging, prod | site URLs |
| note | text |
| reqs | requirement versions. Each is `{by, at, fields}` |
| log | `[[at, text]]` |
| livedAt | when it went live |
| copiedFrom | rollout id it was copied from |
| clientOk | `{by, at}`, the client's approval for go-live |
| holdSince | when it was put on hold |

- **Requirement fields:** objective, mechanics, period, rewards, audience, languages, assets, notes.
- **mdates[market]** = `{live: earliest publishAt for that market, due: 3 days before at 18:00}`, or empty strings if there is none (L1794).
- **Campaign log:** "Created", with detail "Christmas Event · 7 features · 20 brand tasks".

### 1.14 Audit entry (L1715–1731, `audit()` at L1877)
- Fields: `{at:'dd/mm/yyyy hh:mm', action, item, detail, result:'Success'|'Failed', who (name or 'Visitor'), pos (posLine)}`. Newest entries go on top.
- Action names used: Sign-in, Sign-out, Employee updated, Stage moved, Team lead added, PIC added, Client added, Account switched off, Export CSV, Group updated, Page access changed, Client PIN.

### 1.15 Access and settings (L1733–1735)
- `access` = a copy of ACCESS without sysadmin. This is what the Access Roles page edits.
- `settings`: `{twoFA:false, twoFARoles:['sysadmin'], session:30, empNo:{pattern:'LN-{seq}', digits:4, next:52}}`.
- Data added later at runtime: `pagesSeen`, `linksSeed`, `notes` (bell notifications).

### 1.16 ID and code helpers (ui.js L2263–2264)
- `num3` pads the digits to 3.
- Project = `PRJ-`, campaign = `CMP-`, task = `TSK-`, brand task = `BRT-`.

---

## 2. Access rules

- **ACCESS defaults** (L1458–1467):

| role | pages |
|---|---|
| sysadmin | `*` (everything, always) |
| ceo, gm | overview, work, mytasks, time, clients, templates, employees, teams, orgchart, audit |
| prod | overview, work, mytasks, time, clients, templates, teams, orgchart |
| head | overview, work, mytasks, time, clients, templates, employees, teams, orgchart |
| partner | overview, work, mytasks |
| staff | overview, work, mytasks, time, teams, orgchart |
| guest | portal |

- Nobody except sysadmin gets `access`, `settings` or `audit`. The exception is ceo and gm, who get audit.
- **`pageAccess(role)`** (L2050): `'*'` for sysadmin. Otherwise it uses `Store.data.access[role]`, then ACCESS[role], then `[]`.
- **`can(route)`** (L2052): the only permission helper. It checks whether a page id is in the role's list. The owner decided on 20/11/2026 that every page follows Access Roles.
- **Sub pages** use their parent's rule (L1445–1454):

| sub page | parent page | step |
|---|---|---|
| project | work | 4 |
| campaign | work | 7 |
| employee | employees | 10 |
| profile | overview | 10 |
| req | `portal` for guests, otherwise `work` | 7 |

- **Migration on Store.load** (L1871): when a new page ("time") was added after the data was saved, it is switched on once for every role whose default includes it. `pagesSeen` records that this was done.
- **`navFor()`**: guests get GUEST_NAV, everyone else gets NAV.

---

## 3. Pages, routes and user flows

### 3.1 Menu: NAV (L1434–1441)
Each item is `[route, lucide icon, label, step]`. A group heading is hidden when the user can see none of its items.

| group | items |
|---|---|
| Overview | overview (layout-dashboard) "Overview" |
| Work | work (folder-kanban) "Projects & Campaigns"; mytasks "My tasks"; time "Time report"; clients (building-2) "Clients" |
| Company | templates (copy) "Templates" |
| People | employees "Employees"; teams "Teams"; orgchart (network) "Organization Chart" |
| System | access (shield-check) "Access Roles"; audit "Audit log"; settings "Global Settings" |
| Client (guests only) | portal (file-text) "Requirements forms" |

- Sub-page routes: `#project/p1`, `#campaign/c1`, `#req/<brand task id>`, `#employee/new`, `#employee/E0001`, `#profile`.
- New project and New campaign are popups, not pages.
- The Add / Edit employee screen is its own page because it has more than 6 fields.
- My profile is read-only, plus Change password.

### 3.2 Router: `route()` (L2129–2154)
1. **Not signed in:** any hash except one starting with `login` is saved in `S.after`. A `req/` link switches the sign-in screen to Client mode (or keeps PIN mode). Then the sign-in page is shown.
2. **Unsaved changes:** if `leaveGuard` is set, it can stop the navigation. It returns true to stay and asks first.
3. **Reading the hash:** `#id/param` is decoded. An empty id goes to home (portal for guests, overview for everyone else).
4. **Shell:** the shell is drawn if it is not there yet, and open ⋯ menus are closed.
5. **Sub pages:** the parent page is used for the menu highlight and the access check. The profile page highlights the avatar block instead of Overview (`aria-current`).
6. **Errors:**
   - Page not in the menu → title "Page not found", text "This page does not exist." and a Back button.
   - `can()` fails → title "No access", text "You do not have permission to view this page." and a Back button to home.
7. **Page head:**
   - Browser title: `"<label> · PM-mock"`.
   - Breadcrumb: the group name; for a sub page, `Group › <link to parent>`; for profile, "Overview / My Profile".
   - Page title: "Work" for the work page (not its menu label); otherwise the page label.
8. **Content:** `PAGES[id](param)` is drawn, then `PAGES_AFTER[id](param)` runs. If the page is not built yet, a placeholder says "This page is built in step N. The menu, sign-in and sign-out already work."
9. **Bell:** the notification count is redrawn after every route.

### 3.3 Shell (L2056–2085)
**Sidebar:**
- Logo, company name and sub-title.
- Bell button: staff only, not guests.
- "Close menu" button: phone only.
- "Me" block:
  - Staff: a link to `#profile` with the tooltip "My profile · name".
  - Guests: not clickable.
- Navigation.
- "Sign out" button.

**Header:**
- Menu toggle.
- Breadcrumb and page title.
- Second bell and a "Presentation" button (staff only).
- `#head-actions` slot for page buttons.

**Notifications panel:** `#np` (staff only).

**Menu toggle** (L2095–2122):
- On a computer it switches between "open" (icon + title) and "rail" (icon only). The choice is saved in `localStorage pm_mock_sidebar`.
- On a phone (`max-width:1023px`) it opens the menu as an overlay with a backdrop.
- Tooltip text: "Open menu", "Expand menu  [" or "Collapse menu  [".
- Shortcut key `[` does the same. It is ignored while typing in a field, when Ctrl/Meta/Alt is held, or while a popup is open.

### 3.4 Session (L1884–1905)
- **State:** `S = {user, loginMode:'staff'|'client'|'pin'|'pw', loginErr, after, pinChange, pwChange, pwRem}`.
- **Storage:** `pm_mock_session = {id: username}`. It goes in **localStorage when "Remember me" is ticked**, otherwise in sessionStorage.
- **`readSession`:**
  - Staff (via findLogin): accepted unless the account is switched off.
  - Client PIC: accepted only if not `disabled` and not `locked`.
  - Otherwise the user is signed out (null).

### 3.5 Staff sign-in (L1908–1970)
**Screen content:**
- Right panel:
  - Heading: "Every project has a manager and a person in charge."
  - Feature 1 "Open and assign": open a project or campaign, pick the managers and the PIC, and list what must be prepared first.
  - Feature 2 "Confirm, plan, track": managers and PIC confirm, then plan milestones and tasks; staff write a short update and submit their work.
  - Feature 3 "Full history": every action is recorded in the audit log.
  - "Watch the Presentation" button (`tourStart`).
- Form:
  - Heading "Welcome back", with "Sign in with your work email or username."
  - Fields "Email or username" (placeholder "e.g. joe.ho") and "Password", with a show/hide eye.
  - "Remember me" checkbox, **ticked by default**.
  - "Forgot password?" shows the toast "Ask your System Admin to reset your password."
  - "Client? Sign in with username and PIN" button.
  - "or try the demo as" buttons, one for every account and client login (avatar, name, dept, position chip).
  - Note: "Demo password: demo1234. Client PIN for Minh Anh: 2468. Every sign-in is recorded in the audit log."

**`doLogin`:**
1. The typed name is trimmed and lower-cased.
2. Both fields are required.
3. The account is found by username or email, and the password is checked (`checkPw`, or `demo1234` as fallback).
4. If the account is switched off, sign-in stops.
5. If `mustChangePw` says so, the "Change password" step (`pwChangeForm`, defined elsewhere) is shown.
6. Otherwise `signIn` runs.

**Demo button (`demoLogin`):** no password is needed, but the switched-off check still applies.

### 3.6 Client sign-in (L1945–1986)
**Screen content:**
- Heading "Client sign in", with "Use the username and PIN your account manager gave you."
- Fields "Username" (placeholder e.g. orchid.minhanh) and "PIN" (numeric, maxlength 6, show/hide).
- "Back to staff sign in" button.

**Check order:**
1. Both fields filled.
2. The PIC is found by username across all clients.
3. The client status must be Active.
4. The PIC must not be `disabled`.
5. The PIC must not be `locked`.
6. **PIN check.** A wrong PIN adds 1 to `tries`. At 5 tries the account becomes `locked`.
7. A right PIN resets `tries` to 0.
8. If `mustChange` is set, the "Choose your PIN" step is shown.
9. Otherwise `last` is set to TODAY_ISO and the user signs in. **Remember me is always on for clients.**

### 3.7 First-sign-in PIN change (L1988–2010)
- Heading "Choose your PIN". Text: "Welcome, <name>. This is your first sign-in, so please choose your own 4-digit PIN."
- Fields "New PIN" and "Repeat new PIN" (maxlength 4).
- Hint: "Not 0000, not the same digit four times (like 1111), and not a run like 1234."
- Buttons "Save PIN and continue" and "Back".
- **`weakPin` rule:** the PIN must be exactly 4 digits, must not be one digit repeated four times, and must not be a run in either direction: 0123, 1234 … 6789, 9876 … 3210.
- **On save:**
  - `pin` is set, `mustChange` becomes false and `last` is set.
  - Audit entry: "Client PIN", item `display · client`, detail "Chose own PIN at first sign-in".
  - The user signs in, then a toast says "PIN saved".
- **`clientUser`** builds the signed-in client as `{username, name:display, pos:'Client', dept:client name, role:'guest', clientId, pic}`.

### 3.8 `signIn` (L2016–2025)
1. Sets the user and saves the session.
2. Calls `markSignIn` (updates Last sign-in).
3. Audit entry: "Sign-in", with detail "With username + PIN (demo)" for clients or "With password (demo)" for staff.
4. Goes to `S.after` (the deep link opened before sign-in), otherwise home.
5. Toast: "Welcome back, <first name>".

### 3.9 Sign-out (L2028–2046)
- A confirm popup opens:
  - Title "Sign out?" (danger style).
  - Body "You will go back to the sign-in page. Anything you have not saved will be lost."
  - Button "Sign out".
- On OK:
  - Audit entry "Sign-out".
  - The session is cleared, the popup closed and the URL hash removed.
  - The sign-in page is shown, with the toast "You are signed out".

### 3.10 Popups, drawers, toasts and tooltips (L2166–2220)

**`confirmBox`:**
- Accepts `{title, icon='circle-help', tone, body, okText='Confirm', okIcon='check', okClass, onOk}`.
- Uses role="alertdialog" and has Cancel and OK buttons.
- The OK button gets focus.
- Clicking the backdrop closes it.

**`closeModal(force)`:**
- `modalGuard` can block closing while a long form has unsaved changes. It shows its own "Discard changes?" bar.
- `closeModal(true)` always closes.
- `modalAfter` runs once after the popup closes (used to go back to the drawer the popup was opened from).

**`openDrawer(html)`:** a panel that slides in from the right. Esc or a click outside closes it.

**Esc key:** closes any open overlay.

**`toast(msg, icon='check')`:** disappears after 3 seconds.

**Tooltip:**
- Any element with `data-tip` shows a tooltip on hover.
- Menu tooltips (`data-rail-tip`) only show when the menu is collapsed to the rail and the screen is at least 1024px wide. They appear to the right of the item.
- Other tooltips appear below the element, or above it if there is no room.
- Tooltips hide on scroll.

**⋯ / Status menus** (`details.mm`) close when you click outside them.

### 3.11 Form popup: `openForm` (L2279–2360)

**Config:**
- `title, sub, icon, tone, fields`
- `okText` (default "Save"), `okIcon`, `okClass`
- `actions:[{v, label, icon, cls}]`: several buttons. The last one is the submit button.
- `left:{label, icon, fn}`: a red outline button on the left, e.g. Delete.
- `onSubmit(values, act)`: returns an error text to keep the popup open, or nothing to close it.

**Field types:**

| type | how it is drawn |
|---|---|
| text, date, … (default) | `<input>`, with optional `min` and `placeholder` |
| textarea | 3 rows |
| select | options `{v,l,g}`, grouped by `g`; optional `blank` first option |
| multi | people picker, see below |
| info | note box (`text`) |
| html | raw HTML |
| range | slider 0–100 with step 5, showing "N%" |

- `half:true` makes a field half width.
- `req:true` adds a red *.
- `help` shows a small grey line under the field.

**People picker (`multi`):**
- The people already chosen show as chips at the top. Each chip has × ("Remove <name>").
- Below is a dropdown with the placeholder "Add a person…" (`addLabel`). It lists only the people not chosen yet, grouped.
- When nobody is chosen it shows "No one chosen yet" (`empty`).

**Values:** all text values are trimmed.

**Validation (`submitForm`):**
- `req:true` means the field is always required.
- `req:['decline']` means it is required only when that button is used.
- The first missing field shows **`Fill in "<label>".`**. Otherwise the text returned by `onSubmit` is shown in the red `#f-err` box.
- The browser's own validation is turned off (`novalidate`).
- Focus goes to the first field.

### 3.12 Lists (L2362–2433)
- **`listState(key)`:** `{q, page:1, size:10, sel:Set, f:{}}`. It is kept in memory for each list.
- **`searchBox`:** filters while you type and goes back to page 1. An X button ("Clear search") clears it and focuses the box again.
- **`pageSlice` / `pager`:**
  - Shows "a–b of N".
  - "Rows per page" can be 10, 25, 50 or 100. Changing it goes back to page 1.
  - Previous and Next buttons (disabled at the ends).
  - Page numbers show page 1, the last page and the current page ±1, with "…" in the gaps.
- **Sorting (`thSort` / `sortBy` / `sortWith`):**
  - Click a column header to sort. Click again to flip ↑/↓. The owner decided on 19/11/2026: no Sort dropdown.
  - `aria-sort` is set on the header.
  - A `def` (default) order is used when no header is selected.
  - Sorting goes back to page 1.
- **Selection:**
  - `selBox` adds a row checkbox (the click does not open the row).
  - `selAllBox` adds "Select all on this page", which shows a mixed state when only some are selected (`paintMixed`).
- **`bulkBar`:** shown only when at least 1 row is selected. It shows "N selected", the action buttons (danger ones in red outline) and "Clear selection".

### 3.13 CSV export (L2436–2443)
- **File name:** `LN-<file>-2026-11-19.csv` (uses TODAY_ISO). It is UTF-8 with a BOM so Excel opens it correctly.
- **Values:** every value is in double quotes, with `"` doubled.
- **Formula-injection guard:** text that starts with `= + - @`, a tab or a carriage return gets a leading `'`. Plain numbers are left alone.
- **After export:**
  - Audit entry: "Export CSV", item = file, detail "N row(s)".
  - Toast: "Exported N row(s) to CSV".

### 3.14 Other helpers
**Dates** (L2242–2249):
- `fmtD`: dd/mm/yyyy.
- `fmtD2`: dd/mm/yy, used in the Work list (owner 20/11/2026).
- Both show "—" when the date is empty.
- `daysFrom`: days from TODAY; positive = future, negative = past.
- `addDays`.

**People** (L2252–2256):
- `person(n)`: looks the name up in PEOPLE, then PARTNERS.
- `personLine`: "Partner · company" for partners, otherwise "Level · Dept".
- `avStack`: shows up to 4 avatars, then a "+N" avatar. Each avatar's tooltip is "name · role · line".

**Avatar colours** (L1845–1853):
- There are 16 colour pairs.
- Account names come first, then all other people sorted by name. Each gets a fixed colour by position in that list.
- Names not in the list get a colour from a hash of the name.
- **Initials:** "(...)" is removed, then the first letter of up to 2 words is used.

**Progress bar** (L2260):
- 100% is always teal (`done`).
- Otherwise the colour is red, amber or blue (default).

**Priority chip** (L2261):
- Urgent: red chip "Urgent".
- Low: grey chip "Low".
- Normal: no chip.

**`kindTag`:** "Campaign" or "Project".

**Security helpers** (L1834–1840):
- `esc`: HTML escaping.
- `jsq`: safe text inside an onclick, e.g. a name like O'Neil.
- **`safeHref`:** only http/https links can be opened. Anything else (e.g. `javascript:`) becomes `#`.

**Startup** (L2223–2232), in order:
1. Restore the menu-rail setting.
2. `Store.load`.
3. `syncPeople`.
4. `seedNotes` (only if there are no notes yet).
5. `syncAllStages`, so stages follow the milestones.
6. `readSession`.
7. Start listening for hash changes, then call `route()`.

---

## 4. Business rules and exact messages

**Sign-in messages:**
- Staff, empty fields: "Enter your email or username and your password."
- Staff, wrong details: "Email, username or password is wrong. Try again or pick a demo account."
- Staff, switched off (`OFF_MSG`, L2013): "This account is switched off. Ask your System Admin or General Manager."
- Client, empty fields: "Enter your username and PIN."
- Client not found, or client not Active: "Username or PIN is wrong. Ask your account manager if you forgot it."
- Client PIC disabled: "This account is switched off. Ask your account manager."
- Client already locked: "This account is locked after 5 wrong PINs. Ask your account manager to reset your PIN."
- Wrong PIN: "Username or PIN is wrong. N tries left." It says "1 try left." when one is left.
- 5th wrong PIN: "Wrong PIN. The account is now locked. Ask your account manager to reset your PIN."

**PIN change messages:**
- "Choose 4 digits that are not 0000, repeated or a simple run."
- "The two PINs do not match."

**Every failed sign-in** is written to the audit log: action "Sign-in", item = what was typed (or "(empty)"), detail = the message, result "Failed", who "Visitor".

**Other messages:**
- Form popup, missing required field: `Fill in "<label>".`
- Routing errors: "Page not found" / "This page does not exist."; "No access" / "You do not have permission to view this page."
- Toasts:
  - "Welcome back, <first name>"
  - "You are signed out"
  - "PIN saved"
  - "Ask your System Admin to reset your password."
  - "Exported N rows to CSV"

**Rules:**
- Client PINs start as `0000` and must be changed at first sign-in.
- A client account locks after 5 wrong PINs.
- A switched-off staff account cannot sign in by password, demo button or saved session.
- Brand go-live date = the market's earliest publishAt. The brand deadline is 3 days earlier at 18:00.
- The employee number pattern is `LN-{seq}` with 4 digits. The next number is 52.

---

## 5. Demo-only / not enforced in the mock

- **All data lives in the browser.** It is saved in `localStorage pm_mock_v15`. The comment says only the `Store` object changes when going live. If storage is blocked, the mock keeps working in memory. `Store.reset()` restores the seed ("Reset demo data").
- **`Store.paused`:** during the Presentation the mock runs on its own demo copy and nothing is saved.
- **`DEMO_PASSWORD` and demo buttons:** sign-in with no password. The audit detail says "(demo)".
- **Fixed date:** TODAY_ISO is fixed at 2026-11-19. Audit times use the real clock (`nowStr`).
- **2FA (`twoFA`, `twoFARoles`) and the session timeout (`session: 30`) are stored but not enforced** (L1734).
- **Files** in Requirements and Prerequisites are stored as a name and size only. Nothing is uploaded.
- **Client PINs are stored in plain text.** Seed audit entries even show "PIN 0000".
- **"Forgot password?"** only shows a toast.
- **Placeholder pages:** pages not built yet show "This page is built in step N" (the menu's 4th value is the build step).
- **Seed demo states:**
  - Ronnie's account is switched off.
  - CP5 is locked.
  - CP3 already has 3 wrong tries.
  - CP2, CP3 and CP6 must change their PIN.
- **CLIENT_LOGINS** only feeds the demo button and avatar colours. Real client checks use `clients[].pics`.
