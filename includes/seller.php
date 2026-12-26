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
 * Rebuild static XML sitemap index (`sitemap.xml`) and segregated child sitemaps silently.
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
        $prevLibOnly = $GLOBALS['JMH_SITEMAP_LIB_ONLY'] ?? false;
        $GLOBALS['JMH_SITEMAP_LIB_ONLY'] = true;
        require_once $sitemapScript;
        $GLOBALS['JMH_SITEMAP_LIB_ONLY'] = $prevLibOnly;

        if (!function_exists('jmhBuildSitemapXml')) {
            return false;
        }

        $targets = [
            'index'        => 'sitemap.xml',
            'product'      => 'product-sitemap.xml',
            'category'     => 'category-sitemap.xml',
            'city'         => 'city-sitemap.xml',
            'country'      => 'country-sitemap.xml',
            'manufacturer' => 'manufacturer-sitemap.xml',
            'blog'         => 'blog-sitemap.xml',
            'page'         => 'page-sitemap.xml',
        ];
        $allOk = true;
        foreach ($targets as $type => $filename) {
            $xmlContent = jmhBuildSitemapXml($type);
            if (empty($xmlContent) || !str_starts_with($xmlContent, '<?xml')) {
                $allOk = false;
                continue;
            }
            if (!jmhAtomicWriteFile(__DIR__ . '/../' . $filename, $xmlContent)) {
                $allOk = false;
            }
        }
        return $allOk;
    } catch (Throwable $e) {
        if (ob_get_level() > 0) {
            @ob_end_clean();
        }
        error_log("Sitemap rebuild failed: " . $e->getMessage());
    }
    return false;
}

/**
 * Central definition of all 100% mandatory machinery listing fields required on the website.
 */
function getSellerMandatoryProductFields(): array {
    return [
        // Section 1: Basic Machine Details
        'title'                => 'Machine Title / Official Name',
        'category'             => 'Machinery Category',
        'equipment_type'       => 'Equipment Type / Subcategory',
        'brand'                => 'Brand / Make',
        'manufacturer'         => 'Manufacturer (OEM)',
        'manufacturer_country' => 'Manufacturer Country of Origin',
        'model'                => 'Model Number / Series',
        'year'                 => 'Year of Manufacture',
        'date_of_mfg'          => 'Date / Month of Manufacture',
        'quantity'             => 'Available Quantity',
        // Section 2: Pricing & Commercial Terms
        'currency_origin'      => 'Transaction Currency',
        'value_raw'            => 'Asking Price',
        'price_usd'            => 'Estimated USD Value',
        'price_type'           => 'Price Type',
        'shipping_terms'       => 'Shipping Terms',
        // Section 3: Plant Location
        'country'              => 'Plant Country Location',
        'state'                => 'State / Province',
        'city'                 => 'City / Industrial Facility Location',
        'plant_address'        => 'Plant Facility / Warehouse Address',
        // Section 4: Operational Condition
        'condition_state'      => 'Machine Condition',
        'hours_run'            => 'Operating Hours / Run Time',
        'power_test'           => 'Power-On Inspection Readiness',
        // Section 5: Engineering Specifications
        'capacity'             => 'Machine Capacity / Tonnage',
        'production_capacity'  => 'Production Output / Capacity',
        'motor_power'          => 'Main Motor Power Rating (kW / HP)',
        'voltage'              => 'Voltage / Frequency',
        'speed_spm'            => 'Operating Speed (RPM / SPM)',
        'stroke_length'        => 'Slide Stroke / Stroke Length',
        'die_height'           => 'Die Height / Daylight Opening',
        'machine_weight'       => 'Total Machine Weight (kg / tons)',
        'dimensions'           => 'Machine Dimensions (L x W x H)',
        // Section 6: Descriptions & Key Features
        'short_desc'           => 'Short Technical Summary',
        'detailed_desc'        => 'Comprehensive Technical Description',
        'feature_1'            => 'Key Feature Highlight #1',
        'feature_2'            => 'Key Feature Highlight #2',
        'feature_3'            => 'Key Feature Highlight #3',
        'feature_4'            => 'Key Feature Highlight #4',
        // Section 7: Seller Contact & Plant Authorization
        'seller_company'       => 'Seller Company Name',
        'seller_location'      => 'Seller Company Location',
        'contact_person'       => 'Contact Person Name',
        'seller_phone'         => 'Plant Contact Phone',
        'seller_email'         => 'Business Notification Email',
    ];
}

/**
 * Validate mandatory fields and numeric bounds for seller machinery submissions/updates.
 */
function validateSellerProductFields(array $data): ?string {
    $mandatoryFields = getSellerMandatoryProductFields();
    $missingFields = [];
    foreach ($mandatoryFields as $key => $label) {
        if (!isset($data[$key]) || trim((string)$data[$key]) === '') {
            $missingFields[] = $label;
        }
    }
    if (!empty($missingFields)) {
        return 'All website details are mandatory. Missing: ' . implode(', ', array_slice($missingFields, 0, 5)) . (count($missingFields) > 5 ? ' and ' . (count($missingFields) - 5) . ' more fields.' : '');
    }

    $numericPrice = floatval(preg_replace('/[^0-9.]/', '', (string)($data['price'] ?? $data['value_raw'] ?? '')));
    if ($numericPrice <= 0) {
        return 'Please enter a valid numeric Asking Price greater than 0.';
    }

    $yearVal = intval($data['year'] ?? 0);
    if ($yearVal < 1950 || $yearVal > (intval(date('Y')) + 2)) {
        return 'Please enter a valid Manufacturing Year between 1950 and ' . (intval(date('Y')) + 2) . '.';
    }

    if (intval($data['quantity'] ?? 0) < 1) {
        return 'Available Quantity must be at least 1.';
    }

    $email = trim((string)($data['seller_email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Please enter a valid Business Notification Email address.';
    }

    return null;
}

/**
 * Compute consistent USD/INR values and display string from submitted price + currency.
 */
function normalizeSellerPricing(array $data): array {
    $curr = strtoupper(trim((string)($data['currency_origin'] ?? 'INR')));
    if (!in_array($curr, ['INR', 'USD', 'EUR'], true)) {
        $curr = 'INR';
    }
    $rawVal = floatval(preg_replace('/[^0-9.]/', '', (string)($data['price'] ?? $data['value_raw'] ?? '')));
    $priceUsd = floatval(preg_replace('/[^0-9.]/', '', (string)($data['price_usd'] ?? '')));

    if ($rawVal > 0) {
        if ($curr === 'USD') {
            $priceUsd = round($rawVal, 2);
        } elseif ($curr === 'EUR') {
            $priceUsd = ($priceUsd > 0) ? round($priceUsd, 2) : round($rawVal * 1.08, 2);
        } else {
            $priceUsd = ($priceUsd > 0) ? round($priceUsd, 2) : round($rawVal / 85, 2);
        }
    }
    if ($curr === 'INR' && $rawVal > 0) {
        $priceInr = round($rawVal);
    } else {
        $priceInr = round($priceUsd * 85);
    }

    $valueRaw = trim((string)($data['value_raw'] ?? ''));
    if ($valueRaw === '' && $rawVal > 0) {
        $valueRaw = $curr . ' ' . number_format($rawVal);
    }

    $priceDisplay = ($priceUsd > 0)
        ? ('$' . number_format($priceUsd) . ' USD (₹' . number_format($priceInr / 100000, 2) . ' Lakhs)')
        : 'On Request';

    return [
        'currency_origin' => $curr,
        'value_raw'       => $valueRaw,
        'price_usd'       => $priceUsd,
        'price'           => $priceInr,
        'price_display'   => $priceDisplay
    ];
}

/**
 * Build complete technical specifications array shown on website product pages.
 */
function buildSellerProductSpecs(array $data, array $existingSpecs = []): array {
    $manufacturer = trim((string)($data['manufacturer'] ?? ($data['brand'] ?? '')));
    $coreSpecs = [
        'Manufacturer'         => $manufacturer,
        'Manufacturer Country' => trim((string)($data['manufacturer_country'] ?? '')),
        'Model'                => trim((string)($data['model'] ?? '')),
        'Equipment Type'       => trim((string)($data['equipment_type'] ?? ($data['category'] ?? ''))),
        'Year of Manufacture'  => trim((string)($data['year'] ?? '')),
        'Date of Manufacture'  => trim((string)($data['date_of_mfg'] ?? '')),
        'Capacity'             => trim((string)($data['capacity'] ?? '')),
        'Production Capacity'  => trim((string)($data['production_capacity'] ?? '')),
        'Slide Stroke'         => trim((string)($data['stroke_length'] ?? '')),
        'Operating Speed'      => trim((string)($data['speed_spm'] ?? '')),
        'Die Height'           => trim((string)($data['die_height'] ?? '')),
        'Main Motor Power'     => trim((string)($data['motor_power'] ?? '')),
        'Voltage / Frequency'  => trim((string)($data['voltage'] ?? '')),
        'Machine Weight'       => trim((string)($data['machine_weight'] ?? '')),
        'Dimensions'           => trim((string)($data['dimensions'] ?? '')),
        'Running Hours'        => trim((string)($data['hours_run'] ?? '')),
        'Power Test'           => trim((string)($data['power_test'] ?? '')),
        'Available Quantity'   => trim((string)($data['quantity'] ?? '')),
        'Price Type'           => trim((string)($data['price_type'] ?? '')),
        'Shipping Terms'       => trim((string)($data['shipping_terms'] ?? '')),
        'Plant Address'        => trim((string)($data['plant_address'] ?? '')),
    ];

    $merged = $existingSpecs;
    foreach ($coreSpecs as $k => $v) {
        if ($v !== '') {
            $merged[$k] = $v;
        }
    }
    return array_filter($merged, static fn($v) => trim((string)$v) !== '');
}

/**
 * Validate and store uploaded machine images (`machine_images[]`).
 */
function processSellerImageUploads(array $files, int $maxImagesAllowed = 5): array {
    $maxImagesAllowed = max(1, min(5, $maxImagesAllowed));
    $uploadedImageUrls = [];
    $uploadDir = __DIR__ . '/../assets/images/uploads/';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0777, true);
    }

    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'jfif'];
    if (isset($files['machine_images']) && !empty($files['machine_images']['name'][0])) {
        $fileCount = count($files['machine_images']['name']);
        if ($fileCount > $maxImagesAllowed) {
            return [
                'urls'  => [],
                'error' => "Maximum {$maxImagesAllowed} images allowed per product (video option disabled). You selected {$fileCount} images."
            ];
        }

        for ($i = 0; $i < $fileCount; $i++) {
            $error = $files['machine_images']['error'][$i] ?? UPLOAD_ERR_NO_FILE;
            $tmpName = $files['machine_images']['tmp_name'][$i] ?? '';
            $origName = $files['machine_images']['name'][$i] ?? '';
            $fileSize = intval($files['machine_images']['size'][$i] ?? 0);

            if ($error === UPLOAD_ERR_OK && is_uploaded_file($tmpName)) {
                $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                if (!in_array($ext, $allowedExtensions, true) || $fileSize > 10 * 1024 * 1024) {
                    continue;
                }
                $newFileName = 'mach_' . time() . '_' . bin2hex(random_bytes(5)) . '_' . ($i + 1) . '.' . $ext;
                $destination = $uploadDir . $newFileName;
                if (@move_uploaded_file($tmpName, $destination)) {
                    $uploadedImageUrls[] = '/assets/images/uploads/' . $newFileName;
                }
            }
        }
    }

    return ['urls' => $uploadedImageUrls, 'error' => ''];
}

/**
 * Optionally process technical brochure upload (`technical_pdf`).
 */
function processSellerPdfUpload(array $files): string {
    if (
        !isset($files['technical_pdf']) ||
        ($files['technical_pdf']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK ||
        empty($files['technical_pdf']['tmp_name']) ||
        !is_uploaded_file($files['technical_pdf']['tmp_name'])
    ) {
        return '';
    }
    $ext = strtolower(pathinfo((string)($files['technical_pdf']['name'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($ext, ['pdf', 'doc', 'docx'], true) || intval($files['technical_pdf']['size'] ?? 0) > 20 * 1024 * 1024) {
        return '';
    }
    $uploadDir = __DIR__ . '/../assets/images/uploads/';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0777, true);
    }
    $destName = 'brochure_' . time() . '_' . substr(md5(uniqid((string)mt_rand(), true)), 0, 6) . '.' . $ext;
    if (@move_uploaded_file($files['technical_pdf']['tmp_name'], $uploadDir . $destName)) {
        return '/assets/images/uploads/' . $destName;
    }
    return '';
}

/**
 * Build aligned, phpMyAdmin-friendly media & feature columns (up to 5 image URLs + numbered highlights) from a product array.
 */
function buildDbReadableProductFields(array $product): array {
    $rawImgs = is_array($product['images'] ?? null) ? array_values(array_filter(array_map('strval', $product['images']))) : [];
    $normImgs = [];
    foreach ($rawImgs as $img) {
        $normImgs[] = '/' . ltrim(trim($img), '/');
        if (count($normImgs) >= 5) {
            break;
        }
    }
    $imgLines = [];
    foreach ($normImgs as $idx => $url) {
        $imgLines[] = ($idx + 1) . '. ' . $url;
    }

    $rawFeats = is_array($product['features'] ?? null) ? array_values(array_filter(array_map('trim', array_map('strval', $product['features'])))) : [];
    $featLines = [];
    foreach ($rawFeats as $idx => $f) {
        $featLines[] = ($idx + 1) . '. ' . $f;
    }

    $specs = is_array($product['specs'] ?? null) ? $product['specs'] : [];
    $seller = is_array($product['seller'] ?? null) ? $product['seller'] : [];

    return [
        'images_arr'           => $normImgs,
        'image_count'          => count($normImgs),
        'image_1'              => $normImgs[0] ?? null,
        'image_2'              => $normImgs[1] ?? null,
        'image_3'              => $normImgs[2] ?? null,
        'image_4'              => $normImgs[3] ?? null,
        'image_5'              => $normImgs[4] ?? null,
        'images_text'          => implode("\n", $imgLines),
        'images_json'          => json_encode($normImgs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'features_text'        => implode("\n", $featLines),
        'features_json'        => json_encode($rawFeats, JSON_UNESCAPED_UNICODE),
        'specs_json'           => json_encode($specs, JSON_UNESCAPED_UNICODE),
        'manufacturer'         => trim((string)($product['manufacturer'] ?? ($specs['Manufacturer'] ?? ($product['brand'] ?? '')))),
        'manufacturer_country' => trim((string)($product['manufacturer_country'] ?? ($specs['Manufacturer Country'] ?? ''))),
        'quantity'             => trim((string)($product['quantity'] ?? ($specs['Available Quantity'] ?? '1'))),
        'production_capacity'  => trim((string)($product['production_capacity'] ?? ($specs['Production Capacity'] ?? ''))),
        'voltage'              => trim((string)($product['voltage'] ?? ($specs['Voltage / Frequency'] ?? ''))),
        'price_type'           => trim((string)($product['price_type'] ?? ($specs['Price Type'] ?? 'Negotiable'))),
        'shipping_terms'       => trim((string)($product['shipping_terms'] ?? ($specs['Shipping Terms'] ?? 'Ex-Works'))),
        'state'                => trim((string)($product['state'] ?? '')),
        'plant_address'        => trim((string)($product['plant_address'] ?? ($specs['Plant Address'] ?? ''))),
        'seller_company'       => trim((string)($product['seller_company'] ?? ($seller['name'] ?? ''))),
        'seller_location'      => trim((string)($product['seller_location'] ?? ($seller['location'] ?? ''))),
        'contact_person'       => trim((string)($product['contact_person'] ?? ($seller['contact_person'] ?? ($seller['contact'] ?? '')))),
        'seller_phone'         => trim((string)($product['seller_phone'] ?? ($seller['phone'] ?? ''))),
        'seller_email'         => trim((string)($product['seller_email'] ?? ($seller['email'] ?? ''))),
        'technical_pdf'        => trim((string)($product['technical_pdf'] ?? ''))
    ];
}

/**
 * Upsert a seller product into MySQL `seller_products` with all aligned columns cleanly populated.
 */
function syncSellerProductRowInDb(PDO $pdo, array $product, string $status): bool {
    $ref = (string)($product['product_ref'] ?? '');
    if ($ref === '') {
        return false;
    }
    $db = buildDbReadableProductFields($product);
    try {
        $stmt = $pdo->prepare("
            INSERT INTO `seller_products` (
                `product_ref`, `slug`, `user_id`, `status`,
                `title`, `brand`, `manufacturer`, `manufacturer_country`, `model`,
                `category`, `equipment_type`, `year`, `date_of_mfg`, `quantity`,
                `condition_state`, `hours_run`, `power_test`,
                `capacity`, `production_capacity`, `stroke_length`, `speed_spm`, `die_height`,
                `motor_power`, `voltage`, `machine_weight`, `dimensions`,
                `currency_origin`, `value_raw`, `price_inr`, `price_usd`, `price_type`, `shipping_terms`,
                `country`, `state`, `city`, `plant_address`,
                `short_desc`, `detailed_desc`, `features_text`, `features_json`,
                `image_count`, `image_1`, `image_2`, `image_3`, `image_4`, `image_5`,
                `images_text`, `images_json`, `technical_pdf`,
                `seller_company`, `seller_location`, `contact_person`, `seller_phone`, `seller_email`,
                `rejection_reason`, `approved_at`, `approved_by`
            ) VALUES (
                ?, ?, ?, ?,
                ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?,
                ?, ?, ?,
                ?, ?, ?, ?, ?,
                ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?,
                ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?,
                ?, ?, ?, ?, ?,
                ?, ?, ?
            )
            ON DUPLICATE KEY UPDATE
                `slug` = VALUES(`slug`),
                `status` = VALUES(`status`),
                `title` = VALUES(`title`),
                `brand` = VALUES(`brand`),
                `manufacturer` = VALUES(`manufacturer`),
                `manufacturer_country` = VALUES(`manufacturer_country`),
                `model` = VALUES(`model`),
                `category` = VALUES(`category`),
                `equipment_type` = VALUES(`equipment_type`),
                `year` = VALUES(`year`),
                `date_of_mfg` = VALUES(`date_of_mfg`),
                `quantity` = VALUES(`quantity`),
                `condition_state` = VALUES(`condition_state`),
                `hours_run` = VALUES(`hours_run`),
                `power_test` = VALUES(`power_test`),
                `capacity` = VALUES(`capacity`),
                `production_capacity` = VALUES(`production_capacity`),
                `stroke_length` = VALUES(`stroke_length`),
                `speed_spm` = VALUES(`speed_spm`),
                `die_height` = VALUES(`die_height`),
                `motor_power` = VALUES(`motor_power`),
                `voltage` = VALUES(`voltage`),
                `machine_weight` = VALUES(`machine_weight`),
                `dimensions` = VALUES(`dimensions`),
                `currency_origin` = VALUES(`currency_origin`),
                `value_raw` = VALUES(`value_raw`),
                `price_inr` = VALUES(`price_inr`),
                `price_usd` = VALUES(`price_usd`),
                `price_type` = VALUES(`price_type`),
                `shipping_terms` = VALUES(`shipping_terms`),
                `country` = VALUES(`country`),
                `state` = VALUES(`state`),
                `city` = VALUES(`city`),
                `plant_address` = VALUES(`plant_address`),
                `short_desc` = VALUES(`short_desc`),
                `detailed_desc` = VALUES(`detailed_desc`),
                `features_text` = VALUES(`features_text`),
                `features_json` = VALUES(`features_json`),
                `image_count` = VALUES(`image_count`),
                `image_1` = VALUES(`image_1`),
                `image_2` = VALUES(`image_2`),
                `image_3` = VALUES(`image_3`),
                `image_4` = VALUES(`image_4`),
                `image_5` = VALUES(`image_5`),
                `images_text` = VALUES(`images_text`),
                `images_json` = VALUES(`images_json`),
                `technical_pdf` = VALUES(`technical_pdf`),
                `seller_company` = VALUES(`seller_company`),
                `seller_location` = VALUES(`seller_location`),
                `contact_person` = VALUES(`contact_person`),
                `seller_phone` = VALUES(`seller_phone`),
                `seller_email` = VALUES(`seller_email`),
                `rejection_reason` = VALUES(`rejection_reason`),
                `approved_at` = VALUES(`approved_at`),
                `approved_by` = VALUES(`approved_by`)
        ");
        return $stmt->execute([
            $ref,
            (string)($product['slug'] ?? ''),
            (string)($product['user_id'] ?? 'usr-seller-01'),
            $status,
            (string)($product['title'] ?? ''),
            (string)($product['brand'] ?? ''),
            $db['manufacturer'],
            $db['manufacturer_country'],
            (string)($product['model'] ?? ''),
            (string)($product['category'] ?? ''),
            (string)($product['equipment_type'] ?? ($product['category'] ?? '')),
            (string)($product['year'] ?? ''),
            (string)($product['date_of_mfg'] ?? ''),
            $db['quantity'],
            (string)($product['condition_state'] ?? ($product['condition'] ?? 'Used')),
            (string)($product['hours_run'] ?? ''),
            (string)($product['power_test'] ?? ''),
            (string)($product['capacity'] ?? ''),
            $db['production_capacity'],
            (string)($product['stroke_length'] ?? ''),
            (string)($product['speed_spm'] ?? ''),
            (string)($product['die_height'] ?? ''),
            (string)($product['motor_power'] ?? ''),
            $db['voltage'],
            (string)($product['machine_weight'] ?? ''),
            (string)($product['dimensions'] ?? ''),
            (string)($product['currency_origin'] ?? 'INR'),
            (string)($product['value_raw'] ?? ''),
            floatval($product['price'] ?? 0),
            floatval($product['price_usd'] ?? 0),
            $db['price_type'],
            $db['shipping_terms'],
            (string)($product['country'] ?? ''),
            $db['state'],
            (string)($product['city'] ?? ''),
            $db['plant_address'],
            (string)($product['short_desc'] ?? ''),
            (string)($product['detailed_desc'] ?? ''),
            $db['features_text'],
            $db['features_json'],
            $db['image_count'],
            $db['image_1'],
            $db['image_2'],
            $db['image_3'],
            $db['image_4'],
            $db['image_5'],
            $db['images_text'],
            $db['images_json'],
            $db['technical_pdf'],
            $db['seller_company'],
            $db['seller_location'],
            $db['contact_person'],
            $db['seller_phone'],
            $db['seller_email'],
            $status === 'rejected' ? ($product['rejection_reason'] ?? null) : null,
            $status === 'active' ? ($product['approved_at'] ?? date('Y-m-d H:i:s T')) : null,
            $status === 'active' ? ($product['approved_by'] ?? 'joulemachinehub@gmail.com') : null
        ]);
    } catch (Throwable $e) {
        error_log("syncSellerProductRowInDb failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Upsert a published/updated machine into the central `machines` table with clean readable columns.
 */
function upsertLiveMachineRowInDb(PDO $pdo, array $product, string $status = 'active'): bool {
    $machineId = (string)($product['id'] ?? ($product['product_ref'] ?? ''));
    if ($machineId === '') {
        return false;
    }
    $db = buildDbReadableProductFields($product);
    $brand = trim((string)($product['brand'] ?? 'Industrial'));
    $model = trim((string)($product['model'] ?? 'Equipment'));
    $title = trim((string)($product['title'] ?? ($brand . ' ' . $model)));
    $slug = (string)($product['slug'] ?? ('used-' . strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $brand . '-' . $model . '-' . $machineId))));
    $priceInr = floatval($product['price'] ?? 0);
    $priceUsd = floatval($product['price_usd'] ?? 0);
    if ($priceUsd <= 0 && $priceInr > 0) {
        $priceUsd = round($priceInr / 85, 2);
    } elseif ($priceInr <= 0 && $priceUsd > 0) {
        $priceInr = round($priceUsd * 85, 2);
    }
    $geo = buildCountryFlagMeta((string)($product['country'] ?? 'India'));
    $sellerPayload = is_array($product['seller'] ?? null) ? $product['seller'] : [
        'name'           => $db['seller_company'] ?: 'Verified Seller',
        'location'       => $db['seller_location'],
        'contact_person' => $db['contact_person'] ?: 'Sales Desk',
        'phone'          => $db['seller_phone'],
        'email'          => $db['seller_email'],
        'verified'       => true,
        'rating'         => 5.0
    ];

    try {
        $stmt = $pdo->prepare("
            INSERT INTO `machines` (
                `id`, `product_ref`, `slug`, `title`, `brand`, `manufacturer`, `manufacturer_country`, `model`,
                `category`, `equipment_type`, `year`, `quantity`,
                `price_inr`, `price_usd`, `currency_origin`, `value_raw`, `price_type`, `shipping_terms`,
                `condition_state`, `hours_run`, `production_capacity`, `voltage`,
                `city`, `state`, `country`, `country_code`, `flag`, `plant_address`,
                `image_count`, `image_1`, `image_2`, `image_3`, `image_4`, `image_5`,
                `images_text`, `images_json`, `specs_json`, `features_text`, `features_json`,
                `short_desc`, `detailed_desc`, `technical_pdf`,
                `seller_company`, `contact_person`, `seller_phone`, `seller_email`, `seller_json`, `status`
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?,
                ?, ?, ?,
                ?, ?, ?, ?, ?, ?
            )
            ON DUPLICATE KEY UPDATE
                `product_ref` = VALUES(`product_ref`),
                `title` = VALUES(`title`),
                `brand` = VALUES(`brand`),
                `manufacturer` = VALUES(`manufacturer`),
                `manufacturer_country` = VALUES(`manufacturer_country`),
                `model` = VALUES(`model`),
                `category` = VALUES(`category`),
                `equipment_type` = VALUES(`equipment_type`),
                `year` = VALUES(`year`),
                `quantity` = VALUES(`quantity`),
                `price_inr` = VALUES(`price_inr`),
                `price_usd` = VALUES(`price_usd`),
                `currency_origin` = VALUES(`currency_origin`),
                `value_raw` = VALUES(`value_raw`),
                `price_type` = VALUES(`price_type`),
                `shipping_terms` = VALUES(`shipping_terms`),
                `condition_state` = VALUES(`condition_state`),
                `hours_run` = VALUES(`hours_run`),
                `production_capacity` = VALUES(`production_capacity`),
                `voltage` = VALUES(`voltage`),
                `city` = VALUES(`city`),
                `state` = VALUES(`state`),
                `country` = VALUES(`country`),
                `country_code` = VALUES(`country_code`),
                `flag` = VALUES(`flag`),
                `plant_address` = VALUES(`plant_address`),
                `image_count` = VALUES(`image_count`),
                `image_1` = VALUES(`image_1`),
                `image_2` = VALUES(`image_2`),
                `image_3` = VALUES(`image_3`),
                `image_4` = VALUES(`image_4`),
                `image_5` = VALUES(`image_5`),
                `images_text` = VALUES(`images_text`),
                `images_json` = VALUES(`images_json`),
                `specs_json` = VALUES(`specs_json`),
                `features_text` = VALUES(`features_text`),
                `features_json` = VALUES(`features_json`),
                `short_desc` = VALUES(`short_desc`),
                `detailed_desc` = VALUES(`detailed_desc`),
                `technical_pdf` = VALUES(`technical_pdf`),
                `seller_company` = VALUES(`seller_company`),
                `contact_person` = VALUES(`contact_person`),
                `seller_phone` = VALUES(`seller_phone`),
                `seller_email` = VALUES(`seller_email`),
                `seller_json` = VALUES(`seller_json`),
                `status` = VALUES(`status`),
                `updated_at` = NOW()
        ");
        return $stmt->execute([
            $machineId,
            (string)($product['product_ref'] ?? ''),
            $slug,
            $title,
            $brand,
            $db['manufacturer'],
            $db['manufacturer_country'],
            $model,
            (string)($product['category'] ?? 'Industrial Machinery'),
            (string)($product['equipment_type'] ?? ($product['category'] ?? 'Industrial Machine')),
            intval($product['year'] ?? date('Y')),
            $db['quantity'],
            $priceInr,
            $priceUsd,
            (string)($product['currency_origin'] ?? 'USD'),
            (string)($product['value_raw'] ?? ('$' . number_format($priceUsd) . ' USD')),
            $db['price_type'],
            $db['shipping_terms'],
            (string)($product['condition_state'] ?? ($product['condition'] ?? 'Used')),
            (string)($product['hours_run'] ?? 'Plant Maintained'),
            $db['production_capacity'],
            $db['voltage'],
            (string)($product['city'] ?? 'Chennai'),
            $db['state'],
            (string)($product['country'] ?? 'India'),
            (string)($product['country_code'] ?? $geo['code']),
            (string)($product['flag'] ?? $geo['flag']),
            $db['plant_address'],
            $db['image_count'],
            $db['image_1'],
            $db['image_2'],
            $db['image_3'],
            $db['image_4'],
            $db['image_5'],
            $db['images_text'],
            $db['images_json'],
            $db['specs_json'],
            $db['features_text'],
            $db['features_json'],
            (string)($product['short_desc'] ?? ''),
            (string)($product['detailed_desc'] ?? ''),
            $db['technical_pdf'],
            $db['seller_company'],
            $db['contact_person'],
            $db['seller_phone'],
            $db['seller_email'],
            json_encode($sellerPayload, JSON_UNESCAPED_UNICODE),
            $status
        ]);
    } catch (Throwable $e) {
        error_log("upsertLiveMachineRowInDb failed: " . $e->getMessage());
        return false;
    }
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
    // 1. Validate 100% Mandatory Fields
    $valError = validateSellerProductFields($data);
    if ($valError !== null) {
        return ['success' => false, 'message' => $valError];
    }

    // 2. Validate Image Uploads (Strict 5-image maximum per product; video disabled)
    $maxImagesAllowed = max(1, min(5, intval($data['_photo_limit'] ?? 5)));
    $imgResult = processSellerImageUploads($files, $maxImagesAllowed);
    if ($imgResult['error'] !== '') {
        return ['success' => false, 'message' => $imgResult['error']];
    }
    $uploadedImageUrls = $imgResult['urls'];

    // Require at least one genuine uploaded photo
    if (empty($uploadedImageUrls)) {
        if (!empty($data['fallback_image_url'])) {
            $uploadedImageUrls[] = '/' . ltrim(trim((string)$data['fallback_image_url']), '/');
        } else {
            return [
                'success' => false,
                'message' => 'Mandatory: Please upload at least 1 machine photograph (JPG, PNG, or WEBP).'
            ];
        }
    }

    $pdfUrl = processSellerPdfUpload($files);

    // 3. Assemble Features JSON
    $features = [
        trim((string)$data['feature_1']),
        trim((string)$data['feature_2']),
        trim((string)$data['feature_3']),
        trim((string)$data['feature_4'])
    ];
    if (!empty($data['extra_features'])) {
        $extra = array_filter(array_map('trim', explode("\n", (string)$data['extra_features'])));
        $features = array_merge($features, $extra);
    }
    $features = array_values(array_unique(array_filter($features)));

    // 4. Generate Collision-Proof Product Reference, Pricing & Identifiers
    $productRef = 'JMH-SEL-' . strtoupper(bin2hex(random_bytes(4)));
    $userId = !empty($user['user_id']) ? $user['user_id'] : (!empty($user['id']) ? $user['id'] : 'usr-seller-01');

    $pricing = normalizeSellerPricing($data);
    $priceUsd = $pricing['price_usd'];
    $priceInr = $pricing['price'];
    $priceDisplay = $pricing['price_display'];

    $brand = trim((string)$data['brand']);
    $manufacturer = trim((string)($data['manufacturer'] ?? $brand));
    $manufacturerCountry = trim((string)($data['manufacturer_country'] ?? ''));
    $model = trim((string)$data['model']);
    $rawTitle = trim((string)$data['title']);
    if (stripos($rawTitle, 'Used ') !== 0) {
        $cleanTitle = 'Used ' . ltrim(preg_replace('/^(\s*[\/\-]\s*|\s*(Second Hand|Used|Old|Imported)\s*)+/i', '', $rawTitle));
    } else {
        $cleanTitle = $rawTitle;
    }

    // Generate unique ID and unique SEO slug
    $id = jmhUniqueId('sp');
    $slugBase = 'used-' . strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $brand . '-' . $model . '-' . substr($cleanTitle, 0, 35)));
    $slug = ensureUniqueMachineSlug($slugBase, $productRef);

    // Enforce admin approval gate: only admins publish immediately; sellers enter 'pending_approval' (unless saved as draft)
    $isAdminUploader = function_exists('isAdmin') && isAdmin();
    $requestedStatus = strtolower(trim((string)($data['status'] ?? 'pending_approval')));
    if ($requestedStatus === 'draft') {
        $finalStatus = 'draft';
    } elseif ($isAdminUploader) {
        $finalStatus = 'active';
    } else {
        $finalStatus = 'pending_approval';
    }

    $geoMeta = buildCountryFlagMeta((string)($data['country'] ?? ''));
    $specs = buildSellerProductSpecs($data);

    // Build Seller Entity
    $sellerCompany = trim((string)$data['seller_company']);
    $sellerLocation = trim((string)$data['seller_location']);
    $contactPerson = trim((string)$data['contact_person']);
    $sellerPhone = trim((string)$data['seller_phone']);
    $sellerEmail = trim((string)$data['seller_email']);
    $sellerEntity = [
        'name'         => $sellerCompany,
        'location'     => $sellerLocation,
        'contact'      => $contactPerson,
        'phone'        => $sellerPhone,
        'email'        => $sellerEmail,
        'verified'     => true,
        'rating'       => 5.0,
        'deals_closed' => 18
    ];

    $formattedImages = array_map(static fn($img) => '/' . ltrim((string)$img, '/'), $uploadedImageUrls);
    $city = trim((string)$data['city']);
    $state = trim((string)($data['state'] ?? ''));
    $country = trim((string)$data['country']);

    // Prepare Product Record
    $productRecord = [
        'id'                   => $id,
        'product_ref'          => $productRef,
        'slug'                 => $slug,
        'user_id'              => $userId,
        'title'                => $cleanTitle,
        'brand'                => $brand,
        'manufacturer'         => $manufacturer,
        'manufacturer_country' => $manufacturerCountry,
        'model'                => $model,
        'category'             => trim((string)$data['category']),
        'equipment_type'       => trim((string)$data['equipment_type']),
        'year'                 => trim((string)$data['year']),
        'date_of_mfg'          => trim((string)$data['date_of_mfg']),
        'quantity'             => trim((string)$data['quantity']),
        'currency_origin'      => $pricing['currency_origin'],
        'value_raw'            => $pricing['value_raw'],
        'price'                => $priceInr,
        'price_usd'            => $priceUsd,
        'price_display'        => $priceDisplay,
        'price_type'           => trim((string)$data['price_type']),
        'shipping_terms'       => trim((string)$data['shipping_terms']),
        'country'              => $country,
        'state'                => $state,
        'city'                 => $city,
        'country_code'         => $geoMeta['code'],
        'flag'                 => $geoMeta['flag'],
        'location'             => 'Direct Plant Floor • ' . trim($city . ', ' . $country),
        'plant_address'        => trim((string)$data['plant_address']),
        'condition'            => trim((string)$data['condition_state']),
        'condition_state'      => trim((string)$data['condition_state']),
        'hours_run'            => trim((string)$data['hours_run']),
        'power_test'           => trim((string)$data['power_test']),
        'capacity'             => trim((string)$data['capacity']),
        'production_capacity'  => trim((string)$data['production_capacity']),
        'stroke_length'        => trim((string)$data['stroke_length']),
        'speed_spm'            => trim((string)$data['speed_spm']),
        'die_height'           => trim((string)$data['die_height']),
        'motor_power'          => trim((string)$data['motor_power']),
        'voltage'              => trim((string)$data['voltage']),
        'machine_weight'       => trim((string)$data['machine_weight']),
        'dimensions'           => trim((string)$data['dimensions']),
        'short_desc'           => trim((string)$data['short_desc']),
        'detailed_desc'        => trim((string)$data['detailed_desc']),
        'features'             => $features,
        'specs'                => $specs,
        'seller'               => $sellerEntity,
        'images'               => $formattedImages,
        'video_url'            => '',
        'technical_pdf'        => $pdfUrl,
        'seller_company'       => $sellerCompany,
        'seller_location'      => $sellerLocation,
        'contact_person'       => $contactPerson,
        'seller_phone'         => $sellerPhone,
        'seller_email'         => $sellerEmail,
        'status'               => $finalStatus,
        'created_at'           => date('Y-m-d H:i:s')
    ];

    // 5. Save to MySQL Database (`seller_products` table with full aligned columns)
    $dbSaved = false;
    $pdo = getDbConnection();
    if ($pdo) {
        $dbSaved = syncSellerProductRowInDb($pdo, $productRecord, $finalStatus);
    }

    // 6. Atomically Append to `data/seller_products.json` (Concurrency-Safe)
    $jsonFile = __DIR__ . '/../data/seller_products.json';
    jmhMutateJsonFile($jsonFile, static function ($existing) use ($productRecord) {
        if (!is_array($existing)) $existing = [];
        array_unshift($existing, $productRecord);
        return $existing;
    }, []);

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
 * Update an existing seller machinery listing from the Seller Dashboard.
 * Enforces all mandatory website fields and resets non-admin listings to 'pending_approval'.
 */
function updateSellerMachineListing(string $ref, array $data, array $files, array $user): array {
    $ref = trim($ref);
    if ($ref === '') {
        return ['success' => false, 'message' => 'Missing product reference.'];
    }

    $valError = validateSellerProductFields($data);
    if ($valError !== null) {
        return ['success' => false, 'message' => $valError];
    }

    $jsonFile = __DIR__ . '/../data/seller_products.json';
    $existingList = file_exists($jsonFile) ? (json_decode(@file_get_contents($jsonFile), true) ?: []) : [];
    $foundIndex = null;
    $currentProduct = null;
    foreach ($existingList as $idx => $item) {
        if ((string)($item['product_ref'] ?? '') === $ref) {
            $foundIndex = $idx;
            $currentProduct = $item;
            break;
        }
    }

    if (!$currentProduct) {
        $all = getSellerProductsList(null);
        foreach ($all as $item) {
            if ((string)($item['product_ref'] ?? '') === $ref) {
                $currentProduct = $item;
                break;
            }
        }
    }
    if (!$currentProduct) {
        return ['success' => false, 'message' => "Listing #{$ref} was not found."];
    }

    $isAdminActor = function_exists('isAdmin') && isAdmin();
    $userId = (string)($user['user_id'] ?? $user['id'] ?? '');
    $userEmail = strtolower(trim((string)($user['email'] ?? '')));
    if (
        !$isAdminActor &&
        (string)($currentProduct['user_id'] ?? '') !== $userId &&
        strtolower(trim((string)($currentProduct['seller_email'] ?? ''))) !== $userEmail
    ) {
        return ['success' => false, 'message' => 'You do not have permission to edit this listing.'];
    }

    $currentImages = is_array($currentProduct['images'] ?? null) ? $currentProduct['images'] : [];
    $removeList = is_array($data['remove_images'] ?? null) ? array_map('strval', $data['remove_images']) : [];
    $keptImages = [];
    foreach ($currentImages as $img) {
        if (!in_array((string)$img, $removeList, true)) {
            $keptImages[] = '/' . ltrim((string)$img, '/');
        }
    }

    $maxImagesAllowed = max(1, min(5, intval($data['_photo_limit'] ?? 5)));
    $imgUpload = processSellerImageUploads($files, $maxImagesAllowed);
    if ($imgUpload['error'] !== '') {
        return ['success' => false, 'message' => $imgUpload['error']];
    }
    $finalImages = array_values(array_unique(array_merge($keptImages, $imgUpload['urls'])));
    if (count($finalImages) > $maxImagesAllowed) {
        return ['success' => false, 'message' => "Maximum {$maxImagesAllowed} photos allowed per product (video option disabled). Please remove older photos or keep at most {$maxImagesAllowed}."];
    }
    if (empty($finalImages)) {
        return ['success' => false, 'message' => 'Mandatory: At least 1 machine photograph is required.'];
    }

    $pdfUrl = processSellerPdfUpload($files);
    if ($pdfUrl === '') {
        $pdfUrl = (string)($currentProduct['technical_pdf'] ?? '');
    }

    $pricing = normalizeSellerPricing($data);
    $brand = trim((string)$data['brand']);
    $manufacturer = trim((string)$data['manufacturer']);
    $manufacturerCountry = trim((string)$data['manufacturer_country']);
    $model = trim((string)$data['model']);
    $city = trim((string)$data['city']);
    $state = trim((string)$data['state']);
    $country = trim((string)$data['country']);
    $geo = buildCountryFlagMeta($country);

    $features = array_values(array_unique(array_filter([
        trim((string)$data['feature_1']),
        trim((string)$data['feature_2']),
        trim((string)$data['feature_3']),
        trim((string)$data['feature_4'])
    ])));
    $specs = buildSellerProductSpecs($data, is_array($currentProduct['specs'] ?? null) ? $currentProduct['specs'] : []);

    $sellerCompany = trim((string)$data['seller_company']);
    $sellerLocation = trim((string)$data['seller_location']);
    $contactPerson = trim((string)$data['contact_person']);
    $sellerPhone = trim((string)$data['seller_phone']);
    $sellerEmail = trim((string)$data['seller_email']);

    $newStatus = $isAdminActor ? 'active' : 'pending_approval';
    $updated = array_merge($currentProduct, [
        'title'                => trim((string)$data['title']),
        'brand'                => $brand,
        'manufacturer'         => $manufacturer,
        'manufacturer_country' => $manufacturerCountry,
        'model'                => $model,
        'category'             => trim((string)$data['category']),
        'equipment_type'       => trim((string)$data['equipment_type']),
        'year'                 => trim((string)$data['year']),
        'date_of_mfg'          => trim((string)$data['date_of_mfg']),
        'quantity'             => trim((string)$data['quantity']),
        'currency_origin'      => $pricing['currency_origin'],
        'value_raw'            => $pricing['value_raw'],
        'price'                => $pricing['price'],
        'price_usd'            => $pricing['price_usd'],
        'price_display'        => $pricing['price_display'],
        'price_type'           => trim((string)$data['price_type']),
        'shipping_terms'       => trim((string)$data['shipping_terms']),
        'country'              => $country,
        'state'                => $state,
        'city'                 => $city,
        'country_code'         => $geo['code'],
        'flag'                 => $geo['flag'],
        'location'             => 'Direct Plant Floor • ' . trim($city . ', ' . $country),
        'plant_address'        => trim((string)$data['plant_address']),
        'condition'            => trim((string)$data['condition_state']),
        'condition_state'      => trim((string)$data['condition_state']),
        'hours_run'            => trim((string)$data['hours_run']),
        'power_test'           => trim((string)$data['power_test']),
        'capacity'             => trim((string)$data['capacity']),
        'production_capacity'  => trim((string)$data['production_capacity']),
        'stroke_length'        => trim((string)$data['stroke_length']),
        'speed_spm'            => trim((string)$data['speed_spm']),
        'die_height'           => trim((string)$data['die_height']),
        'motor_power'          => trim((string)$data['motor_power']),
        'voltage'              => trim((string)$data['voltage']),
        'machine_weight'       => trim((string)$data['machine_weight']),
        'dimensions'           => trim((string)$data['dimensions']),
        'short_desc'           => trim((string)$data['short_desc']),
        'detailed_desc'        => trim((string)$data['detailed_desc']),
        'features'             => $features,
        'specs'                => $specs,
        'images'               => $finalImages,
        'video_url'            => '',
        'technical_pdf'        => $pdfUrl,
        'seller_company'       => $sellerCompany,
        'seller_location'      => $sellerLocation,
        'contact_person'       => $contactPerson,
        'seller_phone'         => $sellerPhone,
        'seller_email'         => $sellerEmail,
        'seller'               => [
            'name'           => $sellerCompany,
            'location'       => $sellerLocation,
            'contact'        => $contactPerson,
            'contact_person' => $contactPerson,
            'phone'          => $sellerPhone,
            'email'          => $sellerEmail,
            'verified'       => true,
            'rating'         => 5.0
        ],
        'status'               => $newStatus,
        'updated_at'           => date('Y-m-d H:i:s T')
    ]);
    unset($updated['rejection_reason']);

    jmhMutateJsonFile($jsonFile, static function ($list) use ($ref, $updated) {
        if (!is_array($list)) $list = [];
        foreach ($list as $idx => $item) {
            if ((string)($item['product_ref'] ?? '') === $ref || (string)($item['id'] ?? '') === $ref) {
                $list[$idx] = $updated;
                return $list;
            }
        }
        array_unshift($list, $updated);
        return $list;
    }, []);

    $pdo = getDbConnection();
    if ($pdo) {
        syncSellerProductRowInDb($pdo, $updated, $newStatus);
        try {
            $mId = (string)($updated['id'] ?? $ref);
            $st2 = $pdo->prepare("UPDATE `machines` SET `status` = ? WHERE `id` = ?");
            $st2->execute([$newStatus, $mId]);
        } catch (Throwable $e) {
            error_log("Edit machine machines table sync failed: " . $e->getMessage());
        }
    }

    if ($newStatus === 'pending_approval') {
        $customFile = __DIR__ . '/../data/machines_custom.json';
        $mCustomId = (string)($updated['id'] ?? $ref);
        if ($mCustomId !== '' && file_exists($customFile)) {
            jmhMutateJsonFile($customFile, static function ($custom) use ($mCustomId) {
                if (!is_array($custom)) $custom = [];
                unset($custom[$mCustomId]);
                return $custom;
            }, []);
        }
        notifyAdminProductPendingApproval($updated, 'product_updated');
    } else {
        $customFile = __DIR__ . '/../data/machines_custom.json';
        $mCustomId = (string)($updated['id'] ?? $ref);
        jmhMutateJsonFile($customFile, static function ($custom) use ($mCustomId, $updated) {
            if (!is_array($custom)) $custom = [];
            $custom[$mCustomId] = $updated;
            return $custom;
        }, []);
    }

    regenerateStaticSitemap();
    if (function_exists('logUserActivity')) {
        logUserActivity('product', 'machine_edited', "Edited machine listing: {$updated['title']}", "Ref: #{$ref} | Status: {$newStatus}", $user, $ref);
    }

    return [
        'success' => true,
        'status'  => $newStatus,
        'product' => $updated,
        'message' => ($newStatus === 'pending_approval')
            ? 'Machinery listing updated and submitted for Admin approval! Notification sent to Admin.'
            : 'Machinery listing updated live!'
    ];
}

/**
 * Apply full Admin edits (any product property, specs, features, seller fields, or images) to a product record.
 */
function applyAdminEditsToProductArray(array $product, array $edits): array {
    $scalarFields = [
        'title', 'brand', 'manufacturer', 'manufacturer_country', 'model',
        'category', 'equipment_type', 'year', 'date_of_mfg', 'quantity',
        'currency_origin', 'value_raw', 'price_type', 'shipping_terms',
        'country', 'state', 'city', 'plant_address',
        'hours_run', 'power_test',
        'capacity', 'production_capacity', 'stroke_length', 'speed_spm',
        'die_height', 'motor_power', 'voltage', 'machine_weight', 'dimensions',
        'short_desc', 'detailed_desc', 'video_url',
        'seller_company', 'seller_location', 'contact_person', 'seller_phone', 'seller_email'
    ];
    foreach ($scalarFields as $field) {
        if (array_key_exists($field, $edits)) {
            $val = trim((string)$edits[$field]);
            if ($val !== '' || in_array($field, ['video_url', 'state', 'plant_address', 'short_desc'], true)) {
                $product[$field] = $val;
            }
        }
    }

    if (array_key_exists('condition', $edits) && trim((string)$edits['condition']) !== '') {
        $product['condition'] = trim((string)$edits['condition']);
        $product['condition_state'] = $product['condition'];
    } elseif (array_key_exists('condition_state', $edits) && trim((string)$edits['condition_state']) !== '') {
        $product['condition'] = trim((string)$edits['condition_state']);
        $product['condition_state'] = $product['condition'];
    }

    $priceChanged = false;
    if (isset($edits['price']) && is_numeric($edits['price']) && floatval($edits['price']) > 0) {
        $product['price'] = floatval($edits['price']);
        $priceChanged = true;
    }
    if (isset($edits['price_usd']) && is_numeric($edits['price_usd']) && floatval($edits['price_usd']) > 0) {
        $product['price_usd'] = floatval($edits['price_usd']);
        $priceChanged = true;
    }
    if ($priceChanged) {
        $pInr = floatval($product['price'] ?? 0);
        $pUsd = floatval($product['price_usd'] ?? 0);
        if ($pInr <= 0 && $pUsd > 0) {
            $pInr = round($pUsd * 85);
        } elseif ($pUsd <= 0 && $pInr > 0) {
            $pUsd = round($pInr / 85, 2);
        }
        $product['price'] = $pInr;
        $product['price_usd'] = $pUsd;
        $product['price_display'] = '$' . number_format($pUsd) . ' USD (₹' . number_format($pInr / 100000, 2) . ' Lakhs)';
        if (empty($edits['value_raw'])) {
            $curr = strtoupper((string)($product['currency_origin'] ?? 'INR'));
            $product['value_raw'] = ($curr === 'USD')
                ? ('USD ' . number_format($pUsd))
                : ('INR ' . number_format($pInr));
        }
    }

    if (isset($edits['features']) && is_array($edits['features'])) {
        $product['features'] = array_values(array_filter(array_map('trim', $edits['features'])));
    } elseif (isset($edits['features_text'])) {
        $lines = preg_split('/\r\n|\r|\n/', (string)$edits['features_text']);
        $product['features'] = array_values(array_filter(array_map('trim', $lines)));
    } elseif (isset($edits['feature_1']) || isset($edits['feature_2']) || isset($edits['feature_3']) || isset($edits['feature_4'])) {
        $product['features'] = array_values(array_filter([
            trim((string)($edits['feature_1'] ?? '')),
            trim((string)($edits['feature_2'] ?? '')),
            trim((string)($edits['feature_3'] ?? '')),
            trim((string)($edits['feature_4'] ?? ''))
        ]));
    }

    $specs = is_array($product['specs'] ?? null) ? $product['specs'] : [];
    if (isset($edits['specs']) && is_array($edits['specs'])) {
        foreach ($edits['specs'] as $sk => $sv) {
            $skClean = trim((string)$sk);
            $svClean = trim((string)$sv);
            if ($skClean !== '') {
                if ($svClean === '') {
                    unset($specs[$skClean]);
                } else {
                    $specs[$skClean] = $svClean;
                }
            }
        }
    } elseif (isset($edits['specs_text']) && trim((string)$edits['specs_text']) !== '') {
        $parsedSpecs = [];
        foreach (preg_split('/\r\n|\r|\n/', (string)$edits['specs_text']) as $line) {
            if (str_contains($line, ':')) {
                [$k, $v] = array_map('trim', explode(':', $line, 2));
                if ($k !== '' && $v !== '') {
                    $parsedSpecs[$k] = $v;
                }
            }
        }
        if (!empty($parsedSpecs)) {
            $specs = $parsedSpecs;
        }
    }
    if (isset($edits['extra_specs_text'])) {
        // When Admin submits Additional Custom Specs box, replace custom rows cleanly while keeping core specs
        $specs = [];
        foreach (preg_split('/\r\n|\r|\n/', (string)$edits['extra_specs_text']) as $line) {
            if (str_contains($line, ':')) {
                [$k, $v] = array_map('trim', explode(':', $line, 2));
                if ($k !== '' && $v !== '') {
                    $specs[$k] = $v;
                }
            }
        }
    }
    $product['specs'] = buildSellerProductSpecs($product, $specs);

    if (isset($edits['images']) && is_array($edits['images'])) {
        $imgs = array_values(array_filter(array_map(static fn($u) => '/' . ltrim(trim((string)$u), '/'), $edits['images'])));
        if (!empty($imgs)) {
            $product['images'] = $imgs;
        }
    } elseif (isset($edits['images_text']) && trim((string)$edits['images_text']) !== '') {
        $lines = preg_split('/\r\n|\r|\n/', (string)$edits['images_text']);
        $imgs = array_values(array_filter(array_map(static fn($u) => trim((string)$u) !== '' ? '/' . ltrim(trim((string)$u), '/') : '', $lines)));
        if (!empty($imgs)) {
            $product['images'] = $imgs;
        }
    }

    $geo = buildCountryFlagMeta((string)($product['country'] ?? 'India'));
    $product['country_code'] = $geo['code'];
    $product['flag'] = $geo['flag'];
    $city = trim((string)($product['city'] ?? ''));
    $country = trim((string)($product['country'] ?? ''));
    if ($city !== '' || $country !== '') {
        $product['location'] = 'Direct Plant Floor • ' . trim($city . ($city !== '' && $country !== '' ? ', ' : '') . $country);
    }

    $existingSeller = is_array($product['seller'] ?? null) ? $product['seller'] : [];
    $product['seller'] = array_merge($existingSeller, array_filter([
        'name'           => $product['seller_company'] ?? ($existingSeller['name'] ?? ''),
        'location'       => $product['seller_location'] ?? ($existingSeller['location'] ?? ''),
        'contact'        => $product['contact_person'] ?? ($existingSeller['contact'] ?? ''),
        'contact_person' => $product['contact_person'] ?? ($existingSeller['contact_person'] ?? ''),
        'phone'          => $product['seller_phone'] ?? ($existingSeller['phone'] ?? ''),
        'email'          => $product['seller_email'] ?? ($existingSeller['email'] ?? '')
    ], static fn($v) => trim((string)$v) !== ''));

    return $product;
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
        $product = applyAdminEditsToProductArray($product, $edits);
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
    if ($priceUsd > 0) {
        $product['price_display'] = '$' . number_format($priceUsd) . ' USD (₹' . number_format($priceInr / 100000, 2) . ' Lakhs)';
    }

    $geo = buildCountryFlagMeta((string)($product['country'] ?? 'India'));
    $product['country_code'] = $geo['code'];
    $product['flag'] = $geo['flag'];

    if (empty($product['images']) || !is_array($product['images'])) {
        $product['images'] = ['/assets/images/logo.png'];
    }
    $product['specs'] = buildSellerProductSpecs($product, is_array($product['specs'] ?? null) ? $product['specs'] : []);
    if (empty($product['seller']) || !is_array($product['seller'])) {
        $product['seller'] = [
            'name'           => $product['seller_company'] ?? 'Verified Seller',
            'location'       => $product['seller_location'] ?? '',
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

    // Atomically save into `data/seller_products.json`
    $targetRef = (string)($product['product_ref'] ?? $refOrId);
    $targetId = (string)($product['id'] ?? $targetRef);
    jmhMutateJsonFile($jsonFile, static function ($list) use ($targetRef, $targetId, $product) {
        if (!is_array($list)) $list = [];
        foreach ($list as $idx => $item) {
            if ((string)($item['product_ref'] ?? '') === $targetRef || (string)($item['id'] ?? '') === $targetId) {
                $list[$idx] = $product;
                return $list;
            }
        }
        array_unshift($list, $product);
        return $list;
    }, []);

    // Sync MySQL (`seller_products` + `machines` live catalog table)
    if ($pdo) {
        syncSellerProductRowInDb($pdo, $product, 'active');
        upsertLiveMachineRowInDb($pdo, $product, 'active');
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
    $product = null;
    $rejectedAt = date('Y-m-d H:i:s T');
    jmhMutateJsonFile($jsonFile, static function ($list) use ($refOrId, $cleanReason, $rejectedBy, $rejectedAt, &$product) {
        if (!is_array($list)) $list = [];
        $found = false;
        foreach ($list as &$item) {
            if ((string)($item['product_ref'] ?? '') === $refOrId || (string)($item['id'] ?? '') === $refOrId) {
                $item['status'] = 'rejected';
                $item['rejection_reason'] = $cleanReason;
                $item['rejected_at'] = $rejectedAt;
                $item['rejected_by'] = $rejectedBy;
                $product = $item;
                $found = true;
                break;
            }
        }
        unset($item);
        return $found ? $list : ['__jmh_abort' => true, 'result' => false];
    }, []);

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
