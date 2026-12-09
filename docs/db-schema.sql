-- =====================================================================
-- PMS-live database schema · MySQL 8.4 LTS
-- Made 2026-11-23 from the REAL local database (all 18 migrations, last one 2026_11_22_000005).
-- 51 tables, 88 foreign keys. See docs/db-schema.md for the diagram and the FK table.
-- Status-like columns are VARCHAR (checked in the PHP code, not ENUM): allowed values are in the comments.
-- Run on an EMPTY database only (it does not drop anything). The real app builds the same tables with `php artisan migrate`.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;   -- tables are listed by topic, not by dependency

-- ---------------------------------------------------------------------
-- A. Sign-in, roles and access
-- ---------------------------------------------------------------------

-- System Admin, CEO, GM, Product Team, Head of Dept, Partner, Staff, Client (Access Roles cards)
CREATE TABLE `roles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `key` VARCHAR(40) NOT NULL,
  `name` VARCHAR(80) NOT NULL,
  `account_type` ENUM('employee','client') NOT NULL,
  `requires_two_factor` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_key_unique` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Every sign-in account (staff and client PICs), password rules, lock, 2FA (Fortify)
CREATE TABLE `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `username` VARCHAR(60) NOT NULL,
  `email` VARCHAR(255) NULL DEFAULT NULL,
  `account_type` ENUM('employee','client') NOT NULL DEFAULT 'employee',
  `role_id` BIGINT UNSIGNED NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `avatar_index` SMALLINT UNSIGNED NULL DEFAULT NULL,
  `email_verified_at` TIMESTAMP NULL DEFAULT NULL,
  `password` VARCHAR(255) NOT NULL,
  `must_change_password` TINYINT(1) NOT NULL DEFAULT 0,
  `password_changed_at` DATETIME NULL DEFAULT NULL,
  `failed_login_count` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `locked_at` DATETIME NULL DEFAULT NULL,
  `last_login_at` DATETIME NULL DEFAULT NULL,
  `last_login_ip` VARCHAR(45) NULL DEFAULT NULL,
  `two_factor_secret` TEXT NULL,
  `two_factor_recovery_codes` TEXT NULL,
  `two_factor_confirmed_at` TIMESTAMP NULL DEFAULT NULL,
  `remember_token` VARCHAR(100) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `users_account_type_index` (`account_type`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_role_id_foreign` (`role_id`),
  UNIQUE KEY `users_username_unique` (`username`),
  CONSTRAINT `users_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Every sign-in / failed sign-in / lock / sign-out
CREATE TABLE `login_histories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `username` VARCHAR(60) NOT NULL,
  `event` ENUM('login','login_failed','two_factor_failed','locked','logout') NOT NULL,
  `via_remember` TINYINT(1) NOT NULL DEFAULT 0,
  `ip_address` VARCHAR(45) NULL DEFAULT NULL,
  `user_agent` VARCHAR(255) NULL DEFAULT NULL,
  `note` VARCHAR(255) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `login_histories_event_created_at_index` (`event`, `created_at`),
  KEY `login_histories_user_id_created_at_index` (`user_id`, `created_at`),
  PRIMARY KEY (`id`),
  CONSTRAINT `login_histories_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sign in with a passkey
CREATE TABLE `passkeys` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `credential_id` VARCHAR(255) NOT NULL,
  `credential` JSON NOT NULL,
  `last_used_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  UNIQUE KEY `passkeys_credential_id_unique` (`credential_id`),
  KEY `passkeys_user_id_index` (`user_id`),
  PRIMARY KEY (`id`),
  CONSTRAINT `passkeys_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Menu pages + action rights (Access Roles rows)
CREATE TABLE `permissions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `key` VARCHAR(60) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `group` VARCHAR(40) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  UNIQUE KEY `permissions_key_unique` (`key`),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- N:M roles <-> permissions: the Page access switches
CREATE TABLE `permission_role` (
  `role_id` BIGINT UNSIGNED NOT NULL,
  `permission_id` BIGINT UNSIGNED NOT NULL,
  KEY `permission_role_permission_id_foreign` (`permission_id`),
  PRIMARY KEY (`role_id`, `permission_id`),
  CONSTRAINT `permission_role_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `permission_role_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Remember this device (My profile > Remembered devices)
CREATE TABLE `remember_tokens` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `ip_address` VARCHAR(45) NULL DEFAULT NULL,
  `user_agent` VARCHAR(255) NULL DEFAULT NULL,
  `last_used_at` DATETIME NULL DEFAULT NULL,
  `expires_at` DATETIME NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `remember_tokens_token_hash_unique` (`token_hash`),
  KEY `remember_tokens_user_id_expires_at_index` (`user_id`, `expires_at`),
  CONSTRAINT `remember_tokens_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Password changed, email changed, 2FA on/off, devices signed out (who did it)
CREATE TABLE `security_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `actor_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `event` VARCHAR(60) NOT NULL,
  `ip_address` VARCHAR(45) NULL DEFAULT NULL,
  `detail` VARCHAR(255) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `security_logs_actor_id_foreign` (`actor_id`),
  KEY `security_logs_user_id_created_at_index` (`user_id`, `created_at`),
  CONSTRAINT `security_logs_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `security_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- B. People and organisation
-- ---------------------------------------------------------------------

-- Back End, Front End, Mobile ... (Employees filter, Teams, Org chart)
CREATE TABLE `departments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  UNIQUE KEY `departments_name_unique` (`name`),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 1:1 job profile of a staff user: staff no., position, designation, department, reports to
CREATE TABLE `employees` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `staff_no` VARCHAR(20) NULL DEFAULT NULL,
  `position` VARCHAR(60) NULL DEFAULT NULL,
  `level` VARCHAR(10) NULL DEFAULT NULL,   -- 'CEO','GM','HEAD','S2','S1','J2','J1','IN' (designation)
  `department_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `reports_to_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `employment_type` VARCHAR(20) NULL DEFAULT NULL,   -- 'Permanent','Contract','Internship'
  `status` VARCHAR(20) NULL DEFAULT NULL,   -- 'Permanent','Probation','Internship','Contract'
  `joined_on` DATE NULL DEFAULT NULL,
  `job_description` TEXT NULL,
  `is_partner` TINYINT(1) NOT NULL DEFAULT 0,
  `company` VARCHAR(100) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `employees_department_id_foreign` (`department_id`),
  KEY `employees_reports_to_id_foreign` (`reports_to_id`),
  UNIQUE KEY `employees_staff_no_unique` (`staff_no`),
  UNIQUE KEY `employees_user_id_unique` (`user_id`),
  PRIMARY KEY (`id`),
  CONSTRAINT `employees_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `employees_reports_to_id_foreign` FOREIGN KEY (`reports_to_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `employees_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- People > Teams groups, each under one department
CREATE TABLE `teams` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(60) NOT NULL,
  `department_id` BIGINT UNSIGNED NOT NULL,
  `is_locked` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `teams_department_id_foreign` (`department_id`),
  UNIQUE KEY `teams_name_unique` (`name`),
  CONSTRAINT `teams_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Who is in which group (one group per person) and the team lead
CREATE TABLE `team_members` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `team_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `is_lead` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `team_members_team_id_foreign` (`team_id`),
  UNIQUE KEY `team_members_user_id_unique` (`user_id`),
  CONSTRAINT `team_members_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `team_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- C. Clients and brands
-- ---------------------------------------------------------------------

-- Work > Clients
CREATE TABLE `clients` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(10) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `account_manager_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `note` TEXT NULL,
  `status` ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `clients_account_manager_id_foreign` (`account_manager_id`),
  UNIQUE KEY `clients_code_unique` (`code`),
  UNIQUE KEY `clients_name_unique` (`name`),
  PRIMARY KEY (`id`),
  CONSTRAINT `clients_account_manager_id_foreign` FOREIGN KEY (`account_manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A client's brands, one per region (Neko89 VN ...)
CREATE TABLE `brands` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(60) NOT NULL,
  `region` VARCHAR(4) NOT NULL,   -- 'VN','SG','MY','TH','ID','PH' ...
  `site` VARCHAR(253) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `brands_client_id_foreign` (`client_id`),
  UNIQUE KEY `brands_name_region_unique` (`name`, `region`),
  PRIMARY KEY (`id`),
  CONSTRAINT `brands_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Domains of a brand with expiry / SSL dates
CREATE TABLE `brand_domains` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `brand_id` BIGINT UNSIGNED NOT NULL,
  `domain` VARCHAR(253) NOT NULL,
  `type` VARCHAR(10) NOT NULL DEFAULT 'Live',   -- 'Live','Staging','Other'
  `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
  `expires_on` DATE NULL DEFAULT NULL,
  `ssl_expires_on` DATE NULL DEFAULT NULL,
  `registrar` VARCHAR(100) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `brand_domains_brand_id_foreign` (`brand_id`),
  UNIQUE KEY `brand_domains_domain_unique` (`domain`),
  PRIMARY KEY (`id`),
  CONSTRAINT `brand_domains_brand_id_foreign` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 1:1 link: client PIC user <-> client company
CREATE TABLE `client_contacts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `title` VARCHAR(80) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `client_contacts_client_id_foreign` (`client_id`),
  UNIQUE KEY `client_contacts_user_id_unique` (`user_id`),
  PRIMARY KEY (`id`),
  CONSTRAINT `client_contacts_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `client_contacts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- D. Projects, milestones and tasks
-- ---------------------------------------------------------------------

-- Projects (Work list, project page)
CREATE TABLE `projects` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `client_name` VARCHAR(255) NULL DEFAULT NULL,
  `client_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `template_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `description` TEXT NULL,
  `departments` JSON NULL,
  `stage` TINYINT UNSIGNED NOT NULL DEFAULT 1,   -- 1 Open project, 2-3 Planning, 4 Development, 5 Closed
  `dev_stage` TINYINT UNSIGNED NOT NULL DEFAULT 0,   -- 0-5 = Preparation, Foundation, Features, Integration, Testing, Launch and close
  `status` VARCHAR(20) NOT NULL DEFAULT 'active',   -- 'active','paused','completed','cancelled'
  `is_archived` TINYINT(1) NOT NULL DEFAULT 0,
  `prev_status` VARCHAR(20) NULL DEFAULT NULL,   -- a projects.status value (before Archive)
  `priority` VARCHAR(10) NOT NULL DEFAULT 'normal',   -- 'urgent','normal','low'
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `opened_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `opened_on` DATE NULL DEFAULT NULL,
  `closed_on` DATE NULL DEFAULT NULL,
  `hold_since` DATE NULL DEFAULT NULL,
  `hold_category` VARCHAR(255) NULL DEFAULT NULL,
  `hold_note` TEXT NULL,
  `hold_until` DATE NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  `archived_on` DATE NULL DEFAULT NULL,
  `archive_category` VARCHAR(255) NULL DEFAULT NULL,
  `archive_note` TEXT NULL,
  `features_done_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `features_done_on` DATE NULL DEFAULT NULL,
  `features_done_note` TEXT NULL,
  `close_note` TEXT NULL,
  `live_on` DATE NULL DEFAULT NULL,
  `skipped_stages` JSON NULL,
  PRIMARY KEY (`id`),
  KEY `projects_client_id_foreign` (`client_id`),
  KEY `projects_features_done_by_foreign` (`features_done_by`),
  KEY `projects_opened_by_foreign` (`opened_by`),
  KEY `projects_status_index` (`status`),
  KEY `projects_template_id_foreign` (`template_id`),
  CONSTRAINT `projects_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL,
  CONSTRAINT `projects_features_done_by_foreign` FOREIGN KEY (`features_done_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `projects_opened_by_foreign` FOREIGN KEY (`opened_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `projects_template_id_foreign` FOREIGN KEY (`template_id`) REFERENCES `project_templates` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Project milestones (roadmap / timeline)
CREATE TABLE `milestones` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `due_date` DATE NOT NULL,
  `owner_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `stage_index` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `template_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `milestones_owner_id_foreign` (`owner_id`),
  KEY `milestones_project_id_foreign` (`project_id`),
  KEY `milestones_template_id_foreign` (`template_id`),
  PRIMARY KEY (`id`),
  CONSTRAINT `milestones_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `milestones_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `milestones_template_id_foreign` FOREIGN KEY (`template_id`) REFERENCES `project_templates` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Project tasks (My tasks, Tasks tab)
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
  `previous_status` VARCHAR(20) NULL DEFAULT NULL,   -- a tasks.status value (status before Blocked / Paused)
  `blocked_category` VARCHAR(255) NULL DEFAULT NULL,
  `blocked_note` TEXT NULL,
  `blocked_since` DATE NULL DEFAULT NULL,
  `blocked_by` BIGINT UNSIGNED NULL DEFAULT NULL,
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

-- N:M projects <-> users with a role: PM / PIC / Designer + confirmation
CREATE TABLE `project_members` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `role` VARCHAR(20) NOT NULL,   -- 'pm','pic','designer'
  `confirmation` VARCHAR(20) NOT NULL DEFAULT 'accepted',   -- 'pending','accepted','declined'
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `project_members_project_id_user_id_role_unique` (`project_id`, `user_id`, `role`),
  KEY `project_members_user_id_foreign` (`user_id`),
  CONSTRAINT `project_members_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `project_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Record delay / blocker (PM / PIC / Designer only)
CREATE TABLE `task_delays` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id` BIGINT UNSIGNED NOT NULL,
  `task_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `task_name` VARCHAR(255) NULL DEFAULT NULL,
  `responsible_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `responsible_label` VARCHAR(255) NULL DEFAULT NULL,
  `cause` VARCHAR(255) NOT NULL,
  `happened_on` DATE NOT NULL,
  `days_lost` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `note` TEXT NOT NULL,
  `affected_user_ids` JSON NULL,
  `recorded_by` BIGINT UNSIGNED NOT NULL,
  `is_open` TINYINT(1) NOT NULL DEFAULT 1,
  `closed_on` DATE NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `task_delays_project_id_foreign` (`project_id`),
  KEY `task_delays_recorded_by_foreign` (`recorded_by`),
  KEY `task_delays_responsible_id_foreign` (`responsible_id`),
  KEY `task_delays_task_id_foreign` (`task_id`),
  CONSTRAINT `task_delays_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `task_delays_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `task_delays_responsible_id_foreign` FOREIGN KEY (`responsible_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `task_delays_task_id_foreign` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Request extension and the approve / reject decision
CREATE TABLE `task_extensions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `task_id` BIGINT UNSIGNED NOT NULL,
  `requested_by` BIGINT UNSIGNED NOT NULL,
  `days` TINYINT UNSIGNED NOT NULL,
  `reason_type` VARCHAR(255) NOT NULL,
  `details` TEXT NOT NULL,
  `old_due_date` DATE NOT NULL,
  `new_due_date` DATE NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'Pending',   -- 'Pending','Approved','Rejected'
  `decided_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `decision_note` TEXT NULL,
  `decided_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `task_extensions_decided_by_foreign` (`decided_by`),
  KEY `task_extensions_requested_by_foreign` (`requested_by`),
  KEY `task_extensions_task_id_foreign` (`task_id`),
  CONSTRAINT `task_extensions_decided_by_foreign` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `task_extensions_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `task_extensions_task_id_foreign` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Submit the work for review (round, note, links)
CREATE TABLE `task_submissions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `task_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `round` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `note` TEXT NOT NULL,
  `links` JSON NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `task_submissions_task_id_foreign` (`task_id`),
  KEY `task_submissions_user_id_foreign` (`user_id`),
  CONSTRAINT `task_submissions_task_id_foreign` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `task_submissions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Write update: daily progress % + note (also submit / return lines)
CREATE TABLE `task_updates` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `task_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `progress` TINYINT UNSIGNED NOT NULL,
  `note` TEXT NOT NULL,
  `kind` VARCHAR(20) NOT NULL DEFAULT 'update',   -- 'update','submit','return'
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `task_updates_task_id_foreign` (`task_id`),
  KEY `task_updates_user_id_foreign` (`user_id`),
  CONSTRAINT `task_updates_task_id_foreign` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `task_updates_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- E. Campaigns and brand tasks
-- ---------------------------------------------------------------------

-- Campaigns (Work list, campaign page)
CREATE TABLE `campaigns` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `description` TEXT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'active',   -- 'active','paused','completed','cancelled'
  `priority` VARCHAR(10) NOT NULL DEFAULT 'normal',   -- 'urgent','normal','low'
  `opened_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `opened_on` DATE NOT NULL,
  `hold_since` DATE NULL DEFAULT NULL,
  `hold_category` VARCHAR(255) NULL DEFAULT NULL,
  `hold_note` TEXT NULL,
  `hold_until` DATE NULL DEFAULT NULL,
  `is_archived` TINYINT(1) NOT NULL DEFAULT 0,
  `prev_status` VARCHAR(20) NULL DEFAULT NULL,   -- a campaigns.status value (before Archive)
  `archived_on` DATE NULL DEFAULT NULL,
  `archive_category` VARCHAR(255) NULL DEFAULT NULL,
  `archive_note` TEXT NULL,
  `features_done_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `features_done_on` DATE NULL DEFAULT NULL,
  `features_done_note` TEXT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `campaigns_features_done_by_foreign` (`features_done_by`),
  KEY `campaigns_opened_by_foreign` (`opened_by`),
  KEY `campaigns_status_index` (`status`),
  PRIMARY KEY (`id`),
  CONSTRAINT `campaigns_features_done_by_foreign` FOREIGN KEY (`features_done_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `campaigns_opened_by_foreign` FOREIGN KEY (`opened_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- N:M campaigns <-> brands with go-live and deadline dates (grid columns)
CREATE TABLE `campaign_brands` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `campaign_id` BIGINT UNSIGNED NOT NULL,
  `brand_id` BIGINT UNSIGNED NOT NULL,
  `go_live_at` DATETIME NULL DEFAULT NULL,
  `deadline_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `campaign_brands_brand_id_foreign` (`brand_id`),
  UNIQUE KEY `campaign_brands_campaign_id_brand_id_unique` (`campaign_id`, `brand_id`),
  PRIMARY KEY (`id`),
  CONSTRAINT `campaign_brands_brand_id_foreign` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `campaign_brands_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Feature rows of a campaign grid
CREATE TABLE `campaign_features` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `campaign_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `campaign_features_campaign_id_foreign` (`campaign_id`),
  PRIMARY KEY (`id`),
  CONSTRAINT `campaign_features_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- N:M campaigns <-> users with a role: PM / PIC / Designer
CREATE TABLE `campaign_members` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `campaign_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `role` VARCHAR(20) NOT NULL,   -- 'pm','pic','designer'
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  UNIQUE KEY `campaign_members_campaign_id_user_id_role_unique` (`campaign_id`, `user_id`, `role`),
  KEY `campaign_members_user_id_foreign` (`user_id`),
  PRIMARY KEY (`id`),
  CONSTRAINT `campaign_members_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `campaign_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Brand task = one feature for one brand (grid cell, drawer, client Dashboard)
CREATE TABLE `campaign_rollouts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `campaign_id` BIGINT UNSIGNED NOT NULL,
  `campaign_feature_id` BIGINT UNSIGNED NOT NULL,
  `brand_id` BIGINT UNSIGNED NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `stage` VARCHAR(20) NOT NULL DEFAULT 'To do',   -- 'To do','In progress','Client testing','Scheduled','Live','On hold'
  `publish_at` DATETIME NULL DEFAULT NULL,
  `staging_url` VARCHAR(500) NULL DEFAULT NULL,
  `live_url` VARCHAR(500) NULL DEFAULT NULL,
  `note` TEXT NULL,
  `hold_since` DATE NULL DEFAULT NULL,
  `lived_at` DATETIME NULL DEFAULT NULL,
  `copied_from_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `client_ok_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `client_ok_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `campaign_rollouts_brand_id_foreign` (`brand_id`),
  UNIQUE KEY `campaign_rollouts_campaign_feature_id_brand_id_unique` (`campaign_feature_id`, `brand_id`),
  KEY `campaign_rollouts_campaign_id_foreign` (`campaign_id`),
  KEY `campaign_rollouts_client_ok_by_foreign` (`client_ok_by`),
  KEY `campaign_rollouts_copied_from_id_foreign` (`copied_from_id`),
  KEY `campaign_rollouts_stage_index` (`stage`),
  PRIMARY KEY (`id`),
  CONSTRAINT `campaign_rollouts_brand_id_foreign` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `campaign_rollouts_campaign_feature_id_foreign` FOREIGN KEY (`campaign_feature_id`) REFERENCES `campaign_features` (`id`) ON DELETE CASCADE,
  CONSTRAINT `campaign_rollouts_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `campaign_rollouts_client_ok_by_foreign` FOREIGN KEY (`client_ok_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `campaign_rollouts_copied_from_id_foreign` FOREIGN KEY (`copied_from_id`) REFERENCES `campaign_rollouts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Brand task activity (stage moves, approvals)
CREATE TABLE `rollout_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `rollout_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `text` VARCHAR(500) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `rollout_logs_rollout_id_foreign` (`rollout_id`),
  KEY `rollout_logs_user_id_foreign` (`user_id`),
  CONSTRAINT `rollout_logs_rollout_id_foreign` FOREIGN KEY (`rollout_id`) REFERENCES `campaign_rollouts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `rollout_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Requirements form, one row per saved version
CREATE TABLE `rollout_requirements` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `rollout_id` BIGINT UNSIGNED NOT NULL,
  `version` SMALLINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `fields` JSON NOT NULL,
  `copied_from_rollout_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `rollout_requirements_copied_from_rollout_id_foreign` (`copied_from_rollout_id`),
  UNIQUE KEY `rollout_requirements_rollout_id_version_unique` (`rollout_id`, `version`),
  KEY `rollout_requirements_user_id_foreign` (`user_id`),
  CONSTRAINT `rollout_requirements_copied_from_rollout_id_foreign` FOREIGN KEY (`copied_from_rollout_id`) REFERENCES `campaign_rollouts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `rollout_requirements_rollout_id_foreign` FOREIGN KEY (`rollout_id`) REFERENCES `campaign_rollouts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `rollout_requirements_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- N:M brand tasks <-> users: who works on it
CREATE TABLE `rollout_user` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `rollout_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `rollout_user_rollout_id_user_id_unique` (`rollout_id`, `user_id`),
  KEY `rollout_user_user_id_foreign` (`user_id`),
  CONSTRAINT `rollout_user_rollout_id_foreign` FOREIGN KEY (`rollout_id`) REFERENCES `campaign_rollouts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `rollout_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- F. Links, requirement files and prerequisites (shared by projects and campaigns)
-- ---------------------------------------------------------------------

-- Prerequisites card: things needed before development / go-live
CREATE TABLE `prerequisites` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `campaign_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `item` VARCHAR(150) NOT NULL,
  `owner_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `owner_label` VARCHAR(40) NULL DEFAULT NULL,
  `due_date` DATE NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'Pending',   -- 'Pending','In progress','Blocked','Done'
  `note` TEXT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `prerequisites_campaign_id_foreign` (`campaign_id`),
  KEY `prerequisites_owner_id_foreign` (`owner_id`),
  KEY `prerequisites_project_id_foreign` (`project_id`),
  PRIMARY KEY (`id`),
  CONSTRAINT `prerequisites_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `prerequisites_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `prerequisites_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Files / links attached to a prerequisite
CREATE TABLE `prerequisite_files` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `prerequisite_id` BIGINT UNSIGNED NOT NULL,
  `kind` VARCHAR(10) NOT NULL,   -- 'file','link'
  `note` VARCHAR(300) NULL DEFAULT NULL,
  `url` VARCHAR(1000) NULL DEFAULT NULL,
  `file_path` VARCHAR(255) NULL DEFAULT NULL,
  `file_name` VARCHAR(255) NULL DEFAULT NULL,
  `file_size` BIGINT UNSIGNED NULL DEFAULT NULL,
  `file_mime` VARCHAR(120) NULL DEFAULT NULL,
  `added_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `added_on` DATE NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `prerequisite_files_added_by_foreign` (`added_by`),
  KEY `prerequisite_files_prerequisite_id_foreign` (`prerequisite_id`),
  PRIMARY KEY (`id`),
  CONSTRAINT `prerequisite_files_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `prerequisite_files_prerequisite_id_foreign` FOREIGN KEY (`prerequisite_id`) REFERENCES `prerequisites` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Staging / Live link of a project or campaign
CREATE TABLE `work_links` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `campaign_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `kind` VARCHAR(10) NOT NULL,   -- 'staging','live'
  `url` VARCHAR(1000) NOT NULL,
  `added_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `added_on` DATE NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `work_links_added_by_foreign` (`added_by`),
  UNIQUE KEY `work_links_campaign_id_kind_unique` (`campaign_id`, `kind`),
  UNIQUE KEY `work_links_project_id_kind_unique` (`project_id`, `kind`),
  CONSTRAINT `work_links_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `work_links_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `work_links_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Requirements card: files and links of a project or campaign
CREATE TABLE `work_requirements` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `campaign_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `kind` VARCHAR(10) NOT NULL,   -- 'file','link'
  `note` VARCHAR(300) NULL DEFAULT NULL,
  `url` VARCHAR(1000) NULL DEFAULT NULL,
  `file_path` VARCHAR(255) NULL DEFAULT NULL,
  `file_name` VARCHAR(255) NULL DEFAULT NULL,
  `file_size` BIGINT UNSIGNED NULL DEFAULT NULL,
  `file_mime` VARCHAR(120) NULL DEFAULT NULL,
  `added_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `added_on` DATE NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `work_requirements_added_by_foreign` (`added_by`),
  KEY `work_requirements_campaign_id_foreign` (`campaign_id`),
  KEY `work_requirements_project_id_foreign` (`project_id`),
  CONSTRAINT `work_requirements_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `work_requirements_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `work_requirements_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- G. Templates and settings
-- ---------------------------------------------------------------------

-- Templates > Project templates (milestones as JSON)
CREATE TABLE `project_templates` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT NOT NULL,
  `milestones` JSON NOT NULL,
  `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `created_on` DATE NOT NULL,
  `archived_on` DATE NULL DEFAULT NULL,
  `archived_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `archive_reason` TEXT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `project_templates_archived_by_foreign` (`archived_by`),
  KEY `project_templates_created_by_foreign` (`created_by`),
  UNIQUE KEY `project_templates_name_unique` (`name`),
  CONSTRAINT `project_templates_archived_by_foreign` FOREIGN KEY (`archived_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `project_templates_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Templates > Campaign features (used by the campaign wizard)
CREATE TABLE `feature_library` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `created_on` DATE NOT NULL,
  `archived_on` DATE NULL DEFAULT NULL,
  `archived_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `feature_library_archived_by_foreign` (`archived_by`),
  KEY `feature_library_created_by_foreign` (`created_by`),
  UNIQUE KEY `feature_library_name_unique` (`name`),
  PRIMARY KEY (`id`),
  CONSTRAINT `feature_library_archived_by_foreign` FOREIGN KEY (`archived_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `feature_library_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Templates > Prerequisite templates (items as JSON)
CREATE TABLE `prerequisite_templates` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT NOT NULL,
  `items` JSON NOT NULL,
  `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `created_on` DATE NOT NULL,
  `archived_on` DATE NULL DEFAULT NULL,
  `archived_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `archive_reason` TEXT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `prerequisite_templates_archived_by_foreign` (`archived_by`),
  KEY `prerequisite_templates_created_by_foreign` (`created_by`),
  UNIQUE KEY `prerequisite_templates_name_unique` (`name`),
  PRIMARY KEY (`id`),
  CONSTRAINT `prerequisite_templates_archived_by_foreign` FOREIGN KEY (`archived_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `prerequisite_templates_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Global Settings (2FA, session timeout, staff no. format, action levels) as key / JSON
CREATE TABLE `system_settings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `key` VARCHAR(60) NOT NULL,
  `value` JSON NOT NULL,
  `updated_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `system_settings_key_unique` (`key`),
  KEY `system_settings_updated_by_foreign` (`updated_by`),
  CONSTRAINT `system_settings_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- H. History, audit and notifications
-- ---------------------------------------------------------------------

-- Project / campaign Activity tab, Overview, review history (accepted / returned)
CREATE TABLE `activity_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `campaign_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `task_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `action` VARCHAR(255) NOT NULL,
  `detail` TEXT NULL,
  `reason` TEXT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  KEY `activity_logs_campaign_id_foreign` (`campaign_id`),
  KEY `activity_logs_project_id_created_at_index` (`project_id`, `created_at`),
  KEY `activity_logs_task_id_foreign` (`task_id`),
  KEY `activity_logs_user_id_foreign` (`user_id`),
  PRIMARY KEY (`id`),
  CONSTRAINT `activity_logs_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `activity_logs_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `activity_logs_task_id_foreign` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE SET NULL,
  CONSTRAINT `activity_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- System > Audit log (cannot be edited or deleted)
CREATE TABLE `audit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `action` VARCHAR(80) NOT NULL,
  `item` VARCHAR(150) NULL DEFAULT NULL,
  `detail` TEXT NULL,
  `result` ENUM('Success','Failed') NOT NULL DEFAULT 'Success',
  `ip_address` VARCHAR(45) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `audit_logs_action_created_at_index` (`action`, `created_at`),
  KEY `audit_logs_user_id_created_at_index` (`user_id`, `created_at`),
  PRIMARY KEY (`id`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The bell
CREATE TABLE `user_notifications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `kind` VARCHAR(10) NOT NULL,   -- 'act','good','warn','bad','info'
  `title` VARCHAR(200) NOT NULL,
  `sub` VARCHAR(300) NULL DEFAULT NULL,
  `link_type` VARCHAR(20) NULL DEFAULT NULL,   -- 'task','roll' (+ link_id, no FK)
  `link_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `read_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_notifications_user_id_read_at_index` (`user_id`, `read_at`),
  CONSTRAINT `user_notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Z. Laravel system tables (not in the mock)
-- ---------------------------------------------------------------------

-- Laravel cache (CACHE_STORE=database)
CREATE TABLE `cache` (
  `key` VARCHAR(255) NOT NULL,
  `value` MEDIUMTEXT NOT NULL,
  `expiration` BIGINT NOT NULL,
  KEY `cache_expiration_index` (`expiration`),
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Laravel cache locks
CREATE TABLE `cache_locks` (
  `key` VARCHAR(255) NOT NULL,
  `owner` VARCHAR(255) NOT NULL,
  `expiration` BIGINT NOT NULL,
  KEY `cache_locks_expiration_index` (`expiration`),
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Failed queued jobs
CREATE TABLE `failed_jobs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `uuid` VARCHAR(255) NOT NULL,
  `connection` VARCHAR(255) NOT NULL,
  `queue` VARCHAR(255) NOT NULL,
  `payload` LONGTEXT NOT NULL,
  `exception` LONGTEXT NOT NULL,
  `failed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`, `queue`, `failed_at`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Queued jobs (emails)
CREATE TABLE `jobs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `queue` VARCHAR(255) NOT NULL,
  `payload` LONGTEXT NOT NULL,
  `attempts` SMALLINT UNSIGNED NOT NULL,
  `reserved_at` INT UNSIGNED NULL DEFAULT NULL,
  `available_at` INT UNSIGNED NOT NULL,
  `created_at` INT UNSIGNED NOT NULL,
  KEY `jobs_queue_index` (`queue`),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Queued job batches
CREATE TABLE `job_batches` (
  `id` VARCHAR(255) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `total_jobs` INT NOT NULL,
  `pending_jobs` INT NOT NULL,
  `failed_jobs` INT NOT NULL,
  `failed_job_ids` LONGTEXT NOT NULL,
  `options` MEDIUMTEXT NULL,
  `cancelled_at` INT NULL DEFAULT NULL,
  `created_at` INT NOT NULL,
  `finished_at` INT NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Which migrations have run
CREATE TABLE `migrations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `migration` VARCHAR(255) NOT NULL,
  `batch` INT NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Forgot password email links
CREATE TABLE `password_reset_tokens` (
  `email` VARCHAR(255) NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Laravel sign-in sessions (SESSION_DRIVER=database)
CREATE TABLE `sessions` (
  `id` VARCHAR(255) NOT NULL,
  `user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `ip_address` VARCHAR(45) NULL DEFAULT NULL,
  `user_agent` TEXT NULL,
  `payload` LONGTEXT NOT NULL,
  `last_activity` INT NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_last_activity_index` (`last_activity`),
  KEY `sessions_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
