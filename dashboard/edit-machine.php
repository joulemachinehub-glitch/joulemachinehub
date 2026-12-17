<?php
$pageTitle = "Edit Machine Listing";
require_once __DIR__ . '/header.php';

$ref = trim($_GET['ref'] ?? '');
$allProducts = getSellerProductsList(null);
$machine = null;
$userEmailLower = strtolower(trim((string)($currentUser['email'] ?? '')));

foreach ($allProducts as $p) {
    if ((string)($p['product_ref'] ?? '') !== $ref) {
        continue;
    }
    $ownerMatches = ((string)($p['user_id'] ?? '') === $userId)
        || (empty($p['user_id']))
        || ($userEmailLower !== '' && strtolower(trim((string)($p['seller_email'] ?? ''))) === $userEmailLower)
        || (function_exists('isAdmin') && isAdmin());
    if ($ownerMatches) {
        $machine = $p;
        break;
    }
}

if (!$machine) {
    header('Location: my-machines.php');
    exit;
}

$error = '';
$success = '';

// Hydrate initial form values from existing product record (including specs & features arrays)
$buildEditFormValues = static function (array $m, array $user): array {
    $feats = is_array($m['features'] ?? null) ? array_values($m['features']) : [];
    $specs = is_array($m['specs'] ?? null) ? $m['specs'] : [];
    $numericPrice = preg_replace('/[^0-9.]/', '', (string)($m['value_raw'] ?? ($m['price'] ?? '')));
    if ($numericPrice === '' && !empty($m['price'])) {
        $numericPrice = (string)$m['price'];
    }
    return [
        'title'                => (string)($m['title'] ?? ''),
        'category'             => (string)($m['category'] ?? ''),
        'equipment_type'       => (string)($m['equipment_type'] ?? ($specs['Equipment Type'] ?? ($m['category'] ?? ''))),
        'brand'                => (string)($m['brand'] ?? ''),
        'manufacturer'         => (string)($m['manufacturer'] ?? ($specs['Manufacturer'] ?? ($m['brand'] ?? ''))),
        'manufacturer_country' => (string)($m['manufacturer_country'] ?? ($specs['Manufacturer Country'] ?? '')),
        'model'                => (string)($m['model'] ?? ''),
        'condition_state'      => (string)($m['condition_state'] ?? ($m['condition'] ?? 'Used')),
        'year'                 => (string)($m['year'] ?? ''),
        'date_of_mfg'          => (string)($m['date_of_mfg'] ?? ($specs['Date of Manufacture'] ?? ($m['year'] ?? ''))),
        'quantity'             => (string)($m['quantity'] ?? ($specs['Available Quantity'] ?? '1')),
        'hours_run'            => (string)($m['hours_run'] ?? ($specs['Running Hours'] ?? '')),
        'power_test'           => (string)($m['power_test'] ?? ($specs['Power Test'] ?? 'Yes - Running Under Power')),
        'capacity'             => (string)($m['capacity'] ?? ($specs['Capacity'] ?? '')),
        'production_capacity'  => (string)($m['production_capacity'] ?? ($specs['Production Capacity'] ?? '')),
        'motor_power'          => (string)($m['motor_power'] ?? ($specs['Main Motor Power'] ?? '')),
        'voltage'              => (string)($m['voltage'] ?? ($specs['Voltage / Frequency'] ?? '')),
        'speed_spm'            => (string)($m['speed_spm'] ?? ($specs['Operating Speed'] ?? '')),
        'stroke_length'        => (string)($m['stroke_length'] ?? ($specs['Slide Stroke'] ?? '')),
        'die_height'           => (string)($m['die_height'] ?? ($specs['Die Height'] ?? '')),
        'machine_weight'       => (string)($m['machine_weight'] ?? ($specs['Machine Weight'] ?? '')),
        'dimensions'           => (string)($m['dimensions'] ?? ($specs['Dimensions'] ?? '')),
        'short_desc'           => (string)($m['short_desc'] ?? ''),
        'detailed_desc'        => (string)($m['detailed_desc'] ?? ''),
        'feature_1'            => (string)($feats[0] ?? ''),
        'feature_2'            => (string)($feats[1] ?? ''),
        'feature_3'            => (string)($feats[2] ?? ''),
        'feature_4'            => (string)($feats[3] ?? ''),
        'price'                => $numericPrice,
        'currency_origin'      => (string)($m['currency_origin'] ?? 'INR'),
        'price_usd'            => (string)($m['price_usd'] ?? ''),
        'price_type'           => (string)($m['price_type'] ?? ($specs['Price Type'] ?? 'Negotiable')),
        'shipping_terms'       => (string)($m['shipping_terms'] ?? ($specs['Shipping Terms'] ?? 'Ex-Works (Plant Floor)')),
        'country'              => (string)($m['country'] ?? 'India'),
        'state'                => (string)($m['state'] ?? ''),
        'city'                 => (string)($m['city'] ?? ''),
        'plant_address'        => (string)($m['plant_address'] ?? ($specs['Plant Address'] ?? '')),
        'images'               => is_array($m['images'] ?? null) ? $m['images'] : [],
        'video_url'            => (string)($m['video_url'] ?? ''),
        'technical_pdf'        => (string)($m['technical_pdf'] ?? ''),
        'contact_person'       => (string)($m['contact_person'] ?? ($user['name'] ?? '')),
        'seller_company'       => (string)($m['seller_company'] ?? ($user['company'] ?? '')),
        'seller_location'      => (string)($m['seller_location'] ?? ''),
        'seller_email'         => (string)($m['seller_email'] ?? ($user['email'] ?? '')),
        'seller_phone'         => (string)($m['seller_phone'] ?? ($user['phone'] ?? ''))
    ];
};

$formValues = $buildEditFormValues($machine, $currentUser);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $updateData = $_POST;
    $updateData['_photo_limit'] = min(5, intval($userSub['photo_limit'] ?? 5));
    $rawPrice = floatval(preg_replace('/[^0-9.]/', '', (string)($_POST['price'] ?? '')));
    $curr = strtoupper(trim((string)($_POST['currency_origin'] ?? 'INR')));
    $updateData['currency_origin'] = $curr;
    $updateData['value_raw'] = ($rawPrice > 0) ? ($curr . ' ' . number_format($rawPrice)) : '';
    if ($rawPrice > 0 && (empty($updateData['price_usd']) || floatval($updateData['price_usd']) <= 0)) {
        $updateData['price_usd'] = ($curr === 'USD')
            ? round($rawPrice, 2)
            : (($curr === 'EUR') ? round($rawPrice * 1.08, 2) : round($rawPrice / 85, 2));
    }

    $res = updateSellerMachineListing($ref, $updateData, $_FILES, $currentUser);
    if (!empty($res['success'])) {
        $success = $res['message'];
        $machine = $res['product'];
        $formValues = $buildEditFormValues($machine, $currentUser);
    } else {
        $error = $res['message'] ?? 'Unable to update machine listing.';
        $formValues = array_merge($formValues, $_POST, ['images' => $machine['images'] ?? []]);
    }
}
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2">
  <div>
    <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
      <a href="/dashboard" class="hover:text-blue-600">Dashboard</a>
      <span>/</span>
      <a href="my-machines.php" class="hover:text-blue-600">My Machines</a>
      <span>/</span>
      <span class="text-slate-800 font-bold">Edit #<?php echo htmlspecialchars($ref); ?></span>
    </div>
    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Edit Machine Details</h1>
    <p class="text-xs text-slate-500 mt-0.5">All website product fields must be complete. Saving updates sends this listing for Admin re-approval before appearing live.</p>
  </div>
</div>

<?php if (!empty($success)): ?>
  <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-2.5">
    <i class="fa-solid fa-circle-check text-base text-emerald-600 shrink-0"></i>
    <div><?php echo htmlspecialchars($success); ?></div>
  </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
  <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-semibold flex items-center gap-2.5">
    <i class="fa-solid fa-circle-exclamation text-base text-red-600 shrink-0"></i>
    <div><?php echo htmlspecialchars($error); ?></div>
  </div>
<?php endif; ?>

<form action="edit-machine.php?ref=<?php echo urlencode($ref); ?>" method="POST" enctype="multipart/form-data" class="space-y-6">
  <?php
  $isEditMode = true;
  require __DIR__ . '/partials/machine_form_sections.php';
  ?>

  <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-xs flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
    <div class="text-xs text-slate-500 flex items-center gap-1.5">
      <i class="fa-solid fa-shield-halved text-amber-600"></i>
      <span>Admin is notified on every edit and reviews changes before publishing live.</span>
    </div>
    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
      <button type="submit" class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs py-3 px-6 rounded-xl shadow-md transition-all cursor-pointer inline-flex items-center justify-center gap-2">
        <i class="fa-solid fa-floppy-disk"></i>
        <span>Save All Changes &amp; Submit for Approval</span>
      </button>
      <a href="my-machines.php" class="w-full sm:w-auto text-center bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs py-3 px-5 rounded-xl transition-colors">
        Cancel
      </a>
    </div>
  </div>
</form>

<?php require_once __DIR__ . '/footer.php'; ?>
