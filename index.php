<?php
// Canonical 301 Permanent Redirect: If accessed explicitly via /index.php or /index.html, 301 redirect to root / (GSC Canonical Fix)
if (isset($_SERVER['REQUEST_URI']) && preg_match('#^/index\.(php|html)(\?.*)?$#i', $_SERVER['REQUEST_URI'], $m)) {
    $qs = !empty($m[2]) ? $m[2] : '';
    header("HTTP/1.1 301 Moved Permanently");
    header("Location: /" . $qs);
    exit;
}

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/membership.php';
require_once __DIR__ . '/data/machines.php';
require_once __DIR__ . '/data/articles.php';
require_once __DIR__ . '/includes/machine_template.php';

// Dynamic filter categories, countries, and cities from machines
$categories = array_merge(['All Categories'], array_values(array_unique(array_filter(array_column($machines, 'category')))));
$countries = array_merge(['All Countries'], array_values(array_unique(array_filter(array_column($machines, 'country')))));
$cityCounts = array_count_values(array_filter(array_column($machines, 'city')));
arsort($cityCounts);
$cities = array_merge(['All Cities'], array_keys($cityCounts));

// Filter parameters
$catFilter = isset($_GET['category']) ? $_GET['category'] : 'All Categories';
$countryFilter = isset($_GET['country']) ? $_GET['country'] : 'All Countries';
$cityFilter = isset($_GET['city']) ? $_GET['city'] : 'All Cities';
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';
$priceFilter = isset($_GET['price']) ? $_GET['price'] : 'all';
$brandFilter = isset($_GET['brand']) ? trim($_GET['brand']) : 'All Brands';
$yearFilter = isset($_GET['year_range']) ? trim($_GET['year_range']) : 'all';
$hoursFilter = isset($_GET['hours']) ? trim($_GET['hours']) : 'all';
$assuranceFilter = isset($_GET['assurance']) ? trim($_GET['assurance']) : 'all';
$sortBy = isset($_GET['sort']) ? $_GET['sort'] : 'featured';

// Helper function to build dynamic filter URLs preserving parameters
if (!function_exists('buildFilterUrl')) {
function buildFilterUrl($overrides = []) {
    global $catFilter, $countryFilter, $cityFilter, $searchQuery, $priceFilter, $brandFilter, $yearFilter, $hoursFilter, $assuranceFilter, $sortBy;
    $params = [
        'category' => $catFilter,
        'country' => $countryFilter,
        'city' => $cityFilter,
        'search' => $searchQuery,
        'price' => $priceFilter,
        'brand' => $brandFilter,
        'year_range' => $yearFilter,
        'hours' => $hoursFilter,
        'assurance' => $assuranceFilter,
        'sort' => $sortBy
    ];
    $merged = array_merge($params, $overrides);
    $query = [];
    if (!empty($merged['category']) && $merged['category'] !== 'All Categories') $query['category'] = $merged['category'];
    if (!empty($merged['country']) && $merged['country'] !== 'All Countries') $query['country'] = $merged['country'];
    if (!empty($merged['city']) && $merged['city'] !== 'All Cities') $query['city'] = $merged['city'];
    if (!empty($merged['search'])) $query['search'] = $merged['search'];
    if (!empty($merged['price']) && $merged['price'] !== 'all') $query['price'] = $merged['price'];
    if (!empty($merged['brand']) && $merged['brand'] !== 'All Brands') $query['brand'] = $merged['brand'];
    if (!empty($merged['year_range']) && $merged['year_range'] !== 'all') $query['year_range'] = $merged['year_range'];
    if (!empty($merged['hours']) && $merged['hours'] !== 'all') $query['hours'] = $merged['hours'];
    if (!empty($merged['assurance']) && $merged['assurance'] !== 'all') $query['assurance'] = $merged['assurance'];
    if (!empty($merged['sort']) && $merged['sort'] !== 'featured') $query['sort'] = $merged['sort'];
    
    $qs = http_build_query($query);
    return '/' . ($qs ? '?' . $qs : '');
}
}

// Catalog inventory with clean server-side URL filtering & sorting (no # hash filters)
$filteredMachines = array_values(array_filter($machines, function($m) use ($catFilter, $countryFilter, $cityFilter, $brandFilter, $yearFilter, $searchQuery) {
    if ($catFilter !== '' && $catFilter !== 'All Categories') {
        if (strtolower(trim($m['category'] ?? '')) !== strtolower(trim($catFilter))) {
            return false;
        }
    }
    if ($countryFilter !== '' && $countryFilter !== 'All Countries') {
        if (strtolower(trim($m['country'] ?? '')) !== strtolower(trim($countryFilter))) {
            return false;
        }
    }
    if ($cityFilter !== '' && $cityFilter !== 'All Cities') {
        if (strtolower(trim($m['city'] ?? '')) !== strtolower(trim($cityFilter))) {
            return false;
        }
    }
    if ($brandFilter !== '' && $brandFilter !== 'All Brands') {
        $bMatch = (stripos($m['brand'] ?? '', $brandFilter) !== false) || (stripos($m['title'] ?? '', $brandFilter) !== false);
        if (!$bMatch) {
            return false;
        }
    }
    if ($yearFilter !== '' && $yearFilter !== 'all') {
        $yr = (int)($m['year'] ?? 0);
        if ($yearFilter === '2010plus' && $yr < 2010) return false;
        if ($yearFilter === '2000to2009' && ($yr < 2000 || $yr > 2009)) return false;
        if ($yearFilter === '1990to1999' && ($yr < 1990 || $yr > 1999)) return false;
        if ($yearFilter === 'pre1990' && $yr >= 1990) return false;
    }
    if ($searchQuery !== '') {
        $specsBlob = !empty($m['specs']) && is_array($m['specs']) ? implode(' ', $m['specs']) : '';
        $haystack = ($m['title'] ?? '') . ' ' . ($m['brand'] ?? '') . ' ' . ($m['model'] ?? '') . ' ' . ($m['category'] ?? '') . ' ' . ($m['city'] ?? '') . ' ' . ($m['country'] ?? '') . ' ' . $specsBlob;
        if (stripos($haystack, $searchQuery) === false) {
            return false;
        }
    }
    return true;
}));

usort($filteredMachines, function($a, $b) use ($sortBy) {
    if ($sortBy === 'yearNew') {
        $yDiff = (int)($b['year'] ?? 0) - (int)($a['year'] ?? 0);
        if ($yDiff !== 0) return $yDiff;
    }
    $pA = (int)($a['home_priority'] ?? 0);
    $pB = (int)($b['home_priority'] ?? 0);
    if ($pA !== $pB) return $pB - $pA;

    $cOrder = [
        'Japan' => 1,
        'India' => 2,
        'China' => 3,
        'Germany' => 4,
        'Taiwan' => 5,
        'Singapore' => 6,
        'Switzerland' => 7,
        'Malaysia' => 8,
        'South Korea' => 9,
        'Italy' => 10
    ];
    $cA = $cOrder[$a['country'] ?? ''] ?? 99;
    $cB = $cOrder[$b['country'] ?? ''] ?? 99;
    if ($cA !== $cB) return $cA - $cB;
    
    $cityComp = strcmp($a['city'] ?? '', $b['city'] ?? '');
    if ($cityComp !== 0) return $cityComp;
    
    return strnatcmp((string)($a['id'] ?? ''), (string)($b['id'] ?? ''));
});

$rawQuery = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY) ?? '';
$isFilteredView = !empty($rawQuery) || !empty($_GET['category']) || !empty($_GET['country']) || !empty($_GET['city'])
    || !empty($_GET['brand']) || !empty($_GET['price']) || !empty($_GET['year_range'])
    || !empty($_GET['hours']) || !empty($_GET['assurance']) || !empty($_GET['search']) || !empty($_GET['sort']);

// SEO Metadata Configuration (Clean Primary Keywords, Enriched OpenGraph & Schema)
$canonicalBase = 'https://joulemachinehub.com';
$canonicalUrl = $canonicalBase . '/';
$pageTitle = "Used Industrial Machinery for Sale | Joule Machine Hub";
$pageDesc = "Buy used and new industrial machinery from verified sellers. Browse CNC machines, power presses, lathes and packaging equipment on Joule Machine Hub.";
$pageKeywords = "used industrial machinery for sale, new industrial machinery, b2b machinery marketplace, industrial equipment for sale, used manufacturing equipment, global machinery marketplace, used cnc machines for sale, power presses for sale, industrial lathes, injection moulding machines";
$ogTitle = $pageTitle;
$ogDesc = $pageDesc;
$ogImage = $canonicalBase . '/assets/images/haas-vmc-1.jpg';
$ogImageAlt = "Joule Machine Hub - Global B2B Industrial Machinery Marketplace";
$ogType = "website";
$pageRobots = $isFilteredView
    ? "noindex, follow"
    : "index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1";

// Build Featured Machines ItemList for Google SERP Carousel / Rich List
$homeItemListElements = [];
foreach (array_slice($filteredMachines, 0, 8) as $pos => $m) {
    if (empty($m['slug'])) continue;
    $mTitleStr = (string)($m['title'] ?? '');
    $mYearStr = !empty($m['year']) ? (string)$m['year'] : '';
    $listItemName = ($mYearStr !== '' && stripos($mTitleStr, $mYearStr) === false)
        ? ($mYearStr . ' ' . $mTitleStr)
        : $mTitleStr;
    $homeItemListElements[] = [
        '@type' => 'ListItem',
        'position' => $pos + 1,
        'name' => $listItemName,
        'url' => $canonicalBase . '/' . ltrim(getMachineUrl($m), '/'),
        'image' => !empty($m['images'][0]) ? ($canonicalBase . '/' . ltrim($m['images'][0], '/')) : null
    ];
}

$homeSpotlightMachine = $filteredMachines[0] ?? ($machines[0] ?? null);
$homeReviewBundle = $homeSpotlightMachine
    ? buildReviewedMachineProductBundle($homeSpotlightMachine, $canonicalBase, $canonicalUrl . '#featured-equipment-reviews')
    : null;

$homeGraphNodes = array_merge(getJmhOrganizationGraphNodes($canonicalBase), [
    getJmhMarketplaceServiceNode($canonicalBase),
    [
        '@type' => 'WebPage',
        '@id' => $canonicalBase . '/#webpage',
        'url' => $canonicalBase . '/',
        'name' => 'Joule Machine Hub | Verified Used & New Industrial Machinery Marketplace',
        'description' => 'Buy and sell verified used and new industrial machinery worldwide across CNC machining centers, stamping presses, cold formers, Swiss lathes, and plastics machinery.',
        'inLanguage' => 'en',
        'dateModified' => date('c', (int)max(@filemtime(__FILE__), @filemtime(__DIR__ . '/data/machines.php')) ?: time()),
        'isPartOf' => ['@id' => $canonicalBase . '/#website'],
        'about' => ['@id' => $canonicalBase . '/#organization'],
        'publisher' => ['@id' => $canonicalBase . '/#organization'],
        'mainEntity' => ['@id' => $canonicalBase . '/#itemlist'],
        'breadcrumb' => ['@id' => $canonicalBase . '/#breadcrumb'],
        'primaryImageOfPage' => [
            '@type' => 'ImageObject',
            '@id' => $canonicalBase . '/#primaryimage',
            'url' => $canonicalBase . '/assets/images/logo-v2.png'
        ],
        'speakable' => [
            '@type' => 'SpeakableSpecification',
            'cssSelector' => ['h1']
        ]
    ],
    [
        '@type' => 'BreadcrumbList',
        '@id' => $canonicalBase . '/#breadcrumb',
        'itemListElement' => [
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => 'Home',
                'item' => $canonicalBase . '/'
            ]
        ]
    ],
    [
        '@type' => 'ItemList',
        '@id' => $canonicalBase . '/#itemlist',
        'name' => 'Featured Used / New Industrial Machinery for Sale',
        'itemListOrder' => 'https://schema.org/ItemListOrderDescending',
        'numberOfItems' => count($homeItemListElements),
        'itemListElement' => $homeItemListElements
    ],
    [
        '@type' => 'FAQPage',
        '@id' => $canonicalBase . '/#faq',
        'mainEntity' => [
            [
                '@type' => 'Question',
                'name' => 'How do I submit an enquiry for a machine?',
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => 'When you click "Enquire Now" or "Get Best Price", enter your contact details and machine requirements. Your enquiry is forwarded directly to the listing seller so you can discuss machine availability, pricing, and purchase arrangements.'
                ]
            ],
            [
                '@type' => 'Question',
                'name' => 'Can I inspect the machine before making a purchase?',
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => 'Yes. Once an enquiry is submitted, you can connect directly with the listing seller to request operating videos, maintenance logs, and coordinate an on-site physical inspection at the machine location before completing your purchase.'
                ]
            ],
            [
                '@type' => 'Question',
                'name' => 'What is Joule Machine Hub and how does it work?',
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => 'Joule Machine Hub is an online B2B industrial machinery portal that acts as a mediator connecting machinery buyers with machine owners and sellers worldwide. Sellers list their surplus or new machinery on our portal, and interested buyers connect directly with sellers for pricing and purchase terms.'
                ]
            ],
            [
                '@type' => 'Question',
                'name' => 'Does Joule Machine Hub provide machine rigging, transportation, or delivery?',
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => 'No. Joule Machine Hub is an online marketplace connecting machinery buyers and sellers. Physical inspection, machinery rigging, transportation, delivery, and payment arrangements are handled independently and directly between the buyer and seller.'
                ]
            ],
            [
                '@type' => 'Question',
                'name' => 'Does Joule Machine Hub own or physically inspect the listed equipment?',
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => 'No. Machine specifications, photographs, pricing, availability, and location details are provided by the respective listing sellers. Joule Machine Hub operates as an online marketplace connecting machinery buyers and sellers and does not own or physically inspect the listed equipment. Buyers are responsible for independently verifying all machine details with the seller before purchasing.'
                ]
            ]
        ]
    ]
]);

if ($homeReviewBundle) {
    $homeGraphNodes[] = $homeReviewBundle['schema'];
}

$jsonLd = [
    '@context' => 'https://schema.org',
    '@graph' => $homeGraphNodes
];

require_once __DIR__ . '/includes/header.php';
?>

<!-- 1. HERO BANNER WITH INTEGRATED SEARCH ENGINE & FILTERS (User Requested) -->
<section class="bg-gradient-to-br from-joule-navy via-joule-blue to-blue-950 text-white relative overflow-hidden border-b-4 border-joule-yellow py-10 sm:py-16">
  
  <!-- Subtle Industrial Grid Backdrop -->
  <div class="absolute inset-0 opacity-10 bg-[radial-gradient(#facc15_1px,transparent_1px)] [background-size:20px_20px] pointer-events-none"></div>

  <div class="max-w-7xl mx-auto px-4 relative z-10 space-y-8">
    
    <!-- Top Hero Header -->
    <div class="text-center max-w-4xl mx-auto space-y-4">
      <div class="inline-flex items-center gap-2 bg-joule-yellow/20 border border-joule-yellow/50 text-joule-yellow px-4 py-1.5 rounded-full text-xs font-black uppercase tracking-wider shadow-xs">
        <i class="fa-solid fa-bolt text-joule-yellow"></i>
        <span>GLOBAL B2B INDUSTRIAL MACHINERY MARKETPLACE</span>
      </div>

      <h1 class="text-2xl sm:text-4xl md:text-5xl font-black text-white leading-tight tracking-tight">
        Buy Used &amp; New Industrial Machinery from Verified Sellers
      </h1>

      <p class="text-blue-100 text-xs sm:text-base leading-relaxed max-w-2xl mx-auto">
        <strong>Joule Machine Hub</strong> is a premier <strong>global machinery marketplace</strong> connecting qualified buyers with verified machine sellers worldwide. Find <strong>used industrial machinery for sale</strong>, verified <strong>new industrial machinery</strong>, and surplus <strong>used manufacturing equipment</strong> directly from factory floors and certified equipment sellers.
      </p>

      <!-- Clear Hero CTAs (Every button navigates directly to a clean URL with zero # links) -->
      <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center justify-center gap-2 sm:gap-3 pt-1 max-w-lg sm:max-w-none mx-auto jmh-mobile-grid-2">
        <a href="/sitemap.php" class="col-span-2 sm:col-span-1 span-full w-full sm:w-auto px-5 py-2.5 rounded-xl bg-joule-yellow hover:bg-amber-400 text-slate-950 font-black text-xs sm:text-sm uppercase tracking-wider flex items-center justify-center text-center gap-2 shadow-lg shadow-amber-400/20 transition-all hover:scale-105 border border-amber-300 min-h-[44px]">
          <i class="fa-solid fa-boxes-stacked"></i>
          <span>Browse Machinery</span>
        </a>
        <a href="/category" class="col-span-1 col-1 w-full sm:w-auto px-2 sm:px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black text-[11px] sm:text-sm uppercase tracking-tight sm:tracking-wider flex items-center justify-center text-center gap-1.5 sm:gap-2 shadow-lg shadow-emerald-500/20 transition-all hover:scale-105 border border-emerald-300 cursor-pointer min-h-[44px]">
          <i class="fa-solid fa-shapes"></i>
          <span>Categories</span>
        </a>
        <a href="register.php?role=seller" rel="nofollow" class="col-span-1 col-1 w-full sm:w-auto px-2 sm:px-5 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white font-black text-[11px] sm:text-sm uppercase tracking-tight sm:tracking-wider flex items-center justify-center text-center gap-1.5 sm:gap-2 border border-white/20 transition-all hover:scale-105 min-h-[44px]">
          <i class="fa-solid fa-store text-amber-400"></i>
          <span>List Machinery</span>
        </a>
      </div>
    </div>

    <!-- MAIN SEARCH ENGINE & PAGE NAVIGATOR BAR (Placed prominently in Hero Section) -->
    <div class="max-w-5xl mx-auto">
      <div class="bg-white rounded-2xl p-3 sm:p-4 shadow-xl border-2 border-joule-yellow">
        
        <form id="heroFilterForm" method="GET" action="/" onsubmit="return submitHeroSearch(event);" class="space-y-2.5 sm:space-y-3">
          <?php if ($sortBy !== 'featured'): ?><input type="hidden" name="sort" value="<?php echo htmlspecialchars($sortBy); ?>"><?php endif; ?>

          <!-- Top Input Row: Responsive 2-Col Mobile / 12-Col Desktop Layout -->
          <div class="grid grid-cols-1 md:grid-cols-12 gap-2 sm:gap-2.5 items-center">
            
            <!-- 1. Keyword Search (Full width on mobile, 5 cols on desktop) -->
            <div class="md:col-span-5 h-11 sm:h-12 flex items-center bg-slate-50 border-2 border-slate-200 rounded-xl sm:rounded-2xl px-3.5 focus-within:border-joule-brightblue focus-within:bg-white transition-colors">
              <i class="fa-solid fa-magnifying-glass text-slate-400 mr-2.5 text-sm shrink-0"></i>
              <input 
                type="text" 
                id="heroSearchInput"
                name="search"
                value="<?php echo htmlspecialchars($searchQuery); ?>"
                placeholder="Search machines, CNC, presses..." 
                class="w-full text-[11px] sm:text-sm text-slate-900 placeholder-slate-400 bg-transparent focus:outline-none font-semibold"
              >
            </div>

            <!-- 2 & 3. Category & Country Selectors (Navigate straight to clean category/country URLs) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 md:col-span-5 md:gap-2.5">
              
              <!-- Category Selector -->
              <div class="h-11 sm:h-12 flex items-center bg-slate-50 border-2 border-slate-200 rounded-xl sm:rounded-2xl px-3 focus-within:border-joule-brightblue focus-within:bg-white transition-colors min-w-0">
                <i class="fa-solid fa-gears text-slate-400 mr-2 text-xs sm:text-sm shrink-0"></i>
                <select id="heroCategorySelect" onchange="if (this.value) window.location.href = this.value;" class="w-full min-w-0 text-xs font-bold text-slate-800 bg-transparent focus:outline-none cursor-pointer">
                  <?php foreach ($categories as $cat):
                    $catNavUrl = ($cat === 'All Categories') ? '/category' : ('/' . getCategoryUrl($cat));
                  ?>
                    <option value="<?php echo htmlspecialchars($catNavUrl); ?>" <?php echo $catFilter === $cat ? 'selected' : ''; ?>>
                      <?php echo htmlspecialchars($cat); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <!-- Country Selector -->
              <div class="h-11 sm:h-12 flex items-center bg-slate-50 border-2 border-slate-200 rounded-xl sm:rounded-2xl px-3 focus-within:border-joule-brightblue focus-within:bg-white transition-colors min-w-0">
                <i class="fa-solid fa-earth-americas text-slate-400 mr-2 text-xs sm:text-sm shrink-0"></i>
                <select id="heroCountrySelect" onchange="if (this.value) window.location.href = this.value;" class="w-full min-w-0 text-xs font-bold text-slate-800 bg-transparent focus:outline-none cursor-pointer">
                  <?php foreach ($countries as $c):
                    $cNavUrl = ($c === 'All Countries') ? '/' : ('/' . getCountryUrl($c));
                  ?>
                    <option value="<?php echo htmlspecialchars($cNavUrl); ?>" <?php echo $countryFilter === $c ? 'selected' : ''; ?>>
                      <?php echo htmlspecialchars($c); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

            </div>

            <!-- 4. Big Search Button (Full width on mobile, 2 cols on desktop) -->
            <div class="md:col-span-2">
              <button 
                type="submit" 
                class="w-full h-11 sm:h-12 bg-joule-yellow hover:bg-amber-400 text-slate-950 font-black px-4 rounded-xl sm:rounded-2xl text-xs sm:text-sm shadow-md transition-all flex items-center justify-center gap-2 cursor-pointer border border-amber-300"
              >
                <i class="fa-solid fa-magnifying-glass"></i>
                <span>Search</span>
              </button>
            </div>

          </div>

          <!-- Quick Status Row Under Search -->
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-2 border-t border-slate-100 text-xs text-slate-600">
            <div class="text-[11px] font-bold text-slate-700 flex items-center gap-1.5">
              <i class="fa-solid fa-tags text-emerald-600"></i>
              <span>All Listed Machines: <strong>Price Available on Direct Enquiry</strong></span>
            </div>

            <div class="flex items-center gap-3 text-[11px] font-medium text-slate-500">
              <span class="flex items-center gap-1 text-emerald-700 font-bold">
                <i class="fa-solid fa-circle-check"></i> 100% Free Direct Inquiry
              </span>
              <span class="hidden sm:inline">•</span>
              <span class="hidden sm:inline"><?php echo count($machines); ?> Verified Units</span>
            </div>
          </div>

        </form>

      </div>

      <!-- Trending Search Tags Under Hero Search Bar -->
      <div class="flex items-center justify-center gap-2 flex-wrap mt-3 text-xs text-blue-200">
        <span class="text-joule-yellow font-black uppercase text-[10px] tracking-wider">Trending:</span>
        <a href="product/used-sakamura-bpf-540-forging-machine-cold-former-chennai" class="bg-blue-950/60 hover:bg-blue-900 border border-amber-300/60 px-2.5 py-0.5 rounded-full text-amber-200 hover:text-white font-bold text-[11px]">Sakamura BPF-540 Chennai</a>
        <a href="product/used-komatsu-e2m200-mechanical-power-press" class="bg-blue-950/60 hover:bg-blue-900 border border-blue-400/30 px-2.5 py-0.5 rounded-full text-slate-200 hover:text-white text-[11px]">Komatsu 200T Press</a>
        <a href="product/used-amada-pdl-300-mechanical-power-press" class="bg-blue-950/60 hover:bg-blue-900 border border-blue-400/30 px-2.5 py-0.5 rounded-full text-slate-200 hover:text-white text-[11px]">Amada 300T Press</a>
        <a href="category/used-cold-formers-headers" class="bg-blue-950/60 hover:bg-blue-900 border border-blue-400/30 px-2.5 py-0.5 rounded-full text-slate-200 hover:text-white text-[11px]">Parts Former / Cold Header</a>
        <a href="product/used-tornos-bechler-sas-16-6-multi-spindle-automatic-lathe" class="bg-blue-950/60 hover:bg-blue-900 border border-blue-400/30 px-2.5 py-0.5 rounded-full text-slate-200 hover:text-white text-[11px]">Tornos Lathe</a>
        <a href="product/used-dingli-jcpt1412hd-self-propelled-scissor-lift" class="bg-blue-950/60 hover:bg-blue-900 border border-blue-400/30 px-2.5 py-0.5 rounded-full text-slate-200 hover:text-white text-[11px]">Dingli Scissor Lift</a>
      </div>

    </div>

  </div>
</section>

<?php
$countrySidebarCodes = [
  'All Countries' => ['code' => '🌐', 'icon' => 'fa-earth-americas', 'short' => 'All Countries'],
  'Japan' => ['code' => 'JP', 'flag' => '🇯🇵', 'short' => 'Japan'],
  'China' => ['code' => 'CN', 'flag' => '🇨🇳', 'short' => 'China'],
  'Switzerland' => ['code' => 'CH', 'flag' => '🇨🇭', 'short' => 'Switzerland'],
  'Singapore' => ['code' => 'SG', 'flag' => '🇸🇬', 'short' => 'Singapore'],
  'Germany' => ['code' => 'DE', 'flag' => '🇩🇪', 'short' => 'Germany'],
  'United States' => ['code' => 'US', 'flag' => '🇺🇸', 'short' => 'USA'],
  'India' => ['code' => 'IN', 'flag' => '🇮🇳', 'short' => 'India']
];

$topBrandsList = [
  'All Brands' => 'All Brands / OEMs',
  'Sakamura' => 'Sakamura Machine',
  'Amada' => 'Amada Machinery',
  'Komatsu' => 'Komatsu Ltd',
  'Yamada Dobby' => 'Yamada Dobby',
  'Daido' => 'Daido Machinery',
  'Naitoh' => 'Naitoh Machinery',
  'Jyoto' => 'Jyoto / Joto Kikai',
  'Tornos' => 'Tornos Bechler',
  'Dingli' => 'Dingli Lift',
  'Xiaojin' => 'Xiaojin Machinery'
];

$yearRangesList = [
  'all' => 'All Manufacturing Years',
  '2010plus' => '2010 & Newer (Modern)',
  '2000to2009' => '2000 - 2009 (Millennium)',
  '1990to1999' => '1990 - 1999 (High Durability)',
  'pre1990' => 'Pre-1990 (Heavy Duty Vintage)'
];

$hasActiveFilters = ($catFilter !== 'All Categories' || $countryFilter !== 'All Countries' || $cityFilter !== 'All Cities' || !empty($searchQuery) || $brandFilter !== 'All Brands' || $yearFilter !== 'all');
?>

<!-- 2. MAIN MARKETPLACE SECTION: Machines with Sticky Left Filter Sidebar -->
<main id="catalog" class="max-w-7xl mx-auto px-4 py-8 sm:py-10 pb-20 lg:pb-12 flex-1 w-full scroll-mt-36">
  
  <!-- Section Title & Sort -->
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div class="min-w-0">
      <h2 class="text-xl sm:text-2xl font-black text-slate-950 flex flex-wrap items-center gap-2.5">
        <span>Used Industrial Machinery for Sale &amp; Verified Equipment Catalog</span>
        <span id="catalogCountBadge" class="text-xs bg-joule-yellow text-slate-950 font-black px-2.5 py-0.5 rounded-full border border-amber-300 shrink-0">
          Showing <?php echo (!$hasActiveFilters && $sortBy === 'featured') ? min(10, count($filteredMachines)) : count($filteredMachines); ?> of <?php echo count($filteredMachines); ?> Available Now
        </span>
      </h2>
      <p class="text-xs text-slate-500 mt-1">
        Browse verified industrial equipment for sale across CNC machining centers, power presses, lathes, injection moulding, and heavy manufacturing. Click <strong>"Enquire Now"</strong> to connect directly with verified sellers.
      </p>
    </div>

    <!-- Sort Options (Desktop & Tablet) -->
    <div class="hidden sm:flex items-center gap-2 self-end sm:self-auto text-xs">
      <span class="text-slate-500 font-bold">Sort By:</span>
      <select 
        id="desktopSortSelect" 
        onchange="if (this.value) window.location.href = this.value;" 
        class="bg-white border-2 border-slate-300 rounded-lg px-3 py-1.5 text-xs font-bold text-slate-700 focus:outline-none focus:border-joule-blue cursor-pointer"
      >
        <option value="<?php echo htmlspecialchars(buildFilterUrl(['sort' => 'featured'])); ?>" <?php echo $sortBy !== 'yearNew' ? 'selected' : ''; ?>>Featured / Recommended</option>
        <option value="<?php echo htmlspecialchars(buildFilterUrl(['sort' => 'yearNew'])); ?>" <?php echo $sortBy === 'yearNew' ? 'selected' : ''; ?>>Mfg Year: Newest First</option>
      </select>
    </div>
  </div>

  <!-- MODERN EASY-USAGE MOBILE HUB & NAVIGATION TOOLBAR (< 1024px) -->
  <div class="lg:hidden mb-5 space-y-2.5">
    
    <!-- Top Modern Navigation Matrix: Clean, Fast, 1-Tap Page Access -->
    <div class="bg-white rounded-2xl border border-slate-200 p-2.5 shadow-xs space-y-2">
      
      <!-- Primary Controls Row: Directory Drawer + Sort -->
      <div class="grid grid-cols-1 min-[380px]:grid-cols-2 gap-2">
        <!-- 1. Quick Hubs Drawer Trigger -->
        <button 
          type="button" 
          onclick="openMobileFilterDrawer()" 
          class="h-10 px-2.5 sm:px-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs flex items-center justify-between gap-1.5 shadow-xs transition-colors cursor-pointer min-w-0"
        >
          <span class="flex items-center gap-1.5 font-bold whitespace-nowrap min-w-0">
            <i class="fa-solid fa-compass text-joule-yellow text-xs shrink-0"></i>
            <span class="truncate">Browse Hubs</span>
            <?php if ($hasActiveFilters): ?>
              <span class="w-2 h-2 rounded-full bg-joule-yellow animate-pulse shrink-0"></span>
            <?php endif; ?>
          </span>
          <span class="text-[10px] font-semibold text-slate-300 bg-white/15 px-2 py-0.5 rounded-full whitespace-nowrap shrink-0">
            <?php echo count($filteredMachines); ?> Units
          </span>
        </button>

        <!-- 2. Sort Dropdown (Navigates directly to clean URL) -->
        <div class="h-10 flex items-center bg-slate-50 border border-slate-200 rounded-xl px-2 hover:border-slate-300 focus-within:border-joule-brightblue transition-colors min-w-0">
          <i class="fa-solid fa-arrow-down-wide-short text-slate-400 mr-1.5 text-[11px] shrink-0"></i>
          <select 
            id="mobileSortSelect"
            onchange="if (this.value) window.location.href = this.value;" 
            class="w-full min-w-0 text-[11px] sm:text-xs font-bold text-slate-800 bg-transparent focus:outline-none cursor-pointer whitespace-nowrap"
          >
            <option value="<?php echo htmlspecialchars(buildFilterUrl(['sort' => 'featured'])); ?>" <?php echo $sortBy !== 'yearNew' ? 'selected' : ''; ?>>Sort: Featured</option>
            <option value="<?php echo htmlspecialchars(buildFilterUrl(['sort' => 'yearNew'])); ?>" <?php echo $sortBy === 'yearNew' ? 'selected' : ''; ?>>Sort: Newest</option>
          </select>
        </div>
      </div>

      <!-- Quick Category & Country Selectors (Move straight to dedicated Category / Country URLs) -->
      <div class="space-y-2">
        
        <!-- 3. Category Selector -->
        <div class="h-10 flex items-center bg-slate-50 border border-slate-200 rounded-xl px-3 hover:border-slate-300 focus-within:border-joule-brightblue transition-colors min-w-0">
          <i class="fa-solid fa-gears text-joule-brightblue mr-2.5 text-xs shrink-0"></i>
          <select 
            id="mobileCategorySelect"
            onchange="if (this.value) window.location.href = this.value;" 
            class="w-full min-w-0 text-xs font-bold text-slate-800 bg-transparent focus:outline-none cursor-pointer"
          >
            <?php foreach ($categories as $cat): 
              $catCount = ($cat === 'All Categories') ? count($machines) : count(array_filter($machines, fn($m) => $m['category'] === $cat));
              $catOptUrl = ($cat === 'All Categories') ? '/category' : ('/' . getCategoryUrl($cat));
            ?>
              <option value="<?php echo htmlspecialchars($catOptUrl); ?>" <?php echo $catFilter === $cat ? 'selected' : ''; ?>>
                <?php echo ($cat === 'All Categories') ? 'Category: All Categories' : 'Category: ' . htmlspecialchars($cat); ?> (<?php echo $catCount; ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- 4. Country Selector -->
        <div class="h-10 flex items-center bg-slate-50 border border-slate-200 rounded-xl px-3 hover:border-slate-300 focus-within:border-joule-brightblue transition-colors min-w-0">
          <span class="text-xs mr-2.5 shrink-0"><?php echo ($countryFilter === 'All Countries') ? '🌐' : getCountryFlagHtml($countryFilter, 'w-3.5 h-2.5 inline'); ?></span>
          <select 
            id="mobileCountrySelect"
            onchange="if (this.value) window.location.href = this.value;" 
            class="w-full min-w-0 text-xs font-bold text-slate-800 bg-transparent focus:outline-none cursor-pointer"
          >
            <?php foreach ($countries as $c): 
              $cCount = ($c === 'All Countries') ? count($machines) : count(array_filter($machines, fn($m) => isset($m['country']) && $m['country'] === $c));
              $cOptUrl = ($c === 'All Countries') ? '/' : ('/' . getCountryUrl($c));
            ?>
              <option value="<?php echo htmlspecialchars($cOptUrl); ?>" <?php echo $countryFilter === $c ? 'selected' : ''; ?>>
                <?php echo ($c === 'All Countries') ? 'Country: All Countries' : 'Country: ' . htmlspecialchars($c); ?> (<?php echo $cCount; ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

      </div>

    </div>

    <!-- Active Search/Query Tags (Appears only when GET search/query active) -->
    <?php if ($hasActiveFilters): ?>
      <div class="bg-blue-50/80 border border-blue-200 rounded-xl p-2.5 flex items-center justify-between gap-2 text-xs">
        <div class="flex items-center gap-1.5 flex-wrap">
          <span class="text-[10px] font-black uppercase text-blue-900 tracking-wider flex items-center gap-1">
            <i class="fa-solid fa-magnifying-glass text-joule-brightblue"></i> Active:
          </span>
          <?php if ($countryFilter !== 'All Countries'): ?>
            <a href="/" class="inline-flex items-center gap-1 bg-white border border-blue-300 text-blue-900 font-bold px-2 py-0.5 rounded-lg text-[11px] hover:bg-rose-50 hover:text-rose-700 hover:border-rose-300 transition-colors">
              <span><?php echo htmlspecialchars($countryFilter); ?></span>
              <i class="fa-solid fa-xmark text-[10px]"></i>
            </a>
          <?php endif; ?>
          <?php if ($catFilter !== 'All Categories'): ?>
            <a href="/" class="inline-flex items-center gap-1 bg-white border border-blue-300 text-blue-900 font-bold px-2 py-0.5 rounded-lg text-[11px] hover:bg-rose-50 hover:text-rose-700 hover:border-rose-300 transition-colors">
              <span><?php echo htmlspecialchars($catFilter); ?></span>
              <i class="fa-solid fa-xmark text-[10px]"></i>
            </a>
          <?php endif; ?>
          <?php if ($brandFilter !== 'All Brands'): ?>
            <a href="/" class="inline-flex items-center gap-1 bg-white border border-blue-300 text-blue-900 font-bold px-2 py-0.5 rounded-lg text-[11px] hover:bg-rose-50 hover:text-rose-700 hover:border-rose-300 transition-colors">
              <span><?php echo htmlspecialchars($brandFilter); ?></span>
              <i class="fa-solid fa-xmark text-[10px]"></i>
            </a>
          <?php endif; ?>
          <?php if (!empty($searchQuery)): ?>
            <a href="/" class="inline-flex items-center gap-1 bg-white border border-blue-300 text-blue-900 font-bold px-2 py-0.5 rounded-lg text-[11px] hover:bg-rose-50 hover:text-rose-700 hover:border-rose-300 transition-colors">
              <span>"<?php echo htmlspecialchars($searchQuery); ?>"</span>
              <i class="fa-solid fa-xmark text-[10px]"></i>
            </a>
          <?php endif; ?>
        </div>
        <a href="/" class="text-rose-700 font-bold text-[11px] hover:underline shrink-0">
          Clear All
        </a>
      </div>
    <?php endif; ?>

  </div>

  <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
    
    <!-- LEFT DIRECTORY SIDEBAR (Clean Dedicated Hub Navigation - Zero # Hash URLs) -->
    <div class="hidden lg:block lg:col-span-1">
      <aside id="filterSidebar" class="bg-white rounded-2xl border border-slate-200/90 p-3.5 space-y-3.5 shadow-xs sticky top-36 max-h-[calc(100vh-9.5rem)] overflow-y-auto sidebar-sticky-scroll">
      
      <!-- 1. Sidebar Header & Search -->
      <div>
        <div class="flex items-center justify-between mb-2">
          <div class="flex items-center gap-1.5 font-black text-slate-900 text-xs">
            <i class="fa-solid fa-compass text-joule-brightblue"></i>
            <span class="tracking-wide">BROWSE HUBS</span>
            <span class="bg-slate-100 text-slate-600 font-mono text-[10px] px-1.5 py-0.5 rounded-full font-bold"><?php echo count($filteredMachines); ?></span>
          </div>
          <?php if ($hasActiveFilters): ?>
            <a href="/" class="text-[11px] text-rose-600 hover:text-rose-700 hover:underline font-bold flex items-center gap-1">
              <i class="fa-solid fa-rotate-left text-[10px]"></i> Reset
            </a>
          <?php endif; ?>
        </div>

        <!-- Compact Search (Submits clean GET URL without #) -->
        <form method="GET" action="/" class="relative">
          <?php if ($catFilter !== 'All Categories'): ?><input type="hidden" name="category" value="<?php echo htmlspecialchars($catFilter); ?>"><?php endif; ?>
          <?php if ($countryFilter !== 'All Countries'): ?><input type="hidden" name="country" value="<?php echo htmlspecialchars($countryFilter); ?>"><?php endif; ?>
          <?php if ($cityFilter !== 'All Cities'): ?><input type="hidden" name="city" value="<?php echo htmlspecialchars($cityFilter); ?>"><?php endif; ?>
          <?php if ($priceFilter !== 'all'): ?><input type="hidden" name="price" value="<?php echo htmlspecialchars($priceFilter); ?>"><?php endif; ?>
          <?php if ($brandFilter !== 'All Brands'): ?><input type="hidden" name="brand" value="<?php echo htmlspecialchars($brandFilter); ?>"><?php endif; ?>
          <?php if ($yearFilter !== 'all'): ?><input type="hidden" name="year_range" value="<?php echo htmlspecialchars($yearFilter); ?>"><?php endif; ?>
          <input 
            type="text" 
            name="search" 
            value="<?php echo htmlspecialchars($searchQuery); ?>" 
            placeholder="Search make, model, city..." 
            class="w-full pl-7 pr-3 py-1 bg-slate-50 border border-slate-200 rounded-lg text-xs font-semibold text-slate-800 placeholder-slate-400 focus:outline-none focus:border-joule-brightblue focus:bg-white"
          >
          <i class="fa-solid fa-magnifying-glass text-slate-400 absolute left-2.5 top-2 text-[10px]"></i>
        </form>

        <!-- Active Filter Chips -->
        <?php if ($hasActiveFilters): ?>
          <div class="flex flex-wrap gap-1 mt-2 pt-2 border-t border-slate-100">
            <?php if ($countryFilter !== 'All Countries'): ?>
              <a rel="nofollow" href="<?php echo buildFilterUrl(['country' => 'All Countries']); ?>" class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-blue-50 text-blue-900 text-[10px] font-bold hover:bg-rose-100 hover:text-rose-700 border border-blue-200">
                <span><?php echo htmlspecialchars($countryFilter); ?></span> <i class="fa-solid fa-xmark text-[9px]"></i>
              </a>
            <?php endif; ?>
            <?php if ($catFilter !== 'All Categories'): ?>
              <a rel="nofollow" href="<?php echo buildFilterUrl(['category' => 'All Categories']); ?>" class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-blue-50 text-blue-900 text-[10px] font-bold hover:bg-rose-100 hover:text-rose-700 border border-blue-200">
                <span><?php echo htmlspecialchars($catFilter); ?></span> <i class="fa-solid fa-xmark text-[9px]"></i>
              </a>
            <?php endif; ?>
            <?php if ($brandFilter !== 'All Brands'): ?>
              <a rel="nofollow" href="<?php echo buildFilterUrl(['brand' => 'All Brands']); ?>" class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-amber-50 text-amber-900 text-[10px] font-bold hover:bg-rose-100 hover:text-rose-700 border border-amber-200">
                <span><?php echo htmlspecialchars($brandFilter); ?></span> <i class="fa-solid fa-xmark text-[9px]"></i>
              </a>
            <?php endif; ?>
            <?php if ($yearFilter !== 'all'): ?>
              <a rel="nofollow" href="<?php echo buildFilterUrl(['year_range' => 'all']); ?>" class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-amber-50 text-amber-900 text-[10px] font-bold hover:bg-rose-100 hover:text-rose-700 border border-amber-200">
                <span><?php echo htmlspecialchars($yearFilter); ?></span> <i class="fa-solid fa-xmark text-[9px]"></i>
              </a>
            <?php endif; ?>
            <?php if ($cityFilter !== 'All Cities'): ?>
              <a rel="nofollow" href="<?php echo buildFilterUrl(['city' => 'All Cities']); ?>" class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-slate-100 text-slate-800 text-[10px] font-bold hover:bg-rose-100 hover:text-rose-700 border border-slate-200">
                <span><?php echo htmlspecialchars($cityFilter); ?></span> <i class="fa-solid fa-xmark text-[9px]"></i>
              </a>
            <?php endif; ?>
            <?php if (!empty($searchQuery)): ?>
              <a rel="nofollow" href="<?php echo buildFilterUrl(['search' => '']); ?>" class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-slate-100 text-slate-800 text-[10px] font-bold hover:bg-rose-100 hover:text-rose-700 border border-slate-200">
                <span>"<?php echo htmlspecialchars($searchQuery); ?>"</span> <i class="fa-solid fa-xmark text-[9px]"></i>
              </a>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- 2. Origin Countries (2-Column Grid Linking Directly to Dedicated Country Pages) -->
      <div class="border-t border-slate-100 pt-2.5">
        <label class="block text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1.5 flex items-center justify-between">
          <span>ORIGIN COUNTRY</span>
          <i class="fa-solid fa-earth-americas text-blue-600 text-xs"></i>
        </label>
        <div class="grid grid-cols-2 gap-1 text-[11px]">
          <?php foreach ($countries as $c): 
            $cCount = ($c === 'All Countries') ? count($machines) : count(array_filter($machines, fn($m) => isset($m['country']) && $m['country'] === $c));
            $cMeta = $countrySidebarCodes[$c] ?? ['code' => '🌍', 'flag' => '', 'short' => $c];
            $isActive = ($countryFilter === $c);
            $cHref = ($c === 'All Countries') ? '/' : ('/' . getCountryUrl($c));
          ?>
            <a 
              href="<?php echo htmlspecialchars($cHref); ?>" 
              class="px-2 py-1 rounded-lg font-semibold transition-all flex items-center justify-between <?php echo $isActive ? 'bg-[#071626] text-white font-bold shadow-xs ring-1 ring-[#071626]' : 'bg-slate-50 text-slate-700 hover:bg-slate-100 hover:text-slate-950 border border-slate-200/60'; ?>"
              title="<?php echo htmlspecialchars($c); ?>"
            >
              <span class="flex items-center gap-1 truncate">
                <span class="text-xs flex items-center"><?php echo ($c === 'All Countries') ? '🌐' : getCountryFlagHtml($c, 'w-4 h-3'); ?></span>
                <span class="truncate text-[11px]"><?php echo htmlspecialchars($cMeta['short'] ?? $c); ?></span>
              </span>
              <span class="text-[10px] <?php echo $isActive ? 'text-amber-300 font-bold' : 'text-slate-400 font-mono'; ?>">
                <?php echo $cCount; ?>
              </span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- 2.5 Manufacturing Cities (2-Column Grid Linking Directly to Dedicated City Hub Pages) -->
      <div class="border-t border-slate-100 pt-2.5">
        <label class="block text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1.5 flex items-center justify-between">
          <span class="flex items-center gap-1">
            <i class="fa-solid fa-city text-blue-600 text-xs"></i>
            <span>CITY HUB</span>
          </span>
          <span class="text-[9px] font-bold text-slate-400 font-mono"><?php echo (count($cities) - 1); ?> Hubs</span>
        </label>
        <div class="grid grid-cols-2 gap-1 text-[11px] max-h-44 overflow-y-auto pr-0.5 no-scrollbar" id="sidebarCitiesGrid">
          <?php foreach ($cities as $ct): 
            $ctCount = ($ct === 'All Cities') ? count($machines) : count(array_filter($machines, fn($m) => isset($m['city']) && $m['city'] === $ct));
            $isCtActive = ($cityFilter === $ct);
            $ctMachine = array_values(array_filter($machines, fn($m) => isset($m['city']) && $m['city'] === $ct))[0] ?? null;
            $ctCountry = $ctMachine['country'] ?? 'Japan';
            $ctHref = ($ct === 'All Cities') ? '/sitemap.php' : ('/' . getCityUrl($ct));
          ?>
            <a 
              href="<?php echo htmlspecialchars($ctHref); ?>" 
              class="sidebar-city-btn px-2 py-1 rounded-lg font-semibold transition-all flex items-center justify-between <?php echo $isCtActive ? 'bg-[#071626] text-white font-bold shadow-xs ring-1 ring-[#071626]' : 'bg-slate-50 text-slate-700 hover:bg-slate-100 hover:text-slate-950 border border-slate-200/60'; ?>"
              title="<?php echo htmlspecialchars($ct); ?>"
            >
              <span class="flex items-center gap-1 truncate">
                <span class="text-xs flex items-center"><?php echo ($ct === 'All Cities') ? '🌐' : getCountryFlagHtml($ctCountry, 'w-3.5 h-2.5'); ?></span>
                <span class="truncate text-[10px]"><?php echo htmlspecialchars($ct === 'All Cities' ? 'All Cities' : $ct); ?></span>
              </span>
              <span class="text-[10px] <?php echo $isCtActive ? 'text-amber-300 font-bold' : 'text-slate-400 font-mono'; ?>">
                <?php echo $ctCount; ?>
              </span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- 3. Machinery Category (Links Directly to Dedicated Category Hub Pages) -->
      <div class="border-t border-slate-100 pt-2.5">
        <label class="block text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1.5 flex items-center justify-between">
          <span>CATEGORY</span>
          <i class="fa-solid fa-layer-group text-slate-400 text-xs"></i>
        </label>
        <div class="space-y-0.5">
          <?php 
            $catCompactLabels = [
              'All Categories' => 'All Machinery',
              'Presses & Stamping' => 'Presses & Stamping',
              'Cold Formers & Headers' => 'Cold Formers & Headers',
              'Lathes & Turning' => 'Lathes & Turning',
              'Lifts & Access Equipment' => 'Lifts & Access Equip.',
              'Filling & Packaging' => 'Filling & Packaging'
            ];
            foreach ($categories as $cat): 
              $catCount = ($cat === 'All Categories') ? count($machines) : count(array_filter($machines, fn($m) => $m['category'] === $cat));
              $isCatActive = ($catFilter === $cat);
              $catHref = ($cat === 'All Categories') ? '/category' : ('/' . getCategoryUrl($cat));
            ?>
            <a 
              href="<?php echo htmlspecialchars($catHref); ?>" 
              class="w-full text-left px-2 py-1 rounded-lg text-[11px] font-semibold transition-all flex items-center justify-between <?php echo $isCatActive ? 'bg-[#071626] text-white font-bold shadow-xs' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900'; ?>"
            >
              <span class="truncate"><?php echo htmlspecialchars($catCompactLabels[$cat] ?? $cat); ?></span>
              <span class="text-[10px] <?php echo $isCatActive ? 'text-amber-300 font-bold' : 'text-slate-400 font-mono'; ?>">
                <?php echo $catCount; ?>
              </span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- 4. Top Brands (Links Directly to Dedicated OEM Manufacturer Pages) -->
      <div class="border-t border-slate-100 pt-2.5">
        <label class="block text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1.5 flex items-center justify-between">
          <span>POPULAR OEMS</span>
          <i class="fa-solid fa-award text-amber-500 text-xs"></i>
        </label>
        <div class="flex flex-wrap gap-1">
          <?php 
            $keyBrands = ['All Brands', 'Sakamura', 'Amada', 'Komatsu', 'Yamada Dobby', 'Daido', 'Naitoh', 'Jyoto', 'Tornos', 'Dingli', 'Xiaojin'];
            foreach ($keyBrands as $bKey):
              $isBActive = ($brandFilter === $bKey);
              $bLabel = ($bKey === 'All Brands') ? 'All OEMs' : $bKey;
              $bHref = ($bKey === 'All Brands') ? '/category' : ('/' . getManufacturerUrl($bKey));
          ?>
            <a 
              href="<?php echo htmlspecialchars($bHref); ?>" 
              class="px-2 py-0.5 rounded text-[10px] font-bold transition-all <?php echo $isBActive ? 'bg-[#071626] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 hover:text-slate-900'; ?>"
            >
              <?php echo htmlspecialchars($bLabel); ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- 5. Year & City Hub Selectors (Clean URL Navigation - Zero #) -->
      <div class="border-t border-slate-100 pt-2.5 space-y-2">
        <div class="grid grid-cols-2 gap-2">
          <!-- Year Selector -->
          <div>
            <label class="block text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1">
              Mfg Year
            </label>
            <select 
              id="sidebarYearSelect"
              onchange="if (this.value) window.location.href = this.value;" 
              class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2 py-1 text-[11px] font-bold text-slate-800 focus:outline-none focus:border-joule-brightblue cursor-pointer"
            >
              <?php foreach ($yearRangesList as $yKey => $yLabel): ?>
                <option value="<?php echo htmlspecialchars(buildFilterUrl(['year_range' => $yKey])); ?>" <?php echo $yearFilter === $yKey ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($yLabel); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- City Hub Selector -->
          <div>
            <label class="block text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1">
              City Hub
            </label>
            <select 
              id="sidebarCitySelect"
              onchange="if (this.value) window.location.href = this.value;" 
              class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2 py-1 text-[11px] font-bold text-slate-800 focus:outline-none focus:border-joule-brightblue cursor-pointer"
            >
              <?php foreach ($cities as $ct): 
                $ctCount = ($ct === 'All Cities') ? count($machines) : count(array_filter($machines, fn($m) => isset($m['city']) && $m['city'] === $ct));
                $ctOptUrl = ($ct === 'All Cities') ? '/sitemap.php' : ('/' . getCityUrl($ct));
              ?>
                <option value="<?php echo htmlspecialchars($ctOptUrl); ?>" <?php echo $cityFilter === $ct ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($ct); ?> (<?php echo $ctCount; ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>

      <!-- 6. Buyer Direct Assistance Callout -->
      <div class="border-t border-slate-100 pt-2.5 space-y-2">
        <div class="bg-gradient-to-br from-slate-900 to-joule-blue text-white p-2.5 rounded-xl shadow-xs space-y-1.5">
          <div class="flex items-center justify-between">
            <span class="text-[11px] font-black text-amber-300 uppercase tracking-wide flex items-center gap-1">
              <i class="fa-solid fa-headset"></i> Direct Product Enquiry
            </span>
            <span class="text-[9px] bg-emerald-500/20 text-emerald-300 font-bold px-1.5 py-0.5 rounded-full flex items-center gap-1 border border-emerald-500/30">
              <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span> Direct
            </span>
          </div>
          <p class="text-[10px] text-blue-100 leading-snug">
            Click <strong>Enquire Now</strong> on any machine card to connect directly with its verified seller.
          </p>
        </div>

        <a 
          href="/category" 
          class="w-full bg-slate-50 hover:bg-slate-100 text-slate-700 hover:text-slate-900 font-bold py-1.5 rounded-lg text-[11px] flex items-center justify-center gap-1.5 transition-colors cursor-pointer border border-slate-200"
        >
          <i class="fa-solid fa-shapes text-blue-600"></i>
          <span>Browse All Categories</span>
        </a>
      </div>

      </aside>
    </div>

    <!-- RIGHT PRODUCTS GRID (All 10 Machines) -->
    <div class="lg:col-span-3 min-w-0">

      <!-- CITY HUB QUICK-FILTER TABS (Instant 1-Click Separation by City) -->
      <div class="mb-4 bg-white border border-slate-200 rounded-2xl p-2.5 sm:p-3 shadow-xs">
        <div class="flex items-center justify-between gap-2 mb-2 pb-1.5 border-b border-slate-100">
          <div class="flex items-center gap-2">
            <span class="w-5 h-5 rounded-md bg-blue-100 text-blue-800 flex items-center justify-center text-[10px]">
              <i class="fa-solid fa-location-dot"></i>
            </span>
            <span class="text-xs font-black uppercase tracking-wider text-slate-900">
              Browse Machinery by Verified Industrial City:
            </span>
          </div>
          <span class="text-[11px] text-slate-500 font-semibold hidden md:inline">
            Click any city to view local factory inventory
          </span>
        </div>
        
        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-1 text-xs" id="quickCityTabsBar">
          <?php foreach ($cities as $ct): 
            $ctCount = ($ct === 'All Cities') ? count($machines) : count(array_filter($machines, fn($m) => isset($m['city']) && $m['city'] === $ct));
            $isCtActive = ($cityFilter === $ct);
            $ctMachine = array_values(array_filter($machines, fn($m) => isset($m['city']) && $m['city'] === $ct))[0] ?? null;
            $ctCountry = $ctMachine['country'] ?? 'Japan';
            $ctTabHref = ($ct === 'All Cities') ? '/sitemap.php' : ('/' . getCityUrl($ct));
          ?>
            <a 
              href="<?php echo htmlspecialchars($ctTabHref); ?>" 
              class="quick-city-tab shrink-0 px-3 py-1.5 rounded-xl font-bold transition-all flex items-center gap-1.5 border <?php echo $isCtActive ? 'bg-[#071626] text-white border-[#071626] shadow-xs ring-1 ring-amber-400' : 'bg-slate-50 hover:bg-blue-50 text-slate-700 hover:text-slate-950 border-slate-200'; ?>"
            >
              <span class="flex items-center"><?php echo ($ct === 'All Cities') ? '🌐' : getCountryFlagHtml($ctCountry, 'w-3.5 h-2.5'); ?></span>
              <span><?php echo htmlspecialchars($ct); ?></span>
              <span class="text-[10px] <?php echo $isCtActive ? 'text-amber-300 font-black' : 'text-slate-400 font-mono'; ?>">(<?php echo $ctCount; ?>)</span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php if (empty($filteredMachines)): ?>
        <div class="bg-white rounded-2xl border border-slate-200 p-8 sm:p-12 text-center space-y-4 shadow-xs">
          <div class="w-16 h-16 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto text-2xl font-bold">
            <i class="fa-solid fa-magnifying-glass"></i>
          </div>
          <h3 class="text-xl font-black text-slate-900">No Machines Found Matching Criteria</h3>
          <p class="text-xs text-slate-500 max-w-sm mx-auto">
            Try resetting your search query or explore all verified machinery listings.
          </p>
          <a href="/" class="inline-block bg-joule-blue text-joule-yellow font-black text-xs py-2.5 px-6 rounded-xl">
            Browse All Equipment
          </a>
        </div>
      <?php else: ?>
        <div id="catalogMachinesGrid" class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <?php
          $deferExtraCatalogCards = (!$hasActiveFilters && $sortBy === 'featured');
          $extraCardsData = [];
          $flagCodeMap = [
            'japan' => 'jp', 'jp' => 'jp',
            'china' => 'cn', 'cn' => 'cn',
            'switzerland' => 'ch', 'ch' => 'ch',
            'singapore' => 'sg', 'sg' => 'sg',
            'germany' => 'de', 'de' => 'de',
            'malaysia' => 'my', 'my' => 'my',
            'taiwan' => 'tw', 'tw' => 'tw',
            'south korea' => 'kr', 'korea' => 'kr', 'kr' => 'kr',
            'italy' => 'it', 'it' => 'it',
            'united states' => 'us', 'usa' => 'us', 'us' => 'us',
            'india' => 'in', 'in' => 'in',
          ];
          foreach ($filteredMachines as $idx => $machine): 
            $topSpecs = !empty($machine['specs']) && is_array($machine['specs']) ? array_slice($machine['specs'], 0, 3) : [];
            $isExtra = ($idx >= 10);
            $mIdRaw = (string)($machine['id'] ?? '');
            $mId = htmlspecialchars($mIdRaw);
            $specsStr = !empty($machine['specs']) && is_array($machine['specs']) ? implode(' ', $machine['specs']) : '';
            $searchBlob = strtolower(($machine['title'] ?? '') . ' ' . ($machine['brand'] ?? '') . ' ' . ($machine['model'] ?? '') . ' ' . ($machine['category'] ?? '') . ' ' . ($machine['city'] ?? '') . ' ' . ($machine['country'] ?? '') . ' ' . $specsStr);
            if ($deferExtraCatalogCards && $isExtra) {
              $fc = $flagCodeMap[strtolower(trim((string)($machine['country'] ?? '')))] ?? 'jp';
              $extraCardsData[] = [
                'id' => $mIdRaw,
                'idx' => $idx,
                'year' => (int)($machine['year'] ?? 0),
                'title' => (string)($machine['title'] ?? ''),
                'brand' => (string)($machine['brand'] ?? ''),
                'cat' => (string)($machine['category'] ?? ''),
                'catUrl' => getCategoryUrl($machine['category'] ?? ''),
                'url' => getMachineUrl($machine),
                'shareUrl' => $canonicalUrl . getMachineUrl($machine),
                'img' => '/' . ltrim((string)($machine['images'][0] ?? ''), '/'),
                'imgCnt' => is_array($machine['images'] ?? null) ? count($machine['images']) : 0,
                'vid' => !empty($machine['video']),
                'top' => !empty($machine['home_priority']),
                'hrs' => (string)($machine['hours_run'] ?? ''),
                'city' => (string)($machine['city'] ?? ''),
                'ctry' => (string)($machine['country'] ?? 'Worldwide'),
                'fc' => $fc,
                'loc' => formatMachineLocation($machine),
                'seller' => (string)($machine['seller']['name'] ?? ($machine['seller_company'] ?? ($machine['brand'] ?? 'Factory Desk'))),
                'rating' => (string)($machine['seller']['rating'] ?? '4.9'),
                'specs' => $topSpecs,
                'search' => $searchBlob,
              ];
              continue;
            }
          ?>
            <div 
              class="bg-white rounded-2xl border border-slate-200 hover:border-joule-brightblue catalog-machine-card machine-card-interactive flex flex-col justify-between overflow-hidden group shadow-xs hover:shadow-xl transition-all h-full <?php echo $isExtra ? 'machine-card-extra hidden' : ''; ?>"
              data-id="<?php echo $mId; ?>"
              data-category="<?php echo htmlspecialchars($machine['category'] ?? ''); ?>"
              data-country="<?php echo htmlspecialchars($machine['country'] ?? ''); ?>"
              data-city="<?php echo htmlspecialchars($machine['city'] ?? ''); ?>"
              data-brand="<?php echo htmlspecialchars($machine['brand'] ?? ''); ?>"
              data-year="<?php echo (int)($machine['year'] ?? 0); ?>"
              data-search="<?php echo htmlspecialchars($searchBlob); ?>"
              data-index="<?php echo $idx; ?>"
            >
              
              <!-- Image Banner with Badges -->
              <div class="relative aspect-[16/10] bg-slate-900 overflow-hidden">
                <a href="<?php echo htmlspecialchars(getMachineUrl($machine)); ?>" class="block w-full h-full" title="View Full Specs for <?php echo htmlspecialchars($machine['title']); ?>">
                  <img 
                    src="<?php echo htmlspecialchars('/' . ltrim($machine['images'][0], '/')); ?>" 
                    alt="<?php echo htmlspecialchars($machine['title']); ?> - Plant Floor in <?php echo htmlspecialchars($machine['city'] . ', ' . $machine['country']); ?>" 
                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                    width="640"
                    height="400"
                    loading="<?php echo ($idx < 2) ? 'eager' : 'lazy'; ?>"
                    <?php if ($idx === 0): ?>fetchpriority="high"<?php endif; ?>
                    decoding="async"
                  >
                </a>

                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/75 via-transparent to-black/30 pointer-events-none"></div>

                <!-- Top Badges Row (Left Category/Featured + Right Video/Photos — never overlap on mobile) -->
                <div class="absolute top-2.5 left-2.5 right-2.5 z-10 flex items-start justify-between gap-1.5 pointer-events-none">
                  <div class="flex flex-wrap items-center gap-1 min-w-0">
                    <?php if (!empty($machine['home_priority'])): ?>
                      <span class="bg-joule-yellow text-slate-950 text-[9px] sm:text-[10px] font-black px-1.5 sm:px-2 py-0.5 sm:py-1 rounded-md shadow-xs uppercase tracking-wide shrink-0">
                        ★ Top
                      </span>
                    <?php endif; ?>
                    <span class="bg-joule-blue text-white text-[9px] sm:text-[10px] font-black px-2 py-0.5 sm:py-1 rounded-md shadow-xs truncate max-w-full">
                      <?php echo htmlspecialchars($machine['category']); ?>
                    </span>
                  </div>
                  <div class="flex items-center gap-1 shrink-0">
                    <?php if (!empty($machine['video'])): ?>
                      <span class="bg-rose-600/95 backdrop-blur-md text-white text-[9px] sm:text-[10px] font-black px-1.5 sm:px-2 py-0.5 sm:py-1 rounded-md border border-white/25 flex items-center gap-1 shadow-sm">
                        <i class="fa-solid fa-video text-[8px] sm:text-[9px]"></i> Video
                      </span>
                    <?php endif; ?>
                    <span class="bg-slate-950/85 backdrop-blur-md text-white text-[9px] sm:text-[10px] font-bold px-1.5 sm:px-2 py-0.5 sm:py-1 rounded-md border border-white/20 flex items-center gap-1 shadow-sm">
                      <i class="fa-solid fa-camera text-joule-yellow text-[9px] sm:text-[10px]"></i> <?php echo count($machine['images']); ?> Photos
                    </span>
                  </div>
                </div>

                <!-- Bottom stats over photo -->
                <div class="absolute bottom-2.5 left-2.5 right-2.5 flex items-center justify-between gap-1.5 text-white text-xs z-10">
                  <span class="bg-slate-900/85 backdrop-blur-md px-2 sm:px-2.5 py-1 rounded-md border border-white/20 font-semibold text-[10px] sm:text-[11px] truncate min-w-0">
                    Year: <?php echo $machine['year']; ?> • <?php echo $machine['hours_run']; ?>
                  </span>
                  <span class="bg-emerald-600 font-bold px-2 py-1 rounded-md text-[9px] sm:text-[10px] shrink-0 whitespace-nowrap">
                    ✓ Running Order
                  </span>
                </div>
              </div>

              <!-- Card Body Content -->
              <div class="p-4 sm:p-5 flex-1 flex flex-col justify-between space-y-3.5 sm:space-y-4">
                <div>
                  <div class="flex items-center justify-between gap-2 mb-1">
                    <div class="text-[10px] font-black uppercase tracking-wider text-joule-brightblue flex items-center gap-1.5 min-w-0 truncate">
                      <span class="shrink-0"><?php echo htmlspecialchars($machine['brand']); ?></span>
                      <span class="text-slate-300 shrink-0">•</span>
                      <a href="<?php echo htmlspecialchars(getCategoryUrl($machine['category'])); ?>" class="hover:underline text-slate-500 font-bold truncate"><?php echo htmlspecialchars($machine['category']); ?></a>
                    </div>
                    <span class="inline-flex items-center gap-1 text-[11px] font-bold text-slate-800 bg-slate-100 px-2 sm:px-2.5 py-0.5 rounded-full border border-slate-200/90 shadow-2xs shrink-0 max-w-[55%] truncate" title="<?php echo htmlspecialchars($machine['city'] . ', ' . ($machine['country'] ?? 'Worldwide')); ?>">
                      <span class="shrink-0"><?php echo getCountryFlagHtml($machine['country'] ?? 'Japan', 'w-4 h-3'); ?></span>
                      <span class="font-black text-slate-900 truncate"><?php echo htmlspecialchars($machine['city'] ?? ''); ?><span class="text-slate-400 text-[10px] font-bold hidden sm:inline">, <?php echo htmlspecialchars($machine['country'] ?? 'Worldwide'); ?></span></span>
                    </span>
                  </div>

                  <h3 class="text-base sm:text-lg font-black text-slate-950 group-hover:text-joule-brightblue transition-colors line-clamp-2 min-h-[2.75rem] max-h-[2.75rem] sm:min-h-[3.05rem] sm:max-h-[3.125rem] overflow-hidden leading-snug">
                    <a href="<?php echo htmlspecialchars(getMachineUrl($machine)); ?>">
                      <?php echo htmlspecialchars($machine['title']); ?>
                    </a>
                  </h3>

                  <!-- Price on Enquiry -->
                  <div class="flex flex-wrap items-center gap-2 mt-2">
                    <button
                      type="button"
                      onclick="openInquiryModal('<?php echo $mId; ?>')"
                      class="inline-flex items-center gap-1.5 text-sm font-black text-emerald-700 bg-emerald-50 hover:bg-emerald-100 px-3 py-1 rounded-lg border border-emerald-200 cursor-pointer transition-colors"
                    >
                      <i class="fa-solid fa-tags text-xs"></i>
                      <span>Enquire for Price</span>
                    </button>
                    <span class="text-[11px] font-semibold text-slate-500">
                      Direct Seller Quote
                    </span>
                  </div>

                  <!-- Specs Grid -->
                  <div class="grid grid-cols-2 gap-2 bg-slate-50 rounded-2xl p-3 border border-slate-100 text-xs mt-3">
                    <?php foreach ($topSpecs as $sKey => $sVal): ?>
                      <div class="min-w-0">
                        <span class="text-slate-400 block text-[9px] uppercase font-bold truncate"><?php echo htmlspecialchars($sKey); ?></span>
                        <span class="font-bold text-slate-800 truncate block"><?php echo htmlspecialchars($sVal); ?></span>
                      </div>
                    <?php endforeach; ?>
                    <div class="min-w-0">
                      <span class="text-slate-400 block text-[9px] uppercase font-bold truncate">Inspection</span>
                      <span class="font-bold text-emerald-600 truncate block">Plant Floor Ready</span>
                    </div>
                  </div>

                  <!-- Location & Seller Info -->
                  <div class="border-t border-slate-100 pt-3 mt-3 text-xs text-slate-600 space-y-1">
                    <div class="flex items-center gap-1.5 truncate text-slate-700">
                      <i class="fa-solid fa-location-dot text-rose-500 text-xs shrink-0"></i>
                      <span class="font-bold text-slate-900 shrink-0"><?php echo htmlspecialchars(($machine['city'] ?? '') . ', ' . ($machine['country'] ?? '')); ?></span>
                      <span class="text-slate-300 shrink-0">•</span>
                      <span class="truncate text-slate-600 text-[11px]"><?php echo htmlspecialchars(formatMachineLocation($machine)); ?></span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                      <div class="flex items-center gap-1.5 min-w-0 truncate">
                        <i class="fa-solid fa-building text-emerald-600 text-xs shrink-0"></i>
                        <span class="font-bold text-slate-800 truncate"><?php echo htmlspecialchars($machine['seller']['name'] ?? ($machine['seller_company'] ?? ($machine['brand'] ?? 'Factory Desk'))); ?></span>
                      </div>
                      <span class="text-[10px] bg-amber-50 text-amber-900 border border-amber-200 font-black px-1.5 py-0.5 rounded shrink-0">
                        ★ <?php echo htmlspecialchars($machine['seller']['rating'] ?? '4.9'); ?>
                      </span>
                    </div>
                  </div>
                </div>

                <!-- CORE ACTION BUTTONS: DIRECT CALL & BEST PRICE -->
                <div class="pt-2 border-t border-slate-100 space-y-2">
                  
                  <!-- DIRECT SELLER INQUIRY (FILL FORM) -->
                  <button 
                    type="button" 
                    onclick="openInquiryModal('<?php echo $mId; ?>')" 
                    class="w-full bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white font-black py-3 px-4 rounded-xl flex items-center justify-center gap-2.5 shadow-md shadow-emerald-600/30 transition-all text-xs sm:text-sm cursor-pointer"
                  >
                    <div class="w-6 h-6 rounded-full bg-white/20 flex items-center justify-center">
                      <i class="fa-solid fa-file-signature text-white text-xs"></i>
                    </div>
                    <span>Enquire Now (Fill Form)</span>
                  </button>

                  <!-- Secondary Actions & Interactive Utilities -->
                  <div class="grid grid-cols-2 gap-2">
                    <button 
                      type="button" 
                      onclick="openInquiryModal('<?php echo $mId; ?>')" 
                      class="bg-blue-50 hover:bg-blue-100 text-joule-brightblue border border-blue-200 font-bold py-2 px-3 rounded-lg text-xs flex items-center justify-center gap-1.5 transition-colors cursor-pointer"
                    >
                      <i class="fa-solid fa-comment-dots"></i>
                      <span>Get Best Price</span>
                    </button>

                    <a 
                      href="<?php echo htmlspecialchars(getMachineUrl($machine)); ?>" 
                      class="bg-blue-50 hover:bg-blue-100 text-blue-900 border border-blue-300 font-black py-2 px-3 rounded-lg text-xs flex items-center justify-center gap-1.5 transition-all text-center shadow-xs"
                    >
                      <span>Full Specs</span>
                      <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                  </div>

                  <!-- Compare & Share Quick Row -->
                  <div class="flex items-center justify-between pt-1 text-xs">
                    <button 
                      type="button" 
                      data-compare-btn-id="<?php echo $mId; ?>"
                      onclick="toggleCompareMachine('<?php echo $mId; ?>')" 
                      class="px-2.5 py-1 rounded-lg border border-slate-200 text-slate-600 hover:text-joule-blue hover:bg-blue-50 flex items-center gap-1.5 transition-all text-[11px] font-bold cursor-pointer"
                    >
                      <i class="fa-solid fa-code-compare text-blue-500"></i>
                      <span>Compare</span>
                    </button>

                    <button 
                      type="button" 
                      onclick="shareMachine('<?php echo addslashes($machine['title']); ?>', '<?php echo $canonicalUrl . getMachineUrl($machine); ?>')" 
                      class="px-2.5 py-1 rounded-lg border border-slate-200 text-slate-600 hover:text-emerald-700 hover:bg-emerald-50 flex items-center gap-1.5 transition-all text-[11px] font-bold cursor-pointer"
                      title="Share Machine"
                    >
                      <i class="fa-solid fa-share-nodes text-emerald-600"></i>
                      <span>Share</span>
                    </button>
                  </div>

                </div>

              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <?php if (count($filteredMachines) > 10): ?>
          <!-- VIEW ALL 20 MACHINES CTA BUTTON (User Requested: Showcase 10 machines, 5 rows, others view all) -->
          <div id="viewAllContainer" class="mt-8 text-center bg-gradient-to-r from-blue-50 via-slate-50 to-blue-50 p-6 sm:p-8 rounded-2xl border border-blue-200 shadow-sm">
            <div class="max-w-md mx-auto space-y-3">
              <span class="inline-flex items-center gap-1.5 text-[10px] font-black uppercase tracking-wider text-joule-brightblue bg-blue-100 border border-blue-200 px-3 py-1 rounded-full">
                <i class="fa-solid fa-layer-group"></i>
                <span>Showing 10 of <?php echo count($filteredMachines); ?> Machines (5 Rows)</span>
              </span>
              <h3 class="text-base sm:text-lg font-black text-slate-950">
                Want to Explore All Available Equipment?
              </h3>
              <p class="text-xs text-slate-600">
                Browse our complete verified inventory of CNCs, Lathes, Press Brakes, Injection Moulding and Compressors.
              </p>
              <button 
                type="button" 
                id="viewAllBtn" 
                onclick="toggleViewAllMachines()"
                class="w-full sm:w-auto inline-flex items-center justify-center gap-3 bg-joule-blue hover:bg-blue-900 text-white font-black py-3.5 px-8 rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 text-xs sm:text-sm border-2 border-joule-yellow cursor-pointer group"
              >
                <div class="w-6 h-6 rounded-lg bg-joule-yellow text-slate-950 flex items-center justify-center text-xs font-black group-hover:scale-110 transition-transform">
                  <i id="viewAllIcon" class="fa-solid fa-boxes-stacked"></i>
                </div>
                <span id="viewAllText">View All Machines (<?php echo count($filteredMachines); ?> Available - Load More)</span>
                <i id="viewAllArrow" class="fa-solid fa-chevron-down text-joule-yellow text-xs group-hover:translate-y-0.5 transition-transform"></i>
              </button>
            </div>
          </div>
        <?php endif; ?>

      <?php endif; ?>

      <!-- Seller Banner -->
      <?php $holidayOfferLive = function_exists('isHolidayFreeUploadOfferActive') && isHolidayFreeUploadOfferActive(); ?>
      <div class="mt-8 bg-gradient-to-r from-joule-blue to-joule-navy text-white rounded-2xl p-5 sm:p-8 flex flex-col sm:flex-row items-center justify-between gap-4 border-2 border-joule-yellow shadow-lg">
        <div class="space-y-1.5 text-center sm:text-left">
          <?php if ($holidayOfferLive): ?>
            <span class="inline-flex items-center gap-1.5 bg-emerald-500/20 text-emerald-300 border border-emerald-400/40 px-3 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider">
              <i class="fa-solid fa-gift"></i> Christmas &amp; New Year Special: 3 Months Free Upload (No Payment)
            </span>
          <?php endif; ?>
          <div class="font-black text-lg text-white flex items-center justify-center sm:justify-start gap-2">
            <i class="fa-solid fa-circle-plus text-joule-yellow"></i>
            Have Surplus, Used, or New Industrial Machinery to Sell?
          </div>
          <p class="text-xs text-blue-200">
            <?php echo $holidayOfferLive
              ? 'Upload up to 500 machines completely FREE for 3 months (no payment required). Submit full specs &amp; photos for Admin approval and go live worldwide!'
              : 'List your new or used CNC, Lathe, Press Brake, or Moulding machinery for free. Receive direct inquiries from 25,000+ verified buyers worldwide.'; ?>
          </p>
        </div>
        <div class="flex flex-wrap items-center justify-center gap-2.5 shrink-0">
          <a 
            href="register.php?role=seller" 
            rel="nofollow"
            class="bg-joule-yellow hover:bg-amber-400 text-slate-950 font-black text-xs py-3 px-5 rounded-xl shrink-0 shadow-lg border border-amber-300 inline-flex items-center gap-2"
          >
            <i class="fa-solid fa-upload"></i>
            <span><?php echo $holidayOfferLive ? 'Upload Machinery Free' : 'Register & Upload Machinery'; ?></span>
          </a>
          <button 
            type="button"
            onclick="openPostModal()" 
            class="bg-white/10 hover:bg-white/20 text-white font-bold text-xs py-3 px-4 rounded-xl shrink-0 cursor-pointer border border-white/20"
          >
            Quick Post Lead
          </button>
        </div>
      </div>

    </div>

  </div>

  <!-- MOBILE BOTTOM-SHEET FILTER DRAWER (< 1024px) -->
  <div id="mobileFilterDrawerModal" class="fixed inset-0 z-50 hidden flex flex-col justify-end sm:justify-center items-center lg:hidden modal-backdrop p-0 sm:p-4">
    <div class="fixed inset-0" onclick="closeMobileFilterDrawer()"></div>
    <div class="relative bg-white rounded-t-2xl sm:rounded-2xl border-t-4 sm:border-2 border-joule-yellow shadow-2xl max-h-[88vh] sm:max-h-[82vh] flex flex-col z-10 w-full sm:max-w-xl animate-in slide-in-from-bottom duration-300 overflow-hidden">
      
      <!-- Mobile Pull Indicator -->
      <div class="w-10 h-1 bg-slate-300 rounded-full mx-auto my-2 sm:hidden shrink-0"></div>

      <!-- Drawer Header -->
      <div class="p-3.5 sm:p-4 border-b border-slate-100 flex items-center justify-between shrink-0 bg-slate-50">
        <div class="flex items-center gap-2">
          <div class="w-8 h-8 rounded-lg bg-joule-blue text-joule-yellow flex items-center justify-center font-bold text-sm">
            <i class="fa-solid fa-compass"></i>
          </div>
          <div>
            <h3 class="text-sm font-black text-slate-900 leading-tight">Browse Machinery Hubs</h3>
            <p class="text-[10px] text-slate-500 font-bold"><?php echo count($filteredMachines); ?> of <?php echo count($machines); ?> Verified Machines</p>
          </div>
        </div>
        
        <div class="flex items-center gap-2">
          <a href="/" class="text-xs text-rose-600 font-bold px-2.5 py-1 rounded-lg bg-rose-50 border border-rose-200 hover:bg-rose-100">
            Reset
          </a>
          <button type="button" onclick="closeMobileFilterDrawer()" class="w-8 h-8 rounded-full bg-slate-200 text-slate-600 hover:text-slate-900 flex items-center justify-center font-bold text-sm cursor-pointer">
            ✕
          </button>
        </div>
      </div>

      <!-- Drawer Body (Every click moves directly to clean dedicated URL - zero #) -->
      <div class="p-4 overflow-y-auto space-y-4 flex-1">
        
        <!-- Search Input in Drawer -->
        <form method="GET" action="/" class="relative">
          <input 
            type="text" 
            id="drawerSearchInput" 
            name="search"
            value="<?php echo htmlspecialchars($searchQuery); ?>" 
            placeholder="Search machinery, model, brand..." 
            class="w-full pl-8 pr-16 py-2 bg-slate-50 border border-slate-300 rounded-xl text-xs font-semibold text-slate-800 placeholder-slate-400 focus:outline-none focus:border-joule-brightblue"
          >
          <i class="fa-solid fa-magnifying-glass text-slate-400 absolute left-2.5 top-3 text-xs"></i>
          <button type="submit" class="absolute right-1.5 top-1.5 bottom-1.5 px-2.5 rounded-lg bg-joule-blue text-joule-yellow text-[10px] font-black cursor-pointer">Go</button>
        </form>

        <!-- Country (Worldwide) -->
        <div>
          <label class="block text-[11px] font-black uppercase tracking-wider text-slate-500 mb-2 flex items-center justify-between">
            <span>COUNTRY (WORLDWIDE)</span>
            <i class="fa-solid fa-earth-americas text-blue-600"></i>
          </label>
          <div class="grid grid-cols-2 gap-1.5">
            <?php foreach ($countries as $c): 
              $cCount = ($c === 'All Countries') ? count($machines) : count(array_filter($machines, fn($m) => isset($m['country']) && $m['country'] === $c));
              $isActive = ($countryFilter === $c);
              $cHref = ($c === 'All Countries') ? '/' : ('/' . getCountryUrl($c));
            ?>
              <a 
                href="<?php echo htmlspecialchars($cHref); ?>" 
                class="px-2.5 py-2 rounded-xl text-xs font-semibold flex items-center justify-between transition-all <?php echo $isActive ? 'bg-[#071626] text-white font-black' : 'bg-slate-50 border border-slate-200 text-slate-700 hover:bg-blue-50'; ?>"
              >
                <span class="flex items-center gap-1.5 truncate">
                  <span><?php echo ($c === 'All Countries') ? '🌐' : getCountryFlagHtml($c, 'w-4 h-3'); ?></span>
                  <span class="truncate"><?php echo htmlspecialchars($c); ?></span>
                </span>
                <span class="text-[10px] font-mono opacity-80">(<?php echo $cCount; ?>)</span>
              </a>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Category -->
        <div class="border-t border-slate-100 pt-3">
          <label class="block text-[11px] font-black uppercase tracking-wider text-slate-500 mb-2">
            MACHINERY CATEGORY
          </label>
          <div class="space-y-1">
            <?php foreach ($categories as $cat): 
              $catCount = ($cat === 'All Categories') ? count($machines) : count(array_filter($machines, fn($m) => $m['category'] === $cat));
              $isCatActive = ($catFilter === $cat);
              $catHref = ($cat === 'All Categories') ? '/category' : ('/' . getCategoryUrl($cat));
            ?>
              <a 
                href="<?php echo htmlspecialchars($catHref); ?>" 
                class="w-full px-3 py-2 rounded-xl text-xs font-semibold flex items-center justify-between transition-all <?php echo $isCatActive ? 'bg-[#071626] text-white font-black' : 'bg-slate-50 border border-slate-200 text-slate-700 hover:bg-blue-50'; ?>"
              >
                <span class="truncate"><?php echo htmlspecialchars($cat); ?></span>
                <span class="text-[10px] font-mono opacity-80">(<?php echo $catCount; ?>)</span>
              </a>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Top Brands / OEMs -->
        <div class="border-t border-slate-100 pt-3">
          <label class="block text-[11px] font-black uppercase tracking-wider text-slate-500 mb-2 flex items-center justify-between">
            <span>POPULAR BRANDS / OEMS</span>
            <i class="fa-solid fa-award text-amber-500"></i>
          </label>
          <div class="grid grid-cols-2 gap-1.5 max-h-40 overflow-y-auto">
            <?php foreach ($topBrandsList as $bKey => $bLabel): 
              $bCount = ($bKey === 'All Brands') ? count($machines) : count(array_filter($machines, fn($m) => isset($m['brand']) && str_contains(strtolower($m['brand']), strtolower($bKey))));
              $isBActive = ($brandFilter === $bKey);
              $bHref = ($bKey === 'All Brands') ? '/category' : ('/' . getManufacturerUrl($bKey));
            ?>
              <a 
                href="<?php echo htmlspecialchars($bHref); ?>" 
                class="px-2 py-1.5 rounded-lg text-xs font-semibold flex items-center justify-between transition-all <?php echo $isBActive ? 'bg-[#071626] text-white font-black' : 'bg-slate-50 border border-slate-200 text-slate-700 hover:bg-blue-50'; ?>"
              >
                <span class="truncate text-[11px]"><?php echo htmlspecialchars($bLabel); ?></span>
                <span class="text-[10px] font-mono opacity-80">(<?php echo $bCount; ?>)</span>
              </a>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Manufacturing Year -->
        <div class="border-t border-slate-100 pt-3">
          <label class="block text-[11px] font-black uppercase tracking-wider text-slate-500 mb-2">
            MANUFACTURING YEAR
          </label>
          <div class="grid grid-cols-2 gap-1.5">
            <?php foreach ($yearRangesList as $yKey => $yLabel): 
              $isYActive = ($yearFilter === $yKey);
              $yHref = buildFilterUrl(['year_range' => $yKey]);
            ?>
              <a 
                href="<?php echo htmlspecialchars($yHref); ?>" 
                class="px-2.5 py-2 rounded-xl text-xs font-semibold flex items-center justify-center text-center transition-all <?php echo $isYActive ? 'bg-slate-900 text-white font-black' : 'bg-slate-50 border border-slate-200 text-slate-700 hover:bg-blue-50'; ?>"
              >
                <span><?php echo $yLabel; ?></span>
              </a>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- City Hubs -->
        <div class="border-t border-slate-100 pt-3">
          <label class="block text-[11px] font-black uppercase tracking-wider text-slate-500 mb-2">
            INDUSTRIAL CITY
          </label>
          <div class="grid grid-cols-2 gap-1.5 max-h-48 overflow-y-auto">
            <?php foreach ($cities as $ct): 
              $ctCount = ($ct === 'All Cities') ? count($machines) : count(array_filter($machines, fn($m) => $m['city'] === $ct));
              $isCtActive = ($cityFilter === $ct);
              $ctHref = ($ct === 'All Cities') ? '/sitemap.php' : ('/' . getCityUrl($ct));
            ?>
              <a 
                href="<?php echo htmlspecialchars($ctHref); ?>" 
                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center justify-between transition-all <?php echo $isCtActive ? 'bg-slate-900 text-white font-bold' : 'bg-slate-50 border border-slate-200 text-slate-700 hover:bg-blue-50'; ?>"
              >
                <span class="truncate"><?php echo htmlspecialchars($ct); ?></span>
                <span class="text-[10px] font-mono opacity-80">(<?php echo $ctCount; ?>)</span>
              </a>
            <?php endforeach; ?>
          </div>
        </div>

      </div>

      <!-- Drawer Footer -->
      <div class="p-3 bg-slate-50 border-t border-slate-200 flex items-center gap-2 shrink-0">
        <a 
          href="/" 
          class="w-1/3 text-center py-2.5 bg-white border border-slate-300 rounded-xl text-xs font-bold text-slate-700 hover:bg-slate-50"
        >
          Home Catalog
        </a>
        <a 
          href="/sitemap.php" 
          class="w-2/3 py-2.5 bg-joule-yellow text-slate-950 font-black rounded-xl text-xs shadow-md flex items-center justify-center gap-1.5 hover:bg-amber-400"
        >
          <span>Full Directory (<?php echo count($machines); ?> Units)</span>
          <i class="fa-solid fa-arrow-right text-[10px]"></i>
        </a>
      </div>

    </div>
  </div>

  <!-- FLOATING MACHINE COMPARISON BAR (Visible when machines selected) -->
  <div id="compareFloatingBar" class="hidden fixed bottom-20 lg:bottom-6 left-4 right-4 sm:left-auto sm:right-4 max-w-[calc(100vw-2rem)] z-40 bg-slate-950 text-white border-2 border-joule-yellow rounded-2xl shadow-2xl p-2.5 sm:p-3 flex items-center justify-between sm:justify-start gap-2 sm:gap-3">
    <div class="flex items-center gap-2 min-w-0">
      <span class="w-7 h-7 rounded-xl bg-joule-yellow text-slate-950 font-black flex items-center justify-center text-xs shrink-0" id="compareCountBadge">0</span>
      <div class="text-xs min-w-0">
        <span class="font-black text-white block truncate">Compare Machines</span>
        <span class="text-[10px] text-slate-400">Side-by-Side</span>
      </div>
    </div>
    <div class="flex items-center gap-1.5 shrink-0">
      <button type="button" onclick="openComparisonModal()" class="bg-joule-blue hover:bg-blue-900 text-joule-yellow border border-joule-yellow font-black text-xs px-2.5 sm:px-3 py-1.5 rounded-xl cursor-pointer shadow-sm whitespace-nowrap">
        Compare →
      </button>
      <button type="button" onclick="clearComparison()" class="text-slate-400 hover:text-rose-400 text-xs px-1 cursor-pointer">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>
  </div>

  <!-- MACHINE COMPARISON MODAL -->
  <div id="comparisonModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-3 sm:p-4 modal-backdrop">
    <div class="fixed inset-0" onclick="closeComparisonModal()"></div>
    <div class="relative bg-white rounded-2xl max-w-5xl w-full p-4 sm:p-6 shadow-2xl z-10 max-h-[90vh] flex flex-col border-2 border-joule-yellow overflow-hidden">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100">
        <div class="flex items-center gap-2">
          <div class="w-8 h-8 rounded-xl bg-joule-blue text-joule-yellow flex items-center justify-center font-bold text-sm">
            <i class="fa-solid fa-code-compare"></i>
          </div>
          <div>
            <h3 class="text-base sm:text-lg font-black text-slate-950">Side-by-Side Machinery Comparison</h3>
            <p class="text-[11px] text-slate-500">Compare verified specs, prices, and direct seller contacts</p>
          </div>
        </div>
        <button type="button" onclick="closeComparisonModal()" class="w-8 h-8 rounded-full bg-slate-100 text-slate-500 hover:text-slate-900 flex items-center justify-center font-bold text-sm cursor-pointer">
          ✕
        </button>
      </div>

      <div id="comparisonTableBody" class="py-4 overflow-y-auto flex-1">
        <!-- Injected via JavaScript -->
      </div>

      <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
        <button type="button" onclick="clearComparison()" class="text-rose-600 hover:underline font-bold">
          Clear Comparison
        </button>
        <button type="button" onclick="closeComparisonModal()" class="bg-slate-900 text-white font-bold px-4 py-2 rounded-xl">
          Close
        </button>
      </div>
    </div>
  </div>

</main>

<!-- 2B. BROWSE BY INDUSTRIAL MACHINERY CATEGORY (Homepage SEO Internal Linking) -->
<section id="categories-directory" class="bg-white py-12 border-t-2 border-b-2 border-slate-200">
  <div class="max-w-7xl mx-auto px-4 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <div class="inline-flex items-center gap-1.5 text-xs font-black uppercase tracking-wider text-joule-brightblue bg-blue-100/80 border border-blue-200 px-3 py-1 rounded-full mb-1">
          <i class="fa-solid fa-shapes"></i>
          <span>Machinery Taxonomy • 13 Core Sectors</span>
        </div>
        <h2 class="text-2xl sm:text-3xl font-black text-slate-950">
          Browse Used &amp; New Industrial Machinery by Category
        </h2>
        <p class="text-xs sm:text-sm text-slate-600 mt-0.5">
          Explore specialized machinery categories to find verified used industrial machinery for sale, new manufacturing equipment, and surplus plant assets.
        </p>
      </div>
      <a href="category" class="inline-flex items-center gap-2 text-xs font-black text-joule-brightblue hover:text-blue-800 transition-colors self-start sm:self-auto">
        <span>View Full Categories Directory</span>
        <i class="fa-solid fa-arrow-right text-[10px]"></i>
      </a>
    </div>

    <!-- Category Grid: 13 Internal Links with Target Keyword Anchors -->
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3.5 pt-2">
      <?php foreach ($categoryMap as $cSlug => $cData): ?>
        <a href="category/<?php echo htmlspecialchars($cSlug); ?>" class="group bg-slate-50 hover:bg-blue-50/60 border border-slate-200 hover:border-joule-brightblue p-3.5 rounded-2xl transition-all shadow-2xs hover:shadow-md flex flex-col justify-between">
          <div>
            <div class="flex items-center gap-2.5 mb-2">
              <div class="w-8 h-8 rounded-xl bg-joule-blue/10 text-joule-blue group-hover:bg-joule-blue group-hover:text-joule-yellow flex items-center justify-center text-xs shrink-0 transition-colors">
                <i class="fa-solid <?php echo htmlspecialchars($cData['icon']); ?>"></i>
              </div>
              <h3 class="font-black text-slate-900 text-xs sm:text-sm group-hover:text-joule-brightblue transition-colors line-clamp-1">
                <?php echo htmlspecialchars($cData['h1'] ?? ($cData['name'] . ' for Sale')); ?>
              </h3>
            </div>
            <p class="text-[11px] text-slate-500 line-clamp-2 leading-relaxed">
              <?php echo htmlspecialchars($cData['tagline']); ?>
            </p>
          </div>
          <div class="flex items-center justify-between pt-3 mt-2 border-t border-slate-200/60 text-[11px]">
            <span class="text-slate-600 font-bold">Explore Listings</span>
            <span class="text-joule-brightblue font-black group-hover:translate-x-1 transition-transform">→</span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 2C. MARKETPLACE BUSINESS MODEL & SELLER REGISTRATION PLANS -->
<?php $holidayOfferLiveSection = function_exists('isHolidayFreeUploadOfferActive') && isHolidayFreeUploadOfferActive(); ?>
<section id="how-it-works-marketplace" class="bg-gradient-to-br from-slate-950 via-[#071626] to-slate-900 text-white py-14 sm:py-16 border-b-4 border-joule-yellow">
  <div class="max-w-7xl mx-auto px-4 space-y-8">
    <div class="text-center max-w-3xl mx-auto space-y-2.5">
      <div class="inline-flex items-center gap-2 <?php echo $holidayOfferLiveSection ? 'bg-emerald-500/20 border-emerald-400/40 text-emerald-300' : 'bg-joule-yellow/20 border-joule-yellow/40 text-joule-yellow'; ?> border px-4 py-1.5 rounded-full text-xs font-black uppercase tracking-wider">
        <i class="fa-solid <?php echo $holidayOfferLiveSection ? 'fa-gift' : 'fa-handshake'; ?>"></i>
        <span><?php echo $holidayOfferLiveSection ? 'Christmas &amp; New Year Offer: 3 Months Free Product Upload (No Payment)' : 'Transparent B2B Operation'; ?></span>
      </div>
      <h2 class="text-2xl sm:text-3xl md:text-4xl font-black text-white leading-tight">
        <?php echo $holidayOfferLiveSection ? 'Sell Industrial Machinery &mdash; 3 Months Free Upload Offer' : 'Marketplace Business Model &amp; Paid Seller Registration Plans'; ?>
      </h2>
      <p class="text-blue-100 text-xs sm:text-sm leading-relaxed">
        <?php echo $holidayOfferLiveSection
          ? 'Free registration &amp; product upload offer open till Dec 31, 2026 (23:59) — enjoy 3 months free from your activation date. New registrations from Jan 1, 2027 follow the paid process.'
          : 'Joule Machine Hub operates as a dedicated B2B mediator connecting verified buyers with industrial machinery sellers worldwide through a transparent, paid listing model.'; ?>
      </p>
    </div>

    <!-- 5 Workflow Steps -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5">
      
      <!-- Step 1 -->
      <div class="bg-white/5 border border-white/10 hover:border-joule-yellow/50 rounded-2xl p-4 sm:p-5 space-y-2.5 backdrop-blur-md transition-all">
        <div class="w-8 h-8 rounded-xl bg-joule-yellow text-slate-950 font-black text-xs flex items-center justify-center">
          1
        </div>
        <h3 class="font-black text-white text-xs sm:text-sm uppercase tracking-wide">Seller Registration</h3>
        <p class="text-slate-300 text-[11px] leading-relaxed">
          Create a verified seller account with legitimate industrial business details, contact information, and plant location.
        </p>
      </div>

      <!-- Step 2 -->
      <div class="bg-white/5 border border-white/10 hover:border-joule-yellow/50 rounded-2xl p-4 sm:p-5 space-y-2.5 backdrop-blur-md transition-all">
        <div class="w-8 h-8 rounded-xl bg-joule-yellow text-slate-950 font-black text-xs flex items-center justify-center">
          2
        </div>
        <h3 class="font-black text-white text-xs sm:text-sm uppercase tracking-wide"><?php echo $holidayOfferLiveSection ? '3 Months Free Plan' : 'Choose a Plan'; ?></h3>
        <p class="text-slate-300 text-[11px] leading-relaxed">
          <?php echo $holidayOfferLiveSection
            ? 'Activate our Christmas &amp; New Year Free Offer automatically on signup — upload up to 500 machines with no payment required.'
            : 'Select from our transparent paid listing plans tailored for individual machine owners, machinery dealers, and large manufacturers.'; ?>
        </p>
      </div>

      <!-- Step 3 -->
      <div class="bg-white/5 border border-white/10 hover:border-joule-yellow/50 rounded-2xl p-4 sm:p-5 space-y-2.5 backdrop-blur-md transition-all">
        <div class="w-8 h-8 rounded-xl bg-joule-yellow text-slate-950 font-black text-xs flex items-center justify-center">
          3
        </div>
        <h3 class="font-black text-white text-xs sm:text-sm uppercase tracking-wide">List Machinery</h3>
        <p class="text-slate-300 text-[11px] leading-relaxed">
          Upload detailed technical specifications, OEM nameplate photographs, manufacturing year, machine condition, and location.
        </p>
      </div>

      <!-- Step 4 -->
      <div class="bg-white/5 border border-white/10 hover:border-joule-yellow/50 rounded-2xl p-4 sm:p-5 space-y-2.5 backdrop-blur-md transition-all">
        <div class="w-8 h-8 rounded-xl bg-joule-yellow text-slate-950 font-black text-xs flex items-center justify-center">
          4
        </div>
        <h3 class="font-black text-white text-xs sm:text-sm uppercase tracking-wide">Buyer Enquiries</h3>
        <p class="text-slate-300 text-[11px] leading-relaxed">
          Qualified buyers explore machinery listings, review technical specifications, compare models, and submit enquiries or RFQs.
        </p>
      </div>

      <!-- Step 5 -->
      <div class="bg-white/5 border border-white/10 hover:border-joule-yellow/50 rounded-2xl p-4 sm:p-5 space-y-2.5 backdrop-blur-md transition-all">
        <div class="w-8 h-8 rounded-xl bg-joule-yellow text-slate-950 font-black text-xs flex items-center justify-center">
          5
        </div>
        <h3 class="font-black text-white text-xs sm:text-sm uppercase tracking-wide">Direct Connection</h3>
        <p class="text-slate-300 text-[11px] leading-relaxed">
          We forward buyer leads to the seller. Both parties connect directly to discuss pricing, schedule on-site inspections, and finalize transactions.
        </p>
      </div>

    </div>

    <!-- Seller Registration CTAs (2 buttons in a row on mobile, flex on desktop) -->
    <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center justify-center gap-2 sm:gap-3 pt-3 max-w-lg sm:max-w-none mx-auto jmh-mobile-grid-2">
      <a href="register.php?role=seller" rel="nofollow" class="col-span-1 col-1 w-full sm:w-auto px-2 sm:px-6 py-3 rounded-xl bg-joule-yellow hover:bg-amber-400 text-slate-950 font-black text-[11px] sm:text-xs uppercase tracking-tight sm:tracking-wider flex items-center justify-center text-center gap-1.5 sm:gap-2 shadow-lg shadow-amber-400/20 transition-all hover:scale-105 border border-amber-300 min-h-[44px]">
        <i class="fa-solid fa-store"></i>
        <span><?php echo $holidayOfferLiveSection ? 'Upload Machinery Free' : 'Register as Seller'; ?></span>
      </a>
      <a href="<?php echo $holidayOfferLiveSection ? 'dashboard/add-machine.php' : 'register.php?role=seller'; ?>" rel="nofollow" class="col-span-1 col-1 w-full sm:w-auto px-2 sm:px-6 py-3 rounded-xl bg-white/10 hover:bg-white/20 text-white font-bold text-[11px] sm:text-xs uppercase tracking-tight sm:tracking-wider flex items-center justify-center text-center gap-1.5 sm:gap-2 border border-white/20 transition-all hover:scale-105 min-h-[44px]">
        <i class="fa-solid <?php echo $holidayOfferLiveSection ? 'fa-gift text-emerald-400' : 'fa-layer-group text-amber-400'; ?>"></i>
        <span><?php echo $holidayOfferLiveSection ? '3-Month Free Offer' : 'View Paid Plans'; ?></span>
      </a>
      <a href="/category" class="col-span-2 sm:col-span-1 span-full w-full sm:w-auto px-4 sm:px-6 py-3 rounded-xl bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-300 font-bold text-xs uppercase tracking-wider flex items-center justify-center text-center gap-2 border border-emerald-400/30 transition-all hover:scale-105 cursor-pointer min-h-[44px]">
        <i class="fa-solid fa-boxes-stacked text-emerald-400"></i>
        <span>Browse Verified Machines</span>
      </a>
    </div>
  </div>
</section>

<!-- 3. GLOBAL MACHINERY MARKETPLACE – MANUFACTURING COUNTRIES & REGIONAL SOURCING HUBS -->
<?php
  $totalHubCities = array_sum(array_map(function($h) {
    return count($h['cities'] ?? []);
  }, $countryHubs));
  $totalLiveUnits = count($machines);
?>
<section id="cities" class="bg-gradient-to-b from-slate-50 via-white to-slate-100/90 py-12 sm:py-16 border-b-2 border-slate-200 scroll-mt-32">
  <div class="max-w-7xl mx-auto px-4 space-y-7">
    
    <!-- Section Header + Live Network KPIs -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
      <div class="space-y-2 max-w-3xl">
        <div class="inline-flex items-center gap-2 text-[11px] font-black uppercase tracking-wider text-joule-blue bg-blue-100/80 border border-blue-200 px-3.5 py-1 rounded-full">
          <i class="fa-solid fa-earth-americas text-joule-brightblue"></i>
          <span>Worldwide Industrial Network &bull; Direct Plant Sourcing</span>
        </div>
        <h2 class="text-2xl sm:text-3xl font-black text-slate-950 leading-tight">
          Global Machinery Marketplace – Manufacturing Countries &amp; Regional Sourcing Hubs
        </h2>
        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
          Select your manufacturing country or regional hub to inspect verified surplus machinery, local industrial corridors, and international container-ready inventory.
        </p>
      </div>

      <!-- Compact Summary Metrics -->
      <div class="grid grid-cols-3 gap-2 sm:gap-2.5 shrink-0 w-full lg:w-auto">
        <div class="bg-white border border-slate-200 rounded-xl px-3 py-2 text-center shadow-sm">
          <div class="text-base sm:text-lg font-black text-joule-blue leading-none"><?php echo count($countryHubs); ?></div>
          <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wide mt-1">Countries</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl px-3 py-2 text-center shadow-sm">
          <div class="text-base sm:text-lg font-black text-joule-brightblue leading-none"><?php echo $totalHubCities; ?></div>
          <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wide mt-1">City Hubs</div>
        </div>
        <div class="bg-emerald-50/80 border border-emerald-200 rounded-xl px-3 py-2 text-center shadow-sm">
          <div class="text-base sm:text-lg font-black text-emerald-700 leading-none"><?php echo $totalLiveUnits; ?></div>
          <div class="text-[10px] font-bold text-emerald-700 uppercase tracking-wide mt-1">Live Units</div>
        </div>
      </div>
    </div>

    <!-- Global Countries Quick Filter Bar (Crisp SVG Flag Symbols, Wrapped Cleanly) -->
    <div class="bg-white p-3 sm:p-4 rounded-2xl border border-slate-200/90 shadow-sm space-y-2.5 sm:space-y-0 sm:flex sm:items-center sm:gap-3">
      <div class="text-[11px] font-black uppercase tracking-wider text-slate-500 whitespace-nowrap flex items-center gap-1.5 shrink-0 pl-0.5">
        <span class="w-6 h-6 rounded-lg bg-blue-50 text-joule-brightblue flex items-center justify-center border border-blue-100">
          <i class="fa-solid fa-earth-americas text-[10px]"></i>
        </span>
        <span>Explore by Country:</span>
      </div>
      <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
        <?php foreach ($countries as $c): 
          $cHref = ($c === 'All Countries') ? '/sitemap.php' : ('/' . getCountryUrl($c));
          $isActive = ($countryFilter === $c);
          $pillCount = ($c === 'All Countries')
            ? $totalLiveUnits
            : count(array_filter($machines, function($m) use ($c) {
                return isset($m['country']) && strtolower($m['country']) === strtolower($c);
              }));
        ?>
          <a 
            href="<?php echo htmlspecialchars($cHref); ?>" 
            class="text-xs sm:text-[13px] font-extrabold px-3 sm:px-3.5 py-2 rounded-xl border transition-all inline-flex items-center gap-2 <?php echo $isActive ? 'bg-joule-blue text-joule-yellow border-joule-blue shadow-md' : 'bg-slate-50 hover:bg-blue-50 text-slate-900 border-slate-200 hover:border-joule-brightblue/70'; ?>"
          >
            <?php if ($c === 'All Countries'): ?>
              <span class="w-5 h-5 inline-flex items-center justify-center shrink-0">
                <i class="fa-solid fa-earth-americas text-sm <?php echo $isActive ? 'text-joule-yellow' : 'text-joule-brightblue'; ?>"></i>
              </span>
            <?php else: ?>
              <?php echo getCountryFlagHtml($c, 'w-7 h-5'); ?>
            <?php endif; ?>
            <span><?php echo htmlspecialchars($c); ?></span>
            <span class="text-[10px] font-extrabold px-1.5 py-0.5 rounded-full <?php echo $isActive ? 'bg-white/15 text-amber-200' : 'bg-white text-slate-600 border border-slate-200'; ?>">
              <?php echo $pillCount; ?>
            </span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- 1. WORLDWIDE COUNTRY HUBS (3x3 Balanced Sourcing Hub Grid) -->
    <div id="globalHubsSection" class="space-y-4">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
          <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider flex items-center gap-2">
            <i class="fa-solid fa-compass text-joule-brightblue"></i>
            <span>Regional Sourcing Countries &amp; Manufacturing Hubs</span>
          </h3>
          <p class="text-xs text-slate-500 mt-0.5">Select any country hub to browse its regional factory clusters and verified equipment</p>
        </div>
        <span class="text-[11px] text-slate-600 font-bold bg-white px-3 py-1 rounded-full border border-slate-200 shadow-2xs self-start sm:self-auto">
          <?php echo count($countryHubs); ?> Manufacturing Powerhouses
        </span>
      </div>

      <!-- Country Cards Grid: 1 col mobile, 2 cols tablet (with full-width last item if odd), 3 cols desktop (3x3 balanced) -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
        <?php 
          $hubList = array_values($countryHubs);
          $hubTotal = count($hubList);
          foreach ($hubList as $hubIdx => $cHub): 
            $cName = $cHub['name'];
            $cCount = count(array_filter($machines, function($m) use ($cName) {
              return isset($m['country']) && strtolower($m['country']) === strtolower($cName);
            }));
            $hubCities = $cHub['cities'] ?? [];
            $cityTotal = count($hubCities);
            $previewCities = array_slice($hubCities, 0, 3);
            $extraCityCount = max(0, $cityTotal - count($previewCities));
            $isLastOddTablet = ($hubTotal % 2 === 1 && $hubIdx === $hubTotal - 1);
        ?>
          <a 
            href="/<?php echo htmlspecialchars(getCountryUrl($cName)); ?>" 
            class="bg-white rounded-2xl border-2 border-slate-200/90 hover:border-joule-brightblue shadow-sm hover:shadow-2xl hover:-translate-y-1 transition-all duration-300 group flex flex-col justify-between overflow-hidden <?php echo $isLastOddTablet ? 'sm:col-span-2 lg:col-span-1' : ''; ?>"
          >
            <!-- PROMINENT DARK-NAVY COUNTRY FLAG STAGE (Large & Unmistakable While Scrolling) -->
            <div class="bg-gradient-to-br from-[#071626] via-[#0B2545] to-[#133362] px-4 pt-3 pb-4 border-b-4 border-joule-yellow space-y-3">
              <!-- Top Ribbon Strip Above Flag (Zero Overlap With Flag) -->
              <div class="flex items-center justify-between gap-2">
                <span class="inline-flex items-center gap-1.5 bg-white/10 text-amber-300 text-[11px] font-black px-2.5 py-0.5 rounded-full border border-white/15">
                  <span><?php echo htmlspecialchars($cHub['code']); ?></span>
                  <span class="text-white/40">&bull;</span>
                  <span><?php echo htmlspecialchars($cHub['symbol'] ?? $cHub['currency']); ?></span>
                </span>
                <span class="inline-flex items-center gap-1.5 bg-emerald-500/20 text-emerald-300 border border-emerald-400/35 font-black text-[11px] px-2.5 py-0.5 rounded-full shrink-0 whitespace-nowrap">
                  <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                  <span><?php echo $cCount; ?> Live</span>
                </span>
              </div>

              <!-- Large Centered Country Flag Emblem -->
              <div class="flex items-center justify-center py-1 min-h-[122px] sm:min-h-[132px]">
                <?php
                  $isSwiss = (strtolower($cHub['code'] ?? '') === 'ch');
                  $flagSizeClass = $isSwiss ? 'w-[106px] h-[106px] sm:w-[116px] sm:h-[116px] rounded-xl' : 'w-40 h-[106px] sm:w-44 sm:h-[116px] rounded-xl';
                ?>
                <div class="p-1.5 rounded-2xl bg-white/10 border border-white/20 shadow-lg group-hover:scale-105 group-hover:border-joule-yellow/80 transition-all duration-300">
                  <?php echo getCountryFlagHtml($cName, $flagSizeClass); ?>
                </div>
              </div>
            </div>

            <!-- Card Details Body -->
            <div class="p-4 sm:p-5 flex-1 flex flex-col justify-between space-y-3.5">
              <div class="space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                  <h4 class="font-black text-slate-950 text-lg sm:text-xl leading-tight group-hover:text-joule-brightblue transition-colors">
                    <?php echo htmlspecialchars($cName); ?>
                  </h4>
                  <span class="text-[11px] font-bold text-slate-500 shrink-0">
                    <?php echo $cityTotal . ' ' . ($cityTotal === 1 ? 'City Hub' : 'City Hubs'); ?>
                  </span>
                </div>

                <!-- Tagline (Clean multi-line wrap, zero truncation) -->
                <p class="text-xs text-slate-600 font-medium leading-relaxed">
                  <?php echo htmlspecialchars($cHub['tagline']); ?>
                </p>

                <!-- Equipment Focus Pill -->
                <div class="bg-blue-50/70 border border-blue-100 rounded-xl px-3 py-2 flex items-start gap-2 text-[11px] text-joule-blue font-bold">
                  <i class="fa-solid fa-industry text-joule-brightblue mt-0.5 shrink-0 text-[10px]"></i>
                  <span class="leading-snug"><?php echo htmlspecialchars($cHub['specialties'] ?? ''); ?></span>
                </div>

                <!-- Regional Sourcing Cities Chips -->
                <?php if (!empty($previewCities)): ?>
                  <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mr-0.5 flex items-center gap-1">
                      <i class="fa-solid fa-location-dot text-rose-500 text-[9px]"></i>
                      <span>Hubs:</span>
                    </span>
                    <?php foreach ($previewCities as $cityItem): ?>
                      <span class="bg-slate-100 text-slate-700 text-[10px] font-bold px-2 py-0.5 rounded-md border border-slate-200/70">
                        <?php echo htmlspecialchars($cityItem['name']); ?>
                      </span>
                    <?php endforeach; ?>
                    <?php if ($extraCityCount > 0): ?>
                      <span class="bg-amber-50 text-amber-800 text-[10px] font-extrabold px-2 py-0.5 rounded-md border border-amber-200/80">
                        +<?php echo $extraCityCount; ?> more
                      </span>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
              </div>

              <!-- Card Footer CTA -->
              <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2 text-xs">
                <span class="text-emerald-700 font-extrabold text-[11px]">
                  Verified Local Inventory
                </span>
                <span class="inline-flex items-center gap-1.5 font-black text-joule-blue group-hover:bg-joule-blue group-hover:text-joule-yellow px-3 py-1.5 rounded-xl transition-all text-xs">
                  <span>Explore <?php echo htmlspecialchars($cName); ?></span>
                  <i class="fa-solid fa-arrow-right text-[10px] group-hover:translate-x-0.5 transition-transform"></i>
                </span>
              </div>
            </div>
          </a>
        <?php endforeach; ?>
      </div>

      <!-- Direct 1-Hop Links to All 22 Verified Regional City Hub Pages (SEO Crawl Path & Buyer Quick Jump) -->
      <div class="mt-6 bg-white rounded-2xl border border-slate-200/90 p-4 sm:p-5 shadow-sm space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
          <div class="flex items-center gap-2">
            <span class="w-6 h-6 rounded-lg bg-blue-50 text-joule-brightblue flex items-center justify-center border border-blue-100 text-[11px]">
              <i class="fa-solid fa-city"></i>
            </span>
            <h4 class="text-xs sm:text-sm font-black text-slate-900 uppercase tracking-wider">
              Browse All <?php echo count($cityHubs); ?> Verified Regional Sourcing City Hubs
            </h4>
          </div>
          <span class="text-[11px] text-slate-500 font-semibold">Direct factory cluster pages</span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <?php foreach ($cityHubs as $cityKey => $cityMeta): ?>
            <a 
              href="/<?php echo htmlspecialchars(getCityUrl($cityKey)); ?>" 
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-50 hover:bg-joule-blue hover:text-white border border-slate-200 hover:border-joule-blue text-xs font-bold text-slate-800 transition-all group"
            >
              <?php echo getCountryFlagHtml($cityMeta['country_code'] ?? 'JP', 'w-4 h-3'); ?>
              <span><?php echo htmlspecialchars($cityKey); ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php if ($homeReviewBundle && $homeSpotlightMachine): ?>
<!-- 4B. VERIFIED EQUIPMENT & PLANT ENGINEER REVIEWS -->
<section id="verified-reviews" class="bg-slate-50 pt-10 sm:pt-12 pb-2 border-t border-slate-200 scroll-mt-36">
  <div class="max-w-7xl mx-auto px-4">
    <?php echo renderVerifiedEquipmentReviewsSection($homeSpotlightMachine, $homeReviewBundle['reviews'], $homeReviewBundle['tpl'], [
        'kicker' => 'Verified Marketplace Inspection Reviews',
        'heading' => 'Plant Engineer &amp; Buyer Verification Feedback'
    ]); ?>
  </div>
</section>
<?php endif; ?>

<!-- 5. FREQUENTLY ASKED QUESTIONS (Simple Accordion Design) -->
<section id="faqs" class="bg-slate-50 py-12 sm:py-16 border-t border-slate-200 scroll-mt-36">
  <div class="max-w-4xl mx-auto px-4 space-y-8">
    
    <div class="text-center space-y-2">
      <div class="inline-flex items-center gap-1.5 text-xs font-black uppercase tracking-wider text-joule-brightblue bg-blue-100/80 border border-blue-200 px-3 py-1 rounded-full">
        <i class="fa-solid fa-circle-question"></i>
        <span>Common Questions</span>
      </div>
      <h2 class="text-2xl sm:text-3xl font-black text-slate-950">
        Frequently Asked Questions – Buying &amp; Selling Industrial Equipment
      </h2>
      <p class="text-xs sm:text-sm text-slate-500 max-w-lg mx-auto">
        Everything you need to know about buying and selling used and new industrial machinery through our verified B2B portal.
      </p>
    </div>

    <!-- Accordion Items Container (All collapsed initially; click question to reveal answer) -->
    <?php
      $homeFaqs = [
        [
          'q' => 'How do I submit an enquiry for a machine?',
          'a' => 'When you click <strong>"Enquire Now"</strong> or <strong>"Get Best Price"</strong>, simply enter your contact details and machine requirements. Your enquiry is forwarded directly to the listing seller so you can discuss machine availability, pricing, and purchase arrangements.'
        ],
        [
          'q' => 'Can I inspect the machine before making a purchase?',
          'a' => 'Yes. Once an enquiry is submitted, you can connect directly with the listing seller to request operating videos, maintenance logs, and coordinate an on-site physical inspection at the machine\'s current location before completing your purchase.'
        ],
        [
          'q' => 'What is Joule Machine Hub and how does it work?',
          'a' => 'Joule Machine Hub is an online B2B industrial machinery portal that acts as a mediator connecting machinery buyers with machine owners and sellers worldwide. Sellers list their surplus, used, or new machinery on our portal, and interested buyers can browse machine specifications and connect directly with sellers for pricing and purchase terms.'
        ],
        [
          'q' => 'How are machine listings added to Joule Machine Hub?',
          'a' => 'Machine owners and sellers register their machines with detailed technical specifications, manufacturer details, photographs, and current machine location. Once submitted, listings are published on our marketplace for industrial buyers across India and internationally.'
        ],
        [
          'q' => 'Does Joule Machine Hub provide machine rigging, transportation, or delivery?',
          'a' => 'No. Joule Machine Hub is an online machinery marketplace that connects buyers and sellers. Physical inspection, machinery rigging, transportation, delivery, and payment arrangements are handled independently and directly between the buyer and seller.'
        ],
        [
          'q' => 'How can a machine owner list equipment for sale?',
          'a' => 'Machine owners can click the yellow <strong>"Sell"</strong> button in the navigation header, select an appropriate seller plan, and enter their machine details (brand, model, manufacturing year, technical parameters, location, and photos). Once listed, buyers can discover and enquire about your machine directly.'
        ],
        [
          'q' => 'Does Joule Machine Hub own or physically inspect the listed equipment?',
          'a' => 'No. Machine specifications, photographs, pricing, availability, and location details are provided by the respective listing sellers. Joule Machine Hub operates as an online marketplace connecting machinery buyers and sellers and does not own or physically inspect the listed equipment. Buyers are responsible for independently verifying machine condition, specifications, seller credentials, commercial terms, and location before completing a transaction.'
        ]
      ];
      echo renderJmhFaqItems($homeFaqs, true);
    ?>

    <!-- Quick Help Contact Banner inside FAQ -->
    <div class="bg-blue-50 border border-blue-200 rounded-2xl p-4 sm:p-6 text-center space-y-2">
      <h3 class="font-black text-slate-900 text-sm sm:text-base">Ready to Enquire About a Machine?</h3>
      <p class="text-xs text-slate-600 max-w-md mx-auto">
        Browse our verified inventory and click <strong>Enquire Now</strong> on the specific machine you are interested in.
      </p>
      <div class="grid grid-cols-2 sm:flex sm:items-center sm:justify-center gap-2 sm:gap-3 pt-1 max-w-sm sm:max-w-none mx-auto jmh-mobile-grid-2">
        <a href="/sitemap.php" class="col-span-1 col-1 w-full sm:w-auto bg-joule-blue text-joule-yellow hover:bg-blue-900 font-black text-xs px-2 sm:px-4 py-2.5 rounded-xl flex items-center justify-center text-center gap-1.5 shadow-sm transition-colors cursor-pointer min-h-[40px]">
          <i class="fa-solid fa-boxes-stacked"></i>
          <span>Browse Catalog</span>
        </a>
        <a href="/category" class="col-span-1 col-1 w-full sm:w-auto bg-white hover:bg-slate-100 text-slate-900 border border-slate-300 font-bold text-xs px-2 sm:px-4 py-2.5 rounded-xl flex items-center justify-center text-center gap-1.5 transition-colors cursor-pointer min-h-[40px]">
          <span>All Categories</span>
        </a>
      </div>
    </div>

  </div>
</section>

<!-- 6. TECHNICAL MACHINERY BUYING GUIDES & BLOG (Direct 1-Hop Links for Fast Indexing) -->
<?php if (!empty($articles) && is_array($articles)): ?>
<section id="buying-guides" class="bg-white py-12 sm:py-16 border-t border-slate-200 scroll-mt-36">
  <div class="max-w-7xl mx-auto px-4 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 border-b border-slate-100 pb-4">
      <div class="space-y-1.5">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-[10px] font-black uppercase tracking-wider">
          <i class="fa-solid fa-book-open"></i>
          <span>Engineering Guides &amp; Blog</span>
        </span>
        <h2 class="text-xl sm:text-2xl font-black text-slate-950">
          Used Industrial Machinery Buying Guides
        </h2>
        <p class="text-xs sm:text-sm text-slate-600 max-w-2xl">
          Practical plant-floor inspection checklists, OEM builder verification steps, and procurement intelligence for buyers.
        </p>
      </div>
      <a href="/blog" class="inline-flex items-center gap-1.5 bg-joule-blue hover:bg-blue-900 text-joule-yellow font-black text-xs px-4 py-2.5 rounded-xl shadow-xs transition-colors shrink-0 self-start sm:self-auto">
        <span>Browse All <?php echo count($articles); ?> Guides</span>
        <i class="fa-solid fa-arrow-right text-[10px]"></i>
      </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
      <?php foreach ($articles as $homeArt): ?>
        <article class="bg-slate-50/70 rounded-2xl border border-slate-200 hover:border-joule-brightblue overflow-hidden shadow-xs hover:shadow-lg transition-all flex flex-col justify-between group min-w-0">
          <div>
            <a href="/blog/<?php echo htmlspecialchars($homeArt['slug']); ?>" class="block relative h-40 bg-slate-900 overflow-hidden">
              <img src="/<?php echo htmlspecialchars(ltrim($homeArt['featured_image'], '/')); ?>" alt="<?php echo htmlspecialchars($homeArt['title']); ?>" width="640" height="360" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy" decoding="async">
              <span class="absolute top-2.5 left-2.5 bg-joule-blue text-white text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded shadow-sm">
                <?php echo htmlspecialchars($homeArt['category']); ?>
              </span>
              <span class="absolute bottom-2.5 right-2.5 bg-slate-950/85 text-white text-[10px] font-bold px-2 py-0.5 rounded border border-white/20">
                <?php echo htmlspecialchars($homeArt['read_time']); ?>
              </span>
            </a>
            <div class="p-4 space-y-2">
              <h3 class="text-sm font-black text-slate-900 group-hover:text-joule-brightblue transition-colors leading-snug line-clamp-2">
                <a href="/blog/<?php echo htmlspecialchars($homeArt['slug']); ?>">
                  <?php echo htmlspecialchars($homeArt['title']); ?>
                </a>
              </h3>
              <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed">
                <?php echo htmlspecialchars($homeArt['excerpt']); ?>
              </p>
            </div>
          </div>
          <div class="px-4 pb-4 pt-2 border-t border-slate-200/70 flex items-center justify-between text-[11px] font-bold">
            <span class="text-slate-400"><?php echo htmlspecialchars($homeArt['published_date']); ?></span>
            <a href="/blog/<?php echo htmlspecialchars($homeArt['slug']); ?>" class="text-joule-brightblue font-black inline-flex items-center gap-1 group-hover:translate-x-0.5 transition-transform">
              <span>Read Guide</span>
              <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- 6b. VERIFIED OEM MANUFACTURERS & COMPLETE CATALOG DIRECTORY (Visible Crawl Paths for All URLs) -->
<section class="bg-slate-50 border-t border-slate-200 py-10">
  <div class="max-w-7xl mx-auto px-4 space-y-6">
    <!-- Featured OEM Manufacturers -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-xs space-y-4">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-3">
        <div>
          <h2 class="text-lg sm:text-xl font-black text-slate-950 flex items-center gap-2">
            <i class="fa-solid fa-industry text-joule-brightblue"></i>
            <span>Featured Machinery OEM Manufacturers</span>
          </h2>
          <p class="text-xs text-slate-500">Dedicated brand sourcing pages with inspection guides and plant floor inventory.</p>
        </div>
        <a href="/category" class="text-xs font-bold text-joule-brightblue hover:underline">Explore All Categories &rarr;</a>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <?php foreach ([
            'komatsu'  => ['Komatsu Ltd.', 'Mechanical Power Presses & Stamping Systems', '🇯🇵 Tokyo, Japan'],
            'amada'    => ['Amada Co., Ltd.', 'Precision Stamping Presses & Sheet Metal', '🇯🇵 Kanagawa, Japan'],
            'dingli'   => ['Zhejiang Dingli', 'Electric Self-Propelled Scissor Lifts', '🇨🇳 Shanghai, China'],
            'haitian'  => ['Haitian Plastics', 'Servo Hydraulic Injection Molding Machines', '🇨🇳 Ningbo, China'],
            'sakamura' => ['Sakamura Machine', '5-Die Cold Forging & Transfer Headers', '🇮🇳 Chennai & Kyoto']
        ] as $mfgSlugKey => $mfgMeta): ?>
          <a href="/manufacturer/<?php echo htmlspecialchars($mfgSlugKey); ?>" class="p-4 rounded-xl bg-slate-50 hover:bg-blue-50/70 border border-slate-200 hover:border-joule-brightblue transition-all group">
            <div class="text-[10px] font-black uppercase text-joule-brightblue"><?php echo htmlspecialchars($mfgMeta[2]); ?></div>
            <div class="font-black text-sm text-slate-900 group-hover:text-joule-brightblue mt-0.5"><?php echo htmlspecialchars($mfgMeta[0]); ?></div>
            <div class="text-[11px] text-slate-500 mt-1 line-clamp-2"><?php echo htmlspecialchars($mfgMeta[1]); ?></div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Complete Visible Product Index (Ensures all catalog pages are 1-click crawlable without display:none) -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-xs space-y-3">
      <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
        <h3 class="text-sm sm:text-base font-black text-slate-900 flex items-center gap-2">
          <i class="fa-solid fa-list text-emerald-600"></i>
          <span>Complete Verified Equipment Directory (<?php echo count($machines); ?> Listings)</span>
        </h3>
        <a href="/sitemap.php" class="text-xs font-bold text-joule-brightblue hover:underline">Full HTML Sitemap &rarr;</a>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-5 gap-y-2 text-xs">
        <?php foreach ($machines as $dirM): ?>
          <a href="/<?php echo htmlspecialchars(ltrim(getMachineUrl($dirM), '/')); ?>" class="py-1.5 border-b border-slate-100 hover:text-joule-brightblue font-semibold text-slate-700 flex items-center justify-between gap-2 min-w-0">
            <span class="truncate"><?php echo htmlspecialchars((string)($dirM['title'] ?? '')); ?></span>
            <span class="text-[10px] text-slate-400 shrink-0"><?php echo htmlspecialchars((string)($dirM['city'] ?? '')); ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- ==================== LIVE CLIENT-SIDE INSTANT FILTER ENGINE ==================== -->
<!-- High-performance instant mobile & desktop filtering (0ms latency, zero page reloads) -->
<script>
window.JMH_EXTRA_CARDS = <?php echo json_encode($extraCardsData ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP); ?>;
(function() {
  window.viewAllExpanded = false;

  const liveState = {
    search: <?php echo json_encode($searchQuery); ?>,
    category: <?php echo json_encode($catFilter); ?>,
    country: <?php echo json_encode($countryFilter); ?>,
    city: <?php echo json_encode($cityFilter); ?>,
    brand: <?php echo json_encode($brandFilter); ?>,
    year: <?php echo json_encode($yearFilter); ?>,
    sort: <?php echo json_encode($sortBy); ?>
  };

  // Safe global drawer open/close
  window.openMobileFilterDrawer = function() {
    const modal = document.getElementById('mobileFilterDrawerModal');
    if (modal) {
      modal.classList.remove('hidden');
      document.body.classList.add('overflow-hidden');
    }
  };

  window.closeMobileFilterDrawer = function() {
    const modal = document.getElementById('mobileFilterDrawerModal');
    if (modal) {
      modal.classList.add('hidden');
      document.body.classList.remove('overflow-hidden');
    }
  };

  function getCards() {
    const grid = document.getElementById("catalogMachinesGrid");
    return grid ? Array.from(grid.querySelectorAll(".catalog-machine-card")) : [];
  }

  function escJsStr(s) {
    return String(s == null ? "" : s).replace(/\\/g, "\\\\").replace(/'/g, "\\'");
  }

  window.ensureExtraCatalogCards = function() {
    if (!Array.isArray(window.JMH_EXTRA_CARDS) || !window.JMH_EXTRA_CARDS.length) return;
    const grid = document.getElementById("catalogMachinesGrid");
    if (!grid) return;
    const items = window.JMH_EXTRA_CARDS;
    window.JMH_EXTRA_CARDS = [];
    const frag = document.createDocumentFragment();
    items.forEach(function(m) {
      const card = document.createElement("div");
      card.className = "bg-white rounded-2xl border border-slate-200 hover:border-joule-brightblue catalog-machine-card machine-card-interactive flex flex-col justify-between overflow-hidden group shadow-xs hover:shadow-xl transition-all h-full machine-card-extra hidden";
      card.dataset.id = m.id || "";
      card.dataset.category = m.cat || "";
      card.dataset.country = m.ctry || "";
      card.dataset.city = m.city || "";
      card.dataset.brand = m.brand || "";
      card.dataset.year = String(m.year || 0);
      card.dataset.search = m.search || "";
      card.dataset.index = String(m.idx || 0);

      const idAttr = escapeHtml(escJsStr(m.id || ""));
      const titleHtml = escapeHtml(m.title || "");
      const titleJsAttr = escapeHtml(escJsStr(m.title || ""));
      const urlHtml = escapeHtml(m.url || "#");
      const shareUrlJsAttr = escapeHtml(escJsStr(m.shareUrl || m.url || ""));
      const fitCls = (m.fc === "ch") ? "object-contain bg-[#d52b1e]" : "object-cover bg-white";
      const flagImg = '<img src="/assets/images/flags/' + escapeHtml(m.fc || "jp") + '.svg" alt="' + escapeHtml(m.ctry || "") + ' Flag" width="20" height="15" class="w-4 h-3 ' + fitCls + ' rounded-[3px] border border-slate-300/80 ring-1 ring-slate-900/10 inline-block align-middle shrink-0 shadow-2xs" loading="lazy" decoding="async">';

      let specsHtml = "";
      if (m.specs && typeof m.specs === "object") {
        Object.keys(m.specs).forEach(function(k) {
          specsHtml += '<div class="min-w-0"><span class="text-slate-400 block text-[9px] uppercase font-bold truncate">' + escapeHtml(k) + '</span><span class="font-bold text-slate-800 truncate block">' + escapeHtml(m.specs[k]) + '</span></div>';
        });
      }
      specsHtml += '<div class="min-w-0"><span class="text-slate-400 block text-[9px] uppercase font-bold truncate">Inspection</span><span class="font-bold text-emerald-600 truncate block">Plant Floor Ready</span></div>';

      card.innerHTML =
        '<div class="relative aspect-[16/10] bg-slate-900 overflow-hidden">' +
          '<a href="' + urlHtml + '" class="block w-full h-full" title="View Full Specs for ' + titleHtml + '">' +
            '<img src="' + escapeHtml(m.img || "") + '" alt="' + titleHtml + ' - Plant Floor in ' + escapeHtml((m.city || "") + ", " + (m.ctry || "")) + '" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" width="640" height="400" loading="lazy" decoding="async">' +
          '</a>' +
          '<div class="absolute inset-0 bg-gradient-to-t from-slate-950/75 via-transparent to-black/30 pointer-events-none"></div>' +
          '<div class="absolute top-2.5 left-2.5 right-2.5 z-10 flex items-start justify-between gap-1.5 pointer-events-none">' +
            '<div class="flex flex-wrap items-center gap-1 min-w-0">' +
              (m.top ? '<span class="bg-joule-yellow text-slate-950 text-[9px] sm:text-[10px] font-black px-1.5 sm:px-2 py-0.5 sm:py-1 rounded-md shadow-xs uppercase tracking-wide shrink-0">&#9733; Top</span>' : '') +
              '<span class="bg-joule-blue text-white text-[9px] sm:text-[10px] font-black px-2 py-0.5 sm:py-1 rounded-md shadow-xs truncate max-w-full">' + escapeHtml(m.cat || "") + '</span>' +
            '</div>' +
            '<div class="flex items-center gap-1 shrink-0">' +
              (m.vid ? '<span class="bg-rose-600/95 backdrop-blur-md text-white text-[9px] sm:text-[10px] font-black px-1.5 sm:px-2 py-0.5 sm:py-1 rounded-md border border-white/25 flex items-center gap-1 shadow-sm"><i class="fa-solid fa-video text-[8px] sm:text-[9px]"></i> Video</span>' : '') +
              '<span class="bg-slate-950/85 backdrop-blur-md text-white text-[9px] sm:text-[10px] font-bold px-1.5 sm:px-2 py-0.5 sm:py-1 rounded-md border border-white/20 flex items-center gap-1 shadow-sm"><i class="fa-solid fa-camera text-joule-yellow text-[9px] sm:text-[10px]"></i> ' + escapeHtml(m.imgCnt || 0) + ' Photos</span>' +
            '</div>' +
          '</div>' +
          '<div class="absolute bottom-2.5 left-2.5 right-2.5 flex items-center justify-between gap-1.5 text-white text-xs z-10">' +
            '<span class="bg-slate-900/85 backdrop-blur-md px-2 sm:px-2.5 py-1 rounded-md border border-white/20 font-semibold text-[10px] sm:text-[11px] truncate min-w-0">Year: ' + escapeHtml(m.year || "") + ' &#8226; ' + escapeHtml(m.hrs || "") + '</span>' +
            '<span class="bg-emerald-600 font-bold px-2 py-1 rounded-md text-[9px] sm:text-[10px] shrink-0 whitespace-nowrap">&#10003; Running Order</span>' +
          '</div>' +
        '</div>' +
        '<div class="p-4 sm:p-5 flex-1 flex flex-col justify-between space-y-3.5 sm:space-y-4">' +
          '<div>' +
            '<div class="flex items-center justify-between gap-2 mb-1">' +
              '<div class="text-[10px] font-black uppercase tracking-wider text-joule-brightblue flex items-center gap-1.5 min-w-0 truncate">' +
                '<span class="shrink-0">' + escapeHtml(m.brand || "") + '</span><span class="text-slate-300 shrink-0">&#8226;</span>' +
                '<a href="' + escapeHtml(m.catUrl || "#") + '" class="hover:underline text-slate-500 font-bold truncate">' + escapeHtml(m.cat || "") + '</a>' +
              '</div>' +
              '<span class="inline-flex items-center gap-1 text-[11px] font-bold text-slate-800 bg-slate-100 px-2 sm:px-2.5 py-0.5 rounded-full border border-slate-200/90 shadow-2xs shrink-0 max-w-[55%] truncate" title="' + escapeHtml((m.city || "") + ", " + (m.ctry || "Worldwide")) + '">' +
                '<span class="shrink-0">' + flagImg + '</span>' +
                '<span class="font-black text-slate-900 truncate">' + escapeHtml(m.city || "") + '<span class="text-slate-400 text-[10px] font-bold hidden sm:inline">, ' + escapeHtml(m.ctry || "Worldwide") + '</span></span>' +
              '</span>' +
            '</div>' +
            '<h3 class="text-base sm:text-lg font-black text-slate-950 group-hover:text-joule-brightblue transition-colors line-clamp-2 min-h-[2.75rem] max-h-[2.75rem] sm:min-h-[3.05rem] sm:max-h-[3.125rem] overflow-hidden leading-snug">' +
              '<a href="' + urlHtml + '">' + titleHtml + '</a>' +
            '</h3>' +
            '<div class="flex flex-wrap items-center gap-2 mt-2">' +
              '<button type="button" onclick="openInquiryModal(\'' + idAttr + '\')" class="inline-flex items-center gap-1.5 text-sm font-black text-emerald-700 bg-emerald-50 hover:bg-emerald-100 px-3 py-1 rounded-lg border border-emerald-200 cursor-pointer transition-colors"><i class="fa-solid fa-tags text-xs"></i><span>Enquire for Price</span></button>' +
              '<span class="text-[11px] font-semibold text-slate-500">Direct Seller Quote</span>' +
            '</div>' +
            '<div class="grid grid-cols-2 gap-2 bg-slate-50 rounded-2xl p-3 border border-slate-100 text-xs mt-3">' + specsHtml + '</div>' +
            '<div class="border-t border-slate-100 pt-3 mt-3 text-xs text-slate-600 space-y-1">' +
              '<div class="flex items-center gap-1.5 truncate text-slate-700">' +
                '<i class="fa-solid fa-location-dot text-rose-500 text-xs shrink-0"></i>' +
                '<span class="font-bold text-slate-900 shrink-0">' + escapeHtml((m.city || "") + ", " + (m.ctry || "")) + '</span>' +
                '<span class="text-slate-300 shrink-0">&#8226;</span>' +
                '<span class="truncate text-slate-600 text-[11px]">' + escapeHtml(m.loc || "") + '</span>' +
              '</div>' +
              '<div class="flex items-center justify-between gap-2">' +
                '<div class="flex items-center gap-1.5 min-w-0 truncate"><i class="fa-solid fa-building text-emerald-600 text-xs shrink-0"></i><span class="font-bold text-slate-800 truncate">' + escapeHtml(m.seller || "Factory Desk") + '</span></div>' +
                '<span class="text-[10px] bg-amber-50 text-amber-900 border border-amber-200 font-black px-1.5 py-0.5 rounded shrink-0">&#9733; ' + escapeHtml(m.rating || "4.9") + '</span>' +
              '</div>' +
            '</div>' +
          '</div>' +
          '<div class="pt-2 border-t border-slate-100 space-y-2">' +
            '<button type="button" onclick="openInquiryModal(\'' + idAttr + '\')" class="w-full bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white font-black py-3 px-4 rounded-xl flex items-center justify-center gap-2.5 shadow-md shadow-emerald-600/30 transition-all text-xs sm:text-sm cursor-pointer"><div class="w-6 h-6 rounded-full bg-white/20 flex items-center justify-center"><i class="fa-solid fa-file-signature text-white text-xs"></i></div><span>Enquire Now (Fill Form)</span></button>' +
            '<div class="grid grid-cols-2 gap-2">' +
              '<button type="button" onclick="openInquiryModal(\'' + idAttr + '\')" class="bg-blue-50 hover:bg-blue-100 text-joule-brightblue border border-blue-200 font-bold py-2 px-3 rounded-lg text-xs flex items-center justify-center gap-1.5 transition-colors cursor-pointer"><i class="fa-solid fa-comment-dots"></i><span>Get Best Price</span></button>' +
              '<a href="' + urlHtml + '" class="bg-blue-50 hover:bg-blue-100 text-blue-900 border border-blue-300 font-black py-2 px-3 rounded-lg text-xs flex items-center justify-center gap-1.5 transition-all text-center shadow-xs"><span>Full Specs</span><i class="fa-solid fa-arrow-right text-[10px]"></i></a>' +
            '</div>' +
            '<div class="flex items-center justify-between pt-1 text-xs">' +
              '<button type="button" data-compare-btn-id="' + escapeHtml(m.id || "") + '" onclick="toggleCompareMachine(\'' + idAttr + '\')" class="px-2.5 py-1 rounded-lg border border-slate-200 text-slate-600 hover:text-joule-blue hover:bg-blue-50 flex items-center gap-1.5 transition-all text-[11px] font-bold cursor-pointer"><i class="fa-solid fa-code-compare text-blue-500"></i><span>Compare</span></button>' +
              '<button type="button" onclick="shareMachine(\'' + titleJsAttr + '\', \'' + shareUrlJsAttr + '\')" class="px-2.5 py-1 rounded-lg border border-slate-200 text-slate-600 hover:text-emerald-700 hover:bg-emerald-50 flex items-center gap-1.5 transition-all text-[11px] font-bold cursor-pointer" title="Share Machine"><i class="fa-solid fa-share-nodes text-emerald-600"></i><span>Share</span></button>' +
            '</div>' +
          '</div>' +
        '</div>';
      frag.appendChild(card);
    });
    grid.appendChild(frag);
  };

  window.syncLiveSearch = function(val) {
    liveState.search = (val || "").trim().toLowerCase();
    const s1 = document.getElementById("heroSearchInput");
    const s2 = document.getElementById("sidebarSearchInput");
    const s3 = document.getElementById("drawerSearchInput");
    if (s1 && s1.value !== val) s1.value = val;
    if (s2 && s2.value !== val) s2.value = val;
    if (s3 && s3.value !== val) s3.value = val;
    applyCatalogFilters();
  };

  window.setLiveCategory = function(cat) {
    liveState.category = cat || "All Categories";
    const c1 = document.getElementById("heroCategorySelect");
    const c2 = document.getElementById("mobileCategorySelect");
    if (c1 && c1.value !== cat) c1.value = cat;
    if (c2 && c2.value !== cat) c2.value = cat;
    applyCatalogFilters();
  };

  window.setLiveCountry = function(c) {
    liveState.country = c || "All Countries";
    const c1 = document.getElementById("heroCountrySelect");
    const c2 = document.getElementById("mobileCountrySelect");
    if (c1 && c1.value !== c) c1.value = c;
    if (c2 && c2.value !== c) c2.value = c;
    applyCatalogFilters();
  };

  window.setLiveCity = function(ct) {
    liveState.city = ct || "All Cities";
    const ctSelect = document.getElementById("sidebarCitySelect");
    if (ctSelect && ctSelect.value !== liveState.city) ctSelect.value = liveState.city;
    applyCatalogFilters();
  };

  window.setLiveBrand = function(brand) {
    liveState.brand = brand || "All Brands";
    applyCatalogFilters();
  };

  window.setLiveYear = function(year) {
    liveState.year = year || "all";
    const y1 = document.getElementById("sidebarYearSelect");
    if (y1 && y1.value !== year) y1.value = year;
    applyCatalogFilters();
  };

  window.setLiveSort = function(sort) {
    liveState.sort = sort || "featured";
    const s1 = document.getElementById("desktopSortSelect");
    const s2 = document.getElementById("mobileSortSelect");
    if (s1 && s1.value !== sort) s1.value = sort;
    if (s2 && s2.value !== sort) s2.value = sort;
    applyCatalogFilters();
  };

  window.resetAllFilters = function() {
    liveState.search = "";
    liveState.category = "All Categories";
    liveState.country = "All Countries";
    liveState.city = "All Cities";
    liveState.brand = "All Brands";
    liveState.year = "all";
    liveState.sort = "featured";

    const s1 = document.getElementById("heroSearchInput"); if (s1) s1.value = "";
    const s2 = document.getElementById("sidebarSearchInput"); if (s2) s2.value = "";
    const s3 = document.getElementById("drawerSearchInput"); if (s3) s3.value = "";

    const c1 = document.getElementById("heroCategorySelect"); if (c1) c1.value = "All Categories";
    const c2 = document.getElementById("mobileCategorySelect"); if (c2) c2.value = "All Categories";

    const co1 = document.getElementById("heroCountrySelect"); if (co1) co1.value = "All Countries";
    const co2 = document.getElementById("mobileCountrySelect"); if (co2) co2.value = "All Countries";

    const y1 = document.getElementById("sidebarYearSelect"); if (y1) y1.value = "all";
    const ctSelect = document.getElementById("sidebarCitySelect"); if (ctSelect) ctSelect.value = "All Cities";

    const sDesk = document.getElementById("desktopSortSelect"); if (sDesk) sDesk.value = "featured";
    const sMob = document.getElementById("mobileSortSelect"); if (sMob) sMob.value = "featured";

    applyCatalogFilters();
  };

  window.submitHeroSearch = function(ev) {
    if (ev && ev.preventDefault) ev.preventDefault();
    const qInput = document.getElementById("heroSearchInput");
    const cSelect = document.getElementById("heroCategorySelect");
    const coSelect = document.getElementById("heroCountrySelect");
    const q = qInput ? qInput.value.trim() : "";
    if (q) {
      window.location.href = "/?search=" + encodeURIComponent(q);
      return false;
    }
    if (cSelect && cSelect.value && cSelect.value !== "/category") {
      window.location.href = cSelect.value;
      return false;
    }
    if (coSelect && coSelect.value && coSelect.value !== "/") {
      window.location.href = coSelect.value;
      return false;
    }
    window.location.href = "/category";
    return false;
  };

  window.scrollToCatalog = function() {
    const el = document.getElementById("catalog");
    if (el) el.scrollIntoView({ behavior: "smooth", block: "start" });
  };

  window.toggleViewAllMachines = function() {
    window.viewAllExpanded = !window.viewAllExpanded;
    if (window.viewAllExpanded && typeof window.ensureExtraCatalogCards === "function") {
      window.ensureExtraCatalogCards();
    }
    applyCatalogFilters();
    const btnText = document.getElementById('viewAllText');
    const btnArrow = document.getElementById('viewAllArrow');
    const totalCount = getCards().length + (Array.isArray(window.JMH_EXTRA_CARDS) ? window.JMH_EXTRA_CARDS.length : 0);
    if (btnText) {
      btnText.innerText = window.viewAllExpanded ? "Show Less (Show 10 Machines Only)" : "View All Machines (" + totalCount + " Available - Load More)";
    }
    if (btnArrow) {
      if (window.viewAllExpanded) {
        btnArrow.classList.remove('fa-chevron-down');
        btnArrow.classList.add('fa-chevron-up');
      } else {
        btnArrow.classList.remove('fa-chevron-up');
        btnArrow.classList.add('fa-chevron-down');
      }
    }
  };

  window.applyCatalogFilters = function() {
    // Determine if any active filter is applied before inspecting DOM cards
    const hasActive = (
      liveState.search !== "" ||
      (liveState.category !== "All Categories" && liveState.category !== "") ||
      (liveState.country !== "All Countries" && liveState.country !== "") ||
      (liveState.city !== "All Cities" && liveState.city !== "") ||
      (liveState.brand !== "All Brands" && liveState.brand !== "") ||
      (liveState.year !== "all" && liveState.year !== "")
    );

    if ((hasActive || window.viewAllExpanded || liveState.sort !== "featured") && typeof window.ensureExtraCatalogCards === "function") {
      window.ensureExtraCatalogCards();
    }

    const cards = getCards();
    if (!cards.length) return;

    let visibleCount = 0;
    const totalCount = cards.length + (Array.isArray(window.JMH_EXTRA_CARDS) ? window.JMH_EXTRA_CARDS.length : 0);

    cards.forEach((card, idx) => {
      let match = true;

      // 1. Keyword search
      if (liveState.search) {
        const text = (card.dataset.search || "").toLowerCase();
        if (!text.includes(liveState.search)) match = false;
      }

      // 2. Category
      if (match && liveState.category && liveState.category !== "All Categories") {
        const cat = (card.dataset.category || "").toLowerCase();
        if (cat !== liveState.category.toLowerCase()) match = false;
      }

      // 3. Country
      if (match && liveState.country && liveState.country !== "All Countries") {
        const c = (card.dataset.country || "").toLowerCase();
        if (c !== liveState.country.toLowerCase()) match = false;
      }

      // 4. City
      if (match && liveState.city && liveState.city !== "All Cities") {
        const ct = (card.dataset.city || "").toLowerCase();
        if (ct !== liveState.city.toLowerCase()) match = false;
      }

      // 5. Brand
      if (match && liveState.brand && liveState.brand !== "All Brands") {
        const b = (card.dataset.brand || "").toLowerCase();
        if (!b.includes(liveState.brand.toLowerCase())) match = false;
      }

      // 6. Year Range
      if (match && liveState.year && liveState.year !== "all") {
        const y = parseInt(card.dataset.year || 0, 10);
        if (liveState.year === "2010plus" && y < 2010) match = false;
        else if (liveState.year === "2000to2009" && (y < 2000 || y > 2009)) match = false;
        else if (liveState.year === "1990to1999" && (y < 1990 || y > 1999)) match = false;
        else if (liveState.year === "pre1990" && y >= 1990) match = false;
      }

      if (match) {
        if (!hasActive && !window.viewAllExpanded && idx >= 10) {
          card.classList.add("hidden");
          card.style.display = "";
        } else {
          card.classList.remove("hidden");
          card.style.display = "";
          visibleCount++;
        }
      } else {
        card.classList.add("hidden");
        card.style.display = "none";
      }
    });

    // Toggle View All container
    const viewAllCont = document.getElementById("viewAllContainer");
    if (viewAllCont) {
      if (hasActive || window.viewAllExpanded) {
        viewAllCont.classList.add("hidden");
      } else {
        viewAllCont.classList.remove("hidden");
      }
    }

    // Sort visible cards inside container
    const grid = document.getElementById("catalogMachinesGrid");
    if (grid) {
      const sorted = cards.slice().sort((a, b) => {
        if (liveState.sort === "yearNew") {
          return parseInt(b.dataset.year || 0, 10) - parseInt(a.dataset.year || 0, 10);
        }
        return parseInt(a.dataset.index || 0, 10) - parseInt(b.dataset.index || 0, 10);
      });
      sorted.forEach(c => grid.appendChild(c));
    }

    // Update Counters
    const headerBadge = document.getElementById("catalogCountBadge");
    if (headerBadge) {
      headerBadge.textContent = "Showing " + visibleCount + " of " + totalCount + " Available Now";
    }

    const sideBadge = document.getElementById("sidebarCountBadge");
    if (sideBadge) sideBadge.textContent = visibleCount;

    const mobBadge = document.getElementById("mobileCountBadge");
    if (mobBadge) mobBadge.textContent = visibleCount + " Units";

    const drawSpan = document.getElementById("drawerCountSpan");
    if (drawSpan) drawSpan.textContent = visibleCount;

    // Show / Hide No Results
    const noRes = document.getElementById("catalogNoResults");
    if (noRes) {
      if (visibleCount === 0) noRes.classList.remove("hidden");
      else noRes.classList.add("hidden");
    }

    // Update Active Filter Badges & Reset Button
    const resetBtn = document.getElementById("sidebarResetBtn");
    if (resetBtn) {
      if (hasActive) resetBtn.classList.remove("hidden");
      else resetBtn.classList.add("hidden");
    }

    const mobDot = document.getElementById("mobileFilterDot");
    if (mobDot) {
      if (hasActive) mobDot.classList.remove("hidden");
      else mobDot.classList.add("hidden");
    }

    // Update Sidebar Active Chips Container
    const chipsCont = document.getElementById("activeFilterChipsContainer");
    if (chipsCont) {
      chipsCont.innerHTML = "";
      if (hasActive) {
        chipsCont.classList.remove("hidden");
        if (liveState.country !== "All Countries") {
          chipsCont.appendChild(createChip(liveState.country, () => setLiveCountry("All Countries")));
        }
        if (liveState.category !== "All Categories") {
          chipsCont.appendChild(createChip(liveState.category, () => setLiveCategory("All Categories")));
        }
        if (liveState.city !== "All Cities") {
          chipsCont.appendChild(createChip(liveState.city, () => setLiveCity("All Cities")));
        }
        if (liveState.brand !== "All Brands") {
          chipsCont.appendChild(createChip(liveState.brand, () => setLiveBrand("All Brands")));
        }
        if (liveState.year !== "all") {
          chipsCont.appendChild(createChip("Year: " + liveState.year, () => setLiveYear("all")));
        }
        if (liveState.search !== "") {
          chipsCont.appendChild(createChip('"' + liveState.search + '"', () => syncLiveSearch("")));
        }
      } else {
        chipsCont.classList.add("hidden");
      }
    }

    // Update Mobile Active Tags Bar
    const mobTagsBar = document.getElementById("mobileActiveTagsBar");
    const mobTagsList = document.getElementById("mobileActiveTagsList");
    if (mobTagsBar && mobTagsList) {
      mobTagsList.innerHTML = "";
      if (hasActive) {
        mobTagsBar.classList.remove("hidden");
        if (liveState.country !== "All Countries") {
          mobTagsList.appendChild(createChip(liveState.country, () => setLiveCountry("All Countries")));
        }
        if (liveState.category !== "All Categories") {
          mobTagsList.appendChild(createChip(liveState.category, () => setLiveCategory("All Categories")));
        }
        if (liveState.city !== "All Cities") {
          mobTagsList.appendChild(createChip(liveState.city, () => setLiveCity("All Cities")));
        }
        if (liveState.brand !== "All Brands") {
          mobTagsList.appendChild(createChip(liveState.brand, () => setLiveBrand("All Brands")));
        }
        if (liveState.search !== "") {
          mobTagsList.appendChild(createChip('"' + liveState.search + '"', () => syncLiveSearch("")));
        }
      } else {
        mobTagsBar.classList.add("hidden");
      }
    }

    // Highlight active buttons in UI
    highlightActiveButtons();
  };

  function createChip(text, onRemove) {
    const btn = document.createElement("button");
    btn.type = "button";
    btn.className = "inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-blue-50 text-blue-900 text-[10px] font-bold hover:bg-rose-100 hover:text-rose-700 border border-blue-200 cursor-pointer shadow-2xs";
    btn.innerHTML = '<span>' + escapeHtml(text) + '</span> <i class="fa-solid fa-xmark text-[9px]"></i>';
    btn.onclick = onRemove;
    return btn;
  }

  function highlightActiveButtons() {
    // Country buttons
    document.querySelectorAll(".live-country-btn, .drawer-country-btn").forEach(btn => {
      const c = btn.dataset.country || "";
      const isActive = (c.toLowerCase() === liveState.country.toLowerCase());
      if (isActive) {
        btn.classList.add("bg-[#071626]", "text-white", "font-black");
        btn.classList.remove("bg-slate-50", "border-slate-200", "text-slate-700");
      } else {
        btn.classList.remove("bg-[#071626]", "text-white", "font-black");
        btn.classList.add("bg-slate-50", "border-slate-200", "text-slate-700");
      }
    });

    // Category buttons
    document.querySelectorAll(".live-cat-btn, .drawer-cat-btn, .drawer-category-btn").forEach(btn => {
      const cat = btn.dataset.category || "";
      const isActive = (cat.toLowerCase() === liveState.category.toLowerCase());
      if (isActive) {
        btn.classList.add("bg-[#071626]", "text-white", "font-black");
        btn.classList.remove("bg-slate-50", "border-slate-200", "text-slate-700");
      } else {
        btn.classList.remove("bg-[#071626]", "text-white", "font-black");
        btn.classList.add("bg-slate-50", "border-slate-200", "text-slate-700");
      }
    });

    // Brand buttons
    document.querySelectorAll(".live-brand-btn, .drawer-brand-btn").forEach(btn => {
      const b = btn.dataset.brand || "";
      const isActive = (b.toLowerCase() === liveState.brand.toLowerCase());
      if (isActive) {
        btn.classList.add("bg-[#071626]", "text-white", "font-black");
        btn.classList.remove("bg-slate-50", "border-slate-200", "text-slate-700");
      } else {
        btn.classList.remove("bg-[#071626]", "text-white", "font-black");
        btn.classList.add("bg-slate-50", "border-slate-200", "text-slate-700");
      }
    });

    // Year buttons
    document.querySelectorAll(".drawer-year-btn").forEach(btn => {
      const yr = btn.dataset.year || "";
      const isActive = (yr === liveState.year);
      if (isActive) {
        btn.classList.add("bg-slate-900", "text-white", "font-black");
        btn.classList.remove("bg-slate-50", "border-slate-200", "text-slate-700");
      } else {
        btn.classList.remove("bg-slate-900", "text-white", "font-black");
        btn.classList.add("bg-slate-50", "border-slate-200", "text-slate-700");
      }
    });

    // City buttons & Quick Tabs
    document.querySelectorAll(".sidebar-city-btn, .drawer-city-btn").forEach(btn => {
      const ct = btn.dataset.city || "";
      const isActive = (ct.toLowerCase() === liveState.city.toLowerCase());
      if (isActive) {
        btn.classList.add("bg-[#071626]", "text-white", "font-bold", "shadow-xs");
        btn.classList.remove("bg-slate-50", "text-slate-700");
      } else {
        btn.classList.remove("bg-[#071626]", "text-white", "font-bold", "shadow-xs");
        btn.classList.add("bg-slate-50", "text-slate-700");
      }
    });

    document.querySelectorAll(".quick-city-tab").forEach(tab => {
      const ct = tab.dataset.city || "";
      const isActive = (ct.toLowerCase() === liveState.city.toLowerCase());
      if (isActive) {
        tab.classList.add("bg-[#071626]", "text-white", "border-[#071626]", "shadow-xs", "ring-1", "ring-amber-400");
        tab.classList.remove("bg-slate-50", "text-slate-700", "border-slate-200");
      } else {
        tab.classList.remove("bg-[#071626]", "text-white", "border-[#071626]", "shadow-xs", "ring-1", "ring-amber-400");
        tab.classList.add("bg-slate-50", "text-slate-700", "border-slate-200");
      }
    });
  }

  function escapeHtml(str) {
    return String(str).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
  }

  // Initialize on page load
  document.addEventListener("DOMContentLoaded", function() {
    applyCatalogFilters();
  });
})();
</script>

<?php 
$showHomeHolidayBannerModal = (
  function_exists('isHolidayFreeUploadOfferActive')
  && isHolidayFreeUploadOfferActive()
  && !(function_exists('isLoggedIn') && isLoggedIn())
);
if ($showHomeHolidayBannerModal):
  $holidayBannerVer = @filemtime(__DIR__ . '/assets/images/holiday-offer-desktop.jpg') ?: time();
?>
<!-- HOMEPAGE ONLY: RESPONSIVE CHRISTMAS & NEW YEAR PROMOTIONAL BANNER POPUP -->
<div id="homeHolidayImageModal" class="fixed inset-0 z-[55] hidden flex items-center justify-center p-3 sm:p-5 overflow-y-auto" role="dialog" aria-modal="true" aria-label="Christmas and New Year 3 Months Free Offer">
  <div class="fixed inset-0 bg-slate-950/75 backdrop-blur-xs" onclick="closeHomeHolidayBannerModal(true)"></div>
  <div class="relative z-10 inline-block my-auto rounded-2xl sm:rounded-3xl overflow-hidden shadow-2xl border-2 border-joule-yellow bg-slate-900">
    <button
      type="button"
      onclick="event.stopPropagation(); closeHomeHolidayBannerModal(true);"
      aria-label="Close promotional popup"
      title="Close"
      class="absolute top-2 right-2 sm:top-3 sm:right-3 z-20 w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-slate-950/90 hover:bg-rose-600 text-white border-2 border-white shadow-xl flex items-center justify-center cursor-pointer transition-colors text-base font-black leading-none"
    >
      ✕
    </button>
    <a
      href="/register.php?role=seller"
      rel="nofollow"
      data-bypass-offer-gate="1"
      onclick="return handleHomeHolidayBannerClick(event)"
      class="block cursor-pointer focus:outline-none group"
      aria-label="Start Listing For Free - Christmas and New Year 3 Months Free Offer"
    >
      <picture>
        <source media="(min-width: 768px)" srcset="/assets/images/holiday-offer-desktop.jpg?v=<?php echo $holidayBannerVer; ?>">
        <img
          src="/assets/images/holiday-offer-mobile.jpg?v=<?php echo $holidayBannerVer; ?>"
          alt="Joule Machine Hub Christmas and New Year Special Offer - 3 Months Free Product Listing and Upload - Start Listing For Free"
          width="768"
          height="1024"
          decoding="async"
          class="block w-auto h-auto max-w-[92vw] sm:max-w-[420px] md:max-w-[760px] max-h-[84vh] transition-transform duration-300 group-hover:scale-[1.01]"
        >
      </picture>
    </a>
  </div>
</div>
<?php endif; ?>

<?php 
unset($machine);
$hasMobileFilterDrawer = true;
require_once __DIR__ . '/includes/footer.php'; 
?>
