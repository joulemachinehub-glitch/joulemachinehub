<?php
// Joule Machine Hub - Seller Machinery Management & Upload Handler
// Handles strict validation, up to 20 images upload, MySQL database persistence, and local JSON storage

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/activity.php';

/**
 * Map a country name to its ISO code and emoji flag.
 */
function buildCountryFlagMeta(string $country): array {
    $flagMap = [
        'india' => ['flag' => '🇮🇳', 'code' => 'IN'],
        'japan' => ['flag' => '🇯🇵', 'code' => 'JP'],
        'germany' => ['flag' => '🇩🇪', 'code' => 'DE'],
        'taiwan' => ['flag' => '🇹🇼', 'code' => 'TW'],
        'south korea' => ['flag' => '🇰🇷', 'code' => 'KR'],
        'korea' => ['flag' => '🇰🇷', 'code' => 'KR'],
        'china' => ['flag' => '🇨🇳', 'code' => 'CN'],
        'switzerland' => ['flag' => '🇨🇭', 'code' => 'CH'],
        'singapore' => ['flag' => '🇸🇬', 'code' => 'SG'],
        'malaysia' => ['flag' => '🇲🇾', 'code' => 'MY'],
        'united states' => ['flag' => '🇺🇸', 'code' => 'US'],
        'usa' => ['flag' => '🇺🇸', 'code' => 'US'],
        'united kingdom' => ['flag' => '🇬🇧', 'code' => 'GB'],
        'uk' => ['flag' => '🇬🇧', 'code' => 'GB'],
        'italy' => ['flag' => '🇮🇹', 'code' => 'IT'],
        'spain' => ['flag' => '🇪🇸', 'code' => 'ES'],
        'netherlands' => ['flag' => '🇳🇱', 'code' => 'NL'],
    ];
    $key = strtolower(trim($country));
    return $flagMap[$key] ?? ['flag' => '🌐', 'code' => 'GLOBAL'];
}

/**
 * Ensure machine SEO slug does not collide with existing catalog or seller listings.
 */
function ensureUniqueMachineSlug(string $baseSlug, ?string $ignoreRefOrId = null): string {
    $cleanBase = trim(preg_replace('/-+/', '-', strtolower($baseSlug)), '-');
    if ($cleanBase === '') {
        $cleanBase = 'used-industrial-machine';
    }

    $usedSlugs = [];
    if (!empty($GLOBALS['machines']) && is_array($GLOBALS['machines'])) {
        foreach ($GLOBALS['machines'] as $m) {
            $mRef = (string)($m['product_ref'] ?? $m['id'] ?? '');
            if ($ignoreRefOrId !== null && $mRef === $ignoreRefOrId) {
                continue;
            }
            if (!empty($m['slug'])) {
                $usedSlugs[$m['slug']] = true;
            }
        }
    }

    $jsonFile = __DIR__ . '/../data/seller_products.json';
    if (file_exists($jsonFile)) {
        $list = json_decode(@file_get_contents($jsonFile), true) ?: [];
        foreach ($list as $sp) {
            $spRef = (string)($sp['product_ref'] ?? '');
            $spId = (string)($sp['id'] ?? '');
            if ($ignoreRefOrId !== null && ($spRef === $ignoreRefOrId || $spId === $ignoreRefOrId)) {
                continue;
            }
            if (!empty($sp['slug'])) {
                $usedSlugs[$sp['slug']] = true;
            }
        }
    }

    if (!isset($usedSlugs[$cleanBase])) {
        return $cleanBase;
    }

    $counter = 2;
    while (isset($usedSlugs[$cleanBase . '-' . $counter])) {
        $counter++;
    }
    return $cleanBase . '-' . $counter;
}

/**
 * Rebuild static `sitemap.xml` silently without overwriting API HTTP headers.
 */
function regenerateStaticSitemap(): bool {
    $sitemapScript = __DIR__ . '/../sitemap-xml.php';
    if (!file_exists($sitemapScript)) {
        return false;
    }
    if (!defined('JMH_SITEMAP_SILENT')) {
        define('JMH_SITEMAP_SILENT', true);
    }
    try {
        ob_start();
        include $sitemapScript;
        $xmlContent = ob_get_clean();
        if (!empty($xmlContent) && str_starts_with($xmlContent, '<?xml')) {
            return (bool)@file_put_contents(__DIR__ . '/../sitemap.xml', $xmlContent);
        }
    } catch (Throwable $e) {
        if (ob_get_level() > 0) {
            @ob_end_clean();
        }
        error_log("Sitemap rebuild failed: " . $e->getMessage());
    }
    return false;
}

/**
 * Validates and saves a seller machinery upload.
 * All sections must be 100% completed.
 *
 * @param array $data Form POST data
 * @param array $files Form FILES data
 * @param array $user Current logged-in user
 * @return array ['success' => bool, 'message' => string, 'ref' => string, 'product' => array]
 */
function handleSellerMachineUpload($data, $files, $user) {
    // 1. Mandatory Fields Definition across all 8 sections
    $mandatoryFields = [
        // Section 1: Basic Machine Details
        'title'           => 'Machine Title / Official Name',
        'brand'           => 'Manufacturer / Brand',
        'model'           => 'Model Type / Series',
        'category'        => 'Machinery Category',
        'equipment_type'  => 'Equipment Classification',
        'year'            => 'Year of Manufacture',
        'date_of_mfg'     => 'Date / Month of Manufacture',

        // Section 2: Pricing & Valuation
        'currency_origin' => 'Transaction Currency',
        'value_raw'       => 'Machine Value / Asking Price',
        'price_usd'       => 'Estimated USD Value',

        // Section 3: Plant Location
        'country'         => 'Plant Country Location',
        'city'            => 'City / Industrial Area',
        'plant_address'   => 'Plant Facility / Warehouse Address',

        // Section 4: Operational Condition
        'condition_state' => 'Operational Condition',
        'hours_run'       => 'Running Hours / Meter Reading',
        'power_test'      => 'Power-On Inspection Readiness',

        // Section 5: Engineering Specs
        'capacity'        => 'Capacity / Tonnage Rating',
        'stroke_length'   => 'Slide Stroke / Stroke Length',
        'speed_spm'       => 'Operating Speed (SPM / RPM)',
        'die_height'      => 'Die Height / Daylight Opening',
        'motor_power'     => 'Main Motor Power Rating',
        'machine_weight'  => 'Total Machine Weight',
        'dimensions'      => 'Footprint Dimensions (L x W x H)',

        // Section 6: Descriptions & Key Features
        'short_desc'      => 'Short Technical Summary',
        'detailed_desc'   => 'Comprehensive Engineering Description',
        'feature_1'       => 'Key Feature Highlight #1',
        'feature_2'       => 'Key Feature Highlight #2',
        'feature_3'       => 'Key Feature Highlight #3',
        'feature_4'       => 'Key Feature Highlight #4',

        // Section 7: Seller Contact & Plant Authorization
        'seller_company'  => 'Seller Company Name',
        'contact_person'  => 'Contact Person Name',
        'seller_phone'    => 'Plant Contact Phone',
        'seller_email'    => 'Business Notification Email'
    ];

    // Check that every single field is non-empty (100% Mandatory fill)
    $missingFields = [];
    foreach ($mandatoryFields as $key => $label) {
        if (!isset($data[$key]) || trim($data[$key]) === '') {
            $missingFields[] = $label;
        }
    }

    if (!empty($missingFields)) {
        return [
            'success' => false,
            'message' => '100% Fill Required: Please complete the following missing fields: ' . implode(', ', array_slice($missingFields, 0, 5)) . (count($missingFields) > 5 ? ' and ' . (count($missingFields) - 5) . ' more...' : '')
        ];
    }

    // 2. Validate Image Uploads (Up to 20 images)
    $uploadedImageUrls = [];
    $uploadDir = __DIR__ . '/../assets/images/uploads/';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0777, true);
    }

    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'jfif'];
    $maxImagesAllowed = 20;

    if (isset($files['machine_images']) && !empty($files['machine_images']['name'][0])) {
        $fileCount = count($files['machine_images']['name']);
        
        if ($fileCount > $maxImagesAllowed) {
            return [
                'success' => false,
                'message' => "Maximum {$maxImagesAllowed} images allowed. You submitted {$fileCount} images."
            ];
        }

        for ($i = 0; $i < $fileCount; $i++) {
            $error = $files['machine_images']['error'][$i];
            $tmpName = $files['machine_images']['tmp_name'][$i];
            $origName = $files['machine_images']['name'][$i];
            $fileSize = $files['machine_images']['size'][$i];

            if ($error === UPLOAD_ERR_OK && is_uploaded_file($tmpName)) {
                $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                if (!in_array($ext, $allowedExtensions)) {
                    continue; // Skip invalid extensions
                }

                // Check file size (max 10MB per image)
                if ($fileSize > 10 * 1024 * 1024) {
                    continue;
                }

                $newFileName = 'mach_' . time() . '_' . substr(md5(uniqid(rand(), true)), 0, 8) . '_' . ($i + 1) . '.' . $ext;
                $destination = $uploadDir . $newFileName;

                if (move_uploaded_file($tmpName, $destination)) {
                    $uploadedImageUrls[] = 'assets/images/uploads/' . $newFileName;
                }
            }
        }
    }

    // If no images were successfully uploaded via file input, require at least one photo or check existing
    if (empty($uploadedImageUrls)) {
        if (!empty($data['fallback_image_url'])) {
            $uploadedImageUrls[] = trim($data['fallback_image_url']);
        } else {
            return [
                'success' => false,
                'message' => 'Mandatory: Please upload at least 1 machine photograph (up to 20 photos supported).'
            ];
        }
    }

    // 3. Assemble Features JSON
    $features = [
        trim($data['feature_1']),
        trim($data['feature_2']),
        trim($data['feature_3']),
        trim($data['feature_4'])
    ];
    if (!empty($data['extra_features'])) {
        $extra = array_filter(array_map('trim', explode("\n", $data['extra_features'])));
        $features = array_merge($features, $extra);
    }
    $features = array_values(array_unique(array_filter($features)));

    // 4. Generate Product Reference & Sequential/Unique ID
    $productRef = 'JMH-SEL-' . strtoupper(substr(uniqid(), -6));
    $userId = !empty($user['user_id']) ? $user['user_id'] : (!empty($user['id']) ? $user['id'] : 'usr-seller-01');

    $priceUsd = floatval(preg_replace('/[^0-9.]/', '', $data['price_usd'] ?? ''));
    $rawVal = floatval(preg_replace('/[^0-9.]/', '', $data['value_raw'] ?? ''));
    if ($priceUsd <= 0 && $rawVal > 0) {
        $priceUsd = (($data['currency_origin'] ?? 'INR') === 'USD') ? $rawVal : round($rawVal / 85, 2);
    }
    if ($priceUsd <= 0) {
        $priceUsd = 10000;
    }
    $priceInr = round($priceUsd * 85);
    $priceDisplay = '$' . number_format($priceUsd) . ' USD (₹' . number_format($priceInr / 100000, 2) . ' Lakhs)';

    $brand = trim($data['brand']);
    $model = trim($data['model']);
    $rawTitle = trim($data['title']);
    if (stripos($rawTitle, 'Used ') !== 0) {
        $cleanTitle = 'Used ' . ltrim(preg_replace('/^(\s*[\/\-]\s*|\s*(Second Hand|Used|Old|Imported)\s*)+/i', '', $rawTitle));
    } else {
        $cleanTitle = $rawTitle;
    }

    // Generate unique ID and unique SEO slug
    $id = 'sp-' . time() . '-' . rand(100, 999);
    $slugBase = 'used-' . strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $brand . '-' . $model . '-' . substr($cleanTitle, 0, 35)));
    $slug = ensureUniqueMachineSlug($slugBase, $productRef);

    // Enforce admin approval gate: only admins publish immediately; sellers enter 'pending_approval' (unless saved as draft)
    $isAdminUploader = function_exists('isAdmin') && isAdmin();
    $requestedStatus = strtolower(trim($data['status'] ?? 'pending_approval'));
    if ($requestedStatus === 'draft') {
        $finalStatus = 'draft';
    } elseif ($isAdminUploader) {
        $finalStatus = 'active';
    } else {
        $finalStatus = 'pending_approval';
    }

    $geoMeta = buildCountryFlagMeta((string)($data['country'] ?? ''));

    // Build Specifications Dictionary
    $specs = array_filter([
        'Manufacturer'        => $brand,
        'Model'               => $model,
        'Equipment Type'      => trim($data['equipment_type'] ?? $data['category']),
        'Year of Manufacture' => trim($data['year']),
        'Capacity'            => trim($data['capacity'] ?? ''),
        'Slide Stroke'        => trim($data['stroke_length'] ?? ''),
        'Operating Speed'     => trim($data['speed_spm'] ?? ''),
        'Die Height'          => trim($data['die_height'] ?? ''),
        'Main Motor Power'    => trim($data['motor_power'] ?? ''),
        'Machine Weight'      => trim($data['machine_weight'] ?? ''),
        'Dimensions'          => trim($data['dimensions'] ?? ''),
        'Running Hours'       => trim($data['hours_run'] ?? ''),
        'Power Test'          => trim($data['power_test'] ?? 'Ready for Plant Floor Inspection')
    ]);

    // Build Seller Entity
    $sellerCompany = trim($data['seller_company'] ?: ($user['company'] ?? ($user['name'] ?? 'Verified Seller')));
    $contactPerson = trim($data['contact_person'] ?: ($user['name'] ?? 'Technical Sales Desk'));
    $sellerPhone = trim($data['seller_phone'] ?: ($user['phone'] ?? ''));
    $sellerEmail = trim($data['seller_email'] ?: ($user['email'] ?? ''));
    $sellerEntity = [
        'name'         => $sellerCompany,
        'contact'      => $contactPerson,
        'phone'        => $sellerPhone,
        'email'        => $sellerEmail,
        'verified'     => true,
        'rating'       => 5.0,
        'deals_closed' => 18
    ];

    // Ensure leading slash on image URLs
    $formattedImages = array_map(function($img) {
        return '/' . ltrim($img, '/');
    }, $uploadedImageUrls);

    // Prepare Product Record
    $productRecord = [
        'id'              => $id,
        'product_ref'     => $productRef,
        'slug'            => $slug,
        'user_id'         => $userId,
        'title'           => $cleanTitle,
        'brand'           => $brand,
        'model'           => $model,
        'category'        => trim($data['category']),
        'equipment_type'  => trim($data['equipment_type']),
        'year'            => trim($data['year']),
        'date_of_mfg'     => trim($data['date_of_mfg']),
        'currency_origin' => trim($data['currency_origin'] ?? 'USD'),
        'value_raw'       => trim($data['value_raw']),
        'price'           => $priceInr,
        'price_usd'       => $priceUsd,
        'price_display'   => $priceDisplay,
        'country'         => trim($data['country']),
        'city'            => trim($data['city']),
        'country_code'    => $geoMeta['code'],
        'flag'            => $geoMeta['flag'],
        'location'        => 'Direct Plant Floor • ' . trim($data['city'] . ', ' . $data['country']),
        'plant_address'   => trim($data['plant_address']),
        'condition'       => trim($data['condition_state'] ?? 'Used'),
        'condition_state' => trim($data['condition_state'] ?? 'Used'),
        'hours_run'       => trim($data['hours_run'] ?? 'Plant Maintained'),
        'power_test'      => trim($data['power_test'] ?? 'Available for Factory Floor Inspection'),
        'capacity'        => trim($data['capacity'] ?? ''),
        'stroke_length'   => trim($data['stroke_length'] ?? ''),
        'speed_spm'       => trim($data['speed_spm'] ?? ''),
        'die_height'      => trim($data['die_height'] ?? ''),
        'motor_power'     => trim($data['motor_power'] ?? ''),
        'machine_weight'  => trim($data['machine_weight'] ?? ''),
        'dimensions'      => trim($data['dimensions'] ?? ''),
        'short_desc'      => trim($data['short_desc']),
        'detailed_desc'   => trim($data['detailed_desc']),
        'features'        => $features,
        'specs'           => $specs,
        'seller'          => $sellerEntity,
        'images'          => $formattedImages,
        'seller_company'  => $sellerCompany,
        'contact_person'  => $contactPerson,
        'seller_phone'    => $sellerPhone,
        'seller_email'    => $sellerEmail,
        'status'          => $finalStatus,
        'created_at'      => date('Y-m-d H:i:s')
    ];

    // 5. Save to MySQL Database (`seller_products` table)
    $dbSaved = false;
    $pdo = getDbConnection();
    if ($pdo) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO `seller_products` (
                    `product_ref`, `user_id`, `title`, `brand`, `model`, `category`, `equipment_type`, 
                    `year`, `date_of_mfg`, `currency_origin`, `value_raw`, `price_usd`, `country`, 
                    `city`, `plant_address`, `condition_state`, `hours_run`, `power_test`, 
                    `capacity`, `stroke_length`, `speed_spm`, `die_height`, `motor_power`, 
                    `machine_weight`, `dimensions`, `short_desc`, `detailed_desc`, `features_json`, 
                    `images_json`, `seller_company`, `contact_person`, `seller_phone`, `seller_email`, `status`
                ) VALUES (
                    :ref, :uid, :title, :brand, :model, :cat, :eq_type,
                    :year, :mfg, :curr, :val_raw, :usd, :country,
                    :city, :addr, :cond, :hrs, :pwr,
                    :cap, :stroke, :speed, :die, :motor,
                    :weight, :dim, :sdesc, :ddesc, :feats,
                    :imgs, :comp, :person, :phone, :email, :status
                )
            ");
            $dbSaved = $stmt->execute([
                ':ref'     => $productRecord['product_ref'],
                ':uid'     => $productRecord['user_id'],
                ':title'   => $productRecord['title'],
                ':brand'   => $productRecord['brand'],
                ':model'   => $productRecord['model'],
                ':cat'     => $productRecord['category'],
                ':eq_type' => $productRecord['equipment_type'],
                ':year'    => $productRecord['year'],
                ':mfg'     => $productRecord['date_of_mfg'],
                ':curr'    => $productRecord['currency_origin'],
                ':val_raw' => $productRecord['value_raw'],
                ':usd'     => $productRecord['price_usd'],
                ':country' => $productRecord['country'],
                ':city'    => $productRecord['city'],
                ':addr'    => $productRecord['plant_address'],
                ':cond'    => $productRecord['condition_state'],
                ':hrs'     => $productRecord['hours_run'],
                ':pwr'     => $productRecord['power_test'],
                ':cap'     => $productRecord['capacity'],
                ':stroke'  => $productRecord['stroke_length'],
                ':speed'   => $productRecord['speed_spm'],
                ':die'     => $productRecord['die_height'],
                ':motor'   => $productRecord['motor_power'],
                ':weight'  => $productRecord['machine_weight'],
                ':dim'     => $productRecord['dimensions'],
                ':sdesc'   => $productRecord['short_desc'],
                ':ddesc'   => $productRecord['detailed_desc'],
                ':feats'   => json_encode($productRecord['features'], JSON_UNESCAPED_UNICODE),
                ':imgs'    => json_encode($productRecord['images'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ':comp'    => $productRecord['seller_company'],
                ':person'  => $productRecord['contact_person'],
                ':phone'   => $productRecord['seller_phone'],
                ':email'   => $productRecord['seller_email'],
                ':status'  => $finalStatus
            ]);
        } catch (Throwable $e) {
            error_log("Database insert error in seller_products: " . $e->getMessage());
        }
    }

    // 6. Save / Append to `data/seller_products.json`
    $jsonFile = __DIR__ . '/../data/seller_products.json';
    $existing = [];
    if (file_exists($jsonFile)) {
        $raw = file_get_contents($jsonFile);
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $existing = $decoded;
        }
    }

    // Prepend new listing so it appears first
    array_unshift($existing, $productRecord);
    file_put_contents($jsonFile, json_encode($existing, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

    // 7. Trigger Admin Notification & Record User Activity
    if (function_exists('logUserActivity')) {
        $actAction = ($finalStatus === 'draft') ? 'machine_draft_saved' : 'machine_submitted';
        $actTitle = ($finalStatus === 'draft')
            ? "Saved machine draft: {$cleanTitle}"
            : "Submitted machine listing: {$cleanTitle}";
        $actDetails = "Ref: #{$productRef} | Brand: {$brand} {$model} | Price: {$priceDisplay} | Status: {$finalStatus}";
        logUserActivity('product', $actAction, $actTitle, $actDetails, $user, $productRef);
    }
    if ($finalStatus === 'pending_approval') {
        notifyAdminProductPendingApproval($productRecord, 'product_submitted');
        $responseMessage = "Machine submitted for Admin approval! Notification sent to admin and it will appear on the website once approved.";
    } elseif ($finalStatus === 'draft') {
        $responseMessage = "Machinery listing saved as draft in your dashboard.";
    } else {
        regenerateStaticSitemap();
        $responseMessage = "Machinery listing approved and published successfully!";
    }

    return [
        'success'          => true,
        'message'          => $responseMessage,
        'ref'              => $productRef,
        'status'           => $finalStatus,
        'pending_approval' => ($finalStatus === 'pending_approval'),
        'product'          => $productRecord,
        'db_saved'         => $dbSaved
    ];
}

/**
 * Retrieves all uploaded products for a specific seller or all sellers.
 *
 * @param string|null $userId
 * @return array
 */
function getSellerProductsList($userId = null) {
    $products = [];

    // Try MySQL first
    $pdo = getDbConnection();
    if ($pdo) {
        try {
            $sql = "SELECT * FROM `seller_products`";
            $params = [];
            if (!empty($userId)) {
                $sql .= " WHERE `user_id` = :uid";
                $params[':uid'] = $userId;
            }
            $sql .= " ORDER BY `id` DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();

            foreach ($rows as $row) {
                $row['features'] = json_decode($row['features_json'] ?? '[]', true) ?: [];
                $row['images'] = json_decode($row['images_json'] ?? '[]', true) ?: [];
                $products[$row['product_ref']] = $row;
            }
        } catch (Throwable $e) {
            error_log("Error querying seller_products: " . $e->getMessage());
        }
    }

    // Merge with local JSON file (preserve rich JSON metadata such as slug & price_display alongside DB status)
    $jsonFile = __DIR__ . '/../data/seller_products.json';
    if (file_exists($jsonFile)) {
        $raw = file_get_contents($jsonFile);
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            foreach ($decoded as $item) {
                $itemRef = $item['product_ref'] ?? '';
                if ($itemRef === '') {
                    continue;
                }
                if (empty($userId) || (isset($item['user_id']) && $item['user_id'] === $userId)) {
                    if (!isset($products[$itemRef])) {
                        $products[$itemRef] = $item;
                    } else {
                        $products[$itemRef] = array_merge($item, $products[$itemRef]);
                    }
                }
            }
        }
    }

    return array_values($products);
}

/**
 * Approve a pending seller product and publish it into the live catalog (`machines` table + JSON + sitemap).
 */
function approveSellerProduct(string $refOrId, string $approvedBy = 'joulemachinehub@gmail.com', ?array $edits = null): array {
    $refOrId = trim($refOrId);
    if ($refOrId === '') {
        return ['success' => false, 'message' => 'Missing product reference.'];
    }

    $jsonFile = __DIR__ . '/../data/seller_products.json';
    $jsonList = file_exists($jsonFile) ? (json_decode(@file_get_contents($jsonFile), true) ?: []) : [];
    $foundIndex = null;
    $product = null;

    foreach ($jsonList as $idx => $item) {
        if ((string)($item['product_ref'] ?? '') === $refOrId || (string)($item['id'] ?? '') === $refOrId) {
            $foundIndex = $idx;
            $product = $item;
            break;
        }
    }

    $pdo = getDbConnection();
    if (!$product && $pdo) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM `seller_products` WHERE `product_ref` = ? OR `id` = ? LIMIT 1");
            $stmt->execute([$refOrId, $refOrId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $row['features'] = json_decode($row['features_json'] ?? '[]', true) ?: [];
                $row['images'] = json_decode($row['images_json'] ?? '[]', true) ?: [];
                $product = $row;
            }
        } catch (Throwable $e) {
            error_log("Lookup seller_product error: " . $e->getMessage());
        }
    }

    if (!$product) {
        return ['success' => false, 'message' => "Listing #{$refOrId} not found."];
    }

    // Apply optional Admin edits prior to publishing
    if (is_array($edits)) {
        foreach (['title', 'brand', 'model', 'category', 'condition', 'city', 'country', 'short_desc', 'detailed_desc', 'year'] as $field) {
            if (isset($edits[$field]) && trim((string)$edits[$field]) !== '') {
                $product[$field] = trim((string)$edits[$field]);
                if ($field === 'condition') {
                    $product['condition_state'] = $product[$field];
                }
            }
        }
        if (isset($edits['price']) && is_numeric($edits['price'])) {
            $product['price'] = floatval($edits['price']);
        }
        if (isset($edits['price_usd']) && is_numeric($edits['price_usd'])) {
            $product['price_usd'] = floatval($edits['price_usd']);
        }
    }

    // Ensure identifiers, normalized pricing, geo flags, and unique SEO slug
    $ref = (string)($product['product_ref'] ?? $refOrId);
    if (empty($product['id'])) {
        $product['id'] = 'sp-' . time() . '-' . rand(100, 999);
    }
    $machineId = (string)$product['id'];

    $brand = trim((string)($product['brand'] ?? 'Industrial'));
    $model = trim((string)($product['model'] ?? 'Equipment'));
    $title = trim((string)($product['title'] ?? ($brand . ' ' . $model)));
    $product['title'] = $title;

    $slugBase = !empty($product['slug'])
        ? (string)$product['slug']
        : ('used-' . strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $brand . '-' . $model . '-' . substr($title, 0, 35))));
    $product['slug'] = ensureUniqueMachineSlug($slugBase, $ref);

    $priceUsd = floatval($product['price_usd'] ?? 0);
    $priceInr = floatval($product['price'] ?? $product['price_inr'] ?? 0);
    if ($priceInr <= 0 && $priceUsd > 0) {
        $priceInr = round($priceUsd * 85);
    } elseif ($priceUsd <= 0 && $priceInr > 0) {
        $priceUsd = round($priceInr / 85, 2);
    }
    $product['price'] = $priceInr;
    $product['price_usd'] = $priceUsd;
    if (empty($product['price_display']) && $priceUsd > 0) {
        $product['price_display'] = '$' . number_format($priceUsd) . ' USD (₹' . number_format($priceInr / 100000, 2) . ' Lakhs)';
    }

    $geo = buildCountryFlagMeta((string)($product['country'] ?? 'India'));
    $product['country_code'] = $product['country_code'] ?? $geo['code'];
    $product['flag'] = $product['flag'] ?? $geo['flag'];

    if (empty($product['images']) || !is_array($product['images'])) {
        $product['images'] = ['/assets/images/logo.png'];
    }
    if (empty($product['specs']) || !is_array($product['specs'])) {
        $product['specs'] = array_filter([
            'Manufacturer' => $brand,
            'Model' => $model,
            'Year' => (string)($product['year'] ?? ''),
            'Capacity' => $product['capacity'] ?? '',
            'Motor Power' => $product['motor_power'] ?? ''
        ]);
    }
    if (empty($product['seller']) || !is_array($product['seller'])) {
        $product['seller'] = [
            'name'           => $product['seller_company'] ?? 'Verified Seller',
            'contact_person' => $product['contact_person'] ?? 'Sales Desk',
            'phone'          => $product['seller_phone'] ?? '',
            'email'          => $product['seller_email'] ?? '',
            'verified'       => true,
            'rating'         => 5.0
        ];
    }

    $product['status'] = 'active';
    $product['approved_at'] = date('Y-m-d H:i:s T');
    $product['approved_by'] = $approvedBy;
    unset($product['rejection_reason']);

    // Save into `data/seller_products.json`
    if ($foundIndex !== null) {
        $jsonList[$foundIndex] = $product;
    } else {
        array_unshift($jsonList, $product);
    }
    @file_put_contents($jsonFile, json_encode($jsonList, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

    // Sync MySQL (`seller_products` + `machines` live catalog table)
    if ($pdo) {
        try {
            $stmtUp = $pdo->prepare("
                UPDATE `seller_products`
                SET `status` = 'active', `rejection_reason` = NULL, `title` = ?, `price_usd` = ?
                WHERE `product_ref` = ?
            ");
            $stmtUp->execute([$title, $priceUsd, $ref]);

            $stmtM = $pdo->prepare("
                INSERT INTO `machines` (
                    `id`, `slug`, `title`, `brand`, `model`, `category`, `equipment_type`,
                    `year`, `price_inr`, `price_usd`, `currency_origin`, `value_raw`,
                    `condition_state`, `hours_run`, `city`, `country`, `country_code`, `flag`,
                    `images_json`, `specs_json`, `features_json`, `short_desc`, `detailed_desc`,
                    `seller_json`, `status`
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, 'active'
                )
                ON DUPLICATE KEY UPDATE
                    `title` = VALUES(`title`),
                    `brand` = VALUES(`brand`),
                    `model` = VALUES(`model`),
                    `category` = VALUES(`category`),
                    `price_inr` = VALUES(`price_inr`),
                    `price_usd` = VALUES(`price_usd`),
                    `short_desc` = VALUES(`short_desc`),
                    `detailed_desc` = VALUES(`detailed_desc`),
                    `images_json` = VALUES(`images_json`),
                    `status` = 'active'
            ");
            $stmtM->execute([
                $machineId,
                $product['slug'],
                $title,
                $brand,
                $model,
                (string)($product['category'] ?? 'Industrial Machinery'),
                (string)($product['equipment_type'] ?? ($product['category'] ?? 'Industrial Machine')),
                intval($product['year'] ?? date('Y')),
                $priceInr,
                $priceUsd,
                (string)($product['currency_origin'] ?? 'USD'),
                (string)($product['value_raw'] ?? ('$' . number_format($priceUsd) . ' USD')),
                (string)($product['condition_state'] ?? ($product['condition'] ?? 'Used')),
                (string)($product['hours_run'] ?? 'Plant Maintained'),
                (string)($product['city'] ?? 'Chennai'),
                (string)($product['country'] ?? 'India'),
                (string)$product['country_code'],
                (string)$product['flag'],
                json_encode($product['images'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                json_encode($product['specs'], JSON_UNESCAPED_UNICODE),
                json_encode($product['features'] ?? [], JSON_UNESCAPED_UNICODE),
                (string)($product['short_desc'] ?? ''),
                (string)($product['detailed_desc'] ?? ''),
                json_encode($product['seller'], JSON_UNESCAPED_UNICODE)
            ]);
        } catch (Throwable $e) {
            error_log("MySQL approve sync error: " . $e->getMessage());
        }
    }

    // Update live `$GLOBALS['machines']` if already loaded in current request so sitemap rebuild includes it immediately
    if (isset($GLOBALS['machines']) && is_array($GLOBALS['machines'])) {
        $replaced = false;
        foreach ($GLOBALS['machines'] as &$gm) {
            if ((string)($gm['id'] ?? '') === $machineId || (string)($gm['product_ref'] ?? '') === $ref) {
                $gm = array_merge($gm, $product);
                $replaced = true;
                break;
            }
        }
        unset($gm);
        if (!$replaced) {
            $GLOBALS['machines'][] = $product;
        }
    }

    markAdminNotificationsRead(null, $ref);
    regenerateStaticSitemap();
    if (function_exists('logUserActivity')) {
        logUserActivity('admin', 'listing_approved', "Admin approved & published listing: {$title}", "Ref: #{$ref} | Seller: " . ($product['seller_company'] ?? $product['seller_email'] ?? 'Seller'), null, $ref);
    }

    // Notify seller via email that listing is now live
    $sellerEmail = trim((string)($product['seller_email'] ?? ($product['seller']['email'] ?? '')));
    if ($sellerEmail !== '' && filter_var($sellerEmail, FILTER_VALIDATE_EMAIL)) {
        $liveUrl = 'https://joulemachinehub.com/product/' . $product['slug'];
        $safeTitle = htmlspecialchars($title);
        $safeCompany = htmlspecialchars((string)($product['seller_company'] ?? 'Partner'));
        $html = "<div style='font-family: Arial, sans-serif; padding: 24px; background: #f8fafc;'>
            <div style='max-width: 600px; margin: 0 auto; background: #ffffff; border: 2px solid #0B2545; border-radius: 14px; overflow: hidden;'>
                <div style='background: #0B2545; color: #ffffff; padding: 20px 24px; border-bottom: 4px solid #facc15;'>
                    <h2 style='margin: 0; color: #facc15;'>Listing Approved &amp; Live on Marketplace!</h2>
                </div>
                <div style='padding: 24px; color: #1e293b;'>
                    <p>Hello <strong>{$safeCompany}</strong>,</p>
                    <p>Good news! Our Admin Team has reviewed and approved your machinery listing <strong>{$safeTitle}</strong> (#{$ref}).</p>
                    <p>It is now published on Joule Machine Hub and visible to global industrial buyers.</p>
                    <p style='margin: 24px 0; text-align: center;'>
                        <a href='{$liveUrl}' style='background: #0B2545; color: #facc15; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: bold; display: inline-block;'>View Live Listing on Website</a>
                    </p>
                </div>
            </div>
        </div>";
        try {
            JmhMailer::sendDirect($sellerEmail, "[Joule Machine Hub] Approved & Live: {$title}", $html);
        } catch (Throwable $e) {
            error_log("Seller approval email failed: " . $e->getMessage());
        }
    }

    return [
        'success'    => true,
        'message'    => "Listing #{$ref} approved and published live to website!",
        'product'    => $product,
        'live_url'   => '/product/' . $product['slug']
    ];
}

/**
 * Reject a seller product submission and keep it off the public website catalog.
 */
function rejectSellerProduct(string $refOrId, string $reason = '', string $rejectedBy = 'joulemachinehub@gmail.com'): array {
    $refOrId = trim($refOrId);
    if ($refOrId === '') {
        return ['success' => false, 'message' => 'Missing product reference.'];
    }
    $cleanReason = trim($reason) !== '' ? trim($reason) : 'Please verify machine specifications, pricing, and clear photos, then resubmit.';

    $jsonFile = __DIR__ . '/../data/seller_products.json';
    $jsonList = file_exists($jsonFile) ? (json_decode(@file_get_contents($jsonFile), true) ?: []) : [];
    $product = null;
    $updated = false;

    foreach ($jsonList as &$item) {
        if ((string)($item['product_ref'] ?? '') === $refOrId || (string)($item['id'] ?? '') === $refOrId) {
            $item['status'] = 'rejected';
            $item['rejection_reason'] = $cleanReason;
            $item['rejected_at'] = date('Y-m-d H:i:s T');
            $item['rejected_by'] = $rejectedBy;
            $product = $item;
            $updated = true;
            break;
        }
    }
    unset($item);

    if ($updated) {
        @file_put_contents($jsonFile, json_encode($jsonList, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    $pdo = getDbConnection();
    if ($pdo) {
        try {
            if (!$product) {
                $stFind = $pdo->prepare("SELECT * FROM `seller_products` WHERE `product_ref` = ? OR `id` = ? LIMIT 1");
                $stFind->execute([$refOrId, $refOrId]);
                $product = $stFind->fetch(PDO::FETCH_ASSOC) ?: null;
            }
            $st1 = $pdo->prepare("UPDATE `seller_products` SET `status` = 'rejected', `rejection_reason` = ? WHERE `product_ref` = ?");
            $st1->execute([$cleanReason, $product['product_ref'] ?? $refOrId]);

            $mId = (string)($product['id'] ?? $refOrId);
            $st2 = $pdo->prepare("UPDATE `machines` SET `status` = 'rejected' WHERE `id` = ?");
            $st2->execute([$mId]);
        } catch (Throwable $e) {
            error_log("MySQL reject sync error: " . $e->getMessage());
        }
    }

    if (!$product) {
        return ['success' => false, 'message' => "Listing #{$refOrId} not found."];
    }

    $ref = (string)($product['product_ref'] ?? $refOrId);
    $machineId = (string)($product['id'] ?? $ref);

    if (isset($GLOBALS['machines']) && is_array($GLOBALS['machines'])) {
        $GLOBALS['machines'] = array_values(array_filter($GLOBALS['machines'], function ($gm) use ($machineId, $ref) {
            return (string)($gm['id'] ?? '') !== $machineId && (string)($gm['product_ref'] ?? '') !== $ref;
        }));
    }

    markAdminNotificationsRead(null, $ref);
    regenerateStaticSitemap();
    if (function_exists('logUserActivity')) {
        logUserActivity('admin', 'listing_rejected', "Admin rejected/unpublished listing #{$ref}", "Title: " . ($product['title'] ?? 'Machine') . " | Reason: {$cleanReason}", null, $ref);
    }

    // Notify seller politely with feedback
    $sellerEmail = trim((string)($product['seller_email'] ?? ($product['seller']['email'] ?? '')));
    if ($sellerEmail !== '' && filter_var($sellerEmail, FILTER_VALIDATE_EMAIL)) {
        $safeTitle = htmlspecialchars((string)($product['title'] ?? 'Machinery Listing'));
        $safeReason = htmlspecialchars($cleanReason);
        $html = "<div style='font-family: Arial, sans-serif; padding: 24px; background: #f8fafc;'>
            <div style='max-width: 600px; margin: 0 auto; background: #ffffff; border: 2px solid #0B2545; border-radius: 14px; overflow: hidden;'>
                <div style='background: #0B2545; color: #ffffff; padding: 20px 24px; border-bottom: 4px solid #f43f5e;'>
                    <h2 style='margin: 0; color: #ffffff;'>Listing Update Required (#{$ref})</h2>
                </div>
                <div style='padding: 24px; color: #1e293b;'>
                    <p>Hello,</p>
                    <p>Your submission <strong>{$safeTitle}</strong> requires updates before it can be published on Joule Machine Hub:</p>
                    <div style='background: #fff1f2; border-left: 4px solid #e11d48; padding: 12px 16px; margin: 16px 0; color: #881337;'>
                        <strong>Admin Note:</strong> {$safeReason}
                    </div>
                    <p>You can edit and resubmit your listing anytime from your Seller Dashboard:</p>
                    <p style='margin: 20px 0; text-align: center;'>
                        <a href='https://joulemachinehub.com/dashboard/my-machines.php' style='background: #0B2545; color: #facc15; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: bold; display: inline-block;'>Open My Machines in Dashboard</a>
                    </p>
                </div>
            </div>
        </div>";
        try {
            JmhMailer::sendDirect($sellerEmail, "[Joule Machine Hub] Action Needed for Listing #{$ref}", $html);
        } catch (Throwable $e) {
            error_log("Seller rejection email failed: " . $e->getMessage());
        }
    }

    return [
        'success' => true,
        'message' => "Listing #{$ref} rejected and removed from public marketplace."
    ];
}
