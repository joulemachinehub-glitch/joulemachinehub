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

// Sync full row into MySQL (`machines` + `seller_products`)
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

        $brand = trim((string)($updatedProduct['brand'] ?? 'Industrial'));
        $model = trim((string)($updatedProduct['model'] ?? 'Equipment'));
        $title = trim((string)($updatedProduct['title'] ?? ($brand . ' ' . $model)));
        $slug = (string)($updatedProduct['slug'] ?? ('used-' . strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $brand . '-' . $model . '-' . $machineId))));

        $stmt = $pdo->prepare("
            INSERT INTO `machines` (
                `id`, `slug`, `title`, `brand`, `model`, `category`, `equipment_type`,
                `year`, `price_inr`, `price_usd`, `currency_origin`, `value_raw`,
                `condition_state`, `hours_run`, `city`, `country`, `country_code`, `flag`,
                `images_json`, `specs_json`, `features_json`, `short_desc`, `detailed_desc`,
                `seller_json`, `status`
            ) VALUES (
                :id, :slug, :title, :brand, :model, :category, :equipment_type,
                :year, :price_inr, :price_usd, :currency_origin, :value_raw,
                :condition_state, :hours_run, :city, :country, :country_code, :flag,
                :images_json, :specs_json, :features_json, :short_desc, :detailed_desc,
                :seller_json, :status
            )
            ON DUPLICATE KEY UPDATE
                `title` = VALUES(`title`),
                `brand` = VALUES(`brand`),
                `model` = VALUES(`model`),
                `category` = VALUES(`category`),
                `equipment_type` = VALUES(`equipment_type`),
                `year` = VALUES(`year`),
                `price_inr` = VALUES(`price_inr`),
                `price_usd` = VALUES(`price_usd`),
                `currency_origin` = VALUES(`currency_origin`),
                `value_raw` = VALUES(`value_raw`),
                `condition_state` = VALUES(`condition_state`),
                `hours_run` = VALUES(`hours_run`),
                `city` = VALUES(`city`),
                `country` = VALUES(`country`),
                `country_code` = VALUES(`country_code`),
                `flag` = VALUES(`flag`),
                `images_json` = VALUES(`images_json`),
                `specs_json` = VALUES(`specs_json`),
                `features_json` = VALUES(`features_json`),
                `short_desc` = VALUES(`short_desc`),
                `detailed_desc` = VALUES(`detailed_desc`),
                `seller_json` = VALUES(`seller_json`),
                `updated_at` = NOW()
        ");
        $stmt->execute([
            ':id'              => $machineId,
            ':slug'            => $slug,
            ':title'           => $title,
            ':brand'           => $brand,
            ':model'           => $model,
            ':category'        => (string)($updatedProduct['category'] ?? 'Industrial Machinery'),
            ':equipment_type'  => (string)($updatedProduct['equipment_type'] ?? ($updatedProduct['category'] ?? 'Industrial Machine')),
            ':year'            => intval($updatedProduct['year'] ?? date('Y')),
            ':price_inr'       => floatval($updatedProduct['price'] ?? 0),
            ':price_usd'       => floatval($updatedProduct['price_usd'] ?? 0),
            ':currency_origin' => (string)($updatedProduct['currency_origin'] ?? 'INR'),
            ':value_raw'       => (string)($updatedProduct['value_raw'] ?? ''),
            ':condition_state' => (string)($updatedProduct['condition_state'] ?? ($updatedProduct['condition'] ?? 'Used')),
            ':hours_run'       => (string)($updatedProduct['hours_run'] ?? ''),
            ':city'            => (string)($updatedProduct['city'] ?? ''),
            ':country'         => (string)($updatedProduct['country'] ?? ''),
            ':country_code'    => (string)($updatedProduct['country_code'] ?? 'IN'),
            ':flag'            => (string)($updatedProduct['flag'] ?? '🇮🇳'),
            ':images_json'     => json_encode(array_values($updatedProduct['images'] ?? []), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            ':specs_json'      => json_encode($updatedProduct['specs'] ?? [], JSON_UNESCAPED_UNICODE),
            ':features_json'   => json_encode(array_values($updatedProduct['features'] ?? []), JSON_UNESCAPED_UNICODE),
            ':short_desc'      => (string)($updatedProduct['short_desc'] ?? ''),
            ':detailed_desc'   => (string)($updatedProduct['detailed_desc'] ?? ''),
            ':seller_json'     => json_encode($updatedProduct['seller'] ?? [], JSON_UNESCAPED_UNICODE),
            ':status'          => (string)($updatedProduct['status'] ?? 'active')
        ]);
        $dbUpdated = true;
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
