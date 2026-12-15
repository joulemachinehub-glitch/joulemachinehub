<?php
// Joule Machine Hub - Form Lead Processing & MySQL Database Storage
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../includes/activity.php';
require_once __DIR__ . '/../data/machines.php';

// Allow POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method Not Allowed']);
    exit;
}

$notificationEmails = JmhMailer::RECIPIENTS;
$adminEmailList = implode(', ', $notificationEmails);
$adminEmail = JmhMailer::RECIPIENTS[0];
$timestamp = date('Y-m-d H:i:s T');
$clientIp = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

// Extract data from POST or JSON input
$input = $_POST;
if (empty($input)) {
    $rawInput = file_get_contents('php://input');
    if (!empty($rawInput)) {
        $input = json_decode($rawInput, true) ?? [];
    }
}

$formType = trim($input['form_type'] ?? 'inquiry');
$leadRef = uniqid('lead_' . date('Ymd_'));

// Initialize normalized database fields
$subject = '';
$leadData = [];
$summaryText = '';

$dbMachineTitle = null;
$dbMachineId = null;
$dbMachinePrice = null;
$dbSellerName = null;
$dbName = null;
$dbCompany = null;
$dbPhone = null;
$dbEmail = null;
$dbCity = null;
$dbBudget = null;
$dbTimeline = null;
$dbNote = null;
$dbCategory = null;
$dbBrand = null;
$dbYear = null;
$dbCondition = null;

function validateLeadRequirements(array $requiredFields, string $emailValue = ''): void {
    foreach ($requiredFields as $label => $value) {
        if (trim((string)$value) === '') {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => $label . ' is required.']);
            exit;
        }
    }
    if ($emailValue !== '' && !filter_var($emailValue, FILTER_VALIDATE_EMAIL)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'Please enter a valid email address.']);
        exit;
    }
}

if ($formType === 'inquiry') {
    $dbMachineId = trim($input['machine_id'] ?? '');
    $dbMachineTitle = trim($input['machine_title'] ?? '');
    $dbMachineBrand = trim($input['machine_brand'] ?? '');
    $dbMachineModel = trim($input['machine_model'] ?? '');
    $dbMachineCategory = trim($input['machine_category'] ?? '');
    $dbMachineYear = trim($input['machine_year'] ?? '');
    $dbMachineLocation = trim($input['machine_location'] ?? '');
    $dbMachineUrl = trim($input['machine_url'] ?? '');
    $dbMachinePrice = trim($input['machine_price'] ?? 'N/A');
    $dbSellerName = trim($input['seller_name'] ?? 'N/A');

    // Resolve and enrich exact product details from catalog when available
    $matchedMachine = null;
    if (function_exists('findMachineBySlugOrId')) {
        if ($dbMachineId !== '') {
            $matchedMachine = findMachineBySlugOrId($dbMachineId);
        }
        if (!$matchedMachine && $dbMachineUrl !== '') {
            $urlPath = parse_url($dbMachineUrl, PHP_URL_PATH) ?: '';
            $matchedMachine = findMachineBySlugOrId($urlPath);
        }
        if (!$matchedMachine && $dbMachineTitle !== '' && !empty($machines)) {
            foreach ($machines as $mItem) {
                if (strcasecmp(trim((string)($mItem['title'] ?? '')), $dbMachineTitle) === 0) {
                    $matchedMachine = $mItem;
                    break;
                }
            }
        }
    }

    if ($matchedMachine) {
        $dbMachineId = (string)($matchedMachine['id'] ?? $dbMachineId);
        $dbMachineTitle = trim((string)($matchedMachine['title'] ?? $dbMachineTitle));
        if ($dbMachineBrand === '') $dbMachineBrand = trim((string)($matchedMachine['brand'] ?? ''));
        if ($dbMachineModel === '') $dbMachineModel = trim((string)($matchedMachine['model'] ?? ''));
        if ($dbMachineCategory === '') $dbMachineCategory = trim((string)($matchedMachine['category'] ?? ''));
        if ($dbMachineYear === '') $dbMachineYear = trim((string)($matchedMachine['year'] ?? ''));
        if ($dbMachineLocation === '') {
            $dbMachineLocation = trim(implode(', ', array_filter([
                trim((string)($matchedMachine['city'] ?? '')),
                trim((string)($matchedMachine['country'] ?? ''))
            ])));
        }
        if ($dbMachineUrl === '' && function_exists('getMachineUrl')) {
            $dbMachineUrl = 'https://joulemachinehub.com/' . ltrim(getMachineUrl($matchedMachine), '/');
        }
        if ($dbMachinePrice === '' || $dbMachinePrice === 'N/A') {
            $dbMachinePrice = trim((string)($matchedMachine['price_display'] ?? 'Price on Request'));
        }
        if ($dbSellerName === '' || $dbSellerName === 'N/A') {
            $dbSellerName = trim((string)($matchedMachine['seller']['name'] ?? 'Technical Procurement Desk'));
        }
    }

    if ($dbMachineTitle === '' || in_array(strtolower($dbMachineTitle), ['direct plant machinery inquiry', 'industrial machine'], true)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'Please click Enquire Now on a specific product listing before submitting an enquiry.']);
        exit;
    }

    $dbCategory = $dbMachineCategory !== '' ? $dbMachineCategory : null;
    $dbBrand = $dbMachineBrand !== '' ? $dbMachineBrand : null;
    $dbYear = $dbMachineYear !== '' ? $dbMachineYear : null;
    $dbMachineId = $dbMachineId !== '' ? $dbMachineId : null;

    $dbName = trim($input['name'] ?? '');
    $dbCompany = trim($input['company_name'] ?? $input['company'] ?? '');
    $dbPhone = trim($input['phone'] ?? '');
    $dbEmail = trim($input['email'] ?? '');
    $dbCountry = trim($input['country'] ?? '');
    $dbState = trim($input['state'] ?? '');
    $dbCityOnly = trim($input['city'] ?? '');
    $dbCity = trim($dbCityOnly . ($dbState !== '' ? ', ' . $dbState : '') . ($dbCountry !== '' ? ', ' . $dbCountry : ''));
    $dbBudget = trim($input['budget'] ?? '');
    $dbTimeline = trim($input['timeline'] ?? '');
    $dbNote = trim($input['note'] ?? '');

    validateLeadRequirements([
        'Product Name' => $dbMachineTitle,
        'Full Name' => $dbName,
        'Company Name' => $dbCompany,
        'Email Address' => $dbEmail,
        'Mobile / Phone Number' => $dbPhone,
        'Country' => $dbCountry,
        'State / Province' => $dbState,
        'City' => $dbCityOnly,
        'Target Budget Offer' => $dbBudget,
        'Purchase Timeline' => $dbTimeline,
        'Note to Seller' => $dbNote
    ], $dbEmail);

    $subjectProduct = $dbMachineTitle;
    if ($dbMachineModel !== '' && stripos($subjectProduct, $dbMachineModel) === false) {
        $subjectProduct .= " ({$dbMachineModel})";
    }

    $subject = "Product Enquiry: {$subjectProduct} | {$dbName} ({$dbCompany})";
    $summaryText = "Product Enquiry for {$subjectProduct}";

    $leadData = [
        'Form Type' => 'Product Page Enquiry',
        'Clicked Product' => $dbMachineTitle,
        'Brand / Make' => $dbMachineBrand,
        'Model' => $dbMachineModel,
        'Category' => $dbMachineCategory,
        'Manufacturing Year' => $dbMachineYear,
        'Machine Location' => $dbMachineLocation,
        'Product URL' => $dbMachineUrl,
        'Listed Price' => $dbMachinePrice,
        'Original Seller' => $dbSellerName,
        'Person Name' => $dbName,
        'Company Name' => $dbCompany,
        'Buyer Email' => $dbEmail,
        'Buyer Mobile (WhatsApp)' => $dbPhone,
        'Country' => $dbCountry,
        'State / Province' => $dbState,
        'City' => $dbCityOnly,
        'Target Budget Offer' => $dbBudget,
        'Purchase Timeline' => $dbTimeline,
        'Buyer Note / Question' => $dbNote,
        'Submitted At' => $timestamp,
        'IP Address' => $clientIp
    ];

} elseif ($formType === 'post_machine') {
    $dbMachineTitle = trim($input['machine_name'] ?? '');
    $dbCategory = trim($input['category'] ?? '');
    $dbBrand = trim($input['brand'] ?? '');
    $dbYear = trim($input['year'] ?? '');
    $dbMachinePrice = trim($input['price'] ?? '');
    $dbCondition = trim($input['condition'] ?? '');
    $dbCompany = trim($input['company_name'] ?? '');
    $dbName = trim($input['contact_person'] ?? '');
    $dbPhone = trim($input['seller_mobile'] ?? '');
    $dbEmail = trim($input['seller_email'] ?? '');
    $dbCountry = trim($input['country'] ?? '');
    $dbState = trim($input['state'] ?? '');
    $dbCityOnly = trim($input['city'] ?? '');
    $dbCity = trim($dbCityOnly . ($dbState !== '' ? ', ' . $dbState : '') . ($dbCountry !== '' ? ', ' . $dbCountry : ''));

    validateLeadRequirements([
        'Machine Name & Model' => $dbMachineTitle,
        'Category' => $dbCategory,
        'Brand / Make' => $dbBrand,
        'Year of Make' => $dbYear,
        'Demand Price' => $dbMachinePrice,
        'Condition' => $dbCondition,
        'Company / Plant Name' => $dbCompany,
        'Contact Person' => $dbName,
        'Seller Email Address' => $dbEmail,
        'Seller Mobile Number' => $dbPhone,
        'Country' => $dbCountry,
        'State / Province' => $dbState,
        'City' => $dbCityOnly
    ], $dbEmail);

    $subject = "📦 [JMH Listing] New Machine for Sale: {$dbMachineTitle} by {$dbCompany}";
    $summaryText = "A seller has submitted a new used machine listing for approval.";

    $leadData = [
        'Form Type' => 'Post Machine Listing (Seller)',
        'Machine Name & Model' => $dbMachineTitle,
        'Category' => $dbCategory,
        'Brand / Make' => $dbBrand,
        'Year of Make' => $dbYear,
        'Demand Price' => $dbMachinePrice,
        'Condition' => $dbCondition,
        'Company / Plant Name' => $dbCompany,
        'Contact Person' => $dbName,
        'Seller Mobile' => $dbPhone,
        'Seller Email' => $dbEmail,
        'Country' => $dbCountry,
        'State / Province' => $dbState,
        'City' => $dbCityOnly,
        'Submitted At' => $timestamp,
        'IP Address' => $clientIp
    ];

} else {
    // Disallow Post Buy Requirement (RFQ) and any unlinked generic submissions
    http_response_code(410);
    echo json_encode([
        'success' => false,
        'error' => 'General RFQ submissions are disabled. Please click Enquire Now on a specific machine listing.'
    ]);
    exit;
}

// 1. SAVE DIRECTLY INTO HOSTINGER MYSQL DATABASE (`leads` TABLE)
$dbSaved = false;
$pdo = getDbConnection();
if ($pdo) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO `leads` (
                `lead_ref`, `form_type`, `machine_title`, `machine_id`, `machine_price`,
                `seller_name`, `name`, `company`, `phone`, `email`,
                `city`, `budget`, `timeline`, `note`, `category`,
                `brand`, `year`, `condition_state`, `raw_json`, `ip_address`
            ) VALUES (
                ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?
            )
        ");
        $stmt->execute([
            $leadRef,
            $formType,
            $dbMachineTitle,
            $dbMachineId,
            $dbMachinePrice,
            $dbSellerName,
            $dbName,
            $dbCompany,
            $dbPhone,
            $dbEmail,
            $dbCity,
            $dbBudget,
            $dbTimeline,
            $dbNote,
            $dbCategory,
            $dbBrand,
            $dbYear,
            $dbCondition,
            json_encode($leadData, JSON_UNESCAPED_UNICODE),
            $clientIp
        ]);
        $dbSaved = true;
    } catch (Throwable $e) {
        error_log("Failed to insert lead into MySQL database: " . $e->getMessage());
    }
}

// 2. DUAL PERSISTENT STORAGE IN LOCAL JSON (Zero Lost Leads Guarantee)
$leadsDir = __DIR__ . '/../data';
$leadsFile = $leadsDir . '/leads.json';

if (!is_dir($leadsDir)) {
    @mkdir($leadsDir, 0755, true);
}

$existingLeads = [];
if (file_exists($leadsFile)) {
    $raw = @file_get_contents($leadsFile);
    if (!empty($raw)) {
        $existingLeads = json_decode($raw, true) ?? [];
    }
}

array_unshift($existingLeads, [
    'id' => $leadRef,
    'type' => $formType,
    'db_saved' => $dbSaved,
    'timestamp' => $timestamp,
    'data' => $leadData
]);

if (count($existingLeads) > 500) {
    $existingLeads = array_slice($existingLeads, 0, 500);
}
@file_put_contents($leadsFile, json_encode($existingLeads, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

// 3. CONSTRUCT PROFESSIONAL HTML EMAIL NOTIFICATION
$cleanPhone = preg_replace('/[^0-9]/', '', $dbPhone ?? '');

$rowsHtml = '';
foreach ($leadData as $key => $val) {
    if (empty($val)) continue;
    $rowsHtml .= "
        <tr>
            <td style='padding: 10px 14px; font-weight: bold; color: #1e293b; background: #f8fafc; border-bottom: 1px solid #e2e8f0; width: 35%;'>
                " . htmlspecialchars($key) . "
            </td>
            <td style='padding: 10px 14px; color: #0f172a; border-bottom: 1px solid #e2e8f0;'>
                " . nl2br(htmlspecialchars($val)) . "
            </td>
        </tr>
    ";
}

$whatsappButton = '';
if (!empty($cleanPhone)) {
    $whatsappUrl = "https://wa.me/" . $cleanPhone;
    $whatsappButton = "
        <div style='margin-top: 24px; text-align: center;'>
            <a href='{$whatsappUrl}' style='display: inline-block; background: #16a34a; color: #ffffff; font-weight: bold; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-size: 14px;'>
                💬 Reply on WhatsApp ({$cleanPhone})
            </a>
        </div>
    ";
}

$emailHtml = "
<!DOCTYPE html>
<html>
<head>
    <meta charset='utf-8'>
    <title>" . htmlspecialchars($subject) . "</title>
</head>
<body style='margin: 0; padding: 20px; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, Helvetica, Arial, sans-serif; font-size: 14px; color: #1e293b; line-height: 1.5;'>
    <div style='max-width: 650px; margin: 0 auto; background: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 2px solid #0d2847;'>
        
        <!-- Header -->
        <div style='background: #0d2847; color: #ffffff; padding: 24px; border-bottom: 4px solid #facc15;'>
            <h1 style='margin: 0 0 6px 0; font-size: 20px; font-weight: 800; color: #ffffff;'>
                ⚡ Joule Machine Hub
            </h1>
            <p style='margin: 0; font-size: 13px; color: #facc15; font-weight: bold;'>
                " . htmlspecialchars($summaryText) . "
            </p>
        </div>

        <!-- Body Table -->
        <div style='padding: 24px;'>
            <h2 style='margin: 0 0 16px 0; font-size: 16px; color: #0d2847; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px;'>
                📋 Lead Details (Saved to Database)
            </h2>
            <table style='width: 100%; border-collapse: collapse; font-size: 13px;'>
                {$rowsHtml}
            </table>

            {$whatsappButton}
        </div>

        <!-- Footer -->
        <div style='background: #f8fafc; padding: 16px 24px; text-align: center; border-top: 1px solid #e2e8f0; font-size: 11px; color: #64748b;'>
            Automated lead alert delivered to: <strong>{$adminEmailList}</strong> from Joule Machine Hub.<br>
            All lead submissions are securely stored in MySQL Database <code>u948237985_joulehub</code> & archived in <code>data/leads.json</code>.
        </div>

    </div>
</body>
</html>
";

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/seller.php';

// 4. IF SELLER SUBMITTED A QUICK MACHINE LISTING, QUEUE IT IN PENDING APPROVALS + NOTIFY ADMIN
if ($formType === 'post_machine') {
    $currentUser = getCurrentUser();
    $prodRef = 'JMH-SEL-' . strtoupper(substr(md5($leadRef . microtime(true)), 0, 6));
    $numericPrice = floatval(preg_replace('/[^0-9.]/', '', $dbMachinePrice ?? '0'));
    // Input form labels "Demand Price (₹ Lakhs)" if small number < 1000, interpret reasonably or store raw
    $priceInr = ($numericPrice > 0 && $numericPrice < 5000) ? round($numericPrice * 100000) : round($numericPrice);
    $priceUsd = ($priceInr > 0) ? round($priceInr / 85) : 0;

    $quickRecord = [
        'id'              => 'sp-' . time() . '-' . rand(100, 999),
        'product_ref'     => $prodRef,
        'slug'            => ensureUniqueMachineSlug('used-' . strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', ($dbBrand ?? 'machine') . '-' . ($dbMachineTitle ?? 'listing'))), $prodRef),
        'user_id'         => $currentUser['id'] ?? ($currentUser['user_id'] ?? ('guest-' . $leadRef)),
        'title'           => $dbMachineTitle ?: 'Industrial Machinery Listing',
        'brand'           => $dbBrand ?: 'Industrial OEM',
        'model'           => $dbMachineTitle ?: 'Standard',
        'category'        => $dbCategory ?: 'CNC & Machining Centers',
        'equipment_type'  => $dbCategory ?: 'Industrial Machine',
        'year'            => $dbYear ?: date('Y'),
        'date_of_mfg'     => $dbYear ?: date('Y'),
        'currency_origin' => 'INR',
        'value_raw'       => $dbMachinePrice ?: 'Price on Request',
        'price'           => $priceInr,
        'price_usd'       => $priceUsd,
        'price_display'   => $priceUsd > 0 ? ('$' . number_format($priceUsd) . ' USD (₹' . number_format($priceInr / 100000, 2) . ' Lakhs)') : ($dbMachinePrice ?: 'Price on Request'),
        'country'         => $dbCountry ?: ($currentUser['country'] ?? 'India'),
        'city'            => $dbCityOnly ?: ($currentUser['city'] ?? 'Chennai'),
        'location'        => 'Direct Plant Floor • ' . ($dbCity ?: (($currentUser['city'] ?? 'Chennai') . ', ' . ($currentUser['country'] ?? 'India'))),
        'plant_address'   => $dbCity ?: ($currentUser['city'] ?? 'Verified Plant Location'),
        'condition'       => $dbCondition ?: 'Used',
        'condition_state' => $dbCondition ?: 'Used',
        'hours_run'       => 'Plant Maintained',
        'power_test'      => 'Available for Plant Inspection',
        'capacity'        => 'Standard',
        'stroke_length'   => 'Standard',
        'speed_spm'       => 'Standard',
        'die_height'      => 'Standard',
        'motor_power'     => 'Standard',
        'machine_weight'  => 'Standard',
        'dimensions'      => 'Standard',
        'short_desc'      => ($dbMachineTitle ?: 'Industrial Machine') . ' (' . ($dbYear ?: 'Used') . ') offered by ' . ($dbCompany ?: 'Verified Plant') . '.',
        'detailed_desc'   => ($dbMachineTitle ?: 'Industrial Machine') . ' listed by ' . ($dbCompany ?: 'Verified Plant') . '. Condition: ' . ($dbCondition ?: 'Used') . '. Asking Price: ' . ($dbMachinePrice ?: 'On Request') . '.',
        'features'        => ['Verified B2B listing submitted for admin review'],
        'images'          => ['/assets/images/logo.png'],
        'seller_company'  => $dbCompany ?: ($currentUser['company'] ?? 'Direct Plant Owner'),
        'contact_person'  => $dbName ?: ($currentUser['name'] ?? 'Seller Desk'),
        'seller_phone'    => $dbPhone ?: ($currentUser['phone'] ?? ''),
        'seller_email'    => $dbEmail ?: ($currentUser['email'] ?? ''),
        'status'          => 'pending_approval',
        'created_at'      => date('Y-m-d H:i:s')
    ];

    $spFile = __DIR__ . '/../data/seller_products.json';
    $spList = file_exists($spFile) ? (json_decode(@file_get_contents($spFile), true) ?: []) : [];
    array_unshift($spList, $quickRecord);
    @file_put_contents($spFile, json_encode($spList, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

    if ($pdo) {
        try {
            $stSp = $pdo->prepare("
                INSERT INTO `seller_products` (
                    `product_ref`, `user_id`, `title`, `brand`, `model`, `category`, `equipment_type`,
                    `year`, `date_of_mfg`, `currency_origin`, `value_raw`, `price_usd`, `country`,
                    `city`, `plant_address`, `condition_state`, `hours_run`, `power_test`,
                    `capacity`, `stroke_length`, `speed_spm`, `die_height`, `motor_power`,
                    `machine_weight`, `dimensions`, `short_desc`, `detailed_desc`, `features_json`,
                    `images_json`, `seller_company`, `contact_person`, `seller_phone`, `seller_email`, `status`
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, 'pending_approval'
                )
            ");
            $stSp->execute([
                $quickRecord['product_ref'], $quickRecord['user_id'], $quickRecord['title'], $quickRecord['brand'], $quickRecord['model'], $quickRecord['category'], $quickRecord['equipment_type'],
                $quickRecord['year'], $quickRecord['date_of_mfg'], $quickRecord['currency_origin'], $quickRecord['value_raw'], $quickRecord['price_usd'], $quickRecord['country'],
                $quickRecord['city'], $quickRecord['plant_address'], $quickRecord['condition_state'], $quickRecord['hours_run'], $quickRecord['power_test'],
                $quickRecord['capacity'], $quickRecord['stroke_length'], $quickRecord['speed_spm'], $quickRecord['die_height'], $quickRecord['motor_power'],
                $quickRecord['machine_weight'], $quickRecord['dimensions'], $quickRecord['short_desc'], $quickRecord['detailed_desc'], json_encode($quickRecord['features']),
                json_encode($quickRecord['images']), $quickRecord['seller_company'], $quickRecord['contact_person'], $quickRecord['seller_phone'], $quickRecord['seller_email']
            ]);
        } catch (Throwable $e) {
            error_log("Quick post_machine insert into seller_products failed: " . $e->getMessage());
        }
    }

    addAdminNotification(
        'product_submitted',
        "New Product Pending Approval: {$quickRecord['title']}",
        "{$quickRecord['seller_company']} submitted {$quickRecord['title']} (#{$prodRef}) via quick sell form.",
        [
            'product_ref'  => $prodRef,
            'id'           => $quickRecord['id'],
            'title'        => $quickRecord['title'],
            'brand'        => $quickRecord['brand'],
            'category'     => $quickRecord['category'],
            'price'        => $quickRecord['price_display'],
            'seller_name'  => $quickRecord['contact_person'],
            'company'      => $quickRecord['seller_company'],
            'seller_phone' => $quickRecord['seller_phone'],
            'seller_email' => $quickRecord['seller_email']
        ],
        '/admin?tab=approvals'
    );
    $leadData['Listing Reference'] = $prodRef;
    $leadData['Approval Status'] = 'PENDING ADMIN APPROVAL (Hidden from website until approved)';
    $leadData['Approve / Review Link'] = 'https://joulemachinehub.com/admin?tab=approvals';
}

// 5. RECORD USER ACTIVITY & SEND EMAIL VIA HOSTINGER-OPTIMIZED MAILER
if (function_exists('logUserActivity')) {
    if ($formType === 'inquiry') {
        logUserActivity(
            'lead',
            'product_enquiry_submitted',
            "Product enquiry: {$dbMachineTitle}",
            "Buyer: {$dbName} ({$dbCompany}) | Email: {$dbEmail} | Phone: {$dbPhone} | Budget: {$dbBudget}",
            ['id' => $currentUser['id'] ?? 'buyer-lead', 'name' => $dbName, 'company' => $dbCompany, 'email' => $dbEmail, 'role' => 'buyer'],
            $leadRef
        );
    } elseif ($formType === 'post_machine') {
        logUserActivity(
            'product',
            'quick_machine_submitted',
            "Quick sell listing submitted: {$dbMachineTitle}",
            "Company: {$dbCompany} | Ref: " . ($prodRef ?? $leadRef) . " | Price: {$dbMachinePrice}",
            $currentUser ?: ['id' => 'seller-lead', 'name' => $dbName, 'company' => $dbCompany, 'email' => $dbEmail, 'role' => 'seller'],
            $prodRef ?? $leadRef
        );
    }
}
$mailResults = JmhMailer::sendLeadNotification($leadData, $subject, $summaryText);
$anyMailSent = false;
foreach ($mailResults as $r) {
    if (!empty($r['sent'])) {
        $anyMailSent = true;
        break;
    }
}

// 5. RETURN SUCCESS RESPONSE / REDIRECT URL
$redirectUrl = '/thank-you.php?type=' . urlencode($formType) . '&ref=' . urlencode($leadRef) . '&machine=' . urlencode($dbMachineTitle ?? '');

// If regular non-AJAX form submission, redirect directly
if (!empty($_POST) && (empty($_SERVER['HTTP_X_REQUESTED_WITH']) || $_SERVER['HTTP_X_REQUESTED_WITH'] !== 'XMLHttpRequest') && (isset($_SERVER['CONTENT_TYPE']) && str_contains($_SERVER['CONTENT_TYPE'], 'application/x-www-form-urlencoded'))) {
    header("Location: " . $redirectUrl);
    exit;
}

echo json_encode([
    'success' => true,
    'message' => 'Your details have been submitted and saved successfully.',
    'lead_ref' => $leadRef,
    'db_saved' => $dbSaved,
    'mail_sent' => $anyMailSent,
    'mail_results' => $mailResults,
    'redirect' => $redirectUrl
]);
