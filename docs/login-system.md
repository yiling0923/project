# 登录系统（2026-11-20）

## 怎么运作
- **一个登录页** `/login`：员工和客户都用 **username + 密码** 登录（不能用 email）。
- 系统看 `users.account_type` 自动分辨：员工 → `/overview`（Employee Dashboard），客户 → `/portal`（Client Dashboard）。
- 有开 2FA 的账号，输入密码后会到 `/two-factor-challenge`，要输入 authenticator app 的 6 位数，或一个 recovery code（每个只能用一次）。
- 连续 **3 次密码错误 → Account 自动变成 off**（2026-11-21 起，以前是 5 次锁住）。也就是 mock Employees 页面的 Account switch 被关掉：`is_active = 0`，`locked_at` 记下时间。员工和客户都一样。另外还有每分钟 5 次的频率限制。
  - 之后就算密码正确也进不去，画面显示：`This account is switched off after 3 wrong passwords. Ask your System Admin to switch it back on. Clients: ask your account manager.`
  - **解锁 = 把 Account 打开**（`is_active = 1`，清除 `locked_at` 和错误次数）。Employees 页面还没做，所以现在用 server 指令：`php artisan pms:account-on <username>`（会写进 `security_logs`，event `account_switched_on`）。
  - **Forgot password 不能解锁**：被关掉的账号收不到 reset email（画面还是同一句话），旧的 reset 连结也不能用。
  - **System Admin（role `sysadmin`）永远不会被关掉**：错 3 次后画面显示同一句信息，但正确密码还是可以登录。保护方式是 2FA（Global Settings 的「Must use 2FA」默认包含 System Admin，上线时要保持开着）和每分钟 5 次的限制。
  - 不存在的 username 错 3 次，也会显示**同一句**信息（次数记在 cache，30 天）。信息对员工、客户、System Admin 都一样。所以从登录页的回复，试不出哪些 username 存在、谁是 admin、是员工还是客户。
- 登录页和 Forgot password 页的 placeholder **不放任何例子**（以前的 `e.g. joe.ho` 是真实用户）。
- **登录页用 AJAX 送出**（2026-11-22，`resources/views/pages/auth/login.blade.php` 的 script）：按 Sign in 后用 fetch 在背后送到 Fortify 的 `/login`，**页面不会重新载入**。
  - 等待时按钮 disabled + 转圈「Signing in…」，不能连按（`pms.js` 的 `busy()` / `unbusy()`）。
  - 错误（密码错、账号被关、栏位空白）直接显示在表单里，按钮恢复，密码栏清空。
  - 每分钟第 6 次 → 显示「Too many sign-in attempts. Try again in N seconds.」（Fortify `login` limiter：每分钟 5 次，以 username + IP 计算）。
  - 成功 → 跳到 `PmsLoginResponse` 回传的 `redirect`（原本想开的页面，或自己的首页）；有 2FA → 跳到输入 6 位数的页面。
  - 为什么不是 Livewire：登录规则（2FA、3 次锁定、5 次/分钟、Remember me、session 保护）全部留在 Fortify，不用重写；没有 JavaScript 时表单照样用一般方式送出。
- 密码栏**不能 copy / cut / 拖拉**（`oncopy` / `oncut` / `ondragstart`），按眼睛显示密码时也一样；**可以贴上**，因为密码管理器要用。
- **`/`**：没登录 → `/login`；已登录 → `/dashboard` → 员工到 Overview、客户到 portal。除了登录、忘记密码、重设密码、2FA 页面，其他全部页面都要登录（`auth` middleware）。
- 账号被停用（`is_active = 0`）或被锁住时，就算已经登录，下一个请求也会被登出。
- `must_change_password = 1`（密码是别人设的）→ 登录后必须先在 `/change-password` 换成自己的密码。

## Global Settings（System › Global Settings，只有 System Admin 能进）
照 mock 的设计，而且设定会真的生效：
- **Two-factor authentication 开关**：开了才可以用 2FA（关掉时，My profile 不会出现「Turn on two-factor authentication」；已经开了 2FA 的人仍然要输入 code）。
- **Must use 2FA**：被选中的角色（预设只有 System Admin）下次登录后，会被带到 **My profile 的 Two-factor authentication 卡片**（`/settings/profile#security`；旧网址 `/settings/security` 会转过去）先设定 authenticator app（例如 Google Authenticator），设好之前打不开其他页面，设好后按 Done 会回到首页，之后也不能关掉。客户不在这个名单里。

## My profile（`/settings/profile`，2026-11-22 起照 mock 重做）
- `App\Livewire\MyProfile` + `resources/views/livewire/my-profile.blade.php`。上面两张卡片跟 mock 一样：个人 / Job（只能看，「Only HR … can change these details」）、Sign-in（username、work email、access role、last sign-in、password 修改日期）。**名字和 email 不能自己改**（照 mock），以后由 Employees 页面（HR）改。
- **Change password**（页面右上角或 Sign-in 卡片的按钮，mock 弹窗，规则见 ui-standards 例外 #10）：
  - 栏位：Current password / New password / Confirm new password。
  - **现在的密码边打边检查**（`wire:model.live.debounce.400ms` + `Hash::check()`）：对了显示「Verified」，New 和 Confirm 才解锁；错了显示「Current password is incorrect」，两栏保持 disabled。边打边检查每分钟最多错 15 次，避免被拿来猜密码。
  - **Generate strong password**：浏览器用 `crypto.getRandomValues` 产生 16 位密码（一定有大写、小写、数字、符号，不用 0/O、1/l/I），填进两栏并显示一次，有 Copy 按钮。要先存进密码管理器再按 Change password。
  - 新密码要符合密码规则、不能跟现在一样、两次要相同。按 Change password 时**再检查一次**现在的密码，错 5 次要等 1 分钟。三栏都禁止 copy / cut / 拖拉。
  - 成功后**登出其他设备**，写进 Audit log 和 security log。失败（现在的密码错）也写进 Audit log（Failed）。
- **Two-factor authentication 卡片**（mock 没有，ui-standards 例外 #8）：
  - 改 2FA 之前要**再输入一次密码**（3 小时内只问一次，跟 Laravel 的 password.confirm 一样）。
  - Turn on → 弹窗：QR code（**永远白底黑码**，Google Authenticator 才扫得到）、setup key（扫不到时手动输入，选 time based）、输入 6 位数 → 显示 8 个 recovery codes。6 位数错 5 次要等 1 分钟。
  - 弹窗关掉或重新整理后再按 Turn on，**还是同一个 key**，已经扫过的 app 继续有效。
  - 已开启：可以看 recovery codes、重新产生（旧的会失效）；「Must use 2FA」的角色不能 Turn off。
  - 背后用的是 Fortify 自己的 action（Enable / Confirm / Disable / GenerateNewRecoveryCodes），只换了外观。
- **登录纪录（Recent sign-ins）不显示在 My profile**（2026-11-22 你的决定）。每次登录、失败、登出还是照样存在 `login_histories`，以后可以放进 Audit log 页面。
- **Session timeout**：闲置这么多分钟后自动登出（15 / 30 / 60 / 120 / 240，预设 30）。勾了 Remember me 的设备会直接重新登录。
- **Employee numbers**：员工编号的格式（预设 LN-{seq}、4 位数、下一个是 52），给以后的「Add employee」使用。
- 每次修改都写进 `audit_logs`（Settings changed），给以后的 Audit log 页面使用。
- mock 里的「Demo data / Reset demo data」是 demo 专用，没有做。
- 数据表：`system_settings`（key / value）、`roles.requires_two_factor`、`audit_logs`。

## 忘记密码
1. `/forgot-password` 输入**账号的 email**（2026-11-21 起，以前是 username；登录还是只能用 username）。email 不分大小写。如果有一个启用中的账号用这个 email，就寄出重设连结。
   - 回复永远是同一句：`Check your email for the reset link. It works for 60 minutes and only once.`
   - email 在回复**之后**才寄（Laravel `defer()`），所以有注册和没注册的 email 反应时间一样。⚠️ 这要正式 server 用 php-fpm 才有效；本地 `php artisan serve` 还是会等 email 寄完。
2. 连结里带的是 token 和 username（不放 email，避免 email 留在浏览器历史和 server log）。token 在数据库只存 hash，**60 分钟后过期**，**用过一次就删除**。
   - **先检查 token**：token 不对或过期 → 直接回到 Forgot password 页，显示「This reset link is wrong, already used or expired」，不会显示 username，也不会出现 2FA 栏位。
3. 有开 2FA 的账号，重设时还要输入 authenticator 的 code（token 对了才会检查）。
4. 重设成功后：这个账号**所有已登录的 session 和 Remember me 设备都会被登出**，错误次数也会归零。（被关掉的账号不能用 Forgot password，要先把 Account 打开。）
- **SMTP 寄失败**（mail server 连不上、`.env` 的 MAIL_* 设错）：不会出现 500 页面，用户看到的还是同一句话；错误写进 `storage/logs/laravel.log`，搜 `Password reset email could not be sent`。
- 本地开发：
  - `MAIL_MAILER=log`：email 不会真的寄出，而是写进 `storage/logs/laravel.log`，在里面找 `reset-password/` 就有连结。
  - 想真的收到 email：用 Gmail SMTP（`smtp.gmail.com`、port 587、Gmail **App Password**）。测试账号可以用 Gmail 的 `+` 地址，例如 `名字+gary@gmail.com`，全部会寄到同一个 inbox（`users.email` 是 unique，所以每个账号要不同）。Gmail 只用来测试，正式上线要用公司的 SMTP。
- 客户账号没有 email，所以要请 account manager 或 System Admin 帮忙。

## 密码规则（2026-11-21 起，全部地方一样）
- 用在：重设密码、第一次登录换密码（`/change-password`）、My profile › Security。设定在 `app/Providers/AppServiceProvider.php` 的 `Password::defaults()`。
- 最少 **8 个字符**、最多 64 个；至少 **1 个大写、1 个小写、1 个数字、1 个符号**（例如 `_` `-` `!` `@`）。
- 正式 server（`APP_ENV=production`）另外会拒绝出现在外泄密码库的密码（`uncompromised()`，会连到 api.pwnedpasswords.com，只送出 hash 的前 5 个字）。
- 旧密码（例如 demo 的 `demo1234`）还是可以登录。新规则只在设定新密码时检查。
- 第一次登录换密码后，其他设备的 session 也会被登出（这个设备保持登录）。

## 浏览器安全 header（`app/Http/Middleware/SecurityHeaders.php`，所有网页）
- `X-Frame-Options: SAMEORIGIN`：别的网站不能把我们的页面放进 iframe（防 clickjacking）。
- `X-Content-Type-Options: nosniff`。
- `Referrer-Policy: same-origin`：别的网站（例如 Google Fonts）看不到我们的网址。reset 网址里有 token，所以这很重要。
- `Strict-Transport-Security`：只在 https 时送出。

## Remember me
- 每个设备在 `remember_tokens` 一行，数据库**只存 SHA-256 hash**。Cookie 里的值由 Laravel 加密。
- 30 天后过期。登出时会删除这个设备的 token。
- My profile 的「Remembered devices」卡片可以看全部设备，可以单独登出某个设备，或「Sign out of all other devices」。

## 数据表（`pms` database，全部 InnoDB；本地 2026-11-22 起是 XAMPP MariaDB 3306）
| 表 | 用途 | 主要关系 |
|---|---|---|
| users | 登录账号（username 唯一、密码 hash、account_type、2FA 字段、锁定、最后登录） | role_id → roles |
| roles | 角色（sysadmin, ceo, gm, prod, head, partner, staff, client） | — |
| permissions | 权限（页面 + manage_all_projects） | — |
| permission_role | 角色有哪些权限 | → roles, permissions |
| departments | 部门 | — |
| employees | 员工资料（staff_no、职位、级别、部门、partner） | user_id → users（唯一）, department_id → departments |
| clients | 客户公司 | account_manager_id → users |
| client_contacts | 客户的人（登录账号） | client_id → clients, user_id → users（唯一） |
| remember_tokens | Remember me 设备 | user_id → users |
| login_histories | 每次登录、失败、2FA 错误、锁定、登出 | user_id → users |
| security_logs | 改密码、重设、2FA 开关、recovery codes、设备登出、锁定 | user_id, actor_id → users |
| password_reset_tokens | 重设密码 token（hash） | Laravel 内建 |
| sessions | 登录 session（database driver） | Laravel 内建 |
| 其他 | projects, project_members, milestones, tasks, task_* , activity_logs | 见 Phase 0 |

## 权限（RBAC）
- Middleware：`auth` → `usable` → `account:employee` / `account:client` → `permission:<key>`。
- Livewire 的更新请求也会跑同样的检查（persistent middleware）。
- 员工的角色永远拿不到 `portal`，客户的角色只有 `portal`。另外 `hasPermission()` 还会检查角色的 account_type 必须跟账号一致。

## API（同一个登录 session + CSRF）
- `GET /api/me`：我是谁、account type、role、permissions
- `GET /api/my-tasks`：只有员工可以用
- `GET /api/portal`：只有客户可以用

## 正式上线前要改的 `.env`（❓ 需要你确认）
```
APP_ENV=production
APP_DEBUG=false
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true   # 网站要有 https
MAIL_MAILER=smtp             # 加上公司的 SMTP 设定，重设密码 email 才会真的寄出
```
