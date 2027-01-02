<?php
// Segregated Dynamic XML Sitemap & Master Sitemap Index Generator - Joule Machine Hub
// Supports:
//   /sitemap.xml              (?type=index)        -> <sitemapindex> linking child sitemaps
//   /product-sitemap.xml      (?type=product)      -> Machinery product listings (+ image tags)
//   /category-sitemap.xml     (?type=category)     -> /category hub + all category pages
//   /city-sitemap.xml         (?type=city)         -> All Indian & global city hub pages
//   /country-sitemap.xml      (?type=country)      -> All country hub pages
//   /manufacturer-sitemap.xml (?type=manufacturer) -> All OEM / brand hub pages
//   /blog-sitemap.xml         (?type=blog)         -> /blog hub + all buying guides (+ image tags)
//   /page-sitemap.xml         (?type=page)         -> Core static pages (/, /about, /sitemap.php)

if (!function_exists('jmhBuildSitemapXml')) {
    function jmhBuildSitemapXml(string $type = 'index'): string {
        global $generalEnquiryInfo, $machines, $customOverridesFile, $sellerProductsFile,
               $categoryMap, $countryHubs, $cityHubs, $articles, $today, $baseUrl;

        require_once __DIR__ . '/data/machines.php';
        if (file_exists(__DIR__ . '/data/articles.php')) {
            require_once __DIR__ . '/data/articles.php';
        }

        $type = strtolower(trim($type));
        if (!in_array($type, ['index', 'product', 'category', 'city', 'country', 'manufacturer', 'blog', 'page', 'all'], true)) {
            $type = 'index';
        }

        $baseUrl = 'https://joulemachinehub.com';
        $catalogModTs = @filemtime(__DIR__ . '/data/machines.php') ?: time();
        $catFileModTs = @filemtime(__DIR__ . '/category.php') ?: $catalogModTs;
        $countryFileModTs = @filemtime(__DIR__ . '/country.php') ?: $catalogModTs;
        $cityFileModTs = @filemtime(__DIR__ . '/city.php') ?: $catalogModTs;
        $mfgFileModTs = @filemtime(__DIR__ . '/manufacturer.php') ?: $catalogModTs;
        $articlesModTs = file_exists(__DIR__ . '/data/articles.php')
            ? (@filemtime(__DIR__ . '/data/articles.php') ?: $catalogModTs)
            : $catalogModTs;
        $regionEeatModTs = file_exists(__DIR__ . '/data/region_eeat.php')
            ? (@filemtime(__DIR__ . '/data/region_eeat.php') ?: $catalogModTs)
            : $catalogModTs;
        $latestModTs = max($catalogModTs, $articlesModTs);
        $today = date('Y-m-d', $latestModTs);

        // Compute real per-section lastmod (using real filemtime / record timestamps — never fake bulk today)
        $uniqueLiveMachines = getJmhUniqueLiveMachines();
        $productMaxTs = $catalogModTs;
        foreach ($uniqueLiveMachines as $pm) {
            $rawTs = $pm['updated_at'] ?? $pm['created_at'] ?? '';
            $ts = $rawTs ? @strtotime((string)$rawTs) : false;
            if ($ts && $ts > $productMaxTs) {
                $productMaxTs = $ts;
            }
        }
        $productLastMod = date('Y-m-d', $productMaxTs);
        $catLastMod = date('Y-m-d', max($catalogModTs, $catFileModTs));
        $cityLastMod = date('Y-m-d', max($catalogModTs, $cityFileModTs, $regionEeatModTs));
        $countryLastMod = date('Y-m-d', max($catalogModTs, $countryFileModTs, $regionEeatModTs));
        $mfgLastMod = date('Y-m-d', max($catalogModTs, $mfgFileModTs));
        $homeModTs = @filemtime(__DIR__ . '/index.php') ?: $latestModTs;
        $aboutModTs = @filemtime(__DIR__ . '/about.php') ?: $latestModTs;
        $sellModTs = file_exists(__DIR__ . '/sell-machinery.php') ? (@filemtime(__DIR__ . '/sell-machinery.php') ?: $latestModTs) : $latestModTs;
        $pageLastMod = date('Y-m-d', max($homeModTs, $aboutModTs, $sellModTs));

        if ($type === 'index') {
            $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
            $out .= '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
            $children = [
                ['loc' => $baseUrl . '/product-sitemap.xml',      'lastmod' => $productLastMod],
                ['loc' => $baseUrl . '/category-sitemap.xml',     'lastmod' => $catLastMod],
                ['loc' => $baseUrl . '/city-sitemap.xml',         'lastmod' => $cityLastMod],
                ['loc' => $baseUrl . '/country-sitemap.xml',      'lastmod' => $countryLastMod],
                ['loc' => $baseUrl . '/manufacturer-sitemap.xml', 'lastmod' => $mfgLastMod],
                ['loc' => $baseUrl . '/blog-sitemap.xml',         'lastmod' => date('Y-m-d', $articlesModTs)],
                ['loc' => $baseUrl . '/page-sitemap.xml',         'lastmod' => $pageLastMod],
            ];
            foreach ($children as $ch) {
                $out .= "  <sitemap>\n";
                $out .= "    <loc>" . htmlspecialchars($ch['loc'], ENT_XML1, 'UTF-8') . "</loc>\n";
                $out .= "    <lastmod>" . htmlspecialchars($ch['lastmod'], ENT_XML1, 'UTF-8') . "</lastmod>\n";
                $out .= "  </sitemap>\n";
            }
            $out .= "</sitemapindex>\n";
            return $out;
        }

        $appendUrl = static function (string &$buf, string $loc, string $priority = '0.8', string $changefreq = 'weekly', ?string $lastmod = null, array $images = []) use ($today): void {
            $lm = $lastmod ?: $today;
            $buf .= "  <url>\n";
            $buf .= "    <loc>" . htmlspecialchars($loc, ENT_XML1, 'UTF-8') . "</loc>\n";
            $buf .= "    <lastmod>$lm</lastmod>\n";
            $buf .= "    <changefreq>$changefreq</changefreq>\n";
            $buf .= "    <priority>$priority</priority>\n";
            if (!empty($images)) {
                foreach ($images as $img) {
                    $imgUrl = is_array($img) ? ($img['url'] ?? '') : (string)$img;
                    $imgTitle = is_array($img) ? ($img['title'] ?? '') : '';
                    if (!empty($imgUrl)) {
                        $buf .= "    <image:image>\n";
                        $buf .= "      <image:loc>" . htmlspecialchars($imgUrl, ENT_XML1, 'UTF-8') . "</image:loc>\n";
                        if (!empty($imgTitle)) {
                            $buf .= "      <image:title>" . htmlspecialchars($imgTitle, ENT_XML1, 'UTF-8') . "</image:title>\n";
                        }
                        $buf .= "    </image:image>\n";
                    }
                }
            }
            $buf .= "  </url>\n";
        };

        $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $out .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

        if ($type === 'product' || $type === 'all') {
            foreach ($uniqueLiveMachines as $m) {
                if (!empty($m['noindex']) || !empty($m['duplicate_of'])) continue;
                $mUrl = $baseUrl . '/' . ltrim(getMachineUrl($m), '/');
                $imgs = [];
                if (!empty($m['images']) && is_array($m['images'])) {
                    foreach ($m['images'] as $imgRel) {
                        $imgs[] = [
                            'url' => $baseUrl . '/' . ltrim($imgRel, '/'),
                            'title' => $m['title'] ?? 'Industrial Machine'
                        ];
                    }
                }
                $mLastModRaw = $m['updated_at'] ?? $m['created_at'] ?? '';
                $mLastModTs = $mLastModRaw ? @strtotime((string)$mLastModRaw) : false;
                $mLastMod = ($mLastModTs && $mLastModTs > 0) ? date('Y-m-d', $mLastModTs) : date('Y-m-d', $catalogModTs);
                $appendUrl($out, $mUrl, '0.9', 'weekly', $mLastMod, $imgs);
            }
        }

        if ($type === 'category' || $type === 'all') {
            $categoriesHubLm = date('Y-m-d', max(@filemtime(__DIR__ . '/categories.php') ?: $catalogModTs, $catalogModTs));
            $appendUrl($out, $baseUrl . '/category', '0.9', 'weekly', $categoriesHubLm);
            if (!empty($categoryMap)) {
                foreach ($categoryMap as $slug => $c) {
                    $cName = (string)($c['name'] ?? '');
                    // Include ALL category pages with each category's real newest listing update date
                    $maxCatTs = $catalogModTs;
                    foreach ($uniqueLiveMachines as $cm) {
                        if (strtolower(trim($cm['category'] ?? '')) !== strtolower(trim($cName))) continue;
                        $ct = !empty($cm['updated_at']) ? @strtotime((string)$cm['updated_at']) : (!empty($cm['created_at']) ? @strtotime((string)$cm['created_at']) : false);
                        if ($ct && $ct > $maxCatTs) $maxCatTs = $ct;
                    }
                    $appendUrl($out, $baseUrl . '/category/' . $slug, '0.9', 'weekly', date('Y-m-d', $maxCatTs));
                }
            }
        }

        if ($type === 'city' || $type === 'all') {
            if (!empty($cityHubs)) {
                foreach ($cityHubs as $k => $ci) {
                    $cName = $ci['name'] ?? $k;
                    $ciImgs = [];
                    if (!empty($ci['image'])) {
                        $ciImgs[] = [
                            'url' => $baseUrl . '/' . ltrim($ci['image'], '/'),
                            'title' => 'Used Industrial Machinery in ' . $cName . ', ' . ($ci['country'] ?? '')
                        ];
                    }
                    $appendUrl($out, $baseUrl . '/' . ltrim(getCityUrl($cName), '/'), '0.8', 'weekly', $cityLastMod, $ciImgs);
                }
            }
        }

        if ($type === 'country' || $type === 'all') {
            if (!empty($countryHubs)) {
                foreach ($countryHubs as $k => $ch) {
                    $cName = $ch['name'] ?? $k;
                    $cImgs = [];
                    if (!empty($ch['image'])) {
                        $cImgs[] = [
                            'url' => $baseUrl . '/' . ltrim($ch['image'], '/'),
                            'title' => $cName . ' Industrial Machinery Sourcing Hub'
                        ];
                    }
                    $appendUrl($out, $baseUrl . '/' . ltrim(getCountryUrl($cName), '/'), '0.8', 'weekly', $countryLastMod, $cImgs);
                }
            }
        }

        if ($type === 'manufacturer' || $type === 'all') {
            $priorityManufacturers = ['komatsu', 'amada', 'dingli', 'haitian', 'sakamura'];
            foreach ($priorityManufacturers as $mfg) {
                $appendUrl($out, $baseUrl . '/manufacturer/' . $mfg, '0.8', 'weekly', $mfgLastMod);
            }
        }

        if ($type === 'blog' || $type === 'all') {
            $blogHubLm = date('Y-m-d', $articlesModTs);
            $appendUrl($out, $baseUrl . '/blog', '0.9', 'weekly', $blogHubLm);

            if (!empty($articles) && is_array($articles)) {
                foreach ($articles as $art) {
                    $slug = $art['slug'] ?? '';
                    if (!empty($slug)) {
                        $artImgs = [];
                        if (!empty($art['featured_image'])) {
                            $artImgs[] = [
                                'url' => $baseUrl . '/' . ltrim($art['featured_image'], '/'),
                                'title' => $art['title'] ?? 'Used Machinery Buying Guide'
                            ];
                        }
                        $artLm = !empty($art['iso_date']) ? substr((string)$art['iso_date'], 0, 10) : $blogHubLm;
                        $appendUrl($out, $baseUrl . '/blog/' . $slug, '0.9', 'weekly', $artLm, $artImgs);
                    }
                }
            }
        }

        if ($type === 'page' || $type === 'all') {
            $sitemapHtmlModTs = @filemtime(__DIR__ . '/sitemap.php') ?: $latestModTs;
            $appendUrl($out, $baseUrl . '/', '1.0', 'daily', date('Y-m-d', max($homeModTs, $productMaxTs)));
            $appendUrl($out, $baseUrl . '/about', '0.8', 'monthly', date('Y-m-d', $aboutModTs));
            if (file_exists(__DIR__ . '/sell-machinery.php')) {
                $appendUrl($out, $baseUrl . '/sell-machinery', '0.9', 'weekly', date('Y-m-d', $sellModTs));
            }
            $appendUrl($out, $baseUrl . '/sitemap.php', '0.7', 'weekly', date('Y-m-d', $sitemapHtmlModTs));
        }

        $out .= "</urlset>\n";
        return $out;
    }
}

if (empty($GLOBALS['JMH_SITEMAP_LIB_ONLY'])) {
    $resolvedType = $_GET['type'] ?? '';
    if ($resolvedType === '') {
        $reqPath = basename((string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH));
        if (preg_match('/^(product|category|city|country|manufacturer|blog|page)-sitemap\.xml$/i', $reqPath, $m)) {
            $resolvedType = strtolower($m[1]);
        } else {
            $resolvedType = 'index';
        }
    }

    if (!defined('JMH_SITEMAP_SILENT') && !headers_sent()) {
        header('Content-Type: application/xml; charset=utf-8');
        header('X-Robots-Tag: noindex, follow');
    }
    echo jmhBuildSitemapXml((string)$resolvedType);
}
