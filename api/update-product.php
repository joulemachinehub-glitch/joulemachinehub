<?php
// Joule Machine Hub - Full Admin Product Content Update API
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/seller.php';
require_once __DIR__ . '/../data/machines.php';

// Authentication guard: super admin only
if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Admin authorization required. Please log in as joulemachinehub@gmail.com']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'POST method required']);
    exit;
}

$raw = file_get_contents('php://input');
$input = json_decode($raw, true) ?: $_POST;

$machineId = trim((string)($input['id'] ?? $input['machine_id'] ?? ''));
if ($machineId === '') {
    echo json_encode(['success' => false, 'error' => 'Missing machine ID']);
    exit;
}

$overridesFile = __DIR__ . '/../data/machines_custom.json';
$overridesSnapshot = jmhReadJsonFile($overridesFile, []);

// Load base catalog record so partial or full edits merge accurately over existing product data
$baseProduct = [];
if (function_exists('findMachineBySlugOrId')) {
    $found = findMachineBySlugOrId($machineId);
    if (is_array($found)) {
        $baseProduct = $found;
    }
}
if (!empty($overridesSnapshot[$machineId]) && is_array($overridesSnapshot[$machineId])) {
    $baseProduct = array_merge($baseProduct, $overridesSnapshot[$machineId]);
}
$baseProduct['id'] = $machineId;

// Apply full Admin edits (basic fields, pricing, location, specs, features, seller fields, images)
$updatedProduct = applyAdminEditsToProductArray($baseProduct, $input);
$updatedProduct['updated_at'] = date('Y-m-d H:i:s T');
$updatedProduct['updated_by'] = $_SESSION['user']['email'] ?? 'joulemachinehub@gmail.com';

$saved = jmhMutateJsonFile($overridesFile, static function ($overrides) use ($machineId, $updatedProduct) {
    if (!is_array($overrides)) $overrides = [];
    $overrides[$machineId] = $updatedProduct;
    return $overrides;
}, []);

// If this ID matches a seller-uploaded product, also keep `data/seller_products.json` and `seller_products` synced
$sellerJsonFile = __DIR__ . '/../data/seller_products.json';
$sellerUpdated = false;
$matchedRef = (string)($updatedProduct['product_ref'] ?? '');
if (file_exists($sellerJsonFile)) {
    jmhMutateJsonFile($sellerJsonFile, static function ($sellerList) use ($machineId, $updatedProduct, &$matchedRef, &$sellerUpdated) {
        if (!is_array($sellerList)) return [];
        foreach ($sellerList as $sIdx => $sp) {
            if ((string)($sp['id'] ?? '') === $machineId || ($matchedRef !== '' && (string)($sp['product_ref'] ?? '') === $matchedRef)) {
                $sellerList[$sIdx] = array_merge($sp, $updatedProduct);
                $matchedRef = (string)($sellerList[$sIdx]['product_ref'] ?? $matchedRef);
                $sellerUpdated = true;
                break;
            }
        }
        return $sellerUpdated ? $sellerList : ['__jmh_abort' => true, 'result' => false];
    }, []);
}

// Sync full row into MySQL (`machines` + `seller_products`) with all readable image/desc/spec columns
$dbUpdated = false;
$pdo = getDbConnection();
if ($pdo) {
    try {
        if ($matchedRef !== '' || str_starts_with($machineId, 'sp-')) {
            $syncCopy = $updatedProduct;
            if ($matchedRef !== '') {
                $syncCopy['product_ref'] = $matchedRef;
            }
            syncSellerProductRowInDb($pdo, $syncCopy, (string)($syncCopy['status'] ?? 'active'));
        }
        $dbUpdated = upsertLiveMachineRowInDb($pdo, $updatedProduct, (string)($updatedProduct['status'] ?? 'active'));
    } catch (Throwable $e) {
        error_log("Failed to update machine in MySQL database: " . $e->getMessage());
    }
}

regenerateStaticSitemap();
if (function_exists('logUserActivity')) {
    logUserActivity('admin', 'listing_edited_live', 'Admin updated live machine content: ' . ($updatedProduct['title'] ?? $machineId), "ID: {$machineId}", $_SESSION['user'] ?? null, $machineId);
}

if ($saved !== false) {
    if (!headers_sent()) {
        header('X-LiteSpeed-Purge: *');
    }
    echo json_encode([
        'success'        => true,
        'message'        => 'Product updated completely across live catalog & MySQL database.',
        'machine_id'     => $machineId,
        'db_updated'     => $dbUpdated,
        'seller_synced'  => $sellerUpdated,
        'updated_fields' => array_keys($updatedProduct)
    ]);
} else {
    echo json_encode([
        'success' => false,
        'error'   => 'Failed to save updates to data/machines_custom.json. Check file write permissions.'
    ]);
}
