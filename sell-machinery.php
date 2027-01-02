<?php
// Joule Machine Hub - Seller Landing Page (/sell-machinery)
// Fix Pack 1 Item 2: Addition only. Zero existing slugs modified.
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/membership.php';
require_once __DIR__ . '/data/machines.php';
require_once __DIR__ . '/includes/machine_template.php';

$canonicalBase = 'https://joulemachinehub.com';
$canonicalUrl = $canonicalBase . '/sell-machinery';
$pageTitle = 'Sell Used Industrial Machinery Free Till 1 April 2027';
$pageDesc = 'List your used industrial machinery on Joule Machine Hub. Free registration for all users till 1 April 2027. Reach buyers in India and worldwide.';
$ogTitle = $pageTitle;
$ogDesc = $pageDesc;
$ogImage = $canonicalBase . '/assets/images/logo-v2.png';
$ogImageAlt = 'Sell Used Industrial Machinery on Joule Machine Hub';
$ogType = 'website';
$pageRobots = 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';

$sellStats = getJmhCatalogStats();

$sellFaqs = [
    [
        'q' => 'How much does it cost to register and list a machine?',
        'a' => 'Free registration for all users till 1 April 2027. All machine listings are displayed as price on enquiry only.'
    ],
    [
        'q' => 'What commission applies on machinery sales?',
        'a' => 'Commission terms are not published in this offer period and are confirmed directly before any paid arrangement applies.'
    ],
    [
        'q' => 'How does listing approval work?',
        'a' => 'After you submit a machine with required technical details and photographs, the admin reviews the listing before it goes live on the website. Specific approval timelines are not guaranteed.'
    ],
    [
        'q' => 'What details and documents should I prepare?',
        'a' => 'Prepare clear machine photographs including the manufacturer nameplate, plus brand, model, manufacturing year, key technical specifications, stated condition, and actual machine city and country.'
    ],
    [
        'q' => 'Will my company name and contact details be shown publicly?',
        'a' => 'Public listings display "Seller name shared after enquiry" along with the machine location. Enquiries are forwarded so you can discuss price, Ex-Works/FOB terms, inspection, and handover directly with the buyer.'
    ],
    [
        'q' => 'What happens after 1 April 2027?',
        'a' => 'Free registration is open to all users till 1 April 2027. Terms after 1 April 2027 will be announced separately before any charges apply.'
    ],
    [
        'q' => 'Does Joule Machine Hub inspect or transport my machine?',
        'a' => 'No. Joule Machine Hub operates as an online B2B marketplace connecting buyers and sellers and does not own, physically inspect, certify, or transport listed machinery. Inspection, rigging, freight, and payment are arranged independently between buyer and seller.'
    ]
];

$sellLastModIso = date('c', (int)@filemtime(__FILE__) ?: time());

$jsonLd = [
    '@context' => 'https://schema.org',
    '@graph' => [
        ...getJmhOrganizationGraphNodes($canonicalBase),
        [
            '@type' => 'WebPage',
            '@id' => $canonicalUrl . '#webpage',
            'url' => $canonicalUrl,
            'name' => $pageTitle,
            'description' => $pageDesc,
            'inLanguage' => 'en',
            'dateModified' => $sellLastModIso,
            'isPartOf' => ['@id' => $canonicalBase . '/#website'],
            'publisher' => ['@id' => $canonicalBase . '/#organization'],
            'breadcrumb' => ['@id' => $canonicalUrl . '#breadcrumb'],
            'speakable' => [
                '@type' => 'SpeakableSpecification',
                'cssSelector' => ['h1']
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
                    'name' => 'Sell Machinery',
                    'item' => $canonicalUrl
                ]
            ]
        ],
        [
            '@type' => 'Service',
            '@id' => $canonicalUrl . '#service',
            'name' => 'Used Industrial Machinery Listing & Seller Marketplace',
            'serviceType' => 'B2B Industrial Machinery Listing Platform',
            'description' => $pageDesc,
            'url' => $canonicalUrl,
            'provider' => ['@id' => $canonicalBase . '/#organization'],
            'areaServed' => ['India', 'Worldwide']
        ],
        [
            '@type' => 'FAQPage',
            '@id' => $canonicalUrl . '#faq',
            'mainEntity' => array_map(function(array $f): array {
                return [
                    '@type' => 'Question',
                    'name' => $f['q'],
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $f['a']
                    ]
                ];
            }, $sellFaqs)
        ]
    ]
];

require_once __DIR__ . '/includes/header.php';
?>

<!-- Breadcrumbs -->
<div class="bg-white border-b border-slate-200 py-3 px-4">
  <div class="max-w-7xl mx-auto flex items-center flex-wrap gap-2 text-xs text-slate-500">
    <a href="/" class="hover:text-joule-brightblue font-bold flex items-center gap-1">
      <i class="fa-solid fa-house text-slate-400 text-[10px]"></i>
      <span>Home</span>
    </a>
    <span class="text-slate-300">/</span>
    <span class="text-slate-900 font-bold">Sell Machinery</span>
  </div>
</div>

<main class="flex-1 w-full bg-slate-50">
  <!-- Hero Section -->
  <section class="bg-gradient-to-br from-joule-navy via-joule-blue to-blue-950 text-white py-12 sm:py-16 px-4 border-b-4 border-joule-yellow">
    <div class="max-w-5xl mx-auto text-center space-y-5">
      <div class="inline-flex items-center gap-2 bg-emerald-500/20 border border-emerald-400/50 text-emerald-300 px-4 py-1.5 rounded-full text-xs font-black uppercase tracking-wider">
        <i class="fa-solid fa-tag"></i>
        <span>Free registration for all users till 1 April 2027.</span>
      </div>

      <h1 class="text-2xl sm:text-4xl lg:text-5xl font-black text-white leading-tight tracking-tight">
        Sell Your Used Industrial Machinery to Buyers in India &amp; Worldwide
      </h1>

      <p class="text-blue-100 text-sm sm:text-base max-w-2xl mx-auto leading-relaxed">
        Publish your surplus power presses, cold formers, CNC machining centers, lathes, injection molding machines, and plant equipment on Joule Machine Hub. Price is shown as price on enquiry only.
      </p>

      <div class="pt-2 flex flex-col sm:flex-row items-center justify-center gap-3">
        <a
          href="/register.php?role=seller"
          rel="nofollow"
          onclick="if(window.jmhTrackEvent){jmhTrackEvent('sell_page_cta_click',{page_type:'sell_machinery'});}"
          class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 bg-joule-yellow hover:bg-amber-400 text-slate-950 font-black text-sm px-6 py-3.5 rounded-xl shadow-lg border border-amber-300 transition-transform hover:scale-105"
        >
          <i class="fa-solid fa-upload"></i>
          <span>Register Free &amp; List Your Machine</span>
        </a>
        <a
          href="/about#verification"
          class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-white/10 hover:bg-white/20 text-white font-bold text-sm px-6 py-3.5 rounded-xl border border-white/20 transition-colors"
        >
          <i class="fa-solid fa-scale-balanced text-joule-yellow"></i>
          <span>How Listings &amp; Verification Work</span>
        </a>
      </div>
    </div>
  </section>

  <div class="max-w-5xl mx-auto px-4 py-10 sm:py-14 space-y-10">

    <!-- Offer Box -->
    <?php echo renderJmhFreeOfferBanner('/register.php?role=seller', 'Register Free & List Your Machine', false); ?>

    <!-- How It Works -->
    <section class="bg-white rounded-2xl border-2 border-slate-200 p-6 sm:p-8 space-y-6 shadow-sm">
      <div class="space-y-1">
        <h2 class="text-xl sm:text-2xl font-black text-slate-950">How Selling Works</h2>
        <p class="text-xs sm:text-sm text-slate-600">Four straightforward steps from registration to direct buyer enquiries.</p>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-5 space-y-2">
          <div class="w-8 h-8 rounded-xl bg-joule-blue text-joule-yellow font-black text-xs flex items-center justify-center">1</div>
          <h3 class="font-black text-slate-900 text-sm">Register Free</h3>
          <p class="text-xs text-slate-600 leading-relaxed">Create your seller account and verify your email via OTP.</p>
        </div>
        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-5 space-y-2">
          <div class="w-8 h-8 rounded-xl bg-joule-blue text-joule-yellow font-black text-xs flex items-center justify-center">2</div>
          <h3 class="font-black text-slate-900 text-sm">Add Machine</h3>
          <p class="text-xs text-slate-600 leading-relaxed">Submit your listing details and up to 5 photographs (or request assisted listing via enquiry).</p>
        </div>
        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-5 space-y-2">
          <div class="w-8 h-8 rounded-xl bg-joule-blue text-joule-yellow font-black text-xs flex items-center justify-center">3</div>
          <h3 class="font-black text-slate-900 text-sm">Admin Approval</h3>
          <p class="text-xs text-slate-600 leading-relaxed">Our team checks completeness before publishing your machine live on the marketplace.</p>
        </div>
        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-5 space-y-2">
          <div class="w-8 h-8 rounded-xl bg-joule-blue text-joule-yellow font-black text-xs flex items-center justify-center">4</div>
          <h3 class="font-black text-slate-900 text-sm">Direct Buyer Enquiries</h3>
          <p class="text-xs text-slate-600 leading-relaxed">Interested buyers submit RFQ enquiries for price on enquiry, Ex-Works/FOB, and inspection.</p>
        </div>
      </div>
    </section>

    <!-- Who Can Sell & What You Need -->
    <section class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <div class="bg-white rounded-2xl border-2 border-slate-200 p-6 space-y-4 shadow-sm">
        <h2 class="text-lg sm:text-xl font-black text-slate-950 flex items-center gap-2">
          <i class="fa-solid fa-industry text-joule-brightblue"></i>
          <span>Who Can Sell</span>
        </h2>
        <ul class="space-y-2.5 text-xs sm:text-sm text-slate-700">
          <li class="flex items-start gap-2.5"><i class="fa-solid fa-circle-check text-emerald-600 mt-1 text-xs shrink-0"></i><span>Manufacturing plants liquidating surplus or upgraded machines</span></li>
          <li class="flex items-start gap-2.5"><i class="fa-solid fa-circle-check text-emerald-600 mt-1 text-xs shrink-0"></i><span>Used machinery dealers and asset traders across India and globally</span></li>
          <li class="flex items-start gap-2.5"><i class="fa-solid fa-circle-check text-emerald-600 mt-1 text-xs shrink-0"></i><span>Workshops, tool rooms, press shops, and fastener producers</span></li>
          <li class="flex items-start gap-2.5"><i class="fa-solid fa-circle-check text-emerald-600 mt-1 text-xs shrink-0"></i><span>OEMs or authorized liquidators offering industrial equipment</span></li>
        </ul>
      </div>

      <div class="bg-white rounded-2xl border-2 border-slate-200 p-6 space-y-4 shadow-sm">
        <h2 class="text-lg sm:text-xl font-black text-slate-950 flex items-center gap-2">
          <i class="fa-solid fa-clipboard-list text-amber-600"></i>
          <span>What You Need to List</span>
        </h2>
        <ul class="space-y-2.5 text-xs sm:text-sm text-slate-700">
          <li class="flex items-start gap-2.5"><i class="fa-solid fa-camera text-joule-brightblue mt-1 text-xs shrink-0"></i><span>Clear photos (up to 5 per product), including the OEM nameplate</span></li>
          <li class="flex items-start gap-2.5"><i class="fa-solid fa-tag text-joule-brightblue mt-1 text-xs shrink-0"></i><span>Brand / manufacturer, model number, and manufacturing year</span></li>
          <li class="flex items-start gap-2.5"><i class="fa-solid fa-sliders text-joule-brightblue mt-1 text-xs shrink-0"></i><span>Key technical specifications (capacity, power, weight, dimensions)</span></li>
          <li class="flex items-start gap-2.5"><i class="fa-solid fa-location-dot text-joule-brightblue mt-1 text-xs shrink-0"></i><span>Stated condition and actual machine city &amp; country</span></li>
        </ul>
      </div>
    </section>

    <!-- Relevant Live Categories -->
    <section class="bg-white rounded-2xl border border-slate-200 p-6 space-y-3 shadow-sm">
      <h2 class="text-base sm:text-lg font-black text-slate-950">Browse Active Categories Before Listing</h2>
      <p class="text-xs text-slate-600">Currently featuring <?php echo (int)$sellStats['unique_listings']; ?> published listings across <?php echo (int)$sellStats['countries']; ?> countries.</p>
      <div class="flex flex-wrap gap-2 text-xs font-bold pt-1">
        <a href="/category/used-presses-stamping" class="px-3.5 py-2 rounded-xl bg-blue-50 text-joule-blue border border-blue-200 hover:bg-blue-100">Sell used power press machinery</a>
        <a href="/category/used-cold-formers-headers" class="px-3.5 py-2 rounded-xl bg-blue-50 text-joule-blue border border-blue-200 hover:bg-blue-100">Sell used cold formers &amp; headers</a>
        <a href="/country/japan" class="px-3.5 py-2 rounded-xl bg-slate-50 text-slate-800 border border-slate-200 hover:bg-slate-100">Japan Machinery Hub</a>
        <a href="/city/osaka" class="px-3.5 py-2 rounded-xl bg-slate-50 text-slate-800 border border-slate-200 hover:bg-slate-100">Osaka Machinery Hub</a>
        <a href="/category" class="px-3.5 py-2 rounded-xl bg-slate-50 text-slate-800 border border-slate-200 hover:bg-slate-100">All Categories</a>
      </div>
    </section>

    <!-- FAQ -->
    <section class="bg-white rounded-2xl border-2 border-slate-200 p-6 sm:p-8 space-y-5 shadow-sm">
      <h2 class="text-xl sm:text-2xl font-black text-slate-950">Frequently Asked Questions for Sellers</h2>
      <?php echo renderJmhFaqItems($sellFaqs); ?>
    </section>

    <!-- Final CTA -->
    <section class="bg-gradient-to-r from-joule-navy to-joule-blue text-white rounded-2xl p-6 sm:p-10 text-center space-y-4 border-2 border-joule-yellow shadow-lg">
      <h2 class="text-xl sm:text-2xl font-black text-white">Ready to List Your Surplus Machinery?</h2>
      <p class="text-xs sm:text-sm text-blue-100 max-w-xl mx-auto">Free registration for all users till 1 April 2027.</p>
      <a
        href="/register.php?role=seller"
        rel="nofollow"
        onclick="if(window.jmhTrackEvent){jmhTrackEvent('sell_page_cta_click',{page_type:'sell_machinery_bottom'});}"
        class="inline-flex items-center justify-center gap-2 bg-joule-yellow hover:bg-amber-400 text-slate-950 font-black text-sm px-6 py-3.5 rounded-xl shadow-lg border border-amber-300"
      >
        <i class="fa-solid fa-upload"></i>
        <span>Register Free &amp; List Your Machine</span>
      </a>
    </section>

  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
