<?php
// Authentication & Session Management for Joule Machine Hub with MySQL DB Integration
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/activity.php';

if (!defined('JMH_ADMIN_EMAIL')) {
    define('JMH_ADMIN_EMAIL', 'joulemachinehub@gmail.com');
}
if (!defined('JMH_ADMIN_PASSWORD_HASH')) {
    define('JMH_ADMIN_PASSWORD_HASH', 'pbkdf2_sha256:100000:46217b291de490976a2d03005e0b747d:44e3af0d8cb7614b99df6dffb94cf3fae4415900a3459466c724603ab59ec612');
}

if (session_status() === PHP_SESSION_NONE) {
    $jmhReqMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $jmhScript = strtolower(basename($_SERVER['SCRIPT_NAME'] ?? ($_SERVER['PHP_SELF'] ?? '')));
    $jmhUri = strtolower($_SERVER['REQUEST_URI'] ?? '');
    $jmhNeedsSession = ($jmhReqMethod !== 'GET' && $jmhReqMethod !== 'HEAD')
        || !empty($_COOKIE[session_name()])
        || (bool)preg_match('/^(admin|login|register|verify-otp|verify-email|forgot-password|dashboard|thank-you|logout|add-machine|edit-machine|my-machines|enquiries|membership|payments|checkout|invoices|profile|change-password)\.php$/', $jmhScript)
        || (bool)preg_match('#^/(admin|login|register|verify-otp|verify-email|forgot-password|dashboard|thank-you|logout|api|clear-cache)\b#', $jmhUri);

    if ($jmhNeedsSession) {
        session_start();
    }
}

$usersFile = __DIR__ . '/../data/users.json';

// Initialize users file if missing
if (!file_exists($usersFile)) {
    $defaultUsers = [
        [
            'id' => 'usr-seller-01',
            'name' => 'Rajesh Kumar',
            'company' => 'Sri Balaji Precision Tech & Automation',
            'email' => 'seller@balajitech.com',
            'phone' => '',
            'role' => 'seller', // 'buyer' or 'seller'
            'city' => 'Nagoya',
            'gst' => '29AAAAA0000A1Z5',
            'password' => 'seller123',
            'joined' => 'March 2018'
        ],
        [
            'id' => 'usr-buyer-01',
            'name' => 'Vikram Deshmukh',
            'company' => 'Kirloskar Subcontractors Ltd',
            'email' => 'buyer@joulehub.com',
            'phone' => '',
            'role' => 'buyer',
            'city' => 'Tokyo',
            'gst' => '27BBBBB1111B2Z6',
            'password' => 'buyer123',
            'joined' => 'January 2022'
        ]
    ];
    if (!is_dir(dirname($usersFile))) {
        @mkdir(dirname($usersFile), 0777, true);
    }
    @file_put_contents($usersFile, json_encode($defaultUsers, JSON_PRETTY_PRINT));
}

function getUsers() {
    global $usersFile;
    return jmhReadJsonFile($usersFile, []);
}

function saveUsers($users) {
    global $usersFile;
    jmhAtomicWriteFile($usersFile, json_encode(array_values($users), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function getCurrentUser() {
    return isset($_SESSION['user']) ? $_SESSION['user'] : null;
}

function isLoggedIn() {
    return isset($_SESSION['user']) && !empty($_SESSION['user']['id']);
}

/**
 * Timing-safe verification supporting salted PBKDF2-SHA256, bcrypt/Argon, and legacy non-admin plaintext.
 */
function verifyPasswordString(string $inputPassword, ?string $storedSecret, bool $allowPlaintext = true): bool {
    if ($inputPassword === '' || $storedSecret === null || $storedSecret === '') {
        return false;
    }

    if (str_starts_with($storedSecret, 'pbkdf2_sha256:')) {
        $parts = explode(':', $storedSecret, 4);
        if (count($parts) === 4) {
            $iterations = max(1, (int)$parts[1]);
            $salt = $parts[2];
            $expectedHex = strtolower($parts[3]);
            $derivedHex = bin2hex(hash_pbkdf2('sha256', $inputPassword, $salt, $iterations, 32, true));
            return hash_equals($expectedHex, $derivedHex);
        }
        return false;
    }

    if (str_starts_with($storedSecret, '$2y$') || str_starts_with($storedSecret, '$2a$') || str_starts_with($storedSecret, '$2b$') || str_starts_with($storedSecret, '$argon')) {
        return password_verify($inputPassword, $storedSecret);
    }

    return $allowPlaintext && hash_equals($storedSecret, $inputPassword);
}

/**
 * Verify single super-admin credentials (joulemachinehub@gmail.com) strictly against strong hash.
 */
function verifyAdminCredentials(string $email, string $password): bool {
    $cleanEmail = strtolower(trim($email));
    if ($cleanEmail !== JMH_ADMIN_EMAIL || $password === '') {
        return false;
    }

    // Check JSON archive for modern hash (takes precedence if DB still has legacy default seed hash)
    $jsonHash = '';
    foreach (getUsers() as $u) {
        if (strtolower($u['email'] ?? '') === JMH_ADMIN_EMAIL) {
            $jsonHash = (string)($u['password_hash'] ?? '');
            break;
        }
    }

    // Check MySQL first if admin explicitly changed password to a modern hash
    $pdo = getDbConnection();
    if ($pdo) {
        try {
            $stmt = $pdo->prepare("SELECT `password`, `password_hash` FROM `users` WHERE LOWER(`email`) = ? LIMIT 1");
            $stmt->execute([JMH_ADMIN_EMAIL]);
            $dbRow = $stmt->fetch(PDO::FETCH_ASSOC);
            $dbPass = (string)(($dbRow['password_hash'] ?? '') ?: ($dbRow['password'] ?? ''));
            if ($dbPass !== '' && (str_starts_with($dbPass, 'pbkdf2_sha256:') || str_starts_with($dbPass, '$2') || str_starts_with($dbPass, '$argon'))) {
                if ($dbPass !== JMH_ADMIN_PASSWORD_HASH || $jsonHash === '' || $jsonHash === JMH_ADMIN_PASSWORD_HASH) {
                    return verifyPasswordString($password, $dbPass, false);
                }
            }
        } catch (Throwable $e) {
            error_log("Admin DB credential check failed: " . $e->getMessage());
        }
    }

    if ($jsonHash !== '') {
        return verifyPasswordString($password, $jsonHash, false);
    }

    return verifyPasswordString($password, JMH_ADMIN_PASSWORD_HASH, false);
}

/**
 * Update Super Admin password hash safely across both MySQL and data/users.json.
 */
function updateAdminPasswordHash(string $newPassword): array {
    if (strlen($newPassword) < 6) {
        return ['success' => false, 'message' => 'Admin password must be at least 6 characters long.'];
    }

    $salt = bin2hex(random_bytes(16));
    $derivedHex = bin2hex(hash_pbkdf2('sha256', $newPassword, $salt, 100000, 32, true));
    $newHash = "pbkdf2_sha256:100000:{$salt}:{$derivedHex}";

    $users = getUsers();
    $updatedJson = false;
    foreach ($users as &$u) {
        if (strtolower($u['email'] ?? '') === JMH_ADMIN_EMAIL) {
            $u['role'] = 'admin';
            $u['password_hash'] = $newHash;
            $u['password_updated_at'] = date('Y-m-d H:i:s');
            unset($u['password']);
            $updatedJson = true;
            break;
        }
    }
    unset($u);

    if (!$updatedJson) {
        array_unshift($users, [
            'id'                  => 'usr-admin-joule',
            'user_id'             => 'usr-admin-joule',
            'name'                => 'Joule Super Admin',
            'company'             => 'Joule Machine Hub Global Desk',
            'email'               => JMH_ADMIN_EMAIL,
            'phone'               => '',
            'role'                => 'admin',
            'city'                => 'Chennai',
            'gst'                 => '33AAACJ1234F1Z0',
            'password_hash'       => $newHash,
            'is_verified'         => true,
            'joined'              => 'March 2016',
            'password_updated_at' => date('Y-m-d H:i:s')
        ]);
    }
    saveUsers($users);

    $pdo = getDbConnection();
    if ($pdo) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO `users` (`user_id`, `name`, `company`, `email`, `phone`, `role`, `country`, `state`, `city`, `password`, `password_hash`, `is_verified`, `joined`)
                VALUES ('usr-admin-joule', 'Joule Super Admin', 'Joule Machine Hub Global Desk', ?, '', 'admin', 'India', 'Tamil Nadu', 'Chennai', ?, ?, 1, 'March 2016')
                ON DUPLICATE KEY UPDATE `role` = 'admin', `password` = VALUES(`password`), `password_hash` = VALUES(`password_hash`), `is_verified` = 1
            ");
            $stmt->execute([JMH_ADMIN_EMAIL, $newHash, $newHash]);
        } catch (Throwable $e) {
            error_log("Admin DB password update failed: " . $e->getMessage());
        }
    }

    return ['success' => true, 'message' => 'Admin password updated successfully!'];
}

function getPendingAdminResetFile(): string {
    return __DIR__ . '/../data/pending_admin_reset.json';
}

function getPendingAdminReset(): ?array {
    $data = $_SESSION['pending_admin_reset'] ?? null;
    if (!is_array($data)) {
        $file = getPendingAdminResetFile();
        if (file_exists($file)) {
            $decoded = json_decode(@file_get_contents($file), true);
            if (is_array($decoded)) {
                $data = $decoded;
                $_SESSION['pending_admin_reset'] = $data;
            }
        }
    }
    if (!is_array($data) || intval($data['expires_at'] ?? 0) < time()) {
        return null;
    }
    return $data;
}

/**
 * Send 6-digit Admin Password Reset OTP strictly to joulemachinehub@gmail.com.
 */
function requestAdminPasswordResetOtp(): array {
    $existing = getPendingAdminReset();
    if ($existing && (time() - intval($existing['last_sent_at'] ?? 0)) < 60) {
        $remaining = 60 - (time() - intval($existing['last_sent_at'] ?? 0));
        return [
            'success'   => false,
            'throttled' => true,
            'remaining' => $remaining,
            'message'   => "Reset code already sent to " . JMH_ADMIN_EMAIL . ". Please wait {$remaining} seconds before requesting another."
        ];
    }

    $otp = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    $payload = [
        'email'        => JMH_ADMIN_EMAIL,
        'otp'          => $otp,
        'expires_at'   => time() + (15 * 60),
        'last_sent_at' => time(),
        'attempts'     => 0
    ];

    $_SESSION['pending_admin_reset'] = $payload;
    $file = getPendingAdminResetFile();
    if (!is_dir(dirname($file))) {
        @mkdir(dirname($file), 0777, true);
    }
    @file_put_contents($file, json_encode($payload, JSON_PRETTY_PRINT));

    $mailRes = JmhMailer::sendOtpMail(JMH_ADMIN_EMAIL, 'Joule Super Admin', $otp);
    logUserActivity('security', 'admin_reset_otp_sent', 'Admin password reset OTP dispatched', 'Sent to ' . JMH_ADMIN_EMAIL, [
        'id'    => 'usr-admin-joule',
        'name'  => 'Joule Super Admin',
        'email' => JMH_ADMIN_EMAIL,
        'role'  => 'admin'
    ], 'usr-admin-joule');

    if (empty($mailRes['sent'])) {
        return [
            'success' => false,
            'message' => 'Failed to dispatch OTP email to ' . JMH_ADMIN_EMAIL . '. Please verify host SMTP settings.'
        ];
    }

    return [
        'success' => true,
        'message' => 'A 6-digit reset verification code has been sent to ' . JMH_ADMIN_EMAIL . '.'
    ];
}

/**
 * Verify Admin Email OTP and save new master password.
 */
function verifyAdminPasswordResetOtp(string $enteredOtp, string $newPassword): array {
    $pending = getPendingAdminReset();
    if (!$pending) {
        return ['success' => false, 'message' => 'Admin reset code has expired or was not requested. Please request a new code.'];
    }

    $cleanOtp = preg_replace('/[^0-9]/', '', trim($enteredOtp));
    $expectedOtp = preg_replace('/[^0-9]/', '', (string)($pending['otp'] ?? ''));
    $attempts = intval($pending['attempts'] ?? 0);

    if ($attempts >= 5) {
        return ['success' => false, 'message' => 'Maximum verification attempts reached. Please request a new code.'];
    }

    if (strlen($cleanOtp) !== 6 || !hash_equals($expectedOtp, $cleanOtp)) {
        $attempts++;
        $pending['attempts'] = $attempts;
        $_SESSION['pending_admin_reset'] = $pending;
        @file_put_contents(getPendingAdminResetFile(), json_encode($pending, JSON_PRETTY_PRINT));
        return ['success' => false, 'message' => 'Invalid 6-digit verification code. Attempts remaining: ' . max(0, 5 - $attempts) . '.'];
    }

    $upRes = updateAdminPasswordHash($newPassword);
    if (empty($upRes['success'])) {
        return $upRes;
    }

    unset($_SESSION['pending_admin_reset']);
    @unlink(getPendingAdminResetFile());

    $adminUser = [
        'id'      => 'usr-admin-joule',
        'user_id' => 'usr-admin-joule',
        'name'    => 'Joule Super Admin',
        'company' => 'Joule Machine Hub Global Desk',
        'email'   => JMH_ADMIN_EMAIL,
        'phone'   => '',
        'role'    => 'admin',
        'city'    => 'Chennai',
        'joined'  => 'March 2016'
    ];
    $_SESSION['user'] = $adminUser;
    $_SESSION['admin_authenticated'] = true;
    $_SESSION['admin_access'] = true;

    logUserActivity('security', 'admin_password_reset', 'Super Admin password reset & verified via Email OTP', 'Admin email: ' . JMH_ADMIN_EMAIL, $adminUser, 'usr-admin-joule');

    return ['success' => true, 'user' => $adminUser, 'message' => 'Master password updated! Welcome to the Super Admin Portal.'];
}

function isAdmin() {
    $u = getCurrentUser();
    if (!$u) return false;
    return (strtolower($u['email'] ?? '') === JMH_ADMIN_EMAIL)
        && (($u['role'] ?? '') === 'admin');
}

/**
 * Log in user via MySQL database with fallback to local JSON archive
 */
function loginUser($emailOrPhone, $password) {
    $cleanInput = trim(strtolower($emailOrPhone));
    $cleanDigits = preg_replace('/[^0-9]/', '', $cleanInput);

    // 0. Dedicated Single Super-Admin Authentication Path
    if ($cleanInput === JMH_ADMIN_EMAIL) {
        if (verifyAdminCredentials($cleanInput, $password)) {
            $adminUser = [
                'id'      => 'usr-admin-joule',
                'user_id' => 'usr-admin-joule',
                'name'    => 'Joule Super Admin',
                'company' => 'Joule Machine Hub Global Desk',
                'email'   => JMH_ADMIN_EMAIL,
                'phone'   => '',
                'role'    => 'admin',
                'city'    => 'Chennai',
                'joined'  => 'March 2016'
            ];
            $_SESSION['user'] = $adminUser;
            $_SESSION['admin_authenticated'] = true;
            $_SESSION['admin_access'] = true;
            logUserActivity('auth', 'admin_login_success', 'Super Admin signed in', 'Email: ' . JMH_ADMIN_EMAIL, $adminUser, 'usr-admin-joule');
            return ['success' => true, 'user' => $adminUser];
        }
        logUserActivity('auth', 'admin_login_failed', 'Failed Super Admin login attempt', 'Email: ' . $cleanInput, [
            'id' => 'usr-admin-joule', 'name' => 'Admin Login Attempt', 'email' => $cleanInput, 'role' => 'admin'
        ], 'usr-admin-joule');
        return ['success' => false, 'message' => 'Invalid administrator email or password. Please try again.'];
    }

    // 1. ATTEMPT MYSQL DATABASE AUTHENTICATION
    $pdo = getDbConnection();
    if ($pdo) {
        try {
            $stmt = $pdo->prepare("
                SELECT * FROM `users` 
                WHERE LOWER(`email`) = ? 
                   OR REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(`phone`, ' ', ''), '-', ''), '+', ''), '(', ''), ')', '') = ?
                LIMIT 1
            ");
            $stmt->execute([$cleanInput, $cleanDigits]);
            $dbUser = $stmt->fetch();

            if ($dbUser && strtolower($dbUser['email'] ?? '') !== JMH_ADMIN_EMAIL) {
                $passVerified = verifyPasswordString($password, (string)($dbUser['password_hash'] ?? ''), false)
                             || verifyPasswordString($password, (string)($dbUser['password'] ?? ''), true);
                if ($passVerified) {
                    if (isset($dbUser['is_verified']) && !(int)$dbUser['is_verified']) {
                        return ['success' => false, 'requires_otp' => !empty(getPendingSellerRegistration()), 'message' => 'Please complete email OTP verification before logging in.'];
                    }
                    $dbRole = strtolower($dbUser['role'] ?? 'seller');
                    if ($dbRole === 'admin') {
                        $dbRole = 'seller';
                    }
                    $uidStr = !empty($dbUser['user_id']) ? (string)$dbUser['user_id'] : ('usr-' . $dbUser['id']);
                    $sessionUser = [
                        'id'                 => $uidStr,
                        'user_id'            => $uidStr,
                        'name'               => $dbUser['name'],
                        'company'            => $dbUser['company'] ?? '',
                        'email'              => $dbUser['email'],
                        'phone'              => $dbUser['phone'] ?? '',
                        'role'               => $dbRole,
                        'country'            => $dbUser['country'] ?? 'India',
                        'state'              => $dbUser['state'] ?? '',
                        'city'               => $dbUser['city'] ?? '',
                        'gst'                => $dbUser['gst'] ?? '',
                        'plan'               => $dbUser['plan'] ?? 'free',
                        'offer_acknowledged' => !empty($dbUser['offer_acknowledged']),
                        'offer_activated_at' => $dbUser['offer_activated_at'] ?? '',
                        'offer_expires_at'   => $dbUser['offer_expires_at'] ?? '',
                        'joined'             => $dbUser['joined'] ?? date('F Y')
                    ];
                    $_SESSION['user'] = $sessionUser;
                    logUserActivity('auth', 'login_success', 'User logged into dashboard', 'Role: ' . $dbRole . ' | Company: ' . ($sessionUser['company'] ?? ''), $sessionUser, (string)$sessionUser['id']);
                    return ['success' => true, 'user' => $sessionUser];
                }
            }
        } catch (Throwable $e) {
            error_log("MySQL user login check failed: " . $e->getMessage());
        }
    }

    // 2. FALLBACK TO LOCAL JSON USERS
    $users = getUsers();
    foreach ($users as $user) {
        $emailMatch = strtolower($user['email'] ?? '') === $cleanInput;
        if (strtolower($user['email'] ?? '') === JMH_ADMIN_EMAIL) {
            continue;
        }
        $userDigits = preg_replace('/[^0-9]/', '', $user['phone'] ?? '');
        $phoneMatch = !empty($cleanDigits) && ($userDigits === $cleanDigits);

        $passMatch = verifyPasswordString($password, (string)($user['password_hash'] ?? ''), false)
                  || verifyPasswordString($password, (string)($user['password'] ?? ''), true);

        if (($emailMatch || $phoneMatch) && $passMatch) {
            if (array_key_exists('is_verified', $user) && !$user['is_verified']) {
                return ['success' => false, 'requires_otp' => !empty(getPendingSellerRegistration()), 'message' => 'Please complete email OTP verification before logging in.'];
            }
            if (($user['role'] ?? '') === 'admin') {
                $user['role'] = 'seller';
            }
            $_SESSION['user'] = $user;
            logUserActivity('auth', 'login_success', 'User logged into dashboard', 'Role: ' . ($user['role'] ?? 'seller') . ' | Company: ' . ($user['company'] ?? ''), $user, (string)($user['id'] ?? $user['user_id'] ?? ''));
            return ['success' => true, 'user' => $user];
        }
    }

    logUserActivity('auth', 'login_failed', 'Failed user login attempt', 'Attempted: ' . $cleanInput, [
        'id' => 'guest', 'name' => $cleanInput ?: 'Unknown', 'email' => filter_var($cleanInput, FILTER_VALIDATE_EMAIL) ? $cleanInput : '', 'role' => 'visitor'
    ]);
    return ['success' => false, 'message' => 'Invalid email/phone or password. Please try again.'];
}

/**
 * Register user into MySQL database with dual storage in JSON archive
 */
function registerUser($name, $company, $email, $phone, $role = 'seller', $city = '', $password = '', $gst = '', $country = 'India', $state = '', bool $notifyAdmin = true, array $offerMeta = []) {
    $cleanEmail = trim(strtolower($email));
    if ($cleanEmail === JMH_ADMIN_EMAIL) {
        return ['success' => false, 'message' => 'This email address is reserved for system administration.'];
    }
    $userId = jmhUniqueId('usr');
    $joined = date('F Y');
    $userRole = in_array(strtolower($role), ['buyer', 'seller', 'oem', 'dealer']) ? strtolower($role) : 'seller';
    $passwordHash = password_hash($password, PASSWORD_BCRYPT);
    $cleanCity = trim((string)($city ?: ($state ?: $country)));
    $locationDisplay = trim($cleanCity ? ($state ? "$cleanCity, $state" : $cleanCity) : ($state ?: $country));
    $offerAck = !empty($offerMeta['offer_acknowledged']) ? 1 : 0;
    $offerActivatedAt = !empty($offerMeta['offer_activated_at']) ? date('Y-m-d H:i:s', strtotime((string)$offerMeta['offer_activated_at'])) : ($offerAck ? date('Y-m-d H:i:s') : null);
    $offerExpiresAt = $offerActivatedAt ? date('Y-m-d H:i:s', strtotime('+3 months', strtotime($offerActivatedAt))) : null;

    // 1. CHECK AND INSERT INTO MYSQL DATABASE WITH ALIGNED COLUMNS
    $pdo = getDbConnection();
    if ($pdo) {
        try {
            // Check if email already registered
            $checkStmt = $pdo->prepare("SELECT `id` FROM `users` WHERE LOWER(`email`) = ? LIMIT 1");
            $checkStmt->execute([$cleanEmail]);
            if ($checkStmt->fetch()) {
                return ['success' => false, 'message' => 'An account with this email address already exists. Please login instead.'];
            }

            // Insert complete user registration details into MySQL (keeping both login password & bcrypt hash cleanly synced)
            $insertStmt = $pdo->prepare("
                INSERT INTO `users` (
                    `user_id`, `name`, `company`, `email`, `phone`, `role`,
                    `country`, `state`, `city`, `gst`, `password`, `password_hash`,
                    `plan`, `offer_acknowledged`, `offer_activated_at`, `offer_expires_at`,
                    `is_verified`, `email_verified_at`, `joined`
                ) VALUES (
                    ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?,
                    'free', ?, ?, ?,
                    1, NOW(), ?
                )
            ");
            $insertStmt->execute([
                $userId,
                trim($name),
                trim($company),
                $cleanEmail,
                trim($phone),
                $userRole,
                trim($country ?: 'India'),
                trim($state),
                $cleanCity,
                trim($gst),
                $password,
                $passwordHash,
                $offerAck,
                $offerActivatedAt,
                $offerExpiresAt,
                $joined
            ]);
        } catch (Throwable $e) {
            error_log("MySQL user registration insert failed: " . $e->getMessage());
        }
    }

    // 2. SAVE ATOMICALLY INTO JSON ARCHIVE (Concurrency-Safe)
    $newUser = [
        'id'                 => $userId,
        'user_id'            => $userId,
        'name'               => trim($name),
        'company'            => trim($company),
        'email'              => $cleanEmail,
        'phone'              => trim($phone),
        'role'               => $userRole,
        'country'            => trim($country),
        'state'              => trim($state),
        'city'               => trim($city ?: ($state ?: $country)),
        'gst'                => trim($gst),
        'password'           => $password,
        'password_hash'      => $passwordHash,
        'joined'             => $joined,
        'plan'               => 'free',
        'is_verified'        => true,
        'offer_acknowledged' => !empty($offerMeta['offer_acknowledged']),
        'offer_activated_at' => (string)($offerMeta['offer_activated_at'] ?? '')
    ];

    global $usersFile;
    $jsonRes = jmhMutateJsonFile($usersFile, static function ($users) use ($cleanEmail, $newUser) {
        if (!is_array($users)) $users = [];
        foreach ($users as $u) {
            if (strtolower((string)($u['email'] ?? '')) === $cleanEmail) {
                return ['__jmh_abort' => true, 'result' => ['duplicate' => true]];
            }
        }
        $users[] = $newUser;
        return $users;
    }, []);
    if (is_array($jsonRes) && !empty($jsonRes['duplicate'])) {
        return ['success' => false, 'message' => 'An account with this email address already exists. Please login instead.'];
    }

    if (!empty($offerMeta['offer_acknowledged']) && file_exists(__DIR__ . '/membership.php')) {
        require_once __DIR__ . '/membership.php';
        if (function_exists('activateHolidayFreeOfferSubscription')) {
            activateHolidayFreeOfferSubscription($userId, $offerMeta['offer_activated_at'] ?? null);
        }
    }

    $_SESSION['user'] = $newUser;
    if ($notifyAdmin) {
        logUserActivity('registration', 'account_registered', 'Registered new account: ' . $newUser['name'], 'Company: ' . $newUser['company'] . ' | Location: ' . $locationDisplay, $newUser, $userId);
        if (function_exists('notifyAdminNewAccount')) {
            notifyAdminNewAccount($newUser);
        }
    }
    return ['success' => true, 'user' => $newUser];
}

/**
 * Update user profile details
 */
function updateUserProfile($userId, $data) {
    $pdo = getDbConnection();
    if ($pdo) {
        try {
            $stmt = $pdo->prepare("
                UPDATE `users` 
                SET `name` = ?, `company` = ?, `phone` = ?, `city` = ?, `state` = ?, `country` = ?
                WHERE `user_id` = ? OR `id` = ?
            ");
            $stmt->execute([
                trim($data['name'] ?? ''),
                trim($data['company'] ?? ''),
                trim($data['phone'] ?? ''),
                trim($data['city'] ?? ''),
                trim($data['state'] ?? ''),
                trim($data['country'] ?? 'India'),
                $userId,
                $userId
            ]);
        } catch (Throwable $e) {
            error_log("Error updating user profile in DB: " . $e->getMessage());
        }
    }

    // Update JSON file
    $users = getUsers();
    $found = false;
    foreach ($users as &$u) {
        if (($u['id'] ?? '') === $userId || ($u['user_id'] ?? '') === $userId) {
            $u['name'] = trim($data['name'] ?? $u['name']);
            $u['company'] = trim($data['company'] ?? $u['company']);
            $u['phone'] = trim($data['phone'] ?? $u['phone']);
            $u['city'] = trim($data['city'] ?? $u['city']);
            $u['country'] = trim($data['country'] ?? ($u['country'] ?? 'India'));
            $u['state'] = trim($data['state'] ?? ($u['state'] ?? ''));
            $u['address'] = trim($data['address'] ?? ($u['address'] ?? ''));
            $u['website'] = trim($data['website'] ?? ($u['website'] ?? ''));
            $u['description'] = trim($data['description'] ?? ($u['description'] ?? ''));
            if (!empty($data['logo'])) {
                $u['logo'] = $data['logo'];
            }
            $_SESSION['user'] = $u;
            $found = true;
            break;
        }
    }
    if ($found) {
        saveUsers($users);
    }
    $actUser = $_SESSION['user'] ?? ['id' => $userId, 'name' => trim($data['name'] ?? 'User'), 'company' => trim($data['company'] ?? '')];
    logUserActivity('profile', 'profile_updated', 'Updated company profile details', 'Company: ' . trim($data['company'] ?? '') . ' | City: ' . trim($data['city'] ?? '') . ' | Phone: ' . trim($data['phone'] ?? ''), $actUser, (string)$userId);
    return ['success' => true, 'message' => 'Profile updated successfully!'];
}

/**
 * Change user password
 */
function changeUserPassword($userId, $oldPassword, $newPassword) {
    if (strlen($newPassword) < 6) {
        return ['success' => false, 'message' => 'New password must be at least 6 characters.'];
    }

    $users = getUsers();
    foreach ($users as &$u) {
        if (($u['id'] ?? '') === $userId || ($u['user_id'] ?? '') === $userId) {
            $isAdminRecord = (strtolower($u['email'] ?? '') === JMH_ADMIN_EMAIL);
            $oldValid = $isAdminRecord
                ? verifyAdminCredentials(JMH_ADMIN_EMAIL, $oldPassword)
                : (verifyPasswordString($oldPassword, (string)($u['password_hash'] ?? ''), false)
                    || verifyPasswordString($oldPassword, (string)($u['password'] ?? ''), true));
            if (!$oldValid) {
                return ['success' => false, 'message' => 'Current password entered is incorrect.'];
            }

            $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
            if ($isAdminRecord) {
                unset($u['password']);
            } else {
                $u['password'] = $newPassword;
            }
            $u['password_hash'] = $newHash;
            saveUsers($users);
            $_SESSION['user'] = $u;

            // Update MySQL (`password` & `password_hash` synced cleanly for registered member accounts)
            $pdo = getDbConnection();
            if ($pdo) {
                try {
                    $dbPassCol = $isAdminRecord ? $newHash : $newPassword;
                    $stmt = $pdo->prepare("UPDATE `users` SET `password` = ?, `password_hash` = ? WHERE `user_id` = ? OR `id` = ?");
                    $stmt->execute([$dbPassCol, $newHash, $userId, $userId]);
                } catch (Throwable $e) {}
            }

            logUserActivity('security', 'password_changed', 'Changed account password from dashboard', '', $u, (string)$userId);
            return ['success' => true, 'message' => 'Password updated successfully!'];
        }
    }
    return ['success' => false, 'message' => 'User account not found.'];
}

function logoutUser() {
    if (!empty($_SESSION['user']) && is_array($_SESSION['user'])) {
        $u = $_SESSION['user'];
        logUserActivity('auth', 'logout', 'User signed out', 'Role: ' . ($u['role'] ?? 'seller'), $u, (string)($u['id'] ?? $u['user_id'] ?? ''));
    }
    unset($_SESSION['user'], $_SESSION['admin_access'], $_SESSION['admin_authenticated'], $_SESSION['jmh_last_dash_visit']);
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/**
 * Pending OTP persistent store helper
 */
function getPendingOtpsFile(): string {
    return __DIR__ . '/../data/pending_otps.json';
}

function loadPendingOtps(): array {
    $file = getPendingOtpsFile();
    if (!file_exists($file)) return [];
    $data = json_decode(@file_get_contents($file), true);
    if (!is_array($data)) return [];
    $clean = [];
    $cutoff = time() - 3600;
    foreach ($data as $k => $v) {
        if (is_array($v) && !empty($v['email']) && intval($v['expires_at'] ?? 0) >= $cutoff) {
            $clean[strtolower((string)$k)] = $v;
        }
    }
    return $clean;
}

function savePendingOtps(array $otps): void {
    $file = getPendingOtpsFile();
    $cutoff = time() - 3600;
    $clean = [];
    foreach ($otps as $k => $v) {
        if (is_array($v) && !empty($v['email']) && intval($v['expires_at'] ?? 0) >= $cutoff) {
            $clean[strtolower((string)$k)] = $v;
        }
    }
    jmhAtomicWriteFile($file, json_encode((object)$clean, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function updatePendingOtpEntry(string $email, ?array $payload): void {
    $file = getPendingOtpsFile();
    $key = strtolower(trim($email));
    jmhMutateJsonFile($file, static function ($otps) use ($key, $payload) {
        if (!is_array($otps)) $otps = [];
        $cutoff = time() - 3600;
        $clean = [];
        foreach ($otps as $k => $v) {
            if (is_array($v) && !empty($v['email']) && intval($v['expires_at'] ?? 0) >= $cutoff) {
                $clean[strtolower((string)$k)] = $v;
            }
        }
        if ($payload === null) {
            unset($clean[$key]);
        } else {
            $clean[$key] = $payload;
        }
        return (object)$clean;
    }, []);
}

/**
 * Generate 6-digit Email OTP for seller registration verification (Email OTP only)
 */
function generateSellerRegistrationOtp(array $regData): array {
    $cleanEmail = strtolower(trim($regData['email'] ?? ''));
    if ($cleanEmail === JMH_ADMIN_EMAIL) {
        return ['success' => false, 'message' => 'This email address is reserved for system administration.'];
    }
    if (!filter_var($cleanEmail, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Invalid email address provided for verification.'];
    }

    $rawPhone = trim($regData['phone'] ?? '');
    $digitsPhone = preg_replace('/[^0-9]/', '', $rawPhone);
    if (strlen($digitsPhone) < 7) {
        return ['success' => false, 'message' => 'Please enter a valid mobile phone number.'];
    }

    // Check if email already registered (MySQL + JSON archive)
    $pdo = getDbConnection();
    if ($pdo) {
        try {
            $stmt = $pdo->prepare("SELECT `is_verified` FROM `users` WHERE LOWER(`email`) = ? LIMIT 1");
            $stmt->execute([$cleanEmail]);
            $row = $stmt->fetch();
            if ($row && (!isset($row['is_verified']) || (int)$row['is_verified'] === 1)) {
                return ['success' => false, 'message' => 'An account with this email address already exists. Please log in.'];
            }
        } catch (Throwable $e) {
            error_log("Email uniqueness DB check failed: " . $e->getMessage());
        }
    }

    $users = getUsers();
    foreach ($users as $u) {
        if (strtolower($u['email'] ?? '') === $cleanEmail && (!isset($u['is_verified']) || !empty($u['is_verified']))) {
            return ['success' => false, 'message' => 'An account with this email address already exists. Please log in.'];
        }
    }

    $emailOtp = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    $expiresAt = time() + (15 * 60); // 15 minutes validity
    $recipientName = trim($regData['name'] ?? 'Machinery Partner');

    $otpPayload = [
        'email'          => $cleanEmail,
        'phone'          => $rawPhone,
        'name'           => $recipientName,
        'company'        => trim($regData['company'] ?? ''),
        'email_otp'      => $emailOtp,
        'otp'            => $emailOtp,
        'email_verified' => false,
        'expires_at'     => $expiresAt,
        'created_at'     => time(),
        'last_sent_at'   => time(),
        'attempts'       => 0,
        'reg_data'       => $regData
    ];

    // Store in Session
    $_SESSION['pending_seller_otp'] = $otpPayload;
    $_SESSION['pending_otp_email'] = $cleanEmail;
    if (!headers_sent()) {
        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        setcookie('jmh_pending_email', $cleanEmail, [
            'expires'  => time() + 1800,
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    }

    // Store atomically in JSON for persistence across tab refreshes & concurrent signups
    updatePendingOtpEntry($cleanEmail, $otpPayload);

    // Send Email OTP only (no mobile SMS OTP)
    $mailRes = JmhMailer::sendOtpMail($cleanEmail, $recipientName, $emailOtp);
    if (empty($mailRes['sent'])) {
        cancelPendingSellerRegistration();
        logUserActivity('registration', 'otp_send_failed', 'Registration OTP email delivery failed', 'Email: ' . $cleanEmail . ' | Company: ' . trim($regData['company'] ?? ''), [
            'id' => 'pending', 'name' => $recipientName, 'company' => trim($regData['company'] ?? ''), 'email' => $cleanEmail, 'role' => 'seller'
        ]);
        return [
            'success' => false,
            'message' => "Unable to send verification email to {$cleanEmail}. Please verify your email address or try again."
        ];
    }

    logUserActivity('registration', 'otp_requested', 'Started registration & Email OTP sent', 'Company: ' . trim($regData['company'] ?? '') . ' | Phone: ' . $rawPhone . ' | City: ' . trim($regData['city'] ?? '') . ', ' . trim($regData['country'] ?? ''), [
        'id' => 'pending', 'name' => $recipientName, 'company' => trim($regData['company'] ?? ''), 'email' => $cleanEmail, 'role' => 'seller'
    ]);

    return [
        'success'    => true,
        'email'      => $cleanEmail,
        'phone'      => $rawPhone,
        'name'       => $recipientName,
        'expires_at' => $expiresAt,
        'mail_sent'  => true
    ];
}

/**
 * Resend Email OTP verification code with 60-second rate-limiting
 */
function resendSellerRegistrationOtp(): array {
    $pending = getPendingSellerRegistration();
    if (!$pending) {
        return ['success' => false, 'message' => 'No active pending registration found. Please register again.'];
    }

    $lastSent = intval($pending['last_sent_at'] ?? 0);
    $elapsed = time() - $lastSent;
    if ($elapsed < 60) {
        $remaining = 60 - $elapsed;
        return [
            'success'   => false,
            'throttled' => true,
            'remaining' => $remaining,
            'message'   => "Please wait {$remaining} seconds before requesting a new verification code."
        ];
    }

    $cleanEmail = $pending['email'];
    $recipientName = $pending['name'];

    $newEmailOtp = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    $expiresAt = time() + (15 * 60);

    $pending['email_otp'] = $newEmailOtp;
    $pending['otp'] = $newEmailOtp;
    $pending['email_verified'] = false;
    unset($pending['mobile_otp'], $pending['mobile_verified']);
    $pending['expires_at'] = $expiresAt;
    $pending['last_sent_at'] = time();
    $pending['attempts'] = 0; // reset attempts on fresh OTP

    $_SESSION['pending_seller_otp'] = $pending;
    $_SESSION['pending_otp_email'] = $cleanEmail;

    updatePendingOtpEntry($cleanEmail, $pending);

    $mailRes = JmhMailer::sendOtpMail($cleanEmail, $recipientName, $newEmailOtp);
    if (empty($mailRes['sent'])) {
        return [
            'success' => false,
            'message' => "Unable to resend verification email to {$cleanEmail}. Please try again shortly."
        ];
    }

    logUserActivity('registration', 'otp_resent', 'Resent registration Email OTP', 'Company: ' . trim($pending['company'] ?? ''), [
        'id' => 'pending', 'name' => $recipientName, 'company' => trim($pending['company'] ?? ''), 'email' => $cleanEmail, 'role' => 'seller'
    ]);

    return [
        'success'    => true,
        'message'    => 'A new 6-digit verification code has been dispatched to your email address.',
        'expires_at' => $expiresAt,
        'mail_sent'  => true
    ];
}

/**
 * Retrieve current pending seller registration from session or JSON
 */
function getPendingSellerRegistration(): ?array {
    if (!empty($_SESSION['pending_seller_otp'])) {
        return $_SESSION['pending_seller_otp'];
    }

    // Try email param from session or cookie
    $email = $_SESSION['pending_otp_email'] ?? $_COOKIE['jmh_pending_email'] ?? '';
    if (!empty($email)) {
        $clean = strtolower(trim($email));
        $otps = loadPendingOtps();
        if (isset($otps[$clean])) {
            $_SESSION['pending_seller_otp'] = $otps[$clean];
            return $otps[$clean];
        }
    }

    return null;
}

/**
 * Cancel/clear pending registration
 */
function cancelPendingSellerRegistration(): void {
    $clean = $_SESSION['pending_seller_otp']['email'] ?? $_SESSION['pending_otp_email'] ?? '';
    if (!empty($clean)) {
        updatePendingOtpEntry($clean, null);
    }
    if (!headers_sent() && isset($_COOKIE['jmh_pending_email'])) {
        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        setcookie('jmh_pending_email', '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    }
    unset($_SESSION['pending_seller_otp'], $_SESSION['pending_otp_email']);
}

/**
 * Verify entered Email 6-digit OTP and complete account activation.
 * Never activates or logs in unless the exact Email OTP is entered correctly.
 */
function verifySellerRegistrationOtp(string $enteredEmailOtp): array {
    $pending = getPendingSellerRegistration();
    if (!$pending) {
        return [
            'success' => false,
            'message' => 'No active registration session found. Please fill out the registration form again.'
        ];
    }

    $cleanEmailOtp = preg_replace('/[^0-9]/', '', trim($enteredEmailOtp));
    if (strlen($cleanEmailOtp) !== 6) {
        return [
            'success' => false,
            'message' => 'Please enter the complete 6-digit Email verification code.'
        ];
    }

    $expectedEmailOtp = preg_replace('/[^0-9]/', '', (string)($pending['email_otp'] ?? $pending['otp'] ?? ''));

    // Check expiration
    if (time() > intval($pending['expires_at'] ?? 0) || strlen($expectedEmailOtp) !== 6) {
        return [
            'success' => false,
            'expired' => true,
            'message' => 'Your Email OTP has expired. Please click "Resend Email OTP" to receive a fresh code.'
        ];
    }

    // Check attempts limit (max 5)
    $attempts = intval($pending['attempts'] ?? 0);
    if ($attempts >= 5) {
        return [
            'success' => false,
            'locked'  => true,
            'message' => 'Maximum verification attempts exceeded. Please click "Resend Email OTP" for a new code.'
        ];
    }

    if (!hash_equals($expectedEmailOtp, $cleanEmailOtp)) {
        $attempts++;
        $pending['attempts'] = $attempts;
        $_SESSION['pending_seller_otp'] = $pending;
        updatePendingOtpEntry((string)$pending['email'], $pending);

        $left = max(0, 5 - $attempts);
        logUserActivity('registration', 'otp_failed', 'Entered invalid registration Email OTP', "Attempts remaining: {$left}", [
            'id' => 'pending', 'name' => $pending['name'] ?? 'Pending User', 'company' => $pending['company'] ?? '', 'email' => $pending['email'] ?? '', 'role' => 'seller'
        ]);
        $msg = $left > 0
            ? "Incorrect Email OTP. Please check your inbox or spam folder ({$left} attempts remaining)."
            : 'Incorrect Email OTP. Maximum attempts reached—please click "Resend Email OTP" for a new code.';

        return [
            'success'       => false,
            'locked'        => ($left <= 0),
            'attempts_left' => $left,
            'message'       => $msg
        ];
    }

    // EMAIL OTP VERIFIED! COMPLETE REGISTRATION AND OPEN DASHBOARD
    $d = $pending['reg_data'];
    $name = $d['name'] ?? '';
    $company = $d['company'] ?? '';
    $email = $d['email'] ?? '';
    $phone = $d['phone'] ?? '';
    $role = 'seller';
    $country = $d['country'] ?? 'India';
    $state = $d['state'] ?? '';
    $city = $d['city'] ?? '';
    $password = $d['password'] ?? '';
    $gst = $d['gst'] ?? '';
    $finalCity = $city ?: ($state ?: $country);
    $offerMeta = [
        'offer_acknowledged' => !empty($d['offer_acknowledged']),
        'offer_activated_at' => !empty($d['offer_activated_at']) ? (string)$d['offer_activated_at'] : date('Y-m-d H:i:s')
    ];

    $regRes = registerUser($name, $company, $email, $phone, $role, $finalCity, $password, $gst, $country, $state, false, $offerMeta);

    if (!$regRes['success']) {
        return $regRes;
    }

    $user = $regRes['user'];
    $user['is_verified'] = true;
    $user['email_verified_at'] = date('Y-m-d H:i:s');
    $_SESSION['user'] = $user;

    // Update verified status in users.json
    $users = getUsers();
    foreach ($users as &$u) {
        if (strtolower($u['email'] ?? '') === strtolower($email)) {
            $u['is_verified'] = true;
            $u['email_verified_at'] = date('Y-m-d H:i:s');
            break;
        }
    }
    saveUsers($users);

    // Update in MySQL DB if connected
    $pdo = getDbConnection();
    if ($pdo) {
        try {
            $ackFlag = !empty($d['offer_acknowledged']) ? 1 : 0;
            $actTime = !empty($d['offer_activated_at']) ? date('Y-m-d H:i:s', strtotime((string)$d['offer_activated_at'])) : date('Y-m-d H:i:s');
            $expTime = date('Y-m-d H:i:s', strtotime('+3 months', strtotime($actTime)));
            $stmt = $pdo->prepare("UPDATE `users` SET `is_verified` = 1, `email_verified_at` = NOW(), `offer_acknowledged` = ?, `offer_activated_at` = ?, `offer_expires_at` = ? WHERE LOWER(`email`) = ?");
            $stmt->execute([$ackFlag, $actTime, $expTime, strtolower($email)]);
        } catch (Throwable $e) {}
    }

    // Clear pending OTP state
    cancelPendingSellerRegistration();

    // Record registration activity and notify admin (in-app notification feed + email alert)
    logUserActivity(
        'registration',
        'account_registered',
        'Verified Email OTP & registered new account: ' . ($user['name'] ?? ''),
        'Company: ' . ($user['company'] ?? '') . ' | Phone: ' . ($user['phone'] ?? '') . ' | Location: ' . ($user['city'] ?? '') . ', ' . ($user['country'] ?? ''),
        $user,
        (string)($user['user_id'] ?? $user['id'] ?? '')
    );
    notifyAdminNewAccount($user);

    return [
        'success' => true,
        'user'    => $user,
        'message' => 'Email verified successfully! Opening your Joule Machine Hub Dashboard.'
    ];
}
