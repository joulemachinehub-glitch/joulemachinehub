<?php
// Joule Machine Hub - Dedicated SEO-Optimized Product Detail Page
// Implements Standardized 10-Part Machine Content Template & 4-Entity Location Architecture
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/data/machines.php';
require_once __DIR__ . '/includes/machine_template.php';

// Support both clean SEO slug and ?id= queries
$slugOrId = isset($_GET['slug']) ? trim($_GET['slug']) : (isset($_GET['id']) ? trim($_GET['id']) : '');
$machine = findMachineBySlugOrId($slugOrId);
$isSingleProductPage = true;

// 404 Handling: If a slug/id was requested but machine does not exist, show 404
if (!empty($slugOrId) && !$machine) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

// Default fallback to first machine if accessed bare without parameters
if (!$machine) {
    $machine = $machines[0];
}

// STRICT CLEAN SEO SLUG ENFORCEMENT & CANONICAL REDIRECT:
// Redirect direct .php queries, legacy slugs (e.g. used-used-...), or non-canonical paths to verified clean slug
$requestUri = $_SERVER['REQUEST_URI'] ?? '';
$hasQuerySymbols = str_contains($requestUri, '?') || str_contains($requestUri, '=');
$isDirectPhpScript = str_contains($requestUri, 'product.php') || str_contains($requestUri, 'machine.php');
$canonicalProductPath = '/' . getMachineUrl($machine);
$requestedPath = parse_url($requestUri, PHP_URL_PATH);

if ($hasQuerySymbols || $isDirectPhpScript || ($requestedPath && $requestedPath !== $canonicalProductPath && !str_starts_with($requestedPath, '/assets'))) {
    header("HTTP/1.1 301 Moved Permanently");
    header("Location: https://joulemachinehub.com" . $canonicalProductPath);
    exit;
}

// 1. GENERATE STANDARDIZED TEMPLATE DATA
$tpl = getEnrichedMachineData($machine);

$mCond = $machine['condition'] ?? 'Used';
$isNew = (stripos($mCond, 'new') !== false && stripos($mCond, 'like new') === false);
$productCondition = $isNew ? 'new' : 'used';
$schemaCondition = $isNew ? 'https://schema.org/NewCondition' : 'https://schema.org/UsedCondition';

// SEO Title & Description according to standard template rules
$pageTitle = $tpl['seo_title'] . " | Joule Machine Hub";
$pageDesc = $tpl['meta_desc'];
$pageKeywords = $tpl['focus_keyword'] . ', ' . implode(', ', $tpl['secondary_keywords']);

$sellerName = $tpl['seller_company'];
$sellerResponse = trim((string)($machine['seller']['response_time'] ?? ''));

$pageAuthor = "Joule Machine Hub";
$geoPlacename = $tpl['machine_location'];
$geoRegion = $machine['country_code'] ?? '';
$productPrice = null;
$productCurrency = null;

$canonicalBase = 'https://joulemachinehub.com';
$isDuplicateListing = !empty($machine['duplicate_of']);
$canonicalUrl = $isDuplicateListing
    ? ($canonicalBase . '/product/' . ltrim((string)$machine['duplicate_of'], '/'))
    : ($canonicalBase . '/' . ltrim(getMachineUrl($machine), '/'));

$ogTitle = $tpl['h1'] . " | Joule Machine Hub";
$ogDesc = $tpl['meta_desc'];
$ogImage = $canonicalBase . '/' . ltrim($machine['images'][0], '/');
$ogImageAlt = "Photo of " . $tpl['h1'];
$ogType = "product";
if (!empty($machine['noindex'])) {
    $pageRobots = "noindex, nofollow, noarchive, nosnippet";
} elseif ($isDuplicateListing) {
    $pageRobots = "noindex, follow";
} else {
    $pageRobots = "index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1";
}

// Reviews & AggregateRating intentionally omitted until genuine owner-supplied review proof exists (Fix Pack 1 Item 1 & Item 8)
$productReviews = [];

// 2. ENRICHED GOOGLE JSON-LD SCHEMA: Product (no Offer price, no unverified rating/review) + Breadcrumbs + FAQPage
$videoGraphNode = null;
if (!empty($machine['video'])) {
    $vidPathClean = ltrim((string)$machine['video'], '/');
    if (file_exists(__DIR__ . '/' . $vidPathClean)) {
        $videoGraphNode = [
            '@type' => 'VideoObject',
            'name' => (string)($machine['video_title'] ?? ($tpl['h1'] . ' Running Video')),
            'description' => (string)($machine['video_desc'] ?? $tpl['meta_desc']),
            'thumbnailUrl' => [$ogImage],
            'contentUrl' => $canonicalBase . '/' . $vidPathClean,
            'uploadDate' => date('c', filemtime(__DIR__ . '/' . $vidPathClean) ?: time())
        ];
    }
}

$productMtime = max((int)@filemtime(__FILE__), (int)@filemtime(__DIR__ . '/data/machines.php'));
$productUpdTs = !empty($machine['updated_at']) ? strtotime((string)$machine['updated_at']) : false;
$productLastModIso = date('c', ($productUpdTs !== false ? $productUpdTs : ($productMtime ?: time())));
$productOriginCountry = trim((string)($tpl['manufacturer_country'] ?? ''));

$productSchemaNode = [
    '@type' => 'Product',
    '@id' => $canonicalUrl . '#product',
    'name' => $tpl['h1'],
    'url' => $canonicalUrl,
    'mainEntityOfPage' => ['@id' => $canonicalUrl . '#webpage'],
    'image' => array_map(function($img) use ($canonicalBase) { return $canonicalBase . '/' . ltrim($img, '/'); }, $machine['images']),
    'description' => $tpl['meta_desc'],
    'sku' => strtoupper((string)($machine['id'] ?? $machine['product_ref'] ?? '1')),
    'mpn' => (string)($machine['model'] ?? ''),
    'model' => (string)($machine['model'] ?? ''),
    'brand' => [
        '@type' => 'Brand',
        'name' => $tpl['short_brand']
    ],
    'manufacturer' => [
        '@type' => 'Organization',
        'name' => $tpl['manufacturer'],
        'address' => [
            '@type' => 'PostalAddress',
            'addressCountry' => $tpl['manufacturer_country']
        ]
    ],
    'productionDate' => (string)($machine['year'] ?? ''),
    'itemCondition' => $schemaCondition,
    'category' => (string)($machine['category'] ?? 'Industrial Machinery'),
    'additionalProperty' => buildMachineAdditionalProperties($machine)
];
if ($productOriginCountry !== '' && $productOriginCountry !== 'International') {
    $productSchemaNode['countryOfOrigin'] = [
        '@type' => 'Country',
        'name' => $productOriginCountry
    ];
}

$productWebPageNode = [
    '@type' => 'WebPage',
    '@id' => $canonicalUrl . '#webpage',
    'url' => $canonicalUrl,
    'name' => $pageTitle,
    'description' => $pageDesc,
    'inLanguage' => 'en',
    'dateModified' => $productLastModIso,
    'isPartOf' => ['@id' => $canonicalBase . '/#website'],
    'publisher' => ['@id' => $canonicalBase . '/#organization'],
    'about' => ['@id' => $canonicalUrl . '#product'],
    'mainEntity' => ['@id' => $canonicalUrl . '#product'],
    'breadcrumb' => ['@id' => $canonicalUrl . '#breadcrumb'],
    'speakable' => [
        '@type' => 'SpeakableSpecification',
        'cssSelector' => ['h1']
    ]
];
if (!empty($machine['images'][0])) {
    $productWebPageNode['primaryImageOfPage'] = [
        '@type' => 'ImageObject',
        '@id' => $canonicalUrl . '#primaryimage',
        'url' => $canonicalBase . '/' . ltrim((string)$machine['images'][0], '/')
    ];
}

$enrichedVideoNode = null;
if (is_array($videoGraphNode)) {
    $vUrl = (string)($videoGraphNode['contentUrl'] ?? '');
    $enrichedVideoNode = ['@id' => $canonicalUrl . '#video'] + $videoGraphNode + [
        'encodingFormat' => str_ends_with(strtolower($vUrl), '.webm') ? 'video/webm' : 'video/mp4',
        'publisher' => ['@id' => $canonicalBase . '/#organization']
    ];
}

$jsonLd = [
    '@context' => 'https://schema.org/',
    '@graph' => array_values(array_filter([
        ...getJmhOrganizationGraphNodes($canonicalBase),
        $productWebPageNode,
        $productSchemaNode,
        $enrichedVideoNode,
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => 'Home',
                    'item' => $canonicalBase . '/'
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => $machine['category'],
                    'item' => $canonicalBase . '/' . getCategoryUrl($machine['category'])
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 3,
                    'name' => $machine['country'],
                    'item' => $canonicalBase . '/' . getCountryUrl($machine['country'])
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 4,
                    'name' => $machine['city'],
                    'item' => $canonicalBase . '/' . getCityUrl($machine['city'])
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 5,
                    'name' => $tpl['h1'],
                    'item' => $canonicalUrl
                ]
            ]
        ],
        [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(function($faq) {
                return [
                    '@type' => 'Question',
                    'name' => $faq['q'],
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => strip_tags($faq['a'])
                    ]
                ];
            }, $tpl['faqs'])
        ]
    ]))
];

$machineForJson = $machine;
$machineForJson['url'] = '/' . ltrim(getMachineUrl($machine), '/');
$machineForJson['price_display'] = 'Price on Enquiry';
unset($machineForJson['price'], $machineForJson['price_usd'], $machineForJson['price_inr'], $machineForJson['value_raw']);
$machineJson = htmlspecialchars(json_encode($machineForJson), ENT_QUOTES, 'UTF-8');

// Find 4 related machines for SEO internal linking
$relatedMachines = [];
$currMachineId = (string)($machine['id'] ?? $machine['product_ref'] ?? '');
foreach ($machines as $rm) {
    $rmId = (string)($rm['id'] ?? $rm['product_ref'] ?? '');
    if ($rmId !== $currMachineId && (($rm['category'] ?? '') === ($machine['category'] ?? '') || ($rm['country'] ?? '') === ($machine['country'] ?? ''))) {
        $relatedMachines[] = $rm;
        if (count($relatedMachines) >= 4) break;
    }
}
if (count($relatedMachines) < 4) {
    foreach ($machines as $rm) {
        $rmId = (string)($rm['id'] ?? $rm['product_ref'] ?? '');
        if ($rmId !== $currMachineId && !in_array($rm, $relatedMachines, true)) {
            $relatedMachines[] = $rm;
            if (count($relatedMachines) >= 4) break;
        }
    }
}

$mainImgRawLcp = $machine['images'][0] ?? '';
if ($mainImgRawLcp !== '') {
    $lcpPreloadWebp = getJmhWebpUrl('/' . ltrim((string)$mainImgRawLcp, '/'));
}
require_once __DIR__ . '/includes/header.php';
?>

<!-- 1. BREADCRUMBS WITH CLICKABLE INTERNAL SEO LINKS -->
<div class="bg-white border-b border-slate-200 py-3 px-4">
  <div class="max-w-7xl mx-auto flex items-center flex-wrap gap-2 text-xs text-slate-500">
    <a href="/" class="hover:text-joule-brightblue font-bold flex items-center gap-1">
      <i class="fa-solid fa-house text-slate-400 text-[10px]"></i>
      <span>Home</span>
    </a>
    <span class="text-slate-300">/</span>
    <a href="<?php echo htmlspecialchars(getCategoryUrl($machine['category'])); ?>" class="hover:text-joule-brightblue font-medium">
      <?php echo htmlspecialchars($machine['category']); ?>
    </a>
    <span class="text-slate-300">/</span>
    <a href="/<?php echo htmlspecialchars(getCountryUrl($machine['country'])); ?>" class="hover:text-joule-brightblue font-medium flex items-center gap-1">
      <?php echo getCountryFlagHtml($machine['country'] ?? 'Worldwide', 'w-4 h-3'); ?>
      <span><?php echo htmlspecialchars($machine['country'] ?? 'Worldwide'); ?></span>
    </a>
    <span class="text-slate-300">/</span>
    <a href="/<?php echo htmlspecialchars(getCityUrl($machine['city'])); ?>" class="hover:text-joule-brightblue font-medium">
      <?php echo htmlspecialchars($machine['city']); ?>
    </a>
    <span class="text-slate-300">/</span>
    <span class="text-slate-900 font-bold truncate max-w-[220px] sm:max-w-[380px] md:max-w-[500px] lg:max-w-[650px]">
      <?php echo htmlspecialchars($tpl['h1']); ?>
    </span>
  </div>
</div>

<main class="max-w-7xl mx-auto px-4 py-6 sm:py-8 pb-24 lg:pb-12 flex-1 w-full space-y-8">
  
  <!-- 2. PRODUCT HEADER CARD WITH SEO H1 -->
  <div class="bg-white rounded-2xl border-2 border-slate-200 p-4 sm:p-6 lg:p-7 shadow-xs space-y-4">
    
    <!-- Badges Row -->
    <div class="flex flex-wrap items-center gap-2">
      <span class="inline-flex items-center gap-1.5 bg-slate-900 text-white text-[11px] font-black px-3 py-1 rounded-full border border-slate-700">
        <?php echo getCountryFlagHtml($machine['country'] ?? 'Worldwide', 'w-4 h-3'); ?>
        <span><?php echo htmlspecialchars($machine['city']); ?>, <?php echo htmlspecialchars($machine['country']); ?></span>
      </span>

      <span class="inline-flex items-center gap-1.5 bg-blue-100 text-joule-blue text-[11px] font-black uppercase tracking-wider px-3 py-1 rounded-full border border-blue-200">
        <i class="fa-solid fa-industry text-joule-brightblue"></i>
        <span><?php echo htmlspecialchars($machine['category']); ?></span>
      </span>

      <span class="inline-flex items-center gap-1 bg-amber-100 text-amber-900 text-[11px] font-black px-3 py-1 rounded-full border border-amber-300">
        <i class="fa-solid fa-calendar-days text-amber-600"></i>
        <span>Mfg: <?php echo htmlspecialchars($machine['year']); ?></span>
      </span>

      <span class="inline-flex items-center gap-1 bg-slate-100 text-slate-800 text-[11px] font-black px-3 py-1 rounded-full border border-slate-300">
        <i class="fa-solid fa-circle-info text-slate-600"></i>
        <span><?php echo !empty($machine['nameplate_checked']) ? 'Nameplate photo checked' : 'Seller-listed — confirm on enquiry'; ?></span>
      </span>
    </div>

    <!-- Keyword-Optimized H1 Header (Exact user format: Used [Brand] [Model] [Machine Type] for Sale) -->
    <h1 class="text-2xl sm:text-3xl lg:text-4xl font-black text-slate-950 leading-tight">
      <?php echo htmlspecialchars($tpl['h1']); ?>
    </h1>

    <!-- Short Description Highlight Box -->
    <div class="bg-gradient-to-r from-blue-50 to-slate-50 border-l-4 border-joule-blue p-4 rounded-r-2xl">
      <div class="text-[10px] font-black uppercase tracking-wider text-blue-800 mb-1 flex items-center gap-1.5">
        <i class="fa-solid fa-circle-info"></i>
        <span>Equipment Overview &amp; Operational Summary</span>
      </div>
      <p class="text-xs sm:text-sm text-slate-700 leading-relaxed font-medium">
        <?php echo htmlspecialchars($tpl['intro_text_1']); ?>
      </p>
    </div>

    <!-- Quick Specifications Metric Badges -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2 sm:gap-2.5 pt-2">
      
      <!-- 1. Brand -->
      <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-center flex flex-col justify-between min-h-[96px]">
        <div class="text-[10px] text-slate-500 font-bold uppercase tracking-tight">Make / Brand</div>
        <div class="my-auto py-0.5 text-xs sm:text-sm font-black text-slate-900 leading-tight break-words">
          <?php echo htmlspecialchars($tpl['short_brand']); ?>
        </div>
        <div class="text-[9px] text-slate-500 font-semibold">Original OEM</div>
      </div>

      <!-- 2. Model -->
      <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-center flex flex-col justify-between min-h-[96px]">
        <div class="text-[10px] text-slate-500 font-bold uppercase tracking-tight">Model</div>
        <div class="my-auto py-0.5 text-xs sm:text-sm font-black text-slate-900 leading-tight break-words">
          <?php echo htmlspecialchars($machine['model']); ?>
        </div>
        <div class="text-[9px] text-slate-500 font-semibold">Seller-listed</div>
      </div>

      <!-- 3. Year Built -->
      <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-center flex flex-col justify-between min-h-[96px]">
        <div class="text-[10px] text-slate-500 font-bold uppercase tracking-tight">Year Built</div>
        <div class="my-auto py-0.5 text-sm sm:text-base font-black text-joule-blue leading-tight">
          <?php echo htmlspecialchars($machine['year']); ?>
        </div>
        <div class="text-[9px] text-slate-500 font-semibold">Confirm on enquiry</div>
      </div>

      <!-- 4. Equipment Type -->
      <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-center flex flex-col justify-between min-h-[96px]">
        <div class="text-[10px] text-slate-500 font-bold uppercase tracking-tight">Equipment Type</div>
        <div class="my-auto py-0.5 text-[11px] sm:text-xs font-black text-joule-brightblue leading-tight break-words">
          <?php echo htmlspecialchars($tpl['clean_type']); ?>
        </div>
        <div class="text-[9px] text-slate-500 font-semibold">Industrial</div>
      </div>

      <!-- 5. Condition -->
      <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-center flex flex-col justify-between min-h-[96px]">
        <div class="text-[10px] text-slate-500 font-bold uppercase tracking-tight">Condition</div>
        <div class="my-auto py-0.5 text-[11px] sm:text-xs font-black text-emerald-700 leading-tight break-words">
          <?php echo htmlspecialchars($machine['condition'] ?? $machine['condition_state'] ?? 'Excellent'); ?>
        </div>
        <div class="text-[9px] text-slate-500 font-semibold">Running Condition</div>
      </div>

      <!-- 6. Current Location -->
      <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-center flex flex-col justify-between min-h-[96px]">
        <div class="text-[10px] text-slate-500 font-bold uppercase tracking-tight">Machine Location</div>
        <div class="my-auto py-0.5 text-[11px] sm:text-xs font-black text-slate-900 leading-tight break-words">
          <?php echo htmlspecialchars($tpl['machine_location']); ?>
        </div>
        <div class="text-[9px] text-slate-500 font-semibold">Current Physical</div>
      </div>

    </div>

  </div>

  <!-- 3. MAIN GALLERY & DIRECT SELLER CALL DESK -->
  <div class="bg-white rounded-2xl border-2 border-slate-200 p-4 sm:p-7 shadow-xs">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
      
      <!-- Left Photo Gallery (7 cols) -->
      <div class="lg:col-span-7 space-y-4 min-w-0">
        
        <!-- Active Main Photo -->
        <?php 
          $mainImgRaw = $machine['images'][0] ?? '';
          $cleanMainPath = ltrim($mainImgRaw, '/');
          $mainImgV = file_exists(__DIR__ . '/' . $cleanMainPath) ? filemtime(__DIR__ . '/' . $cleanMainPath) : '1';
          $mainImgUrl = '/' . $cleanMainPath;
        ?>
        <div class="relative aspect-[16/10] bg-slate-950 rounded-2xl overflow-hidden border-2 border-slate-200 shadow-inner group flex items-center justify-center">
          <?php echo getJmhPictureHtml($mainImgUrl, $tpl['h1'], 'w-full h-full object-contain mx-auto', 800, 500, 'eager', 'high', false, 'mainDetailImg', 'mainDetailWebpSource', 'w-full h-full flex items-center justify-center'); ?>
          <div class="absolute top-2.5 left-2.5 right-2.5 z-10 flex items-start justify-between gap-2 pointer-events-none">
            <div class="bg-slate-950/85 backdrop-blur-md text-white text-[11px] sm:text-xs px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-lg border border-white/20 font-bold flex items-center gap-1.5 min-w-0">
              <i class="fa-solid fa-location-dot text-joule-yellow shrink-0"></i>
              <span class="truncate"><span class="hidden sm:inline">Machine Location: </span><?php echo htmlspecialchars($tpl['machine_location']); ?></span>
            </div>
            <?php if (!empty($machine['video']) && file_exists(__DIR__ . '/' . ltrim((string)$machine['video'], '/'))): ?>
              <button
                type="button"
                onclick="var el=document.getElementById('runningVideoShowcase'); if(el){el.scrollIntoView({behavior:'smooth',block:'center'});} var v=document.getElementById('machineRunningVideo'); if(v){v.play().catch(function(){});}"
                class="pointer-events-auto shrink-0 bg-rose-600 hover:bg-rose-700 text-white text-[11px] sm:text-xs px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-lg border border-white/25 font-black flex items-center gap-1.5 shadow-lg cursor-pointer transition-colors whitespace-nowrap"
              >
                <i class="fa-solid fa-circle-play text-joule-yellow"></i>
                <span>Running Video</span>
              </button>
            <?php endif; ?>
          </div>
          <div class="absolute bottom-3 right-3 bg-slate-950/85 backdrop-blur-md text-white text-xs px-2.5 py-1 rounded-lg border border-white/20 flex items-center gap-1.5">
            <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
            <span>Genuine Photos</span>
          </div>
        </div>

        <!-- Image Gallery Thumbnails -->
        <?php if (count($machine['images']) > 1): ?>
        <div>
          <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500 mb-2">
            <span class="font-bold flex items-center gap-1.5">
              <i class="fa-solid fa-camera text-joule-brightblue"></i>
              <span><?php echo count($machine['images']); ?> Machine Inspection Photos</span>
            </span>
            <div class="flex items-center gap-3">
              <?php if (!empty($machine['video']) && file_exists(__DIR__ . '/' . ltrim((string)$machine['video'], '/'))): ?>
                <button
                  type="button"
                  onclick="var el=document.getElementById('runningVideoShowcase'); if(el){el.scrollIntoView({behavior:'smooth',block:'center'});} var v=document.getElementById('machineRunningVideo'); if(v){v.play().catch(function(){});}"
                  class="text-[11px] font-black text-rose-600 hover:text-rose-700 flex items-center gap-1 cursor-pointer"
                >
                  <i class="fa-solid fa-video"></i>
                  <span>Watch Running Video</span>
                </button>
              <?php endif; ?>
              <span class="text-[11px] text-slate-400">Click photo to view</span>
            </div>
          </div>

          <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-<?php echo min(5, count($machine['images'])); ?> gap-2 sm:gap-2.5">
            <?php foreach ($machine['images'] as $idx => $img): 
              $cleanImg = ltrim($img, '/');
              $imgV = file_exists(__DIR__ . '/' . $cleanImg) ? filemtime(__DIR__ . '/' . $cleanImg) : '1';
              $imgSrcWithV = htmlspecialchars('/' . $cleanImg . '?v=' . $imgV);
              $fullWebpUrl = getJmhWebpUrl('/' . $cleanImg);
              $fullWebpWithV = htmlspecialchars($fullWebpUrl . (is_file(__DIR__ . $fullWebpUrl) ? ('?v=' . (@filemtime(__DIR__ . $fullWebpUrl) ?: $imgV)) : ('?v=' . $imgV)));
            ?>
              <button 
                type="button" 
                onclick="var ws=document.getElementById('mainDetailWebpSource'); if(ws){ws.srcset='<?php echo $fullWebpWithV; ?>';} document.getElementById('mainDetailImg').src = '<?php echo $imgSrcWithV; ?>'; document.querySelectorAll('.thumb-btn').forEach(b => { b.classList.remove('border-joule-blue', 'ring-2', 'ring-joule-blue', 'opacity-100'); b.classList.add('opacity-75'); }); this.classList.add('border-joule-blue', 'ring-2', 'ring-joule-blue', 'opacity-100'); this.classList.remove('opacity-75');"
                class="thumb-btn aspect-[4/3] rounded-xl overflow-hidden border-2 transition-all cursor-pointer bg-slate-950 relative group <?php echo $idx === 0 ? 'border-joule-blue ring-2 ring-joule-blue opacity-100' : 'border-slate-300 opacity-80 hover:opacity-100 hover:border-joule-brightblue'; ?>"
                title="Photo <?php echo $idx + 1; ?> of <?php echo count($machine['images']); ?> - <?php echo htmlspecialchars($tpl['h1']); ?>"
              >
                <?php echo getJmhPictureHtml('/' . $cleanImg, $tpl['h1'] . ' - Photo ' . ($idx + 1), 'w-full h-full object-contain p-0.5 group-hover:scale-105 transition-transform', 160, 120, $idx === 0 ? 'eager' : 'lazy', '', true); ?>
                <span class="absolute bottom-1 right-1 bg-slate-900/80 text-white text-[9px] font-bold px-1 rounded"><?php echo $idx + 1; ?></span>
              </button>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <!-- VERIFIED RUNNING VIDEO SHOWCASE (When Available) -->
        <?php if (!empty($machine['video']) && file_exists(__DIR__ . '/' . ltrim((string)$machine['video'], '/'))):
          $cleanVideoPath = ltrim((string)$machine['video'], '/');
          $videoV = @filemtime(__DIR__ . '/' . $cleanVideoPath) ?: '1';
          $videoUrlWithV = '/' . $cleanVideoPath . '?v=' . $videoV;
        ?>
        <div id="runningVideoShowcase" class="rounded-2xl border-2 border-slate-200 bg-slate-950 overflow-hidden shadow-sm scroll-mt-28">
          <div class="px-4 py-2.5 bg-slate-900 text-white flex flex-wrap items-center justify-between gap-2 border-b border-slate-800">
            <span class="text-xs font-black uppercase tracking-wider flex items-center gap-2">
              <i class="fa-solid fa-circle-play text-joule-yellow"></i>
              <span>Actual Machine Running Video (Under Power)</span>
            </span>
            <span class="inline-flex items-center gap-1.5 bg-slate-700/80 text-slate-100 border border-slate-500/50 text-[10px] font-black px-2.5 py-0.5 rounded-full">
              <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
              <span>Seller-supplied video</span>
            </span>
          </div>
          <div class="bg-black flex items-center justify-center p-2 sm:p-3">
            <video
              id="machineRunningVideo"
              controls
              preload="metadata"
              playsinline
              <?php $videoPosterWebp = getJmhWebpUrl($mainImgUrl); $videoPosterV = is_file(__DIR__ . $videoPosterWebp) ? (@filemtime(__DIR__ . $videoPosterWebp) ?: $mainImgV) : $mainImgV; ?>
              poster="<?php echo htmlspecialchars($videoPosterWebp . '?v=' . $videoPosterV); ?>"
              aria-label="<?php echo htmlspecialchars((string)($machine['video_title'] ?? $tpl['h1'])); ?>"
              class="w-full max-h-[440px] rounded-xl bg-black outline-none"
            >
              <source src="<?php echo htmlspecialchars($videoUrlWithV); ?>" type="video/mp4">
              Your browser does not support HTML5 video playback.
            </video>
          </div>
          <?php if (!empty($machine['video_desc'])): ?>
          <div class="px-4 py-2.5 bg-slate-900/90 text-[11px] text-slate-300 border-t border-slate-800 leading-relaxed">
            <i class="fa-solid fa-video text-joule-yellow mr-1.5"></i>
            <?php echo htmlspecialchars((string)$machine['video_desc']); ?>
          </div>
          <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- SEPARATE LOCATION & MANUFACTURER TABLES (USER RECOMMENDATION) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
          
          <!-- Table 1: Manufacturer Information -->
          <div class="border border-slate-200 rounded-2xl overflow-hidden shadow-2xs bg-white min-w-0">
            <div class="bg-slate-900 text-white px-4 py-2.5 font-black text-xs uppercase tracking-wider flex items-center gap-2">
              <i class="fa-solid fa-industry text-joule-yellow shrink-0"></i>
              <span>Manufacturer Information</span>
            </div>
            <div class="overflow-x-auto">
              <table class="w-full text-xs">
                <tbody class="divide-y divide-slate-100">
                  <tr class="bg-slate-50/60">
                    <td class="px-3.5 py-2.5 text-slate-500 font-semibold w-1/3">Brand</td>
                    <td class="px-3.5 py-2.5 font-bold text-slate-900 break-words"><?php echo htmlspecialchars($tpl['short_brand']); ?></td>
                  </tr>
                  <tr>
                    <td class="px-3.5 py-2.5 text-slate-500 font-semibold">Manufacturer</td>
                    <td class="px-3.5 py-2.5 font-bold text-slate-900 break-words">
                      <?php
                        $mfgHubSlug = '';
                        foreach (['komatsu', 'amada', 'dingli', 'haitian', 'sakamura'] as $knownMfg) {
                            if (stripos($tpl['short_brand'] . ' ' . $tpl['manufacturer'], $knownMfg) !== false) {
                                $mfgHubSlug = $knownMfg;
                                break;
                            }
                        }
                        if ($mfgHubSlug !== ''):
                      ?>
                        <a href="/manufacturer/<?php echo htmlspecialchars($mfgHubSlug); ?>" class="text-joule-brightblue hover:underline">
                          <?php echo htmlspecialchars($tpl['manufacturer']); ?>
                        </a>
                      <?php else: ?>
                        <?php echo htmlspecialchars($tpl['manufacturer']); ?>
                      <?php endif; ?>
                    </td>
                  </tr>
                  <tr class="bg-slate-50/60">
                    <td class="px-3.5 py-2.5 text-slate-500 font-semibold">Country</td>
                    <td class="px-3.5 py-2.5 font-bold text-slate-900">
                      <div class="flex items-center gap-1.5">
                        <?php echo getCountryFlagHtml($tpl['manufacturer_country'], 'w-4 h-3 shrink-0'); ?>
                        <span><?php echo htmlspecialchars($tpl['manufacturer_country']); ?> (Origin)</span>
                      </div>
                    </td>
                  </tr>
                  <tr>
                    <td class="px-3.5 py-2.5 text-slate-500 font-semibold">Model</td>
                    <td class="px-3.5 py-2.5 font-bold text-slate-900 break-words"><?php echo htmlspecialchars($machine['model']); ?></td>
                  </tr>
                  <tr class="bg-slate-50/60">
                    <td class="px-3.5 py-2.5 text-slate-500 font-semibold">Year</td>
                    <td class="px-3.5 py-2.5 font-bold text-slate-900"><?php echo htmlspecialchars($machine['year']); ?></td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Table 2: Seller Information -->
          <div class="border border-slate-200 rounded-2xl overflow-hidden shadow-2xs bg-white min-w-0">
            <div class="bg-slate-900 text-white px-4 py-2.5 font-black text-xs uppercase tracking-wider flex items-center gap-2">
              <i class="fa-solid fa-store text-emerald-400 shrink-0"></i>
              <span>Seller Information</span>
            </div>
            <div class="overflow-x-auto">
              <table class="w-full text-xs">
                <tbody class="divide-y divide-slate-100">
                  <tr class="bg-slate-50/60">
                    <td class="px-3.5 py-2.5 text-slate-500 font-semibold w-1/3">Seller Company</td>
                    <td class="px-3.5 py-2.5 font-bold text-slate-900 break-words"><?php echo htmlspecialchars($tpl['seller_company']); ?></td>
                  </tr>
                  <tr>
                    <td class="px-3.5 py-2.5 text-slate-500 font-semibold">Seller Location</td>
                    <td class="px-3.5 py-2.5 font-bold text-slate-900 break-words"><?php echo htmlspecialchars($tpl['seller_location']); ?></td>
                  </tr>
                  <tr class="bg-slate-50/60">
                    <td class="px-3.5 py-2.5 text-slate-500 font-semibold">Machine Location</td>
                    <td class="px-3.5 py-2.5 font-bold text-slate-900 break-words"><?php echo htmlspecialchars($tpl['machine_location']); ?></td>
                  </tr>
                  <tr>
                    <td class="px-3.5 py-2.5 text-slate-500 font-semibold">Contact Seller</td>
                    <td class="px-3.5 py-2.5 font-bold text-emerald-700">Submit Enquiry on Joule Machine Hub</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

        </div>

      </div>

      <!-- Right Title & Direct Seller Contact Desk (5 cols) -->
      <div class="lg:col-span-5 space-y-5 min-w-0">
        
        <!-- Price on Enquiry Box -->
        <div class="bg-gradient-to-br from-blue-50 to-amber-50/40 rounded-2xl p-4 sm:p-5 border-2 border-blue-200 shadow-xs">
          <div class="flex flex-wrap items-center justify-between gap-1.5">
            <span class="text-[10px] sm:text-[11px] text-slate-500 font-black uppercase tracking-wider">
              COMMERCIAL PRICING:
            </span>
            <span class="text-[10px] sm:text-xs font-bold text-slate-800 bg-slate-100 border border-slate-300 px-2 sm:px-2.5 py-0.5 rounded-full shrink-0">
              Seller-listed
            </span>
          </div>
          
          <div class="mt-2 space-y-1.5">
            <button
              type="button"
              onclick="if(window.jmhTrackEvent){jmhTrackEvent('buyer_enquiry_start',{page_type:'product',category:<?php echo htmlspecialchars(json_encode((string)($machine['category'] ?? '')), ENT_QUOTES); ?>,brand:<?php echo htmlspecialchars(json_encode((string)($tpl['short_brand'] ?? '')), ENT_QUOTES); ?>,city:<?php echo htmlspecialchars(json_encode((string)($machine['city'] ?? '')), ENT_QUOTES); ?>,country:<?php echo htmlspecialchars(json_encode((string)($machine['country'] ?? '')), ENT_QUOTES); ?>,listing_id:<?php echo htmlspecialchars(json_encode((string)($machine['id'] ?? $machine['slug'] ?? '')), ENT_QUOTES); ?>});} openInquiryModal(<?php echo $machineJson; ?>)"
              class="text-left text-2xl sm:text-3xl font-black text-joule-blue hover:text-emerald-700 transition-colors flex items-center gap-2 cursor-pointer"
            >
              <span>Price on Enquiry</span>
              <i class="fa-solid fa-arrow-up-right-from-square text-base text-emerald-600"></i>
            </button>
            <p class="text-xs sm:text-sm font-semibold text-slate-600">
              Price on enquiry &mdash; Ex-Works / FOB to be confirmed directly with the seller.
            </p>
          </div>

          <div class="text-[11px] text-slate-600 mt-3 pt-2.5 border-t border-slate-200 flex items-center justify-between">
            <span>Marketplace: <strong class="text-slate-900">Joule Machine Hub</strong></span>
            <button 
              type="button" 
              onclick="shareMachine('<?php echo addslashes($tpl['h1']); ?>', '<?php echo $canonicalUrl; ?>')" 
              class="px-2.5 py-1 rounded-lg border border-slate-300 text-slate-700 hover:text-emerald-700 bg-white text-xs font-bold flex items-center gap-1 cursor-pointer"
            >
              <i class="fa-solid fa-share-nodes text-emerald-600"></i>
              <span>Share</span>
            </button>
          </div>
        </div>

        <!-- DIRECT ENQUIRY CARD -->
        <div class="border-2 border-slate-200 bg-white rounded-2xl p-5 space-y-4 shadow-sm">
          
          <div class="space-y-2.5">
            <?php if (!empty($machine['direct_location_display'])): ?>
            <div class="bg-emerald-50 border border-emerald-200 rounded-xl px-3.5 py-2.5 text-xs text-emerald-950 flex items-start gap-2.5">
              <i class="fa-solid fa-location-dot text-emerald-600 mt-0.5 shrink-0"></i>
              <div>
                <div class="font-black text-emerald-900">Available at Our <?php echo htmlspecialchars($machine['city']); ?> End for Sale</div>
                <div class="text-[11px] text-emerald-800 mt-0.5">Physical Location: <strong><?php echo htmlspecialchars($tpl['seller_location']); ?></strong> • Ready for Live Inspection</div>
              </div>
            </div>
            <?php endif; ?>

            <button 
              type="button" 
              onclick="if(window.jmhTrackEvent){jmhTrackEvent('buyer_enquiry_start',{page_type:'product',category:<?php echo htmlspecialchars(json_encode((string)($machine['category'] ?? '')), ENT_QUOTES); ?>,brand:<?php echo htmlspecialchars(json_encode((string)($tpl['short_brand'] ?? '')), ENT_QUOTES); ?>,city:<?php echo htmlspecialchars(json_encode((string)($machine['city'] ?? '')), ENT_QUOTES); ?>,country:<?php echo htmlspecialchars(json_encode((string)($machine['country'] ?? '')), ENT_QUOTES); ?>,listing_id:<?php echo htmlspecialchars(json_encode((string)($machine['id'] ?? $machine['slug'] ?? '')), ENT_QUOTES); ?>});} openInquiryModal(<?php echo $machineJson; ?>)" 
              class="w-full bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white font-black py-3.5 px-4 rounded-xl flex items-center justify-center gap-3 shadow-lg shadow-emerald-600/30 transition-all text-sm cursor-pointer"
            >
              <div class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-file-signature text-white text-base"></i>
              </div>
              <div class="text-left">
                <div class="text-[10px] uppercase text-emerald-200 leading-none">Get Price / RFQ</div>
                <div class="text-sm font-black">Enquire for Price &amp; Availability</div>
              </div>
            </button>

            <button 
              type="button" 
              onclick="openInquiryModal(<?php echo $machineJson; ?>)" 
              class="w-full bg-joule-navy hover:bg-blue-900 text-joule-yellow font-black py-2.5 px-3 rounded-xl text-xs flex items-center justify-center gap-1.5 transition-colors cursor-pointer border border-blue-950"
            >
              <i class="fa-solid fa-tags"></i>
              <span>Request Quote &amp; Availability</span>
            </button>

            <?php if (!empty($machine['video']) && file_exists(__DIR__ . '/' . ltrim((string)$machine['video'], '/'))): ?>
            <button
              type="button"
              onclick="var el=document.getElementById('runningVideoShowcase'); if(el){el.scrollIntoView({behavior:'smooth',block:'center'});} var v=document.getElementById('machineRunningVideo'); if(v){v.play().catch(function(){});}"
              class="w-full bg-rose-600 hover:bg-rose-700 text-white font-black py-2.5 px-3 rounded-xl text-xs flex items-center justify-center gap-2 transition-colors cursor-pointer shadow-xs"
            >
              <i class="fa-solid fa-circle-play text-joule-yellow"></i>
              <span>Watch Machine Running Video</span>
            </button>
            <?php endif; ?>
          </div>

          <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 text-xs text-slate-600 space-y-1.5">
            <div class="flex items-center gap-2 font-bold text-slate-900 text-xs">
              <i class="fa-solid fa-circle-check text-emerald-600"></i>
              <span>Direct Seller Connection</span>
            </div>
            <p class="text-[11px] text-slate-500 leading-snug">
              Details are seller-supplied. Submit an enquiry to confirm pricing (Ex-Works / FOB), machine condition, and location directly with the seller. <a href="/about#verification" class="text-joule-brightblue font-bold hover:underline">How listings are handled &rarr;</a>
            </p>
          </div>

        </div>

        <!-- QUICK MACHINE SPECIFICATIONS CARD (Right Column Summary) -->
        <?php if (!empty($machine['specs']) && is_array($machine['specs'])): ?>
        <div class="border-2 border-slate-200 bg-white rounded-2xl overflow-hidden shadow-sm">
          <div class="bg-slate-900 text-white px-4 py-2.5 flex items-center justify-between gap-2">
            <span class="text-xs font-black uppercase tracking-wider flex items-center gap-2">
              <i class="fa-solid fa-list-check text-joule-yellow"></i>
              <span>Machine Specifications</span>
            </span>
            <button type="button" onclick="document.getElementById('machine-specifications')?.scrollIntoView({behavior:'smooth'});" class="text-[11px] font-bold text-joule-yellow hover:underline shrink-0 cursor-pointer">Full Specs &darr;</button>
          </div>
          <div class="divide-y divide-slate-100 text-xs">
            <div class="flex items-start justify-between gap-3 px-3.5 py-2 bg-slate-50/70">
              <span class="text-slate-500 font-semibold shrink-0">Make / Model</span>
              <span class="font-black text-slate-900 text-right"><?php echo htmlspecialchars($tpl['short_brand'] . ' ' . $machine['model']); ?></span>
            </div>
            <?php
              $summaryCount = 0;
              foreach ($machine['specs'] as $qKey => $qVal):
                if ($summaryCount >= 11) break;
                $summaryCount++;
                $rowBg = ($summaryCount % 2 === 0) ? 'bg-slate-50/70' : 'bg-white';
            ?>
              <div class="flex items-start justify-between gap-3 px-3.5 py-2 <?php echo $rowBg; ?>">
                <span class="text-slate-500 font-semibold shrink-0 max-w-[46%]"><?php echo htmlspecialchars($qKey); ?></span>
                <span class="font-bold text-slate-900 text-right break-words"><?php echo htmlspecialchars($qVal); ?></span>
              </div>
            <?php endforeach; ?>
          </div>
          <div class="px-3.5 py-2.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-2">
            <button type="button" onclick="document.getElementById('machine-specifications')?.scrollIntoView({behavior:'smooth'});" class="text-xs font-black text-joule-brightblue hover:underline cursor-pointer">
              View All <?php echo count($machine['specs']); ?> Specifications &darr;
            </button>
            <?php if (!empty($machine['video']) && file_exists(__DIR__ . '/' . ltrim((string)$machine['video'], '/'))): ?>
              <button type="button" onclick="document.getElementById('runningVideoShowcase')?.scrollIntoView({behavior:'smooth'});" class="text-xs font-black text-rose-600 hover:underline flex items-center gap-1 cursor-pointer">
                <i class="fa-solid fa-video text-[10px]"></i>
                <span>Running Video</span>
              </button>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>

      </div>

    </div>
  </div>

  <!-- SECTION 1: [Machine Name] Overview (INTRODUCTION) -->
  <div class="bg-white rounded-2xl border-2 border-slate-200 p-5 sm:p-7 shadow-xs space-y-4">
    <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
      <div class="w-10 h-10 rounded-xl bg-blue-100 text-joule-brightblue flex items-center justify-center text-lg font-bold shrink-0">
        <i class="fa-solid fa-circle-info"></i>
      </div>
      <div class="min-w-0">
        <h2 class="text-lg sm:text-xl font-black text-slate-950 break-words"><?php echo htmlspecialchars($tpl['h1']); ?></h2>
        <p class="text-xs text-slate-500">Overview, primary specifications, and marketplace details.</p>
      </div>
    </div>

    <div class="text-xs sm:text-sm text-slate-700 leading-relaxed space-y-3.5 pt-1">
      <p>
        <?php echo htmlspecialchars($tpl['intro_text_1']); ?>
      </p>
      <p>
        <?php echo htmlspecialchars($tpl['intro_text_2']); ?>
      </p>
      <p class="text-slate-600 bg-slate-50 border border-slate-200 rounded-xl p-3.5">
        <strong>Joule Machine Hub</strong> connects machinery buyers with sellers through an online industrial machinery marketplace. Buyers can review the available machine information and submit an enquiry to connect directly with the seller for current pricing, availability, condition and other details.
      </p>
    </div>
  </div>

  <!-- SECTION 2: Machine Overview -->
  <div class="bg-white rounded-2xl border-2 border-slate-200 p-5 sm:p-7 shadow-xs space-y-4">
    <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
      <div class="w-10 h-10 rounded-xl bg-blue-100 text-joule-brightblue flex items-center justify-center text-lg font-bold shrink-0">
        <i class="fa-solid fa-gears"></i>
      </div>
      <div class="min-w-0">
        <h2 class="text-lg sm:text-xl font-black text-slate-950">Machine Overview</h2>
        <p class="text-xs text-slate-500">Operating mechanism, engineering features, and industrial purpose.</p>
      </div>
    </div>

    <div class="text-xs sm:text-sm text-slate-700 leading-relaxed space-y-3.5 pt-1">
      <p>
        <?php echo htmlspecialchars($tpl['machine_overview_1']); ?>
      </p>
      <p>
        <?php echo htmlspecialchars($tpl['machine_overview_2']); ?>
      </p>
      <?php if (!empty($machine['detailed_desc']) && $machine['detailed_desc'] !== $tpl['machine_overview_1']): ?>
        <p class="text-slate-600">
          <?php echo htmlspecialchars($machine['detailed_desc']); ?>
        </p>
      <?php endif; ?>
      <p class="text-slate-800 font-medium pt-1">
        Buyers interested in this used <?php echo htmlspecialchars(strtolower($tpl['clean_type'])); ?> can contact the listing seller through Joule Machine Hub to request additional photographs, operating videos, maintenance information and commercial details.
      </p>
    </div>
  </div>

  <!-- SECTION 3: Machine Specifications (COMPLETE STRUCTURED TABLE) -->
  <div id="machine-specifications" class="bg-white rounded-2xl border-2 border-slate-200 p-5 sm:p-7 shadow-xs space-y-6 scroll-mt-28">
    <div class="flex items-center justify-between gap-2 border-b border-slate-200 pb-4">
      <div class="flex items-center gap-3 min-w-0">
        <div class="w-10 h-10 rounded-xl bg-joule-yellow text-slate-950 flex items-center justify-center text-lg font-bold shadow-xs shrink-0">
          <i class="fa-solid fa-list-check"></i>
        </div>
        <div class="min-w-0">
          <h2 class="text-lg sm:text-xl font-black text-slate-950">Machine Specifications &amp; Technical Parameters</h2>
          <p class="text-xs text-slate-500">Manufacturer specifications and technical operating parameters.</p>
        </div>
      </div>

      <span class="text-xs bg-slate-100 text-slate-700 font-bold px-3 py-1 rounded-full border border-slate-200 hidden sm:inline shrink-0">
        Seller-supplied specs
      </span>
    </div>

    <!-- Core Specifications Structured List / Table -->
    <div class="border border-slate-200 rounded-2xl overflow-hidden divide-y divide-slate-100 text-xs sm:text-sm">
      
      <!-- Manufacturer -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 sm:gap-4 p-3.5 bg-slate-50/70">
        <span class="text-slate-500 font-semibold shrink-0">Manufacturer</span>
        <span class="font-black text-slate-950 text-left sm:text-right break-words"><?php echo htmlspecialchars($tpl['manufacturer']); ?></span>
      </div>

      <!-- Model -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 sm:gap-4 p-3.5 bg-white">
        <span class="text-slate-500 font-semibold shrink-0">Model</span>
        <span class="font-black text-slate-950 text-left sm:text-right break-words"><?php echo htmlspecialchars($machine['model']); ?></span>
      </div>

      <!-- Manufacturing Year -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 sm:gap-4 p-3.5 bg-slate-50/70">
        <span class="text-slate-500 font-semibold shrink-0">Manufacturing Year</span>
        <span class="font-black text-slate-950 text-left sm:text-right"><?php echo htmlspecialchars($machine['year']); ?></span>
      </div>

      <!-- Equipment Type -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 sm:gap-4 p-3.5 bg-white">
        <span class="text-slate-500 font-semibold shrink-0">Equipment Type</span>
        <span class="font-black text-slate-950 text-left sm:text-right break-words"><?php echo htmlspecialchars($tpl['clean_type']); ?></span>
      </div>

      <!-- Machine Condition -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 sm:gap-4 p-3.5 bg-slate-50/70">
        <span class="text-slate-500 font-semibold shrink-0">Machine Condition</span>
        <span class="font-black text-emerald-700 text-left sm:text-right break-words"><?php echo htmlspecialchars($machine['condition'] ?? 'Excellent (Running Condition)'); ?></span>
      </div>

      <!-- Production Capacity / Primary Metric -->
      <?php if (!empty($tpl['capacity_val'])): ?>
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 sm:gap-4 p-3.5 bg-white">
        <span class="text-slate-500 font-semibold shrink-0"><?php echo htmlspecialchars($tpl['capacity_key'] ?: 'Capacity / Primary Metric'); ?></span>
        <span class="font-black text-slate-950 text-left sm:text-right break-words"><?php echo htmlspecialchars($tpl['capacity_val']); ?></span>
      </div>
      <?php endif; ?>

      <!-- Power Requirements -->
      <?php if (!empty($tpl['power_val'])): ?>
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 sm:gap-4 p-3.5 bg-slate-50/70">
        <span class="text-slate-500 font-semibold shrink-0">Power Requirements</span>
        <span class="font-black text-slate-950 text-left sm:text-right break-words"><?php echo htmlspecialchars($tpl['power_val']); ?></span>
      </div>
      <?php endif; ?>

      <!-- Dimensions -->
      <?php if (!empty($tpl['dimensions_val'])): ?>
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 sm:gap-4 p-3.5 bg-white">
        <span class="text-slate-500 font-semibold shrink-0">Dimensions</span>
        <span class="font-black text-slate-950 text-left sm:text-right break-words"><?php echo htmlspecialchars($tpl['dimensions_val']); ?></span>
      </div>
      <?php endif; ?>

      <!-- Machine Weight -->
      <?php if (!empty($tpl['weight_val'])): ?>
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 sm:gap-4 p-3.5 bg-slate-50/70">
        <span class="text-slate-500 font-semibold shrink-0">Machine Weight</span>
        <span class="font-black text-slate-950 text-left sm:text-right break-words"><?php echo htmlspecialchars($tpl['weight_val']); ?></span>
      </div>
      <?php endif; ?>

      <!-- All Other Relevant Specifications Available for That Machine -->
      <?php 
        $rowIdx = 0;
        foreach ($tpl['other_specs'] as $specLbl => $specVal):
          $rowIdx++;
          $bgClass = ($rowIdx % 2 === 1) ? 'bg-white' : 'bg-slate-50/70';
      ?>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 sm:gap-4 p-3.5 <?php echo $bgClass; ?>">
          <span class="text-slate-500 font-semibold shrink-0"><?php echo htmlspecialchars($specLbl); ?></span>
          <span class="font-black text-slate-950 text-left sm:text-right break-words"><?php echo htmlspecialchars($specVal); ?></span>
        </div>
      <?php endforeach; ?>

    </div>

    <!-- Disclaimer Note Under Specifications -->
    <p class="text-xs text-slate-500 italic">
      Specifications are based on the information supplied in this listing. Buyers should confirm the technical details with the seller before purchase.
    </p>

  </div>

  <!-- SECTION 4: Applications of [Machine Name] -->
  <div class="bg-white rounded-2xl border-2 border-slate-200 p-5 sm:p-7 shadow-xs space-y-5">
    <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-4">
      <div class="flex items-center gap-3 min-w-0">
        <div class="w-10 h-10 rounded-xl bg-blue-100 text-joule-brightblue flex items-center justify-center text-lg font-bold shrink-0">
          <i class="fa-solid fa-industry"></i>
        </div>
        <div class="min-w-0">
          <h2 class="text-lg sm:text-xl font-black text-slate-950">Applications of <?php echo htmlspecialchars($tpl['short_brand'] . ' ' . $machine['model'] . ' ' . $tpl['clean_type']); ?></h2>
          <?php $isLiftEquip = (stripos($tpl['clean_type'], 'scissor lift') !== false || stripos($machine['category'] ?? '', 'lift') !== false || stripos($machine['category'] ?? '', 'access') !== false); ?>
          <p class="text-xs text-slate-500"><?php echo $isLiftEquip ? 'Typical elevated access, facility maintenance, and industrial work applications.' : 'Typical manufacturing operations, production tasks, and industrial processes.'; ?></p>
        </div>
      </div>
      <span class="text-xs bg-blue-50 text-joule-brightblue font-bold px-3 py-1 rounded-full border border-blue-200 hidden sm:inline shrink-0">
        <?php echo htmlspecialchars($machine['category']); ?>
      </span>
    </div>

    <p class="text-xs sm:text-sm text-slate-700">
      <?php echo $isLiftEquip
        ? htmlspecialchars($tpl['clean_type']) . ' are commonly used for elevated access, installation, and maintenance tasks across industrial and commercial facilities.'
        : htmlspecialchars($tpl['clean_type']) . ' are commonly used in industrial manufacturing and production workflows where consistent capacity and repeatable performance are required.'; ?>
    </p>

    <div class="space-y-1">
      <div class="text-xs font-bold text-slate-900 mb-2">Typical applications include:</div>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <?php foreach ($tpl['applications'] as $app): ?>
          <div class="flex items-start gap-2.5 bg-slate-50 border border-slate-200 p-3 rounded-xl text-xs sm:text-sm text-slate-800">
            <i class="fa-solid fa-circle-check text-emerald-600 mt-0.5 text-xs shrink-0"></i>
            <span class="font-medium"><?php echo htmlspecialchars($app); ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <p class="text-xs text-slate-500 italic pt-1">
      The suitability of this particular machine depends on its actual condition, operating environment and manufacturer specifications.
    </p>
  </div>

  <!-- SECTION 5: Machine Condition and Availability -->
  <div class="bg-white rounded-2xl border-2 border-slate-200 p-5 sm:p-7 shadow-xs space-y-5">
    <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
      <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center text-lg font-bold shrink-0">
        <i class="fa-solid fa-clipboard-check"></i>
      </div>
      <div class="min-w-0">
        <h2 class="text-lg sm:text-xl font-black text-slate-950">Machine Condition and Availability</h2>
        <p class="text-xs text-slate-500">Verification checklist and location details for prospective buyers.</p>
      </div>
    </div>

    <div class="text-xs sm:text-sm text-slate-700 space-y-3.5">
      <p>
        This machine is advertised as a used <?php echo htmlspecialchars($machine['year'] . ' ' . $tpl['manufacturer'] . ' ' . $machine['model'] . ' ' . strtolower($tpl['clean_type'])); ?>.
      </p>

      <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-2">
        <div class="font-bold text-slate-900 text-xs sm:text-sm">For the latest information, buyers should contact the seller to confirm:</div>
        <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs text-slate-700 pt-1">
          <li class="flex items-center gap-2">
            <span class="w-1.5 h-1.5 rounded-full bg-blue-600 shrink-0"></span>
            <span>Current machine availability</span>
          </li>
          <li class="flex items-center gap-2">
            <span class="w-1.5 h-1.5 rounded-full bg-blue-600 shrink-0"></span>
            <span>Actual machine location</span>
          </li>
          <li class="flex items-center gap-2">
            <span class="w-1.5 h-1.5 rounded-full bg-blue-600 shrink-0"></span>
            <span>Operating condition</span>
          </li>
          <li class="flex items-center gap-2">
            <span class="w-1.5 h-1.5 rounded-full bg-blue-600 shrink-0"></span>
            <span>Working hours and usage history</span>
          </li>
          <li class="flex items-center gap-2">
            <span class="w-1.5 h-1.5 rounded-full bg-blue-600 shrink-0"></span>
            <span>Maintenance and service records</span>
          </li>
          <li class="flex items-center gap-2">
            <span class="w-1.5 h-1.5 rounded-full bg-blue-600 shrink-0"></span>
            <span>Available photographs and operating videos</span>
          </li>
          <li class="flex items-center gap-2">
            <span class="w-1.5 h-1.5 rounded-full bg-blue-600 shrink-0"></span>
            <span>Asking price and payment terms</span>
          </li>
        </ul>
      </div>

      <!-- CRITICAL LOCATION DISTINCTION CALLOUT BOX (AS REQUIRED BY USER) -->
      <div class="bg-amber-50 border-2 border-amber-300 rounded-xl p-4 text-xs sm:text-sm text-amber-950 flex items-start gap-3">
        <i class="fa-solid fa-triangle-exclamation text-amber-700 text-base mt-0.5 shrink-0"></i>
        <div>
          <strong class="font-bold">Important Location Notice:</strong> The manufacturer country (<strong><?php echo htmlspecialchars($tpl['manufacturer_country']); ?></strong>), seller location (<strong><?php echo htmlspecialchars($tpl['seller_location']); ?></strong>) and current machine location (<strong><?php echo htmlspecialchars($tpl['machine_location']); ?></strong>) are separate details. The actual seller and machine location should be confirmed directly before making a purchase decision.
        </div>
      </div>

    </div>
  </div>

  <!-- SECTION 6: Connect with the Seller (HIGH CONVERSION CTA) -->
  <div class="bg-gradient-to-r from-joule-navy to-joule-blue text-white rounded-2xl p-6 sm:p-8 space-y-5 border-2 border-joule-yellow shadow-xl">
    <div class="space-y-2">
      <h2 class="text-xl sm:text-2xl font-black text-joule-yellow flex items-center gap-2.5">
        <i class="fa-solid fa-handshake"></i>
        <span>Connect with the Seller</span>
      </h2>
      <p class="text-xs sm:text-sm text-blue-100 leading-relaxed max-w-3xl">
        Interested in purchasing this used <?php echo htmlspecialchars($tpl['short_brand'] . ' ' . $machine['model'] . ' ' . strtolower($tpl['clean_type'])); ?>?
      </p>
      <p class="text-xs sm:text-sm text-blue-200 leading-relaxed max-w-3xl">
        Submit an enquiry through Joule Machine Hub to express your interest and request additional information. Your enquiry will be shared with the relevant listing seller so you can discuss machine availability, pricing, specifications and purchase arrangements directly.
      </p>
      <p class="text-xs sm:text-sm text-blue-200 leading-relaxed max-w-3xl">
        Whether you are sourcing used machinery for industrial maintenance, warehouse operations, manufacturing production or plant expansion, Joule Machine Hub helps connect machinery buyers with sellers through a single online marketplace.
      </p>
    </div>

    <div class="pt-2 flex flex-col sm:flex-row sm:items-center gap-4">
      <button 
        type="button" 
        onclick="openInquiryModal(<?php echo $machineJson; ?>)" 
        class="bg-joule-yellow hover:bg-amber-400 active:bg-amber-500 text-slate-950 font-black text-sm sm:text-base py-3.5 px-6 rounded-xl shadow-lg cursor-pointer border border-amber-300 transition-all hover:scale-105 flex items-center justify-center gap-2.5"
      >
        <i class="fa-solid fa-paper-plane text-base"></i>
        <span>Send an Enquiry Today to Connect with the Seller</span>
      </button>

      <?php if ($sellerResponse !== ''): ?>
      <div class="text-xs text-blue-200 flex items-center gap-2">
        <i class="fa-solid fa-clock-rotate-left text-joule-yellow"></i>
        <span>Typical response time: <?php echo htmlspecialchars($sellerResponse); ?></span>
      </div>
      <?php else: ?>
      <div class="text-xs text-blue-200 flex items-center gap-2">
        <i class="fa-solid fa-tag text-joule-yellow"></i>
        <span>Price on enquiry &mdash; Ex-Works / FOB to be confirmed</span>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- SECTION 7: Frequently Asked Questions (7 MACHINE-SPECIFIC QUESTIONS) -->
  <div class="bg-white rounded-2xl border-2 border-slate-200 p-5 sm:p-7 shadow-xs space-y-5">
    <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-4">
      <div class="flex items-center gap-3 min-w-0">
        <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center text-lg font-bold shrink-0">
          <i class="fa-solid fa-circle-question"></i>
        </div>
        <div class="min-w-0">
          <h2 class="text-lg sm:text-xl font-black text-slate-950">Frequently Asked Questions</h2>
          <p class="text-xs text-slate-500">Essential answers regarding <?php echo htmlspecialchars($tpl['short_brand'] . ' ' . $machine['model']); ?>, specifications, location, and seller enquiry.</p>
        </div>
      </div>
      <span class="bg-slate-100 text-slate-700 text-xs font-black px-2.5 py-1 rounded-full border border-slate-200 hidden sm:inline shrink-0">
        Buyer FAQ
      </span>
    </div>

    <?php echo renderJmhFaqItems($tpl['faqs']); ?>
  </div>

  <!-- SECTION 7b: Verified Buyer & Inspection Feedback Carousel (MATCHES GOOGLE REVIEW SCHEMA) -->
  <?php echo renderVerifiedEquipmentReviewsSection($machine, $productReviews, $tpl, [
      'kicker' => 'Verified Inspection Feedback',
      'heading' => 'Inspection &amp; Technical Buyer Reviews',
      'showMachineLink' => false,
      'countLabel' => 'Verified Inspections'
  ]); ?>

  <!-- SECTION 8: Disclaimer (EXACT WORDING FROM USER) -->
  <div class="bg-slate-50 rounded-2xl border-2 border-slate-200 p-5 sm:p-6 shadow-xs space-y-2.5">
    <div class="flex items-center gap-2 font-black text-slate-900 text-xs sm:text-sm uppercase tracking-wider">
      <i class="fa-solid fa-scale-balanced text-slate-600"></i>
      <span>Disclaimer</span>
    </div>
    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
      Machine specifications, photographs, pricing, availability, condition and location details are provided by the respective listing seller. Joule Machine Hub operates as an online marketplace connecting machinery buyers and sellers and does not own or physically inspect the listed equipment. Buyers are responsible for independently verifying machine condition, specifications, seller credentials, commercial terms and location before completing a transaction.
    </p>
  </div>

  <!-- SECTION 8b: Related Hub & Engineering Guides Links (Crawl Pathways) -->
  <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
    <div class="text-xs font-black text-slate-900 uppercase tracking-wider flex items-center gap-2">
      <i class="fa-solid fa-compass text-joule-brightblue"></i>
      <span>Related Category, Location Hubs &amp; Buyer Resources</span>
    </div>
    <div class="flex flex-wrap gap-2 text-xs font-bold">
      <a href="/<?php echo htmlspecialchars(getCategoryUrl($machine['category'])); ?>" class="px-3 py-1.5 rounded-xl bg-blue-50 text-joule-blue border border-blue-200 hover:bg-blue-100">
        All <?php echo htmlspecialchars($machine['category']); ?>
      </a>
      <a href="/<?php echo htmlspecialchars(getCountryUrl($machine['country'])); ?>" class="px-3 py-1.5 rounded-xl bg-slate-50 text-slate-800 border border-slate-200 hover:bg-slate-100">
        <?php echo htmlspecialchars($machine['country']); ?> Machinery Hub
      </a>
      <a href="/<?php echo htmlspecialchars(getCityUrl($machine['city'])); ?>" class="px-3 py-1.5 rounded-xl bg-slate-50 text-slate-800 border border-slate-200 hover:bg-slate-100">
        Machines in <?php echo htmlspecialchars($machine['city']); ?>
      </a>
      <a href="/category" class="px-3 py-1.5 rounded-xl bg-slate-50 text-slate-800 border border-slate-200 hover:bg-slate-100">
        All Machinery Categories
      </a>
      <a href="/blog" class="px-3 py-1.5 rounded-xl bg-amber-50 text-amber-900 border border-amber-200 hover:bg-amber-100">
        Inspection &amp; Buying Guides
      </a>
      <a href="/about#verification" class="px-3 py-1.5 rounded-xl bg-slate-50 text-slate-800 border border-slate-200 hover:bg-slate-100">
        Listing Verification Info
      </a>
      <a href="/sell-machinery" class="px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-900 border border-emerald-200 hover:bg-emerald-100">
        Sell used <?php echo htmlspecialchars(strtolower($machine['category'])); ?>
      </a>
    </div>
  </div>

  <!-- SECTION 9: Similar Machinery Listings (SEO INTERNAL LINKING) -->
  <div class="jmh-lazy-section bg-white rounded-2xl border-2 border-slate-200 p-5 sm:p-7 shadow-xs space-y-6">
    <div class="flex items-center justify-between">
      <div>
        <h2 class="text-lg sm:text-xl font-black text-slate-950">Similar Machinery Listings</h2>
        <p class="text-xs text-slate-500">Explore other available equipment in <?php echo htmlspecialchars($machine['category']); ?> and <?php echo htmlspecialchars($machine['country']); ?>.</p>
      </div>
      <a href="/" class="text-xs font-bold text-joule-brightblue hover:underline hidden sm:inline">
        View All Equipment &rarr;
      </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <?php foreach ($relatedMachines as $rm): ?>
        <a 
          href="<?php echo htmlspecialchars(getMachineUrl($rm)); ?>" 
          class="bg-slate-50 border border-slate-200 hover:border-joule-brightblue rounded-xl p-3.5 transition-all group flex flex-col justify-between hover:shadow-lg"
        >
          <div>
            <div class="aspect-[16/10] bg-slate-900 rounded-xl overflow-hidden mb-3 relative">
              <?php echo getMachineThumbPictureHtml($rm['images'][0], 'Used ' . ($rm['brand'] ?? '') . ' ' . ($rm['model'] ?? '') . ' ' . ($rm['equipment_type'] ?? $rm['category']), 'w-full h-full object-cover group-hover:scale-105 transition-transform', 480, 300, 'lazy'); ?>
              <span class="absolute top-2 left-2 bg-slate-950/80 text-white text-[9px] font-bold px-2 py-0.5 rounded">
                <?php echo htmlspecialchars($rm['year']); ?>
              </span>
            </div>
            <div class="text-[10px] text-joule-brightblue font-black uppercase tracking-wider">
              <?php echo htmlspecialchars($rm['brand']); ?>
            </div>
            <h3 class="font-black text-slate-900 text-xs sm:text-sm line-clamp-2 mt-0.5 group-hover:text-joule-brightblue">
              <?php echo htmlspecialchars($rm['title']); ?>
            </h3>
            <div class="text-[11px] text-slate-600 mt-1 flex items-center gap-1.5 truncate">
              <span class="shrink-0"><?php echo getCountryFlagHtml($rm['country'] ?? 'Japan', 'w-3.5 h-2.5'); ?></span>
              <span class="font-bold text-slate-800 truncate"><?php echo htmlspecialchars($rm['city']); ?><span class="text-slate-400 text-[10px] font-normal">, <?php echo htmlspecialchars($rm['country']); ?></span></span>
            </div>
          </div>
          <div class="mt-3 pt-2 border-t border-slate-200 flex items-center justify-between">
            <span class="font-black text-emerald-700 text-xs">Enquire for Price</span>
            <span class="text-xs text-joule-brightblue font-bold group-hover:translate-x-1 transition-transform">Details &rarr;</span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- SECTION 10: Industrial Machinery Procurement & Engineering Guide -->
  <div class="bg-white rounded-2xl border-2 border-slate-200 p-6 sm:p-8 shadow-xs space-y-6">
    <div class="flex items-center justify-between gap-2 border-b border-slate-200 pb-4">
      <div class="flex items-center gap-3 min-w-0">
        <div class="w-10 h-10 rounded-xl bg-joule-blue text-joule-yellow flex items-center justify-center text-lg font-bold shadow-xs shrink-0">
          <i class="fa-solid fa-book-open"></i>
        </div>
        <div class="min-w-0">
          <h2 class="text-lg sm:text-2xl font-black text-slate-950">Industrial Machinery Procurement &amp; Engineering Guide</h2>
          <p class="text-xs sm:text-sm text-slate-500">Key considerations for evaluating, testing, and acquiring <?php echo htmlspecialchars(strtolower($tpl['clean_type'])); ?>.</p>
        </div>
      </div>
      <span class="text-xs bg-slate-100 text-slate-700 font-bold px-3 py-1 rounded-full border border-slate-200 hidden sm:inline shrink-0">
        Procurement Guide
      </span>
    </div>

    <!-- Editorial Content Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs sm:text-sm text-slate-700 leading-relaxed">
      
      <!-- Col 1: Mechanical Evaluation -->
      <div class="space-y-3">
        <h3 class="text-sm sm:text-base font-black text-slate-950 flex items-center gap-2">
          <i class="fa-solid fa-microscope text-joule-brightblue"></i>
          <span>Mechanical Evaluation &amp; Run Testing</span>
        </h3>
        <p>
          When acquiring equipment like the <strong><?php echo htmlspecialchars($tpl['h1']); ?></strong> by <strong><?php echo htmlspecialchars($tpl['manufacturer']); ?></strong>, buyers should arrange an independent physical inspection under power wherever possible to check alignment, wear components, and electrical systems against OEM documentation.
        </p>
        <p>
          Joule Machine Hub operates strictly as a marketplace connecting buyers and sellers and does not own, physically inspect, or certify listed equipment. See <a href="/about#verification" class="text-joule-brightblue font-bold hover:underline">Verification &amp; Transparency</a>.
        </p>
      </div>

      <!-- Col 2: Export Logistics & Commissioning -->
      <div class="space-y-3">
        <h3 class="text-sm sm:text-base font-black text-slate-950 flex items-center gap-2">
          <i class="fa-solid fa-truck-ramp-box text-emerald-600"></i>
          <span>Rigging, Freight &amp; Logistics</span>
        </h3>
        <p>
          Decommissioning, electrical isolation, rigging, export packing, freight, customs declarations, and delivery from <strong><?php echo htmlspecialchars($tpl['machine_location']); ?></strong> are arranged directly between the buyer and seller (or their independently appointed logistics provider).
        </p>
        <p>
          Always confirm Ex-Works or FOB handover terms, loading responsibility, and port documentation in writing directly with the seller before finalizing a purchase.
        </p>
      </div>

    </div>

    <!-- Quick Inquiry Callout Bar -->
    <div class="bg-gradient-to-r from-blue-50 to-slate-50 border border-blue-200 rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <div class="font-black text-slate-950 text-sm sm:text-base">Ready to proceed with this <?php echo htmlspecialchars($tpl['short_brand'] . ' ' . $machine['model']); ?>?</div>
        <p class="text-xs text-slate-600 mt-0.5">Submit a formal written enquiry through Joule Machine Hub's mediated B2B desk.</p>
      </div>
      <button 
        type="button" 
        onclick="openInquiryModal(<?php echo $machineJson; ?>)" 
        class="bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white font-black text-xs sm:text-sm py-2.5 sm:py-3 px-5 rounded-xl shrink-0 shadow-md transition-all flex items-center justify-center gap-2 cursor-pointer"
      >
        <i class="fa-solid fa-file-signature"></i>
        <span>Submit Direct Enquiry Now</span>
      </button>
    </div>

  </div>

</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
  if (typeof gtag === 'function') {
    gtag('event', 'product_view', {
      item_id: <?php echo json_encode((string)($machine['id'] ?? $machine['slug'])); ?>,
      item_name: <?php echo json_encode($tpl['h1']); ?>,
      item_brand: <?php echo json_encode($tpl['short_brand']); ?>,
      item_category: <?php echo json_encode($machine['category']); ?>
    });
  }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
