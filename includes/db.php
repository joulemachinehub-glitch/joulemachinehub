<?php
// Joule Machine Hub - Production Database Connection Handler
// Configured for Hostinger MySQL Database: u948237985_joulehub
require_once __DIR__ . '/json_lock.php';

if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', 'u948237985_joulehub');
if (!defined('DB_USER')) define('DB_USER', 'u948237985_joulehub');
if (!defined('DB_PASS')) define('DB_PASS', 'Bala$#2001');
if (!defined('DB_CHARSET')) define('DB_CHARSET', 'utf8mb4');

/**
 * Returns active PDO connection to MySQL database, or null if unreachable.
 * Automatically initializes tables on first successful connection.
 */
function getDbConnection() {
    static $pdo = null;
    static $attempted = false;

    if ($attempted) {
        return $pdo;
    }
    $attempted = true;

    // Check if PDO MySQL extension is available
    if (!extension_loaded('pdo_mysql')) {
        return null;
    }

    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 5,
        ];
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

        // Auto-initialize tables
        initDatabaseTables($pdo);

        return $pdo;
    } catch (Throwable $e) {
        error_log("Database connection error: " . $e->getMessage());
        $pdo = null;
        return null;
    }
}

/**
 * Initialize MySQL tables: 'users', 'leads', and 'seller_products'
 */
function initDatabaseTables($pdo) {
    if (!$pdo) return;

    // 1. Users Table (Aligned registration, location & holiday offer tracking columns)
    $usersTable = "
    CREATE TABLE IF NOT EXISTS `users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` VARCHAR(64) NOT NULL UNIQUE,
        `name` VARCHAR(150) NOT NULL,
        `company` VARCHAR(200) DEFAULT NULL,
        `email` VARCHAR(150) NOT NULL UNIQUE,
        `phone` VARCHAR(50) DEFAULT NULL,
        `role` ENUM('buyer', 'seller', 'admin') DEFAULT 'seller',
        `country` VARCHAR(100) DEFAULT 'India',
        `state` VARCHAR(100) DEFAULT NULL,
        `city` VARCHAR(100) DEFAULT NULL,
        `gst` VARCHAR(50) DEFAULT NULL,
        `password` VARCHAR(255) NOT NULL,
        `password_hash` VARCHAR(255) DEFAULT NULL,
        `plan` VARCHAR(50) DEFAULT 'free',
        `offer_acknowledged` TINYINT(1) NOT NULL DEFAULT 0,
        `offer_activated_at` DATETIME DEFAULT NULL,
        `offer_expires_at` DATETIME DEFAULT NULL,
        `is_verified` TINYINT(1) NOT NULL DEFAULT 1,
        `email_verified_at` DATETIME DEFAULT NULL,
        `joined` VARCHAR(50) DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (`email`),
        INDEX (`phone`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";

    // 2. Leads Table (for all buyer inquiries, RFQs, and messages)
    $leadsTable = "
    CREATE TABLE IF NOT EXISTS `leads` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `lead_ref` VARCHAR(50) NOT NULL,
        `form_type` VARCHAR(50) NOT NULL,
        `machine_title` VARCHAR(255) DEFAULT NULL,
        `machine_id` VARCHAR(50) DEFAULT NULL,
        `machine_price` VARCHAR(100) DEFAULT NULL,
        `seller_name` VARCHAR(150) DEFAULT NULL,
        `name` VARCHAR(150) DEFAULT NULL,
        `company` VARCHAR(200) DEFAULT NULL,
        `phone` VARCHAR(50) DEFAULT NULL,
        `email` VARCHAR(150) DEFAULT NULL,
        `city` VARCHAR(100) DEFAULT NULL,
        `budget` VARCHAR(100) DEFAULT NULL,
        `timeline` VARCHAR(100) DEFAULT NULL,
        `note` TEXT DEFAULT NULL,
        `category` VARCHAR(100) DEFAULT NULL,
        `brand` VARCHAR(100) DEFAULT NULL,
        `year` VARCHAR(50) DEFAULT NULL,
        `condition_state` VARCHAR(100) DEFAULT NULL,
        `raw_json` LONGTEXT DEFAULT NULL,
        `ip_address` VARCHAR(50) DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (`form_type`),
        INDEX (`phone`),
        INDEX (`email`),
        INDEX (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";

    // 3. Seller Products Table (Complete aligned columns, readable descriptions & image_1..image_5 URLs)
    $productsTable = "
    CREATE TABLE IF NOT EXISTS `seller_products` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `product_ref` VARCHAR(64) NOT NULL UNIQUE,
        `slug` VARCHAR(255) DEFAULT NULL,
        `user_id` VARCHAR(64) NOT NULL,
        `status` VARCHAR(30) NOT NULL DEFAULT 'pending_approval',
        `title` VARCHAR(255) NOT NULL,
        `brand` VARCHAR(150) NOT NULL,
        `manufacturer` VARCHAR(150) DEFAULT NULL,
        `manufacturer_country` VARCHAR(100) DEFAULT NULL,
        `model` VARCHAR(150) NOT NULL,
        `category` VARCHAR(100) NOT NULL,
        `equipment_type` VARCHAR(150) NOT NULL,
        `year` VARCHAR(50) NOT NULL,
        `date_of_mfg` VARCHAR(100) NOT NULL,
        `quantity` VARCHAR(50) DEFAULT '1',
        `condition_state` VARCHAR(100) NOT NULL,
        `hours_run` VARCHAR(100) NOT NULL,
        `power_test` VARCHAR(100) NOT NULL,
        `capacity` VARCHAR(100) NOT NULL,
        `production_capacity` VARCHAR(150) DEFAULT NULL,
        `stroke_length` VARCHAR(100) NOT NULL,
        `speed_spm` VARCHAR(100) NOT NULL,
        `die_height` VARCHAR(100) NOT NULL,
        `motor_power` VARCHAR(100) NOT NULL,
        `voltage` VARCHAR(100) DEFAULT NULL,
        `machine_weight` VARCHAR(100) NOT NULL,
        `dimensions` VARCHAR(100) NOT NULL,
        `currency_origin` VARCHAR(20) NOT NULL,
        `value_raw` VARCHAR(100) NOT NULL,
        `price_inr` DECIMAL(14,2) DEFAULT 0,
        `price_usd` DECIMAL(12,2) NOT NULL DEFAULT 0,
        `price_type` VARCHAR(80) DEFAULT NULL,
        `shipping_terms` VARCHAR(120) DEFAULT NULL,
        `country` VARCHAR(100) NOT NULL,
        `state` VARCHAR(100) DEFAULT NULL,
        `city` VARCHAR(100) NOT NULL,
        `plant_address` TEXT NOT NULL,
        `short_desc` TEXT NOT NULL,
        `detailed_desc` LONGTEXT NOT NULL,
        `features_text` TEXT DEFAULT NULL,
        `features_json` TEXT NOT NULL,
        `image_count` INT NOT NULL DEFAULT 0,
        `image_1` VARCHAR(255) DEFAULT NULL,
        `image_2` VARCHAR(255) DEFAULT NULL,
        `image_3` VARCHAR(255) DEFAULT NULL,
        `image_4` VARCHAR(255) DEFAULT NULL,
        `image_5` VARCHAR(255) DEFAULT NULL,
        `images_text` TEXT DEFAULT NULL,
        `images_json` LONGTEXT NOT NULL,
        `technical_pdf` VARCHAR(255) DEFAULT NULL,
        `seller_company` VARCHAR(200) NOT NULL,
        `seller_location` VARCHAR(180) DEFAULT NULL,
        `contact_person` VARCHAR(150) NOT NULL,
        `seller_phone` VARCHAR(50) NOT NULL,
        `seller_email` VARCHAR(150) NOT NULL,
        `rejection_reason` TEXT DEFAULT NULL,
        `approved_at` VARCHAR(64) DEFAULT NULL,
        `approved_by` VARCHAR(150) DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX (`user_id`),
        INDEX (`status`),
        INDEX (`category`),
        INDEX (`country`),
        INDEX (`city`),
        INDEX (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";

    // 4. Central Machinery Catalog Table (Aligned readable columns for published machines)
    $machinesTable = "
    CREATE TABLE IF NOT EXISTS `machines` (
        `id` VARCHAR(64) PRIMARY KEY,
        `product_ref` VARCHAR(64) DEFAULT NULL,
        `slug` VARCHAR(255) NOT NULL UNIQUE,
        `title` VARCHAR(255) NOT NULL,
        `brand` VARCHAR(150) NOT NULL,
        `manufacturer` VARCHAR(150) DEFAULT NULL,
        `manufacturer_country` VARCHAR(100) DEFAULT NULL,
        `model` VARCHAR(150) NOT NULL,
        `category` VARCHAR(100) NOT NULL,
        `equipment_type` VARCHAR(150) DEFAULT NULL,
        `year` INT DEFAULT NULL,
        `quantity` VARCHAR(50) DEFAULT '1',
        `price_inr` DECIMAL(14,2) DEFAULT 0,
        `price_usd` DECIMAL(12,2) DEFAULT 0,
        `currency_origin` VARCHAR(20) DEFAULT 'USD',
        `value_raw` VARCHAR(100) DEFAULT NULL,
        `price_type` VARCHAR(80) DEFAULT NULL,
        `shipping_terms` VARCHAR(120) DEFAULT NULL,
        `condition_state` VARCHAR(100) DEFAULT NULL,
        `hours_run` VARCHAR(100) DEFAULT NULL,
        `production_capacity` VARCHAR(150) DEFAULT NULL,
        `voltage` VARCHAR(100) DEFAULT NULL,
        `city` VARCHAR(100) DEFAULT NULL,
        `state` VARCHAR(100) DEFAULT NULL,
        `country` VARCHAR(100) DEFAULT NULL,
        `country_code` VARCHAR(10) DEFAULT NULL,
        `flag` VARCHAR(20) DEFAULT NULL,
        `plant_address` TEXT DEFAULT NULL,
        `image_count` INT NOT NULL DEFAULT 0,
        `image_1` VARCHAR(255) DEFAULT NULL,
        `image_2` VARCHAR(255) DEFAULT NULL,
        `image_3` VARCHAR(255) DEFAULT NULL,
        `image_4` VARCHAR(255) DEFAULT NULL,
        `image_5` VARCHAR(255) DEFAULT NULL,
        `images_text` TEXT DEFAULT NULL,
        `images_json` LONGTEXT DEFAULT NULL,
        `specs_json` LONGTEXT DEFAULT NULL,
        `features_text` TEXT DEFAULT NULL,
        `features_json` LONGTEXT DEFAULT NULL,
        `short_desc` TEXT DEFAULT NULL,
        `detailed_desc` LONGTEXT DEFAULT NULL,
        `technical_pdf` VARCHAR(255) DEFAULT NULL,
        `seller_company` VARCHAR(200) DEFAULT NULL,
        `contact_person` VARCHAR(150) DEFAULT NULL,
        `seller_phone` VARCHAR(50) DEFAULT NULL,
        `seller_email` VARCHAR(150) DEFAULT NULL,
        `seller_json` TEXT DEFAULT NULL,
        `status` VARCHAR(30) DEFAULT 'active',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX (`category`),
        INDEX (`country`),
        INDEX (`city`),
        INDEX (`brand`),
        INDEX (`year`),
        INDEX (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";

    // 5. Membership Plans Table
    $plansTable = "
    CREATE TABLE IF NOT EXISTS `membership_plans` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `plan_key` VARCHAR(50) NOT NULL UNIQUE,
        `name` VARCHAR(100) NOT NULL,
        `price_inr` DECIMAL(10,2) NOT NULL DEFAULT 0,
        `price_usd` DECIMAL(10,2) NOT NULL DEFAULT 0,
        `listing_limit` INT NOT NULL DEFAULT 2,
        `photo_limit` INT NOT NULL DEFAULT 5,
        `has_video` TINYINT(1) NOT NULL DEFAULT 0,
        `featured_limit` INT NOT NULL DEFAULT 0,
        `analytics_tier` VARCHAR(50) NOT NULL DEFAULT 'basic',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";

    // 6. User Subscriptions Table
    $subscriptionsTable = "
    CREATE TABLE IF NOT EXISTS `user_subscriptions` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` VARCHAR(50) NOT NULL,
        `plan_key` VARCHAR(50) NOT NULL,
        `plan_name` VARCHAR(100) NOT NULL,
        `amount` DECIMAL(10,2) NOT NULL DEFAULT 0,
        `currency` VARCHAR(10) NOT NULL DEFAULT 'INR',
        `gateway` VARCHAR(50) DEFAULT 'razorpay',
        `txn_id` VARCHAR(100) DEFAULT NULL,
        `status` ENUM('active', 'expired', 'cancelled', 'pending') DEFAULT 'active',
        `start_date` DATETIME NOT NULL,
        `end_date` DATETIME NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (`user_id`),
        INDEX (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";

    // 7. Payments & Billing Transactions Table
    $paymentsTable = "
    CREATE TABLE IF NOT EXISTS `payments` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `invoice_id` VARCHAR(50) NOT NULL UNIQUE,
        `user_id` VARCHAR(50) NOT NULL,
        `title` VARCHAR(255) NOT NULL,
        `type` ENUM('membership', 'featured_listing', 'lead_credits') DEFAULT 'membership',
        `amount` DECIMAL(10,2) NOT NULL DEFAULT 0,
        `currency` VARCHAR(10) NOT NULL DEFAULT 'INR',
        `gateway` VARCHAR(50) DEFAULT 'razorpay',
        `txn_id` VARCHAR(100) DEFAULT NULL,
        `status` ENUM('paid', 'pending', 'failed', 'refunded') DEFAULT 'paid',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (`user_id`),
        INDEX (`invoice_id`),
        INDEX (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";

    // 8. Password Resets Table
    $passwordResetsTable = "
    CREATE TABLE IF NOT EXISTS `password_resets` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `email` VARCHAR(150) NOT NULL,
        `token` VARCHAR(100) NOT NULL,
        `expires_at` DATETIME NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (`token`),
        INDEX (`email`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";

    // 9. Admin Notifications Table (Account Creation & Product Approval Alerts)
    $adminNotificationsTable = "
    CREATE TABLE IF NOT EXISTS `admin_notifications` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `notif_id` VARCHAR(60) NOT NULL UNIQUE,
        `type` VARCHAR(50) NOT NULL,
        `title` VARCHAR(255) NOT NULL,
        `message` TEXT DEFAULT NULL,
        `ref_id` VARCHAR(80) DEFAULT NULL,
        `meta_json` LONGTEXT DEFAULT NULL,
        `action_url` VARCHAR(255) DEFAULT '/admin?tab=approvals',
        `is_read` TINYINT(1) NOT NULL DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (`type`),
        INDEX (`is_read`),
        INDEX (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";

    // 10. User Activity Logs Table (Complete Audit Trail of Registrations, Logins, Dashboard & Listing Activity)
    $userActivityTable = "
    CREATE TABLE IF NOT EXISTS `user_activity_logs` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `activity_id` VARCHAR(64) NOT NULL UNIQUE,
        `user_id` VARCHAR(64) DEFAULT NULL,
        `user_name` VARCHAR(150) DEFAULT NULL,
        `user_company` VARCHAR(200) DEFAULT NULL,
        `user_email` VARCHAR(150) DEFAULT NULL,
        `user_role` VARCHAR(40) DEFAULT 'visitor',
        `category` VARCHAR(50) NOT NULL,
        `action` VARCHAR(80) NOT NULL,
        `title` VARCHAR(255) NOT NULL,
        `details` TEXT DEFAULT NULL,
        `target_ref` VARCHAR(100) DEFAULT NULL,
        `page_url` VARCHAR(255) DEFAULT NULL,
        `ip_address` VARCHAR(64) DEFAULT NULL,
        `user_agent` VARCHAR(255) DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (`user_id`),
        INDEX (`user_email`),
        INDEX (`category`),
        INDEX (`action`),
        INDEX (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";

    // 11. Footer Newsletter Subscribers Table
    $subscribersTable = "
    CREATE TABLE IF NOT EXISTS `subscribers` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `sub_ref` VARCHAR(60) NOT NULL UNIQUE,
        `email` VARCHAR(150) NOT NULL UNIQUE,
        `source_page` VARCHAR(255) DEFAULT '/',
        `status` VARCHAR(30) NOT NULL DEFAULT 'active',
        `ip_address` VARCHAR(64) DEFAULT NULL,
        `user_agent` VARCHAR(255) DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (`email`),
        INDEX (`status`),
        INDEX (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";

    try {
        $pdo->exec($usersTable);
        $pdo->exec($leadsTable);
        $pdo->exec($productsTable);
        $pdo->exec($machinesTable);
        $pdo->exec($plansTable);
        $pdo->exec($subscriptionsTable);
        $pdo->exec($paymentsTable);
        $pdo->exec($passwordResetsTable);
        $pdo->exec($adminNotificationsTable);
        $pdo->exec($userActivityTable);
        $pdo->exec($subscribersTable);

        // Idempotent schema upgrades & aligned column migrations for pre-existing live tables
        $migrations = [
            "ALTER TABLE `users` MODIFY COLUMN `user_id` VARCHAR(64) NOT NULL",
            "ALTER TABLE `users` MODIFY COLUMN `role` ENUM('buyer', 'seller', 'admin') DEFAULT 'seller'",
            "ALTER TABLE `seller_products` MODIFY COLUMN `product_ref` VARCHAR(64) NOT NULL",
            "ALTER TABLE `seller_products` MODIFY COLUMN `user_id` VARCHAR(64) NOT NULL",
            "ALTER TABLE `seller_products` MODIFY COLUMN `status` VARCHAR(30) NOT NULL DEFAULT 'pending_approval'",
            "ALTER TABLE `machines` MODIFY COLUMN `id` VARCHAR(64) NOT NULL",
            "ALTER TABLE `machines` MODIFY COLUMN `status` VARCHAR(30) NOT NULL DEFAULT 'active'"
        ];
        foreach ($migrations as $mSql) {
            try { $pdo->exec($mSql); } catch (Throwable $me) {}
        }

        $ensureColumns = static function (PDO $pdoConn, string $table, array $cols): void {
            try {
                $existing = [];
                $stCols = $pdoConn->query("SHOW COLUMNS FROM `{$table}`");
                if ($stCols) {
                    foreach ($stCols->fetchAll(PDO::FETCH_ASSOC) as $row) {
                        $existing[strtolower((string)($row['Field'] ?? ''))] = true;
                    }
                }
                foreach ($cols as $colName => $definitionSql) {
                    if (!isset($existing[strtolower($colName)])) {
                        try {
                            $pdoConn->exec("ALTER TABLE `{$table}` ADD COLUMN `{$colName}` {$definitionSql}");
                            $existing[strtolower($colName)] = true;
                        } catch (Throwable $ae) {}
                    }
                }
            } catch (Throwable $te) {}
        };

        $ensureColumns($pdo, 'users', [
            'country'            => "VARCHAR(100) DEFAULT 'India' AFTER `role`",
            'state'              => "VARCHAR(100) DEFAULT NULL AFTER `country`",
            'password_hash'      => "VARCHAR(255) DEFAULT NULL AFTER `password`",
            'plan'               => "VARCHAR(50) DEFAULT 'free' AFTER `password_hash`",
            'offer_acknowledged' => "TINYINT(1) NOT NULL DEFAULT 0 AFTER `plan`",
            'offer_activated_at' => "DATETIME DEFAULT NULL AFTER `offer_acknowledged`",
            'offer_expires_at'   => "DATETIME DEFAULT NULL AFTER `offer_activated_at`",
            'is_verified'        => "TINYINT(1) NOT NULL DEFAULT 1 AFTER `offer_expires_at`",
            'email_verified_at'  => "DATETIME DEFAULT NULL AFTER `is_verified`"
        ]);

        $ensureColumns($pdo, 'seller_products', [
            'slug'                 => "VARCHAR(255) DEFAULT NULL AFTER `product_ref`",
            'manufacturer'         => "VARCHAR(150) DEFAULT NULL AFTER `brand`",
            'manufacturer_country' => "VARCHAR(100) DEFAULT NULL AFTER `manufacturer`",
            'quantity'             => "VARCHAR(50) DEFAULT '1' AFTER `date_of_mfg`",
            'production_capacity'  => "VARCHAR(150) DEFAULT NULL AFTER `capacity`",
            'voltage'              => "VARCHAR(100) DEFAULT NULL AFTER `motor_power`",
            'price_type'           => "VARCHAR(80) DEFAULT NULL AFTER `price_usd`",
            'shipping_terms'       => "VARCHAR(120) DEFAULT NULL AFTER `price_type`",
            'state'                => "VARCHAR(100) DEFAULT NULL AFTER `country`",
            'features_text'        => "TEXT DEFAULT NULL AFTER `detailed_desc`",
            'image_count'          => "INT NOT NULL DEFAULT 0 AFTER `features_json`",
            'image_1'              => "VARCHAR(255) DEFAULT NULL AFTER `image_count`",
            'image_2'              => "VARCHAR(255) DEFAULT NULL AFTER `image_1`",
            'image_3'              => "VARCHAR(255) DEFAULT NULL AFTER `image_2`",
            'image_4'              => "VARCHAR(255) DEFAULT NULL AFTER `image_3`",
            'image_5'              => "VARCHAR(255) DEFAULT NULL AFTER `image_4`",
            'images_text'          => "TEXT DEFAULT NULL AFTER `image_5`",
            'technical_pdf'        => "VARCHAR(255) DEFAULT NULL AFTER `images_json`",
            'seller_location'      => "VARCHAR(180) DEFAULT NULL AFTER `seller_company`",
            'rejection_reason'     => "TEXT DEFAULT NULL AFTER `seller_email`",
            'approved_at'          => "VARCHAR(64) DEFAULT NULL AFTER `rejection_reason`",
            'approved_by'          => "VARCHAR(150) DEFAULT NULL AFTER `approved_at`",
            'updated_at'           => "TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`"
        ]);

        $ensureColumns($pdo, 'machines', [
            'product_ref'          => "VARCHAR(64) DEFAULT NULL AFTER `id`",
            'manufacturer'         => "VARCHAR(150) DEFAULT NULL AFTER `brand`",
            'manufacturer_country' => "VARCHAR(100) DEFAULT NULL AFTER `manufacturer`",
            'quantity'             => "VARCHAR(50) DEFAULT '1' AFTER `year`",
            'price_type'           => "VARCHAR(80) DEFAULT NULL AFTER `value_raw`",
            'shipping_terms'       => "VARCHAR(120) DEFAULT NULL AFTER `price_type`",
            'production_capacity'  => "VARCHAR(150) DEFAULT NULL AFTER `hours_run`",
            'voltage'              => "VARCHAR(100) DEFAULT NULL AFTER `production_capacity`",
            'state'                => "VARCHAR(100) DEFAULT NULL AFTER `city`",
            'plant_address'        => "TEXT DEFAULT NULL AFTER `flag`",
            'image_count'          => "INT NOT NULL DEFAULT 0 AFTER `plant_address`",
            'image_1'              => "VARCHAR(255) DEFAULT NULL AFTER `image_count`",
            'image_2'              => "VARCHAR(255) DEFAULT NULL AFTER `image_1`",
            'image_3'              => "VARCHAR(255) DEFAULT NULL AFTER `image_2`",
            'image_4'              => "VARCHAR(255) DEFAULT NULL AFTER `image_3`",
            'image_5'              => "VARCHAR(255) DEFAULT NULL AFTER `image_4`",
            'images_text'          => "TEXT DEFAULT NULL AFTER `image_5`",
            'features_text'        => "TEXT DEFAULT NULL AFTER `specs_json`",
            'technical_pdf'        => "VARCHAR(255) DEFAULT NULL AFTER `detailed_desc`",
            'seller_company'       => "VARCHAR(200) DEFAULT NULL AFTER `technical_pdf`",
            'contact_person'       => "VARCHAR(150) DEFAULT NULL AFTER `seller_company`",
            'seller_phone'         => "VARCHAR(50) DEFAULT NULL AFTER `contact_person`",
            'seller_email'         => "VARCHAR(150) DEFAULT NULL AFTER `seller_phone`"
        ]);

        $ensureColumns($pdo, 'user_subscriptions', [
            'offer_activated_at' => "DATETIME DEFAULT NULL AFTER `start_date`"
        ]);

        // Pre-seed default plans if empty (strict max 5 photos, video disabled)
        $planSeed = "
        INSERT INTO `membership_plans` (`plan_key`, `name`, `price_inr`, `price_usd`, `listing_limit`, `photo_limit`, `has_video`, `featured_limit`, `analytics_tier`)
        VALUES 
            ('free', 'Free Membership', 0.00, 0.00, 2, 5, 0, 0, 'basic'),
            ('basic', 'Basic Seller Plan', 999.00, 15.00, 10, 5, 0, 2, 'standard'),
            ('premium', 'Premium Pro Plan', 2499.00, 35.00, 50, 5, 0, 10, 'advanced'),
            ('enterprise', 'Enterprise Unlimited', 9999.00, 120.00, 500, 5, 0, 50, 'custom')
        ON DUPLICATE KEY UPDATE `name`=VALUES(`name`), `photo_limit`=VALUES(`photo_limit`), `has_video`=VALUES(`has_video`);
        ";
        $pdo->exec($planSeed);

        // Pre-seed Single Admin User with salted PBKDF2-SHA256 credential hash
        $adminHash = 'pbkdf2_sha256:100000:46217b291de490976a2d03005e0b747d:44e3af0d8cb7614b99df6dffb94cf3fae4415900a3459466c724603ab59ec612';
        $adminInsert = $pdo->prepare("
            INSERT INTO `users` (`user_id`, `name`, `company`, `email`, `phone`, `role`, `country`, `state`, `city`, `password`, `password_hash`, `joined`) 
            VALUES ('usr-admin-joule', 'Joule Super Admin', 'Joule Machine Hub Global Desk', 'joulemachinehub@gmail.com', '', 'admin', 'India', 'Tamil Nadu', 'Chennai', ?, ?, 'March 2016')
            ON DUPLICATE KEY UPDATE 
                `role` = 'admin',
                `password` = IF(`password` = 'Bala$#2001' OR `password` = '' OR `password` IS NULL, VALUES(`password`), `password`),
                `password_hash` = IF(`password_hash` = '' OR `password_hash` IS NULL, VALUES(`password`), `password_hash`)
        ");
        $adminInsert->execute([$adminHash, $adminHash]);
    } catch (Throwable $e) {
        error_log("Database table initialization error: " . $e->getMessage());
    }
}
