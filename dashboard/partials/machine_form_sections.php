<?php
/**
 * Shared 5-Section Machinery Listing Form Fields (Add & Edit Modes)
 * Shows every website product column clearly and enforces all website details as mandatory.
 *
 * Expected variables:
 * - array $formValues
 * - bool  $isEditMode
 * - array $userSub
 */
$fv = static function (string $key, string $default = '') use ($formValues): string {
    $val = $formValues[$key] ?? $default;
    if (is_array($val)) {
        return '';
    }
    return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
};

$selectedCategory = (string)($formValues['category'] ?? 'CNC & Machining Centers');
$standardCategories = [
    'CNC & Machining Centers',
    'Lathes & Turning',
    'Machining Centers & Milling',
    'Presses & Stamping',
    'Cold Formers & Headers',
    'Grinding Machines',
    'Gear Machinery',
    'Wire & Fastener Equipment',
    'Plastic & Injection Moulding',
    'Plastics & Rubber',
    'Packaging Machinery',
    'Generators & Compressors',
    'Lifts & Access Equipment'
];
if ($selectedCategory !== '' && !in_array($selectedCategory, $standardCategories, true)) {
    array_unshift($standardCategories, $selectedCategory);
}

$selectedCondition = (string)($formValues['condition_state'] ?? ($formValues['condition'] ?? 'Used'));
$standardConditions = [
    'Used',
    'Used (Running Condition)',
    'Excellent (Running Condition)',
    'Good - In Daily Production',
    'Refurbished',
    'Like New',
    'New'
];
if ($selectedCondition !== '' && !in_array($selectedCondition, $standardConditions, true)) {
    array_unshift($standardConditions, $selectedCondition);
}

$selectedCountry = (string)($formValues['country'] ?? 'India');
$countryOptions = [
    'India', 'Japan', 'Germany', 'United States', 'China',
    'South Korea', 'Taiwan', 'Italy', 'Singapore', 'United Kingdom', 'Canada', 'UAE'
];
if ($selectedCountry !== '' && !in_array($selectedCountry, $countryOptions, true)) {
    array_unshift($countryOptions, $selectedCountry);
}

$selectedCurrency = strtoupper((string)($formValues['currency_origin'] ?? 'INR'));
$selectedPriceType = (string)($formValues['price_type'] ?? 'Negotiable');
$selectedShipping = (string)($formValues['shipping_terms'] ?? 'Ex-Works (Plant Floor)');
$selectedPowerTest = (string)($formValues['power_test'] ?? 'Yes - Running Under Power');
$existingImages = (!empty($formValues['images']) && is_array($formValues['images'])) ? $formValues['images'] : [];
$photoLimit = max(1, min(5, intval($userSub['photo_limit'] ?? 5)));
$requireNewPhotoInput = (!$isEditMode || empty($existingImages));
?>

<div class="p-3.5 rounded-xl bg-blue-50 border border-blue-200 text-blue-900 text-xs flex items-start gap-2.5">
  <i class="fa-solid fa-circle-info text-blue-600 mt-0.5 shrink-0"></i>
  <div>
    <strong>All Website Product Columns Are Mandatory (<span class="text-red-600">*</span>):</strong>
    Every specification, pricing, plant location, photo, and seller contact field below is displayed on the public website product page and requires Admin verification before going live.
  </div>
</div>

<!-- ==================== SECTION 1: MACHINE INFORMATION ==================== -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
  <div class="bg-slate-50 border-b border-slate-200 px-4 sm:px-6 py-3.5 sm:py-4 flex flex-wrap items-center justify-between gap-2">
    <div class="flex items-center gap-3 min-w-0 flex-1">
      <span class="w-7 h-7 shrink-0 rounded-lg bg-blue-600 text-white font-bold text-xs flex items-center justify-center">1</span>
      <div class="min-w-0">
        <h3 class="font-bold text-sm text-slate-900">Machine Information &amp; Operational Status</h3>
        <p class="text-[11px] text-slate-500">Manufacturer origin, model identity, build date, hours, and inspection status</p>
      </div>
    </div>
    <span class="text-[11px] text-red-600 font-bold uppercase tracking-wider shrink-0">* All Mandatory</span>
  </div>

  <div class="p-4 sm:p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
    <div class="sm:col-span-2 lg:col-span-4">
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Machine Name / Official Website Title <span class="text-red-500">*</span>
      </label>
      <input
        type="text"
        name="title"
        value="<?php echo $fv('title'); ?>"
        required
        placeholder="e.g. Mazak Quick Turn 250-MSY CNC Turning Center"
        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue"
      >
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Category <span class="text-red-500">*</span>
      </label>
      <select name="category" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue bg-white">
        <?php foreach ($standardCategories as $catOpt): ?>
          <option value="<?php echo htmlspecialchars($catOpt); ?>" <?php echo $selectedCategory === $catOpt ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($catOpt); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Equipment Type / Subcategory <span class="text-red-500">*</span>
      </label>
      <input
        type="text"
        name="equipment_type"
        value="<?php echo $fv('equipment_type'); ?>"
        required
        placeholder="e.g. 5-Axis VMC, Cold Header, Scissor Lift"
        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue"
      >
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Brand / Make <span class="text-red-500">*</span>
      </label>
      <input
        type="text"
        name="brand"
        value="<?php echo $fv('brand'); ?>"
        required
        placeholder="e.g. Haas, Mazak, Amada, Dingli"
        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue"
      >
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Model Number / Series <span class="text-red-500">*</span>
      </label>
      <input
        type="text"
        name="model"
        value="<?php echo $fv('model'); ?>"
        required
        placeholder="e.g. VF-2SS, QT-250, HFP-200"
        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue"
      >
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Manufacturer (OEM) <span class="text-red-500">*</span>
      </label>
      <input
        type="text"
        name="manufacturer"
        value="<?php echo $fv('manufacturer'); ?>"
        required
        placeholder="e.g. Yamazaki Mazak Corp."
        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue"
      >
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Manufacturer Country (Origin) <span class="text-red-500">*</span>
      </label>
      <input
        type="text"
        name="manufacturer_country"
        value="<?php echo $fv('manufacturer_country'); ?>"
        required
        placeholder="e.g. Japan, Germany, Taiwan, India"
        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue"
      >
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Manufacturing Year <span class="text-red-500">*</span>
      </label>
      <input
        type="number"
        name="year"
        required
        min="1950"
        max="<?php echo date('Y') + 2; ?>"
        value="<?php echo $fv('year', (string)(date('Y') - 4)); ?>"
        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue"
      >
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Date / Month of Mfg <span class="text-red-500">*</span>
      </label>
      <input
        type="text"
        name="date_of_mfg"
        value="<?php echo $fv('date_of_mfg'); ?>"
        required
        placeholder="e.g. March 2021 / 2021-03"
        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue"
      >
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Machine Condition <span class="text-red-500">*</span>
      </label>
      <select name="condition_state" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue bg-white">
        <?php foreach ($standardConditions as $condOpt): ?>
          <option value="<?php echo htmlspecialchars($condOpt); ?>" <?php echo $selectedCondition === $condOpt ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($condOpt); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Available Quantity <span class="text-red-500">*</span>
      </label>
      <input
        type="number"
        name="quantity"
        required
        min="1"
        value="<?php echo $fv('quantity', '1'); ?>"
        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue"
      >
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Operating Hours / Meter Reading <span class="text-red-500">*</span>
      </label>
      <input
        type="text"
        name="hours_run"
        value="<?php echo $fv('hours_run'); ?>"
        required
        placeholder="e.g. 4,200 hrs"
        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue"
      >
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Power-On Inspection Readiness <span class="text-red-500">*</span>
      </label>
      <select name="power_test" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue bg-white">
        <?php foreach ([
            'Yes - Running Under Power',
            'Yes - Dry Cycle Inspection Ready',
            'Cold Static Inspection Only',
            'Warehouse Storage (Pre-Tested)'
        ] as $ptOpt): ?>
          <option value="<?php echo htmlspecialchars($ptOpt); ?>" <?php echo $selectedPowerTest === $ptOpt ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($ptOpt); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
</div>

<!-- ==================== SECTION 2: TECHNICAL SPECIFICATIONS & OVERVIEW ==================== -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
  <div class="bg-slate-50 border-b border-slate-200 px-4 sm:px-6 py-3.5 sm:py-4 flex flex-wrap items-center justify-between gap-2">
    <div class="flex items-center gap-3 min-w-0 flex-1">
      <span class="w-7 h-7 shrink-0 rounded-lg bg-blue-600 text-white font-bold text-xs flex items-center justify-center">2</span>
      <div class="min-w-0">
        <h3 class="font-bold text-sm text-slate-900">Technical Specifications &amp; Website Highlights</h3>
        <p class="text-[11px] text-slate-500">All dimensions, ratings, summary, engineering overview &amp; 4 key website highlights</p>
      </div>
    </div>
    <span class="text-[11px] text-red-600 font-bold uppercase tracking-wider shrink-0">* All Mandatory</span>
  </div>

  <div class="p-4 sm:p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Machine Capacity / Tonnage <span class="text-red-500">*</span>
      </label>
      <input type="text" name="capacity" value="<?php echo $fv('capacity'); ?>" required placeholder="e.g. 250 Tons / 3000 mm" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue">
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Production Capacity / Output <span class="text-red-500">*</span>
      </label>
      <input type="text" name="production_capacity" value="<?php echo $fv('production_capacity'); ?>" required placeholder="e.g. 450 parts / hr" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue">
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Main Motor Power (kW / HP) <span class="text-red-500">*</span>
      </label>
      <input type="text" name="motor_power" value="<?php echo $fv('motor_power'); ?>" required placeholder="e.g. 22.4 kW / 30 HP" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue">
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Voltage / Frequency <span class="text-red-500">*</span>
      </label>
      <input type="text" name="voltage" value="<?php echo $fv('voltage'); ?>" required placeholder="e.g. 415V, 3-Phase, 50 Hz" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue">
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Operating Speed (RPM / SPM) <span class="text-red-500">*</span>
      </label>
      <input type="text" name="speed_spm" value="<?php echo $fv('speed_spm'); ?>" required placeholder="e.g. 12,000 RPM / 60 SPM" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue">
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Slide Stroke / Stroke Length <span class="text-red-500">*</span>
      </label>
      <input type="text" name="stroke_length" value="<?php echo $fv('stroke_length'); ?>" required placeholder="e.g. 180 mm / 762x406 mm" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue">
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Die Height / Daylight Opening <span class="text-red-500">*</span>
      </label>
      <input type="text" name="die_height" value="<?php echo $fv('die_height'); ?>" required placeholder="e.g. 500 mm / N/A for CNC" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue">
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Total Weight (kg / tons) <span class="text-red-500">*</span>
      </label>
      <input type="text" name="machine_weight" value="<?php echo $fv('machine_weight'); ?>" required placeholder="e.g. 6,800 kg" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue">
    </div>

    <div class="sm:col-span-2 lg:col-span-4">
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Machine Dimensions (L x W x H) <span class="text-red-500">*</span>
      </label>
      <input type="text" name="dimensions" value="<?php echo $fv('dimensions'); ?>" required placeholder="e.g. 3.2m x 2.4m x 2.8m" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue">
    </div>

    <div class="sm:col-span-2 lg:col-span-4">
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Short Technical Summary (Shown on Catalog Cards &amp; Overview Box) <span class="text-red-500">*</span>
      </label>
      <textarea name="short_desc" rows="2" required placeholder="Concise 1-2 sentence summary highlighting condition, controller, and key capacity." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue"><?php echo $fv('short_desc'); ?></textarea>
    </div>

    <div class="sm:col-span-2 lg:col-span-4">
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Comprehensive Technical Description <span class="text-red-500">*</span>
      </label>
      <textarea name="detailed_desc" rows="4" required placeholder="Describe machine history, controller type (e.g. Fanuc 31i, Siemens 840D), tooling packages included, maintenance logs, and plant availability." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue"><?php echo $fv('detailed_desc'); ?></textarea>
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Key Website Highlight #1 <span class="text-red-500">*</span>
      </label>
      <input type="text" name="feature_1" value="<?php echo $fv('feature_1'); ?>" required placeholder="e.g. CNC Fanuc 31i-B5 Controller" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue">
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Key Website Highlight #2 <span class="text-red-500">*</span>
      </label>
      <input type="text" name="feature_2" value="<?php echo $fv('feature_2'); ?>" required placeholder="e.g. 24-Station Automatic Tool Changer" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue">
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Key Website Highlight #3 <span class="text-red-500">*</span>
      </label>
      <input type="text" name="feature_3" value="<?php echo $fv('feature_3'); ?>" required placeholder="e.g. Complete OEM Manuals &amp; Schematics" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue">
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Key Website Highlight #4 <span class="text-red-500">*</span>
      </label>
      <input type="text" name="feature_4" value="<?php echo $fv('feature_4'); ?>" required placeholder="e.g. Available Under Power for Trial" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue">
    </div>
  </div>
</div>

<!-- ==================== SECTION 3: PRICE AND LOCATION ==================== -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
  <div class="bg-slate-50 border-b border-slate-200 px-4 sm:px-6 py-3.5 sm:py-4 flex flex-wrap items-center justify-between gap-2">
    <div class="flex items-center gap-3 min-w-0 flex-1">
      <span class="w-7 h-7 shrink-0 rounded-lg bg-blue-600 text-white font-bold text-xs flex items-center justify-center">3</span>
      <div class="min-w-0">
        <h3 class="font-bold text-sm text-slate-900">Price, Commercial Terms &amp; Plant Location</h3>
        <p class="text-[11px] text-slate-500">Asking valuation, shipping terms, country, state, city, and physical facility address</p>
      </div>
    </div>
    <span class="text-[11px] text-red-600 font-bold uppercase tracking-wider shrink-0">* All Mandatory</span>
  </div>

  <div class="p-4 sm:p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Asking Price <span class="text-red-500">*</span>
      </label>
      <input
        type="number"
        name="price"
        id="sellerPriceInput"
        value="<?php echo $fv('price'); ?>"
        oninput="updateSellerUsdValue()"
        required
        min="1"
        step="any"
        placeholder="e.g. 1850000"
        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue"
      >
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Currency <span class="text-red-500">*</span>
      </label>
      <select name="currency_origin" id="sellerCurrencySelect" onchange="updateSellerUsdValue()" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue bg-white">
        <option value="INR" <?php echo $selectedCurrency === 'INR' ? 'selected' : ''; ?>>INR (₹ Indian Rupee)</option>
        <option value="USD" <?php echo $selectedCurrency === 'USD' ? 'selected' : ''; ?>>USD ($ US Dollar)</option>
        <option value="EUR" <?php echo $selectedCurrency === 'EUR' ? 'selected' : ''; ?>>EUR (€ Euro)</option>
      </select>
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Estimated USD Value ($) <span class="text-red-500">*</span>
      </label>
      <input
        type="number"
        name="price_usd"
        id="sellerPriceUsdInput"
        value="<?php echo $fv('price_usd'); ?>"
        required
        min="1"
        step="any"
        placeholder="e.g. 21765"
        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue bg-amber-50/40"
      >
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Price Type <span class="text-red-500">*</span>
      </label>
      <select name="price_type" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue bg-white">
        <?php foreach (['Negotiable', 'Fixed Price', 'Request for Price'] as $pt): ?>
          <option value="<?php echo htmlspecialchars($pt); ?>" <?php echo $selectedPriceType === $pt ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($pt); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Shipping Terms <span class="text-red-500">*</span>
      </label>
      <select name="shipping_terms" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue bg-white">
        <?php foreach ([
            'Ex-Works (Plant Floor)',
            'FOB (Port of Origin)',
            'CIF (Destination Port)',
            'Loaded on Truck (LOT)'
        ] as $st): ?>
          <option value="<?php echo htmlspecialchars($st); ?>" <?php echo $selectedShipping === $st ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($st); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Plant Country <span class="text-red-500">*</span>
      </label>
      <select name="country" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue bg-white">
        <?php foreach ($countryOptions as $cOpt): ?>
          <option value="<?php echo htmlspecialchars($cOpt); ?>" <?php echo $selectedCountry === $cOpt ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($cOpt); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        State / Province <span class="text-red-500">*</span>
      </label>
      <input type="text" name="state" value="<?php echo $fv('state'); ?>" required placeholder="e.g. Maharashtra, Tamil Nadu, Bavaria" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue">
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        City / Industrial Area <span class="text-red-500">*</span>
      </label>
      <input type="text" name="city" value="<?php echo $fv('city'); ?>" required placeholder="e.g. Pune / Chakan Phase II" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue">
    </div>

    <div class="sm:col-span-2 lg:col-span-4">
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Plant Facility / Warehouse Address <span class="text-red-500">*</span>
      </label>
      <input type="text" name="plant_address" value="<?php echo $fv('plant_address'); ?>" required placeholder="e.g. Plot No. 42, Ambattur Industrial Estate, Chennai 600058" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue">
    </div>
  </div>
</div>

<!-- ==================== SECTION 4: UPLOAD IMAGES AND MEDIA ==================== -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
  <div class="bg-slate-50 border-b border-slate-200 px-4 sm:px-6 py-3.5 sm:py-4 flex flex-wrap items-center justify-between gap-2">
    <div class="flex items-center gap-3 min-w-0 flex-1">
      <span class="w-7 h-7 shrink-0 rounded-lg bg-blue-600 text-white font-bold text-xs flex items-center justify-center">4</span>
      <div class="min-w-0">
        <h3 class="font-bold text-sm text-slate-900">Machine Photos &amp; Brochure</h3>
        <p class="text-[11px] text-slate-500">Minimum 1, maximum <?php echo $photoLimit; ?> real machine photos (JPG, PNG, WEBP &bull; Video upload disabled)</p>
      </div>
    </div>
    <span class="text-[11px] text-slate-500 font-semibold uppercase tracking-wider shrink-0">
      Max <?php echo $photoLimit; ?> Photos
    </span>
  </div>

  <div class="p-4 sm:p-6 space-y-5">
    <?php if ($isEditMode && !empty($existingImages)): ?>
      <div>
        <div class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
          Current Uploaded Photos (<?php echo count($existingImages); ?>) — Tick checkbox to remove a photo
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 gap-3">
          <?php foreach ($existingImages as $eIdx => $imgPath): ?>
            <?php $cleanImg = '/' . ltrim((string)$imgPath, '/'); ?>
            <label class="block border border-slate-200 rounded-xl p-2 bg-slate-50 text-center space-y-1.5 cursor-pointer hover:border-rose-300">
              <img src="<?php echo htmlspecialchars($cleanImg); ?>" alt="Photo <?php echo $eIdx + 1; ?>" class="w-full h-20 object-contain bg-slate-950 rounded-lg">
              <span class="inline-flex items-center gap-1 text-[10px] font-bold text-rose-700">
                <input type="checkbox" name="remove_images[]" value="<?php echo htmlspecialchars((string)$imgPath); ?>" class="existing-img-remove">
                <span>Remove</span>
              </span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
        <?php echo ($isEditMode && !empty($existingImages)) ? 'Add Additional / Replacement Photos' : 'Machine Photos (Main &amp; Gallery)'; ?>
        <?php if ($requireNewPhotoInput): ?><span class="text-red-500">*</span><?php endif; ?>
      </label>
      <div class="border-2 border-dashed border-slate-300 rounded-2xl p-4 sm:p-5 text-center hover:border-blue-500 transition-colors bg-slate-50/50">
        <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center mx-auto mb-2 text-lg">
          <i class="fa-solid fa-cloud-arrow-up"></i>
        </div>
        <div class="text-xs font-bold text-slate-800 mb-1">Choose up to <?php echo $photoLimit; ?> high-resolution photos of your machine (JPG, PNG, WEBP)</div>
        <input
          type="file"
          name="machine_images[]"
          id="machineImagesFileInput"
          multiple
          accept="image/*"
          data-max-photos="<?php echo $photoLimit; ?>"
          <?php echo $requireNewPhotoInput ? 'required' : ''; ?>
          class="w-full max-w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-600 file:text-white hover:file:bg-blue-700 cursor-pointer"
        >
        <p class="text-[11px] text-slate-500 mt-1.5">Allowed: <strong>1 to <?php echo $photoLimit; ?> photos</strong> per product (video option disabled).</p>
      </div>
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Technical Brochure or Inspection PDF (Optional)
      </label>
      <input type="file" name="technical_pdf" accept=".pdf,.doc,.docx" class="w-full max-w-full min-w-0 text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-200 file:text-slate-800">
      <?php if (!empty($formValues['technical_pdf'])): ?>
        <p class="text-[10px] text-emerald-700 mt-1 font-semibold">Current brochure attached: <?php echo htmlspecialchars(basename((string)$formValues['technical_pdf'])); ?></p>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- ==================== SECTION 5: CONTACT INFORMATION ==================== -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
  <div class="bg-slate-50 border-b border-slate-200 px-4 sm:px-6 py-3.5 sm:py-4 flex flex-wrap items-center justify-between gap-2">
    <div class="flex items-center gap-3 min-w-0 flex-1">
      <span class="w-7 h-7 shrink-0 rounded-lg bg-blue-600 text-white font-bold text-xs flex items-center justify-center">5</span>
      <div class="min-w-0">
        <h3 class="font-bold text-sm text-slate-900">Authorized Seller Contact Details</h3>
        <p class="text-[11px] text-slate-500">Company &amp; plant contact details for Admin verification and buyer enquiry routing</p>
      </div>
    </div>
    <span class="text-[11px] text-red-600 font-bold uppercase tracking-wider shrink-0">* All Mandatory</span>
  </div>

  <div class="p-4 sm:p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 sm:gap-5">
    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Contact Person <span class="text-red-500">*</span>
      </label>
      <input type="text" name="contact_person" value="<?php echo $fv('contact_person'); ?>" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue">
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Company Name <span class="text-red-500">*</span>
      </label>
      <input type="text" name="seller_company" value="<?php echo $fv('seller_company'); ?>" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue">
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Seller Company Location <span class="text-red-500">*</span>
      </label>
      <input type="text" name="seller_location" value="<?php echo $fv('seller_location'); ?>" required placeholder="e.g. Chennai, India" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue">
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Business Email <span class="text-red-500">*</span>
      </label>
      <input type="email" name="seller_email" value="<?php echo $fv('seller_email'); ?>" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue">
    </div>

    <div>
      <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
        Mobile / WhatsApp <span class="text-red-500">*</span>
      </label>
      <input type="tel" name="seller_phone" value="<?php echo $fv('seller_phone'); ?>" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue">
    </div>
  </div>
</div>

<script>
function updateSellerUsdValue() {
  const priceEl = document.getElementById('sellerPriceInput');
  const currEl = document.getElementById('sellerCurrencySelect');
  const usdEl = document.getElementById('sellerPriceUsdInput');
  if (!priceEl || !currEl || !usdEl) return;
  const val = parseFloat(priceEl.value) || 0;
  if (val <= 0) {
    usdEl.value = '';
    return;
  }
  const curr = (currEl.value || 'INR').toUpperCase();
  if (curr === 'USD') {
    usdEl.value = val.toFixed(0);
  } else if (curr === 'EUR') {
    usdEl.value = Math.round(val * 1.08);
  } else {
    usdEl.value = Math.round(val / 85);
  }
}

document.addEventListener('DOMContentLoaded', function() {
  const form = document.querySelector('form[enctype="multipart/form-data"]');
  const fileInput = document.getElementById('machineImagesFileInput');
  const maxPhotos = fileInput ? (parseInt(fileInput.getAttribute('data-max-photos') || '5', 10) || 5) : 5;

  function countRemainingExisting() {
    const removeBoxes = document.querySelectorAll('.existing-img-remove');
    let remaining = 0;
    removeBoxes.forEach(cb => { if (!cb.checked) remaining++; });
    return { hasExisting: removeBoxes.length > 0, remaining: remaining };
  }

  if (fileInput) {
    fileInput.addEventListener('change', function() {
      const newCount = fileInput.files ? fileInput.files.length : 0;
      const ex = countRemainingExisting();
      if (newCount + ex.remaining > maxPhotos) {
        alert('Maximum ' + maxPhotos + ' images allowed per product (video option disabled). Please select up to ' + Math.max(0, maxPhotos - ex.remaining) + ' photo(s).');
        fileInput.value = '';
      }
    });
  }

  if (!form) return;
  form.addEventListener('submit', function(e) {
    const newCount = (fileInput && fileInput.files) ? fileInput.files.length : 0;
    const ex = countRemainingExisting();
    if (ex.hasExisting && (ex.remaining + newCount < 1)) {
      e.preventDefault();
      alert('Mandatory: Please keep at least 1 existing machine photo or upload a new photo.');
      return;
    }
    if (ex.remaining + newCount > maxPhotos) {
      e.preventDefault();
      alert('Maximum ' + maxPhotos + ' machine photos allowed per product (video option disabled).');
    }
  });
});
</script>
