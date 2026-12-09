# Inventory: PM-mock.html lines 4640–5631

All 992 lines were read in full. Helpers outside the range are mentioned only where a rule depends on them (lines 2456–2593).

Permission helpers used throughout:
- `seeAllC(c)` (2464): see level = All, or the user is PM, PIC, Op or designer of the campaign.
- `visRolls(c)` (2466): every brand task if `seeAllC`, otherwise only the brand tasks where `who` includes me.
- `canAssign(x)` (2502): PM, PIC, designer, or the `assign` permission.
- `NO_ASSIGN` (2503) = "Only the Project Manager, PIC or designer can assign people."
- `canEditWork(x)` (2504): `editwork` permission, or Op.
- `live(x)` (2514): status = active. `closed` (2513): completed or cancelled. `shelvedX` (2593): archived or cancelled.
- `campStage` (2559) gives the campaign status chip:
  - paused → "On hold"
  - cancelled → "Archived"
  - completed, or every brand task Live → "Done"
  - every brand task still To do → "Planning"
  - otherwise → "In progress"
- `campVisible` (2567): see level All; or on the team (pms, pics, designers); or on any brand task's `who`; or see level = dept and someone from my department is on a brand task.
- `campLate` (2558): the campaign is active AND (any brand task is late, OR the end date has passed and not every brand task is Live).
- `rollLate` (2557): the brand task is not Live and not On hold, has a `publishAt`, and that date is before today.

---

## 1. New campaign wizard (js/campaign-new.js, 4640–4830)

**Entry:** `newCampaign()` (4652). The trigger button is outside this range. It is a single XL modal titled "New campaign · step N of 5", with a sparkles icon and a step indicator. The 5 steps (`WIZ_STEPS`, 4645) are: **Details · Brands · Features · Who gets what · Review**.

**State W (4654):**
- step, name, desc
- start = TODAY, end = ''
- markets[], mdates{mid:{live,due}}
- feats[], extra[] (typed new features), keep[] (new features to keep in the library), ask (the new feature being asked about)
- pick{"feat|mid": false when unticked; default ticked}
- dates{feat:[date,time]}
- reqs[], dirty
- roles: pms = [me] if my dept = "Product Team"; pics = []; designers = [me] if I am a partner
- pre = 3 default prerequisites (`CAMP_PRE_DEFAULT`, 4646): "Brand assets & copy", "Promo terms & conditions", "Reward budget approved". Each has owner "Project manager" and due ''.

Every input writes straight into W, so Back and Next keep all data.

**Footer (4672–4675):**
- "Back" (arrow-left), from step 2 onwards.
- "Cancel" (x).
- "Next" (arrow-right) on steps 1–4; "Create campaign" (check) on step 5.

**Dirty guard (4678):** closing with changes shows "You have unsaved changes. Close and lose them?" with "Keep editing" and "Discard" (Discard sets W=null and closes).

**Validation `wizCheck` (4682–4691).** Runs only on Next; the message shows in the `#wz-err` alert.

| Step | Rule | Message |
|---|---|---|
| 1 | Name is empty | "Give the campaign a name." |
| 1 | End < start | "The end date cannot be before the start." |
| 1 | No PM | "Pick at least one Project Manager in People & roles." |
| 2 | No brand ticked | "Tick at least one brand." |
| 2 | Brand deadline date > go-live date | "`<Brand (Region)>`: the deadline is after its go-live. The deadline is when everything must be ready, so it comes first." |
| 3 | No feature | "Pick at least one feature." |
| 4 | No box ticked anywhere | "Tick at least one box." |

**① Details (4699–4714):**
- Campaign name: text, required, placeholder "e.g. Lunar New Year 2027".
- Short description: textarea, placeholder "What is it for?".
- Starts: date, default today.
- Ends: date, optional.
- People & roles: required. Uses the shared `rolesPicker('wz')` from New project (roles: PMs, PICs, designers; `ROLE3`).
- Requirements: help text "What the team needs to start: designs, briefs, banners, terms. Add a link (e.g. Figma) or upload a file. Same as New project."
  - Uses the shared `reqFormHtml`/`readReqForm`, with the button "Add to requirements" (plus). Rows can be removed.
  - Owner note dated 19/11/2026.

**② Brands (4717–4744):**
- Brands are grouped by client; a client is listed only if it has markets.
- A **market = brand + region**, labelled "Brand (Region)" by `mLabel` (4648).
- Help text: "Tick every brand taking part. Brands can belong to different clients; each client only ever sees their own."
- "Dates for each brand" table: Brand (with client) | Go-live (date + time, default 10:00) | Deadline (date + time, default 18:00). Values are stored as "YYYY-MM-DD HH:MM"; if the date is cleared, the value becomes ''.
- Button "Use the first brand's dates for all" (copy icon), shown when more than one brand is ticked.
  - If the first brand has no dates: toast "Set the dates for `<brand>` first".
  - Otherwise: toast "Dates copied to every ticked brand".
- Empty text: "Tick a brand above to set its go-live and deadline."
- Note: "Brand tasks without their own go-live use their brand's date. The deadline is when everything for that brand must be ready."

**③ Features (4747–4764):**
- Chips come from `featureLib` (not archived) plus the typed extras.
- Text input "Something new? Type its name" with an "Add" button (Enter also adds). Matching against the library is case-insensitive, and the library name is reused if it exists.
- For a new name, a prompt appears: "“X” is new. Keep it in the feature list for future campaigns?" with "Keep it" (bookmark-plus) and "Only this campaign".
- The chip then shows a tag: "Kept" (green) or "This campaign only" (amber).

**④ Who gets what (4767–4776):**
- Grid: features × brands, all checkboxes ticked by default.
- Each row has a "Tick all / none" link and an optional Go-live per feature (date + time, default 10:00).
- Help text: "Set a go-live only where a feature differs; otherwise each brand's own date is used. You can change any of it later."

**⑤ Review (4780–4806):**
- Summary: Campaign; Dates (start → end or —); PMs/PICs/Designers; Clients; Brand dates (go-live and deadline per brand).
- Line: "**N** features and **M** brand tasks will be created:" followed by a list of feature · brands · go-live override, plus a "this campaign only" chip where it applies.
- Note: "What happens next: the project manager is told. Open each box on the campaign grid to assign people and share the requirements form with the client."
- "Prerequisites to prepare" (optional) rows: Item (text) | Owner (select) | Due (date) | Remove (x).
  - Owner options: "Project manager", "External / client", the chosen role people, then all PEOPLE sorted by org.
  - Due shows start + 3 days as the default.
- "Add:" chips come from `preTemplates` items that are not archived and not already listed (at most 8). Plus a "Custom item" button.
- Help text: "Leave the due date as it is to use 3 days after the start. Owners can be changed later on the campaign page."

**Create `wizCreate` (4810–4829):**
- Campaign id from `newId('c')`. Features get ids `<id>-F1..`. Only features with at least one ticked brand are created.
- One rollout (brand task) per ticked feature × brand, id `<id>-R1..`, with:
  - title = feature name, stage "To do"
  - publishAt = the feature's go-live override (time default 10:00), otherwise the brand's `mdates.live`
  - due = the brand's `mdates.due`
  - who [], reqs []
  - log [[now, "Created with the campaign wizard"]]
- `end` = W.end, otherwise the latest brand go-live date, otherwise start.
- Campaign fields: id, name, desc, start, end, pms, pics, designers, openedOn = today, opener = me, pri "normal", status "active", features, rollouts, mdates (for every ticked brand), prereq, reqs, log [].
  - Each prereq: `{id, item, owner ("Project manager" → first PM), due (default start + 3), status "Pending", note, files []}`. Blank items are dropped.
  - Each req: `{...r, id, by: me, on: today}`.
- Kept new features are added to `featureLib`: `{id, name, by, on}`.
- Log (`logWork`) "Created": "`N` features · `M` brand tasks · PM: … [· PIC: …][· kept new features: …]".
- Toast "Campaign created · `<PMs>` is/are told", then go to `#campaign/<id>`.
- Demo-only: the PM "is told" notification is implied by the log and toast only.

---

## 2. Campaign page (js/campaign.js, 4832–5246)

**Constants (4838–4843):**
- `ROLL_STAGES`: To do, In progress, Client testing, Scheduled, Live, On hold.
- Colours: #8A9BA8, #1F6FB2, #C98A0B, #0E8F8C, #0F7A5C, #5B6B7A.
- Icons: circle-dashed, code-xml, flask-conical, calendar-clock, rocket, pause.
- `NEXT_STEP`:

| From | To | Button label | Icon |
|---|---|---|---|
| To do | In progress | "Start work" | play |
| In progress | Client testing | "Send to client for testing" | flask-conical |
| Client testing | Scheduled | "Schedule go-live" | calendar-clock |
| Scheduled | Live | "Mark live now" | rocket |
| On hold | To do | "Resume" | play |

- `REQ_FIELDS` (8 fields): objective "Objective", mechanics "Mechanics & rules", period "Event period", rewards "Rewards & budget", audience "Target players", languages "Languages & copy", assets "Assets from client", notes "Other notes".

**Rules (4845–4856):**
- `campMarkets` = brands that are in `c.mdates` or have a rollout, in the order of `DB().markets`.
- `campCols` = all of those if `seeAllC`, otherwise only brands where I have a brand task.
- `needsReq(r)` = no requirement versions AND stage not Live or On hold.
- `canManageCamp` = canEditWork, PM, or PIC.
- `canMoveRoll` = campaign is active AND not shelved AND (canManageCamp OR assigned to this task OR campaign designer).

**Page `#campaign/<id>` (4865–4897):**
- Not found or not visible: "Campaign not found" / "It may have been removed, or you do not have access to it." with the button "Back to Projects & Campaigns".
- Head actions reuse the project ones, with "Edit project" renamed to "Edit campaign".
- Header card shows:
  - Kind tag "Campaign", ID code, status chip, priority chip, and "Features finished" when `c.featDone`.
  - Line: clients (or "No client yet") · opened by X on date · start → end · N features · N brands.
  - Link pills and description.
  - When every brand task is Live: alert "Campaign complete. Every brand task is live."
- `statusBanner(c)` is shared.
- When the user cannot see all: info "You see only the brand tasks assigned to you."
- Late bar, for brand tasks not Live or On hold whose publishAt is before now: "N brand task(s) is/are past their go-live time" plus the first 3 titles. Button "View late brand tasks" switches to the grid tab with filter golive=late.
- Tabs (owner 19/11/2026): **Overview** (layout-dashboard) · **Brand tasks** (layout-grid, with a count badge) · **Activity** (`historyCard`). The default tab is overview and the choice is remembered per campaign (`C_TAB`).
- Overview tab contains: campStagesCard, campTeamCard, linksCard, campScheduleCard + reqCard (two columns), preCard. Of these, linksCard, reqCard, preCard and historyCard are defined outside this range.

**Campaign stages card (4899–4911):**
- The 5-step flow (On hold excluded) shows the count of brand tasks at each step.
- The earliest stage among non-On-hold tasks is "now" (or "done" if it is Live); earlier stages are "Done", later ones "Next".
- Segmented colour bar (`segBar`) with tooltip "Stage: n".
- Footer: "The campaign is complete when every brand task is Live." plus " N on hold." when there are any.
- Button "People & roles" (user-cog) → `rolesModal`, shown if canEditWork and the campaign is not closed.

**Schedule and progress (4917–4929):**
- Chip shows "Closed", "ended N days ago", or "N day(s) left". It is red if `campLate`, sky otherwise.
- Bar: % of time passed between start and end, with tooltip "Today · X% of the time has passed".
- Three numbers:
  - Live "x of N"
  - In progress (count of In progress + Client testing + Scheduled)
  - Next go-live (earliest publishAt among tasks not Live or On hold; tooltip shows brand · feature)

**Project team (4931–4940):**
- Tiles: PMs (with dept), PICs (personLine), Designers (company or dept).
- "Working on this campaign" avatars: PMs, PICs, designers, all `who` people, and `c.members`. Tooltip: role · personLine · N brand tasks.
- Button "Add" (user-plus) → `rolesModal`, with the same condition as People & roles.

**Brand tasks tab, toolbar (4943–4978):**
- How-to text depends on the mode: "Each box is one feature for one brand. Click a box…", plus "Click + to add that feature for another brand." for managers, plus a file-question icon meaning "requirements are still needed".
- Search "Search brand tasks": matches title, code, feature, brand label, and assignees. Has a clear (x) button.
- "Filters" button (sliders) with an active-count badge; it opens a panel of selects, each with an "Any" option:
  - Status: stages present
  - Brand
  - Feature
  - Assigned to
  - Go-live: Overdue / Next 7 days / Next 30 days / No go-live date
  - Client
- Go-live filter logic:
  - "none" = no publishAt and not Live.
  - The other options exclude Live and On hold. late = publishAt < now; week/month = from now up to today + 7 or + 30 days.
- Active filters show as removable chips, with "N of M brand tasks match" and "Clear all".
- View toggle: Grid | List.
- "Select" / "Done selecting" button: shown to managers, or if I am on any brand task.

**Grid (4981–5006):**
- Rows are features; columns are brands.
- Column header = brand name. Its tooltip shows Client, Go-live, Deadline, and "Click to change the dates" for managers. A calendar-x icon shows when the brand has no dates. Clicking it (managers, active campaign) → `editBrandDates`.
- Feature cell: name, a ✓ "Feature complete" when all its tasks are Live, "N live", and a pencil "Rename feature" for managers.
- Box: stage icon and name, and a date.
  - On hold: no date. Live: `livedAt` (or publishAt). Otherwise publishAt.
  - The file-question flag means requirements are needed.
  - Click → drawer, or toggles selection in select mode.
- Empty cell: a "+" "Add for `<brand>`" button → `quickAdd` (managers, active campaign).
- In select mode, there are select-all checkboxes per brand column and per feature row.
- Filtered-out boxes are dimmed.
- Empty state: "No features yet" / "Add a feature to start.", or "No brand tasks match" / "Try clearing the search or a filter."
- Below the grid (managers, active campaign): "Add feature" (plus) and "Add brand" (store).

**List (5008–5025):**
- Columns: [checkbox] ID (`bcode`) · Brand task (with "needs requirements") · Brand (+ client) · Status chip · Go-live · Assigned to (avatar stack, or "Not assigned") · Feature.
- Sortable columns: Brand, Status (by stage order), Go-live (default; On hold and no-date sort last), Feature.
- Go-live cell: On hold → "On hold"; Live → lived date; past publishAt in red; no date → "Not set".

**Bulk actions (5030–5075).** Shown in select mode with at least 1 selected, as "N selected".
- `cgApply` skips tasks the user cannot move (`canMoveRoll`) and tasks where the action returns false. Toast: "`<label>` done[ · N skipped]".

| Button (icon) | Popup / fields | Effect |
|---|---|---|
| Next step (step-forward) | none | Moves each task to `NEXT_STEP`; Live is skipped. Log suffix " (bulk)". Toast "Moved to the next step: n". |
| Set status (list-checks) | "Set status · N brand tasks": Status select (all stages except On hold), required, default "In progress". Info: "Brand tasks with no go-live date are skipped when you choose Scheduled." | `setStage(..., ' (bulk)')`. Toast "Set to X: n". |
| Move go-live (calendar-range) | "Move go-live": "Days (use a minus for earlier, e.g. -2)", number, required, default 3. Info: "Moves the go-live of the selected brand tasks that are not live yet." Error for 0 or not a number: "Enter a number of days, e.g. 3 or -2." | Shifts the publishAt date (time kept). Skips Live tasks and tasks with no date. Task log "Go-live moved by n day(s)". logWork "Go-live moved". |
| Assign (user-plus), only if canAssign | "Assign N brand tasks": "Add these people", multi, required, help "They are added to each selected brand task." | Adds people not already on the task. Task log "`<me>` added X". logWork "Assigned" "… · +names". Without permission: toast `NO_ASSIGN`. |
| Put on hold (pause) | "Why are they on hold?", textarea, required, placeholder "e.g. Waiting for the client to confirm" | Sets note, holdSince = today, stage On hold. Skips tasks already On hold or Live. |
| Clear selection (x) | none | Empties the selection. |

**`setStage` rules (5046–5054):**
- No change if the stage is the same.
- **Work needs a team** (owner 19/11/2026): with nobody in `who`, a task can only be To do or On hold.
- Scheduled needs a publishAt.
- Moving to Live sets `livedAt` = now.
- Task log "From → To[why]". logWork "Brand task moved" "title · brand · from → to".

**Brand-task drawer `viewRoll` (5078–5107):**
- Header: stage chip, title, code · brand · feature · campaign.
- Body shows the 5-step track; for On hold, an alert "On hold since `<date>`. `<note>`" instead.
- Action buttons, if `canMoveRoll` and the task is not Live:
  - The next-step button, coloured for the target stage. If the task needs a team, the label is "Assign people to start" (user-plus), with the hint "Nobody is on it yet. Work starts after you assign someone."
  - "Put on hold" (pause), unless already On hold.
  - "Move back" (undo-2), when the stage index > 0 and not On hold. It moves to the previous stage, suffix " (moved back)".
- Approval line: "Approved by X on date" (badge-check), when `r.clientOk` is set.
- Details: Client, Go-live (or "Went live `<date>`", or "Not set"), Team (partners show their company), Test site link, Live site link, Copied from, Note.
- "Edit details" (square-pen), if (manager OR (designer AND canAssign)) AND the campaign is active.
- Requirements section:
  - "Still needed" chip when needed.
  - Shows the latest version's fields, then "Version N · by · at". If none: "No requirements yet. Share the form link with the client."
  - Buttons:
    - "Fill in requirements" / "Update requirements" (mover or manager) → `#req/id`
    - "Change history (N)"
    - "Share the requirements form" (manager)
- A collapsible "Activity (N)" shows the task log, newest first, or "Nothing yet."

**`moveRoll` (5113–5117):** toast with the stage name, plus " · `<feature>` is complete" when all of that feature's tasks are Live, plus " · campaign complete" when every task is Live. The drawer then re-opens.

**`goNext` (5118–5128):**
- Needs a team:
  - If canAssign → `editRoll(id, true)`.
  - Otherwise toast "Nobody is on it yet. " + `NO_ASSIGN`.
- To Scheduled → `scheduleGoLive`.
- To Client testing with no staging link → popup "Send to client for testing":
  - Info: "Add the test site link so the client can try it."
  - "Test site link", required, placeholder "https://staging…".
  - Error: "Enter a full link that starts with https://" (the regex accepts http or https).
  - Saves `staging`, then moves the task.

**`scheduleGoLive` (5129–5137):**
- Info: "It goes live at this time. Everyone on the task and the client are told."
- When the client has not approved, the info adds: " The client hasn't approved it in the app yet. Go ahead only if they agreed another way." This is a warning only, not a block.
- Fields: Date (required, default the current publishAt date) and Time (required, default 10:00).
- Sets publishAt and moves to Scheduled.

**`rollHold` (5138–5143):** "Why is it on hold?", textarea, required, placeholder "e.g. Waiting for the client to confirm the game provider". Sets note and holdSince, then moves to On hold.

**`editRoll(id, thenStart)` (5146–5173):**
- Title: "Edit · title · brand", or "Assign people to start · title".
- In thenStart mode, info: "Nobody is on this brand task yet. Pick who works on it first. When you save, the work starts (In progress)."
- Fields:
  - Name the brand uses: required
  - Go-live date, Go-live time (default 10:00)
  - Test site link, Live site link
  - Note: textarea
  - Who works on it: multi. Options are the "Campaign team" group first, then everyone else. Empty text "Not assigned yet". Required in thenStart mode.
  - Without canAssign, an info line instead: "Who works on it: … `NO_ASSIGN`"
- Errors:
  - "This link must start with https:// : `<url>`"
  - "Keep at least one person on it. Work has already started." (when emptying `who` while the stage is not To do or On hold)
- Task log lines: "Go-live moved from A to B", "Team: +X, −Y".
- logWork "Brand task edited" with the changes.
- In thenStart mode, saving moves the task to In progress. Otherwise toast "Saved".

**Grid actions:**
- `quickAdd` (5177–5192): "Add `<feature>` for `<brand>`" (copy-plus).
  - Source = the first existing task of that feature.
  - Info: "Copied from X. Usually only the frontend masking changes." or "A new brand task."
  - Fields:
    - Name the brand uses: required, default the source title
    - Go-live date and Time: default the source publishAt, otherwise the brand's go-live
    - Requirements select ("Start from the same requirements" / "Start empty"), default yes. Only shown if the source has requirements.
  - The new task copies the source's `who` if canAssign, and sets `copiedFrom`, `due` = the brand deadline, and a copied requirements version `{copied: srcId}`.
  - Log "Copied from X" or "Created". logWork "Brand task added". Toast "Added for `<brand>`". The brand is added to mdates if missing.
- `addFeature`/`saveFeature` (5194–5220): custom modal "Add feature" (layers).
  - Fields: Feature (required, datalist from the library, placeholder "e.g. Chest Open"); "Which brands get it?" (checkbox chips); Go-live date; Time (10:00).
  - Error: "Name the feature and tick at least one brand."
  - Creates the feature and one To do task per brand. logWork "Feature added". Toast "`<n>` added for N brand(s)".
  - The feature is not added to `featureLib`.
- `addBrands` (5221–5228):
  - When every brand is already in the campaign: toast "Every brand is already in this campaign. Add new brands on the Clients page."
  - Popup "Add brand to campaign": Brands, multi, required, grouped by client, empty text "No brand chosen yet". Info: "A new column appears on the grid. Click + in it to add features for that brand."
  - Sets mdates to empty. logWork "Brand added". Toast "Brand added".
- `editBrandDates` (5229–5240): "Dates · `<brand>`".
  - Fields: go-live date and time (10:00), deadline date and time (18:00).
  - Info: "Brand tasks without their own go-live use this date. The deadline is when everything for this brand must be ready."
  - Error: "The deadline cannot be after the go-live."
  - logWork "Brand dates changed". Toast "Dates saved".
- `renameCampFeature` (5241–5245): field "Feature name", required, help "Brand tasks keep the name each brand uses."
  - Error: "Nothing was changed."
  - logWork "Feature renamed" "old → new".

---

## 3. Requirements form, history, share, client portal (js/campaign-req.js, 5248–5366)

**Roles:**
- Client = `S.user.role === 'guest'`, with `S.user.clientId`. Clients sign in with username + PIN.
- `canSeeRoll`: a client sees a task when its market's client is theirs and the campaign is not shelved. Staff need `campVisible`.
- `canEditReq`: campaign not shelved AND stage ≠ Live AND (client: canSeeRoll; staff: canMoveRoll or canManageCamp).

**Page `#req/<brandTaskId>` (5263–5283):**
- No access: "This form isn't shared with you".
  - Client sees "Ask your account manager to check which brands your account covers."
  - Staff sees "It may have been removed, or you do not have access to it."
  - "Back" goes to #portal or #work.
- Breadcrumb: client sees "Requirements forms › campaign"; staff see "Work › campaign link".
- Header: campaign · feature, title, brand chip, stage chip, "Go-live …", and "Change history (N)".
- Client + stage Client testing → `clientTestBox`.
- Form: 8 textareas from `REQ_FIELDS`. Objective, mechanics and notes are full width; mechanics and notes have 3 rows. They are read-only without edit rights.
- Help text: "Change anything that is different and save. Each save is kept as a new version with your name and the time, and the team is told what changed. Old versions can't be edited or deleted." (When read-only, it just says "Read only.")
- Button "Save" / "Save as version N+1".

**`saveReq` (5284–5295):**
- Trims the fields and diffs them against the latest version. With no change: "Nothing was changed."
- Pushes `{by, at, fields}` (versions are immutable).
- Task log "X updated the requirements (version N)".
- **If a client edits during Client testing, `clientOk` is reset to null**, so approval is needed again.
- logWork "Requirements updated" "title · brand · version N by X [from Client] · N thing(s) changed".
- Toast "Saved as version N · the team is told".

**Change history `reqHistory` (5298–5312):**
- Modal listing versions newest first: chip vN, author, time, and "first version" or "copied from `<brand>`".
- Per-field diff: old text struck through, new text highlighted, "(cleared)" for emptied fields. Shows "No changes." when nothing changed.
- Text: "Versions can't be edited or deleted."
- Closing returns to the drawer when opened from the campaign page.

**Share `shareReqLink` (5315–5327):**
- Modal "Share the requirements form": "Send this link to `<client>`…".
- Read-only URL `origin+path#req/<id>` with a "Copy" button. Toast "Link copied"; falls back to `execCommand`.
- "Who can open it": the client's PICs that are not disabled, with "(locked)" where locked. If none: "nobody yet. Add a PIC on the Clients page."
- Writes logWork "Form link shared" just by opening the modal.
- Demo-only: no email is sent.

**Client testing and approval (5336–5346):**
- Box text: "Ready for you to test. Open the test site, then tell us if it's good to go."
- Buttons:
  - "Looks good, approve" (badge-check). Sets `clientOk {by, at}`. Task log "X approved it for go-live". logWork "Client approved" "… by X from Client". Toast "Thank you. The team has been told it is approved."
  - "Ask for changes". This only focuses the mechanics field; the client then saves a new version, which clears the approval.
- Once approved: "You approved this on `<date>`."

**Client portal `#portal` (5349–5365):**
- Header: client name, "Signed in as X. You only see your own brands…".
- One card per campaign (not shelved) that has the client's brand tasks: name, start → end, N brand tasks, and chips "N need requirements" and "N ready to test" (Client testing and not approved).
- Table: Brand task (+ feature) · Brand · Status (+ "You approved it" or "Waiting for you to test") · Go-live ("Live", or the date) · Requirements ("Version N", "Needed", or "–" for Live/On hold) · Action ("Fill in the form" or "View the form").
- Rows are sorted by go-live, with no date last.
- Empty: "Nothing to fill in yet" / "Your account manager will share a form with you when a campaign starts."

---

## 4. My tasks extras (js/mytasks.js, 5368–5400)

- `myTasks` = tasks where who = me and the project is not shelved. `myRolls` = brand tasks where `who` includes me, in campaigns that are not shelved.
- The page uses the shared `taskListHtml('my', {showProject, hideWho, empty: "No tasks are assigned to you."})`. Header: "My tasks", "N open task(s). Write a short update each working day, then submit the work when it is done."
- The header comment (5369–5373) lists these actions: View · Edit · Write update · Submit the work · Request extension · Record delay / blocker. Tasks sent back show a red "Rework" tag. The implementation is outside this range.
- **"Brand tasks assigned to you"** section, shown only if there are any:
  - Subtitle: "Campaign work: one feature for one brand. Click a row to see its next step."
  - Columns: ID · Brand task (with a "Needs requirements" chip, and the feature) · Campaign (link) · Brand · Status · Go-live ("Live", or the date in red when past and not On hold, or "Not set") · Actions ("View brand task", eye).
  - Sorted with non-Live first, then by go-live.
  - Clicking a row opens the drawer.

---

## 5. Overview dashboard (js/overview.js, 5402–5499)

**Rules:**
- A card shows only when it has content, and only what concerns the signed-in user. No KPI numbers.
- `STUCK_DAYS` = 3 working days. `workDaysSince` counts Mon–Fri days up to today.
- `isManager` = role is not staff and not partner.
- Only active, non-shelved projects and campaigns count (`liveP`).
- `urgency` = (overdue ? −100 + daysFrom : daysFrom), −3 for urgent priority, +3 for low.
- `dueChip`: "N day(s) late" (red); "Due today" / "Due tomorrow" / "Due `<date>`", coloured by `dueLv`.

**Greeting:** today's long date, "Welcome back, `<first name>`", and "`<position>`. Here is what needs you today."

**Tiles (5466–5472)** (owner 19/11/2026: counts, not KPI scores). Clicking a tile calls `ovGo`: the open/due2/late tiles go to My tasks with tab all/soon/overdue; other tiles scroll to their card and flash it, or show the `OV_NONE` toast when the card is absent.
- Everyone: "My open tasks"; "Due within 2 days" (#b7791f; not overdue, ≤ 2 days); "My overdue tasks" (red).
- Staff and partners: "Tasks in progress" (In progress + Rework); "Tasks done".
- Managers:
  - "Stuck over 3 days" → ov-stk
  - "Waiting for my review" → ov-rv
  - "Waiting for my action" (reminders with kind `act`) → ov-rem
  - "Late or blocked in my team" → ov-watch
- `OV_NONE` toasts: "Nothing is stuck right now." · "Nothing is waiting for your review." · "Nothing is waiting for your action." · "Nothing is late or blocked in your team."

**Main column:**
1. **To do now.** "Your open tasks, most urgent first", top 6, with a "See all N" link.
   - Row: code, name, priority, Rework chip, project, due chip, status, progress bar.
   - Quick actions:
     - "Write today's update" (warn style when there is no update today; for open statuses)
     - "Submit the work for review" (In progress or Rework)
     - "Unblock" (Blocked)
     - "View task"
   - Empty: "You are all caught up. No open tasks are assigned to you."
2. **Stuck items** (managers only). "Waiting more than 3 working days and nobody has acted". Sources:
   - Task In review: days since `doneOn`; "Review of X"; waiting for the reviewer.
   - Task Blocked: days since `blk.since`; "X is blocked"; subtitle = block category.
   - Pending extension: days since `ext.on`; "Extension asked on X".
   - Project at stage 1: days since `openedOn`; "X is waiting for confirmation"; waiting for PMs/PICs whose confirmation is pending.
   - Sorted by days, descending. The chip is red when > 5, amber otherwise.
3. **Waiting for your review.** Tasks where `canReviewT`. Actions: "Accept the work", "Return the work", "View task".
4. **Extension requests awaiting you.** Tasks where `canDecideExt`. Subtitle "Approve or reject. An approved extension moves the due date."
   - Shows who asked, project, date asked, a chip "+N days → new due", and the reason.
   - Button "Review" → `extDecidePopup`.
5. **Due soon.** "Your tasks and brand tasks due in the next 7 days".
   - My tasks that are not overdue and due ≤ 7 days, plus my brand tasks (not Live or On hold) with go-live 0–7 days from today.
   - Day/month blocks; a brand task shows its stage chip.
6. **Coming up.** "Next 14 days", up to 7 items:
   - My tasks
   - Milestones not done (managers only)
   - Campaign go-lives: managers see all visible campaigns; others only their own brand tasks
   - Chips: Task (sky), Milestone (violet), Go-live (green).
   - Empty: "Nothing is due in the next 14 days."
7. **Team watch** (managers). Tasks of others that I can manage (`canManageT`), not Done, and overdue or Blocked; top 5.

**Side column:**
- **Reminders**: `waitingFor()` items plus up to 4 unread notes (excluding kind `act`). Shows 8 and "+N more".
  - Colour by kind: act #1f6fe0, warn #e0a21b, bad #d94a4a, good #128a79, info #7a8aa8.
  - Clicking calls `openNote`, which marks the note read.
  - Empty: "No reminders right now."
- **My projects**: up to 6 projects and campaigns where I am PM, PIC, Op, designer, or assigned.
  - Shows a % bar from `workRow`; "x of N live" for campaigns, "x of N tasks done" for projects; "· N overdue" in red.
  - Empty: "You are not on any open project yet."
- **Recent activity**: the latest 6 log entries across visible projects and campaigns. Shows "action: name", detail (first 70 characters), and by · at. Sorted on the at timestamp, which the code expects as DD/MM/YYYY and reorders as YYYYMMDD for sorting.

---

## 6. Time report (js/time.js + css, 5502–5631)

**Access:** the `time` permission level (2490).
- 1 (CEO, GM, Sysadmin) = everyone.
- 'dept' (Head of Department) = themself plus their department.
- 'own' = only themself.
- Partners and clients have no Time report (header comment).

**Calculation:**
- Time used = working minutes from Start to Submit: Mon–Fri 10:00–18:00, lunch 12–13 not counted, **1 working day = 7h = 420 min** (`fmtWork` "Xd Yh" / "Xh Ym" / "Ym").
- `trTaskMin` (5543):
  - Done or In review with a recorded `act` → use act.
  - No `startedAt` but act exists → use act.
  - Otherwise `workMinutes(startedAt, or started date at 10:00, → submittedAt, or now)`.
- Records (`trRecs`) come from tasks with `started` or `startedAt`:
  - start = started
  - done = doneOn when Done or In review
  - due
  - rework = `t.rework` count
  - blocked = working days since `blk.since` when currently Blocked
  - plus the `TR_PAST` sample rows
  - All filtered by `trSees`.
- **On time** = done ≤ due (submitted on or before the due date).
- Stats per list: finished n, open count, usedFin, usedOpen, avg = usedFin / n, on, ont = on / n, rework sum, blocked-days sum.

**UI:**
- How-to text with the role-specific sentence and the rules.
- Summary tiles: "Tasks finished", "On time" %, "Avg time per task", "Total time used", "Sent back (rework)" (red if > 0).
- Toolbar:
  - Search "Search a person or task" (person name or task name)
  - "All projects" select (only if there is more than 1 project)
  - "All departments" select (only if there is more than 1)
  - Period: All time / This month / Last 30 days / Last 90 days. The reference date is done, otherwise start.
  - Sort: name / lowest on-time (people with no finished tasks last) / most time used / longest per task / most rework / most finished
  - "Export CSV" (download icon), disabled when there are no rows
- Table, one row per person: Person (avatar + personLine) · Finished ("N finished" + "N open" chips) · Time used (+ "+X so far" for open tasks) · Avg per task · On time ("x of n on time", bar coloured green ≥ 90%, amber ≥ 70%, red below, and %) · Rework · Blocked days ("N d").
  - Paged with the shared pager.
  - Clicking a row (or Enter) expands per-task detail: ID · Task + project · Started · Submitted · Time used · Due · Result ("On time"/"Late"/"In progress") · Notes ("Returned N×", "Blocked N d"). Newest first.
  - Empty: "No finished or started tasks to show for this selection."
- **CSV** `time-report`:
  - Rows are the filtered records, sorted by person then start.
  - Columns: Person, Position, Department, Task, Project, Started, Submitted, Due, On time (Yes/No/blank), Time used (days = min/420, 1 decimal), Time used (hours, 1 decimal), Returned for rework, Blocked days.

---

## 7. Data fields

- **Campaign:** id, name, desc, start, end, pms[], pics[], designers[], members[], openedOn, opener, pri, status, featDone, archived, features[{id, name}], rollouts[], mdates{marketId:{live:"YYYY-MM-DD HH:MM", due}}, prereq[{id, item, owner, due, status, note, files}], reqs[{…, id, by, on}], log[] (written by `logWork`: action, detail, by, at).
- **Rollout (brand task):** id, feature, market, title (the name the brand uses), stage, publishAt, livedAt, due, who[], staging, prod, note, holdSince, copiedFrom, clientOk{by, at}, reqs[{by, at, fields{8 keys}, copied?}], log[[at, text]].
- **featureLib:** {id, name, by, on, arch}. **preTemplates:** {items[], arch}. **markets:** {id, brand, region, client}. **clients:** {id, name, pics[{display, disabled, locked}]}.
- **Task fields used by Time/Overview:** started, startedAt, submittedAt, act, st, doneOn, due, rework, blk{since, cat}, ext{by, on, days, newDue, reason}, rev, pri.
- **ID codes:** `pcode(c)`, `bcode(r)`, `tcode(t)` (outside this range).

## 8. Demo-only / mock artifacts

- `TR_PAST` (5519–5540): 20 hard-coded past tasks ("Past projects are sample data").
- IDs from `Date.now()`; `TODAY_ISO` / `nowStr` for the mock clock.
- `Store.save` (localStorage).
- Hash routing (`#campaign/`, `#req/`, `#portal`).
- "is told" / "the team is told" / "Everyone on the task and the client are told" are only toasts and `logWork` entries; no real notifications or email are sent.
- The share link uses `location.origin`, with no token.
- Client approval is a single click.
- `rolesPicker`, `NP`, `reqFormHtml`, `openForm`, `openDrawer`, `csvOut`, `pager`, `listState` are shared helpers.
- The owner-decision comments dated 19/11/2026 and 20/11/2026 should be kept as business rules.
