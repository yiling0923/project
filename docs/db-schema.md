# PMS-live 数据库结构（Database Schema）

> **来源**：这份文件是 2026-11-23 直接从**真的本地数据库**读出来的（18 个 migration 全部跑过之后的结果），不是重新设计。所以图、表、SQL 都跟系统现在用的一模一样。
> **完整 SQL**：[`docs/db-schema.sql`](db-schema.sql)（MySQL 8.4 LTS 语法，每个表上面有说明，状态栏位后面写了可以用的值）。
> **数量**：**51 个表** = 43 个系统自己的表 + 8 个 Laravel 内建的表（sessions、cache、jobs…）；**88 个 Foreign Key**。
> **以后改结构**：一定要写新的 migration（先 `migrate --pretend` 给你看），然后重新产生这份文件。

**怎么看箭头**

| 写法 | 意思 |
|---|---|
| `tasks.project_id ──► projects.id` | `tasks` 表的 `project_id`（FK）指向 `projects` 表的 `id`（PK） |
| `A (1) ──< (N) B` | 一个 A 有很多个 B（One-to-Many） |
| `A >──< B` 经过 `X` | A 和 B 是多对多（N:M），中间的连接表是 X |
| `1:1` | 一对一（FK 栏位有 UNIQUE） |
| `CASCADE` / `SET NULL` / `RESTRICT` | 删掉上面那一行时：一起删 / 这里变空 / 不准删 |

---

## ❓ 请你（或 senior）确认的地方

| # | 事情 | 现在的做法 | 我的建议 |
|---|---|---|---|
| 1 | 你提到 `task_review_logs` | **没有这个表**。审核纪录分在：`task_submissions`（每一次 Submit，第几轮、note、links）、`task_updates.kind` = `submit` / `return`、`activity_logs`（「Work accepted」「Returned for rework」+ 原因）、`tasks.accepted_by` / `accepted_on` / `rework_count` | **保持**。资料都有，上线前不要多加 migration。如果 senior 要一个独立的审核纪录表，可以之后再加 |
| 2 | 状态栏位不是 `ENUM` | `tasks.status`、`projects.status`、`campaign_rollouts.stage`… 都是 `VARCHAR`，可以用的值在 PHP 程序里检查（值写在 SQL 的注解里） | **保持**。以后加一个新状态不用改数据库。只有 `users.account_type`、`roles.account_type`、`clients.status`、`audit_logs.result`、`login_histories.event` 是真的 `ENUM` |
| 3 | 「项目**或** campaign」共用的表 | `work_links`、`work_requirements`、`prerequisites`、`activity_logs` 同时有 `project_id` 和 `campaign_id`（都可以空），程序保证只填一个 | 保持。MySQL 8.4 可以再加 `CHECK` 约束，不急 |
| 4 | 没有 FK 的连结（故意的） | `user_notifications.link_type + link_id`（可能指 task 或 brand task）、`task_delays.affected_user_ids`（JSON 名单）、`projects.departments`（JSON 部门名）、`projects.client_name`（例如 Internal）、`sessions.user_id`（Laravel） | 保持。注意：删掉一个人，JSON 里的 id 不会自动清掉（但我们是「关账号」不是删人） |
| 5 | 有人做过任务就**不能删** | `tasks.assignee_id`、`reviewer_id`、`task_updates.user_id`、`task_submissions.user_id`、`task_extensions.requested_by`、`task_delays.recorded_by` 都是 `RESTRICT` | 保持。员工离职用 **Switch off**，历史纪录留着 |
| 6 | 数据库种类 | 本地是 **MariaDB 10.11**（JSON 存成 LONGTEXT + `json_valid` 检查），这份 SQL 是 **MySQL 8.4** 写法 | ❓ 正式环境用哪一个要问 senior。两边 Laravel migration 都能跑 |

---

## 1. 关系图（ASCII ERD：谁连到谁）

### 1.0 总览：`users` 在中间，几乎每个表都连到它

```
                      ┌─────────┐   N:M (permission_role)   ┌─────────────┐
                      │  roles  │>─────────────────────────<│ permissions │
                      └────┬────┘                           └─────────────┘
                           │ 1:N  users.role_id ──► roles.id
                           ▼
 ┌─────────────┐  1:1  ┌───────────────────────────────┐  1:1  ┌─────────────────┐  N:1  ┌─────────┐  1:N  ┌────────┐
 │  employees  │──────►│             USERS             │◄──────│ client_contacts │──────►│ clients │──────<│ brands │
 │ (staff job) │       │ staff + client PICs, 2FA, lock│       │  (client PICs)  │       └────┬────┘       └───┬────┘
 └──┬───────┬──┘       └───────────────┬───────────────┘       └─────────────────┘            │ 1:N            │ 1:N
    │       │ reports_to_id ──► users.id│                                                      ▼                ▼
    │ N:1   ▼                           │ (assignee, reviewer, PM/PIC/Designer, logs …)    projects        brand_domains
    │  departments ◄── teams ◄── team_members ──► users                                (client_id)
    │       ▲  1:N         1:N        1:1
    └───────┘
                                       │
          ┌────────────────────────────┼─────────────────────────────────┐
          ▼                            ▼                                 ▼
   ┌────────────┐ 1:N ┌────────────┐ 1:N ┌───────┐              ┌───────────┐ 1:N ┌───────────────────┐
   │  projects  │────<│ milestones │────<│ tasks │              │ campaigns │────<│ campaign_rollouts │ (brand tasks)
   └─────┬──────┘     └────────────┘     └───┬───┘              └─────┬─────┘     └─────────┬─────────┘
         │ N:M users (project_members)        │ 1:N                    │ N:M users (campaign_members)
         │                                    ├─< task_updates         │ N:M brands (campaign_brands)
         │                                    ├─< task_submissions     │ 1:N campaign_features ──< campaign_rollouts
         │                                    ├─< task_extensions      │
         │                                    └─< task_delays          └─< rollout_user / rollout_requirements / rollout_logs
         │
         └─< work_links · work_requirements · prerequisites ──< prerequisite_files · activity_logs   (projects OR campaigns)
```

### 1.A 登录、角色、权限

```
roles (1) ──< (N) users                      users.role_id            ──► roles.id         RESTRICT
roles >──< permissions  经过 permission_role permission_role.role_id  ──► roles.id         CASCADE
                                            permission_role.permission_id ──► permissions.id CASCADE
users (1) ──< (N) passkeys                   passkeys.user_id         ──► users.id         CASCADE
users (1) ──< (N) remember_tokens            remember_tokens.user_id  ──► users.id         CASCADE
users (1) ──< (N) login_histories            login_histories.user_id  ──► users.id         SET NULL
users (1) ──< (N) security_logs  ×2          security_logs.user_id    ──► users.id         CASCADE   (谁的账号)
                                            security_logs.actor_id   ──► users.id         SET NULL  (谁做的)
users 自己的 2FA 栏位：two_factor_secret · two_factor_recovery_codes · two_factor_confirmed_at（Fortify）
```

### 1.B 人员与组织

```
users (1) ──── (1) employees                 employees.user_id        ──► users.id         CASCADE  (UNIQUE = 1:1)
departments (1) ──< (N) employees            employees.department_id  ──► departments.id   SET NULL
users (1) ──< (N) employees (下属)           employees.reports_to_id  ──► users.id         SET NULL (Org chart 汇报线)
departments (1) ──< (N) teams                teams.department_id      ──► departments.id   RESTRICT
teams (1) ──< (N) team_members               team_members.team_id     ──► teams.id         CASCADE
users (1) ──── (1) team_members              team_members.user_id     ──► users.id         CASCADE  (UNIQUE：一人只在一组)
```

### 1.C 客户与品牌

```
users (1) ──< (N) clients (account manager)  clients.account_manager_id ──► users.id       SET NULL
clients (1) ──< (N) client_contacts          client_contacts.client_id  ──► clients.id     CASCADE
users (1) ──── (1) client_contacts           client_contacts.user_id    ──► users.id       CASCADE  (UNIQUE = PIC 的登录账号)
clients (1) ──< (N) brands                   brands.client_id           ──► clients.id     CASCADE
brands (1) ──< (N) brand_domains             brand_domains.brand_id     ──► brands.id      CASCADE
client 能看到哪些 brand task：campaign_rollouts.brand_id ──► brands.id ──► brands.client_id = 他的 client_contacts.client_id
```

### 1.D 项目、里程碑、任务

```
clients (1) ──< (N) projects                 projects.client_id        ──► clients.id           SET NULL
project_templates (1) ──< (N) projects       projects.template_id      ──► project_templates.id SET NULL
users ──< projects ×2                        projects.opened_by / features_done_by ──► users.id SET NULL
projects >──< users  经过 project_members    project_members.project_id ──► projects.id  CASCADE
                                            project_members.user_id    ──► users.id     CASCADE  (role = pm | pic | designer)
projects (1) ──< (N) milestones              milestones.project_id      ──► projects.id  CASCADE
                                            milestones.owner_id        ──► users.id     SET NULL
                                            milestones.template_id     ──► project_templates.id SET NULL
projects (1) ──< (N) tasks                   tasks.project_id           ──► projects.id  CASCADE
milestones (1) ──< (N) tasks                 tasks.milestone_id         ──► milestones.id SET NULL
users ──< tasks ×4                           tasks.assignee_id ──► users.id RESTRICT (做的人)
                                            tasks.reviewer_id ──► users.id RESTRICT (审核的人)
                                            tasks.accepted_by / blocked_by ──► users.id SET NULL
tasks (1) ──< (N) task_updates               task_updates.task_id       ──► tasks.id  CASCADE · user_id ──► users.id RESTRICT
tasks (1) ──< (N) task_submissions           task_submissions.task_id   ──► tasks.id  CASCADE · user_id ──► users.id RESTRICT
tasks (1) ──< (N) task_time_logs             task_time_logs.task_id     ──► tasks.id  CASCADE · user_id ──► users.id SET NULL
tasks (1) ──< (N) task_extensions            task_extensions.task_id    ──► tasks.id  CASCADE
                                            requested_by ──► users.id RESTRICT · decided_by ──► users.id SET NULL
projects (1) ──< (N) task_delays             task_delays.project_id     ──► projects.id CASCADE
tasks (1) ──< (N) task_delays                task_delays.task_id        ──► tasks.id   SET NULL (任务删了，延误纪录还在)
                                            responsible_id ──► users.id SET NULL · recorded_by ──► users.id RESTRICT
```

### 1.E Campaign 与 brand task

```
users ──< campaigns ×2                       campaigns.opened_by / features_done_by ──► users.id SET NULL
campaigns >──< users  经过 campaign_members  campaign_members.campaign_id ──► campaigns.id CASCADE
                                            campaign_members.user_id     ──► users.id     CASCADE (role = pm | pic | designer)
campaigns >──< brands 经过 campaign_brands   campaign_brands.campaign_id  ──► campaigns.id CASCADE
                                            campaign_brands.brand_id     ──► brands.id    RESTRICT (go_live_at, deadline_at)
campaigns (1) ──< (N) campaign_features      campaign_features.campaign_id ──► campaigns.id CASCADE    (grid 的「行」)
campaign_rollouts = 一个 feature × 一个 brand（grid 的一格，UNIQUE(campaign_feature_id, brand_id)）
   campaign_rollouts.campaign_id         ──► campaigns.id          CASCADE
   campaign_rollouts.campaign_feature_id ──► campaign_features.id  CASCADE  (行)
   campaign_rollouts.brand_id            ──► brands.id             RESTRICT (列)
   campaign_rollouts.client_ok_by        ──► users.id              SET NULL (client approve)
   campaign_rollouts.copied_from_id      ──► campaign_rollouts.id  SET NULL (自己连自己：Copied from)
campaign_rollouts >──< users 经过 rollout_user   rollout_user.rollout_id ──► campaign_rollouts.id CASCADE · user_id ──► users.id CASCADE
campaign_rollouts (1) ──< (N) rollout_requirements  rollout_id ──► campaign_rollouts.id CASCADE · user_id ──► users.id SET NULL
                                                    copied_from_rollout_id ──► campaign_rollouts.id SET NULL
campaign_rollouts (1) ──< (N) rollout_logs   rollout_logs.rollout_id ──► campaign_rollouts.id CASCADE · user_id ──► users.id SET NULL
```

### 1.F 项目和 campaign 共用：连结、需求档案、前置条件

```
projects  (1) ──< (N) work_links            work_links.project_id   ──► projects.id  CASCADE  ┐ 只填其中一个
campaigns (1) ──< (N) work_links            work_links.campaign_id  ──► campaigns.id CASCADE  ┘ UNIQUE(…, kind)
projects / campaigns (1) ──< (N) work_requirements   project_id / campaign_id (CASCADE) · added_by ──► users.id SET NULL
projects / campaigns (1) ──< (N) prerequisites       project_id / campaign_id (CASCADE) · owner_id ──► users.id SET NULL
prerequisites (1) ──< (N) prerequisite_files         prerequisite_id ──► prerequisites.id CASCADE · added_by ──► users.id SET NULL
```

### 1.G 模板与设定

```
users ──< project_templates ×2      created_by / archived_by ──► users.id SET NULL
users ──< prerequisite_templates ×2 created_by / archived_by ──► users.id SET NULL
users ──< feature_library ×2        created_by / archived_by ──► users.id SET NULL
users ──< system_settings           updated_by ──► users.id SET NULL   (key + JSON value)
```

### 1.H 历史、Audit log、铃铛

```
projects  (1) ──< (N) activity_logs   activity_logs.project_id  ──► projects.id  CASCADE
campaigns (1) ──< (N) activity_logs   activity_logs.campaign_id ──► campaigns.id CASCADE
tasks     (1) ──< (N) activity_logs   activity_logs.task_id     ──► tasks.id     SET NULL
users     (1) ──< (N) activity_logs   activity_logs.user_id     ──► users.id     SET NULL
users     (1) ──< (N) audit_logs      audit_logs.user_id        ──► users.id     SET NULL
users     (1) ──< (N) user_notifications  user_notifications.user_id ──► users.id CASCADE
                                          link_type + link_id → task 或 brand task（没有 FK）
```

---

## 2. Primary Key 和 Foreign Key 总表

### 2.1 每个表的 Primary Key

除了 4 个，全部都是 `id BIGINT UNSIGNED AUTO_INCREMENT`。例外：`permission_role`（两栏合起来）、`sessions` / `cache` / `cache_locks` / `password_reset_tokens` / `job_batches`（Laravel 用字串当 key）、`migrations`（INT）。

| Group | Table | Primary Key | Type | What it is for |
|---|---|---|---|---|
| A | `roles` | `id` | BIGINT UNSIGNED | System Admin, CEO, GM, Product Team, Head of Dept, Partner, Staff, Client (Access Roles cards) |
| A | `users` | `id` | BIGINT UNSIGNED | Every sign-in account (staff and client PICs), password rules, lock, 2FA (Fortify) |
| A | `login_histories` | `id` | BIGINT UNSIGNED | Every sign-in / failed sign-in / lock / sign-out |
| A | `passkeys` | `id` | BIGINT UNSIGNED | Sign in with a passkey |
| A | `permissions` | `id` | BIGINT UNSIGNED | Menu pages + action rights (Access Roles rows) |
| A | `permission_role` | `role_id` + `permission_id` | BIGINT UNSIGNED + BIGINT UNSIGNED | N:M roles <-> permissions: the Page access switches |
| A | `remember_tokens` | `id` | BIGINT UNSIGNED | Remember this device (My profile > Remembered devices) |
| A | `security_logs` | `id` | BIGINT UNSIGNED | Password changed, email changed, 2FA on/off, devices signed out (who did it) |
| B | `departments` | `id` | BIGINT UNSIGNED | Back End, Front End, Mobile ... (Employees filter, Teams, Org chart). 2026-11-24: + `kind` (Delivery / Support), `color`, `head_id` → users SET NULL (Organization › Departments) |
| B | `employees` | `id` | BIGINT UNSIGNED | 1:1 job profile of a staff user: staff no., position, designation, department, reports to |
| B | `teams` | `id` | BIGINT UNSIGNED | People > Teams groups, each under one department |
| B | `team_members` | `id` | BIGINT UNSIGNED | Who is in which group (one group per person) and the team lead |
| C | `clients` | `id` | BIGINT UNSIGNED | Work > Clients |
| C | `brands` | `id` | BIGINT UNSIGNED | A client's brands, one per region (Neko89 VN ...) |
| C | `brand_domains` | `id` | BIGINT UNSIGNED | Domains of a brand with expiry / SSL dates |
| C | `client_contacts` | `id` | BIGINT UNSIGNED | 1:1 link: client PIC user <-> client company |
| D | `projects` | `id` | BIGINT UNSIGNED | Projects (Work list, project page) |
| D | `milestones` | `id` | BIGINT UNSIGNED | Project milestones (roadmap / timeline) |
| D | `tasks` | `id` | BIGINT UNSIGNED | Project tasks (My tasks, Tasks tab) |
| D | `project_members` | `id` | BIGINT UNSIGNED | N:M projects <-> users with a role: PM / PIC / Designer + confirmation |
| D | `task_delays` | `id` | BIGINT UNSIGNED | Record delay / blocker (PM / PIC / Designer only) |
| D | `task_extensions` | `id` | BIGINT UNSIGNED | Request extension and the approve / reject decision |
| D | `task_submissions` | `id` | BIGINT UNSIGNED | Submit the work for review (round, note, links) |
| D | `task_updates` | `id` | BIGINT UNSIGNED | Write update: daily progress % + note (also submit / return lines) |
| D | `task_time_logs` | `id` | BIGINT UNSIGNED | Time used: `work` (Start → Submit) and `blocked` (Blocked → Unblock) stretches; `ended_at` NULL = running (2026-11-24) |
| E | `campaigns` | `id` | BIGINT UNSIGNED | Campaigns (Work list, campaign page) |
| E | `campaign_brands` | `id` | BIGINT UNSIGNED | N:M campaigns <-> brands with go-live and deadline dates (grid columns) |
| E | `campaign_features` | `id` | BIGINT UNSIGNED | Feature rows of a campaign grid |
| E | `campaign_members` | `id` | BIGINT UNSIGNED | N:M campaigns <-> users with a role: PM / PIC / Designer |
| E | `campaign_rollouts` | `id` | BIGINT UNSIGNED | Brand task = one feature for one brand (grid cell, drawer, client Dashboard) |
| E | `rollout_logs` | `id` | BIGINT UNSIGNED | Brand task activity (stage moves, approvals) |
| E | `rollout_requirements` | `id` | BIGINT UNSIGNED | Requirements form, one row per saved version |
| E | `rollout_user` | `id` | BIGINT UNSIGNED | N:M brand tasks <-> users: who works on it |
| F | `prerequisites` | `id` | BIGINT UNSIGNED | Prerequisites card: things needed before development / go-live |
| F | `prerequisite_files` | `id` | BIGINT UNSIGNED | Files / links attached to a prerequisite |
| F | `work_links` | `id` | BIGINT UNSIGNED | Staging / Live link of a project or campaign |
| F | `work_requirements` | `id` | BIGINT UNSIGNED | Requirements card: files and links of a project or campaign |
| G | `project_templates` | `id` | BIGINT UNSIGNED | Templates > Project templates (milestones as JSON) |
| G | `feature_library` | `id` | BIGINT UNSIGNED | Templates > Campaign features (used by the campaign wizard) |
| G | `prerequisite_templates` | `id` | BIGINT UNSIGNED | Templates > Prerequisite templates (items as JSON) |
| G | `system_settings` | `id` | BIGINT UNSIGNED | Global Settings (2FA, session timeout, staff no. format, action levels) as key / JSON |
| H | `activity_logs` | `id` | BIGINT UNSIGNED | Project / campaign Activity tab, Overview, review history (accepted / returned) |
| H | `audit_logs` | `id` | BIGINT UNSIGNED | System > Audit log (cannot be edited or deleted) |
| H | `user_notifications` | `id` | BIGINT UNSIGNED | The bell |
| Z | `cache` | `key` | VARCHAR | Laravel cache (CACHE_STORE=database) |
| Z | `cache_locks` | `key` | VARCHAR | Laravel cache locks |
| Z | `failed_jobs` | `id` | BIGINT UNSIGNED | Failed queued jobs |
| Z | `jobs` | `id` | BIGINT UNSIGNED | Queued jobs (emails) |
| Z | `job_batches` | `id` | VARCHAR | Queued job batches |
| Z | `migrations` | `id` | INT UNSIGNED | Which migrations have run |
| Z | `password_reset_tokens` | `email` | VARCHAR | Forgot password email links |
| Z | `sessions` | `id` | VARCHAR | Laravel sign-in sessions (SESSION_DRIVER=database) |

### 2.2 全部 88 个 Foreign Key

按主题排列（A 登录 → H 历史）。**粗体**是删除规则。

| Table & Column | Links To | Relationship Type | On Delete | Purpose in UI |
|---|---|---|---|---|
| `users.role_id` | `roles.id` | Many-to-One | **RESTRICT** | Access Roles; which menu pages and actions the person has; Employees designation picks it |
| `login_histories.user_id` | `users.id` | Many-to-One | **SET NULL** | Sign-in history; Audit log "Sign-in" rows |
| `passkeys.user_id` | `users.id` | Many-to-One | **CASCADE** | Sign in with a passkey |
| `permission_role.permission_id` | `permissions.id` | Many-to-One (N:M link table) | **CASCADE** | Access Roles > Page access (page row) |
| `permission_role.role_id` | `roles.id` | Many-to-One (N:M link table) | **CASCADE** | Access Roles > Page access (role column) |
| `remember_tokens.user_id` | `users.id` | Many-to-One | **CASCADE** | My profile > Remembered devices |
| `security_logs.actor_id` | `users.id` | Many-to-One | **SET NULL** | Who did it (e.g. email changed by an admin) |
| `security_logs.user_id` | `users.id` | Many-to-One | **CASCADE** | Whose account the security event is about |
| `employees.department_id` | `departments.id` | Many-to-One | **SET NULL** | Employees Department filter; Teams; Org chart; Head of Dept scope |
| `employees.reports_to_id` | `users.id` | Many-to-One | **SET NULL** | Employees "Reports to"; Org chart reporting lines |
| `employees.user_id` | `users.id` | One-to-One | **CASCADE** | Employees page / My profile job details |
| `teams.department_id` | `departments.id` | Many-to-One | **RESTRICT** | Teams page: group under a department |
| `team_members.team_id` | `teams.id` | Many-to-One | **CASCADE** | Teams page members |
| `team_members.user_id` | `users.id` | One-to-One | **CASCADE** | Employees Team chip; team lead crown |
| `clients.account_manager_id` | `users.id` | Many-to-One | **SET NULL** | Clients > Account manager; client Dashboard "your account manager" |
| `brands.client_id` | `clients.id` | Many-to-One | **CASCADE** | Clients > brands; client sees only their own brands (portal pages) |
| `brand_domains.brand_id` | `brands.id` | Many-to-One | **CASCADE** | Clients > brand domains with expiry dates |
| `client_contacts.client_id` | `clients.id` | Many-to-One | **CASCADE** | Clients > PICs; which company a client user belongs to |
| `client_contacts.user_id` | `users.id` | One-to-One | **CASCADE** | The PIC's sign-in account |
| `projects.client_id` | `clients.id` | Many-to-One | **SET NULL** | New project client picker; Work list Client filter / column |
| `projects.features_done_by` | `users.id` | Many-to-One | **SET NULL** | "Features finished" chip tooltip |
| `projects.opened_by` | `users.id` | Many-to-One | **SET NULL** | Project header "opened by"; Waiting-for-confirmation bar |
| `projects.template_id` | `project_templates.id` | Many-to-One | **SET NULL** | New project "Start from template" |
| `milestones.owner_id` | `users.id` | Many-to-One | **SET NULL** | Milestone owner on the roadmap |
| `milestones.project_id` | `projects.id` | Many-to-One | **CASCADE** | Project > Milestones roadmap / timeline |
| `milestones.template_id` | `project_templates.id` | Many-to-One | **SET NULL** | Which template made the milestone |
| `tasks.accepted_by` | `users.id` | Many-to-One | **SET NULL** | Who accepted the work (Done) |
| `tasks.assignee_id` | `users.id` | Many-to-One | **RESTRICT** | My tasks; "Assigned to"; Time report; Overview reminders |
| `tasks.blocked_by` | `users.id` | Many-to-One | **SET NULL** | "Blocked since ... by X" note |
| `tasks.milestone_id` | `milestones.id` | Many-to-One | **SET NULL** | Task under a milestone; Request extension warns about the milestone due date |
| `tasks.project_id` | `projects.id` | Many-to-One | **CASCADE** | Project > Tasks tab; My tasks project column; project progress |
| `tasks.reviewer_id` | `users.id` | Many-to-One | **RESTRICT** | Tasks you review; Accept / Return; approves extensions |
| `project_members.project_id` | `projects.id` | Many-to-One (N:M link table) | **CASCADE** | Project PM / PIC / Designer |
| `project_members.user_id` | `users.id` | Many-to-One (N:M link table) | **CASCADE** | Managed by avatars; Waiting for your confirmation; who can manage |
| `task_delays.project_id` | `projects.id` | Many-to-One | **CASCADE** | Project Activity "Delays & blockers" |
| `task_delays.recorded_by` | `users.id` | Many-to-One | **RESTRICT** | Who recorded it (PM / PIC / Designer) |
| `task_delays.responsible_id` | `users.id` | Many-to-One | **SET NULL** | "Responsible (caused the delay)" |
| `task_delays.task_id` | `tasks.id` | Many-to-One | **SET NULL** | Delay on a task (Record delay) |
| `task_extensions.decided_by` | `users.id` | Many-to-One | **SET NULL** | Who approved / rejected (reviewer or PM / PIC) |
| `task_time_logs.task_id` | `tasks.id` | Many-to-One | **CASCADE** | Time used stretches of a task |
| `task_time_logs.user_id` | `users.id` | Many-to-One | **SET NULL** | Who pressed Start |
| `task_extensions.requested_by` | `users.id` | Many-to-One | **RESTRICT** | Who asked (staff) |
| `task_extensions.task_id` | `tasks.id` | Many-to-One | **CASCADE** | Request extension on a task |
| `task_submissions.task_id` | `tasks.id` | Many-to-One | **CASCADE** | Submit the work for review |
| `task_submissions.user_id` | `users.id` | Many-to-One | **RESTRICT** | Who submitted |
| `task_updates.task_id` | `tasks.id` | Many-to-One | **CASCADE** | Write update; "No update today" chip |
| `task_updates.user_id` | `users.id` | Many-to-One | **RESTRICT** | Who wrote the update |
| `campaigns.features_done_by` | `users.id` | Many-to-One | **SET NULL** | "Features finished" chip tooltip (recorded by) |
| `campaigns.opened_by` | `users.id` | Many-to-One | **SET NULL** | Campaign header "opened by X on date"; Work list search |
| `campaign_brands.brand_id` | `brands.id` | Many-to-One (N:M link table) | **RESTRICT** | Which brands are in a campaign (wizard step 1, Add brand) |
| `campaign_brands.campaign_id` | `campaigns.id` | Many-to-One (N:M link table) | **CASCADE** | Campaign brand go-live / deadline dates (grid header) |
| `campaign_features.campaign_id` | `campaigns.id` | Many-to-One | **CASCADE** | Grid rows (features); Add feature / Rename feature |
| `campaign_members.campaign_id` | `campaigns.id` | Many-to-One (N:M link table) | **CASCADE** | Campaign PM / PIC / Designer (Project team card) |
| `campaign_members.user_id` | `users.id` | Many-to-One (N:M link table) | **CASCADE** | Managed by avatars; who can manage the campaign |
| `campaign_rollouts.brand_id` | `brands.id` | Many-to-One | **RESTRICT** | Grid column; client sees it when brand.client_id is theirs |
| `campaign_rollouts.campaign_feature_id` | `campaign_features.id` | Many-to-One | **CASCADE** | Grid row of the brand task |
| `campaign_rollouts.campaign_id` | `campaigns.id` | Many-to-One | **CASCADE** | Brand tasks of a campaign (grid, list, client pages) |
| `campaign_rollouts.client_ok_by` | `users.id` | Many-to-One | **SET NULL** | "Approved by client" in Client testing |
| `campaign_rollouts.copied_from_id` | `campaign_rollouts.id` | Many-to-One (self) | **SET NULL** | "Copied from" in the brand task drawer |
| `rollout_logs.rollout_id` | `campaign_rollouts.id` | Many-to-One | **CASCADE** | Brand task drawer Activity |
| `rollout_logs.user_id` | `users.id` | Many-to-One | **SET NULL** | Who moved it; client "Last updated" |
| `rollout_requirements.copied_from_rollout_id` | `campaign_rollouts.id` | Many-to-One | **SET NULL** | Requirements copied from another brand |
| `rollout_requirements.rollout_id` | `campaign_rollouts.id` | Many-to-One | **CASCADE** | Requirements form versions and change history |
| `rollout_requirements.user_id` | `users.id` | Many-to-One | **SET NULL** | "Version 2 · Minh Anh"; Last updated |
| `rollout_user.rollout_id` | `campaign_rollouts.id` | Many-to-One (N:M link table) | **CASCADE** | Brand task team |
| `rollout_user.user_id` | `users.id` | Many-to-One (N:M link table) | **CASCADE** | "Assigned to"; who can move the brand task |
| `prerequisites.campaign_id` | `campaigns.id` | Many-to-One | **CASCADE** | Campaign > Prerequisites card |
| `prerequisites.owner_id` | `users.id` | Many-to-One | **SET NULL** | Prerequisite owner |
| `prerequisites.project_id` | `projects.id` | Many-to-One | **CASCADE** | Project > Prerequisites card |
| `prerequisite_files.added_by` | `users.id` | Many-to-One | **SET NULL** | Who added the file |
| `prerequisite_files.prerequisite_id` | `prerequisites.id` | Many-to-One | **CASCADE** | Files / links on a prerequisite |
| `work_links.added_by` | `users.id` | Many-to-One | **SET NULL** | Who added the link |
| `work_links.campaign_id` | `campaigns.id` | Many-to-One | **CASCADE** | Campaign Staging / Live link pills |
| `work_links.project_id` | `projects.id` | Many-to-One | **CASCADE** | Project Staging / Live link pills |
| `work_requirements.added_by` | `users.id` | Many-to-One | **SET NULL** | Who uploaded it |
| `work_requirements.campaign_id` | `campaigns.id` | Many-to-One | **CASCADE** | Campaign Requirements card |
| `work_requirements.project_id` | `projects.id` | Many-to-One | **CASCADE** | Project Requirements card |
| `project_templates.archived_by` | `users.id` | Many-to-One | **SET NULL** | Templates > Archive |
| `project_templates.created_by` | `users.id` | Many-to-One | **SET NULL** | Templates card "by X" |
| `feature_library.archived_by` | `users.id` | Many-to-One | **SET NULL** | Templates > Features archive |
| `feature_library.created_by` | `users.id` | Many-to-One | **SET NULL** | Templates > Features "by X" |
| `prerequisite_templates.archived_by` | `users.id` | Many-to-One | **SET NULL** | Templates > Prerequisites archive |
| `prerequisite_templates.created_by` | `users.id` | Many-to-One | **SET NULL** | Templates > Prerequisites "by X" |
| `system_settings.updated_by` | `users.id` | Many-to-One | **SET NULL** | Global Settings: who changed it |
| `activity_logs.campaign_id` | `campaigns.id` | Many-to-One | **CASCADE** | Campaign > Activity tab |
| `activity_logs.project_id` | `projects.id` | Many-to-One | **CASCADE** | Project > Activity tab; Overview |
| `activity_logs.task_id` | `tasks.id` | Many-to-One | **SET NULL** | Activity row opens the task |
| `activity_logs.user_id` | `users.id` | Many-to-One | **SET NULL** | Activity "who"; Activity person filter |
| `audit_logs.user_id` | `users.id` | Many-to-One | **SET NULL** | Audit log Who column and filter |
| `user_notifications.user_id` | `users.id` | Many-to-One | **CASCADE** | The bell |

---

## 3. 完整 MySQL 8.4 `CREATE TABLE` SQL

在 **[`docs/db-schema.sql`](db-schema.sql)**（994 行）。内容：

- 每个表上面一行说明它是做什么的，按上面的 A–H、Z 主题排。
- 每个 `id` 都是 `BIGINT UNSIGNED NOT NULL AUTO_INCREMENT` + `PRIMARY KEY (`id`)`。
- 每个栏位的类型、`NOT NULL` / `DEFAULT`、全部 index / UNIQUE、全部 `CONSTRAINT … FOREIGN KEY … REFERENCES … ON DELETE …`。
- 状态类栏位后面的注解写了可以用的值，例如：

```sql
CREATE TABLE `tasks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id` BIGINT UNSIGNED NOT NULL,
  `milestone_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `assignee_id` BIGINT UNSIGNED NOT NULL,
  `reviewer_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'Not started',   -- 'Not started','In progress','In review','Rework','Paused','Blocked','Done'
  `priority` VARCHAR(10) NOT NULL DEFAULT 'normal',   -- 'urgent','normal','low'
  `progress` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `due_date` DATE NOT NULL,
  `created_on` DATE NOT NULL,
  `started_on` DATE NULL DEFAULT NULL,
  `started_at` DATETIME NULL DEFAULT NULL,
  `submitted_at` DATETIME NULL DEFAULT NULL,
  `done_on` DATE NULL DEFAULT NULL,
  `accepted_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `accepted_on` DATE NULL DEFAULT NULL,
  `rework_count` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `recorded_minutes` INT UNSIGNED NOT NULL DEFAULT 0,
  `previous_status` VARCHAR(20) NULL DEFAULT NULL,   -- a tasks.status value (status before Paused; "Blocked" = was turned into a flag by migration 2026_11_25_000001)
  `blocked_category` VARCHAR(255) NULL DEFAULT NULL,   -- 🚩 flag (2026-11-25): blocked_* = the problem raised; filled = red row, status unchanged
  `blocked_note` TEXT NULL,
  `blocked_since` DATE NULL DEFAULT NULL,
  `blocked_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `unblock_requested_at` DATETIME NULL DEFAULT NULL,   -- Request unblock: when the person asked (2026-11-24); cleared on Unblock (no longer used since 2026-11-25)
  `group_key` VARCHAR(40) NULL DEFAULT NULL,
  `from_template` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tasks_accepted_by_foreign` (`accepted_by`),
  KEY `tasks_assignee_id_status_index` (`assignee_id`, `status`),
  KEY `tasks_blocked_by_foreign` (`blocked_by`),
  KEY `tasks_due_date_index` (`due_date`),
  KEY `tasks_milestone_id_foreign` (`milestone_id`),
  KEY `tasks_project_id_foreign` (`project_id`),
  KEY `tasks_reviewer_id_foreign` (`reviewer_id`),
  CONSTRAINT `tasks_accepted_by_foreign` FOREIGN KEY (`accepted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tasks_assignee_id_foreign` FOREIGN KEY (`assignee_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `tasks_blocked_by_foreign` FOREIGN KEY (`blocked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tasks_milestone_id_foreign` FOREIGN KEY (`milestone_id`) REFERENCES `milestones` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tasks_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tasks_reviewer_id_foreign` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

- `users` 的 2FA 栏位：`two_factor_secret`、`two_factor_recovery_codes`、`two_factor_confirmed_at`；登录安全：`must_change_password`、`failed_login_count`、`locked_at`、`last_login_at`、`last_login_ip`。
- 只能在**空的**数据库跑（档案开头 `SET FOREIGN_KEY_CHECKS = 0`，因为表是按主题排，不是按依赖排）。系统本身还是用 `php artisan migrate` 建表。

## feature_tasks (campaign feature to-dos, 2026-12-10 / 2026-12-11)
`campaign_feature_id`, `name`, `description`, `assignee_id`, `due_date`, `status` (TaskStatus value: Not started / In progress / In review / Rework / Done), `submitted_at`, `rework_count`, `return_note` (why it was returned or reopened), `submit_note` + `submit_links` (what was delivered, links), `progress`, `started_at` + `recorded_minutes` (the time clock), `blocked_*` (the flag), `ext_*` (a pending extension request), `done_at` (accepted on), `done_by`, `created_by`. Life: `App\Support\FeatureTaskFlow`.
`feature_task_updates`: the history of one feature task (`kind`: update, start, submit, accept, return, reopen, flag, unflag, ext, ext-yes, ext-no; `progress`, `note`, `user_id`).
