<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/membership.php';
require_once __DIR__ . '/data/machines.php';
require_once __DIR__ . '/data/articles.php';
require_once __DIR__ . '/includes/machine_template.php';

// Unique live catalog entries (matches product-sitemap.xml 1:1)
$uniqueMachines = getJmhUniqueLiveMachines();
$uniqueMachines = array_values(array_filter($uniqueMachines, fn($m) => empty($m['noindex']) && empty($m['duplicate_of'])));

// Categories from $categoryMap (all 13 category URLs + /category hub = 14)
$allCategories = [];
if (!empty($categoryMap) && is_array($categoryMap)) {
    foreach ($categoryMap as $slug => $cm) {
        $cName = (string)($cm['name'] ?? $slug);
        $cnt = count(array_filter($uniqueMachines, fn($m) => strtolower(trim($m['category'] ?? '')) === strtolower(trim($cName))));
        $allCategories[] = [
            'name' => $cName,
            'slug' => $slug,
            'url'  => '/category/' . $slug,
            'count' => $cnt,
            'desc' => (string)($cm['description'] ?? ''),
        ];
    }
}

// Priority Manufacturer Hubs (matches manufacturer-sitemap.xml 1:1)
$priorityMfgs = [
    'komatsu'  => ['name' => 'Komatsu',  'desc' => 'Mechanical Power Presses & Stamping'],
    'amada'    => ['name' => 'Amada',    'desc' => 'Power Presses & Sheet Metal Machinery'],
    'dingli'   => ['name' => 'Dingli',   'desc' => 'Aerial Work Platforms & Scissor Lifts'],
    'haitian'  => ['name' => 'Haitian',  'desc' => 'Plastic Injection Molding Machines'],
    'sakamura' => ['name' => 'Sakamura', 'desc' => 'Multi-Die Cold Forging & Transfer Headers'],
];
foreach ($priorityMfgs as $mSlug => &$mMeta) {
    $mMeta['count'] = getJmhManufacturerLiveCount($mSlug);
    $mMeta['url'] = '/manufacturer/' . $mSlug;
}
unset($mMeta);

// Countries (matches country-sitemap.xml 1:1)
$allCountries = [];
if (!empty($countryHubs) && is_array($countryHubs)) {
    foreach ($countryHubs as $cName => $cHub) {
        $allCountries[] = [
            'name'  => (string)($cHub['name'] ?? $cName),
            'code'  => (string)($cHub['code'] ?? ''),
            'url'   => '/' . ltrim(getCountryUrl((string)($cHub['name'] ?? $cName)), '/'),
            'count' => getJmhCountryLiveCount((string)($cHub['name'] ?? $cName)),
        ];
    }
}

// Cities split into stocked cities vs India buyer dispatch hubs (matches city-sitemap.xml 1:1)
$citiesWithStock = [];
$citiesBuyerHubs = [];
if (!empty($cityHubs) && is_array($cityHubs)) {
    foreach ($cityHubs as $cityKey => $cityMeta) {
        $cName = (string)($cityMeta['name'] ?? $cityKey);
        $cnt = getJmhCityLiveCount($cName);
        $entry = [
            'name'    => $cName,
            'country' => (string)($cityMeta['country'] ?? ''),
            'code'    => (string)($cityMeta['country_code'] ?? ''),
            'url'     => '/' . ltrim(getCityUrl($cName), '/'),
            'count'   => $cnt,
        ];
        if ($cnt > 0) {
            $citiesWithStock[] = $entry;
        } else {
            $citiesBuyerHubs[] = $entry;
        }
    }
}

// Group unique machines by category
$machinesByCategory = [];
foreach ($allCategories as $catRow) {
    $catMachines = array_values(array_filter(
        $uniqueMachines,
        fn($m) => strtolower(trim($m['category'] ?? '')) === strtolower(trim($catRow['name']))
    ));
    if (!empty($catMachines)) {
        $machinesByCategory[$catRow['name']] = [
            'url'   => $catRow['url'],
            'items' => $catMachines,
        ];
    }
}

// Core main pages (matches page-sitemap.xml 1:1)
$corePages = [
    ['name' => 'Home Page', 'url' => '/', 'desc' => 'Search and browse all live industrial machinery listings'],
    ['name' => 'Sell Machinery', 'url' => '/sell-machinery', 'desc' => 'List used industrial machinery — free registration till 1 April 2027'],
    ['name' => 'About & Verification', 'url' => '/about', 'desc' => 'How Joule Machine Hub works, transparency policy & listing rules'],
    ['name' => 'HTML Sitemap', 'url' => '/sitemap.php', 'desc' => 'Complete easy-to-read directory of every page on this website'],
];

$blogList = is_array($articles ?? null) ? $articles : [];

// Exact dynamic totals (matches XML sitemaps 1:1)
$totalCoreUrls     = count($corePages);              // 4
$totalCategoryUrls = 1 + count($allCategories);      // /category + 13 = 14
$totalBlogUrls     = 1 + count($blogList);           // /blog + 5 = 6
$totalMfgUrls      = count($priorityMfgs);           // 5
$totalCountryUrls  = count($allCountries);           // 10
$totalCityUrls     = count($citiesWithStock) + count($citiesBuyerHubs); // 32
$totalProductUrls  = count($uniqueMachines);         // 43
$grandTotalUrls    = $totalCoreUrls + $totalCategoryUrls + $totalBlogUrls + $totalMfgUrls + $totalCountryUrls + $totalCityUrls + $totalProductUrls;

$xmlFeedList = [
    ['href' => '/sitemap.xml',              'label' => 'Master Sitemap Index', 'file' => 'sitemap.xml',              'badge' => '7 Feeds'],
    ['href' => '/page-sitemap.xml',         'label' => 'Main Pages',           'file' => 'page-sitemap.xml',         'badge' => $totalCoreUrls . ' URLs'],
    ['href' => '/category-sitemap.xml',     'label' => 'Categories',           'file' => 'category-sitemap.xml',     'badge' => $totalCategoryUrls . ' URLs'],
    ['href' => '/product-sitemap.xml',      'label' => 'Machinery Listings',   'file' => 'product-sitemap.xml',      'badge' => $totalProductUrls . ' URLs'],
    ['href' => '/country-sitemap.xml',      'label' => 'Countries',            'file' => 'country-sitemap.xml',      'badge' => $totalCountryUrls . ' URLs'],
    ['href' => '/city-sitemap.xml',         'label' => 'Cities',               'file' => 'city-sitemap.xml',         'badge' => $totalCityUrls . ' URLs'],
    ['href' => '/manufacturer-sitemap.xml', 'label' => 'Brands / OEMs',        'file' => 'manufacturer-sitemap.xml', 'badge' => $totalMfgUrls . ' URLs'],
    ['href' => '/blog-sitemap.xml',         'label' => 'Blog & Guides',        'file' => 'blog-sitemap.xml',         'badge' => $totalBlogUrls . ' URLs'],
];

// SEO Settings
$canonicalBase = 'https://joulemachinehub.com';
$canonicalUrl = $canonicalBase . '/sitemap.php';
$pageTitle = 'Complete Website Directory & Sitemap | Joule Machine Hub';
$pageDesc = 'Browse every page on Joule Machine Hub: main pages, machinery categories, countries, cities, brands, buying guides, and all live machine listings.';
$pageRobots = 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';

$sitemapLastModIso = date('c', (int)max(@filemtime(__FILE__), @filemtime(__DIR__ . '/data/machines.php')) ?: time());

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
        'mainEntity' => ['@id' => $canonicalUrl . '#directory'],
    ],
    [
        '@type' => 'ItemList',
        '@id' => $canonicalUrl . '#directory',
        'name' => 'Joule Machine Hub Complete Directory',
        'numberOfItems' => 8,
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home Page', 'url' => $canonicalBase . '/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Sell Machinery', 'url' => $canonicalBase . '/sell-machinery'],
            ['@type' => 'ListItem', 'position' => 3, 'name' => 'About & Verification', 'url' => $canonicalBase . '/about'],
            ['@type' => 'ListItem', 'position' => 4, 'name' => 'Machinery Categories', 'url' => $canonicalBase . '/category'],
            ['@type' => 'ListItem', 'position' => 5, 'name' => 'Buying Guides & Blog', 'url' => $canonicalBase . '/blog'],
            ['@type' => 'ListItem', 'position' => 6, 'name' => 'Japan Machinery Hub', 'url' => $canonicalBase . '/country/japan'],
            ['@type' => 'ListItem', 'position' => 7, 'name' => 'India Machinery Hub', 'url' => $canonicalBase . '/country/india'],
            ['@type' => 'ListItem', 'position' => 8, 'name' => 'Master XML Sitemap', 'url' => $canonicalBase . '/sitemap.xml'],
        ],
    ],
    [
        '@type' => 'BreadcrumbList',
        '@id' => $canonicalUrl . '#breadcrumb',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $canonicalBase . '/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'HTML Sitemap', 'item' => $canonicalUrl],
        ],
    ],
];

$jsonLd = [
    '@context' => 'https://schema.org',
    '@graph' => $sitemapGraphNodes,
];

require_once __DIR__ . '/includes/header.php';
?>

<main class="max-w-7xl mx-auto px-4 py-8 sm:py-10 flex-1 w-full space-y-8">

  <!-- HEADER & QUICK SEARCH -->
  <section class="bg-white rounded-2xl border-2 border-slate-200 p-5 sm:p-7 shadow-sm space-y-5">
    <nav class="flex items-center gap-2 text-xs text-slate-500 font-semibold" aria-label="Breadcrumb">
      <a href="/" class="hover:text-joule-brightblue flex items-center gap-1">
        <i class="fa-solid fa-house"></i>
        <span>Home</span>
      </a>
      <span>/</span>
      <span class="text-slate-900 font-bold">HTML Sitemap</span>
    </nav>

    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
      <div class="space-y-1.5 flex-1 min-w-0">
        <h1 class="text-2xl sm:text-3xl font-black text-slate-950 flex items-center gap-3">
          <span class="w-10 h-10 shrink-0 rounded-xl bg-joule-blue text-joule-yellow flex items-center justify-center text-lg">
            <i class="fa-solid fa-sitemap"></i>
          </span>
          <span>Website Sitemap &amp; All URLs</span>
        </h1>
        <p class="text-xs sm:text-sm text-slate-600 max-w-2xl leading-relaxed">
          An easy-to-read map of every public page on <strong>Joule Machine Hub</strong> &mdash; <strong><?php echo $grandTotalUrls; ?> URLs</strong> matching our XML sitemaps 1-to-1.
        </p>
      </div>

      <!-- Instant Search Filter -->
      <div class="w-full min-w-0 shrink-0" style="max-width: 340px;">
        <label for="sitemapSearchInput" class="sr-only">Filter pages in sitemap</label>
        <div class="flex items-center bg-slate-50 border-2 border-slate-200 focus-within:border-joule-brightblue focus-within:bg-white rounded-xl px-3.5 h-11 w-full">
          <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs mr-2.5 shrink-0"></i>
          <input
            type="search"
            id="sitemapSearchInput"
            placeholder="Search city, brand, machine..."
            oninput="filterSitemapItems(this.value)"
            class="w-full min-w-0 bg-transparent text-xs font-semibold text-slate-900 placeholder-slate-400 focus:outline-none"
          >
        </div>
        <div id="sitemapSearchCount" class="hidden text-[11px] font-bold text-joule-brightblue mt-1.5"></div>
      </div>
    </div>

    <!-- Easy Section Jump Bar (Exact Counts) -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-2 border-t border-slate-100">
      <a href="#sec-main-pages" class="bg-slate-50 hover:bg-blue-50 border border-slate-200 hover:border-joule-brightblue rounded-xl px-3 py-2 text-center transition-colors">
        <span class="block text-sm font-black text-joule-blue"><?php echo $totalCoreUrls; ?></span>
        <span class="block text-[10px] font-bold text-slate-600">Main Pages</span>
      </a>
      <a href="#sec-categories" class="bg-slate-50 hover:bg-blue-50 border border-slate-200 hover:border-joule-brightblue rounded-xl px-3 py-2 text-center transition-colors">
        <span class="block text-sm font-black text-joule-blue"><?php echo $totalCategoryUrls; ?></span>
        <span class="block text-[10px] font-bold text-slate-600">Categories</span>
      </a>
      <a href="#sec-guides" class="bg-slate-50 hover:bg-blue-50 border border-slate-200 hover:border-joule-brightblue rounded-xl px-3 py-2 text-center transition-colors">
        <span class="block text-sm font-black text-joule-blue"><?php echo $totalBlogUrls; ?></span>
        <span class="block text-[10px] font-bold text-slate-600">Guides</span>
      </a>
      <a href="#sec-brands" class="bg-slate-50 hover:bg-blue-50 border border-slate-200 hover:border-joule-brightblue rounded-xl px-3 py-2 text-center transition-colors">
        <span class="block text-sm font-black text-joule-blue"><?php echo $totalMfgUrls; ?></span>
        <span class="block text-[10px] font-bold text-slate-600">Brands</span>
      </a>
      <a href="#sec-countries" class="bg-slate-50 hover:bg-blue-50 border border-slate-200 hover:border-joule-brightblue rounded-xl px-3 py-2 text-center transition-colors">
        <span class="block text-sm font-black text-joule-blue"><?php echo $totalCountryUrls; ?></span>
        <span class="block text-[10px] font-bold text-slate-600">Countries</span>
      </a>
      <a href="#sec-cities" class="bg-slate-50 hover:bg-blue-50 border border-slate-200 hover:border-joule-brightblue rounded-xl px-3 py-2 text-center transition-colors">
        <span class="block text-sm font-black text-joule-blue"><?php echo $totalCityUrls; ?></span>
        <span class="block text-[10px] font-bold text-slate-600">Cities</span>
      </a>
      <a href="#sec-machines" class="bg-slate-50 hover:bg-blue-50 border border-slate-200 hover:border-joule-brightblue rounded-xl px-3 py-2 text-center transition-colors">
        <span class="block text-sm font-black text-joule-blue"><?php echo $totalProductUrls; ?></span>
        <span class="block text-[10px] font-bold text-slate-600">Machines</span>
      </a>
      <a href="#sec-xml" class="bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-xl px-3 py-2 text-center transition-colors">
        <span class="block text-sm font-black text-emerald-700"><?php echo $grandTotalUrls; ?></span>
        <span class="block text-[10px] font-bold text-emerald-800">XML Feeds</span>
      </a>
    </div>
  </section>

  <!-- 1. MAIN PAGES -->
  <section id="sec-main-pages" class="sitemap-section bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-sm scroll-mt-28">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
      <h2 class="text-base sm:text-lg font-black text-slate-950 flex items-center gap-2">
        <span class="w-7 h-7 rounded-lg bg-joule-blue text-joule-yellow text-xs font-black flex items-center justify-center shrink-0">1</span>
        <span>Main Website Pages</span>
      </h2>
      <a href="/page-sitemap.xml" class="text-[11px] font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200 px-2.5 py-1 rounded-lg hover:bg-blue-50 hover:text-joule-brightblue">page-sitemap.xml (<?php echo $totalCoreUrls; ?>)</a>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
      <?php foreach ($corePages as $cp): ?>
        <a href="<?php echo htmlspecialchars($cp['url']); ?>" data-sitemap-item="<?php echo htmlspecialchars(strtolower($cp['name'] . ' ' . $cp['url'] . ' ' . $cp['desc'])); ?>" class="p-4 rounded-xl border border-slate-200 hover:border-joule-brightblue hover:bg-blue-50/40 transition-all flex flex-col justify-between gap-2 group h-full">
          <div class="space-y-1">
            <div class="font-black text-sm text-slate-900 group-hover:text-joule-brightblue flex items-center justify-between gap-2">
              <span><?php echo htmlspecialchars($cp['name']); ?></span>
              <i class="fa-solid fa-arrow-right text-[10px] text-slate-300 group-hover:text-joule-brightblue"></i>
            </div>
            <p class="text-[11px] text-slate-600 leading-snug"><?php echo htmlspecialchars($cp['desc']); ?></p>
          </div>
          <span class="text-[10px] font-mono text-slate-400 truncate"><?php echo htmlspecialchars($cp['url']); ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- 2. MACHINERY CATEGORIES -->
  <section id="sec-categories" class="sitemap-section bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-sm scroll-mt-28">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
      <h2 class="text-base sm:text-lg font-black text-slate-950 flex items-center gap-2">
        <span class="w-7 h-7 rounded-lg bg-joule-blue text-joule-yellow text-xs font-black flex items-center justify-center shrink-0">2</span>
        <span>Machinery Categories (All <?php echo $totalCategoryUrls; ?> URLs)</span>
      </h2>
      <a href="/category-sitemap.xml" class="text-[11px] font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200 px-2.5 py-1 rounded-lg hover:bg-blue-50 hover:text-joule-brightblue">category-sitemap.xml (<?php echo $totalCategoryUrls; ?>)</a>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
      <a href="/category" data-sitemap-item="all categories directory /category" class="p-3.5 rounded-xl border-2 border-blue-200 bg-blue-50/40 hover:border-joule-brightblue transition-all flex items-center justify-between gap-3 group">
        <div class="min-w-0">
          <div class="font-black text-xs sm:text-sm text-joule-blue">All Categories Directory</div>
          <div class="text-[10px] font-mono text-slate-500 truncate">/category</div>
        </div>
        <span class="text-[10px] font-bold bg-joule-blue text-joule-yellow px-2 py-0.5 rounded-full shrink-0">Hub</span>
      </a>
      <?php foreach ($allCategories as $cat): ?>
        <a href="<?php echo htmlspecialchars($cat['url']); ?>" data-sitemap-item="<?php echo htmlspecialchars(strtolower($cat['name'] . ' ' . $cat['url'])); ?>" class="p-3.5 rounded-xl border border-slate-200 hover:border-joule-brightblue hover:bg-blue-50/40 transition-all flex items-center justify-between gap-3 group">
          <div class="min-w-0">
            <div class="font-bold text-xs sm:text-sm text-slate-900 group-hover:text-joule-brightblue truncate"><?php echo htmlspecialchars($cat['name']); ?></div>
            <div class="text-[10px] font-mono text-slate-400 truncate"><?php echo htmlspecialchars($cat['url']); ?></div>
          </div>
          <span class="text-[10px] font-bold bg-slate-100 text-slate-700 px-2 py-0.5 rounded-full shrink-0 whitespace-nowrap"><?php echo $cat['count']; ?> <?php echo $cat['count'] === 1 ? 'listing' : 'listings'; ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- 3. BUYING GUIDES & BLOG -->
  <section id="sec-guides" class="sitemap-section bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-sm scroll-mt-28">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
      <h2 class="text-base sm:text-lg font-black text-slate-950 flex items-center gap-2">
        <span class="w-7 h-7 rounded-lg bg-joule-blue text-joule-yellow text-xs font-black flex items-center justify-center shrink-0">3</span>
        <span>Buying Guides &amp; Blog (All <?php echo $totalBlogUrls; ?> URLs)</span>
      </h2>
      <a href="/blog-sitemap.xml" class="text-[11px] font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200 px-2.5 py-1 rounded-lg hover:bg-blue-50 hover:text-joule-brightblue">blog-sitemap.xml (<?php echo $totalBlogUrls; ?>)</a>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
      <a href="/blog" data-sitemap-item="blog buying guides hub /blog" class="p-3.5 rounded-xl border-2 border-emerald-200 bg-emerald-50 hover:border-joule-brightblue transition-all flex flex-col justify-between gap-1.5 group">
        <div class="font-black text-xs sm:text-sm text-emerald-900">All Buying Guides &amp; Blog Hub</div>
        <div class="text-[10px] font-mono text-emerald-800">/blog</div>
      </a>
      <?php foreach ($blogList as $art): $bUrl = '/blog/' . $art['slug']; ?>
        <a href="<?php echo htmlspecialchars($bUrl); ?>" data-sitemap-item="<?php echo htmlspecialchars(strtolower($art['title'] . ' ' . $art['category'] . ' ' . $bUrl)); ?>" class="p-3.5 rounded-xl border border-slate-200 hover:border-joule-brightblue hover:bg-blue-50/40 transition-all flex flex-col justify-between gap-1.5 group">
          <div class="space-y-1">
            <span class="inline-block text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200/70"><?php echo htmlspecialchars($art['category']); ?></span>
            <div class="font-bold text-xs text-slate-900 group-hover:text-joule-brightblue leading-snug"><?php echo htmlspecialchars($art['title']); ?></div>
          </div>
          <div class="text-[10px] font-mono text-slate-400 truncate"><?php echo htmlspecialchars($bUrl); ?></div>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- 4. BRAND / MANUFACTURER PAGES -->
  <section id="sec-brands" class="sitemap-section bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-sm scroll-mt-28">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
      <h2 class="text-base sm:text-lg font-black text-slate-950 flex items-center gap-2">
        <span class="w-7 h-7 rounded-lg bg-joule-blue text-joule-yellow text-xs font-black flex items-center justify-center shrink-0">4</span>
        <span>Brand / Manufacturer Pages (All <?php echo $totalMfgUrls; ?> URLs)</span>
      </h2>
      <a href="/manufacturer-sitemap.xml" class="text-[11px] font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200 px-2.5 py-1 rounded-lg hover:bg-blue-50 hover:text-joule-brightblue">manufacturer-sitemap.xml (<?php echo $totalMfgUrls; ?>)</a>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
      <?php foreach ($priorityMfgs as $mSlug => $mData): ?>
        <a href="<?php echo htmlspecialchars($mData['url']); ?>" data-sitemap-item="<?php echo htmlspecialchars(strtolower($mData['name'] . ' ' . $mData['desc'] . ' ' . $mData['url'])); ?>" class="p-3.5 rounded-xl border border-slate-200 hover:border-joule-brightblue hover:bg-blue-50/40 transition-all flex flex-col justify-between gap-2 group">
          <div>
            <div class="flex items-center justify-between gap-2">
              <span class="font-black text-sm text-slate-900 group-hover:text-joule-brightblue"><?php echo htmlspecialchars($mData['name']); ?></span>
              <span class="text-[10px] font-bold bg-slate-100 text-slate-700 px-1.5 py-0.5 rounded-full shrink-0"><?php echo $mData['count']; ?></span>
            </div>
            <p class="text-[11px] text-slate-500 mt-1 leading-snug"><?php echo htmlspecialchars($mData['desc']); ?></p>
          </div>
          <span class="text-[10px] font-mono text-slate-400 truncate"><?php echo htmlspecialchars($mData['url']); ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- 5. COUNTRY PAGES -->
  <section id="sec-countries" class="sitemap-section bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-sm scroll-mt-28">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
      <h2 class="text-base sm:text-lg font-black text-slate-950 flex items-center gap-2">
        <span class="w-7 h-7 rounded-lg bg-joule-blue text-joule-yellow text-xs font-black flex items-center justify-center shrink-0">5</span>
        <span>Country Pages (All <?php echo $totalCountryUrls; ?> URLs)</span>
      </h2>
      <a href="/country-sitemap.xml" class="text-[11px] font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200 px-2.5 py-1 rounded-lg hover:bg-blue-50 hover:text-joule-brightblue">country-sitemap.xml (<?php echo $totalCountryUrls; ?>)</a>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
      <?php foreach ($allCountries as $co): ?>
        <a href="<?php echo htmlspecialchars($co['url']); ?>" data-sitemap-item="<?php echo htmlspecialchars(strtolower($co['name'] . ' ' . $co['url'])); ?>" class="p-3 rounded-xl border border-slate-200 hover:border-joule-brightblue hover:bg-blue-50/40 transition-all flex items-center justify-between gap-2 group">
          <span class="flex items-center gap-2 min-w-0">
            <?php echo getCountryFlagHtml($co['name'], 'w-5 h-3.5'); ?>
            <span class="min-w-0">
              <span class="font-bold text-xs text-slate-900 group-hover:text-joule-brightblue block truncate"><?php echo htmlspecialchars($co['name']); ?></span>
              <span class="text-[9px] font-mono text-slate-400 block truncate"><?php echo htmlspecialchars($co['url']); ?></span>
            </span>
          </span>
          <span class="text-[10px] font-bold bg-slate-100 text-slate-700 px-1.5 py-0.5 rounded-full shrink-0"><?php echo $co['count']; ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- 6. CITY PAGES (CLEARLY GROUPED) -->
  <section id="sec-cities" class="sitemap-section bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-5 shadow-sm scroll-mt-28">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
      <h2 class="text-base sm:text-lg font-black text-slate-950 flex items-center gap-2">
        <span class="w-7 h-7 rounded-lg bg-joule-blue text-joule-yellow text-xs font-black flex items-center justify-center shrink-0">6</span>
        <span>City Pages (All <?php echo $totalCityUrls; ?> URLs)</span>
      </h2>
      <a href="/city-sitemap.xml" class="text-[11px] font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200 px-2.5 py-1 rounded-lg hover:bg-blue-50 hover:text-joule-brightblue">city-sitemap.xml (<?php echo $totalCityUrls; ?>)</a>
    </div>

    <div class="space-y-3">
      <h3 class="text-xs font-black uppercase tracking-wider text-slate-700">Cities with Listed Machines (<?php echo count($citiesWithStock); ?>)</h3>
      <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-2.5">
        <?php foreach ($citiesWithStock as $ci): ?>
          <a href="<?php echo htmlspecialchars($ci['url']); ?>" data-sitemap-item="<?php echo htmlspecialchars(strtolower($ci['name'] . ' ' . $ci['country'] . ' ' . $ci['url'])); ?>" class="p-3 rounded-xl border border-slate-200 hover:border-joule-brightblue hover:bg-blue-50/40 transition-all flex items-center justify-between gap-2 group">
            <span class="flex items-center gap-2 min-w-0">
              <?php echo getCountryFlagHtml($ci['code'] ?: $ci['country'], 'w-5 h-3.5'); ?>
              <span class="min-w-0">
                <span class="font-bold text-xs text-slate-900 group-hover:text-joule-brightblue block truncate"><?php echo htmlspecialchars($ci['name']); ?>, <?php echo htmlspecialchars($ci['country']); ?></span>
                <span class="text-[9px] font-mono text-slate-400 block truncate"><?php echo htmlspecialchars($ci['url']); ?></span>
              </span>
            </span>
            <span class="text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 px-1.5 py-0.5 rounded-full shrink-0"><?php echo $ci['count']; ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <?php if (!empty($citiesBuyerHubs)): ?>
    <div class="space-y-3 pt-3 border-t border-slate-100">
      <h3 class="text-xs font-black uppercase tracking-wider text-slate-700">India Buyer Hub Cities &mdash; Dispatch from Actual Locations (<?php echo count($citiesBuyerHubs); ?>)</h3>
      <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-2.5">
        <?php foreach ($citiesBuyerHubs as $ci): ?>
          <a href="<?php echo htmlspecialchars($ci['url']); ?>" data-sitemap-item="<?php echo htmlspecialchars(strtolower($ci['name'] . ' ' . $ci['country'] . ' ' . $ci['url'])); ?>" class="p-3 rounded-xl border border-slate-200 hover:border-joule-brightblue hover:bg-blue-50/40 transition-all flex items-center justify-between gap-2 group">
            <span class="flex items-center gap-2 min-w-0">
              <?php echo getCountryFlagHtml($ci['code'] ?: $ci['country'], 'w-5 h-3.5'); ?>
              <span class="min-w-0">
                <span class="font-bold text-xs text-slate-900 group-hover:text-joule-brightblue block truncate"><?php echo htmlspecialchars($ci['name']); ?>, <?php echo htmlspecialchars($ci['country']); ?></span>
                <span class="text-[9px] font-mono text-slate-400 block truncate"><?php echo htmlspecialchars($ci['url']); ?></span>
              </span>
            </span>
            <span class="text-[10px] font-bold bg-slate-100 text-slate-600 px-1.5 py-0.5 rounded-full shrink-0">Hub</span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </section>

  <!-- 7. ALL MACHINERY LISTINGS (GROUPED BY CATEGORY) -->
  <section id="sec-machines" class="space-y-5 scroll-mt-28">
    <div class="bg-white rounded-2xl border-2 border-slate-200 p-5 sm:p-6 flex flex-wrap items-center justify-between gap-3 shadow-sm">
      <div class="space-y-0.5">
        <h2 class="text-base sm:text-xl font-black text-slate-950 flex items-center gap-2">
          <span class="w-7 h-7 rounded-lg bg-joule-blue text-joule-yellow text-xs font-black flex items-center justify-center shrink-0">7</span>
          <span>All Machinery Listings (<?php echo $totalProductUrls; ?> Unique URLs)</span>
        </h2>
        <p class="text-xs text-slate-500">Grouped by category so buyers and site owners can locate any machine page easily. All prices are price on enquiry.</p>
      </div>
      <a href="/product-sitemap.xml" class="text-[11px] font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200 px-2.5 py-1 rounded-lg hover:bg-blue-50 hover:text-joule-brightblue">product-sitemap.xml (<?php echo $totalProductUrls; ?>)</a>
    </div>

    <?php foreach ($machinesByCategory as $catName => $group): ?>
      <div class="sitemap-section bg-white rounded-2xl border border-slate-200 p-5 space-y-3 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2">
          <h3 class="text-sm font-black text-slate-900">
            <a href="<?php echo htmlspecialchars($group['url']); ?>" class="hover:text-joule-brightblue"><?php echo htmlspecialchars($catName); ?></a>
          </h3>
          <span class="text-xs font-bold text-slate-500"><?php echo count($group['items']); ?> <?php echo count($group['items']) === 1 ? 'machine' : 'machines'; ?></span>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2.5">
          <?php foreach ($group['items'] as $m): $mUrl = '/' . ltrim(getMachineUrl($m), '/'); ?>
            <a href="<?php echo htmlspecialchars($mUrl); ?>" data-sitemap-item="<?php echo htmlspecialchars(strtolower(($m['title'] ?? '') . ' ' . ($m['brand'] ?? '') . ' ' . ($m['city'] ?? '') . ' ' . ($m['country'] ?? '') . ' ' . $mUrl)); ?>" class="p-3 rounded-xl border border-slate-200 hover:border-joule-brightblue hover:bg-blue-50/40 transition-all flex items-center gap-3 group min-w-0">
              <?php echo getMachineThumbPictureHtml($m['images'][0], ($m['year'] ?? '') . ' ' . ($m['brand'] ?? '') . ' ' . ($m['model'] ?? ''), 'w-14 h-14 rounded-lg object-cover bg-slate-900 border border-slate-200 shrink-0', 56, 56, 'lazy'); ?>
              <div class="min-w-0 flex-1">
                <div class="font-bold text-xs text-slate-900 group-hover:text-joule-brightblue line-clamp-1"><?php echo htmlspecialchars($m['title'] ?? 'Industrial Machine'); ?></div>
                <div class="text-[11px] text-slate-600 truncate mt-0.5"><?php echo htmlspecialchars(($m['city'] ?? '') . (!empty($m['country']) ? ', ' . $m['country'] : '')); ?> &bull; <?php echo htmlspecialchars((string)($m['year'] ?? '')); ?></div>
                <div class="text-[9px] font-mono text-slate-400 truncate mt-0.5"><?php echo htmlspecialchars($mUrl); ?></div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>

    <p class="text-[11px] text-slate-500 px-1">
      Note: One secondary Chun Zu CBF-35S URL (<code class="font-mono text-slate-700">/product/used-chun-zu-machinery-industry-co-ltd-cbf-35s-used-chun-zu-cbf-35s-cold-bolt</code>) remains live with canonical pointing to <a href="/product/used-chun-zu-cbf-35s-cold-bolt-former-header" class="text-joule-brightblue underline">/product/used-chun-zu-cbf-35s-cold-bolt-former-header</a> and is intentionally excluded from XML sitemaps to prevent Google duplicate-canonical errors.
    </p>
  </section>

  <!-- 8. XML SITEMAPS FOR GOOGLE -->
  <section id="sec-xml" class="bg-white rounded-2xl border-2 border-slate-200 p-5 sm:p-6 space-y-4 shadow-sm scroll-mt-28">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
      <h2 class="text-base sm:text-lg font-black text-slate-950 flex items-center gap-2">
        <span class="w-7 h-7 rounded-lg bg-emerald-600 text-white text-xs font-black flex items-center justify-center shrink-0">8</span>
        <span>XML Sitemaps (For Google Search Console)</span>
      </h2>
      <span class="text-xs font-black text-emerald-700"><?php echo $grandTotalUrls; ?> Total URLs</span>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
      <?php foreach ($xmlFeedList as $xf): ?>
        <a href="<?php echo htmlspecialchars($xf['href']); ?>" class="p-3 rounded-xl border border-slate-200 hover:border-joule-brightblue hover:bg-emerald-50 transition-all flex flex-col gap-1 group">
          <div class="flex items-center justify-between gap-2">
            <span class="font-black text-xs text-slate-900 group-hover:text-joule-brightblue truncate"><?php echo htmlspecialchars($xf['label']); ?></span>
            <span class="text-[10px] font-bold bg-slate-100 text-slate-700 px-1.5 py-0.5 rounded shrink-0"><?php echo htmlspecialchars($xf['badge']); ?></span>
          </div>
          <span class="text-[10px] font-mono text-slate-500 truncate">/<?php echo htmlspecialchars($xf['file']); ?></span>
        </a>
      <?php endforeach; ?>
    </div>
    <div class="pt-2">
      <?php echo renderJmhFreeOfferBanner('/sell-machinery', 'Register Free & List Your Machine', true); ?>
    </div>
  </section>

</main>

<script>
function filterSitemapItems(query) {
  var q = (query || '').trim().toLowerCase();
  var items = document.querySelectorAll('[data-sitemap-item]');
  var shown = 0;
  items.forEach(function(el) {
    var hay = el.getAttribute('data-sitemap-item') || '';
    var match = !q || hay.indexOf(q) !== -1;
    el.classList.toggle('hidden', !match);
    if (match) shown++;
  });
  document.querySelectorAll('.sitemap-section').forEach(function(sec) {
    var secItems = sec.querySelectorAll('[data-sitemap-item]');
    if (!secItems.length) return;
    var anyVisible = Array.prototype.some.call(secItems, function(el) { return !el.classList.contains('hidden'); });
    sec.classList.toggle('hidden', !!q && !anyVisible);
  });
  var countEl = document.getElementById('sitemapSearchCount');
  if (countEl) {
    if (q) {
      countEl.textContent = 'Showing ' + shown + ' matching URLs';
      countEl.classList.remove('hidden');
    } else {
      countEl.classList.add('hidden');
    }
  }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
