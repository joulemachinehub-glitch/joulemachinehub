<?php
// Joule Machine Hub - Footer Newsletter & Machinery Alerts Subscription Endpoint
if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
    header('X-Robots-Tag: noindex, nofollow');
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../includes/notifications.php';
require_once __DIR__ . '/../includes/activity.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    if (!headers_sent()) {
        http_response_code(405);
    }
    echo json_encode(['success' => false, 'error' => 'Method Not Allowed']);
    exit;
}

$input = $_POST;
if (empty($input)) {
    $rawInput = file_get_contents('php://input');
    if (!empty($rawInput)) {
        $decoded = json_decode($rawInput, true);
        if (is_array($decoded)) {
            $input = $decoded;
        }
    }
}

$rawEmail = trim((string)($input['email'] ?? ''));
$email = strtolower($rawEmail);

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    if (!headers_sent()) {
        http_response_code(422);
    }
    echo json_encode([
        'success' => false,
        'error' => 'Please enter a valid email address.'
    ]);
    exit;
}

if (strlen($email) > 150) {
    if (!headers_sent()) {
        http_response_code(422);
    }
    echo json_encode([
        'success' => false,
        'error' => 'Email address is too long.'
    ]);
    exit;
}

$sourcePage = trim((string)($input['source_page'] ?? ($_SERVER['HTTP_REFERER'] ?? '/')));
if ($sourcePage === '') {
    $sourcePage = '/';
}
$sourcePage = substr($sourcePage, 0, 255);
$clientIp = substr(trim((string)($_SERVER['REMOTE_ADDR'] ?? 'Unknown')), 0, 64);
$userAgent = substr(trim((string)($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown')), 0, 255);
$timestamp = date('Y-m-d H:i:s T');

$dataDir = __DIR__ . '/../data';
$subscribersFile = $dataDir . '/subscribers.json';
if (!is_dir($dataDir)) {
    @mkdir($dataDir, 0755, true);
}

$alreadySubscribed = false;
$subRef = jmhUniqueId('sub');

$pdo = getDbConnection();
if ($pdo) {
    try {
        $chkStmt = $pdo->prepare("SELECT `sub_ref` FROM `subscribers` WHERE LOWER(`email`) = ? LIMIT 1");
        $chkStmt->execute([$email]);
        $existingRef = $chkStmt->fetchColumn();
        if ($existingRef) {
            $alreadySubscribed = true;
            $subRef = (string)$existingRef;
        }
    } catch (Throwable $e) {
        error_log("Subscriber DB lookup error: " . $e->getMessage());
    }
}

$savedRecord = null;
jmhMutateJsonFile($subscribersFile, static function ($existingList) use ($email, $sourcePage, $clientIp, $userAgent, $timestamp, &$alreadySubscribed, &$subRef, &$savedRecord) {
    if (!is_array($existingList)) {
        $existingList = [];
    }
    foreach ($existingList as $row) {
        if (strtolower(trim((string)($row['email'] ?? ''))) === $email) {
            $alreadySubscribed = true;
            if (!empty($row['sub_ref'])) {
                $subRef = (string)$row['sub_ref'];
            }
            return ['__jmh_abort' => true, 'result' => false];
        }
    }
    if ($alreadySubscribed) {
        return ['__jmh_abort' => true, 'result' => false];
    }

    $savedRecord = [
        'sub_ref'     => $subRef,
        'email'       => $email,
        'source_page' => $sourcePage,
        'status'      => 'active',
        'ip_address'  => $clientIp,
        'user_agent'  => $userAgent,
        'created_at'  => $timestamp
    ];
    array_unshift($existingList, $savedRecord);
    if (count($existingList) > 2000) {
        $existingList = array_slice($existingList, 0, 2000);
    }
    return $existingList;
}, []);

if ($alreadySubscribed) {
    echo json_encode([
        'success' => true,
        'already_subscribed' => true,
        'sub_ref' => $subRef,
        'message' => 'This email is already subscribed to Joule Machine Hub updates.'
    ]);
    exit;
}

$dbSaved = false;
if ($pdo) {
    try {
        $insStmt = $pdo->prepare("
            INSERT INTO `subscribers` (
                `sub_ref`, `email`, `source_page`, `status`, `ip_address`, `user_agent`
            ) VALUES (?, ?, ?, 'active', ?, ?)
            ON DUPLICATE KEY UPDATE
                `source_page` = VALUES(`source_page`),
                `status` = 'active'
        ");
        $insStmt->execute([
            $subRef,
            $email,
            $sourcePage,
            $clientIp,
            $userAgent
        ]);
        $dbSaved = true;
    } catch (Throwable $e) {
        error_log("Failed to insert subscriber into MySQL database: " . $e->getMessage());
    }
}

addAdminNotification(
    'new_subscriber',
    "New Footer Subscriber: {$email}",
    "A visitor subscribed from {$sourcePage} (Ref: {$subRef}). Notification dispatched to joulemachinehub@gmail.com.",
    [
        'sub_ref'     => $subRef,
        'email'       => $email,
        'source_page' => $sourcePage,
        'ip_address'  => $clientIp
    ],
    '/admin?tab=leads#subscribers'
);

if (function_exists('logUserActivity')) {
    logUserActivity(
        'lead',
        'footer_subscribed',
        "Footer newsletter subscribed: {$email}",
        "Page: {$sourcePage} | Ref: {$subRef}",
        [
            'id'      => 'sub-' . $subRef,
            'name'    => 'Newsletter Subscriber',
            'company' => 'Website Visitor',
            'email'   => $email,
            'role'    => 'visitor'
        ],
        $subRef
    );
}

$adminMailResults = JmhMailer::sendSubscribeAdminNotification([
    'sub_ref'       => $subRef,
    'email'         => $email,
    'source_page'   => $sourcePage,
    'ip_address'    => $clientIp,
    'subscribed_at' => $timestamp
]);

$subscriberMailResult = JmhMailer::sendSubscriberConfirmationMail($email);

$anyMailSent = !empty($subscriberMailResult['sent']);
foreach ($adminMailResults as $r) {
    if (!empty($r['sent'])) {
        $anyMailSent = true;
        break;
    }
}

echo json_encode([
    'success'                => true,
    'already_subscribed'     => false,
    'message'                => 'Thank you for subscribing! Alerts & updates come from joulemachinehub@gmail.com.',
    'sub_ref'                => $subRef,
    'db_saved'               => $dbSaved,
    'mail_sent'              => $anyMailSent,
    'admin_mail_results'     => $adminMailResults,
    'subscriber_mail_result' => $subscriberMailResult
]);
