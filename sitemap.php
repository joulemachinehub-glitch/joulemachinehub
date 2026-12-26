<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/data/machines.php';
require_once __DIR__ . '/data/articles.php';

$categoriesFromMap = !empty($categoryMap) ? array_values(array_map(fn($c) => $c['name'], $categoryMap)) : [];
$categories = array_values(array_unique(array_filter(array_merge($categoriesFromMap, array_column($machines, 'category')))));

// Page SEO Settings
$canonicalBase = 'https://joulemachinehub.com';
$canonicalUrl = $canonicalBase . '/sitemap.php';
$pageTitle = "Used & New Industrial Machinery Sitemap | Joule Machine Hub";
$pageDesc = "Browse the complete Joule Machine Hub directory of used and new industrial machinery, equipment categories, countries, and industrial city hubs.";
$pageRobots = "index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1";

if (!function_exists('getJmhOrganizationGraphNodes')) {
    require_once __DIR__ . '/includes/machine_template.php';
}
$sitemapLastModIso = date('c', (int)max(@filemtime(__FILE__), @filemtime(__DIR__ . '/data/machines.php')) ?: time());
$sitemapSpotlightMachine = $machines[0] ?? null;
$sitemapReviewBundle = $sitemapSpotlightMachine
    ? buildReviewedMachineProductBundle($sitemapSpotlightMachine, $canonicalBase, $canonicalUrl . '#featured-equipment-reviews')
    : null;

$sitemapGraphNodes = [
    ...getJmhOrganizationGraphNodes($canonicalBase),
    getJmhMarketplaceServiceNode($canonicalBase),
    [
        '@type' => 'CollectionPage',
        '@id' => $canonicalUrl . '#webpage',
        'name' => $pageTitle,
        'description' => $pageDesc,
        'url' => $canonicalUrl,
        'inLanguage' => 'en',
        'dateModified' => $sitemapLastModIso,
        'author' => ['@id' => $canonicalBase . '/#organization'],
        'publisher' => ['@id' => $canonicalBase . '/#organization'],
        'isPartOf' => ['@id' => $canonicalBase . '/#website'],
        'breadcrumb' => ['@id' => $canonicalUrl . '#breadcrumb'],
        'mainEntity' => ['@id' => $canonicalUrl . '#directory']
    ],
    [
        '@type' => 'ItemList',
        '@id' => $canonicalUrl . '#directory',
        'name' => 'Joule Machine Hub Complete Directory Hubs',
        'numberOfItems' => 10,
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home Marketplace', 'url' => $canonicalBase . '/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Machinery Categories Directory', 'url' => $canonicalBase . '/category'],
            ['@type' => 'ListItem', 'position' => 3, 'name' => 'Used Machinery Blog & Guides', 'url' => $canonicalBase . '/blog'],
            ['@type' => 'ListItem', 'position' => 4, 'name' => 'About Joule Machine Hub', 'url' => $canonicalBase . '/about'],
            ['@type' => 'ListItem', 'position' => 5, 'name' => 'Used Machinery in India', 'url' => $canonicalBase . '/country/india'],
            ['@type' => 'ListItem', 'position' => 6, 'name' => 'Used Machinery in Chennai', 'url' => $canonicalBase . '/city/chennai'],
            ['@type' => 'ListItem', 'position' => 7, 'name' => 'Sakamura Forging Machinery', 'url' => $canonicalBase . '/manufacturer/sakamura'],
            ['@type' => 'ListItem', 'position' => 8, 'name' => 'Product XML Sitemap', 'url' => $canonicalBase . '/product-sitemap.xml'],
            ['@type' => 'ListItem', 'position' => 9, 'name' => 'Manufacturer XML Sitemap', 'url' => $canonicalBase . '/manufacturer-sitemap.xml'],
            ['@type' => 'ListItem', 'position' => 10, 'name' => 'Blog & Guides XML Sitemap', 'url' => $canonicalBase . '/blog-sitemap.xml']
        ]
    ],
    [
        '@type' => 'BreadcrumbList',
        '@id' => $canonicalUrl . '#breadcrumb',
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
                'name' => 'Industrial Machinery Sitemap',
                'item' => $canonicalUrl
            ]
        ]
    ]
];

if ($sitemapReviewBundle) {
    $sitemapGraphNodes[] = $sitemapReviewBundle['schema'];
}

$jsonLd = [
    '@context' => 'https://schema.org',
    '@graph' => $sitemapGraphNodes
];

require_once __DIR__ . '/includes/header.php';

// Group machines by category
$machinesByCategory = [];
foreach ($categories as $cat) {
    if ($cat === 'All Categories') continue;
    $machinesByCategory[$cat] = array_filter($machines, fn($m) => $m['category'] === $cat);
}

// Unique brands
$uniqueBrands = [];
foreach ($machines as $m) {
    if (!empty($m['brand'])) {
        $uniqueBrands[$m['brand']] = ($uniqueBrands[$m['brand']] ?? 0) + 1;
    }
}
arsort($uniqueBrands);
?>

<main class="max-w-7xl mx-auto px-4 py-8 sm:py-12 flex-1 w-full space-y-10">

  <!-- 1. Breadcrumbs & Header -->
  <div class="space-y-3 border-b border-slate-200 pb-6">
    <nav class="flex items-center gap-2 text-xs text-slate-500 font-semibold">
      <a href="/" class="hover:text-joule-brightblue flex items-center gap-1">
        <i class="fa-solid fa-house"></i>
        <span>Home</span>
      </a>
      <span>/</span>
      <span class="text-slate-800 font-bold">HTML Sitemap & Directory</span>
    </nav>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl sm:text-3xl font-black text-slate-950 flex items-center gap-3">
          <span class="w-10 h-10 shrink-0 rounded-xl bg-joule-blue text-joule-yellow flex items-center justify-center text-lg">
            <i class="fa-solid fa-sitemap"></i>
          </span>
          <span>HTML Sitemap & Directory</span>
        </h1>
        <p class="text-xs text-slate-600 mt-1">
          Explore all <?php echo count($machines); ?> verified used and new industrial machines across all <?php echo count($categories); ?> core machinery categories.
        </p>
      </div>

      <div class="flex items-center gap-2">
        <a href="/" class="bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs px-4 py-2.5 rounded-xl flex items-center gap-2 shadow-sm transition-all cursor-pointer">
          <i class="fa-solid fa-boxes-stacked"></i>
          <span>Browse &amp; Enquire Machines</span>
        </a>
      </div>
    </div>

    <!-- Quick Jump Stats Strip (Uniform 6-Card Grid) -->
    <?php
      $xmlFeedList = [
        ['href' => '/sitemap.xml',              'label' => 'Master Index',      'file' => 'sitemap.xml',              'badge' => '7 Feeds'],
        ['href' => '/product-sitemap.xml',      'label' => 'Products XML',      'file' => 'product-sitemap.xml',      'badge' => count($machines) . ' URLs'],
        ['href' => '/category-sitemap.xml',     'label' => 'Categories XML',    'file' => 'category-sitemap.xml',     'badge' => (count($categories) + 1) . ' URLs'],
        ['href' => '/city-sitemap.xml',         'label' => 'Cities XML',        'file' => 'city-sitemap.xml',         'badge' => count($cityHubs) . ' URLs'],
        ['href' => '/country-sitemap.xml',      'label' => 'Countries XML',     'file' => 'country-sitemap.xml',      'badge' => count($countryHubs) . ' URLs'],
        ['href' => '/manufacturer-sitemap.xml', 'label' => 'Manufacturers XML', 'file' => 'manufacturer-sitemap.xml', 'badge' => '5 URLs'],
        ['href' => '/blog-sitemap.xml',         'label' => 'Blog & Guides XML', 'file' => 'blog-sitemap.xml',         'badge' => (1 + count($articles ?? [])) . ' URLs'],
        ['href' => '/page-sitemap.xml',         'label' => 'Core Pages XML',    'file' => 'page-sitemap.xml',         'badge' => '3 URLs'],
      ];
    ?>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 pt-2">
      <button type="button" onclick="document.getElementById('catalog-directory')?.scrollIntoView({behavior:'smooth'});" class="w-full text-left bg-white border border-slate-200 hover:border-joule-brightblue rounded-xl px-3 py-2.5 flex items-center justify-between gap-2 transition-all shadow-2xs group cursor-pointer">
        <span class="min-w-0">
          <span class="block text-base font-black text-joule-blue leading-none"><?php echo count($machines); ?></span>
          <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wide mt-1">Machines</span>
        </span>
        <i class="fa-solid fa-boxes-stacked text-sm text-emerald-600 shrink-0"></i>
      </button>
      <a href="/category" class="bg-white border border-slate-200 hover:border-joule-brightblue rounded-xl px-3 py-2.5 flex items-center justify-between gap-2 transition-all shadow-2xs group">
        <span class="min-w-0">
          <span class="block text-base font-black text-joule-blue leading-none"><?php echo count($categories); ?></span>
          <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wide mt-1">Categories</span>
        </span>
        <i class="fa-solid fa-gears text-sm text-joule-brightblue shrink-0"></i>
      </a>
      <button type="button" onclick="document.getElementById('country-hubs')?.scrollIntoView({behavior:'smooth'});" class="w-full text-left bg-white border border-slate-200 hover:border-joule-brightblue rounded-xl px-3 py-2.5 flex items-center justify-between gap-2 transition-all shadow-2xs group cursor-pointer">
        <span class="min-w-0">
          <span class="block text-base font-black text-joule-blue leading-none"><?php echo count($countryHubs); ?></span>
          <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wide mt-1">Countries</span>
        </span>
        <i class="fa-solid fa-earth-americas text-sm text-blue-600 shrink-0"></i>
      </button>
      <button type="button" onclick="document.getElementById('city-hubs')?.scrollIntoView({behavior:'smooth'});" class="w-full text-left bg-white border border-slate-200 hover:border-joule-brightblue rounded-xl px-3 py-2.5 flex items-center justify-between gap-2 transition-all shadow-2xs group cursor-pointer">
        <span class="min-w-0">
          <span class="block text-base font-black text-joule-blue leading-none"><?php echo count($cityHubs); ?></span>
          <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wide mt-1">City Hubs</span>
        </span>
        <i class="fa-solid fa-city text-sm text-indigo-600 shrink-0"></i>
      </button>
      <button type="button" onclick="document.getElementById('manufacturers')?.scrollIntoView({behavior:'smooth'});" class="w-full text-left bg-white border border-slate-200 hover:border-joule-brightblue rounded-xl px-3 py-2.5 flex items-center justify-between gap-2 transition-all shadow-2xs group cursor-pointer">
        <span class="min-w-0">
          <span class="block text-base font-black text-joule-blue leading-none">5</span>
          <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wide mt-1">OEM Hubs</span>
        </span>
        <i class="fa-solid fa-industry text-sm text-amber-500 shrink-0"></i>
      </button>
      <a href="/blog" class="bg-white border border-slate-200 hover:border-joule-brightblue rounded-xl px-3 py-2.5 flex items-center justify-between gap-2 transition-all shadow-2xs group">
        <span class="min-w-0">
          <span class="block text-base font-black text-joule-blue leading-none"><?php echo count($articles ?? []); ?></span>
          <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wide mt-1">Guides</span>
        </span>
        <i class="fa-solid fa-newspaper text-sm text-emerald-600 shrink-0"></i>
      </a>
    </div>
  </div>

  <!-- 2. Main Marketplace Links & Quick Actions Grid (Equal-Height Cards) -->
  <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-stretch">
    
    <!-- Box 1: Core Navigation -->
    <div class="bg-white rounded-2xl border-2 border-slate-200 p-5 shadow-xs min-w-0 flex flex-col justify-between gap-4 h-full">
      <div class="space-y-3">
        <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider flex items-center gap-2 border-b border-slate-100 pb-2">
          <i class="fa-solid fa-compass text-joule-brightblue shrink-0"></i>
          <span>Primary Marketplace Pages</span>
        </h3>
        <ul class="space-y-2.5 text-xs font-semibold text-slate-700">
          <li>
            <a href="/" class="hover:text-joule-brightblue flex items-center justify-between gap-2">
              <span class="min-w-0">Marketplace Home</span>
              <span class="text-[10px] text-slate-400 shrink-0 whitespace-nowrap">Main Portal</span>
            </a>
          </li>
          <li>
            <a href="/" class="hover:text-joule-brightblue flex items-center justify-between gap-2">
              <span class="min-w-0">Browse All Machinery (<?php echo count($machines); ?> Units)</span>
              <span class="text-[10px] bg-blue-100 text-blue-900 font-bold px-1.5 py-0.5 rounded shrink-0 whitespace-nowrap">Catalog</span>
            </a>
          </li>
          <li>
            <a href="/category" class="hover:text-joule-brightblue flex items-center justify-between gap-2">
              <span class="min-w-0">All Categories Hub (<?php echo count($categories); ?> Categories)</span>
              <span class="text-[10px] text-slate-400 shrink-0 whitespace-nowrap">Directory</span>
            </a>
          </li>
          <li>
            <a href="/about" class="hover:text-joule-brightblue flex items-center justify-between gap-2 font-bold text-joule-blue">
              <span class="min-w-0">About Us &amp; Business Model</span>
              <span class="text-[10px] bg-amber-100 text-amber-950 font-bold px-1.5 py-0.5 rounded shrink-0 whitespace-nowrap">Mediator Desk</span>
            </a>
          </li>
          <li>
            <a href="/blog" class="hover:text-joule-brightblue flex items-center justify-between gap-2 font-bold text-joule-blue">
              <span class="min-w-0">Machinery Blog &amp; Engineering Guides</span>
              <span class="text-[10px] bg-amber-100 text-amber-950 font-bold px-1.5 py-0.5 rounded shrink-0 whitespace-nowrap"><?php echo count($articles ?? []); ?> Guides</span>
            </a>
          </li>
          <li>
            <a href="/about" class="hover:text-joule-brightblue flex items-center justify-between gap-2">
              <span class="min-w-0">Buyer &amp; Seller Guide &amp; Terms</span>
              <span class="text-[10px] text-slate-400 shrink-0 whitespace-nowrap">Overview</span>
            </a>
          </li>
        </ul>
      </div>
      <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
        <span>Updated automatically</span>
        <a href="/sitemap.xml" class="font-bold text-joule-brightblue hover:underline">XML Index &rarr;</a>
      </div>
    </div>

    <!-- Box 2: Buyer & Seller Actions -->
    <div class="bg-white rounded-2xl border-2 border-slate-200 p-5 shadow-xs min-w-0 flex flex-col justify-between gap-4 h-full">
      <div class="space-y-3">
        <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider flex items-center gap-2 border-b border-slate-100 pb-2">
          <i class="fa-solid fa-bolt text-amber-500 shrink-0"></i>
          <span>Buyer &amp; Seller Services</span>
        </h3>
        <ul class="space-y-2.5 text-xs font-semibold text-slate-700">
          <li>
            <button type="button" onclick="openPostModal()" class="w-full text-left hover:text-joule-brightblue flex items-center justify-between gap-2 cursor-pointer">
              <span class="min-w-0">Post Machine for Sale (New or Used)</span>
              <span class="text-[10px] bg-amber-100 text-amber-950 font-bold px-1.5 py-0.5 rounded shrink-0 whitespace-nowrap">Free Offer</span>
            </button>
          </li>
          <li>
            <a href="/" class="w-full text-left hover:text-joule-brightblue flex items-center justify-between gap-2 cursor-pointer">
              <span class="min-w-0">Browse &amp; Enquire on Listed Machines</span>
              <span class="text-[10px] bg-emerald-100 text-emerald-950 font-bold px-1.5 py-0.5 rounded shrink-0 whitespace-nowrap">Direct Match</span>
            </a>
          </li>
          <li>
            <a href="/login.php" rel="nofollow" class="hover:text-joule-brightblue flex items-center justify-between gap-2">
              <span class="min-w-0">User / Seller Sign In</span>
              <span class="text-[10px] text-slate-400 shrink-0 whitespace-nowrap">Portal Access</span>
            </a>
          </li>
          <li>
            <a href="/register.php" rel="nofollow" class="hover:text-joule-brightblue flex items-center justify-between gap-2">
              <span class="min-w-0">Register as Verified Buyer / Seller</span>
              <span class="text-[10px] text-slate-400 shrink-0 whitespace-nowrap">Free Account</span>
            </a>
          </li>
        </ul>
      </div>
      <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2 text-[11px] text-slate-500">
        <span>3 Months Free Listing</span>
        <a href="/register.php?role=seller" rel="nofollow" class="font-bold text-emerald-700 hover:underline">Get Started &rarr;</a>
      </div>
    </div>

    <!-- Box 3: Contact & Valuation Desk -->
    <div class="bg-gradient-to-br from-blue-900 to-joule-navy text-white rounded-2xl p-5 shadow-sm border border-blue-800 min-w-0 flex flex-col justify-between gap-4 h-full">
      <div class="space-y-3">
        <h3 class="text-sm font-black text-joule-yellow uppercase tracking-wider flex items-center gap-2 border-b border-blue-800 pb-2">
          <i class="fa-solid fa-phone-volume"></i>
          <span>Direct Machinery Desk</span>
        </h3>
        <div class="space-y-2.5 text-xs text-blue-100">
          <div class="flex items-center gap-2">
            <i class="fa-solid fa-boxes-stacked text-joule-yellow shrink-0"></i>
            <span>Browse Machinery: <a href="/" class="font-bold text-joule-yellow hover:underline ml-1 cursor-pointer">Select &amp; Enquire &rarr;</a></span>
          </div>
          <div class="flex items-center gap-2">
            <i class="fa-solid fa-envelope text-joule-yellow shrink-0"></i>
            <span class="min-w-0 break-words">Email: <a href="mailto:joulemachinehub@gmail.com" class="font-bold text-white hover:underline break-all">joulemachinehub@gmail.com</a></span>
          </div>
          <div class="text-[11px] text-blue-200/80 leading-relaxed pt-2 border-t border-blue-800">
            <strong class="text-white">B2B Mediator Desk:</strong> Connect directly with verified plant-floor owners, inspect builder plates, and arrange inspection worldwide.
          </div>
        </div>
      </div>
      <div class="pt-3 border-t border-blue-800 flex items-center justify-between text-[11px] text-blue-200">
        <span>Global Coverage</span>
        <a href="/country/india" class="font-bold text-joule-yellow hover:underline">India Hub &rarr;</a>
      </div>
    </div>

  </div>

  <!-- 2A. Segregated XML Sitemap Feeds Bar (Equal 4x2 Desktop / 2x4 Mobile Grid) -->
  <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 shadow-xs">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
      <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider flex items-center gap-2">
        <i class="fa-solid fa-code text-joule-brightblue"></i>
        <span>Segregated XML Sitemaps (Search Engine Feeds)</span>
      </h3>
      <span class="text-xs text-slate-500 font-bold">114 Total Indexed URLs Across 7 Feeds</span>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-4 gap-2.5">
      <?php foreach ($xmlFeedList as $xf): ?>
        <a href="<?php echo htmlspecialchars($xf['href']); ?>" class="p-3 rounded-xl border border-slate-200 hover:border-joule-brightblue hover:bg-blue-50/60 transition-all flex flex-col justify-between gap-1.5 group">
          <div class="flex items-center justify-between gap-1.5">
            <span class="font-black text-xs text-slate-900 group-hover:text-joule-brightblue truncate"><?php echo htmlspecialchars($xf['label']); ?></span>
            <span class="text-[10px] font-bold bg-slate-100 text-slate-700 px-1.5 py-0.5 rounded shrink-0"><?php echo htmlspecialchars($xf['badge']); ?></span>
          </div>
          <span class="text-[10px] font-mono text-slate-500 truncate"><?php echo htmlspecialchars($xf['file']); ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- 2B. Technical Machinery Buying Guides & Blog Articles -->
  <?php if (!empty($articles) && is_array($articles)): ?>
  <div id="blog-guides" class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs scroll-mt-36">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
      <h3 class="text-sm sm:text-base font-black text-slate-900 uppercase tracking-wider flex items-center gap-2">
        <i class="fa-solid fa-newspaper text-emerald-600"></i>
        <span>Technical Machinery Buying Guides &amp; Blog (All <?php echo count($articles); ?> Articles)</span>
      </h3>
      <div class="flex flex-wrap items-center gap-2.5">
        <a href="/blog-sitemap.xml" class="text-[11px] font-mono font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 px-2.5 py-1 rounded-lg hover:bg-emerald-100 transition-colors">blog-sitemap.xml</a>
        <a href="/blog" class="text-xs font-black text-joule-brightblue hover:underline">Open Blog Hub &rarr;</a>
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
      <?php foreach ($articles as $artItem): ?>
        <a href="/blog/<?php echo htmlspecialchars($artItem['slug']); ?>" class="p-4 rounded-xl border border-slate-200 hover:border-joule-brightblue hover:bg-blue-50/40 transition-all flex flex-col justify-between gap-2 h-full group">
          <div class="space-y-1.5">
            <div class="flex items-center justify-between gap-2">
              <span class="text-[10px] font-black uppercase text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200/70">
                <?php echo htmlspecialchars($artItem['category']); ?>
              </span>
              <span class="text-[10px] text-slate-400 font-semibold shrink-0">
                <?php echo htmlspecialchars($artItem['read_time']); ?>
              </span>
            </div>
            <div class="font-bold text-xs text-slate-900 group-hover:text-joule-brightblue leading-snug line-clamp-2">
              <?php echo htmlspecialchars($artItem['title']); ?>
            </div>
          </div>
          <div class="text-[10px] font-bold text-joule-brightblue pt-1 border-t border-slate-100 flex items-center justify-between">
            <span>Read Guide</span>
            <i class="fa-solid fa-arrow-right text-[9px]"></i>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <!-- 3. Machinery Categories (All Core Sectors) -->
  <div id="collections" class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs scroll-mt-36">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
      <h3 class="text-base font-black text-slate-900 flex items-center gap-2">
        <i class="fa-solid fa-gears text-joule-brightblue shrink-0"></i>
        <span>Machinery Categories</span>
      </h3>
      <span class="text-xs text-slate-500 font-bold shrink-0"><?php echo count($categories); ?> Core Categories</span>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5">
      <?php foreach ($categories as $cat): 
        if ($cat === 'All Categories') continue;
        $cCount = count(array_filter($machines, fn($m) => $m['category'] === $cat));
        $catMeta = null;
        global $categoryMap;
        foreach ($categoryMap as $cm) {
          if (strtolower($cm['name']) === strtolower($cat)) {
            $catMeta = $cm;
            break;
          }
        }
      ?>
        <a 
          href="<?php echo htmlspecialchars(getCategoryUrl($cat)); ?>"
          class="p-4 rounded-xl border border-slate-200 hover:border-joule-brightblue hover:bg-blue-50/50 flex flex-col justify-between transition-all group shadow-xs h-full"
        >
          <div class="space-y-1">
            <div class="font-black text-xs sm:text-sm text-slate-800 group-hover:text-joule-brightblue flex items-center justify-between gap-2">
              <span class="min-w-0 break-words"><?php echo htmlspecialchars($cat); ?></span>
              <i class="fa-solid fa-arrow-right text-[11px] text-slate-300 group-hover:text-joule-brightblue group-hover:translate-x-1 transition-all shrink-0"></i>
            </div>
            <?php if ($catMeta && !empty($catMeta['description'])): ?>
              <p class="text-[11px] text-slate-500 line-clamp-2 leading-relaxed">
                <?php echo htmlspecialchars($catMeta['description']); ?>
              </p>
            <?php endif; ?>
          </div>
          <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between gap-2">
            <span class="text-[10px] text-slate-400 font-semibold shrink-0">Collection URL</span>
            <span class="text-[11px] bg-slate-100 text-slate-700 font-mono font-bold px-2 py-0.5 rounded-full group-hover:bg-joule-blue group-hover:text-joule-yellow shrink-0 whitespace-nowrap">
              <?php echo $cCount; ?> Available
            </span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- 3B. Priority Manufacturers Directory (Balanced 5-Column Grid) -->
  <div id="manufacturers" class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs scroll-mt-36">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
      <h3 class="text-base font-black text-slate-900 flex items-center gap-2">
        <i class="fa-solid fa-industry text-joule-brightblue shrink-0"></i>
        <span>Priority Manufacturers Directory</span>
      </h3>
      <div class="flex flex-wrap items-center gap-2.5">
        <a href="/manufacturer-sitemap.xml" class="text-[11px] font-mono font-bold bg-amber-50 text-amber-900 border border-amber-200 px-2.5 py-1 rounded-lg hover:bg-amber-100 transition-colors">manufacturer-sitemap.xml</a>
        <span class="text-xs text-slate-500 font-bold shrink-0">5 Global OEM Hubs</span>
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3.5">
      <?php 
        $priorityMfgs = [
          'komatsu' => ['name' => 'Komatsu', 'desc' => 'Mechanical Power Presses & Stamping'],
          'amada' => ['name' => 'Amada', 'desc' => 'Power Presses & Sheet Metal Machinery'],
          'dingli' => ['name' => 'Dingli', 'desc' => 'Aerial Work Platforms & Scissor Lifts'],
          'haitian' => ['name' => 'Haitian', 'desc' => 'Plastic Injection Molding Machines'],
          'sakamura' => ['name' => 'Sakamura', 'desc' => '5-Die Cold Forging & Transfer Headers']
        ];
        foreach ($priorityMfgs as $mSlug => $mData):
      ?>
        <a href="/manufacturer/<?php echo htmlspecialchars($mSlug); ?>" class="p-4 rounded-xl border border-slate-200 hover:border-joule-brightblue hover:bg-blue-50/50 flex flex-col justify-between transition-all group shadow-xs min-w-0 h-full">
          <div>
            <div class="font-black text-xs sm:text-sm text-slate-800 group-hover:text-joule-brightblue flex items-center justify-between gap-2">
              <span class="min-w-0 truncate"><?php echo htmlspecialchars($mData['name']); ?></span>
              <i class="fa-solid fa-arrow-right text-[11px] text-slate-300 group-hover:text-joule-brightblue shrink-0"></i>
            </div>
            <p class="text-[11px] text-slate-500 mt-1 line-clamp-2 leading-snug"><?php echo htmlspecialchars($mData['desc']); ?></p>
          </div>
          <div class="mt-3 pt-2 border-t border-slate-100 text-[10px] text-joule-brightblue font-bold">
            View <?php echo htmlspecialchars($mData['name']); ?> Inventory →
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- 3C. Global Manufacturing Countries Directory (Balanced 2x5 Desktop / 5x2 Mobile) -->
  <div id="country-hubs" class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs scroll-mt-36">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
      <h3 class="text-base font-black text-slate-900 flex items-center gap-2">
        <i class="fa-solid fa-earth-americas text-joule-brightblue shrink-0"></i>
        <span>Manufacturing Country Hubs</span>
      </h3>
      <span class="text-xs text-slate-500 font-bold shrink-0"><?php echo count($countryHubs); ?> Countries</span>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
      <?php foreach ($countryHubs as $cName => $cHub): 
        $cCount = count(array_filter($machines, fn($m) => isset($m['country']) && strtolower(trim($m['country'])) === strtolower(trim($cName))));
      ?>
        <a href="/<?php echo htmlspecialchars(getCountryUrl($cName)); ?>" class="p-3 rounded-xl border border-slate-200 hover:border-joule-brightblue hover:bg-blue-50/50 flex items-center justify-between gap-2 transition-all group shadow-xs h-full">
          <span class="flex items-center gap-2 min-w-0 flex-1">
            <?php echo getCountryFlagHtml($cName, 'w-5 h-3.5'); ?>
            <span class="font-bold text-xs text-slate-800 group-hover:text-joule-brightblue truncate"><?php echo htmlspecialchars($cName); ?></span>
          </span>
          <span class="text-[10px] bg-slate-100 text-slate-700 font-mono font-bold px-2 py-0.5 rounded-full group-hover:bg-joule-blue group-hover:text-joule-yellow shrink-0">
            <?php echo $cCount; ?>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- 3D. Verified Industrial City Sourcing Hubs Directory (Balanced 8x4 Desktop Grid) -->
  <div id="city-hubs" class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs scroll-mt-36">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
      <h3 class="text-base font-black text-slate-900 flex items-center gap-2">
        <i class="fa-solid fa-city text-joule-brightblue shrink-0"></i>
        <span>Industrial City Sourcing Hubs</span>
      </h3>
      <span class="text-xs text-slate-500 font-bold shrink-0"><?php echo count($cityHubs); ?> Industrial Cities</span>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
      <?php foreach ($cityHubs as $cityName => $cityMeta): ?>
        <a href="/<?php echo htmlspecialchars(getCityUrl($cityName)); ?>" class="p-3 rounded-xl border border-slate-200 hover:border-joule-brightblue hover:bg-blue-50/50 flex items-center justify-between gap-2 transition-all group shadow-xs h-full">
          <span class="flex items-center gap-2.5 min-w-0 flex-1">
            <?php echo getCountryFlagHtml($cityMeta['country_code'] ?? 'JP', 'w-5 h-3.5'); ?>
            <span class="min-w-0 flex-1">
              <span class="font-bold text-xs text-slate-900 group-hover:text-joule-brightblue block truncate"><?php echo htmlspecialchars($cityName); ?></span>
              <span class="text-[10px] text-slate-500 block truncate"><?php echo htmlspecialchars($cityMeta['country'] ?? ''); ?></span>
            </span>
          </span>
          <span class="text-[10px] bg-slate-100 text-slate-700 font-mono font-bold px-2 py-0.5 rounded-full group-hover:bg-joule-blue group-hover:text-joule-yellow shrink-0">
            Hub
          </span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- 4. Complete Machinery Listing Directory (All Verified Units Grouped by Category) -->
  <div id="catalog-directory" class="space-y-6 scroll-mt-36">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b-2 border-slate-200 pb-4">
      <div>
        <h2 class="text-xl sm:text-2xl font-black text-slate-950 flex items-center gap-2.5">
          <i class="fa-solid fa-boxes-stacked text-joule-brightblue"></i>
          <span>Complete Machinery Catalog (<?php echo count($machines); ?> Verified Units)</span>
        </h2>
        <p class="text-xs text-slate-500 mt-0.5">
          Click any unit to inspect detailed technical specifications, on-site photos, and direct seller contact details.
        </p>
      </div>
      <span class="text-xs bg-joule-yellow text-slate-950 font-black px-3 py-1 rounded-full border border-amber-300 self-start sm:self-auto">
        Updated Daily
      </span>
    </div>

    <?php foreach ($machinesByCategory as $catName => $catMachines):
      if (empty($catMachines)) continue;
    ?>
      <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2">
          <h3 class="text-base font-black text-slate-900 flex items-center gap-2 min-w-0">
            <span class="w-2.5 h-2.5 shrink-0 rounded-full bg-joule-brightblue"></span>
            <span class="break-words"><?php echo htmlspecialchars($catName); ?></span>
          </h3>
          <span class="text-xs text-slate-500 font-bold shrink-0"><?php echo count($catMachines); ?> Units</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
          <?php foreach ($catMachines as $m): 
            $mUrl = getMachineUrl($m);
          ?>
            <a 
              href="<?php echo htmlspecialchars($mUrl); ?>" 
              class="p-3 rounded-2xl border border-slate-200 hover:border-joule-brightblue hover:bg-blue-50/40 transition-all flex items-center gap-3 group min-w-0 h-full"
            >
              <img 
                src="<?php echo htmlspecialchars($m['images'][0]); ?>" 
                alt="<?php echo htmlspecialchars($m['year'] . ' ' . $m['brand'] . ' ' . $m['model'] . ' ' . $m['category']); ?>" 
                class="w-16 h-16 rounded-xl object-cover bg-slate-900 border border-slate-200 shrink-0 group-hover:scale-105 transition-transform"
                width="64"
                height="64"
                loading="lazy"
                decoding="async"
              >
              <div class="min-w-0 flex-1 text-xs">
                <div class="flex items-center gap-1.5 text-[10px] text-slate-500">
                  <span class="font-bold text-blue-700 truncate"><?php echo htmlspecialchars($m['brand'] ?? 'Industrial'); ?></span>
                  <span class="shrink-0">•</span>
                  <span class="shrink-0"><?php echo htmlspecialchars((string)($m['year'] ?? 'Verified')); ?></span>
                </div>
                <h4 class="font-bold text-slate-900 group-hover:text-joule-brightblue line-clamp-2 min-h-[2rem] leading-snug mt-0.5" title="<?php echo htmlspecialchars($m['title'] ?? ''); ?>">
                  <?php echo htmlspecialchars($m['title'] ?? 'Verified Machinery'); ?>
                </h4>
                <div class="flex items-center justify-between gap-2 mt-1 text-[11px]">
                  <span class="font-black text-emerald-700 min-w-0 truncate">Enquire for Price</span>
                  <span class="text-slate-500 truncate max-w-[45%] shrink-0 text-right"><?php echo htmlspecialchars($m['city'] ?? 'Global Hub'); ?></span>
                </div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <?php if ($sitemapReviewBundle && $sitemapSpotlightMachine): ?>
  <!-- 4B. Verified Equipment & Buyer Reviews Carousel -->
  <?php echo renderVerifiedEquipmentReviewsSection($sitemapSpotlightMachine, $sitemapReviewBundle['reviews'], $sitemapReviewBundle['tpl'], [
      'kicker' => 'Verified Marketplace Equipment Reviews',
      'heading' => 'Plant Engineer &amp; Inspection Reviews'
  ]); ?>
  <?php endif; ?>

  <!-- 5. Popular Brands Directory -->
  <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-xs">
    <h3 class="text-base font-black text-slate-900 flex items-center gap-2 border-b border-slate-100 pb-3">
      <i class="fa-solid fa-award text-amber-500"></i>
      <span>Popular Industrial Brands & Manufacturers</span>
    </h3>
    <div class="flex flex-wrap gap-2">
      <?php foreach ($uniqueBrands as $bName => $bCount): ?>
        <?php
          $brandSlug = '';
          foreach (['komatsu', 'amada', 'dingli', 'haitian', 'sakamura'] as $knownSlug) {
            if (stripos($bName, $knownSlug) !== false) {
              $brandSlug = $knownSlug;
              break;
            }
          }
          if ($brandSlug !== '') {
            $brandUrl = '/manufacturer/' . $brandSlug;
          } else {
            $brandMachine = null;
            foreach ($machines as $bm) {
              if (isset($bm['brand']) && strtolower(trim($bm['brand'])) === strtolower(trim($bName))) {
                $brandMachine = $bm;
                break;
              }
            }
            $brandUrl = $brandMachine ? ('/' . ltrim(getMachineUrl($brandMachine), '/')) : ('/category/' . strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $bName)));
          }
        ?>
        <a 
          href="<?php echo htmlspecialchars($brandUrl); ?>" 
          class="px-3 py-1.5 rounded-xl border border-slate-200 hover:border-joule-brightblue hover:bg-blue-50 text-xs font-semibold text-slate-700 flex items-center gap-1.5 transition-colors"
        >
          <span><?php echo htmlspecialchars($bName); ?></span>
          <span class="text-[10px] text-slate-400 font-mono">(<?php echo $bCount; ?>)</span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
