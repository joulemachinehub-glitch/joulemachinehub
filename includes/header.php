<?php
// 0. Enable HTML Minification (outside scripts/styles/pre/textarea) + Gzip Output Compression
if (!headers_sent() && !ob_get_level()) {
    if (extension_loaded('zlib') && !ini_get('zlib.output_compression')) {
        ob_start('ob_gzhandler');
    } else {
        ob_start();
    }
    ob_start(function (string $html): string {
        $parts = preg_split('/(<(?:script|style|pre|textarea)\b[^>]*>.*?<\/\1>)/is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (is_array($parts)) {
            foreach ($parts as $i => $chunk) {
                if (($i & 1) === 0) {
                    $chunk = preg_replace('/<!--(?!\[if|\s*<!).*?-->/s', '', $chunk);
                    $chunk = preg_replace('/>\s{2,}</', '> <', $chunk);
                    $parts[$i] = $chunk;
                }
            }
            $html = implode('', $parts);
        }
        return $html;
    });
}
// Header component for Joule Machine Hub with Auth Integration & Enhanced Navigation
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../data/machines.php';
require_once __DIR__ . '/faq_accordion.php';

$currentCategory = isset($_GET['category']) ? $_GET['category'] : 'All Categories';
$currentCity = isset($_GET['city']) ? $_GET['city'] : 'All Cities';
$currentSearch = isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '';
$authUser = getCurrentUser();
$logged = isLoggedIn();

// High-Speed LiteSpeed Caching & Header Controls
// Private admin/auth pages stay uncached & non-indexed; public marketplace pages leverage ultra-fast LiteSpeed cache
$isPrivateSection = str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'admin') 
                 || str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'login') 
                 || str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'register') 
                 || str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'verify-otp') 
                 || str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'verify-email') 
                 || str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'forgot-password') 
                 || str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'dashboard')
                 || str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'thank-you')
                 || str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'logout')
                 || str_contains($_SERVER['REQUEST_URI'] ?? '', 'admin')
                 || str_contains($_SERVER['REQUEST_URI'] ?? '', 'login')
                 || str_contains($_SERVER['REQUEST_URI'] ?? '', 'register')
                 || str_contains($_SERVER['REQUEST_URI'] ?? '', 'verify-otp')
                 || str_contains($_SERVER['REQUEST_URI'] ?? '', 'verify-email')
                 || str_contains($_SERVER['REQUEST_URI'] ?? '', 'forgot-password')
                 || str_contains($_SERVER['REQUEST_URI'] ?? '', 'dashboard')
                 || str_contains($_SERVER['REQUEST_URI'] ?? '', 'thank-you')
                 || str_contains($_SERVER['REQUEST_URI'] ?? '', 'logout');

// SEO Defaults (can be customized per page)
$baseHref = $baseHref ?? '/';
$pageTitle = isset($pageTitle) ? $pageTitle : 'Joule Machine Hub | Worldwide Used / New Industrial Machinery Network';
$pageDesc = isset($pageDesc) ? $pageDesc : 'Buy and sell verified used / new industrial machinery worldwide. Haas, Mazak, DMG Mori, Amada, Demag, Kaeser through Joule Machine Hub B2B machinery network.';
$canonicalUrl = isset($canonicalUrl) ? $canonicalUrl : '';
$ogTitle = isset($ogTitle) ? $ogTitle : $pageTitle;
$ogDesc = isset($ogDesc) ? $ogDesc : $pageDesc;
$ogImage = isset($ogImage) ? $ogImage : '/assets/images/logo-v2.png';
$ogType = isset($ogType) ? $ogType : 'website';
$defaultRobots = $isPrivateSection ? 'noindex, follow' : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';
$pageRobots = isset($pageRobots) ? $pageRobots : $defaultRobots;

if (!headers_sent()) {
    if ($isPrivateSection) {
        header("Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0", true);
        header("Pragma: no-cache", true);
        header("X-LiteSpeed-Cache-Control: no-cache", true);
    } else {
        header_remove('Pragma');
        header_remove('Expires');
        header("X-LiteSpeed-Cache-Control: public, max-age=300", true);
        header("X-LiteSpeed-Tag: jmh_marketplace", true);
        header("Cache-Control: public, max-age=300, s-maxage=1800, stale-while-revalidate=60", true);
    }
    header("X-Robots-Tag: " . $pageRobots, true);
    header("Vary: Accept-Encoding", true);
    if (!$isPrivateSection && !empty($canonicalUrl) && !str_contains($pageRobots, 'noindex')) {
        header('Link: <' . $canonicalUrl . '>; rel="canonical"', false);
    }
}

$cssFile = __DIR__ . '/../assets/css/style.css';
$assetVer = file_exists($cssFile) ? filemtime($cssFile) : time();
$logoFile = __DIR__ . '/../assets/images/logo-v2.png';
$logoVer = file_exists($logoFile) ? filemtime($logoFile) : $assetVer;

$activeCurr = getUserDetectedCurrency();
$currFlags = ['INR' => '🇮🇳', 'USD' => '🇺🇸', 'EUR' => '🇪🇺'];
$currSymbols = ['INR' => '₹', 'USD' => '$', 'EUR' => '€'];
$currActiveFlag = $currFlags[$activeCurr] ?? '🇮🇳';
$currActiveSymbol = $currSymbols[$activeCurr] ?? '₹';
?>
<!DOCTYPE html>
<html lang="en" data-detected-currency="<?php echo htmlspecialchars($activeCurr); ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover">
  <meta name="google-site-verification" content="s4yWBUBnQA5wFlplKFSFbehGoD5_SbOx37a3y9p7YyM" />
  <base href="<?php echo htmlspecialchars($baseHref); ?>">

  <!-- Earliest Resource Preloads (Above GTM, JSON-LD, & CSS for immediate Font + LCP Image discovery) -->
  <link rel="preload" as="font" type="font/woff2" crossorigin href="/assets/fonts/plus-jakarta-sans-latin.woff2?v=12">
  <?php
  $curRouteFile = basename($_SERVER['PHP_SELF'] ?? '');
  $isHomeCssRoute = ($curRouteFile === 'index.php');
  $isCleanHomeBannerLcp = false;
  if ($isCleanHomeBannerLcp):
    $hbMobVer = @filemtime(__DIR__ . '/../assets/images/holiday-offer-mobile.webp') ?: ($assetVer ?? time());
    $hbDeskVer = @filemtime(__DIR__ . '/../assets/images/holiday-offer-desktop.webp') ?: ($assetVer ?? time());
  ?>
  <link rel="preload" as="image" type="image/webp" media="(max-width: 767.98px)" fetchpriority="high" href="/assets/images/holiday-offer-mobile.webp?v=<?php echo $hbMobVer; ?>">
  <link rel="preload" as="image" type="image/webp" media="(min-width: 768px)" fetchpriority="high" href="/assets/images/holiday-offer-desktop.webp?v=<?php echo $hbDeskVer; ?>">
  <?php elseif (!empty($lcpPreloadWebp)): ?>
  <link rel="preload" as="image"<?php echo str_contains($lcpPreloadWebp, '.webp') ? ' type="image/webp"' : ''; ?> fetchpriority="high" href="<?php echo htmlspecialchars($lcpPreloadWebp); ?>">
  <?php endif; ?>

  <!-- Google Tag Manager / Google tag (Deferred until first user gesture or post-load for zero LCP blocking) -->
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    (function(){
      var gtmLoaded = false;
      function loadGtm(){
        if (gtmLoaded) return;
        gtmLoaded = true;
        var s = document.createElement('script');
        s.async = true;
        s.src = 'https://www.googletagmanager.com/gtm.js?id=GTM-PBZ69DXR';
        document.head.appendChild(s);
      }
      ['pointerdown','keydown','touchstart','scroll'].forEach(function(ev){
        window.addEventListener(ev, loadGtm, { once: true, passive: true });
      });
      if (document.readyState === 'complete') { setTimeout(loadGtm, 5000); }
      else { window.addEventListener('load', function(){ setTimeout(loadGtm, 5000); }, { once: true }); }
    })();
  </script>
  
<?php
  // SERP-length optimizer: keep titles <= 60 chars and descriptions <= 158 chars on word/sentence boundaries for higher Google CTR (no URL changes)
  $jmhFitTitle = static function (string $t): string {
      $t = trim(preg_replace('/\s+/', ' ', html_entity_decode($t, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
      $len = preg_match_all('/./u', $t);
      if ($len <= 60) return $t;
      // 1. Strip trailing brand suffix first so full keyword title stays intact
      $stripped = trim((string)preg_replace('/\s*\|\s*(?:Joule Machine Hub|Joule Hub(?:\s+[A-Z]{2})?|JM Hub(?:\s+[A-Z]{2})?)\s*$/iu', '', $t));
      if ($stripped !== '' && preg_match_all('/./u', $stripped) <= 60) {
          return $stripped;
      }
      // 2. Keep primary segment before pipe if meaningful; add brand suffix when concise
      if (str_contains($stripped, '|')) {
          $parts = array_map('trim', explode('|', $stripped));
          if (!empty($parts[0]) && preg_match_all('/./u', $parts[0]) >= 20 && preg_match_all('/./u', $parts[0]) <= 60) {
              $cand = $parts[0];
              if (preg_match_all('/./u', $cand) <= 40) {
                  $withBrand = $cand . ' | Joule Machine Hub';
                  if (preg_match_all('/./u', $withBrand) <= 60) return $withBrand;
              }
              return $cand;
          }
          $base = $parts[0];
      } else {
          $base = $stripped !== '' ? $stripped : $t;
      }
      if (preg_match_all('/./u', $base) <= 60) return $base;
      // 3. Word-boundary trim <= 60 chars (remove trailing dangling preposition/conjunction)
      if (preg_match('/^(.{1,60})(?:\s|$)/u', $base, $m)) {
          $cut = rtrim($m[1], " ,;:-–|&/");
          $cut = (string)preg_replace('/\s+(?:for|and|or|in|on|of|to|with|&)$/iu', '', $cut);
          return rtrim($cut, " ,;:-–|&/");
      }
      return $base;
  };
  $jmhFitDesc = static function (string $d): string {
      $d = trim(preg_replace('/\s+/', ' ', html_entity_decode($d, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
      $len = preg_match_all('/./u', $d);
      if ($len <= 158) return $d;
      // Try dropping trailing "on Joule Machine Hub." or "through Joule Machine Hub."
      $tight = trim((string)preg_replace('/\s+(?:on|through|via|at)\s+Joule Machine Hub\.?$/iu', '.', $d));
      if (preg_match_all('/./u', $tight) >= 110 && preg_match_all('/./u', $tight) <= 158) {
          return rtrim($tight, '.') . '.';
      }
      // Prefer ending cleanly at a sentence boundary between 118 and 158 chars
      if (preg_match('/^(.{118,157}\.)\s/u', $d, $sm)) {
          return trim($sm[1]);
      }
      // Word-boundary cut <= 155 chars + period
      $src = (preg_match_all('/./u', $tight) >= 115) ? $tight : $d;
      if (preg_match('/^(.{1,154})(?:\s|$)/u', $src, $wm)) {
          $cut = rtrim($wm[1], " ,;:-–&/");
          $cut = (string)preg_replace('/\s+(?:and|or|for|with|on|in|to|of|the|a|an|&)$/iu', '', $cut);
          return rtrim($cut, " ,;:-–&/.") . '.';
      }
      return $d;
  };
  if (empty($isPrivateSection)) {
      $pageTitle = $jmhFitTitle((string)$pageTitle);
      $pageDesc  = $jmhFitDesc((string)$pageDesc);
      $ogTitle   = $jmhFitTitle((string)$ogTitle);
      $ogDesc    = $jmhFitDesc((string)$ogDesc);
  }
  ?>
  <title><?php echo htmlspecialchars($pageTitle); ?></title>
  <meta name="description" content="<?php echo htmlspecialchars($pageDesc); ?>">
  <?php if (!empty($pageKeywords)): ?>
    <meta name="keywords" content="<?php echo htmlspecialchars($pageKeywords); ?>">
  <?php endif; ?>
  <meta name="author" content="<?php echo htmlspecialchars($pageAuthor ?? 'Joule Machine Hub'); ?>">

  <?php if (!empty($geoPlacename)): ?>
    <meta name="geo.placename" content="<?php echo htmlspecialchars($geoPlacename); ?>">
  <?php endif; ?>
  <?php if (!empty($geoRegion)): ?>
    <meta name="geo.region" content="<?php echo htmlspecialchars($geoRegion); ?>">
  <?php endif; ?>

  <?php if (!empty($canonicalUrl)): ?>
    <link rel="canonical" href="<?php echo htmlspecialchars($canonicalUrl); ?>">
  <?php endif; ?>
  <link rel="sitemap" type="application/xml" title="Sitemap" href="/sitemap.xml">
  
  <!-- OpenGraph Meta Tags for Social & Search Previews -->
  <meta property="og:site_name" content="Joule Machine Hub">
  <meta property="og:locale" content="en_US">
  <meta property="og:title" content="<?php echo htmlspecialchars($ogTitle); ?>">
  <meta property="og:description" content="<?php echo htmlspecialchars($ogDesc); ?>">
  <meta property="og:type" content="<?php echo htmlspecialchars($ogType); ?>">
  <?php if (!empty($canonicalUrl)): ?>
    <meta property="og:url" content="<?php echo htmlspecialchars($canonicalUrl); ?>">
  <?php endif; ?>
  <meta property="og:image" content="<?php echo htmlspecialchars($ogImage); ?>">
  <meta property="og:image:alt" content="<?php echo htmlspecialchars($ogImageAlt ?? $ogTitle); ?>">
  <?php if (!empty($productPrice)): ?>
    <meta property="product:price:amount" content="<?php echo htmlspecialchars($productPrice); ?>">
    <meta property="product:price:currency" content="<?php echo htmlspecialchars($productCurrency ?? 'INR'); ?>">
    <meta property="product:availability" content="instock">
    <meta property="product:condition" content="<?php echo !empty($productCondition) ? htmlspecialchars($productCondition) : 'used'; ?>">
  <?php endif; ?>
  
  <!-- Twitter Card Meta Tags -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:site" content="@JouleMachineHub">
  <meta name="twitter:title" content="<?php echo htmlspecialchars($ogTitle); ?>">
  <meta name="twitter:description" content="<?php echo htmlspecialchars($ogDesc); ?>">
  <meta name="twitter:image" content="<?php echo htmlspecialchars($ogImage); ?>">
  <meta name="twitter:image:alt" content="<?php echo htmlspecialchars($ogImageAlt ?? $ogTitle); ?>">

  <!-- Search Engine Robots Directive -->
  <meta name="robots" content="<?php echo htmlspecialchars($pageRobots); ?>">
  <meta name="googlebot" content="<?php echo htmlspecialchars($pageRobots); ?>">
  
  <?php
  if (empty($jsonLd)) {
      if (!function_exists('getJmhOrganizationGraphNodes')) {
          require_once __DIR__ . '/machine_template.php';
      }
      $fallbackReqPath = strtok((string)($_SERVER['REQUEST_URI'] ?? '/'), '?') ?: '/';
      $fallbackPageUrl = !empty($canonicalUrl)
          ? (string)$canonicalUrl
          : ('https://joulemachinehub.com/' . ltrim($fallbackReqPath, '/'));
      $jsonLd = [
          '@context' => 'https://schema.org',
          '@graph' => [
              ...getJmhOrganizationGraphNodes('https://joulemachinehub.com'),
              [
                  '@type' => 'WebPage',
                  '@id' => $fallbackPageUrl . '#webpage',
                  'url' => $fallbackPageUrl,
                  'name' => $pageTitle,
                  'description' => $pageDesc,
                  'inLanguage' => 'en',
                  'isPartOf' => ['@id' => 'https://joulemachinehub.com/#website'],
                  'publisher' => ['@id' => 'https://joulemachinehub.com/#organization'],
                  'about' => ['@id' => 'https://joulemachinehub.com/#organization'],
                  'primaryImageOfPage' => ['@id' => 'https://joulemachinehub.com/#logo']
              ]
          ]
      ];
  }
  ?>

  <!-- Favicon & Touch Icons -->
  <link rel="icon" type="image/png" sizes="32x32" href="/assets/images/favicon-v2.png?v=<?php echo $assetVer; ?>">
  <link rel="icon" type="image/png" sizes="16x16" href="/assets/images/favicon-v2.png?v=<?php echo $assetVer; ?>">
  <link rel="shortcut icon" href="/favicon.ico?v=<?php echo $assetVer; ?>">
  <link rel="apple-touch-icon" sizes="180x180" href="/assets/images/favicon-v2.png?v=<?php echo $assetVer; ?>">

  <!-- Inline Route-Pruned CSS Bundle (0 ms Render-Blocking CSS, Minimal Used FontAwesome Solid) -->
  <?php
  $routeCssMap = [
    'index.php'        => 'site-home.min.css',
    'city.php'         => 'site-city.min.css',
    'country.php'      => 'site-country.min.css',
    'category.php'     => 'site-category.min.css',
    'categories.php'   => 'site-categories.min.css',
    'manufacturer.php' => 'site-manufacturer.min.css',
    'product.php'      => 'site-product.min.css',
    'blog.php'         => 'site-blog.min.css',
    'blog-post.php'    => 'site-blog-post.min.css',
    'about.php'        => 'site-about.min.css',
    'sell-machinery.php' => 'site-sell.min.css',
    'sitemap.php'      => 'site-sitemap.min.css',
  ];
  $bundleName = $routeCssMap[$curRouteFile] ?? 'site-bundle.min.css';
  $bundleCssFile = __DIR__ . '/../assets/css/' . $bundleName;
  if (!is_file($bundleCssFile)) {
    $bundleCssFile = __DIR__ . '/../assets/css/site-bundle.min.css';
  }
  if (is_file($bundleCssFile)):
  ?>
  <style id="jmhSiteCss"><?php echo file_get_contents($bundleCssFile); ?></style>
  <?php else:
    $twVer = @filemtime(__DIR__ . '/../assets/css/tailwind-site.min.css') ?: ($assetVer ?? time());
  ?>
  <link rel="stylesheet" href="/assets/css/tailwind-site.min.css?v=<?php echo $twVer; ?>">
  <link rel="stylesheet" href="/assets/css/style.css?v=<?php echo $assetVer; ?>">
  <?php endif; ?>

  <?php if (!empty($jsonLd)): ?>
    <?php
    if (is_array($jsonLd)) {
        if (!function_exists('normalizeJmhJsonLd')) {
            require_once __DIR__ . '/machine_template.php';
        }
        $jsonLd = normalizeJmhJsonLd($jsonLd, $canonicalUrl ?? '', 'https://joulemachinehub.com');
    }
    ?>
    <!-- Structured JSON-LD Schema Markup (Organization, WebSite, Service, WebPage & Rich Results) -->
    <script type="application/ld+json"><?php echo is_array($jsonLd) ? json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : $jsonLd; ?></script>
  <?php endif; ?>

  <!-- Universal 2-in-a-row Mobile Alignment Guarantee -->
  <style>
    @media (max-width: 639.98px) {
      .jmh-mobile-grid-2 {
        display: grid !important;
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 0.5rem !important;
        width: 100% !important;
        max-width: 100% !important;
        box-sizing: border-box !important;
      }
      .jmh-mobile-grid-2 > .span-full,
      .jmh-mobile-grid-2 > .col-span-2 {
        grid-column: 1 / -1 !important;
        width: 100% !important;
      }
      .jmh-mobile-grid-2 > .col-1,
      .jmh-mobile-grid-2 > .col-span-1 {
        grid-column: span 1 !important;
        width: 100% !important;
      }
      .jmh-mobile-grid-2 > * {
        min-width: 0 !important;
        box-sizing: border-box !important;
      }
    }

    /* Equipment Spotlight Card Typography Guarantee */
    .blog-reader-body .jmh-spotlight-card {
      color: #ffffff !important;
    }
    .blog-reader-body .jmh-spotlight-card h3,
    .blog-reader-body .jmh-spotlight-card .spotlight-title {
      color: #ffffff !important;
      font-size: 1.35rem !important;
      line-height: 1.35 !important;
      margin-top: 0 !important;
      margin-bottom: 0.5rem !important;
      border-bottom: none !important;
      padding-bottom: 0 !important;
    }
    .blog-reader-body .jmh-spotlight-card p,
    .blog-reader-body .jmh-spotlight-card .spotlight-desc {
      color: #e2e8f0 !important;
      margin-bottom: 0.75rem !important;
      font-size: 0.875rem !important;
      line-height: 1.6 !important;
    }
    /* Ensure smooth position: sticky across all modern browsers without scroll-container disruption */
    html, body {
      overflow-x: clip !important;
      max-width: 100% !important;
    }
    /* Explicit header & logo height floor across breakpoints (Super-slightly larger balanced size) */
    #mainSiteLogo {
      height: 58px;
      width: auto;
    }
    @media (min-width: 380px) {
      #mainSiteLogo { height: 64px; }
    }
    @media (min-width: 640px) {
      #mainSiteLogo { height: 72px; }
    }
    @media (min-width: 768px) {
      #mainSiteLogo { height: 83px; }
    }
    @media (min-width: 1024px) {
      #mainSiteLogo { height: 89px; }
    }
    @media (min-width: 1280px) {
      #mainSiteLogo { height: 106px; }
    }
  </style>
</head>
<body class="bg-slate-50 text-slate-800 flex flex-col min-h-screen overflow-x-clip max-w-full w-full">

  <!-- MAIN NAVIGATION: Clean White Theme with Navy & Gold Brand Accents -->
  <header id="mainSiteHeader" class="bg-white text-slate-800 sticky top-0 z-40 shadow-sm border-b border-slate-200 w-full">
    <div class="max-w-7xl mx-auto px-2.5 sm:px-5 lg:px-4 xl:px-5 py-[4px] sm:py-[5px]">
      <div class="flex items-center justify-between gap-1.5 sm:gap-3 lg:gap-2 xl:gap-3 min-h-0">
        
        <!-- Logo (Top navigation left) -->
        <a href="/" class="flex items-center group shrink-0 min-w-0 leading-none" title="Joule Machine Hub - Worldwide Used / New Industrial Machinery Network">
          <?php $logoWebpVer = @filemtime(__DIR__ . '/../assets/images/logo-v2.webp') ?: $logoVer; ?>
          <picture class="block">
            <source srcset="/assets/images/logo-v2.webp?v=<?php echo $logoWebpVer; ?>" type="image/webp">
            <img 
              id="mainSiteLogo"
              src="/assets/images/logo-v2.png?v=<?php echo $logoVer; ?>" 
              alt="Joule Machine Hub - Worldwide Used / New Industrial Machinery Network" 
              class="block h-[58px] min-[380px]:h-[64px] sm:h-[72px] md:h-[83px] lg:h-[89px] xl:h-[106px] w-auto <?php echo $logged ? 'max-w-[36vw] min-[390px]:max-w-[42vw]' : 'max-w-[46vw]'; ?> sm:max-w-[260px] md:max-w-none object-contain transition-transform group-hover:scale-[1.02] rounded-none"
              width="298"
              height="106"
              fetchpriority="high"
              decoding="async"
            >
          </picture>
        </a>

        <!-- CENTER NAVIGATION LINKS (Visible on lg screens only) -->
        <nav id="desktopMainNav" class="hidden lg:flex items-center gap-0.5 xl:gap-1 text-[13px] xl:text-[14px] font-bold text-slate-700 min-w-0">
          <a href="/" class="px-2 xl:px-2.5 py-2 xl:py-2.5 rounded-xl hover:text-joule-blue hover:bg-slate-100 transition-colors flex items-center gap-1.5 whitespace-nowrap">
            <i class="fa-solid fa-boxes-stacked text-amber-500 text-xs xl:text-sm"></i>
            <span><span class="hidden xl:inline">Browse </span>Machines</span>
          </a>

          <a href="/category" class="px-2 xl:px-2.5 py-2 xl:py-2.5 rounded-xl hover:text-joule-blue hover:bg-slate-100 transition-colors flex items-center gap-1.5 whitespace-nowrap">
            <i class="fa-solid fa-shapes text-amber-500 text-xs xl:text-sm"></i>
            <span>Categories</span>
          </a>

          <a href="/sell-machinery" class="px-2 xl:px-2.5 py-2 xl:py-2.5 rounded-xl hover:text-joule-blue hover:bg-slate-100 transition-colors flex items-center gap-1.5 whitespace-nowrap">
            <i class="fa-solid fa-store text-emerald-600 text-xs xl:text-sm"></i>
            <span>Sell Machinery</span>
          </a>

          <a href="/blog" class="px-2 xl:px-2.5 py-2 xl:py-2.5 rounded-xl hover:text-joule-blue hover:bg-slate-100 transition-colors flex items-center gap-1.5 whitespace-nowrap">
            <i class="fa-solid fa-newspaper text-emerald-600 text-xs xl:text-sm"></i>
            <span>Blog</span>
          </a>

          <a href="/about" class="px-2 xl:px-2.5 py-2 xl:py-2.5 rounded-xl hover:text-joule-blue hover:bg-slate-100 transition-colors flex items-center gap-1.5 whitespace-nowrap">
            <i class="fa-solid fa-circle-info text-amber-500 text-xs xl:text-sm"></i>
            <span>About Us</span>
          </a>
        </nav>

        <!-- RIGHT ACTION CTAs -->
        <div class="flex items-center gap-1 sm:gap-1.5 lg:gap-1.5 xl:gap-2 shrink-0">
          
          <?php if ($logged): ?>
            <div class="flex items-center gap-1 sm:gap-2 bg-slate-50 border border-slate-200 rounded-xl p-1 sm:p-1.5 xl:pl-3">
              <div class="text-left text-xs hidden md:block lg:hidden xl:block">
                <div class="flex items-center gap-1 font-bold text-slate-900 truncate max-w-[115px]">
                  <span><?php echo htmlspecialchars($authUser['name']); ?></span>
                </div>
                <div class="text-[10px] text-amber-700 font-bold uppercase">
                  <?php echo isAdmin() ? '★ Admin Desk' : ($authUser['role'] === 'seller' ? '★ Seller' : '★ Buyer'); ?>
                </div>
              </div>
              <a 
                href="<?php echo isAdmin() ? 'admin.php' : 'dashboard.php'; ?>" 
                class="bg-joule-yellow hover:bg-amber-400 text-slate-950 text-xs sm:text-sm font-black px-2 sm:px-3 py-2 xl:py-2.5 rounded-lg transition-colors flex items-center gap-1.5 whitespace-nowrap"
                title="<?php echo isAdmin() ? 'Go to Admin Portal' : 'Go to Dashboard'; ?>"
              >
                <i class="fa-solid <?php echo isAdmin() ? 'fa-shield-halved' : 'fa-gauge'; ?>"></i>
                <span class="hidden sm:inline"><?php echo isAdmin() ? 'Admin Desk' : 'Dashboard'; ?></span>
              </a>
              <a 
                href="logout.php" 
                class="bg-slate-200 hover:bg-rose-100 text-slate-600 hover:text-rose-700 text-xs sm:text-sm px-1.5 sm:px-2.5 py-2 xl:py-2.5 rounded-lg transition-colors"
                title="Sign Out"
              >
                <i class="fa-solid fa-power-off"></i>
              </a>
            </div>
          <?php else: ?>
            <!-- Desktop Sign In / Register (Hidden on small mobile, inside hamburger on mobile) -->
            <div class="hidden md:flex items-center gap-1.5 xl:gap-2">
              <a 
                href="login.php" 
                rel="nofollow"
                class="text-xs xl:text-sm font-bold text-slate-700 hover:text-joule-blue border border-slate-300 hover:border-slate-400 bg-white hover:bg-slate-50 rounded-xl px-2.5 xl:px-3 py-2 lg:py-2 xl:py-2.5 flex items-center gap-1.5 transition-colors whitespace-nowrap"
              >
                <i class="fa-solid fa-arrow-right-to-bracket text-amber-500"></i>
                <span>Sign In</span>
              </a>
              <a 
                href="register.php" 
                rel="nofollow"
                class="text-xs xl:text-sm font-black text-white bg-joule-blue hover:bg-blue-900 rounded-xl px-2.5 xl:px-3.5 py-2 lg:py-2 xl:py-2.5 flex items-center gap-1.5 transition-colors shadow-xs whitespace-nowrap"
              >
                <i class="fa-solid fa-user-plus text-joule-yellow"></i>
                <span>Register</span>
              </a>
            </div>
          <?php endif; ?>

          <!-- Sell Machine Free Button -->
          <button 
            type="button" 
            onclick="openPostModal()" 
            class="bg-joule-yellow hover:bg-amber-400 text-slate-950 text-xs xl:text-sm font-black px-2.5 sm:px-3 xl:px-3.5 py-2 lg:py-2 xl:py-2.5 rounded-xl shadow-xs hover:shadow-md transition-all flex items-center gap-1.5 cursor-pointer border border-amber-300 shrink-0 whitespace-nowrap"
          >
            <i class="fa-solid fa-circle-plus text-xs xl:text-sm"></i>
            <span class="font-black">Sell</span>
          </button>

          <!-- Mobile Menu Hamburger Button -->
          <button 
            type="button" 
            id="mobileMenuBtn" 
            onclick="toggleMobileMenu()" 
            class="lg:hidden w-10 h-10 sm:w-11 sm:h-11 md:w-12 md:h-12 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center border border-slate-300 transition-all text-base sm:text-lg md:text-xl focus:outline-none cursor-pointer shrink-0" 
            aria-label="Toggle navigation menu"
          >
            <i id="mobileMenuIcon" class="fa-solid fa-bars"></i>
          </button>
        </div>

      </div>
    </div>

    <!-- Mobile Drawer Menu (Visible when hamburger clicked on mobile/tablet) -->
    <div id="mobileMenuDrawer" class="hidden lg:hidden bg-white border-t border-slate-200 px-4 py-4 space-y-3 shadow-xl transition-all max-h-[calc(100vh-5.5rem)] overflow-y-auto overscroll-contain">
      
      <!-- Mobile Auth Action Box -->
      <?php if ($logged): ?>
        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-3 flex items-center justify-between gap-2">
          <div class="min-w-0 flex-1">
            <div class="text-[10px] text-amber-700 font-bold uppercase">
              <?php echo $authUser['role'] === 'seller' ? '★ Verified Seller' : '★ Registered Buyer'; ?>
            </div>
            <div class="font-black text-slate-900 text-xs mt-0.5 truncate">
              <?php echo htmlspecialchars($authUser['name']); ?>
            </div>
          </div>
          <div class="flex items-center gap-1.5 shrink-0">
            <a href="<?php echo isAdmin() ? 'admin.php' : 'dashboard.php'; ?>" class="bg-joule-yellow text-slate-950 font-black px-3 py-1.5 rounded-lg text-xs whitespace-nowrap">
              <?php echo isAdmin() ? 'Admin Desk' : 'Dashboard'; ?>
            </a>
            <a href="logout.php" class="bg-rose-100 hover:bg-rose-200 text-rose-700 font-bold px-2.5 py-1.5 rounded-lg text-xs whitespace-nowrap">
              Logout
            </a>
          </div>
        </div>
      <?php else: ?>
        <div class="grid grid-cols-2 gap-2 pb-1">
          <a href="login.php" rel="nofollow" class="text-center py-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-sm border border-slate-300 flex items-center justify-center gap-1.5">
            <i class="fa-solid fa-arrow-right-to-bracket text-amber-500"></i>
            <span>Sign In</span>
          </a>
          <a href="register.php" rel="nofollow" class="text-center py-3 rounded-xl bg-joule-blue hover:bg-blue-900 text-white font-black text-sm flex items-center justify-center gap-1.5 shadow-sm">
            <i class="fa-solid fa-user-plus text-joule-yellow"></i>
            <span>Register Free</span>
          </a>
        </div>
      <?php endif; ?>

      <!-- Mobile Navigation Links Grid -->
      <nav class="grid grid-cols-2 gap-2.5 text-sm font-bold text-slate-700 pt-1">
        <a href="/" onclick="toggleMobileMenu()" class="p-3 rounded-xl bg-slate-50 hover:bg-slate-100 flex items-center gap-2 border border-slate-200">
          <i class="fa-solid fa-boxes-stacked text-amber-500"></i>
          <span>Browse Machines</span>
        </a>
        <a href="/category" onclick="toggleMobileMenu()" class="p-3 rounded-xl bg-slate-50 hover:bg-slate-100 flex items-center gap-2 border border-slate-200">
          <i class="fa-solid fa-shapes text-amber-500"></i>
          <span>Categories</span>
        </a>
        <a href="/about" onclick="toggleMobileMenu()" class="p-3 rounded-xl bg-slate-50 hover:bg-slate-100 flex items-center gap-2 border border-slate-200">
          <i class="fa-solid fa-circle-info text-amber-500"></i>
          <span>About Us</span>
        </a>
        <a href="/sell-machinery" onclick="toggleMobileMenu()" class="p-3 rounded-xl bg-emerald-50 hover:bg-emerald-100 flex items-center gap-2 border border-emerald-200 text-emerald-900">
          <i class="fa-solid fa-store text-emerald-600"></i>
          <span>Sell Machinery</span>
        </a>
        <a href="/blog" onclick="toggleMobileMenu()" class="p-3 rounded-xl bg-slate-50 hover:bg-slate-100 flex items-center gap-2 border border-slate-200">
          <i class="fa-solid fa-newspaper text-emerald-600"></i>
          <span>Machinery Blog</span>
        </a>
        <a href="/sitemap.php" onclick="toggleMobileMenu()" class="p-3 rounded-xl bg-slate-50 hover:bg-slate-100 flex items-center gap-2 border border-slate-200">
          <i class="fa-solid fa-sitemap text-purple-600"></i>
          <span>Sitemap Directory</span>
        </a>
      </nav>

      <!-- Browse Machinery Button in Drawer -->
      <a href="/category" onclick="toggleMobileMenu()" class="block w-full py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-sm text-center border border-emerald-600 shadow-sm cursor-pointer">
        <i class="fa-solid fa-boxes-stacked mr-1.5"></i> Browse Machinery &amp; Enquire
      </a>
    </div>

  </header>
