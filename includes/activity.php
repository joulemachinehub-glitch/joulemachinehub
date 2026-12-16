<?php
// Joule Machine Hub - User & System Activity Monitoring Store
require_once __DIR__ . '/db.php';

/**
 * Return path to local JSON activity log archive.
 */
function getUserActivitiesFile(): string {
    return __DIR__ . '/../data/user_activities.json';
}

/**
 * Resolve best-effort client IP address behind proxies/Cloudflare/Hostinger.
 */
function getActivityClientIp(): string {
    foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $key) {
        if (!empty($_SERVER[$key])) {
            $raw = trim((string)$_SERVER[$key]);
            if (str_contains($raw, ',')) {
                $raw = trim(explode(',', $raw)[0]);
            }
            if ($raw !== '') {
                return substr($raw, 0, 64);
            }
        }
    }
    return 'Unknown';
}

/**
 * Record any user activity into both MySQL (`user_activity_logs`) and `data/user_activities.json`.
 *
 * @param string     $category     High-level category: registration|auth|dashboard|product|profile|security|billing|lead|admin
 * @param string     $action       Machine-readable action key
 * @param string     $title        Short human-readable headline
 * @param string     $details      Contextual details (e.g. changed fields, location, product title)
 * @param array|null $userOverride Explicit user array when session user isn't active yet/anymore
 * @param string     $targetRef    Optional reference ID (product_ref, lead_ref, invoice_id, user_id)
 * @return array Recorded activity entry
 */
function logUserActivity(
    string $category,
    string $action,
    string $title,
    string $details = '',
    ?array $userOverride = null,
    string $targetRef = ''
): array {
    $sessionUser = (isset($_SESSION['user']) && is_array($_SESSION['user'])) ? $_SESSION['user'] : [];
    $u = $userOverride !== null ? $userOverride : $sessionUser;

    $userId = trim((string)($u['user_id'] ?? $u['id'] ?? ''));
    $userName = trim((string)($u['name'] ?? ''));
    $userCompany = trim((string)($u['company'] ?? $u['seller_company'] ?? ''));
    $userEmail = strtolower(trim((string)($u['email'] ?? '')));
    $userRole = strtolower(trim((string)($u['role'] ?? ($userEmail !== '' ? 'seller' : 'visitor'))));

    if ($userId === '' && $userEmail === '') {
        $userId = 'guest';
    }
    if ($userName === '' && $userEmail !== '') {
        $userName = $userEmail;
    } elseif ($userName === '') {
        $userName = 'Guest Visitor';
    }

    $activityId = 'act-' . date('YmdHis') . '-' . substr(md5(uniqid((string)mt_rand(), true)), 0, 6);
    $pageUrl = substr((string)($_SERVER['REQUEST_URI'] ?? ($_SERVER['PHP_SELF'] ?? '')), 0, 255);
    $ip = getActivityClientIp();
    $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    $createdAt = date('Y-m-d H:i:s T');

    $record = [
        'activity_id'  => $activityId,
        'user_id'      => $userId,
        'user_name'    => $userName,
        'user_company' => $userCompany,
        'user_email'   => $userEmail,
        'user_role'    => $userRole,
        'category'     => strtolower(trim($category)),
        'action'       => strtolower(trim($action)),
        'title'        => substr(trim($title), 0, 255),
        'details'      => trim($details),
        'target_ref'   => substr(trim($targetRef), 0, 100),
        'page_url'     => $pageUrl,
        'ip_address'   => $ip,
        'user_agent'   => $ua,
        'created_at'   => $createdAt,
        'ts'           => time()
    ];

    $pdo = getDbConnection();
    if ($pdo) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO `user_activity_logs` (
                    `activity_id`, `user_id`, `user_name`, `user_company`, `user_email`,
                    `user_role`, `category`, `action`, `title`, `details`,
                    `target_ref`, `page_url`, `ip_address`, `user_agent`
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $record['activity_id'],
                $record['user_id'],
                $record['user_name'],
                $record['user_company'],
                $record['user_email'],
                $record['user_role'],
                $record['category'],
                $record['action'],
                $record['title'],
                $record['details'],
                $record['target_ref'],
                $record['page_url'],
                $record['ip_address'],
                $record['user_agent']
            ]);
        } catch (Throwable $e) {
            error_log("User activity DB insert failed: " . $e->getMessage());
        }
    }

    $file = getUserActivitiesFile();
    $dir = dirname($file);
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }

    $existing = [];
    if (file_exists($file)) {
        $decoded = json_decode(@file_get_contents($file), true);
        if (is_array($decoded)) {
            $existing = $decoded;
        }
    }

    array_unshift($existing, $record);
    if (count($existing) > 1000) {
        $existing = array_slice($existing, 0, 1000);
    }
    @file_put_contents($file, json_encode($existing, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

    // Mirror meaningful non-admin user actions into Admin Dashboard Notifications Feed
    $skipNotificationActions = [
        'page_visit',
        'account_registered',
        'machine_submitted',
        'machine_edited',
        'machine_resubmitted',
        'admin_login_success',
        'admin_login_failed',
        'admin_reset_otp_sent',
        'admin_password_reset',
        'admin_machine_added',
        'listing_approved',
        'listing_rejected'
    ];
    if (
        $record['user_role'] !== 'admin'
        && $record['category'] !== 'admin'
        && !in_array($record['action'], $skipNotificationActions, true)
    ) {
        if (!function_exists('addAdminNotification') && file_exists(__DIR__ . '/notifications.php')) {
            require_once __DIR__ . '/notifications.php';
        }
        if (function_exists('addAdminNotification')) {
            $actorLabel = $record['user_name'];
            if ($record['user_company'] !== '') {
                $actorLabel .= ' (' . $record['user_company'] . ')';
            }
            $notifMsg = trim($actorLabel . ($record['details'] !== '' ? ' — ' . $record['details'] : ''));
            $notifUrl = '/admin?tab=activity';
            if ($record['category'] === 'product') {
                $notifUrl = '/admin?tab=approvals';
            } elseif ($record['category'] === 'lead' && $record['action'] === 'product_enquiry_submitted') {
                $notifUrl = '/admin?tab=leads';
            }
            addAdminNotification(
                'user_' . ($record['action'] !== '' ? $record['action'] : $record['category']),
                $record['title'] !== '' ? $record['title'] : 'User Activity Alert',
                $notifMsg,
                [
                    'activity_id' => $record['activity_id'],
                    'user_email'  => $record['user_email'],
                    'user_name'   => $record['user_name'],
                    'category'    => $record['category'],
                    'action'      => $record['action'],
                    'target_ref'  => $record['target_ref']
                ],
                $notifUrl
            );
        }
    }

    return $record;
}

/**
 * Track authenticated dashboard page navigation without spamming rapid refreshes.
 */
function logDashboardPageVisitIfNeeded(array $user, string $scriptName): void {
    // Only record non-POST GET views for non-admin users (or admins viewing seller dashboard)
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        return;
    }

    $script = basename($scriptName);
    $pageLabels = [
        'index.php'           => 'Viewed Dashboard Overview',
        'add-machine.php'     => 'Opened Add Machine Form',
        'my-machines.php'     => 'Viewed My Uploaded Machines',
        'edit-machine.php'    => 'Opened Edit Machine Page',
        'enquiries.php'       => 'Viewed Buyer Enquiries',
        'membership.php'      => 'Viewed Membership & Plans',
        'checkout.php'        => 'Opened Plan Checkout Page',
        'payments.php'        => 'Viewed Payment History',
        'invoices.php'        => 'Viewed Tax Invoice',
        'profile.php'         => 'Opened Company Profile',
        'change-password.php' => 'Opened Change Password Page'
    ];
    $label = $pageLabels[$script] ?? ('Visited Dashboard Page: ' . $script);

    $now = time();
    $lastTrack = $_SESSION['jmh_last_dash_visit'] ?? [];
    $lastScript = (string)($lastTrack['script'] ?? '');
    $lastTime = intval($lastTrack['time'] ?? 0);
    if ($lastScript === $script && ($now - $lastTime) < 90) {
        return;
    }

    $_SESSION['jmh_last_dash_visit'] = ['script' => $script, 'time' => $now];
    $details = !empty($_SERVER['QUERY_STRING']) ? ('Query: ' . $_SERVER['QUERY_STRING']) : '';
    logUserActivity('dashboard', 'page_visit', $label, $details, $user, $script);
}

/**
 * Fetch user activities ordered newest first (merged from JSON + MySQL).
 */
function getUserActivities(int $limit = 500, ?string $userQuery = null, ?string $categoryFilter = null): array {
    $byId = [];

    $file = getUserActivitiesFile();
    if (file_exists($file)) {
        $decoded = json_decode(@file_get_contents($file), true);
        if (is_array($decoded)) {
            foreach ($decoded as $row) {
                $aid = (string)($row['activity_id'] ?? '');
                if ($aid !== '') {
                    $byId[$aid] = $row;
                }
            }
        }
    }

    $pdo = getDbConnection();
    if ($pdo) {
        try {
            $stmt = $pdo->query("SELECT * FROM `user_activity_logs` ORDER BY `id` DESC LIMIT 1000");
            $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            foreach ($rows as $row) {
                $aid = (string)($row['activity_id'] ?? '');
                if ($aid !== '' && !isset($byId[$aid])) {
                    $created = (string)($row['created_at'] ?? '');
                    $byId[$aid] = [
                        'activity_id'  => $aid,
                        'user_id'      => $row['user_id'] ?? '',
                        'user_name'    => $row['user_name'] ?? '',
                        'user_company' => $row['user_company'] ?? '',
                        'user_email'   => $row['user_email'] ?? '',
                        'user_role'    => $row['user_role'] ?? 'seller',
                        'category'     => $row['category'] ?? 'dashboard',
                        'action'       => $row['action'] ?? '',
                        'title'        => $row['title'] ?? '',
                        'details'      => $row['details'] ?? '',
                        'target_ref'   => $row['target_ref'] ?? '',
                        'page_url'     => $row['page_url'] ?? '',
                        'ip_address'   => $row['ip_address'] ?? '',
                        'user_agent'   => $row['user_agent'] ?? '',
                        'created_at'   => $created,
                        'ts'           => $created !== '' ? (strtotime($created) ?: 0) : 0
                    ];
                }
            }
        } catch (Throwable $e) {
            error_log("User activity DB query failed: " . $e->getMessage());
        }
    }

    $list = array_values($byId);
    usort($list, function ($a, $b) {
        $tsA = intval($a['ts'] ?? (strtotime((string)($a['created_at'] ?? '')) ?: 0));
        $tsB = intval($b['ts'] ?? (strtotime((string)($b['created_at'] ?? '')) ?: 0));
        if ($tsA !== $tsB) {
            return $tsB <=> $tsA;
        }
        return strcmp((string)($b['activity_id'] ?? ''), (string)($a['activity_id'] ?? ''));
    });

    if ($userQuery !== null && trim($userQuery) !== '') {
        $needle = strtolower(trim($userQuery));
        $list = array_values(array_filter($list, function ($item) use ($needle) {
            $haystack = strtolower(
                ($item['user_id'] ?? '') . ' ' .
                ($item['user_email'] ?? '') . ' ' .
                ($item['user_name'] ?? '') . ' ' .
                ($item['user_company'] ?? '')
            );
            return str_contains($haystack, $needle);
        }));
    }

    if ($categoryFilter !== null && trim($categoryFilter) !== '' && strtolower($categoryFilter) !== 'all') {
        $cat = strtolower(trim($categoryFilter));
        $list = array_values(array_filter($list, function ($item) use ($cat) {
            return strtolower((string)($item['category'] ?? '')) === $cat;
        }));
    }

    if ($limit > 0 && count($list) > $limit) {
        $list = array_slice($list, 0, $limit);
    }

    return $list;
}

/**
 * Build per-user activity counts and latest activity metadata keyed by user_id and lowercase email.
 */
function getUserActivitySummaryMap(): array {
    $activities = getUserActivities(1000);
    $summary = [];

    foreach ($activities as $act) {
        $keys = array_unique(array_filter([
            trim((string)($act['user_id'] ?? '')),
            strtolower(trim((string)($act['user_email'] ?? '')))
        ]));

        foreach ($keys as $k) {
            if ($k === 'guest' || $k === '') {
                continue;
            }
            if (!isset($summary[$k])) {
                $summary[$k] = [
                    'count'         => 0,
                    'last_active'   => $act['created_at'] ?? '',
                    'last_action'   => $act['title'] ?? '',
                    'last_category' => $act['category'] ?? '',
                    'last_ip'       => $act['ip_address'] ?? '',
                    'login_count'   => 0,
                    'product_count' => 0
                ];
            }
            $summary[$k]['count']++;
            if (($act['action'] ?? '') === 'login_success') {
                $summary[$k]['login_count']++;
            }
            if (($act['category'] ?? '') === 'product') {
                $summary[$k]['product_count']++;
            }
        }
    }

    return $summary;
}
