# PMS-live 进度

## 登录系统（2026-11-20）✅ 完成
详细说明见 [login-system.md](login-system.md)。
- 员工和客户共用一个登录页，只用 username + 密码，登录后自动分辨类型（员工 → Overview，客户 → Requirements forms）
- 2FA（TOTP + QR + recovery codes）、Forgot password（2026-11-21 起以 **email** 申请，token 有时效且只能用一次）、Remember me（只存 hash，30 天过期，可以撤销）
- 密码错 **3 次 → Account 自动关掉**（2026-11-21 起，System Admin 例外）、停用的账号不能登录、第一次登录必须换密码（mock 的「Choose your password」）
- 登录页拿掉了 demo 区，不显示任何 demo 账号或密码
- 新表：roles、permissions、permission_role、departments、employees、clients、client_contacts、remember_tokens、login_histories、security_logs
- 新页面：Overview（员工首页，照 mock）、Requirements forms（客户首页，照 mock，目前没有表单）、Forgot / Reset / Choose password
- 测试：`php artisan test` → 56 passed（2026-11-22 全部页面一起：164 passed）

## Phase 0（2026-11-20）✅
- Laravel 13 + Livewire 4 + Flux + Fortify；当时用 MySQL 8.4.13（端口 3307），2026-11-22 起本地改用 XAMPP MariaDB（3306），见「本地设定」
- My tasks 页面 + 所有弹窗

## My profile（2026-11-22）✅ 照 mock 重做
- 两张 mock 卡片（个人 / Job、Sign-in）+ Two-factor authentication、Remembered devices；Change password 弹窗（边打边检查现在的密码、Generate strong password）。详见 login-system.md。

## System › Audit log、Access Roles（2026-11-22）✅
- `/audit-log`：只读，照 mock（筛选、排序、详细抽屉、Export CSV）；登录 / 登出纪录也合并在里面。
- `/access-roles`：每个角色的页面权限开关 + 每个动作的等级（Off / On / All / Own department / Only their own），可以 Reset to default；所有改动写进 Audit log。

## Employees 完整版（2026-11-22）✅
- `/employees`：照 mock 的表格（搜索、部门 / 职级 / **Status** / Account 筛选、点标题排序、分页）、team lead 的皇冠、**勾选 + 批量栏**（Export CSV、Account on、Account off — 自己的账号会跳过）、**Export CSV**、Quick view（Reports to、Type、Started 几年、Job description、「Reports to them」可以点）。
- **Add employee**（`/employees/new`）：编号照 Global Settings 的格式、username 自动产生、账号开着 + 一次性临时密码弹窗（第一次登录必须换密码）。
- **Edit employee**：加了 Reports to（不能绕成圈）、Employment type、Status、Start date、Job description。
- **Import CSV**（`EmployeeImport`）：照 mock 的 13 栏格式、Blank template、上传 .csv、Column reference、Validate（新增 / 更新 / 有错误，每行写出原因）、Import（两轮：先建人 / 更新，再设 Reports to 和 group）、新人的临时密码只显示一次（Copy all）。安全上和 mock 不同的地方见 ui-standards #12。
- 新栏位（migration 已跑在 MariaDB，跑之前备份 `D:\Users\lcw\pms-backups\pms-mariadb-before-teams-2026-11-22.sql`）：employees 的 `reports_to_id`、`employment_type`、`status`、`joined_on`、`job_description`；新表 `teams`、`team_members`。
- 权限：照 Access Roles（Add / edit：All 或 Own department；Import：On；Account：On）。System Admin 和 Partner 不在列表里（照 mock）。
- My profile 的 Job 卡片也显示 Status、Team、Reports to、Employment type、Started。

## Teams、Organization Chart（2026-11-22）✅
- `/teams`：每个 group 一张卡片（成员、team lead 皇冠、Reports to）；**New group / Edit group** 弹窗（名称、部门、每个人：In group · Team lead · Reports to）；直接在卡片上设 / 取消 team lead、移出 group、删除 group（都先问）。规则：Intern / Junior 1–2 不能当 team lead；一个人只能在一个 group（勾了会从旧的 group 移过来）；Reports to 不能绕成圈；**Product Team 固定**（不能改、删、再建）。谁能改：Access Roles 的「Manage groups and team leads」（All / Own department）。
- `/org-chart`：两个 tab — **By department**（CEO → GM，每个部门：Head of Dept、各 group、Not in a group）和 **Reporting lines**（照 Reports to 画的树，缩放、Fit to width、拖拉移动、滚轮缩放、**Export PNG / JPG / PDF**，导出会写进 Audit log）。
- 导出用的 library（`html-to-image`、`jspdf`）用 npm 装进项目（mock 是用 CDN），只有按 Export 才会载入；`npm audit` 0 个漏洞。

## Clients（2026-11-22）✅
- `/clients`：照 mock，每个 client 一张卡片（状态、note、Account manager、Campaigns、Brands、PICs）；搜索 client / brand / PIC。
- **Add / Edit client**（名称不能重复、Account manager、Active / Inactive、note）；**Inactive 的 client，它的 PIC 不能登录**（已登录的也会被登出）。**Delete client**：只有 Inactive、要打公司名称确认 + 原因，brands 和 PIC 账号一起删除。
- **Brands**：Add brand（brand + region，同一个 brand 同一个 region 只能属于一个 client）、**Manage domains**（Live / Staging / Other、Primary、domain / SSL 到期日，30 天内到期会显示 ⚠）、Edit brand、Remove brand。
- **PICs**：Add PIC（临时密码只显示一次，第一次登录要换）、Edit PIC（名字、职称、email）、Reset password、Unlock、Remove（要先 switch off）。勾选后批量：Reset password、Unlock、Switch off、Switch on。
- **客户跟员工一样用 username + 密码**（不用 mock 的 4 位数 PIN；同一套密码规则、错 3 次锁住）。你决定（2026-11-22），见 ui-standards #15。
- 新表 `brands`、`brand_domains`（migration `2026_11_22_000003` **已在 MariaDB 跑**，之前备份 `D:\Users\lcw\pms-backups\pms-mariadb-before-brands-2026-11-22.sql`）；mock 的 9 个 brand 已加（`BrandsSeeder`）。
- Campaigns 栏显示这个 client 的 brand 在哪些 campaign（紫色 chip，点了打开 campaign）。**还在 campaign 里的 brand 不能 Remove**，client 也不能 Delete（先从 campaign 拿掉）。

## Templates（2026-11-22）✅
- `/templates`：Project templates（rename、archive 要原因、restore）、Prerequisite templates（New / Edit：每行一个 item，最多 50 个）、Campaign features（add / rename / archive / restore，显示用在几个 campaign）。谁能改：Access Roles 的「Manage templates」。
- 新表：`project_templates`、`prerequisite_templates`、`feature_library`（migration `2026_11_22_000004`）。Demo 资料在 `TemplatesSeeder`。

## Projects & Campaigns（2026-11-22）✅
- `/work`：项目 + campaign 一起列（6 个数字卡、10 个 tab、搜索 / client / manager 筛选、勾选批量、Export CSV、手机变卡片）、每行的 ⋯ 选单（confirm、edit、hold、restart、archive、restore、delete…）。
- **New project**（选 template、PM / PIC / designer、prerequisites、requirements 链接和文件）→ `/projects/{id}`：Overview（阶段条、团队、staging / live 链接、requirements、prerequisites）、Milestones（列表 / timeline / roadmap）、Tasks（同 My tasks 的表格和弹窗）、Activity。Save as template。
- **New campaign**（5 步：名称 → brands + 每个 brand 的 go-live / deadline → features → 谁拿哪个 feature → review + prerequisites）→ `/campaigns/{id}`：Overview（阶段、团队、日程）、**Brand tasks**（Grid / List、筛选、点格子打开右边抽屉：下一步 Start → Client testing（要 https 测试链接）→ Scheduled → Live、On hold、Move back、Edit details、History；`+` 快速加给另一个 brand（可以复制 requirements）；批量改状态 / 移日期 / 指派 / hold）、Activity。
- **客户的 requirements form**：`/req/{id}`（员工和那个 brand 的 client PIC 都能开；每次 Save 存成新版本，旧版本不能改；Client testing 时客户可以「Looks good, approve」，客户再改会要重新 approve）。客户首页 `/portal` 列出自己 brand 的 campaign 和 brand tasks。
- 文件放在 private disk，只能透过 `/work-files/...` 下载（会检查能不能看这个项目）。
- 新表 / 新栏位：migration `2026_11_22_000005_create_work_tables.php`（projects 加栏位、campaigns、campaign_members / brands / features、campaign_rollouts、rollout_user、rollout_requirements、rollout_logs、work_requirements、prerequisites、prerequisite_files、work_links、user_notifications）。Demo campaign「Christmas Event」（20 个 brand tasks）在 `CampaignsSeeder`。
- ❓ mock 没有「从 campaign 拿掉 brand task / feature」的按钮，所以没做。

## Time report（2026-11-22）✅
- `/time`：照 mock（每个任务从 Start 到 Submit 的工作时间，Mon–Fri 10:00–18:00，午餐 12–13）。CEO / GM / System Admin 看全部，Head of Dept 看自己部门，其他人只看自己。

## 通知铃铛、menu 数字、Overview（2026-11-22）✅
- 🔔（sidebar 上方；手机在页首）：红色数字 = **Waiting for you** + 没读的 **Updates**。按了打开面板（Esc 或点外面关闭），**Mark all as read**，点一项就打开那个东西（项目、campaign、brand task 抽屉、任务的 View 弹窗）并标成已读。
- **Waiting for you** 是即时算的（`App\Support\Waiting`）：要 confirm 的项目、要 review 的任务、extension 申请、blocked、自己迟了 / 今天还没写 update、客户已 approve 要排 go-live、30 天内要 go-live 但没人的 brand task。**没人处理会往上报**：2 个工作天 → Head of Dept、3 → GM、5 → CEO。
- **Updates** 存在 `user_notifications`（谁做了什么跟你有关，照 mock 的通知表）。Demo 资料：`NotificationsSeeder`。
- Menu 数字：Overview = waiting for you、Projects & Campaigns = 要 confirm 的项目、My tasks = 迟了或今天还没写 update。
- Overview 加上 mock 的 **Reminders**、**Waiting for my action** 数字卡、**Due soon**（含 brand tasks）、Coming up 的 **Go-live**、My projects 也列 campaign、Recent activity 也有 campaign。
- 顺手修了一个旧 bug：任务表格每行的按钮 loop 盖掉了 `$modal`，有时打开的弹窗不对（例如按 View 却出现 Record delay）。

## MariaDB 上线检查（2026-11-22）✅
- 备份 `D:\Users\lcw\pms-backups\pms-mariadb-before-templates-work-2026-11-22.sql` → **migration 000004、000005 已在 MariaDB 跑** → 加了 mock 的 templates（`TemplatesSeeder`：3 + 2 + 9）→ 再备份 `pms-mariadb-after-templates-work-2026-11-22.sql`。
- 决定（你，2026-11-22）：**Demo 的 Christmas Event campaign（`CampaignsSeeder`）和示范通知（`NotificationsSeeder`）不加进 MariaDB**，只在测试和本地 demo（SQLite）用。
- MariaDB 检查：副本 database `pms_check` + `tests/Smoke/MariaDbCheckTest.php`（只在 `pms_check` 跑，做完还原）→ 4 passed。真的 server :8000 17 页都正常。
- 报告：`docs/reports/PMS-golive-check-report-2026-11-22.pdf`（问题清单）、`docs/reports/PMS-steps-guide-2026-11-22.pdf`（步骤）。

## Start button + Time used 照 mock（2026-11-24）🟡 代码 + 测试好了，migration 还没在 MariaDB 跑
- **▶ Start**：Not started 只有 Start（不能写 update / submit）；In progress 没有 Start；**被退回 Rework 后再出现一次 Start**（还没按之前不会提醒「No update today」，状态还是红色 Rework）。只有自己的任务能按。批量 Start 也一样。
- **计时**：新 table `task_time_logs`（`work` = Start → Submit；`blocked` = Blocked → Unblock，第 ② 步会用）。Time used = 所有 work 时间加起来，扣掉里面 blocked 的时间（Mon–Fri 10–12、13–18）。Review 等待的时间不算。My tasks、Task view、Time report 都用 `Task::usedMinutes()`。
- 旧任务（没有 time log）照旧算法：started_at → submit。它们 Rework 再 Start 时，系统会先把旧的那段时间写进 log，旧的时间不会丢。
- Time used 用工作天显示（`2.4 days`），tooltip 是准确时间（`14h 1m of working time`）。Migration 已在 MariaDB（3307）跑（2026-11-24，先备份）。
- ✅ ② **Report blocked work**（2026-11-24）：一个 🚩 在 Request extension 右边（staff = Report blocked；PM / PIC / Designer = Record delay）。Blocked 时间不算 Time used；PM + PIC 收到 bell；Unblock 只给 PM / PIC / Designer，做任务的人也会收到 Unblocked。详见 ui-standards #28。**Email 通知还没做**（系统还没有通知 email）。
- ✅ **选人的下拉可以搜索**（2026-11-24，照 mock「Nicer drop-downs」）：新的 `<x-pick>`（`resources/views/components/pick.blade.php` + `pms.js` 的 Alpine `pick`）。共用的 `people-pick`（Assign to、Project Managers、PIC、Designers、Members、Who works on it、Brands、Add these people）和 Edit task 的 Assigned to / Reviewer 都换了：超过 7 个选项会出现 Search...，可以搜名字 / 职位 / 部门，↑ ↓ Enter 选，Esc 只关下拉。上线前要 `npm run build`。
- ✅ **Members 先加，Assign to 只列项目的人**（2026-11-24，照 Meridian，ui-standards #29）：Members + PM / PIC / Designer，不列 Leadership（CEO / GM）。MariaDB（2026-11-24，先备份 `pms-mariadb3307-before-add-members-2026-11-24.sql`）：已经有任务的人一次加成 member，共 10 人（Client website rebuild 6、Mobile app phase 2 1、Staff portal upgrade 2、Booking system 1），每个项目 Activity 写「Members updated」，没有发通知。Leon Ong / Ah Fa（Leadership）没加，他们原本的任务不变。WordPress migration、Support portal revamp、Booking integration 还没有 member（会看到黄色提示）。
- ✅ **Request unblock**（2026-11-24，ui-standards #28）：Blocked 时 Request extension 变成 🔓 Request unblock → PM / PIC / Designer 收到 bell + Waiting for you → 他们按 Unblock。新栏位 `tasks.unblock_requested_at`（migration 000002，已在 MariaDB 3307 跑，先备份 `pms-mariadb3307-before-unblock-requested-2026-11-24.sql`）。
- ✅ **Team lead**（2026-11-24，ui-standards #34）：Access role「Head of Dept」改名「Team lead」（migration 000003），role 跟着 Teams 的皇冠走。MariaDB（先备份 `pms-mariadb3307-before-team-lead-2026-11-24.sql`）：Gan Siong Yi、Tee Chien Yap、Angie 在自己部门的 group 戴上皇冠；7 个戴皇冠的 Senior Staff → Team lead；现在 11 个 Team lead 全部有皇冠。Org chart 只显示 👑。另外今天：Record delay 5 个栏位、History 开关、← Back、Templates New 二选一、My profile 页首拿掉 Change password（ui-standards #32、#33）。
- ~~③ 少于 2 天可以改 due date~~（2026-11-25 拿掉了）— 原本：- ✅ ③ **少于 2 天可以改 due date**（2026-11-24，ui-standards #30）：Unblock、Return for rework、Reopen 时，如果剩不到 2 天（或已经迟了），弹窗问「Give more time?」+ 可选的 New due date（不能是过去、不能超过 milestone；milestone 已经过了就不能改）。Extension：申请和 approve 都不能超过 milestone，**不再自动推后 milestone**。不用改 database。

## Reports to、System access（2026-11-24）✅
- **Reports to**（ui-standards #35）：team lead → GM / CEO；其他人 → 同部门戴皇冠的人 + Head of Dept / Senior 2 / Senior 1（部门没皇冠再加 GM / CEO）。MariaDB 有 4 个旧的上司不符合，没有自动改。
- **System access**（#36、#37）：Add / Edit employee 的 None / System Admin（只有 System Admin 能改）。System Admin 一样做项目工作（tang 也是 PIC，可以被选成 PIC / Designer）。不共用账号。
- 更新（2026-11-24 稍后）：**System maintainer 拿掉了**（你不要了）。migration 000006 删掉 maint role 和它的页面权限（只在没人用时删；MariaDB 上没有人用）。✅ 已在 MariaDB 跑（先备份 `pms-mariadb3307-before-remove-maintainer-2026-11-24.sql`）。Departments / Designations 只有 System Admin 能改。
- MariaDB（先备份 `pms-mariadb3307-before-system-maintainer-2026-11-24.sql`）：migration 000004 已跑；**tang → WordPress / Senior 2**，保留 System Admin。⚠ MariaDB 上 System Admin **没有**被要求 2FA（Global Settings 被关了），上线前建议打开。
- ✅ **Organization › Departments、Designations**（ui-standards #40）：migration 000005 已在 MariaDB 跑（先备份 `pms-mariadb3307-before-departments-2026-11-24.sql`）。部门有 Type / 颜色 / Head（Gan Siong Yi、Tee Chien Yap、Wong Wei Yee、Angie）；Admin、Customer Service = Support。System Admin 可以改，CEO / GM 只能看。
- ✅ **Add task：PIC 决定 Assign to**（ui-standards #41，2026-11-25）：Reviewer 改名 PIC（只能选项目的 PIC），字段顺序 Task name → PIC → Due date → Priority → Assign to；Assign to 只列 PIC 部门的人，不用再加 members。Edit task、批量 Reassign 同样规则。没有改数据库。
- ✅ Milestones task table 不再左右滚动（#42）；全系统日期改成 **23/11/26**（#43），时间照旧 24 小时制。
- ✅ **拿掉 Reopen 和 New due date (optional)**（ui-standards #44，2026-11-25）：Done 的任务不能再送回去；Unblock / Return 不再问新日期。
- ✅ **🚩 改成插旗，不锁住**（ui-standards #45，2026-11-25）：状态不变、照常计时、整行变红，Problem solved 拿掉红旗。migration 2026_11_25_000001 把 MariaDB 上 3 个 Blocked 任务改回原本状态并保留红旗（待执行）。
- ✅ **排序 + 自动同步 + bell 旁边弹出卡片**（ui-standards #46、#47，2026-11-25）：🚩 → 今天到期 / 迟了 → 其他；每 1 秒检查 /sync（config pms.sync_seconds）；新通知弹出、每天一张 Today 卡；每个 task 动作通知 做事的人 + PIC + PM + Designer（补上了以前没发的 Submit / Accept / Return / Extension / Edit 通知）。Overview 页面（不是 Livewire）还不会自动刷新，只有 bell 和弹出卡片会。
- ✅ **🚩 只有一个 Flag**（ui-standards #48，2026-11-25）：Record delay / blocker 拿掉；所有人都是 Cause + What happened。

## 速度（2026-11-24）✅ 第一轮
- **主要原因**：`TaskList` 和 `Employees` 各有一个叫 `all()` 的方法，盖掉了 Livewire 自己的 `Component::all()`，每次点击 Livewire 会把整个清单重新查 ~6 次。改名成 `allTasks()` / `people()`。
- Milestones：每个任务另外查 time logs 和 project（任务越多越慢）→ 一次载入。`Org::departments()` 每个人查一次 → 每个 request 一次。
- 结果：My tasks 打开 View 106 → 40 个 query、关弹窗 / 换 tab 88 → 22、Milestones（20 倍资料）342 → 14。`tests/Feature/SpeedGuardTest.php` 防止再变慢。
- 还没做：清单仍然一次载入全部任务再分页（资料很多时要改成 SQL 分页）；本地用 `php artisan serve`（Windows 一次只处理一个 request）、Session / Cache 用 database。
- **第二轮（「要按两次」）**：你的 log 里有 500 错误。① Milestones / Activity 页面的任务弹窗（popups-only TaskList）在页面重画时拿到 `heading / sub = null`，型别是 string 就当掉 → 那一下点击没反应（今天加 Accept 后才会发生）。改成可以是 null，加了测试。② 今天改名 `all()` 之后，还开着的旧页面点一下会 500 一次，重新整理页面就好。③ 开发时 Vite `refresh: true` 会在改档案时重新载入页面；清 view cache 后第一次要重新编译。Server 端每页 15–85 ms、MariaDB 每个 query 约 0.1 ms。

## Staging 上线准备（2026-11-26 → 12-01）✅ branch `dev-staging`
Staging：**https://pms.smartsitecp.com**（cPanel，前面有 Cloudflare），文件夹 `/home/cpadmin99/public_html/pms.smartsitecp.com`，document root 指到 `public/`。完整步骤见 [DEPLOY-STAGING.md](DEPLOY-STAGING.md)。
- **PHP 8.3 也能跑**：`composer.json` 加 `config.platform.php = 8.3.0` → Symfony 从 8.1 降到 7.4 LTS（8.3 / 8.4 都能用）。XAMPP dump 的 8 个 `uuid` 栏位改成 `char(36)`（MariaDB 10.7 以下没有 uuid 型别）。
- **项目根目录锁住**：根目录 `.htaccess` 全部拒绝（项目放在 public_html 里面），`public/.htaccess` 再开放；`vendor.zip`、`public/*.zip`、`scripts/deploy.env` 不进 git。
- **全部走 HTTPS**（Cloudflare 后面 server 收到的是 http）：`APP_URL` 是 https 时 `URL::forceScheme('https')`；`TRUSTED_PROXIES=cloudflare` 只信 Cloudflare 的 IP 段（真正的访客 IP + https）；新的 `ForceHttps` middleware 把每个 http 请求转到 https（GET 301、表单 308），有 HSTS；代理已标示 https 的请求不再转，所以不会无限转圈。修好了 `/sync` 的 Mixed Content、Livewire 按钮没反应、Profile › Change password 没反应（同一个原因）。
- **自动部署**：`scripts/deploy.sh`（cron 每 15 分钟）`git fetch` → 有新 commit 才：maintenance mode → `git reset --hard` → 需要时才 `composer install` / `npm ci && npm run build` → `migrate` → `optimize` → up。任何一步失败就**回到上一个版本**，而且同一个坏的 commit 不会每 15 分钟重试（`--force` 才再试）。记录写在 `storage/logs/deploy/`（`scripts/deploy-record.php`，纯 PHP）。在 sandbox 测过：没变化、新 commit + build、坏 migration 回滚、跳过坏 commit、修好后部署。
- **Global Settings 分 4 个 tab，每个有自己的网址**（`/global-settings/{general|security|system|deployments}`，`/global-settings` = General；旧的 `/deployments` 转过去；不认识的 tab 404）。权限照 Global Settings（`settings`）；migration 000001 加的 `deploys` 页面权限，000002 又拿掉。
  - **General**：公司名称、短句、Logo 字母、**Help contact**（登录页和账号被关的讯息会显示）；**Timezone**；Employee numbers。
  - **Security**：2FA、Must use 2FA、Session timeout、**最短密码**（8 / 10 / 12 / 14 / 16，所有显示密码规则的地方跟着变）、**错几次关账号**（3 / 5 / 10，System Admin 照旧不会被关）。
  - **System**（只读）：版本、PHP、Laravel、database、cache / session / queue / mail，加上白话的 **Health checks**（https、错误细节有没有藏起来、文件夹能不能写、前端有没有 build、自动部署、email）。
  - **Deployment**：现在跑的版本、cron 最后检查、每次部署（commits、步骤、完整 output）。
- **时区改成新加坡**（你，2026-12-01）：`config/app.php` 预设 `Asia/Singapore`，Global Settings › General 存的值优先（`AppServiceProvider::applySettings()`）。以前系统用 UTC，**migration 000003 把系统自己记的时间一次加 8 小时**（登录、历史、任务时间……），**人打进去的时间不动**（`campaign_brands.go_live_at`、`deadline_at`、`campaign_rollouts.publish_at`，见 `App\Support\TimeShift::KEEP`）。之后在 General 换时区也会照同样方法移动。本地 MariaDB 已跑（没有先备份）：最后一次登录 03:50 → 11:50。旧的 `ClientWorkTest::test_tabs_follow_meridian` 失败就是时区造成的，现在通过。
- **每个按钮都有「处理中」**：Livewire 点下去的按钮变淡、图示转圈；超过 0.25 秒页面顶端有一条蓝色进度条（背景的 /sync 不会出现）。Deployment › Refresh 显示「Read at 时间」+ toast。
- **白话讯息**（你，2026-12-01：让不懂技术的人也看得懂）：
  - Audit log：每一笔多一句「What happened」（`App\Support\AuditStory`，例如「Tang switched off the account of Syndy · LN-0035. They can no longer sign in.」），显示在列表、详细抽屉最上面、CSV 新栏位，也可以搜索；旧的纪录也有。
  - Deployments：列表一句短的（`Deployments::headline`，例如「Stopped at "Database" · went back to the previous version」），抽屉一段完整说明（`Deployments::story`：改了什么、做了哪些步骤、多久、失败时要做什么）；连不到 GitHub 也有白话说明。
- **Node 20 也能 build**（你，2026-12-01）：拿掉 `vite-plus`（要 Node 22.18+），改用一般的 **Vite 8.4**；`concurrently` 10 → 9.2。现在要 **Node 20.19+ 或 22.12+**（`package.json` 的 `engines`；24 最好）。用官方 Node 20.19.0 测过：干净的 `npm ci` 没警告，build 出来的 `public/build` 跟 Node 24 **一个 byte 都不差**。`deploy.sh` 也接受 20.19+，会找 cPanel 的 Node 20 / 22 / 24，或 `scripts/deploy.env` 的 `NODE_DIR`。
- **每个密码栏位都有 👁 显示 / 隐藏**（你，2026-12-01）：共用的 `<x-pw-eye for="id" />`（眼睛 ↔ 眼睛加斜线），登录页、客户登录、Choose / Reset password 的两个栏位、Confirm password、My profile 的 Change password（3 个）和确认密码、Employees 的 Reset password。Livewire 重画时不会自己藏回去。`PasswordEyeTest` 会检查以后新加的密码栏位也有。
- 测试：`php artisan test` → **279 passed**（新的 `DeploymentsTest`、`GlobalSettingsMoreTest`、`PasswordEyeTest`）。

## 资料汇出 / 汇入、不再内建 demo 资料、Christmas 样本（2026-12-01）✅
你决定（2026-12-01，全部照建议）：只重置**本地** `pms`；Clients、Brands、Templates 也一起汇出；**密码 hash 一起汇出**（每个人密码不变）；Audit log 和登录纪录**清空**；样本日期**固定在 2026 年圣诞**。
- **Global Settings › Data**（`/global-settings/data`，`App\Livewire\DataTransfer`，System Admin）：
  - **Export all data** → 一个 `.json`（`App\Support\DataPackage`）：Global Settings、Departments（含 Head）、Designations、Access Roles（页面权限 + 动作权限 + 2FA）、Employees（含 Reports to，所以 **Organization Chart** 会一模一样回来）、Clients 和他们的人、Teams（成员 + team lead）、Brands 和 domains、Templates 和 campaign features。人用 **username**、部门 / team / template 用**名称**、brand 用**名称 + region** 连起来，不用数据库 id，所以可以汇入空的数据库。**档案有密码 hash，要保密**（不要放 git / 聊天）。2FA、passkey、Remember me 不汇出。
  - **Import**：选档案 → 勾要汇入的部分 → **Check**（整个汇入在 transaction 里跑一次再 rollback，显示 New / Changed / Same 和每一行的错误）→ **Import**（全部成功才存，有错就什么都不存）。同一个档案再汇入一次不会改任何东西。资料库有、档案没有的不会删。
  - **Sample data**：`database/samples/christmas-2026.json`（`App\Support\SampleWork`）。**Christmas Microsite 2026**（Merlion Reach，7 个 milestone、17 个 task：Done / In review / In progress / Rework / Not started、迟了、🚩 Waiting for the client、退回重做、延期申请 1 个待批 1 个已批、共享 task、prerequisites、requirements、staging link、Activity）和 **12 Days of Christmas 2026**（EU9 SG、77W SG、EU9 MY、DJ8 MY × Advent Calendar / Lucky Spin / Christmas Gift Box / Turnover Leaderboard，12 个 brand task：Live / Scheduled / Client testing / In progress / To do / On hold，客户 approve、requirements 第 2 版、每个 brand task 的 History）。缺人 / client / brand 会先说清楚；同名的 project / campaign 不会被盖掉。
  - 每次 Export / Import 都写进 Audit log（白话句子在 `AuditStory`）。
- **Terminal**：`php artisan pms:export [file]`、`pms:import <file> [--check] [--only=…]`、`pms:sample [file] [--check]`。
- **不再内建 demo 资料**：`php artisan db:seed` 只建第一个 System Admin（`admin`，临时密码只显示一次，第一次登录要换；`PMS_ADMIN_USERNAME / PASSWORD / EMAIL` 可以指定）。角色、页面、设定本来就由 migration 建。`PmsDemoSeeder` 等只给自动测试用。
- **本地 MariaDB 已经重置**（2026-12-01）：
  1. 备份 `D:\Users\tsheng\pms-backups\pms-before-data-reset-2026-12-01.sql`（完整 SQL）
  2. 汇出 `D:\Users\tsheng\pms-backups\pms-export-before-reset-2026-12-01.json`（13 部门、8 角色、55 员工、13 teams、4 clients / 6 人、9 brands、5 templates、9 features）
  3. `migrate:fresh` → `pms:import`（再汇出一次逐栏比对：**完全相同**）→ `pms:sample`
  4. 以前的 8 个 project、2 个 campaign、audit log、登录纪录都不在了（在第 1 步的备份里）。29 个页面（全部管理页、5 个 Global Settings tab、样本 project / campaign 每个 tab、员工和客户首页）都打开正常。
- Staging 还没重置；步骤在 DEPLOY-STAGING.md「Reset staging with your own data」。
- 新测试 `DataTransferTest`（汇出 → 清空 → 汇入 = 一模一样、check 不存、错误全部不存、样本、Data tab、只建 admin、artisan 指令）。测试：**286 passed**。

## 职称放进数据库，不再写死（2026-12-01）✅
你要求：职称不能写死在程式里，要可以在数据库新增。
- 新表 `designations`（migration `2026_12_01_000004`，`App\Models\Designation`）：code、名称、排序（rank）、track（阶梯颜色），加上以前散在程式里的规则，现在每个职称自己一栏：
  | 栏位 | 意思 | 预设（= 以前写死的） |
  |---|---|---|
  | can_lead | 可以当 team lead（皇冠） | CEO、GM、HoD、Senior 2 / 1 |
  | reported_to | 同部门的人可以 report to 他 | HoD、Senior 2 / 1 |
  | company_wide | 全公司：team lead report to 他、任何部门的 PIC、所有部门的往上报 | CEO、GM |
  | top_only | 只有看得到全部员工的人可以给这个职称（HoD 不行） | CEO、GM、HoD |
  | can_be_pic | 可以当项目 PIC | CEO、GM、HoD、Senior 2 / 1（Product Team 一律可以） |
  | escalate_days | 没人处理的 review / 🚩 几个工作天后报给他 | HoD 2、GM 3、CEO 5 |
  | access_role | 新员工拿到的 access role | CEO → CEO、GM → GM |
  | project_news | 所有项目 / campaign 的 bell 消息 | GM 全部、CEO 只有完成 |
- Migration 把原本 8 个职称照现在的规则放进去（改过的名字保留，`designation_names` 设定拿掉），所以**行为完全一样**，直到有人改。`employees.level` 照样存 code（CEO、GM、HEAD、S2…），新职称自动给新 code（例如 Principal Engineer → `PRIENG`）。
- 程式里不再有 `User::LEVELS`、`Org::NO_LEAD`、`People::REPORT_SENIOR`、`Waiting::LADDER`、`Employees::TOP_LEVELS`、写死的 GM / CEO：Org、People、Waiting、WorkPeople、Employees、EmployeeEdit、OrgChart、Notify、Teams 都改成问数据库。
- **Organization › Designations**：**Add designation**、✎ 编辑（名称、track、5 个规则开关、Escalate after、新员工的 access role、Project news）、⬆⬇ 移动、🗑 删除（有人用就不能删；最后一个全公司的职称不能拿掉）。**拖拉排序**（你要求 2026-12-01）：右边表格每行前面的 ⠿ 拉上拉下，或直接拉左边 Career ladder 的横条（Livewire 4 内建的 `wire:sort`，不用另外装套件）；放下就存，Audit log 写「移到 X 和 Y 中间」。⬆⬇ 按钮保留给键盘用。每个改动写进 Audit log（白话句子）。CEO / GM 只能看（Access Roles「Edit departments and designations」）。
- 新员工的预设职称：最低的、不是 Entry track 的那个（现在是 Junior 1）。
- **Data 汇出 / 汇入**：版本 2，职称整列（含规则）一起汇出；版本 1 的旧档（例如今天的备份）照样可以汇入（只套用名称）。
- 本地 MariaDB 已跑 migration。新测试 `DesignationLadderTest`（预设 = 以前的规则、新增 + 移动 + 真的生效、改规则就改行为、检查和删除、汇出汇入含旧格式）。测试：**292 passed**。

## Departments 拖拉排序（2026-12-01）✅
你要求：Departments 也要可以拖拉排序。
- 新栏位 `departments.position`（migration `2026_12_01_000005`）。以前的顺序写死在 `config/pms.php` 的 `dept_colors`；migration 把同样的顺序写进去，所以没拖之前什么都没变。
- **Organization › Departments**：每行前面的 ⠿ 拉上拉下（Livewire `wire:sort`），或 ⬆⬇ 按钮；放下就存，Audit log「Department moved · 移到 X 和 Y 中间」。新的部门排在最后。只有 System Admin 可以排，CEO / GM 只能看。
- 顺序到处都用：`Org::departments()` 照 position 排，所以 Employees 的部门筛选、Teams、Organization Chart、选人的下拉都跟着变。
- 程式或汇入新建的部门（没给位置）：在旧的固定顺序里就照旧，不在就排最后（`Department::booted`）。
- Data 汇出含 position；旧的汇出档（没有 position、照 A–Z 排）汇入时不会打乱现在的顺序。
- 新测试 `DepartmentOrderTest`。测试：**295 passed**。

## 全站缩小 + Title Case；New project 四步 + 自动开始（2026-12-09）🟡
你要求先做这几样（只改 `main` 分支）：
- **全站缩小一点、间距变小、按钮一样高、字用 Title Case**（ui-standards #49）：`resources/css/pms.css` 最后面一整块「Compact scale + Title Case」。字 13.5px、按钮 36px（小按钮和图标按钮 30px、输入框 36px）、卡片和表格间距缩小、侧边栏 224px；按钮、标题、栏位名、tab、菜单、徽章、提示文字用 CSS 显示成 Title Case，句子和人输入的内容不变；链接 / email 的提示不变（`pms.js` 的 `.nocap`）。
- **New project**（ui-standards #50、#51、#52）：
  - **Client → Company**。
  - 分四步：Details → People & Roles（PM / PIC / Designer 各可以选多个）→ **Team Members**（选了 PIC 之后，PIC 的 team 自动打勾：同一个 group 的人 + report to PIC 的人，不含 PM / PIC / Designer 自己和 Leadership；可以取消或加别人，存成项目的 `member`）→ Prerequisites & Requirements。每一步 Next 会检查；Back；最后 Create Project。
  - **Prerequisites 不挡开始**，要全部 Done 才进 Testing（`ProjectStages::sync` 本来就这样）。**Requirements 只留 Add Requirement 按钮**，按了才出现表单。
  - **建立后自动开始**：直接进 Planning，成员都当作已确认，没有 Start project。被选到的人 bell 收到「You were chosen as …」/「You were added to the team」。migration `2026_12_09_000001_start_waiting_projects` 把还在等开始的项目一次过变成 Planning（不能还原）。旧的「按 Start」程式码留着，不会再被走到。
- **Overview 新设计**：已经给你看设计图，**还没做**，等你确认。
- ❓ 「PIC 的 team」我理解成「选了 PIC 就带出他的 team」。如果你的意思是选 PM 就带出 PM 的 team，告诉我。
- 测试：新 `NewProjectStepsTest`（四步、多个 PM / PIC / Designer、PIC 的 team、自动开始、Requirements 只有 Add 按钮、migration）；`WorkListTest`、`FullLifecycleTest`、`PrerequisiteGateTest`、`MariaDbCheckTest` 跟着新流程改。**`php artisan test` → 300 个，297 passed；3 个失败是 `ClientWorkTest`（行里的「overdue」数字跟着今天的日期走，和这次改动无关，没改动前同样失败）。** 在浏览器里走过四步、建立项目：直接是 Planning、没有 Start project 按钮、PIC 的 team 打勾。
- 注意：这次的改动只放在 `main` 分支，GitHub 暂时不让我推送（Claude 没有这个 repo 的写入权限），所以还没有推到远端。

## Overview 新设计（2026-12-09）🟡
- 照用户批准的设计图改 `overview.blade.php` + `pms.css` 末尾：问候（Good Morning/Afternoon/Evening）+ 「N items need your decision today」，右上 New Project / New Campaign 按钮（有 `canOpen` 才显示，页面里放 `new-project` / `new-campaign`），KPI 卡带图标，卡片标题带数量 badge，右栏多一张 This Week（本周七天，有到期/上线的日子打点），侧栏换深海军蓝。数据和链接不变。
- 没有 migration。

## 顶栏 + 蓝色布局，照 HR 系统（2026-12-09）🟡
- `shell.blade.php` 加顶栏（菜单键、搜索 Ctrl K、铃铛、当前用户）；搜索跳到 Projects & Campaigns 并带 `?q=`（`WorkList::$q` 现在用 `#[Url]`）；侧栏改深蓝、选中项半透明；页面底色浅蓝；侧栏里的铃铛和个人卡片隐藏（铃铛、个人入口移到顶栏）；Overview 不再重复标题。`ui-standards` #53。无 migration。测试 300 个，297 通过，3 个旧的 ClientWorkTest 日期失败不变。

## 间距再收紧 + 去掉页面顶部说明（2026-12-09）🟡
- 页面、卡片、Overview 各处的间距再小一点（`pms.css` 末尾）。把各页顶部的 `howto` 说明条全部拿掉（Time Report、Audit log、Access Roles、Clients、Global Settings、Data、Deployments、Client 端的几页和品牌任务视图）；状态警告（deploy 失败等）和「What happened」细节条保留。几个断言这些文字的测试改成别的文字。无 migration。

## New project 第 3、4 步重做 + 侧栏更深 + 去掉面包屑（2026-12-09）🟡
- 第 3 步 Team Members：只剩「所选 PIC 的 team」，不再有 Everyone Else；人用卡片排成格子，点一下选/取消，顶部有 Select All / Clear 和「x of N selected」，人多时才有搜索。选/取消全在浏览器里（Alpine，`entangle`），不再每点一下就问服务器。换了 PIC 才会重新全选，没换就保留你取消的人。`create()` 只保存 PIC team 里的人。
- 第 4 步 Prerequisites：行用一个有表头的框，Add / Remove 全在浏览器里（立刻，没有转圈）；owner 改成原生下拉（按 Role / Project team / 部门分组）；建议项变成 Quick add 小标签，已加的会自动隐藏；Custom Item 按钮。资料到按 Create 才一起送去。
- 侧栏蓝色再深一点；所有页面上面那行小字面包屑（如「Work」）隐藏（`.crumb{display:none}`）。
- `NewProjectStepsTest` 改：只有 PIC team 的人会被保存。无 migration。测试 300 个，297 通过，3 个旧的 ClientWorkTest 日期失败不变。

## 项目页：头部标签对齐、面包屑只写 Projects / Campaigns（2026-12-09）🟡
- 项目页头部那一排（Project / PRJ-xxx / 阶段 / Urgent）统一高度和形状；面包屑不再写「Work / Projects & Campaigns」，项目页只显示 `Projects`、活动页只显示 `Campaigns`（可点回列表）。没有链接的面包屑仍然隐藏。
- 项目详情页重新设计：等用户看图确认后再做（图：`design-project.png`；顶部放进度和日程、阶段条变一行、Prerequisites 变简单的勾选清单、Requirements 只留 Add）。

## 项目详情页重做（方案 B，2026-12-09）🟡
- 头部：进度圆环 + 标签（统一高度）+ 一行数字（Schedule、Time left、Tasks done、Overdue、Company、Opened by）。原来的「Schedule and progress」卡拿掉，内容并进头部。
- Overview：阶段变成一行（只留圆点和阶段名；去掉长说明和旧的「等 Prerequisites 才开始」提示）→ Prerequisites | Requirements 两栏并排 → Project team | Staging and live links 两栏。每个标题下面一句短说明。
- Prerequisites 变成勾选清单：圆形勾（点一下完成/取消）、事项、负责人、日期；拿掉 Mark as done / Undo / 状态标签 / Yours / Overdue（过期只把日期变红）。Testing 之前要全部勾上的规则不变。Requirements 只留 Add Requirement 按钮。团队按 Project Managers / PIC / Designers / Members 分组，不再有 Confirmed / Waiting 标签。
- 测试：`ProjectPageTest` 两处文字断言改了。无 migration。300 个测试，297 通过，3 个旧的 ClientWorkTest 日期失败不变。

## 整体再缩小一点（2026-12-09）🟡
- `pms.css` 末尾：字体 13px、控件 34/28px、侧栏 212px、各处内边距再小；项目页的逾期条（`.odbar`）、提示条（`.alert`）和项目页签（`.ptabs`）明显缩小；表格、导航、头像、Overview 数字卡、项目头部圆环同步缩小。无 migration，300 个测试 297 通过（3 个旧的 ClientWorkTest 日期失败不变）。

## 项目头部再整理（2026-12-09）🟡
- 头部卡片分两行：上面圆环 + 标签 + 描述，下面一整排六格数字（Schedule、Time left、Tasks done、Overdue、Company、Opened by，格子之间有细线）；阶段条里的红色长字（百分比、逾期里程碑）拿掉，只留阶段名。无 migration。

## 还没做（上线前）
- ~~🔴 时区是 UTC~~（2026-12-01 改成新加坡）、🔴 空的正式 database 没有部门和第一个 System Admin（建议做 `php artisan pms:setup`）、🔴 正式 .env、🔴 SMTP、🔴 不能用现在有 demo 账号的 database。详见报告 PDF。
- ❓ 的问题等 senior 回复。

## 本地设定
- **数据库（2026-11-22 起）：XAMPP 的 MariaDB 10.11，端口 3306，database `pms`**（你在 `http://localhost/phpmyadmin` 看到的那个）。只要 XAMPP Control Panel 的 MySQL 开着就好。
  - 2026-11-22 从 MySQL 8.4（3307）整个搬过来：31 个 table、396 行，两边逐表比对 0 差异。
  - ⚠️ 技术栈原本是 MySQL 8.4，本地改用 MariaDB 是你的决定。❓ 正式 server 用什么 database 还要问 senior。
  - `.env`：
```
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pms
DB_USERNAME=root
DB_PASSWORD=
```
- 旧的 MySQL 8.4（`D:\Users\lcw\mysql84`，端口 3307）不用再启动。里面的数据没有删，留着当备份；要用时跑 `start-mysql84.bat`，密码在 `pms-db-password.txt`。
- 数据库备份：
  - 登录系统改动前：`D:\Users\lcw\mysql84\backups\pms-before-login-system.sql`
  - 搬到 MariaDB 前（完整数据）：`D:\Users\lcw\mysql84\backups\pms-before-mariadb-switch-2026-11-22.sql`
- Demo 账号的密码都是 `demo1234`。员工例如 `gary`、`gan.siong.yi`、`tang`；客户例如 `orchid.minhanh`；`orchid.quocbao` 第一次登录要换密码；`merlion.darren` 已经被锁住。

## Smaller Prerequisites, People & Roles by department, instant X（2026-12-09）✅
- Prerequisites list smaller (row padding 5px, title 12.5px, tick 18px, action buttons 24px).
- People & Roles picker (New Project step 2 and project popup): grouped by department, collapsible; a group opens by itself when someone in it is picked; Search / All / Staff / Partners / Picked still work.
- Close / Cancel / Remove (X) buttons hide instantly in the browser; the server confirms after. Icon buttons no longer spin or fade while loading.
- Tests: 300, 297 pass (3 known date-related ClientWorkTest failures, unrelated).

## Header chips, optional edit reason, one drop-down size（2026-12-09）✅
- Project header: removed the "Project" and stage chips (stage is shown in the stages card); the code and priority stay.
- Edit Project/Campaign: "Reason for the change" is now optional (logged only if filled).
- All drop-downs (select, searchable list, people list) share one height 38px / 13px; people chips smaller (12px).
- Tests: 300, 297 pass (3 known date-related ClientWorkTest failures).

## People & Roles: step 2 members（2026-12-09）✅
- In a project's People & Roles popup, when Save adds a new PIC, the roles are saved and a second step opens (the Project members popup, "Step 2 of 2") with that PIC's team already ticked. Untick anyone, then Save. Existing members and people with tasks stay.
- The PIC's team rule now lives in one place: `WorkPeople::picTeam()` (used by New Project and this popup).
- Tests: 301, 298 pass (3 known date-related ClientWorkTest failures).

## No spinning icons, project description editable, smaller task titles（2026-12-09）✅
- No button icon spins while loading any more (the button only dims).
- Edit Project / Campaign has an optional Description box (logged as "description changed").
- Task titles in the Milestones list are 13px (was 14px).

## People & Roles: department tabs instead of drop-downs（2026-12-09）✅
- The picker (New Project step 2, project popup, New Campaign) shows departments as pill tabs (All · Picked · each department · Partners) with counts and a dot when someone there is picked; one tab at a time, flat card rows below. Search works across the chosen tab. Replaces the collapsible groups.

## Nothing auto-ticked; Add Task has no PIC field（2026-12-09）✅
- New Project step 3 and the People & Roles step 2: the PIC's team is only offered, nobody is ticked for you.
- Add a Task: the PIC field is gone. Assign to lists the people of all the project's PICs' departments; each copy's PIC (reviewer) is the PIC of that person's department.

## Clearer filter tab names（2026-12-09）✅
- Projects & Campaigns tabs: "Waiting for me" → "Awaiting My Action", "Mine" → "My Work", "With overdue tasks" → "Overdue", "Archive" → "Archived".

## Task ID in the Milestones list（2026-12-09）✅
- Each task row in a milestone shows its ID (TSK-001) before the title, as in My Tasks.

## Optional reasons, always-open milestones, History tab（2026-12-09）✅
- "Reason for the change" is optional on every form that had it (Edit Task, bulk due date, Edit Milestone, Edit Project).
- Milestones list: the open/close arrow is gone; every milestone shows all its tasks.
- The project / campaign "Activity" tab is now "History": one simple list of every action on it, newest first (no search, filters or "show more").

## Smaller drop-down list（2026-12-09）✅
- The list that opens under "Add a person…" / PIC pickers is smaller: tighter panel, 12px names, 10.5px sub-lines and group titles, 30px search box.

## Edit Task: no PIC field（2026-12-09）✅
- Edit Task no longer asks for the PIC. Assigned To lists the people of every PIC's department in the project (plus the current assignee); the PIC shown under it, and saved, is the PIC of that person's department. Same rule as Add Task.

## One smaller scale across the system（2026-12-09）✅
- Base text 14px (was 15), inputs 38px (was 44), buttons 36px / small 30px, labels and chips a little smaller.
- Task view tiles: values are normal weight (not bold), smaller tiles and progress number.
- Drop-down choices: name and position on one line, so the list is much shorter.

## Assign To = project members only; one "Actions" button（2026-12-09）✅
- Add Task and Edit Task: Assigned To lists only the people added to the project as members (Project Team › Manage). The task's PIC is still the PIC of the assignee's department (first PIC if none matches). With no members, Add Task says to add members first.
- Project header: the pause / flag / template / archive icon buttons are one "Actions" menu next to Edit Project.

## One drop-down for the whole system; Assign To = project members; task view（2026-12-09）✅
- Every plain <select> (about 70) is shown as the same button + list as the people drop-down (`resources/js/pms.js`, "One drop-down for the whole system"). The real select stays hidden, so wire:model keeps working. Lists with more than 7 choices get a Search box; Up / Down / Enter / Esc work.
- Assign To: the project's members = people added through Manage plus anyone who already has a task in the project (the same people as the Members line in Project Team). One person can have many tasks.
- Task view: details are one panel with light values instead of separate boxes.

## Company column, smaller hover text and filters（2026-12-09）✅
- Projects & Campaigns table: a "Company" column after Name (the client moved out from under the name; "+N more" for campaigns with several).
- Hover tips are smaller (11px, normal weight). The list toolbar (search, filters, Export) is 32px high with 12.5px text; other search boxes 36px.

## Smaller people box, roomier drop-down rows（2026-12-10）✅
- The "Add a person…" box (Assign To, PM, PIC, Designers) is smaller: 32px button, tighter padding. The opened list has a little more space between rows (6px padding).

## Notifications panel under the bell, shorter messages（2026-12-10）✅
- The bell is in the top bar, so the panel now opens under it at the top right (it used to open beside the sidebar). Messages are smaller: 12.5px title on one line, detail clipped to two lines, 28px icon, tighter rows.

## Milestones: same Due column on every row（2026-12-10）✅
- The date is the same size and weight on every task row (13px, semibold; red or amber only for the colour), and the chip under it has one size and width, also on flagged rows.

## Notifications panel shorter（2026-12-10）✅
- The panel is at most 420px high and scrolls inside; each message is a title line plus one detail line (the time stamp line is hidden).

## Overdue without a banner（2026-12-10）✅
- Project page: the red "N tasks are overdue" banner is gone. The Overdue figure in the header is a small red "N · View ›" button (opens the Tasks tab) and the Tasks tab shows a red "N overdue" count.

## Quick add chips match; People & Roles hint（2026-12-10）✅
- New Project / New Campaign prerequisites: "Custom Item" is a chip of the same size and shape as the other Quick add chips (dashed blue outline), and both pages use the same "Quick add" label.
- People & Roles hint no longer says the PIC's team is ticked for you.

## People & Roles: two panes（2026-12-10）✅
- The picker (New Project step 2, project People & Roles, New Campaign) has departments in a left column (All, Picked, each department, Partners) and the search plus the people on the right, with PM / PIC / Design toggles. On phones the departments become pills above the list.

## Small tidy-ups（2026-12-10）✅
- People & Roles: the two hint lines sit close together.
- Quick add chips: 11.5px, normal weight.
- Pager: "Rows per page" and its list are on one line.
- Projects & Campaigns table: the Project / Campaign tag sits under the ID.

## 2026-12-10 – Work table: lighter text, simpler dates
- Name, ID and kind labels use weight 500–600 instead of bold; name 13px.
- "Start to End" now shows only the end date (e.g. 26 Feb 2027) plus one small note ("78 days left", "Ended 22 days ago"; red when late, amber within 7 days). The "from" line and the chip are gone; the full range stays in the hover tip.

## 2026-12-10 – Task description; tidier task view
- New column `tasks.description` (migration `2026_12_10_000001`). Add Task and Edit Task have an optional Description (max 2000); the task view shows it under the status chips ("No description added." when empty). Editing it is logged as "description updated".
- Task view: smaller gaps (grid → Progress), and Progress updates / History rows use a narrow 78px time column, bold name, and the staff's note in a small shaded box.
- Work table dates: the note under the end date is a small badge (grey; amber within 7 days; red when ended). A late date is weight 600.
- Projects & Campaigns filter tabs: plain text with a blue underline on the active one; the count is a quiet number, not a pill.
- Edit Project/Campaign form: Designers no longer shows a red * (it leaked from the parent form) and says "(Optional)"; all text areas lose the resize handle; people boxes and fields share border/radius; hint text one size. "Finish features" sub-text now reads "Mark that building is done. The stage stays" (it only records a date; it does not change the stage).

## 2026-12-10 – Filters button on every list (option I)
- New `<x-filter-pop>`: one "Filters" button (blue badge with the count) that opens a panel with the list's drop-downs; chosen filters still show as removable chips with "Clear all". Applied to Projects & Campaigns, Tasks, Employees, Audit Log, Time Report and Client Work. Sort and Export stay in the bar.
- Projects & Campaigns: tabs are only All / Projects / Campaigns; Awaiting My Action, My Work, Urgent, Overdue, On Hold, Completed and Archived are the Status choice inside Filters (shown as a "Status: …" chip). A status replaces the type tab (they were already one choice).
- New `clearFilters()` on TaskList, TimeReport, ClientWork.

## 2026-12-10 – Campaign page header matches the project page
- Campaign header is now the same card as a project: progress ring (share of brand tasks live), ID + priority chips, description, and a stats row (Schedule, Time left, Brand tasks live, Overdue, Company, Opened by). The "Campaign" and stage chips, the long grey line and the red late banner are gone; Overdue is a red "N · View" button and the Brand tasks tab shows "N overdue".
- The three small icon buttons are one "Actions" menu (Put on hold / Restart, Finish features / Undo, Archive), like a project.
- List tabs and search bar: one text size (13px) and weight (500; search text 400, active tab 600) for tabs, search, Filters, Sort and Export.
- Campaign Overview now has the same order and cards as a project: Stages → Prerequisites | Requirements → Team (Project Managers / PIC / Designers / Members) | Staging And Live Links → Schedule And Progress (campaign only).

## 2026-12-10 – Task dates like the list, Problem solved on milestone rows, no tab counts
- Due column (Milestones and Tasks tables): the date is "29 Nov 2026" (normal weight, red and a little bolder when late) with one small badge under it (grey / amber within 7 days / red when late); same look as Projects & Campaigns.
- Milestone task rows now show 🚩 "Problem solved" (for whoever raised the flag, or the PM / PIC) or "Flag a problem", as My Tasks already did — before, a flagged task there had no way to continue.
- Project and campaign tabs: the count numbers on Milestones, Tasks and Brand tasks are gone; only the red "N overdue" stays.
- Campaign Overview: the colour bar and its "complete when every brand task is Live" note are removed. The Schedule And Progress card is removed too: Schedule, Time left and Live count were already in the header, so only "Next go-live" moved there (new stat in the header row).
- Project and campaign header: a slim Today line (bar + dot, red when past the end date) under the Schedule dates, with "N% of the time has passed" (the owner's option A).

## 2026-12-10 – Campaign flow rearranged
- **Change Status** button in the campaign header (Active / On Hold / Archive, current status ticked; Finish features is in the same menu). Replaces the Actions menu on campaigns.
- **Add feature** (popup kept; first renamed "Add task" by mistake, reverted the same day): optional **Details** added. A feature picked from Templates brings its details in; a new name can be saved to Templates ("Save it to Templates for the next campaigns", on by default). The details show when you hover the feature name on the grid.
- Templates › Campaign features: each feature has optional Details (new column `feature_library.description`, `campaign_features.description`, migration `2026_12_10_000002`; also in the data export/import).
- Go-live per **brand** removed (New campaign step 2 and the brand popup): only the brand deadline stays. Each feature / brand task keeps its own go-live date.
- History tab (project and campaign): search + Filters (Person, Action) with removable chips.
- Not done (owner said skip / not first): brand limit, top-of-page wording.

## 2026-12-10 – Brand task pop-up, Title Case features
- The brand task (formerly a right-hand drawer) now opens as a centred pop-up box: stage track and next-step buttons on top, **Details** and **Requirements** as two cards side by side, Activity below. One column on phones.
- Feature names and "N live" under them on the campaign grid are Title Case (no all-capitals).
- Campaign grid: the feature column is a fixed 190px and the rename pencil sits at its right edge on every row.

## 2026-12-10 – One pop-up at a time; requirements in a pop-up; "Assign to"
- The brand task pop-up now hides while another box (Add Member, Requirements, Hold, Schedule …) is open and comes back when it closes, so two boxes are never stacked.
- Fill in / Update requirements is a pop-up on the campaign page (`openReq` / `saveReq`, same versions as the page). The full page `req/{rollout}` stays for the client's shared link.
- "Who works on it" is "Assign to" in the Add Member / Edit pop-up.

### 2026-12-10 — Campaign grid: flat, wider feature column
- The feature column was a floating white card (the generic `.feat` card style leaked into the grid, plus a shadow and a white gap). It is now a flat cell with a thin right edge, a quiet edit pencil, and 250px wide so the full title fits on one line (CSS only, no migration).

### 2026-12-10 — Campaign Brand tasks toolbar: one row (option A)
- "+ Feature" and "+ Brand" moved into the toolbar row (right side, after Select); the separate button row above the grid is gone. View only, no migration.

### 2026-12-10 — Tasks inside each campaign feature
- Each feature row on the Brand tasks grid has a small to-do list: the feature cell shows "+ Tasks" (or "1/3 tasks"); click it for a pop-up with the list, a tick box, assignee (campaign team), due date (red when late) and remove. Add / remove: people who can manage the campaign; tick: them or the assignee. Hidden from client accounts; read-only once the campaign is not Live.
- **Migration:** `2026_12_10_000003_create_feature_tasks_table` (new table `feature_tasks`) — run `php artisan migrate`. Changes show in the campaign History tab (Feature task added / done / reopened / removed).
- Tests: CampaignTest extended (add, tick, untick, remove). Suite 302; the 3 known date-related ClientWorkTest failures remain.

### 2026-12-10 — Campaigns: "Finish features" replaced by an automatic "All features live"
- The Finish features / Undo button is gone from the campaign Change Status menu, the list row menu and the bulk bar (it only recorded a date and changed nothing). A campaign now shows a green "All features live" chip by itself (header and Projects & Campaigns list) when it has brand tasks and every one is Live. Projects keep Finish features. No migration; old campaign `features_done_*` values are simply no longer shown.

### 2026-12-10 — Campaign stages card: click a stage to filter
- On the campaign Overview, each stage that has brand tasks is clickable (To do … Live): it opens Brand tasks filtered to that stage, with the "Status: …" chip so one click clears it. Not for client accounts (overview only). View + one method (`showStage`), no migration. Test added to CampaignTest.

### 2026-12-10 — Campaign stages: count beside each stage name
- The compact stage strip hid the "N brand tasks" line, so you could not see which stage had any. Each stage with brand tasks now shows a small count badge next to its name (CSS + one view line, no migration).

### 2026-12-10 — Campaign stages: every stage with brand tasks is lit
- The strip only lit the earliest stage, so "To do" looked current even when some brand tasks were already Live. Now: a stage is ✓ when every brand task is past it, highlighted when it holds brand tasks (count badge beside the name), grey when empty and ahead. All Live = all ✓. View only, no migration.

### 2026-12-10 — Brand task: "Note" becomes a required "Description"
- Edit brand task (and "Add member / assign to start") now has a **Description** box instead of Note, and it must be filled in (error: Fill in "Description".). It is shown in the brand task pop-up (always, "—" when empty). New brand tasks start with the feature's Details (or the copied task's description) so they usually need no extra typing. The on-hold reason keeps its own field (`note`), so editing a description can no longer overwrite it. The "Who works on it" error now says "Assign to".
- **Migration:** `2026_12_10_000004_add_description_to_rollouts` (`campaign_rollouts.description`) — run `php artisan migrate`. Existing brand tasks have an empty description and will ask for one the next time they are edited.

### 2026-12-10 — Campaign Overview: no "Staging and live links" card
- Removed from campaigns (each brand task keeps its own Test and Live site link; a campaign has no single site). The Team card now uses the full width. Projects keep the card. View only, no migration.

### 2026-12-10 — Campaign list view: Test and Live link columns
- Brand tasks › List now ends with two narrow icon columns, Test (flask) and Live (globe): click opens the brand task's link in a new tab (hover shows the site name); a dashed grey box means none yet. On phones the card shows small "Test" / "Live" links at the bottom. View only, no migration.

### 2026-12-10 — Feature tasks: a visible "Add Task" button
- The small "+ Tasks" text link under each feature name is now a pill button on its own line: "+ Add Task" when empty, "Tasks 1/3" (blue) once it has tasks. View and CSS only, no migration.

### 2026-12-10 — Feature tasks pop-up: spacing tallied
- "No tasks yet" now has the same inner padding as a task row; the New task / Assign to / date boxes and the Add button are one height and aligned; Close sits right under with the same gap as other pop-ups. CSS and one view line, no migration.

### 2026-12-10 — My Tasks: campaign feature tasks assigned to you
- My Tasks has a second card, "Campaign feature tasks", listing the open feature tasks (the small to-do lists inside a campaign feature) assigned to you in active campaigns: name, campaign (link to its Brand tasks), feature, due date (red when late), and a tick box to mark one done (written to the campaign History). The card is hidden when you have none. Only the assignee can tick from here. No migration. Test added to MyTasksTest.

### 2026-12-10 — Feature tasks: the assignee gets a bell notification
- When a feature task is added with someone else as "Assign to", that person gets a bell message ("<name> gave you a task: …", campaign · feature, opens the campaign). Giving it to yourself sends nothing. The task also appears in My Tasks › Campaign feature tasks. No migration. Test extended.

### 2026-12-10 — Feature tasks: a notification when one is ticked done
- Ticking a feature task done (in the campaign pop-up or from My Tasks) sends an info bell message "<name> finished a task: …" to the person who gave the task and to its assignee (never to the person who ticked it). Reopening or removing sends nothing. No migration. Tests extended.

### 2026-12-10 — Feature tasks: notifications for every action
- Feature tasks now notify on every action: added (assignee), done (giver + assignee, info), **reopened** (giver + assignee, warn) and **removed** (giver + assignee, warn); the person doing it is never told. Project tasks already notify on every action they have (started, rework, submitted, accepted, returned, progress, extension ×3, flagged / flag cleared, due date, reassigned, added, edited) through `Notify::fanout`; they have no reopen or delete action, so nothing was missing. No migration. Test extended.

### 2026-12-10 — Project tasks: Reopen is back (reverses ui-standards #44 for Reopen only)
- A Done (accepted) task can be reopened by its reviewer or a manager (not by the person who did the work): row action ↺ "Reopen the task" (also on Milestones task rows). A pop-up asks "Why is it reopened?" (required, 5–1000 chars); the task goes back to **Rework** (progress capped at 90%, accepted-by / date cleared, rework count +1), a task update (kind `reopen`) and a History line "Reopened · Done → Rework" are written, and the assignee gets a "Reopened: …" bell message (the PM / PIC / Designers get the info copy). "New due date" stays removed. No migration. MyTasksTest's old "done cannot be reopened" test replaced.

### 2026-12-10 — Feature tasks: "Assign to" lists the whole team
- The list only had the campaign's PM / PIC / Designers. It now also includes everyone assigned to the campaign's brand tasks (the same people as the Team card, active users only), so team members can be given feature tasks. No migration. Test extended.

### 2026-12-10 — Feature tasks: reassign, with notifications
- In the Tasks pop-up, people who manage the campaign can change who an open task is assigned to (a small drop-down under the task name; "Not assigned" is allowed). The change is written to the campaign History ("Feature task reassigned · A → B"); the new person gets "<name> gave you a task: …" (bell), and the old person and the giver get an info "Task moved: …" ("Now with B"). Done tasks cannot be reassigned. No migration. Test extended.

### 2026-12-10 — Feature tasks: proper add form (name, description, assign, due date — all required)
- The Tasks pop-up add form is now the standard field layout: **Task name** (full width), **Description** (new, full width), **Assign to** and **Due date** side by side; all four are required (red star; errors say which one). **Add** sits beside **Close** in the footer (Enter also adds). The description is shown under the task name in the list (2 lines).
- **Migration:** `2026_12_10_000005_add_description_to_feature_tasks` (`feature_tasks.description`) — run `php artisan migrate`. Tasks made before this simply have no description. Test updated.

### 2026-12-10 — Feature tasks: edit (✎) with notifications
- Each open task in the Tasks pop-up has a ✎ button: the form fills with the task (name, description, assign to, due date), the button becomes **Save** and there is a "Cancel edit" link. Saving with no change says "Nothing was changed."; otherwise the changes are written to History ("Feature task edited · name … · due … → … · assigned A → B"). Notifications: same assignee → they and the giver get "<name> edited a task: …" (what changed); a new assignee → they are asked ("gave you a task"), the old assignee and the giver get "Task moved". No migration. Test extended.

### 2026-12-10 — Feature tasks pop-up: smaller gap between the list and the add form (CSS only)

### 2026-12-10 — Feature tasks pop-up: same people picker as the project, no clipped focus ring
- "Assign to" (the add form and the one under each open task) now uses the shared people picker (`<x-pick>`: search box, name + position · department), like the PIC and project pickers; choosing a person in a task row reassigns it at once (same notifications). The Description / other boxes no longer lose their focus ring on the left (the form's scroll area clipped it). View, CSS and a small `$ftw` property — no migration.

### 2026-12-10 — Feature tasks pop-up: focus ring really fixed (CSS only)
- The earlier fix lost to a more specific rule (`form.modal>.fgrid`), so the left side of the focused box was still clipped. The new rule matches that specificity; the boxes stay aligned with the task list and the blue ring shows on all four sides.

### 2026-12-10 — People & Roles: a "Member" tick (projects and campaigns)
- The People & Roles pop-up (project and campaign) now has a 4th tick, **Member**, next to PM / PIC / Design, and a "Members" column in the summary. A Member is on the team with no approval role and can be given tasks / feature tasks; the Team card shows them in the Members group together with the people who have tasks. A PM / PIC / Designer is never also saved as a Member; changes are written to History ("People & roles updated · Member: +Name") and notify like other role changes. The wizards (New Project / New Campaign) are unchanged. **No migration** (the `role` column is a plain string and projects already used the `member` role). Tests added to ProjectPageTest and CampaignTest.

## 2026-12-10 — Feature tasks pop-up: equal focus ring left and right
- The Description box now has the same room (8px) on the left and the right, so the blue focus ring shows fully on both sides. CSS only, no migration.

## 2026-12-11 — Milestone card header: tighter spacing
- The milestone header (number, name, due / owner / stage) had too much space above and below. Padding 14px 18px → 8px 16px, row gap 12 → 8, tighter line heights. CSS only, no migration.

## 2026-12-11 — Campaign Overview: Project Team half width, new "Going Live Soon" card
- Project Team is now half width (same two-column row as Prerequisites / Requirements). Beside it, a new **Going Live Soon** card lists the next 5 brand tasks to publish (not Live, not On hold, with a publish date): date and time, brand, feature · stage, and a chip (red = late, amber = within 2 days, grey otherwise). "+ N more in Brand tasks" when there are more. No migration, no new data.

## 2026-12-11 — Feature tasks pop-up: slimmer "No tasks yet" box
- The empty box padding 12px → 7px (one slim line), list margin 0. CSS only, no migration.

## 2026-12-11 — Feature tasks pop-up: assignee on the same line as the task
- Each task row is now one line: tick · name and description · assignee picker (190px) · due date · edit · remove. The picker used to sit on its own line under the description. No migration.

## 2026-12-11 — List footer (pager): slimmer on every list
- The footer under each list ("1–2 of 2", Rows per page, page buttons) had too much space. Padding 12px → 6px, page buttons 34 → 28px, rows-per-page box 30 → 28px. Applies to every list that uses the pager. CSS only, no migration.

## 2026-12-11 — My Tasks: campaign feature tasks are now rows in the one table
- The separate "Campaign feature tasks" card is gone. Feature tasks given to me are rows in the My Tasks table, first on page 1 (soonest due first), with a violet **Campaign** label (and the campaign · feature under the name); project tasks get a blue **Project** label. ID is `FTK-nnn`; Time used / Progress show "–"; Status is To do / Done; the action is a tick (mark as done, notifies the giver as before). No select box (bulk actions are for project tasks).
- Tabs and counts include them: All (open), Overdue, Due soon, Completed (done ones). Not Started / Urgent / Flagged / In review have none. Search covers name, description, feature and campaign. A Status filter hides them (they have no task status). The "N open tasks" line counts both.
- `doneFeatureTask` moved from `MyTasks` to `TaskList`; `MyTasksTest` updated. No migration. Tests: 299 of 303 pass; the 4 failures are date-related and fail without this change (3 `ClientWorkTest`, `DataTransferTest::test_christmas_sample_imports_with_full_data`).

## 2026-12-11 — Feature task done / reopened: the campaign's PM and PIC are told too
- When someone ticks a campaign feature task done (My Tasks or the Tasks pop-up) or reopens it, the notification now goes to the campaign's **PM and PIC** as well as the person who gave the task (and the assignee on reopen). The person who did it is never told. `Campaign::leadIds()`. No migration. Test added to `MyTasksTest`.

## 2026-12-11 — My Tasks: feature task rows match project rows, with a tick box
- A campaign feature task row now has a **tick box** in the first column (tick = done, untick = open again; the giver, PM and PIC are told on both). The row looks like a project task row: same sub line (plain grey "Campaign · Feature"), no extra description line (shown on hover over the name), eye button opens the campaign. Done rows are struck through. `TaskList::reopenFeatureTask` added; no migration; `MyTasksTest` extended.

## 2026-12-11 — Fix: the eye button in My Tasks gave 404 for a feature task
- A person given a campaign feature task (or added as a **Member**) who was not the PM / PIC / Designer and not on a brand task could not open the campaign, so the link from My Tasks was a 404. `WorkAccess::campaignVisible` now lets in a campaign Member and anyone holding a feature task of it; `projectVisible` lets in a project Member (same gap after the Member tick). They see the page like any other non-lead (own brand tasks only). No migration. Test added to `CampaignTest`.

## 2026-12-11 — Fix: opening a campaign from a feature task showed "No features yet"
- A person who only holds a feature task (no brand tasks) saw an empty grid, because a non-lead sees only the features that have a brand task of theirs. The grid now also shows the features they hold a task in, with the Tasks pill, so they can open the list and tick their task. No migration; assertion added to `CampaignTest`.

## 2026-12-11 — My Tasks: a Mark as done action on campaign feature task rows
- The Actions column of a feature task row now has a green **Mark as done** button (circle-check) next to the eye; on a done row it becomes **Mark as not done** (rotate-ccw). Same on the phone card. The tick box still works. No migration.

## 2026-12-11 — Campaign feature tasks follow the project task life (Start → Submit → Accept / Return → Reopen)
- A feature task is no longer a plain tick. **Not started → Start → In progress → Submit for review → In review → Accept → Done**, or **Return** (with a reason) → **Rework**; a **Done** task can be **Reopened** with a reason (→ Rework). Same words, chips and icons as project tasks (play / send / circle-check / undo-2 / rotate-ccw). Code: `App\Support\FeatureTaskFlow` (one place for the rules and the messages).
- **Who:** the person it is given to starts and submits. The reviewer accepts, returns or reopens: whoever gave the task, the campaign's PM / PIC, or a campaign manager — never the doer (managers excepted). A new assignee starts again from Not started.
- **Where:** My Tasks (Start, Submit; the tick box submits; tabs Not started / In review / Completed count them) and the campaign's Tasks pop-up (status chip per row, Accept / Return / Reopen, a small reason box, 5–1000 characters). The pop-up is wider (820px) so a row fits on one line.
- **Messages:** Submit → the giver, PM and PIC get an action message; Accept → the doer "accepted your task" (good) and the others an info copy; Return / Reopen → the doer a warn with the reason, the others an info copy. The actor is never told. Everything goes to the campaign History.
- **Migration** `2026_12_11_000001_add_review_flow_to_feature_tasks` (`status`, `submitted_at`, `rework_count`, `return_note`); tasks already ticked become Done. Tests: 300 of 304 pass (the same 4 date-related failures as before).

## 2026-12-11 — Feature tasks: the same "Submit for review" form as a project task
- Submitting a campaign feature task now asks **What was delivered?** (required, 5–1000 characters) and **Links (optional)** (one per line, http / https only), the same pop-up as a project task, from My Tasks. In the campaign's Tasks pop-up (one pop-up at a time) the same two fields open as a small box under the task. The reviewer sees "Delivered: …" and the links on the task row while it is In review; the note goes to History and the bell message.
- **Migration** `2026_12_11_000002_add_submission_to_feature_tasks` (`submit_note`, `submit_links`). `FeatureTaskFlow::submit` now takes the note and links; `readLinks()` checks them. Tests: `MyTasksTest`, `CampaignTest` updated (23 pass).

## 2026-12-11 — Feature tasks get the same action buttons as a project task
- **My Tasks row (the person doing it):** 👁 **View** (details, delivered note + links, flag, History of the task), ▶ **Start**, 💬 **Write update** (progress 0–100 + what was done; the first one starts the task), ✉ **Submit for review**, 📅 **Request extension** (1–30 days, reason, details), 🚩 **Flag** / **Problem solved**. Same pop-ups and wording as a project task. The row now has a **Progress** bar with the last update time, 🚩 and "Extension asked" chips under the name, a Rework chip, and the **Flagged** tab counts flagged feature tasks.
- **Campaign Tasks pop-up (the reviewer):** Accept / Return / Reopen as before, plus **Approve / Reject the extra time** (an approved extension moves the due date), **Flag** and **Problem solved**; each row shows its progress, 🚩 cause and the extension asked. Flag / Return / Reopen / Submit use the small box under the task (one pop-up at a time).
- Every step is a line in the task's own history (`feature_task_updates`), goes to the campaign History and sends bell messages (update → info to the reviewers; extension asked → action; flag → warn; approve / reject → the doer). Rules in `FeatureTaskFlow`. Not copied: the time clock ("Time used" shows –).
- **Migration** `2026_12_11_000003_add_progress_flag_extension_to_feature_tasks`. Tests: 301 of 305 pass (the same 4 date-related failures); `MyTasksTest` has a new test for the buttons.

## 2026-12-11 — Feature tasks: "Time used" (the time clock)
- The clock of a feature task runs from **Start** (or the first **update**) until **Submit for review**, in working hours only (same `WorkTime` rules as a project task). The My Tasks row shows it in **Time used** ("In progress", "< 0.1 day", "3 days") with the exact time on hover; the View pop-up has a Time used tile. Rework starts the clock again and the stretches add up.
- **Migration** `2026_12_11_000004_add_time_clock_to_feature_tasks` (`started_at`, `recorded_minutes`). `MyTasksTest` checks the first update starts the clock and Submit stops it.

## 2026-12-11 — Campaign Tasks pop-up: Request extension
- The person holding a feature task now also sees 📅 **Request extension** on the task in the campaign's Tasks pop-up (it opens as the small box under the task: extra days 1–30, reason, details). Same rules and messages as from My Tasks; the reviewer approves or rejects it in the same pop-up. No migration; `CampaignTest` covers it.

## 2026-12-11 — My Tasks: the box on a campaign task is no longer pre-ticked
- The box in front of a campaign task showed a grey, ticked, locked tick when the task was In Review or Done, which looked stuck. It is now an empty box that only appears when you can submit the task (click = the Submit for review pop-up); it is never ticked, and not shown when there is nothing to submit. No migration.

## 2026-12-11 — My Tasks: the box on a campaign task is always there, same look as a project task
- The box is back on every campaign task row, the same square as a project row, never ticked. Click it = the Submit for review pop-up (greyed out when there is nothing to submit: In review / Done). No migration.

## 2026-12-11 — My Tasks: every box looks the same
- The box on a campaign task that cannot be submitted (In review / Done) was greyed out by the browser. It is no longer `disabled`: it looks exactly like the others, never ticks when clicked, and the pointer stays plain. No migration.

## 2026-12-11 — My Tasks: the title is shown once
- The page title "My Tasks" and the card heading "My tasks" were the same words twice. The card now has no heading of its own, only the "N open tasks…" line. (A list with a heading, such as the project's Tasks tab, is unchanged.) No migration.

## 2026-12-11 — Feature task View pop-up: the same layout as a project task
- The 👁 View pop-up of a campaign task now looks like the project one: status chips, Description, Delivered (when in review / done), the tile grid (**Feature**, Due with "in N days" or "submitted dd/mm/yy", Assigned to with position · department, Reviewer, Created by, Started, Time used with the hours), the Progress bar, a flag / returned note, **Progress updates** and a closed **History (n)** drop-down. The footer is just Close. No migration.

## 2026-12-11 — Campaign Tasks pop-up: aligned columns
- Rows are now a fixed grid with a heading row (Task / Assigned to / Status / Due): state circle, name, assignee (avatar + name, or the picker for managers), status chip, due chip, action icons in one right-aligned column. Fixes the ragged "too ugly" layout. CSS and markup only. No migration.

## 2026-12-11 — Removed "Finish features" / "Undo features finished" (owner request)
- Taken out of the project page Actions menu, the Projects list row menu, the bulk bar, and the "Features finished" chip on the project page and list. A project is closed from the Live stage (Close project), so a separate mark is not needed. Campaigns keep the automatic "All features live" chip. Data columns are kept; no migration.

## 2026-12-11 — New project pop-up: focus ring no longer clipped on the left
- The scrolling form body cut the left side of the focus ring on the first field. It now has equal padding on all sides, cancelled by a negative margin, so the fields keep their place. CSS only, no migration.

## 2026-12-11 — All pop-up forms: focus ring has equal room on every side
- The scrolling form area in every pop-up (`form.modal>.fgrid`) had 2px left / 4px right, so the left edge of a focused field (e.g. the "Reason for the change" box) was cut. It now has 4px on all sides, cancelled by a margin, so fields keep their place. CSS only, no migration.

## 2026-12-11 — Projects list: finished work is no longer red and goes to the bottom
- A project whose tasks are all done (but is not closed yet) no longer shows "Past end date" or a red due date; it shows a grey "All tasks done" and sorts below the open projects, next to the closed ones. It stays open until someone uses Close project. CSS-free, no migration. (Project page keeps its own rule: it never flags a project at the Live stage.)

## 2026-12-11 — My Tasks: finished campaign tasks go to the bottom
- Project tasks already put Done last. Campaign feature tasks that are done now also sit at the very end of the list (and across pages): open campaign tasks first, then project tasks, then finished campaign tasks. The feature row markup moved into `partials/feature-task-row.blade.php` (no visual change). No migration. Not run here (no PHP dependencies in this container): please run `php artisan test` after pulling.

## 2026-12-11 — New campaign wizard: smaller, team members per PIC, lighter Review
- Time fields in "Deadline for each brand" are wide enough for "06:00 PM" (no more cut-off); step bar, brand tick boxes, deadline table and Review cards are smaller and lighter (Review values are normal weight, not bold), to tally with the project pop-ups.
- Step 1: after PICs are chosen, a "Team Members" section lists each PIC's team (same group on People › Teams, or people reporting to them); tick who works on the campaign. They are saved as campaign `member`s (same role as on the campaign page) and shown on Review. A member whose PIC is later removed is dropped. No migration. New test in `CampaignTest`.

## 2026-12-11 — Campaign tasks live inside the brand box (option A)
- New migration `2026_12_11_000005_add_rollout_to_feature_tasks`: `feature_tasks.rollout_id` (nullable → `campaign_rollouts`, cascade). A task now belongs to one brand box, or to every brand of the feature (empty).
- The brand box drawer has a **Tasks** card (this brand's tasks + shared ones, who / status) and an "Add or manage tasks" button that opens the Tasks pop-up for that brand; the add form has "For: this brand only / all brands (one shared task)". Each box shows "n/m tasks". The feature column no longer has an "Add Task" button; once a feature has tasks it shows a "Tasks n/m" overview link (all brands). Review flow, My Tasks and notifications are unchanged. Not in DataPackage (feature tasks are not exported). Test added.

## 2026-12-11 — Tasks pop-up: name and brand tag on one line
- The task name and its "All brands" / brand tag sit on the same line (the tag is a small pill), notes are one line, and the columns were re-sized so names and the assignee drop-down are not cut. CSS and markup only, no migration.

## 2026-12-11 — Tasks pop-up: assignee drop-down lines up with its heading
- The drop-down had 8px of padding on its wrapper, so it started to the right of the "Assigned to" heading. Removed; CSS only, no migration.

## 2026-12-11 — Giving someone a brand task also adds them to the brand's team
- Before, the owner had to add the person to the brand box ("Add Member" / Assign To) and again as the assignee of each task. Now a brand-scoped task automatically puts its assignee on that brand's team (add, edit and reassign), so the box can move on without a second assignment. Shared (all-brands) tasks do not change any team. PHP only, no migration. Test extended.

## 2026-12-11 — A shared (all-brands) task also puts its doer on every brand box
- A task for all brands now adds the assignee to the team of every box of that feature, so the box no longer asks for "Add Member". New migration `2026_12_11_000006_put_task_assignees_on_their_brand_teams` does the same for tasks that already exist (data only, no schema change). Test extended.

## 2026-12-11 — New campaign wizard: Team Members grouped by team
- Two PICs from the same team now show that team once (card title = team, PIC names beside it), each person appears once across all teams, people sit in columns, and every team has "Tick all / Untick all". PHP + CSS, no migration. Test updated.

## 2026-12-11 — New campaign Team Members now uses the same block as New project
- The campaign wizard shows the same picker as New project: "n of m selected", Select All / Clear, search, person cards with avatar. It lists the union of the chosen PICs' teams, each person once (replaces the per-team cards from earlier today). Saved as campaign members. No migration.

## 2026-12-11 — New campaign: Team Members is its own step (like New project)
- The wizard now has 6 steps: Details · Team · Brands · Features · Who gets what · Review. The Team step shows the same picker as New project (PICs' teams, Select All / Clear, search); it is optional and shows a short note when the chosen PICs have no team. Step numbers in the tests moved by one. No migration.

## 2026-12-11 — People & roles pop-up (campaign and project): Members come from the PICs' teams
- The "Member" button next to all 55 people is gone. Below the list there is now the same Team Members picker as in New project / New campaign: the people of the chosen PICs' teams (same group on People › Teams, or reporting to them), plus anyone already a member, with Select All / Clear. It follows the PIC ticks live. Shared partial `partials/team-picker.blade.php`; helper `WorkPeople::teamIdsOf`. No migration.

## 2026-12-11 — People drop-down: one neat line per person
- The name no longer wraps ("Leon / Ong"); the position takes the rest of the line and is cut with …; the list is at least 320px wide. CSS + one number in `pms.js`; run `npm run build`. No migration.

## 2026-12-11 — Brand task drawer: fill in everything on one screen
- The Details card of the brand task drawer is now the form itself (PIC, name, go-live, links, Assign to, description) for people who may edit: **Save**, or **Save And Start Work** in the To do stage. No more "Add Member" button that opens a pop-up. The pop-up code stays for other entry points. `CampaignPage::saveRollInline`, form state `rf`; the save logic is shared (`applyRollForm`). No migration. Test added.

## 2026-12-11 — Brand task drawer form: smaller scale
- Fields 32px high, 12.5px text, smaller labels, gaps and buttons, same scale as the Tasks pop-up. CSS only, no migration.

## 2026-12-11 — Brand task drawer: no PIC field, "Team" lists only the campaign's own people
- The drawer form no longer asks for a PIC (the box keeps the one it has) and the field is now called **Team**; it lists only people already on the campaign (PM / PIC / Designer / Member) instead of the PIC's whole department. The old Edit pop-up keeps its PIC + department list. No migration. Test updated.

## 2026-12-11 — Brand task drawer: one "Person in charge"
- The Team list in the drawer form is now a single **Person in charge** (from the campaign team; saved as the box's PIC and added to its team). The small jobs go to staff as Tasks; whoever gets a task joins the box's team. Changing the person in charge removes the old one from the team unless they hold a task there. Save And Start Work needs the person in charge. No migration. Test updated.

## 2026-12-11 — Campaign brand tasks can start any time (prerequisites no longer hold them back)
- Moving a brand task out of "To do" no longer waits for the Prerequisites. Only going **Live** still needs every Prerequisite Done. Message and Overview hint reworded. `RolloutRules::prerequisiteBlock`. No migration. Lifecycle test updated.

## 2026-12-11 — Brand task drawer: actions top right, Tasks under Requirements
- The Start Work / Move Back buttons now sit at the top right, on the same line as the stage track (they wrap under it on a narrow screen).
- The right column stacks Requirements and Tasks; the left column is the Details form. No migration.

## 2026-12-11 — Pop-ups opened from the brand drawer no longer flash
- The drawer used to disappear while a pop-up (Requirements, Tasks, Share, Hold…) was open, then slide in again on close. It now stays behind the pop-up, and the pop-up opens without the fade-in. The drawer buttons stay right-aligned. No migration.

## 2026-12-11 — Copy To Other Brands
- The brand drawer (To do stage and others, when other brands of the same feature are still To do) has a "Copy To Other Brands" button next to Save. A pop-up lists those brands; tick them and Copy.
- It copies the description and the latest requirements (a brand that already has requirements keeps its own), and, if ticked, the person in charge and team. Each brand keeps its own name, go-live date and links. Tasks are not copied (their assignees can differ per brand). Logged on each brand and in the campaign log. No migration. New test in CampaignTest.

## 2026-12-11 — Brand drawer actions are icon buttons
- Next step, Put on hold and Move back at the top right are now icon-only buttons; the name shows on hover (and as the screen-reader label). The next-step button keeps the stage colour. No migration.

## 2026-12-11 — Close a project or campaign any time
- Project: "Close project" is now in the Actions menu while the project is running (from Planning on), so it no longer waits for every milestone to be Done. The close pop-up still needs every task Done.
- Campaign: Change Status gets "Completed" (a pop-up with an optional note; it says how many brand tasks are not Live yet) and "Active" reopens a completed campaign. Logged in the campaign activity. No migration. New test in CampaignTest.

## 2026-12-11 — Clients page: tighter cards
- Smaller logo, name, count boxes and paddings on the client cards and the search bar; table rows a little shorter. CSS only, no migration.

## 2026-12-11 — Clients: shorter select box and bulk bar
- "Select All PICs" is now "Select All" with the count; once something is ticked it says "n Selected". The bulk bar's Reset Password / Unlock / Switch Off / Switch On / Clear Selection are icon buttons (name on hover), and the bar is thinner. No migration.

## 2026-12-11 — Clients: PIC columns line up across cards
- Each client card's PIC table sized its own columns, so Username / Sign-in / Last sign-in sat in different places on every card. All cards now use the same fixed column widths (phones keep the card layout). CSS only, no migration.

## 2026-12-11 — Clients: Unlock is an icon button
- The per-PIC Unlock button is icon-only (name on hover), like the other row actions. No migration, no build needed.

## 2026-12-11 — Clients: search bar row on one line
- Search box, "n of n clients" and Select All now share one height and baseline; the PIC count badge on Select All is removed. No migration.

## 2026-12-11 — Time Report: summary cards match the other pages
- The five summary cards (Tasks Finished, On Time, Avg Time Per Task, Total Time Used, Sent Back) were missing the icon and inner wrapper that the Overview / Campaign / Project cards have, so the label and the number sat on one line and looked small. They now use the same card markup (icon on the right, label above the number). Blade only; no migration, no build.

## 2026-12-11 — Templates page: smaller type, tighter spacing, icon buttons
- Section titles 18 → 15px, card titles 16 → 14px, milestone and checklist rows 13.5 → 12.5px, card padding 18/20 → 12/14px, grid gap 16 → 10px. Rename / Edit / Archive / Restore are icon buttons (name on hover). CSS and Blade only, no migration.

## 2026-12-11 — Time Report: same summary cards as Projects & Campaigns
- The summary cards use the Projects page card (number on top, label below, same size and gap) instead of the Overview tile with an icon, so the two pages match. They are not clickable. CSS and Blade only, no migration.

## 2026-12-11 — Templates: shorter notes, space between sections
- The notes under the Project / Prerequisite / Campaign Feature / Archived headings are one short line each. Each section has 18px of space above it. No migration.

## 2026-12-11 — Projects & Campaigns: less space under the count cards
- The gap between the count cards and the list below went from about 24px to about 10px, and the gap between cards from 14 to 10px (also on Time Report, which uses the same row). CSS only, no migration.

## 2026-12-11 — Templates: one tab per section
- The Templates page has tabs: Project Templates, Prerequisite Templates, Campaign Features and (when there are some) Archived. Only the chosen section shows; the tab is kept in the URL (?tab=pre). The big section titles are gone since the tab says it. The old "Archived templates" expander is now the Archived tab. No migration. Tests updated.

## 2026-12-11 — Templates: Campaign Features rows match the rest
- The feature rows still used the old, larger type (name 15px bold, 32px icon, 10px padding). They now use the same scale as the template cards: name 12.5px, note 11.5px, 26px icon, 7px padding, 28px action buttons. CSS only, no migration.

## 2026-12-11 — One type scale across the system
- Measured the main pages in the browser (page title, card title, table cells, table headers, buttons) and fixed the ones that differed: all page titles 20px; card titles 14px / 600; table cells 12.5px and headers 10.5px (My Tasks, Project Tasks, Campaign list and the campaign grid were 13–13.5px / 12px); buttons 13px, 32px high, weight 500 (Overview and Global Settings were 36px / 600). Card padding still varies by 1–3px between pages (9–16px) and the Access Roles matrix keeps its 11px cells on purpose. CSS only, no migration.

## 2026-12-11 — Access Roles: better matrix (option B)
- One table at a time with tabs (Pages / Actions, kept in the URL as ?tab=), a search box, "Show only changes" and Reset to default for the open tab. Cells that differ from the built-in default have a blue frame (`AccessRoles::pageChanged` / `actionChanged`, new `Access::defaultLevel`). Each role header shows how many pages / actions it has (n/total); click it to highlight that column; the first column stays put when scrolling sideways. The role cards on top are gone (account counts and the description are in the header tooltip). No migration; tests updated, 1 new.

## 2026-12-11 — Count cards with the small icon (Projects & Campaigns, Time Report)
- The count cards now look like the Overview ones: label above the number, a small coloured icon on the right. They are still clickable filters on Projects & Campaigns. No migration.

## 2026-12-11 — Access Roles: shorter footer note
- The note under the table is now one short legend: "Changed from default" (plus "Dept / Own" on the Actions tab). The long sentences are gone. No migration.

## 2026-12-11 — Access Roles: tabs and tools on separate rows
- The Pages / Actions tabs are bigger (15px) and sit on their own row; search, Show Only Changes and Reset To Default are on a second row below. No migration.

## 2026-12-11 — Access Roles: no footer text
- The legend line under the table is gone. "Blue frame = differs from the default" is a hover tip on Show Only Changes; "Dept / Own" is a hover tip on the Action column title (small info icon). No migration.

## 2026-12-11 — Global Settings: smaller type and spacing
- Cards 12/14px padding, card titles 14px, notes and hints 12px, labels 12px, fields and buttons 32px high, tighter rows and health-check boxes (icons 16px, names 12.5px), key/value lists 12.5px. Same scale as the other pages. CSS and one class on the cards, no migration.

## 2026-12-11 — Global Settings › Deployment: smaller boxes
- The four boxes (Version, Branch, Last check, Deploys) are shorter (30px icon, 15px value, 10.5px label), the info bar is 12px, the empty state is smaller. CSS only, no migration.

## 2026-12-11 — New Project: Duration box matches the fields
- The Duration box was 44px high with 14px bold text; it is now 38px (same as the Start / Deadline fields) with 12.5px medium text. CSS only, no migration.

## 2026-12-11 — Pop-up and drawer fields are 32px
- Text fields, drop-downs, the Duration box and search boxes inside pop-ups and drawers are 32px high with 12.5px text (they were 36–44px / 13–14px). Text areas keep their height. Full test suite: 311 tests, the same 4 known date-related failures (3 ClientWorkTest, 1 DataTransferTest). CSS only, no migration.

## 2026-12-11 — Progress update at 100% can send the task for review
- In "Today's update", dragging the progress to 100% shows a tick "It is finished: send it for review to <reviewer>" (ticked by default, only for the assignee of a running task that has a reviewer). Saving then writes the update and submits the task in one step: status In Review, clock stopped, reviewer told, same as the Submit button (the note is used as the delivery note, no links). Un-tick it to keep the task In Progress. No migration. Two new tests in MyTasksTest.

## 2026-12-15 — Notifications panel sits right under the bell; lighter hover words
- The Notifications panel had a fixed top of 60px, so a gap showed under the bell. It now opens 6px under the bell that is on screen (`pmsBellExpanded` in `resources/js/pms.js`).
- The hover words (`#tip`, every `data-tip`) are now a light card: white, thin border, soft shadow, 11.5px regular text. Before: a heavy dark block.
- No migration. Run `npm run build`, then Ctrl+F5.

## 2026-12-15 — New Campaign pop-up looks like New Project
- Same header (title "New Campaign", grey line "Step n of 6 · name") and the same step cards (`np-steps`) as New Project. Six cards fit on one row. Fields, steps and buttons are unchanged.
- Field rows in step 1 have the same 16px spacing as New Project.
- No migration. Run `npm run build`, then Ctrl+F5.

## 2026-12-15 — Date hover on the Projects list no longer covers the row below
- The hover with the start and end dates was on the whole Due cell, so it opened under the cell and hid the next row. It is now on the date itself and opens above it (`data-tip-top`, `resources/js/pms.js`).
- No migration. Run `npm run build`, then Ctrl+F5.

## 2026-12-15 — New Campaign: People & Roles moved to the Team step
- Step 1 Details now holds name, description, dates and Requirements. Step 2 Team holds People & Roles, then Team Members under it (the team list is built from the PICs picked just above). Still 6 steps.
- The "pick at least one Project Manager" rule now checks on step 2 (`NewCampaign::check`), and still runs again before saving.
- New test `test_the_project_manager_is_asked_for_on_the_team_step_not_on_details`. No migration. Run `npm run build`, then Ctrl+F5.

## 2026-12-15 — New Campaign step cards on one line
- "Who Gets What" no longer wraps: the six step cards stay on one row, sized by their text (CSS only, `.np-steps.wz6`). On phones (under 700px) they wrap to two rows again.
- No migration. Run `npm run build`, then Ctrl+F5.

## 2026-12-15 — New Campaign: Requirements is a button until clicked
- Step 1 shows the Requirements title, the short note and an "Add Requirement" button. The Note / Type / Link form opens only after the click, with Add and Cancel. After a successful Add the form closes again; requirements already added stay listed.
- Nothing about what is saved has changed. No migration. Run `npm run build`, then Ctrl+F5.

## 2026-12-15 — New Campaign › Features: optional Details for a new feature
- Typing a new feature name opens an optional "Details" box (same wording as the Add Feature pop-up). Press Add and the text is saved with the feature (`featDesc`), copied into each of its brand tasks, and saved to Templates when "Keep it" is chosen.
- A feature picked from Templates now also brings its Templates description into the campaign and its brand tasks (before, only the name was copied).
- The campaign wizard test now checks the description in all three places. No migration. Run `npm run build`, then Ctrl+F5.

## 2026-12-15 — Small polish: New Campaign buttons, Access Roles tabs and group rows
- New Campaign › Requirements: Add to Requirements and Cancel sit side by side.
- New Campaign › Features: the Keep it / Only this campaign question has two buttons of the same size (32px, 12.5px) and a smaller bar.
- Access Roles: the Pages / Actions tabs are smaller (13.5px); the group rows (Overview, Work, Company …) are darker blue with a blue edge and heavier text so they stand out from the page rows.
- CSS and one Blade line only. No migration. Run `npm run build`, then Ctrl+F5.

## 2026-12-15 — New Campaign › Review is tighter
- Smaller summary cards, list and "What happens next" note (CSS only, scoped to pop-ups). No migration. Run `npm run build`, then Ctrl+F5.

## 2026-12-15 — New Campaign › Keep it button icon was invisible
- The bookmark icon inside "Keep it" was blue on a blue button, so it looked like an empty gap and pushed the text off-centre. It now takes the button's own text colour (white). CSS only. No migration. Run `npm run build`, then Ctrl+F5.

## 2026-12-15 — No dates in the past in New Campaign and New Project
- New Campaign: a brand's go-live / deadline (step 3 Brands) and a feature's go-live (step 5 Who Gets What) cannot be before today. The date pickers stop at today, and Next also says "… cannot be in the past" if a date is typed in.
- New Project: the Deadline cannot be before today (same two checks).
- The start dates stay free, so work that has already begun can still be created. Opening an existing project or campaign is not affected.
- Tests: `test_the_wizard_refuses_dates_in_the_past`, `test_a_deadline_in_the_past_is_refused`. The same 4 known date-dependent failures remain. No migration. Run `npm run build`, then Ctrl+F5.

## 2026-12-15 — New Campaign › Review cards coloured by type
- Each summary card has a small icon and a coloured left edge: Campaign navy, Dates sky, Project managers / PICs / Designers / Members violet, Clients teal (CSS `.rv-c`). Same text and data as before. No migration. Run `npm run build`, then Ctrl+F5.

## 2026-12-15 — Audit log: Item on one line
- The type chip (Client, Other, Sign-In …) and the item name sit on one line; names longer than the column are cut with "…" and show in full on hover. CSS and one Blade line. No migration. Run `npm run build`, then Ctrl+F5.

## 2026-12-15 — Templates and Access Roles use the Global Settings tab bar
- Templates (Project Templates / Prerequisite Templates / Campaign Features / Archived) and Access Roles (Pages / Actions) now use the same pill tab bar as Global Settings (`ptabs` / `ptab`): rounded grey bar, blue active tab, an icon and a small count. The old underline tabs are gone from those two pages. Other tab bars (Projects & Campaigns pages, Tasks, Org chart, client view) are unchanged. No migration. Run `npm run build`, then Ctrl+F5.

## 2026-12-15 — Less space under the tab bar (Global Settings, Templates, Access Roles)
- The gap between the pill tab bar and the content is 8px instead of 16px on all three pages. One style value each; no migration. No build is needed, only a page reload.

## 2026-12-15 — Tab bar gap smaller again
- The gap under the pill tab bar (Global Settings, Templates, Access Roles) is now 2px, because the page already adds its own space below it. Page markup only; no migration, no build.

## 2026-12-15 — My Profile on the small scale
- My Profile cards use the Global Settings scale: 12/14 padding, 16px name with a 40px avatar, 13.5px section titles, 12.5px rows, 32px buttons, 12px notes (CSS only). No migration. Run `npm run build`, then Ctrl+F5.

## 2026-12-15 — Tasks list: heading closer to its tabs
- The gap between "Tasks" and the quick-filter tabs (All / Overdue / …) is smaller: the heading's 16px bottom margin and the tab row's top padding are removed (CSS only). No migration. Run `npm run build`, then Ctrl+F5.

## 2026-12-15 — New Project / New Campaign: step arrows and tighter spacing
- The step cards are joined by a small arrow (green after a finished step, grey after the others) so the order reads left to right.
- Less space under the step bar and between sections: pop-up body gap 12px (was 16px), section titles have 8px top padding (was 14px), the note lines under titles have no extra margin. CSS only. No migration. Run `npm run build`, then Ctrl+F5.

## 2026-12-15 — Project page: Project team beside the header (option B)
- The Project team card moved from the Overview tab to the top right, next to the header card (progress ring and facts). It shows on every tab, one plain line per role (Project managers, PIC, Designers, Members) with names only; the Manage button stays. The hover on a name still shows position and team. The header facts are now 3 columns × 2 rows. Staging And Live Links takes the full width below the stages.
- Phones: the two cards stack. The campaign page is unchanged. No migration. Run `npm run build`, then Ctrl+F5.

## 2026-12-15 — Campaign page: Project team beside the header
- Same as the Project page: the Project team card sits at the top right beside the header card (names only, one line per role: Project managers, PIC, Designers, Members; Manage button; hover shows position and team). The header's seven facts are in 4 columns, then 3. "Going live soon" takes the full width on Overview. The label column of the team card is wider so "Project managers" stays on one line (also on the Project page). No migration. Run `npm run build`, then Ctrl+F5.

## 2026-12-15 — New Project / New Campaign: less space under the header and the step bar
- The pop-up's own gap is 8px (was 12px), the step bar has no extra bottom margin, the body no longer pads its top, and the first section title has 6px above it. So header → steps → divider → title are all closer. CSS only. No migration. Run `npm run build`, then Ctrl+F5.

## 2026-12-15 — Project and Campaign pages: team option C, Requirements under Prerequisites
- Project team card (option C): the manager(s) in a highlighted block, then PIC / Designers / Members as quiet lines.
- Overview tab: Prerequisites with Requirements under it on the left; on the right, Staging And Live Links (project) or Going Live Soon (campaign). CSS `.pv-split`, `.pv-left`, `.pt-lead`. No migration. Run `npm run build`, then Ctrl+F5.

## 2026-12-15 — New Project / New Campaign: line + arrow between steps, tighter body
- The step cards are joined by a line with an arrow head (green after a finished step, grey otherwise); the gap between cards is 16px.
- Less space between the section title, its note, the People & Roles summary box (7px padding) and the people list (6px gaps). CSS only. No migration. Run `npm run build`, then Ctrl+F5.

## 2026-12-15 — Requirement rows smaller
- Rows in Requirements (project, campaign, New Campaign pop-up): 6px/10px padding, 26px icon, 12.5px title, 12px link, 11px "Added by" line. CSS only. No migration. Run `npm run build`, then Ctrl+F5.

## 2026-12-15 — Wizard steps follow the design image
- The step cards are compact (as wide as their text) and joined by long lines with an arrow head that use the free width; the line is green after a finished step and grey otherwise. Both pop-ups now have a small connector item between the steps (`li.cn`). On phones (under 760px) the connectors are hidden and the cards wrap. No migration. Run `npm run build`, then Ctrl+F5.

## 2026-12-15 — Task list filters as buttons + Reset; system scroll bars
- Task list (My Tasks, project Tasks tab): the Filters panel and the Sort drop-down are gone. Employee and Status are two buttons, each opens a short list (the chosen value shows on the button, blue when on); a Reset button appears when a filter, the search or a sort is on and puts the list back to default (`TaskList::resetAll`). Sorting is by the column headers (phones have no column headers, so no sort there).
- Scroll bars in the whole system: slim 8px, rounded, soft blue-grey thumb on a clear track, darker on hover, no arrow buttons; light thumb on the dark sidebar; Firefox gets thin + the same colour. CSS only. No migration. Run `npm run build`, then Ctrl+F5.

## 2026-12-15 — Step connectors tidied
New Project / New Campaign step bar: connectors are now a thin, even-length line with a small chevron, centred between the cards (the old long line with a heavy head looked uneven). CSS only; no migration.

## 2026-12-15 — Reason lists reworded
Return-the-work reasons are now: Incomplete deliverables, Does not meet the requirements, Defects found, Quality below standard, Other. Hold and Archive lists end with a plain "Other" (no "explain in the note"). The placeholder reads "Select a reason". Old history entries keep their original text. No migration, no build needed.

## 2026-12-15 — Time Report striped rows
Person rows 1, 3, 5 … in the Time Report table have a light tint; rows 2, 4, 6 … stay white. Opening a person does not change the pattern. CSS/Blade only; no migration.

## 2026-12-15 — Time Report: tint stays when a row is opened
A tinted person row keeps its colour when opened; the detail panel below it is plain white. CSS only; no migration.

## 2026-12-15 — Task view: order toggle, flush lists, slimmer flag badge
In the task pop-up, Progress updates and History each have a small "Newest first / Oldest first" toggle with an up/down arrow. The two lists no longer have the indented left line, so dates line up with the cards above. The red Flagged badge has less padding and spacing. No migration.

## 2026-12-15 — Task view lists tighter
Entries in Progress updates and History sit closer together (3px gap, no extra padding), and the quote under an entry sits 1px below its line. CSS only; no migration.

## 2026-12-15 — Task view: time-direction arrow
Progress updates and History have a thin arrow down the left side. Newest first = arrow head at the top; Oldest first = arrow head at the bottom (follows the toggle). CSS only; no migration.

## 2026-12-15 — Task view: timeline layout for updates and history
Progress updates and History use a timeline: a dot per entry (red = rework / flag, teal = done / cleared / submitted, blue = other), the title in bold, "Person · date" in grey beside it, the detail on the next line and any quote in a soft box. This replaces the arrow line. The Newest / Oldest first toggle stays. No migration.

## 2026-12-15 — Task view timeline: arrow back
The arrowhead is back on the timeline line (top = newest first, bottom = oldest first), so the direction is clear. CSS only; no migration.

## 2026-12-15 — Timeline dots centred on the line
Dots in the task view timeline are now centred on the line, with room above the first dot for the arrow head. CSS only; no migration.

## 2026-12-15 — Task view: Newest / Oldest toggle removed
The Newest first / Oldest first buttons above Progress updates and History are gone; both lists always show newest first (arrow head at the top). No migration.

## 2026-12-15 — Brand pop-up: arrow steps, smaller buttons, flat cards, no Activity
The steps 1–5 are joined by arrows (teal once passed). Round buttons and the small action buttons are smaller with lighter text. The Details / Requirements / Tasks cards lose their box and left padding, so everything sits on the same left line as the title and steps. The Activity drop-down is removed (the log still goes to the audit log). No migration.

## 2026-12-15 — Task view: tighter description and detail cells
Less space under the Description text and under each detail cell (padding and line height), and 8px between blocks. CSS only; no migration.

## 2026-12-15 — Access Roles Actions: On/Off as switches
Actions that are only On or Off now use the same switch as the Pages tab (System Admin shows a locked On switch). Actions with levels (All / Dept / Own) keep their small drop-down because a switch cannot show three levels. No migration.

## 2026-12-15 — Brand pop-up: Add task / pencil per task
In a brand box, each task row has a pencil that opens a pop-up with only that task (Edit Task); the button below is now "Add task" and opens only the add form (no list of other tasks). Saving closes the pop-up. Gaps in the Requirements / Details cards are tighter. The full task list pop-up still opens from the campaign grid. No migration.

## 2026-12-15 — Task pop-ups: no status circle, Delete button, tighter brand header
The round status circle is gone from task rows (brand box and task pop-up). The Edit Task pop-up has no X in its corner (Close stays at the bottom) and Delete is a button at the bottom left (asks first) instead of a trash icon on the row. The brand pop-up header has less space and a slightly bigger title (19px). No migration.

## 2026-12-15 — Edit Task / Add Task pop-up tidied
The single-task pop-ups are narrower (600px). The task shows as one slim summary line (name, brand tag, status, actions) instead of a table, because the form below already has who and due date. Form fields and footer buttons use the smaller sizes. No migration.

## 2026-12-15 — Edit Task pop-up: one left line
The icon, summary line, labels, fields and Delete button now start on the same left edge (the fields were 4px left of the rest). CSS only; no migration.

## 2026-12-15 — Task list pop-up in colour
The header row is tinted, and each task row has a coloured left edge and a soft background that follows its status (grey Not started, blue In progress, violet In review, red Rework, green Done, amber Paused, orange Blocked). CSS and one class in Blade; no migration.

## 2026-12-15 — Campaign form pop-ups tighter
Send To Client For Testing, Schedule, Hold and the other campaign form pop-ups: smaller gap under the header, and the blue info note has less padding. CSS only; no migration.

## 2026-12-15 — Header cards half and half
On the project and campaign pages the details card and the Project Team card are each half of the row (was about 63% / 37%). CSS only; no migration.

## 2026-12-15 — Header cards 60 / 40
Details card 60%, Project Team card 40% (3fr / 2fr). CSS only; no migration.

## 2026-12-15 — Audit Log striped rows
Rows 1, 3, 5 … of the Audit Log are tinted like the Time Report (failed rows keep their red). No migration.

## 2026-12-15 — Audit entry as a short pop-up
Opening an Audit Log entry shows a centred pop-up as tall as its content (max 88% of the screen, scrolls if longer), 560px wide, instead of a full-height side panel. No migration.

## 2026-12-15 — Audit entry pop-up: one text size, tighter
Body text 12.5px, labels 12px, small notes 11.5px; smaller gaps between the story box, the details, What Changed and the lock note. CSS only; no migration.

## 2026-12-15 — Audit entry pop-up: one left line
Header, What happened, the detail rows, What Changed and the lock note all start on the same left edge: the story and change boxes no longer have a frame or inner left padding. CSS only; no migration.

## 2026-12-15 — Audit entry pop-up: two text styles
Main text 12.5px dark, notes and labels 12px grey, bold 600 everywhere (the story, values, changed values and headings had different sizes and colours). No migration.

## 2026-12-15 — Audit entry pop-up: header spacing
Less space under the date and above the story line. CSS only; no migration.

## 2026-12-15 — Audit item-type badges in colour
The type badge (System, Work, Client, Employee, Group, Sign-in, Export, Other) now has its own colour in the list, the phone cards and the entry pop-up; it was pale grey. No migration.

## 2026-12-15 — Access Roles badges smaller
The Always / All / Dept / Own / Off badges use a smaller word (10.5px, was 12px) and a slimmer pill. The blue frame on some cells is by design: it marks a cell that differs from the default (see the hint on Show Only Changes). No migration.

## 2026-12-15 — Access Roles: no frame on changed cells
The blue frame around cells that differ from the default is removed. Show Only Changes and Reset To Default still work; the hint on Show Only Changes now says what it does. No migration.

## 2026-12-15 — Stage bars as pills + arrows; task view one left line
Project / Campaign / client Campaign stage bars now use numbered pills joined by thin arrows (same as the New Project wizard): teal done, blue current, red late / declined, amber on hold, grey next. In the task pop-up the Description and the detail grid no longer have a frame or left padding, so their text starts on the same left line as the chips and Progress. CSS only; no migration.

## 2026-12-15 — All form pop-ups tighter
Request Extension, Flag, Submit For Review and the other form pop-ups: 8px between parts, less padding on the blue info note, label and hint spacing closer. CSS only; no migration.

## 2026-12-15 — Teams and Designations pages removed
Owner asked to remove the Teams and Designations pages. Removed: the two menu items, the two routes, `App\Livewire\Teams` / `Designations` and their views, and the tests that only covered them (DesignationLadderTest, TeamLeadRoleTest, 5 Teams-page tests in TeamsOrgChartTest, the Designations parts of OrganizationTest). The page keys `teams` / `designations` are gone from `config/pms.php` (menu, built pages, default pages per role), so they no longer show in Access Roles › Pages. Kept: the `teams` and `designations` tables, models, Data export / import, and the Access Roles action "Manage groups and team leads". No migration. Full suite: 4 failures that already failed before (date-dependent ClientWorkTest ×3, DataTransferTest christmas sample).
❓ Pending: pulling Departments, Employees, Organization Chart and Profile from branch `ppms` of the owner's other repository — that repository was not reachable from this session (no GitHub access), so nothing was pulled.

## 2026-12-15 — Departments follows the People mockup (Career Ladder card)
Owner sent `PM-mock-people.html` and asked for Departments, Employees, Organization Chart and Profile to follow it. First page done: **Departments**. The table is Department · Head of Department · Team · Headcount · Actions (Type column and the up / down arrows removed; Team chips show the lead with the crown). The **Career Ladder** card is back on the right: one bar per designation with its own colour, drag to reorder, click a bar to rename / recolour / View / delete, Add on top; deleting is refused while someone holds it. New component `App\Livewire\Designations` (a card, no page of its own). **Migration** `2026_12_15_000001_add_color_to_designations` (existing rows get their track colour); `color` added to DataPackage export / import. The Add / Edit department pop-up no longer asks for Type (new ones are Delivery). Tests: new `CareerLadderTest`, `OrganizationTest` / `DepartmentOrderTest` updated. ui-standards #41 rewritten. Next: Employees, Organization Chart, Profile.
Same day: the Departments column headers sort (Department, Head of Department, Team, Headcount): one click A–Z, two clicks Z–A, a third goes back to the saved order. No migration.

## 2026-12-15 — Employees follows the People mockup (By Team and List)
Second page of the People mockup. **Employees**: one-row toolbar (By Team / List, search, Departments, Teams, Designations, Statuses, Export CSV). **By Team** is the default (kept in the session): top table, department headings with New Team, the department's people in no team, then a box per team with its Team Lead crown, Add People, Edit, Delete, and a table with Employee · Designation · Work Email · Reports To · Position Title · Status · Account · Actions. Team Leads can be set from the row (crown) and people removed from a team. **List** is the flat table with a new Team column. The Head of Department has no crown. The old Teams logic is back as `App\Livewire\Teams`, now a modal-only component the page opens (New / Edit team with members, leads and reporting; remove; delete). New filter `fTeam`, `mode`, `closed`, `closedDepts`, `groups()` on `App\Livewire\Employees`. No migration. Tests: five new tests in `EmployeesTest`, two updated. ui-standards #42. **Not built yet** (in the mockup): Archive and the Archived button, Move to Department, bulk Add to Team. Next: Organization Chart, Profile.


## 2026-12-15 — Add / Edit Employee is a pop-up (People mockup)
Owner: "for employee part, pop up like this". `EmployeeEdit` is now an embedded modal on Employees (events `employee-new` / `employee-edit {id}`, edit icons and Add Employee open it; saving closes it, refreshes the list and shows a toast; a new person still gets the temporary-password pop-up). Fields follow the screenshot, see ui-standards #43. **New:** Display Name (Nickname) (migration `2026_12_15_000002_add_display_name_to_employees`, also in Data export / import and the audit detail); Reset Password on Save (same rules, sign-out and logs as the Employees reset). **Removed from the form:** Employment Type, Job Description (values kept). `/employees/new` and `/employees/{id}/edit` open the list with the pop-up and keep the 403 rules. Also fixed the By Team columns so Employee no longer collapses at 1280px. Tests: 313 run, only the 4 known date-dependent tests fail (ClientWorkTest ×3, DataTransferTest christmas sample); 2 new tests.

## 2026-12-15 — Employees pop-ups on one line, quick view as a pop-up, Password on Add Employee
Owner feedback with screenshots. (1) By Team: department arrow, team arrows, header and row checkboxes and the empty-team text now start on the same x. (2) Quick view is a centred pop-up like Edit Employee, with smaller buttons and tighter spacing (ui-standards #44). (3) Reset Password pop-up and the Password row: no inner box, everything on one left line. (4) Add Employee: placeholders from the mockup ("As per IC / passport", "Preferred name", "e.g. Graphic Designer"), "Assigned by the system", and a Password row (blank = system makes one, shown once; typed = used). No migration. Tests: 4 known date-dependent failures only; 1 new test.

## 2026-12-15 — Pop-up chips readable, Password row tidied
Owner: grey and sky chips in the Employees pop-ups were too pale (darker text and background now); in Add / Edit Employee the Generate and Copy buttons crowded the footer, so they are now small links on the Password label line and the input has the full width; footer has more space above it. No migration.

## 2026-12-15 — Organization Chart follows the People mockup
Third page of the People mockup. One board instead of the two tabs: bar with the Team Lead note and head count, zoom (Fit / Reset View, drag, wheel), Download PNG / JPG / PDF; CEO → GM at the top; one card per department with the Head of Department row, people in no team, then each team; the chart picks the column count that fits (`fitOrg`, `resetOrg` in pms.js). The Reporting Lines tree and its legend are removed (ui-standards #45). The Head of Department row uses Departments › Head. No migration. Tests: only the 4 known date-dependent failures; the chart test was rewritten.

## 2026-12-15 — Buttons and hovers use the theme colours
Owner: the buttons and their hover colours were not consistent. The CSS had 19 hover rules with their own hard-coded light blues (#f4f9ff, #eef5ff, #f9fbff, #f0f6ff, #f7fbff, #f6f9fe …), three border blues and separate dark red / green hovers. They now use the theme tokens: `--blue-xl` for every light hover, `--line-h` for hover borders, `--red-d` and `--green-d` for the dark danger / success hovers; the Success button (`.btn.ok`) uses the theme green. Button sets: primary blue → blue-d, secondary white → blue-xl with a blue border, danger red → red-d, outline danger → red-bg, icon buttons → blue-xl. No migration.

## 2026-12-15 — My Profile follows the People mockup
Last page of the People mockup. One wide Employment card (avatar, name, chips, Change Password, 12 fields four to a row incl. Display Name and Team) and a row of three Account and Security cards (Sign-in, Two-factor authentication, Signed-in Devices); see ui-standards #46. CSS from the mock added at the end of pms.css; the page title is "My Profile". No migration. Tests: only the 4 known date-dependent failures.

## 2026-12-15 — No underline on hover
Owner: the underline on hovered words (for example the Projects stage "In progress") looked ugly. Every hover underline is removed (Employees names, popover titles, "more" links, stage names, the Password Generate / Copy links) and `a`, `button`, `.link` and `summary` never underline on hover; the colour changes instead. CSS only, no migration.

## 2026-12-15 — Campaign Stages card: People & Roles button removed
Owner: the "People & Roles" button on the Campaign Stages card is removed. People and roles are still edited from the Team card of the campaign page. View only, no migration.

## 2026-12-15 — Lighter striped rows (Time Report, Audit Log)
Owner: the tint on every other row was too dark. The stripe is now #f3f7fd and the hover #e9f0fa on both the Time Report and the Audit Log. CSS only, no migration.

## 2026-12-16 — Notifications panel stays closed until the bell is pressed
Owner: the panel looked always open and had a gap above it. It is closed on every page load here (checked on Overview, Employees and My Profile at desktop and phone width). To make sure it can never show by itself, `hidden` now wins over every other rule (`!important`) and the panel has `x-cloak`. New notifications show on the red badge on the bell; the panel opens only when the bell is pressed. It also sits closer to the bell (52px from the top). CSS and view only, no migration.

## 2026-12-16 — Projects & Campaigns toolbar: three filter buttons, no Sort box
Owner: remove the Sort box and show the three filters as buttons. The Filters pop-over is gone; Status, Client and Managed By are now three drop-downs in the toolbar (All Statuses / All Clients / All Managers), like Employees. The Sort box is removed (the column headers still sort). The filter chips and Clear all below the toolbar stay. View and CSS only, no migration.

## 2026-12-16 — Pick list width, cut-off focus ring, stronger note colours
Owner screenshots: (1) the "Assign To" list was wider than its box (the pick list had a 320px minimum); it now has the width of its box (200px minimum). (2) The blue focus ring of a field next to the edge of a pop-up was cut off at the left and right; the pop-up body now has 4px of room for it. (3) Info notes, the task rows and header of the task pop-up, and the Head of Department row of the Organization Chart have a stronger background colour (#dcebff note, status tints such as #dce9ff, #d3f1ea, #fcdcdc, #ffecc2). CSS and one JS number, no migration.

## 2026-12-16 — Less space between fields in pop-ups
Owner (Requirements pop-up): too much space between a text box and the next label. Boxes in pop-up forms are block elements now (no extra line gap under them) and the row gap is 6px, label gap 3px. CSS only, no migration.

## 2026-12-16 — Task pop-up: less space before the task name
Owner: the summary strip at the top of Edit Task had space in front of the name. The row's left padding is 6px now (was 10px, plus the 3px coloured edge). CSS only, no migration.

## 2026-12-16 — Edit Task summary strip shows its status colour
Owner could not see the background colour of the strip at the top of Edit Task. Cause: a more specific rule (`.ftk.one .ftk-r`, pale #f4f8fe) overrode the status tint I had strengthened. The strip now uses the status tint (In Progress = #dce9ff) with a 3px edge in the status colour. CSS only, no migration.

## 2026-12-16 — The stronger background colour on the other pale boxes
Owner could see the Edit Task strip colour and asked for the same on the others. The how-to bars, forward bars, quotes in the activity and time lists, change lists, the Organization Chart card headers, the Time Report header strip, selected rows and selected role rows now use the same stronger blue (#dcebff, or #e6eefb / #e9f0fa for the quieter ones). Table header rows stay pale. CSS only, no migration.

## 2026-12-16 — Tabs Stay After Refresh
- The open tab is now kept in the address (`?tab=`) so a browser refresh stays on the same tab. Pages: Project, Campaign, Client Campaign, Projects & Campaigns list, Client Work, and the Tasks list (`?tt=`) and Milestones view (`?mv=`) inside a project. Templates, Access Roles and Global Settings already did this.
- A wrong or not-allowed value in the address falls back to the first tab (Overview-only users cannot open other tabs by the address).
- No migration. Test: `TabRefreshTest` (2). Full suite: only the 4 known date-dependent failures.

## 2026-12-16 — Wizard Steps Without Arrows
- New Project / New Campaign step bar: original chips kept; the line between them has no arrowhead any more. CSS only, no migration.

## 2026-12-16 — Requirements Spacing
- Requirements block (New Project / New Campaign): smaller gaps between the heading, the description and the Add Requirement button. CSS only, no migration.

## 2026-12-16 — Employees By Team Spacing
- By Team view: smaller gaps above the table, between departments and teams, and in the team header and table rows. CSS only, no migration.

## 2026-12-16 — Employees Column Title Row Colour
- By Team tables: the column-title row now has a visible blue tint (`#e6eef9`); before it was almost white. CSS only, no migration.

## 2026-12-16 — Optional API / Staging Link On Tasks
- Every task (campaign feature tasks and project tasks) has an optional "API / Staging Link" field in Add / Edit Task. It must start with http:// or https://. It shows as a link in the task row (campaigns) and in View Task (projects). Changes go to the task history.
- New migration `2026_12_16_000001_add_ref_link_to_tasks` (column `ref_link` on `tasks` and `feature_tasks`). Tasks are not part of DataPackage, so no export change.
- Access: "PIC sees the team's tasks" and "Joe, Ee Xin, Wei Ee see every campaign and project" are already rules (PIC / PM see all; Access Roles › See all projects and campaigns); nothing to build. ❓ Confirm those three users have the role with that setting.

## 2026-12-16 — Add Task Focus Ring
- Add / Edit Task pop-up (campaigns): the blue focus ring of the first field was cut at the left and right; the form now has 4px room around it. CSS only, no migration.

## 2026-12-16 — Brand Drawer Task Rows Colour
- Brand drawer › Tasks card: each task row now has the same strong status tint and coloured left edge as the Tasks pop-up. CSS plus a class on the row, no migration.

## 2026-12-16 — Tasks Inside The Brand Tasks Grid Cells
- Brand Tasks › Grid: each brand cell lists its tasks (name · first name of the person · status, in the status colours), max 2 and then "+ n more". A task made for all brands shows in every brand cell of its feature. Replaces the "0/1 tasks" line. Not shown to clients. Click a cell as before to open the brand drawer, where the tasks can be edited.
- CSS + view only, no migration. Test: `GridTasksTest`.

## 2026-12-16 — Campaign / Project Header Spacing
- Header card (ring, code, stats): smaller gap under the ring and above the stats row; the card no longer stretches to the height of the card beside it. CSS only, no migration.

## 2026-12-16 — Brand Tasks Toolbar Padding
- Brand Tasks toolbar (search, Filters, Grid/List, Select, Feature, Brand): smaller padding above and below, so the bar is slimmer. CSS only, no migration.
- Also less space between the toolbar and the grid below it.

## 2026-12-16 — Brand Pop-up Header Spacing
- Brand pop-up: smaller gap between the title / code line and the stage steps row, and between the sections below. CSS only, no migration.

## 2026-12-16 — Same Gap Under Search Bars On Every Tab
- Brand tasks and History (campaign and project): the gap between the search bar and the content below is now the same 12px. Brand tasks had a different gap from my earlier spacing change. CSS only, no migration.
- Then 3px less (user): the gap is 9px on Brand tasks and History, kept the same on both.
- Then 5px less (user): the gap is 4px on Brand tasks and History.
- Then 3px less (user): the gap is 1px on Brand tasks and History.

## 2026-12-16 — Brand Tasks Grid Row Spacing
- Brand tasks grid: smaller padding around the cells, the header row and the feature column, and a tighter task list inside each cell. CSS only, no migration.

## 2026-12-16 — Task "Material" Box And Longer Description
- The optional "API / Staging Link" on tasks is renamed **Material** and is now a text area (up to 1000 characters; links, files, notes, one per line) that can be pulled longer. Web addresses in it are clickable on the task row (campaigns) and View Task (projects). Description boxes in Add / Edit Task are taller and can also be pulled longer.
- New migration `2026_12_16_000002_make_task_ref_link_text` (column `ref_link` becomes text). New helper `App\Support\Material`.

## 2026-12-16 — Brand Tasks Search Full Width
- Brand tasks toolbar: the search box now fills all the free width (it stopped at 420px before). CSS only, no migration.

## 2026-12-16 — Same Title Row Colour On All Tables
- Every table title row (lists, tables, and the Brand tasks grid header) uses the same light blue (`#e6eef9`) as the Employees By Team tables. CSS only, no migration.

## 2026-12-16 — Notifications For Every Campaign Task Action
- Task actions in campaigns now tell everyone related: **Started** (new), extra-time approved / rejected (the other reviewers too), task added, edited, reassigned and removed (now also the PM / PIC and Designers, not only the giver and the doer). Submit, accept, return, reopen, flag, solved, progress update and extension request already told the reviewers. New helper `FeatureTaskFlow::audience()` = task creator + campaign PM / PIC + campaign Designers.
- Nobody is told about their own action, so testing with one account shows nothing: use two accounts (the doer and a PM). Project tasks already notify the doer, PIC, PMs and Designers for every action.
- No migration. Test: `GridTasksTest` (+1).

- Reverted the View Task soft-card design (owner 2026-12-16: back to the earlier look).

## 2026-12-16 — View Task Details As Soft Cards (Only The Grid)
- View Task pop-ups: only the details grid (Milestone / Feature, Due, Assigned To, Reviewer, Created, Started, Time Used) is separate soft cards with a blue left edge. Description, Progress and Progress Updates keep the earlier look. CSS only, no migration.
- Fix: the first column of detail cards had no left padding and lost its blue edge; all cards now have the same 12px padding and edge.

## 2026-12-16 — Professional Wording In Request Extension
- Request Extension pop-up: reasons are now "Dependency delayed or incomplete", "Technical issue", "Effort underestimated", "Leave or illness", "Client or external dependency"; the hint, placeholder and approval note are rewritten in plain professional English. Extension requests saved earlier keep the old reason text. No migration.

## 2026-12-16 — Staging And Live Links Smaller
- Staging and Live Links card: the link is smaller (12.5px, one line, cut with … when long, the full address shows on hover), the icons and row padding are smaller. CSS plus a title on the link, no migration.

## 2026-12-16 — Toolbar Drop-Down Lists Match The Button Width
- Drop-down pick lists opened from a toolbar button (Status, Department, …) are as wide as the button (at least 140px) instead of a fixed 200px. Lists in forms keep the 200px minimum. JS only, no migration.
- Then (owner): every pick list is exactly as wide as its field or button, with no minimum.
- The Tasks list filter drop-downs (Employee, Status; class `fb-p`) are a separate component from the pick lists: they had a fixed 190px minimum. They are now exactly as wide as their button too. CSS only.

## 2026-12-16 — Roadmap: Today Label Inside, Smaller
- Milestones › Roadmap: when Today is near the end of the line its label was cut at the box edge; now it is right-aligned and stays inside. The line, dots, cards and text are a little smaller. View class + CSS, no migration.
- Fix: the end date was hidden behind the Today marker; the start and end dates now sit under the line. The cards keep their own height (no empty space under short cards) and the bottom padding is smaller.

## 2026-12-16 — Milestones Timeline Smaller
- Milestones › Timeline: shorter rows (64 → 46px), slimmer bars, smaller text and dots, narrower left column (272 → 240px); the header row and the Today flag are smaller too. CSS (+ one number in the scroll-to-today script), no migration.
- Timeline left column: smaller gaps between the open arrow, the number dot and the name (arrow 20px, gap 5px, left padding 4px).

## 2026-12-16 — Milestones List Spacing
- Milestones › List: less space between milestone cards, a thinner milestone header with a smaller title (15 → 13.5px), and tighter header and task rows. CSS only, no migration.
- Milestone title in the list is 12px (3px smaller than the original 15px).
- Milestone title in the list is 10.5px (owner asked for 3px smaller than the 13.5px version).
- Milestone title in the list is 13px (owner asked for bigger than 10.5px).
- Milestone title in the list is 14px (owner's choice).

## 2026-12-16 — Managed By Pop-up Smaller
- Managed By pop-up (staff and client lists): narrower (360px), smaller title, avatars, names and lines, tighter rows. Class `team-pop` + CSS, no migration.

## 2026-12-16 — Pop-up Title Centred On The Icon
- Pop-ups whose header has only a title (no grey line under it), e.g. "Add Attendance Map For E9 (VN)", now centre the title vertically on the icon; before it sat a little high. Headers with a sub line are unchanged. CSS only, no migration.

## 2026-12-16 — Client Dashboard Smaller
- Client portal › Dashboard: the greeting bar, the four boxes, titles, rows and buttons use the same smaller scale as the staff pages (title 13.5px, rows 12.5px / 11px, buttons 26px high). The sidebar is the same component as the staff one and is unchanged. CSS only, no migration.

## 2026-12-16 — Client Dashboard In The Staff Overview Layout
- Client portal › Dashboard now uses the same layout and classes as the staff Overview: a greeting block (date, "Good Morning, Name", client name and how many items need input), four count tiles (click one to jump to its card), then a wide main card (Needs Your Input, grouped by campaign when there is more than one) and a narrow side column (Ready For You To Test, Coming Up, Live). Rows use the Overview row style with Fill in / Test / View / Open buttons. The old `cd-box` / `cd-greet` boxes are no longer used. No migration.

## 2026-12-16 — Client Campaigns List Toolbar Like The Staff List
- Client portal › Campaigns: the toolbar now matches the staff Projects & Campaigns list: search plus one "All Managers" drop-down (same `f-wl` style). The Filters pop-over and the Sort drop-down are gone (sorting stays on the column titles). Tabs (Active, Going live this week, Needs attention, Done) are unchanged. No migration.

## 2026-12-16 — Client Campaign Page In The Staff Layout
- Client portal › one campaign: the header is now the staff layout (`phero-row`): a hero card (progress ring, Campaign and status chips, description, Schedule with bar, Time left, Brand tasks live, Company, Next go-live) next to a Project team card (Project manager, PIC, Designers — names and roles only). The Overview tab shows Campaign stages and **Going live soon** (same card as staff) instead of the old Team and Schedule cards, which the header now covers.
- Client permissions are unchanged and checked by test: only the client's own brands, no campaign code, no Overdue, no "Opened by", no Manage / Edit buttons, no staff job lines, no Activity or Prerequisites. Brand tasks tab (search, 3 drop-downs, Grid / List, drawer) is unchanged. Test: `ClientCampaignTest` (+1). No migration.

## 2026-12-16 — Client Overview: No Colour Bar, Shorter Going Live Soon
- Client campaign › Overview: the coloured bar under Campaign stages is removed, and the Going live soon card is at most 620px wide with tighter rows (it no longer stretches across the whole page). No migration.

## 2026-12-16 — Client Brand-Task Pop-up Like The Staff One
- Client campaign › brand task pop-up: same centred two-column pop-up as the staff one (stage steps with connectors on top; Details on the left; Requirements on the right), instead of the narrow side panel. Still read-only for the client: no code, team, tasks, copy or edit buttons; only the existing Test / Fill in / View requirements links. CSS classes only (`dr-pop`, `dr-grid`), no migration.
- Fix: the client pop-up had an empty left column under Details; Details is now one short row (Go-live, Test site, Live site, Note) across the top and Requirements runs full width below it. No migration.

## 2026-12-16 — Client Campaigns Wording
- Client portal › Campaigns: tabs are now Active, Going Live This Week, Requires Attention, Completed; the column is "Requires Attention"; the search says "Search campaigns by name or client". Wording only, no migration.

## 2026-12-16 — Client Campaigns: Progress Column Matches Staff
- Client portal › Campaigns: the Progress column now uses the same plain bar as the staff list ("x of y live" above, bar, then the percentage), instead of the coloured stage bar. No migration.

## 2026-12-16 — Client Requirements Pop-up And Profile Layout
- Client portal: the requirements form is now a pop-up over the brand task on the campaign page (same look as the staff pop-up: title, brand, History, Cancel and Save), not a separate page. "Test and approve" and "Fill in / Update requirements" open it. Old links to the form (Dashboard, shared link) go to the campaign page with the pop-up open. Staff still use their own pop-up on the campaign page; the staff form page is unchanged.
- Client portal › My Profile: same layout as the staff profile (one card with the name, Change Password and the company details, then the three Account and Security cards). The separate "Company" heading and card are gone. No migration.

## 2026-12-16 — Client Dashboard Cards Open The Campaigns List
- Client portal › Dashboard: the four cards at the top now open the Campaigns list on the matching tab (Needs Your Input and Ready For You To Test → Requires Attention; Coming Up → Going Live This Week; Live → Active). Before, they only jumped to a box on the same page, so nothing seemed to happen. No migration.

## 2026-12-16 — Client Dashboard Columns Narrower
- Client portal › Dashboard: the main box (Needs Your Input) and the side boxes now share the width equally, so rows and their buttons are not stretched across the screen. Needs `npm run build`. No migration.

## 2026-12-16 — Comments On Campaign Tasks
- Campaign tasks now have a Comments box. Anyone on the task can write: the person doing it, whoever gave it, the campaign team (PM, PIC, Designer) and managers. Clients never see it. Comments are allowed at any stage, also after the task is Done.
- Where: the speech-bubble icon on each task in the brand task pop-up (with a count), and a Comments section in the View Task pop-up on the Tasks page. Each comment shows the name, the time and the text (up to 1000 characters).
- Everyone related is told (the person doing it, the creator, PM / PIC and Designers), except the writer. It is also written in the campaign activity. Comments are kept in the task history (no new table, no migration); the "no update yet" line ignores them. Needs `npm run build`.

## 2026-12-16 — Comments On Project Tasks
- Project tasks now have the same Comments box as campaign tasks, in the View Task pop-up (Tasks page, Review page and the project's Milestones tab). Who can write: the person doing the task, its reviewer, the project team (PM, PIC, Designer, members) and managers. Clients never see it. 2 to 1000 characters, at any stage, also when the task is Done.
- Everyone related is told (the person doing it, the reviewer, PM / PIC / Designer), except the writer; it is also written in the project history ("Task comment").
- New migration `2026_12_16_000003_create_task_comments_table` (table `task_comments`). Run `php artisan migrate`. Comments are not edited or deleted.

## 2026-12-16 — Menu Button Hover Text
- The hover text of the sidebar button is now "Collapse Menu" / "Expand Menu" / "Open Menu" (the stray "[" is gone; the [ key still works). Needs `npm run build`. No migration.

## 2026-12-16 — Staff Add Their Own Tasks
- Project tasks: any member of the project (not declined) can now add a task for themself from the + on a milestone, after the project has started. The form has no "Assign to": the task is theirs, the PIC of their department (or the first PIC) reviews it when it is done. They cannot edit other people's tasks. PM / PIC / Designer / managers work as before (assign to anyone).
- Campaign tasks: any staff member on the campaign (its team, or anyone on one of its brand tasks, the same people as the Team card) can add a task for themself from "Add task" in the brand task pop-up, while the campaign is live. No "Assign to" and no "For" choice; the PM / PIC reviews it when it is done (the giver does not review their own task). Managers work as before.
- Nothing is reviewed when the task is added; review happens after Submit, as for every task. No migration.

## 2026-12-16 — Notifications Pop Out Only The New Message
- When something new happens, only that new message pops out next to the bell (before, the older unread messages of the day popped out with it). Older unread messages stay in the bell. The card folds away after 10 seconds, when you click elsewhere, or with Hide / ✕. Needs `npm run build`. No migration.

## 2026-12-16 — Add Own Task: Who Counts As A Project Member
- Fix: "Members" on the Project Team card are the added members and anyone who already has a task in the project. Adding your own task now uses the same rule (before, only added members could), so someone listed under Members sees the + on the milestones. The grey note above the milestones now tells them they can add their own tasks. No migration.

## 2026-12-16 — Add Task Note Tighter
- Add Task (own task): the blue "This task is assigned to you…" note has less padding, a smaller icon and text, and sits closer to the field above. Needs `npm run build`. No migration.

## 2026-12-16 — Campaign Own Task: Same People As The Team Card
- Campaign tasks: anyone on any brand task of the campaign (not only the brand tasks of that one feature) can add a task for themself, the same people the Team card lists. No migration.

## 2026-12-16 — Brand Task Pop-up: "Add Task" For Staff
- Fix: in the brand task pop-up the button said "Open tasks" for staff who may add their own task (the check only worked once the task window was open). It now says "Add task" and opens the add form. No migration.

## 2026-12-16 — Add Task Note Even Tighter
- The "This task is assigned to you…" note in Add Task: padding 4px × 10px (was 7px × 10px), and it sits closer to the fields above and below. Needs `npm run build`. No migration.

## 2026-12-16 — Comments Box Tighter
- Tasks pop-up › Comments: less padding around the list, the label, the box (shorter) and the buttons. Needs `npm run build`. No migration.
- Comments box: the left padding is now 3px, so the comments line up with the task row above. No migration.

## 2026-12-16 — Tasks Pop-up Gap
- Tasks pop-up: the add form (Task Name …) sits 8px closer to the task list above it. Needs `npm run build`. No migration.

## 2026-12-16 — Campaign Task Notifications Open The Task
- Clicking a notification about a campaign task (given, edited, moved, started, updated, submitted, accepted, returned, reopened, flagged, extension, comment) now opens that task: the person doing it lands on My Tasks with the View Task pop-up; everyone else lands on the campaign's brand task with the Tasks list open. Before, it only opened the campaign page. New link type `ftask` in `user_notifications` (old notifications still open the campaign). "Removed a task" still opens the campaign (the task is gone). No migration.

## 2026-12-16 — View Task: Comments And History Tabs
- View Task pop-up (project tasks and campaign tasks): Comments and History are now one block with two tabs (before: a Comments section, then a closed History drop-down). Comments are a plain list with a thin line between them; the box under it is one line (it grows as you type) with a small blue "Post" button inside. The campaign task History no longer repeats the comments. Needs `npm run build`. No migration.

## 2026-12-16 — Tasks Pop-up Comments: Same Style
- Brand task › Tasks pop-up: the Comments panel under a task now looks like the View Task tab: plain list with avatars, a one-line box that grows, and a small blue "Post" button inside it; "Close" below. Needs `npm run build`. No migration.

## 2026-12-16 — Post Button Text Size
- The Post button in the comment box now has the same text size and weight (13px, semi-bold) as the pop-up's other buttons (Close, Edit Task). Needs `npm run build`. No migration.

## 2026-12-16 — Client Bell: "Ready For You To Test"
- When a brand task goes to **Client testing**, the client's people who can see that brand (active accounts of the company) get a bell message "Ready for you to test: {brand task}" (brand · campaign). Clicking it opens that brand task in the portal.
- The client portal now has the bell: the 🔔 in the top bar and sidebar header, the panel (only the **Updates** list; no "Waiting for you", which is staff work), the number, the ding and the pop-out card (live sync). `POST /sync` is open to clients too (it only returns their own messages). Before, clients had no bell and no sync (the two tests that said so were changed).
- ui-standards: a difference from the mock (the client side had no bell). No migration.

## 2026-12-16 — New Project / New Campaign: Steps Can Be Clicked
- In the New Project and New Campaign pop-ups, the steps at the top (Details, People & Roles …) are buttons now. Going back is free; going forward moves one step at a time and stops at the first thing that is missing (the message shows as with the Next button). Needs `npm run build`. No migration.

## 2026-12-16 — New Project: Company Box Looks Like The Other Drop-downs
- New Project › Company: it was the browser's own list (a text box with a small black arrow). It now looks and works like the other drop-downs (same box, chevron, and list with a tick on the chosen one, Internal first), and you can still type a company that is not in the list. Keys: ↑ ↓ Enter, Esc closes only the list. Needs `npm run build`. No migration.

## 2026-12-17 — People & Roles department list has colour
- The left department list (All, Picked, departments) now has a light blue background; the chosen item is solid blue with white text. CSS only (`pms.css`). Not checked in a browser.

## 2026-12-17 — Audit log and Time report: even rows have their own colour
- Even rows in both tables are now a visible light blue (`#e6eefb`); odd rows keep the colour they had. CSS only. Not checked in a browser.

## 2026-12-17 — New Campaign step 3: Deadline for each brand on the same left line
- The Deadline box no longer has side padding, border or fill, so its text lines up with the brand names above. A thin line above it separates it. CSS only. Not checked in a browser.

## 2026-12-17 — People & Roles: department list fills the pane height
- The list had a fixed 340px height, so a white strip showed under it. It now follows the height of the people list and scrolls inside. CSS only. Not checked in a browser.

## 2026-12-17 — Audit pop-up: "What happened" has a background
- The "What happened" line in the audit entry pop-up now sits in a light blue box (light red for a failed action). CSS only. Not checked in a browser.

## 2026-12-17 — Audit pop-up: title with the badge beside it; tighter bottom
- The result badge now sits right beside the title, with the date under it. Less space between the details, "What Changed", the change text and the "cannot be edited" line. Not checked in a browser.

## 2026-12-17 — Audit pop-up: spacing again
- The pop-up body no longer has a gap between its parts, so "What Changed", the details text and the lock line sit close together. CSS only. Not checked in a browser.
- Audit pop-up spacing raised by 2px at each of those places (user asked). Not checked in a browser.

## 2026-12-17 — Milestones timeline: no Jump to today, sharper Week/Month, scroll bar starts at the timeline
- Removed the "Jump To Today" button (the timeline still opens at Today). Week / Month / Whole project now sit in a darker blue track with the chosen one solid blue.
- The horizontal scroll bar is now our own bar that starts where the timeline starts (right of the Milestone column), so it cannot be dragged under that column. Full screen keeps the normal bar. Not checked in a browser.

## 2026-12-17 — Milestones toolbar restyled (option B)
- Same positions. View and zoom buttons sit in a soft grey track with a white raised selected item; filter chips are soft grey (All solid blue, Overdue soft red); Expand All and full screen are soft grey. CSS only. Not checked in a browser.

## 2026-12-17 — Brand tasks grid only, tighter filters, task pop-up badge, New Project row
- Brand tasks (campaign and client): the Grid/List switch and the Select button are removed; the grid is the only view.
- Filters: less space under the search box.
- Brand task pop-up: the stage badge is now on the right of the title.
- New Project step 1: the first row uses the same three columns as the dates row, so Project Name ends where Deadline ends and Company lines up with Duration. Not checked in a browser.

## 2026-12-17 — Brand task pop-up: badge beside the title; smaller task rows
- The stage badge now sits right beside the title (date line under both). The task rows in the pop-up have less padding. Not checked in a browser.
- Fix: the title had `flex:1` and pushed the badge to the far right. The title now only takes its own width, so the badge sits beside it (brand task pop-up and audit pop-up).

## 2026-12-17 — Dashboard New Project / New Campaign buttons smaller
- Both buttons are now 32px high with 12.5px text, the same as "+ Feature" and "+ Brand" on the campaign page. CSS only. Not checked in a browser.

## 2026-12-17 — Project Tasks tab: heading removed
- The word "Tasks" above the filter tabs is removed (the tab above already says it). Not checked in a browser.

## 2026-12-17 — Extension Request pop-up: Close button removed
- The bottom Close button is gone (the X at the top closes it). Reject and Approve stay. Not checked in a browser.
- Project Tasks tab: the empty heading box above the filter tabs is no longer drawn, so the space is gone. Not checked in a browser.

## 2026-12-17 — Versioning: version 2.0.0
- New `VERSION` file (single source), `config('app.version')`, `CHANGELOG.md` with the rules. The version shows under Sign out in the menu (hidden when the menu is collapsed) and on the sign-in page. AGENTS.md now says each finished change bumps the version. Git tag `v2.0.0` on this commit.
