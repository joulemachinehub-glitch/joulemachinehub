<?php
// Joule Machine Hub - Dedicated Industrial City Hub & Verified Machinery Page
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/data/machines.php';

// Determine requested city, fallback to Nagoya (available hub with multiple listings)
$cityParam = isset($_GET['city']) ? trim($_GET['city']) : 'Nagoya';
$cityData = getCityData($cityParam);
$cityName = $cityData['name'];
$countryName = $cityData['country'];
$countryFlag = $cityData['country_flag'];
$subzone = $cityData['subzone'];
$specialty = $cityData['specialty'];

// STRICT CLEAN SEO SLUG ENFORCEMENT: Redirect legacy .php URLs, broken umlaut slugs (d-sseldorf), or space-containing URLs to canonical slug
$requestUri = $_SERVER['REQUEST_URI'] ?? '';
$canonicalCityPath = getCityUrl($cityName);
$requestedPath = trim(parse_url($requestUri, PHP_URL_PATH), '/');
$hasRawSpace = str_contains($requestUri, ' ') || str_contains($requestUri, '%20') || str_contains($requestUri, '+');
$isLegacyUmlaut = str_contains($requestUri, 'd-sseldorf') || str_contains($requestUri, 'duesseldorf');

if (str_contains($requestUri, 'city.php') || $isLegacyUmlaut || $hasRawSpace || ($requestedPath !== $canonicalCityPath && !empty($cityParam))) {
    $extraParams = [];
    if (!empty($_GET['category']) && $_GET['category'] !== 'All Categories') $extraParams['category'] = $_GET['category'];
    if (!empty($_GET['sort']) && $_GET['sort'] !== 'featured') $extraParams['sort'] = $_GET['sort'];
    $qs = !empty($extraParams) ? ('?' . http_build_query($extraParams)) : '';
    $targetUrl = 'https://joulemachinehub.com/' . $canonicalCityPath . $qs;
    header("HTTP/1.1 301 Moved Permanently");
    header("Location: " . $targetUrl);
    exit;
}

$selectedCategory = isset($_GET['category']) ? trim($_GET['category']) : 'All Categories';
$sortBy = isset($_GET['sort']) ? trim($_GET['sort']) : 'featured';

// Filter machines strictly for this verified city
$cityMachines = array_values(array_filter($machines, function($m) use ($cityName, $selectedCategory) {
    if (strtolower(trim($m['city'])) !== strtolower(trim($cityName))) {
        return false;
    }
    if ($selectedCategory !== 'All Categories' && (!isset($m['category']) || strtolower($m['category']) !== strtolower($selectedCategory))) {
        return false;
    }
    return true;
}));

// Sort machines
usort($cityMachines, function($a, $b) use ($sortBy) {
    if ($sortBy === 'priceLow') return ((float)($a['price'] ?? 0)) <=> ((float)($b['price'] ?? 0));
    if ($sortBy === 'priceHigh') return ((float)($b['price'] ?? 0)) <=> ((float)($a['price'] ?? 0));
    if ($sortBy === 'yearNew') return ((int)($b['year'] ?? 0)) <=> ((int)($a['year'] ?? 0));
    return (!empty($b['is_featured']) ? 1 : 0) <=> (!empty($a['is_featured']) ? 1 : 0);
});

// Rich industrial hub profiles (Global hubs + Major Indian manufacturing hubs)
$cityProfiles = [
    'Nagoya' => [
        'state' => 'Aichi Prefecture, Japan',
        'estates' => 'Chukyo Heavy Industrial Belt, Minato & Meiko Machinery Corridor',
        'overview' => 'Nagoya is the metal forming and automotive manufacturing capital of Japan. Industrial facilities here operate high-precision parts formers by Daido Machinery, Ltd. and high-speed stamping presses from Yamada Dobby Co., Ltd.',
        'power_info' => '200V / 220V 50/60Hz stable industrial power with dual-feed substations for comprehensive plant inspections and equipment verifications.',
        'logistics' => 'Direct access to Port of Nagoya (Japan\'s largest cargo volume port) and Isewangan Expressway for ocean export container stuffing.',
    ],
    'Osaka' => [
        'state' => 'Kansai Region, Japan',
        'estates' => 'Kansai Precision Cluster, Higashiosaka & Sakai Industrial Zone',
        'overview' => 'Osaka and Higashiosaka represent Japan\'s premier center for cold heading and parts forming technology. Facilities here host heavy-tonnage parts formers from Joto Kikai Kogyo (Jyoto) with up to 290 Ton•f forging capacity.',
        'power_info' => '200V 60Hz industrial power with facility infrastructure for complete plant floor inspection.',
        'logistics' => 'Immediate proximity to Port of Osaka and Hanshin Expressway network with heavy crane transport contractors.',
    ],
    'Tokyo' => [
        'state' => 'Kanto Region, Japan',
        'estates' => 'Keihin Industrial Zone, Ota-ku Precision Workshops, Kawasaki & Edogawa Districts',
        'overview' => 'Tokyo\'s Keihin belt concentrates Japan\'s heavy Komatsu straight-side stamping presses and precision sheet metal fabrication equipment, maintained under ISO/JIS preventive inspection schedules.',
        'power_info' => '200V 50Hz Eastern Japan industrial grid with dedicated switchgear for 200-ton mechanical press stroke, hydraulic overload, and wet-clutch stop-time trials.',
        'logistics' => 'Direct links to Port of Tokyo, Port of Yokohama, and Shuto Expressway for flat-rack and 40ft open-top container ocean dispatch.',
        'sector_guide' => 'Metal stampers across Ota-ku, Shinagawa, and neighboring Kawasaki run progressive dies on Komatsu E2M/H1F/LIC presses and specialized forming units, preparing retired machines with riveted Japanese builder plates (Meiban) and transformer specifications for export to India, ASEAN, and Europe.',
        'custom_faqs' => [
            ['q' => 'What industrial machinery is stationed in Tokyo and the Keihin corridor?', 'a' => 'Tokyo listings focus on heavy Japanese Komatsu mechanical power presses and sheet metal stamping equipment maintained in Ota-ku, Edogawa, and Greater Keihin plants.'],
            ['q' => 'Does Tokyo machinery run on 50Hz power?', 'a' => 'Yes. Eastern Japan (Tokyo and Yokohama) operates on 200V 50Hz 3-phase power, matching 50Hz grids in India, Singapore, Germany, and Malaysia cleanly via a step-down isolation transformer.'],
            ['q' => 'Which port ships heavy presses purchased in Tokyo?', 'a' => 'Verified Tokyo machines load through Port of Tokyo (Oi/Aomi container piers) or neighboring Port of Yokohama for breakbulk and flat-rack ocean freight.'],
        ],
    ],
    'Yokohama' => [
        'state' => 'Kanagawa Prefecture, Japan',
        'estates' => 'Kanagawa Precision Machinery Cluster, Tsurumi, Kanazawa & Yokohama Bayfront Industrial Estates',
        'overview' => 'Yokohama is Japan\'s premier deepwater maritime engineering port hosting Naitoh precision multi-station cold headers and parts formers engineered for continuous automotive fastener production.',
        'power_info' => '200V 50Hz 3-phase Kanagawa industrial grid supporting 37 kW 4-pole high-torque cold heading main drive motors and forced oil lubrication panels.',
        'logistics' => 'Immediate proximity to Honmoku and Daikoku piers at Port of Yokohama for direct container stuffing without long inland low-bed hauls.',
        'sector_guide' => 'Fastener plants along Tsurumi and Kanazawa Bay benefit from minimal inland rigging cost—retired Naitoh cold headers and parts formers move directly from shop floor to Yokohama Port piers in VCI moisture-barrier export crating for worldwide ocean transit.',
        'custom_faqs' => [
            ['q' => 'Why source cold headers and parts formers from Yokohama?', 'a' => 'Yokohama sits directly beside Honmoku and Daikoku deepwater piers, reducing inland freight cost on heavy 15–30 ton Naitoh cold formers compared to inland prefectures.'],
            ['q' => 'What electrical specs apply to Yokohama-based cold headers?', 'a' => 'Yokohama operates on 200V 50Hz 3-phase power; international plants on 415V 50Hz pair the 37 kW main motor circuit with an appropriately rated step-down transformer.'],
            ['q' => 'Can buyers verify cut-off quill and PKO condition before export from Yokohama?', 'a' => 'Yes. After enquiry, sellers share stamped builder plates, tooling station images, and operating videos prior to container lashing at Port of Yokohama.'],
        ],
    ],
    'Shanghai' => [
        'state' => 'East China Hub, China',
        'estates' => 'East China Equipment Belt, Pudong & Jiading Industrial Zones',
        'overview' => 'Shanghai equipment corridor hosts verified Zhejiang Dingli self-propelled electric scissor lifts with 13.8m working heights.',
        'power_info' => 'Integrated 24V DC battery charging banks and hydraulic diagnostic test benches.',
        'logistics' => 'Direct dispatch through Port of Shanghai (world\'s busiest container port) with sea-freight container packing.',
    ],
    'Shijiazhuang' => [
        'state' => 'Hebei Province, China',
        'estates' => 'Hebei Automated Machinery Science & Technology Industrial Park',
        'overview' => 'Shijiazhuang machinery center features automated cartridge sealant filling and packing systems engineered by Shijiazhuang Xiaojin Machinery Manufacturing Science & Technology Co., Ltd.',
        'power_info' => '380V 50Hz 3-phase automated lines with PLC touchscreens and pneumatic pressure manifolds.',
        'logistics' => 'Direct highway access to Tianjin Port for global ocean container transport.',
    ],
    'Moutier' => [
        'state' => 'Canton of Bern, Switzerland',
        'estates' => 'Jura Precision Turning Valley, Moutier Industrial District',
        'overview' => 'Moutier is the birthplace of Swiss high-precision screw machines, home to Tornos Bechler multi-spindle automatic lathes engineered for micrometer-tolerance turning.',
        'power_info' => '400V 50Hz European precision electrical grid with clean harmonic filtering.',
        'logistics' => 'Centrally located on Swiss Trans-Jura Highway with insured overland transport to Antwerp and Rotterdam seaports.',
    ],
    'Singapore' => [
        'state' => 'Singapore',
        'estates' => 'Jurong Industrial Estate, Tuas Heavy Equipment Zone',
        'overview' => 'Singapore\'s Jurong industrial belt features heavy 300-ton to 400-ton mechanical power presses from Aida and Amada with large bolster beds, tested and prepared for regional maritime shipping.',
        'power_info' => '200V / 220V 50/60Hz heavy industrial power substations for full tonnage and emergency stop testing.',
        'logistics' => 'Connected to PSA Singapore seaport terminals for rapid flat-rack and container shipping worldwide.',
    ],
    'Okayama' => [
        'state' => 'Okayama Prefecture, Japan',
        'estates' => 'Chugoku Machine Tool Corridor, Mizushima Heavy Industrial Zone',
        'overview' => 'Okayama represents one of Japan\'s premier regions for sub-micron precision toolmaking and CNC jig boring technology, hosting Yasda YBM-640V2 ultra-rigid vertical machining centers.',
        'power_info' => '200V / 220V 50/60Hz temperature-compensated clean industrial power for sub-micron spindle runout trials.',
        'logistics' => 'Direct access to Sanyo Expressway and Port of Mizushima for crated ocean and air cargo transport.',
    ],
    'Kuala Lumpur' => [
        'state' => 'Federal Territory & Selangor, Malaysia',
        'estates' => 'Klang Valley Ground Engineering Cluster, Shah Alam & Port Klang Industrial Corridor',
        'overview' => 'Kuala Lumpur and the Klang Valley serve as Malaysia\'s geotechnical machinery hub, hosting heavy deep vibrator crawler rigs and vibro hangers maintained by international engineering leader Keller.',
        'power_info' => 'Heavy diesel hydraulic test benches and 415V 50Hz 3-phase yard power for continuous winch and crawler drive diagnostics.',
        'logistics' => 'Immediate highway links to Port Klang (Westports and Northport) for heavy RORO and flat-rack ocean shipping across Southeast Asia and globally.',
    ],
    'Düsseldorf' => [
        'state' => 'North Rhine-Westphalia, Germany',
        'estates' => 'Rhine-Ruhr Heavy Machine Tool Belt, Düsseldorf & Neuss Industrial Area',
        'overview' => 'Düsseldorf is the historic engineering hub for German heavy machinery manufacturing, home to Wotan-Werke heavy internal cylindrical grinders designed for large-diameter deep bore machining.',
        'power_info' => '400V 50Hz European industrial grid with dedicated hydraulic and spindle test switchgear.',
        'logistics' => 'Direct access to Autobahn A46 / A52 and Rhine river barge terminals connecting to Rotterdam and Antwerp seaports.',
    ],
    'Kaohsiung' => [
        'state' => 'Southern Taiwan Heavy Industrial Zone, Taiwan',
        'estates' => 'Kaohsiung Global Fastener Machinery Corridor, Gangshan & Benzhou Industrial Parks',
        'overview' => 'Kaohsiung and Gangshan form the world\'s densest fastener manufacturing cluster, hosting high-performance bolt cold formers and parts headers by Chun Zu Machinery Industry Co., Ltd.',
        'power_info' => '220V / 380V 60Hz high-capacity industrial power for multi-station wire feeding and forging stroke load tests.',
        'logistics' => 'Direct access to Port of Kaohsiung (Taiwan\'s largest deepwater port) with turnkey container stuffing and sea freight.',
    ],
    'Taichung' => [
        'state' => 'Central Taiwan Precision Machinery Belt, Taiwan',
        'estates' => 'Taichung Precision Machinery Innovation Park, Taichung Harbor Zone',
        'overview' => 'Taichung is Taiwan\'s global capital for precision metal forming and multislide machinery, hosting TS Precision PROFORMA NF-40 multislide strip forming systems.',
        'power_info' => '220V 60Hz stable industrial power for 4-slide synchronized cam rotation and material feed cycle tests.',
        'logistics' => 'Direct highway links to Port of Taichung and Taiwan High Speed Rail freight hubs.',
    ],
    'Incheon' => [
        'state' => 'Incheon Metropolitan City, South Korea',
        'estates' => 'Incheon Industrial Fastener Belt, Namdong Industrial Complex',
        'overview' => 'Incheon is South Korea\'s leading industrial manufacturing cluster for high-speed multi-station cold formers and precision parts heading equipment engineered by Jinu Precision.',
        'power_info' => '220V / 380V 60Hz high-capacity clean industrial power for continuous multi-station heading trials.',
        'logistics' => 'Direct connection to Port of Incheon container terminals and Incheon International Airport for heavy machinery sea and air freight.',
    ],
    'Kanagawa' => [
        'state' => 'Kanagawa Prefecture, Japan',
        'estates' => 'Keihin Industrial Zone, Kawasaki & Sagamihara Machinery Corridor',
        'overview' => 'Kanagawa Prefecture is renowned for heavy engineering and precision metal forming technology, housing verified high-speed cold headers and industrial stamping equipment.',
        'power_info' => '200V 50Hz high-stability industrial power grid with dedicated test load connections.',
        'logistics' => 'Adjacent to Port of Yokohama and Tomei Expressway for expedited global export packing and shipping.',
    ],
    'Mulfingen' => [
        'state' => 'Baden-Württemberg, Germany',
        'estates' => 'Hohenlohe Precision Engineering Corridor, Southwestern Germany',
        'overview' => 'Mulfingen and the Baden-Württemberg region are the global standard for precision electromechanical systems and automated motor manufacturing equipment, home to heritage builders ebm-papst.',
        'power_info' => '400V 50Hz 3-phase European standard precision industrial grid.',
        'logistics' => 'Centrally connected to A81 Autobahn and Stuttgart freight transport hubs for seamless overland and ocean export.',
    ],
    'Ishikawa' => [
        'state' => 'Hokuriku Region, Japan',
        'estates' => 'Ishikawa Machine Tool Corridor, Kanazawa Industrial Zone',
        'overview' => 'Ishikawa Prefecture has a distinguished legacy of heavy forging and machine tool manufacturing, supporting verified mechanical power presses and forming machinery.',
        'power_info' => '200V 60Hz robust industrial power grid.',
        'logistics' => 'Direct access to Port of Kanazawa and Hokuriku Expressway for breakbulk and container cargo.',
    ],
    'Aichi' => [
        'state' => 'Chukyo Region, Japan',
        'estates' => 'Greater Nagoya Heavy Automotive and Forming Belt',
        'overview' => 'Aichi Prefecture is Japan\'s industrial manufacturing heartland, boasting the world\'s densest concentration of metal stamping presses, cold formers, and precision machine tools.',
        'power_info' => '200V / 220V 60Hz industrial power with dual-feed substations.',
        'logistics' => 'Connected directly to Port of Nagoya with specialized heavy crane loading berths.',
    ],
    'Como' => [
        'state' => 'Lombardy, Italy',
        'estates' => 'Como Silk & Textile Equipment Cluster, Northern Italy',
        'overview' => 'Como is the historic global capital for high-end silk, textile printing, and fabric finishing technology, hosting cutting-edge digital textile printing machinery by MS Printing Solutions.',
        'power_info' => '400V 50Hz 3-phase European standard grid with dedicated industrial transformer feeds.',
        'logistics' => 'Direct highway links to Milan Malpensa cargo airport and Genoa seaport container terminals.',
    ],
    'Kyoto' => [
        'state' => 'Kansai Region, Japan',
        'estates' => 'Kyoto Advanced Machinery Corridor & Minami Industrial Zone',
        'overview' => 'Kyoto is an elite engineering and precision machine tool center in Japan, home to cold forging pioneer Sakamura Machine Co., Ltd. producing high-speed multi-station bolt formers.',
        'power_info' => '200V / 220V 60Hz high-stability industrial power grid with heavy forging test circuits.',
        'logistics' => 'Direct connection to Meishin Expressway and Port of Osaka for ocean container transport.',
    ],
    'Shenzhen' => [
        'state' => 'Guangdong Province, China',
        'estates' => 'Baoan & Guangming Advanced Precision CNC Equipment Corridor',
        'overview' => 'Shenzhen is China\'s premier high-tech and CNC machine tool manufacturing metropolis, hosting high-speed drilling, tapping, and milling machining centers by Shenzhen Taide CNC Machinery.',
        'power_info' => '380V 50Hz 3-phase clean industrial power with spindle test benches.',
        'logistics' => 'Direct access to Yantian and Shekou deepwater container ports for worldwide sea freight.',
    ],
    'Ningbo' => [
        'state' => 'Zhejiang Province, China',
        'estates' => 'Ningbo Global Plastics Machinery Park, Beilun Industrial Zone',
        'overview' => 'Ningbo is universally recognized as the world\'s plastic injection molding machinery capital, housing the headquarters and premier manufacturing plants of Haitian Plastics Machinery Group.',
        'power_info' => '380V 50Hz high-capacity electrical substations for continuous toggle clamp and injection load testing.',
        'logistics' => 'Immediate proximity to Port of Ningbo-Zhoushan (world\'s top cargo volume seaport) for container shipping.',
    ],
    'Chennai' => [
        'state' => 'Tamil Nadu, India',
        'estates' => 'Ambattur Industrial Estate, Guindy, Sriperumbudur & Oragadam Automotive Corridor',
        'overview' => 'Chennai is South Asia\'s premier automotive and industrial fastener manufacturing hub, hosting high-tonnage multi-die cold forging headers, Sakamura bolt formers, and heavy stamping presses ready for local inspection.',
        'power_info' => '415V 50Hz 3-phase industrial grid with VFD test drives for live under-power trials.',
        'logistics' => 'Direct highway access to Chennai Port and Kamarajar Port (Ennore) for domestic heavy trailer haulage and export containerization.',
        'preferred_categories' => ['Cold Formers & Headers', 'Presses & Stamping', 'CNC Machining Centers'],
        'sector_guide' => 'Manufacturers across Ambattur, Thirumazhisai, Maraimalai Nagar, Sriperumbudur, and Oragadam rely on multi-station cold forging machines, transfer headers, mechanical stamping presses (200T–500T), and precision CNC machining centers to supply Tier-1 automotive OEMs and structural fastener exporters.',
    ],
    'Pune' => [
        'state' => 'Maharashtra, India',
        'estates' => 'Chakan MIDC Phase I-IV, Pimpri-Chinchwad (PCMC), Bhosari MIDC, Talegaon & Ranjangaon',
        'overview' => 'Pune is India\'s leading automotive engineering, sheet metal stamping, and precision forging hub. Industrial buyers across Chakan, Bhosari, and Pimpri-Chinchwad source used mechanical power presses, CNC machining centers, cold headers, and cylindrical grinders for Tier-1 OEM supply chains.',
        'power_info' => '415V 50Hz 3-phase MSEDCL high-tension industrial power lines engineered for 200T–630T stamping presses and servo CNC cells.',
        'logistics' => 'Direct connectivity via Mumbai–Pune Expressway to Jawaharlal Nehru Port (JNPT / Nhava Sheva) and Panvel ICD for imported container clearing and flat-rack trailer transport.',
        'preferred_categories' => ['Presses & Stamping', 'Cold Formers & Headers', 'CNC Machining Centers', 'Grinding Machines'],
        'sector_guide' => 'Pune\'s PCMC, Chakan, Talegaon, and Ranjangaon automotive corridors drive strong demand for Komatsu and Amada straight-side stamping presses, 5-die cold forging headers for chassis fasteners, Yasda/YCM CNC centers for die-mould machining, and heavy cylindrical grinders.',
        'custom_faqs' => [
            ['q' => 'How can buyers in Pune (Chakan & Bhosari MIDC) inspect or import listed machinery?', 'a' => 'Submit a direct enquiry on any domestic machine (such as our verified Chennai plant inventory) or overseas port-ready listing to schedule live under-power video inspections, builder plate verification, and trailer or JNPT Nhava Sheva container dispatch to Pune.'],
            ['q' => 'Which industrial machines are most in demand across Pune MIDC hubs?', 'a' => 'Automotive Tier-1 suppliers in Pimpri-Chinchwad, Chakan, and Ranjangaon actively source 200T–630T mechanical power presses, CNC vertical machining centers, multi-die cold formers, and precision cylindrical grinders.'],
            ['q' => 'How are imported used CNCs and presses cleared for delivery to Pune?', 'a' => 'International machinery from Japan, Germany, Switzerland, Taiwan, or China typically ships into JNPT (Nhava Sheva) Port near Navi Mumbai, just ~130 km from Chakan and Bhosari MIDC via low-bed hydraulic trailer.'],
            ['q' => 'Can Pune factory owners list surplus machinery on Joule Machine Hub for free?', 'a' => 'Yes. Sellers in Pune and Maharashtra can register and upload verified surplus presses, CNCs, or forging equipment directly from their shop floor with our 3-month free listing offer.'],
        ],
    ],
    'Bengaluru' => [
        'state' => 'Karnataka, India',
        'estates' => 'Peenya Industrial Area Phase I-IV, Bommasandra, Jigani, Whitefield & Bidadi Industrial Corridor',
        'overview' => 'Bengaluru is India\'s capital for precision CNC machining, aerospace subcontracting, and sub-micron die and mould tooling. Machine shops in Peenya, Bommasandra, and Bidadi actively source Yasda CNC jig borers, YCM machining centers, Swiss multi-spindle lathes, and electrical testing systems.',
        'power_info' => '415V 50Hz regulated BESCOM 3-phase feeds paired with voltage stabilizers and servo drives for micrometer CNC repeatability.',
        'logistics' => 'Seamless multimodal rail/highway dispatch via ICD Whitefield and seaport access through Chennai Port and Mangalore Port for containerized machinery delivery.',
        'preferred_categories' => ['CNC Machining Centers', 'Lathes & Turning', 'Grinding Machines', 'Testing & Inspection'],
        'sector_guide' => 'Across Peenya Industrial Estate (one of Asia\'s largest SME precision hubs), Bommasandra, Jigani, and Bidadi, aerospace, defence, and electronics toolmakers seek ultra-rigid Japanese and Taiwanese CNC VMCs, Swiss automatic screw machines, and cylindrical grinders.',
        'custom_faqs' => [
            ['q' => 'What CNC and precision machinery can Bengaluru manufacturers source on Joule Machine Hub?', 'a' => 'Peenya, Bommasandra, and Bidadi shops can enquire on verified Yasda sub-micron CNC jig borers, YCM and Taide vertical machining centers, Tornos multi-spindle automatic lathes, and precision cylindrical grinders.'],
            ['q' => 'Which port and ICD hubs serve machinery imports for Bengaluru factories?', 'a' => 'Machinery imported from Japan, Switzerland, Germany, or Taiwan clears via Chennai Port or Krishnapatnam/Mangalore into ICD Whitefield for crane-assisted floor installation in Peenya and Bommasandra.'],
            ['q' => 'Are power-run tests and OEM nameplate photos available before dispatch?', 'a' => 'Yes. Buyers receive stamped OEM builder plates, spindle runout details, and live operating videos before arranging plant inspections or commercial transport to Bengaluru.'],
            ['q' => 'Can Bengaluru machine tool owners list used CNC equipment for sale?', 'a' => 'Yes. Bengaluru machinery owners and dealers can publish detailed machine specs and photos to connect directly with verified buyers across India and worldwide.'],
        ],
    ],
    'Coimbatore' => [
        'state' => 'Tamil Nadu, India',
        'estates' => 'Kurichi SIDCO, Peelamedu, Arasur, Sulur, Malumichampatti & Neelambur Engineering Estates',
        'overview' => 'Coimbatore is South India\'s powerhouse for precision pump shafts, valves, textile spares, and turned automotive components. Engineering plants across Kurichi SIDCO, Peelamedu, and Arasur source multi-spindle automatic lathes, CNC machining centers, and cylindrical grinders.',
        'power_info' => '415V 50Hz 3-phase TANGEDCO industrial feeders with compressed air lines suited for high-speed CNC turning and grinding.',
        'logistics' => 'Overnight domestic highway transport from Chennai (~500 km) and container import connectivity via Cochin (Kochi), Tuticorin, and Chennai seaports.',
        'preferred_categories' => ['Lathes & Turning', 'CNC Machining Centers', 'Grinding Machines', 'Presses & Stamping'],
        'sector_guide' => 'Coimbatore precision jobbers in SIDCO Kurichi, Peelamedu, Ganapathy, and Arasur run multi-shift pump, foundry, and automotive valve lines requiring Tornos Swiss lathes, Japanese VMC machining centers, cylindrical bore grinders, and reliable stamping presses.',
        'custom_faqs' => [
            ['q' => 'Which machines fit Coimbatore pump, valve, and auto component factories?', 'a' => 'Coimbatore units regularly source Tornos Bechler multi-spindle automatic lathes, CNC machining centers, Wotan precision cylindrical grinders, and cold forging headers from our verified catalog.'],
            ['q' => 'How quickly can verified domestic machines in Tamil Nadu reach Coimbatore?', 'a' => 'Equipment stocked in Chennai is roughly 7–9 hours by heavy trailer via NH-544/NH-48, enabling rapid physical plant visits and quick road haulage to Kurichi SIDCO or Arasur.'],
            ['q' => 'Which seaports support global machine imports into Coimbatore?', 'a' => 'Import containers from Europe, Japan, Taiwan, or China clear cleanly through Kochi (Cochin), Tuticorin, or Chennai Port directly into Coimbatore industrial zones.'],
            ['q' => 'Can Coimbatore foundry and CNC plant owners sell idle machines here?', 'a' => 'Yes. Register as a seller in minutes to upload up to 5 photos per listing and receive direct buyer enquiries with zero listing fee during our 3-month offer.'],
        ],
    ],
    'Mumbai' => [
        'state' => 'Maharashtra, India',
        'estates' => 'Navi Mumbai TTC Industrial Area, Rabale, Turbhe, Thane-Belapur, Taloja & Vasai-Palghar MIDC',
        'overview' => 'Mumbai and the Navi Mumbai–Thane–Taloja industrial corridor serve as Western India\'s central machinery import gateway and fabrication hub. Manufacturers procure heavy stamping presses, plastic injection molding systems, scissor lifts, and CNC equipment through JNPT.',
        'power_info' => '415V 50Hz 3-phase MSEDCL / Tata Power industrial connections suitable for heavy hydraulic clamping and mechanical press lines.',
        'logistics' => 'Direct doorstep proximity to Jawaharlal Nehru Port (JNPT / Nhava Sheva) and Mumbai Port for fast custom clearance of breakbulk, ODC, and 40ft container machinery.',
        'preferred_categories' => ['Presses & Stamping', 'Plastic & Moulding', 'Lifts & Access Equipment', 'CNC Machining Centers'],
        'sector_guide' => 'Manufacturers across Rabale TTC, Mahape, Taloja MIDC, Ambernath, Bhiwandi, and Vasai benefit from immediate port access for importing Japanese Amada/Aida stamping presses, Haitian servo injection molding machines, and warehouse access equipment.',
        'custom_faqs' => [
            ['q' => 'Why is Mumbai / Navi Mumbai ideal for importing used Japanese or European machinery?', 'a' => 'JNPT (Nhava Sheva) sits minutes from Taloja and TTC Navi Mumbai industrial estates, cutting inland port drayage costs for heavy presses, molding machines, and flat-rack equipment.'],
            ['q' => 'What machinery sectors do Mumbai, Thane, and Vasai buyers source most?', 'a' => 'Key demand covers mechanical power presses (80T–500T), servo plastic injection molding machines, electric scissor lifts for warehouses, and packaging/filling automation.'],
            ['q' => 'Does Joule Machine Hub connect directly with machine owners before port dispatch?', 'a' => 'Yes. Submit an enquiry on any verified machine to connect with the listing seller for operating videos, builder plates, and agreed pre-shipment inspections.'],
            ['q' => 'Can Maharashtra dealers or factories list used equipment for export or domestic sale?', 'a' => 'Yes. List verified used industrial machines directly through the seller portal to attract both domestic Indian plants and international container buyers.'],
        ],
    ],
    'Delhi' => [
        'state' => 'Delhi NCR, India',
        'estates' => 'Okhla Industrial Estate, Bawana DSIIDC, Naraina, Mayapuri, Patparganj & Mundka',
        'overview' => 'Delhi NCR\'s manufacturing hubs across Okhla, Bawana, Naraina, and Mayapuri supply electrical switchgears, hardware stampings, commercial printing, and consumer packaging across North India using multislide strip formers, stamping presses, and industrial printers.',
        'power_info' => '415V 50Hz 3-phase industrial connections tailored for sheet metal presses, servo feeders, and automated printing/filling lines.',
        'logistics' => 'Direct dry-port container rail clearance at ICD Tughlakabad (TKD) and ICD Patparganj connected to Mundra & Pipavav Western seaports.',
        'preferred_categories' => ['Wire & Strip Forming', 'Presses & Stamping', 'Industrial Printing Machinery', 'Filling & Packaging'],
        'sector_guide' => 'Electrical clip makers in Okhla and Bawana seek TS Precision multislide strip formers and high-speed stamping presses, while print and packaging units in Patparganj and Naraina procure wide-format solvent printers and automated cartridge/liquid filling machinery.',
        'custom_faqs' => [
            ['q' => 'Which used machines are popular in Okhla, Bawana, and Mayapuri industrial estates?', 'a' => 'Delhi manufacturers actively source TS Precision strip forming machines, high-speed stamping presses, wide-format solvent/textile printers, and automated cartridge filling machinery.'],
            ['q' => 'How are overseas machine imports cleared into Delhi NCR factories?', 'a' => 'Import containers arrive through Mundra or Pipavav seaports and move directly by dedicated rail corridor to ICD Tughlakabad (TKD) or ICD Patparganj for local unloading.'],
            ['q' => 'Can North Indian buyers inspect domestic machines like Chennai Sakamura forging lines?', 'a' => 'Yes. Any verified domestic unit can be inspected in person by appointment or verified with live under-power video before interstate trailer booking to Delhi NCR.'],
            ['q' => 'Is price negotiation handled directly with the equipment seller?', 'a' => 'All equipment displays Price on Enquiry so qualified buyers in Delhi NCR submit exact requirements directly to receive verified seller quotations.'],
        ],
    ],
    'Ahmedabad' => [
        'state' => 'Gujarat, India',
        'estates' => 'Vatva GIDC, Naroda GIDC, Odhav, Changodar, Bavla & Sanand Automotive GIDC',
        'overview' => 'Ahmedabad is Gujarat\'s premier center for plastic injection molding, chemical/sealant packaging, textile engineering, and automotive manufacturing across Vatva, Changodar, Odhav, and Sanand GIDC estates.',
        'power_info' => '415V 50Hz continuous-duty Torrent Power / UGVCL industrial supply ideal for multi-shift servo injection molding and automated packaging.',
        'logistics' => 'Direct highway freight connectivity to Mundra Port, Pipavav Port, and Kandla Port via NH-47 / NH-48 container corridors.',
        'preferred_categories' => ['Plastic & Moulding', 'Filling & Packaging', 'Industrial Printing Machinery', 'Presses & Stamping'],
        'sector_guide' => 'Plastics processors in Vatva, Naroda, and Changodar source Haitian Mars II and Ferromatik Milacron injection molding machines (120T–1000T), while adhesive and chemical packagers procure automated filling lines and industrial printing systems.',
        'custom_faqs' => [
            ['q' => 'Which plastic molding and packaging machines can Ahmedabad buyers enquire on?', 'a' => 'Gujarat processors in Vatva, Odhav, and Changodar regularly enquire on verified Haitian MA1200II/MA1600II servo injection molding machines, Ferromatik Milacron 1000T presses, and Xiaojin filling lines.'],
            ['q' => 'Which Gujarat ports handle sea-freight container delivery to Ahmedabad GIDC?', 'a' => 'Mundra Port, Pipavav Port, and Hazira/Kandla Port provide rapid container clearance via dedicated freight corridors straight to Sanand, Changodar, and Vatva GIDC.'],
            ['q' => 'Are KEBA controller, clamp tonnage, and servo motor details available?', 'a' => 'Yes. Each verified listing specifies shot/clamp specifications, year of manufacture, controller platform, and factory condition with real shop-floor photography.'],
            ['q' => 'How can GIDC plant owners in Ahmedabad post surplus machines for sale?', 'a' => 'Create a free seller account to upload verified used plastics, packaging, or metalworking machinery and reach global and Indian buyers.'],
        ],
    ],
    'Rajkot' => [
        'state' => 'Gujarat, India',
        'estates' => 'Shapar-Veraval GIDC, Metoda GIDC, Aji Industrial Estate & Lodhika Forging Cluster',
        'overview' => 'Rajkot is Saurashtra\'s powerhouse for high-precision machine tools, fasteners, brass parts, bearings, and heavy casting machining across Shapar-Veraval, Metoda, and Aji GIDC.',
        'power_info' => '415V 50Hz 3-phase PGVCL industrial substations powering multi-die cold headers, cylindrical grinders, and CNC turning centers.',
        'logistics' => 'Close coastal proximity to Pipavav Port (~180 km), Mundra Port (~250 km), and Kandla Port for cost-effective container haulage.',
        'preferred_categories' => ['Cold Formers & Headers', 'Grinding Machines', 'CNC Machining Centers', 'Lathes & Turning'],
        'sector_guide' => 'Bearing, fastener, and investment-casting plants in Shapar-Veraval and Metoda GIDC actively procure Chun Zu and Sakamura cold bolt/parts formers, Wotan cylindrical bore grinders, and rigid CNC machining centers with direct access to Saurashtra seaports.',
        'custom_faqs' => [
            ['q' => 'What cold heading and grinding machinery is suited for Rajkot GIDC plants?', 'a' => 'Fastener and bearing makers in Shapar-Veraval and Metoda source Chun Zu CBF-35S bolt formers, Sakamura BPF-540/BP-450S cold headers, Daido/Jyoto formers, and Wotan cylindrical grinders.'],
            ['q' => 'Can Rajkot fastener buyers purchase the verified Chennai Sakamura BPF-540?', 'a' => 'Yes. The 1992/06 refurbished Sakamura BPF-540 (23mm, 220T, 120 PPM) located in Chennai features a live running video and can be inspected before road transport to Rajkot.'],
            ['q' => 'Which seaports are closest for importing machinery to Shapar-Veraval and Metoda?', 'a' => 'Port Pipavav and Mundra Port sit within easy highway trucking distance of Rajkot, making overseas machinery import logistics highly economical.'],
            ['q' => 'How do Rajkot machine owners enquire or list factory equipment?', 'a' => 'Buyers click Enquire Now on any unit for direct quotes, while Rajkot sellers can post idle CNCs, headers, or grinders via our free listing offer.'],
        ],
    ],
    'Ludhiana' => [
        'state' => 'Punjab, India',
        'estates' => 'Focal Point Phase I-VIII, G.T. Road Industrial Area, Dhandari Kalan, Gill Road & Kanganwal',
        'overview' => 'Ludhiana is India\'s largest industrial hub for automotive fasteners, high-tensile bolts, bicycle components, and cold forged auto spares, anchored by Focal Point and Dhandari Kalan fastener plants.',
        'power_info' => '415V 50Hz 3-phase PSPCL heavy forging feeders supporting 75 kW multi-station cold headers and automated wire drawing uncoilers.',
        'logistics' => 'Direct rail-linked dry port at ICD Ludhiana (Dhandari Kalan) connecting seamlessly to Mundra & Pipavav Ports and GT Road GT-1 highway corridor.',
        'preferred_categories' => ['Cold Formers & Headers', 'Presses & Stamping', 'Wire & Strip Forming', 'CNC Machining Centers'],
        'sector_guide' => 'Ludhiana\'s world-famous Focal Point fastener and auto-part producers rely heavily on Japanese and Taiwanese 5-die/6-die cold parts formers (Sakamura, Jyoto, Jinu Precision, Naitoh, Chun Zu) and heavy stamping presses delivered directly into ICD Dhandari Kalan.',
        'custom_faqs' => [
            ['q' => 'Which cold headers and bolt formers match Ludhiana Focal Point fastener lines?', 'a' => 'Ludhiana manufacturers actively buy Sakamura BPF-540 (23mm 5-die) and BP-450S formers, Jinu PF-615L 6-station formers, Jyoto NS5/NS6 long-parts formers, and Chun Zu CBF-35S bolt formers.'],
            ['q' => 'How are heavy cold forging machines delivered into Ludhiana?', 'a' => 'Domestic Indian machinery such as our Chennai Sakamura BPF-540 moves via multi-axle hydraulic trailer on NH-44, while imported units arrive directly at ICD Ludhiana (Dhandari Kalan) via Mundra Port.'],
            ['q' => 'Do listings include wire diameter, stations, and PPM production rates?', 'a' => 'Yes. Every cold former and transfer header listing details wire diameter capacity, station count, cutting/shaft length, press tonnage, motor kW, and under-power test notes.'],
            ['q' => 'Can Ludhiana fastener manufacturers sell surplus headers or presses here?', 'a' => 'Yes. Register free to list used headers, thread rollers, or stamping presses directly to domestic Indian and global fastener manufacturers.'],
        ],
    ],
    'Faridabad' => [
        'state' => 'Haryana (Delhi NCR), India',
        'estates' => 'IMT Faridabad, Sector 24, Sector 25, DLF Industrial Area, Mujesar & Ballabgarh Cluster',
        'overview' => 'Faridabad is one of North India\'s densest sheet metal stamping, die-casting, tractor component, and auto-ancillary hubs, with thousands of presses operating across IMT Faridabad, Sector 24, and Ballabgarh.',
        'power_info' => '415V 50Hz 3-phase DHBVN industrial power supply engineered for heavy flywheel stamping presses and multi-station transfer lines.',
        'logistics' => 'Immediate highway access to NH-19 (Mathura Road), KMP Expressway, and ICD Faridabad / ICD Ballabgarh dry ports linked to Mundra and Pipavav seaports.',
        'preferred_categories' => ['Presses & Stamping', 'Cold Formers & Headers', 'CNC Machining Centers', 'Grinding Machines'],
        'sector_guide' => 'Tractor, two-wheeler, and sheet-metal vendors in IMT Faridabad, Sector 24, and Ballabgarh prioritize high-rigidity Komatsu (200T–630T), Aida, Amada, Kyori, and Yamada Dobby mechanical stamping presses as well as multi-die cold forging lines.',
        'custom_faqs' => [
            ['q' => 'What types of presses and machinery do Faridabad auto-ancillary plants buy?', 'a' => 'IMT Faridabad and Sector 24 units demand Komatsu E2M/E2W/H1F/LIC630 presses, Amada PDL-300 presses, Aida 400T–500T stamping presses, Kyori high-speed presses, and cold headers.'],
            ['q' => 'Which ICD dry ports connect Faridabad factories to global ports?', 'a' => 'Heavy containers shipped through Mundra or Pipavav seaports clear rapidly via ICD Faridabad (Piyala) and ICD Ballabgarh right next to IMT Faridabad.'],
            ['q' => 'Are wet-clutch presses and press tonnage details verified before enquiry?', 'a' => 'Each listing provides manufacturer nameplate specs, bolster area, stroke length, SPM range, and slide adjustment details verified with seller documentation.'],
            ['q' => 'How do Faridabad sellers advertise idle stamping presses on Joule Machine Hub?', 'a' => 'Sign up for a free seller account to upload photos, machine specifications, and inspection notes to connect directly with qualified plant buyers.'],
        ],
    ],
];

$profile = $cityProfiles[$cityName] ?? $cityProfiles['Nagoya'];

// Fallback recommendations when a newer industrial city hub currently has 0 local on-site stock
// Strictly tailored per city preferred categories with deterministic city-hash ordering (zero identical grids across cities)
$isLocalStock = !empty($cityMachines);
$displayMachines = $cityMachines;
if (!$isLocalStock) {
    $prefCats = array_map('strtolower', $profile['preferred_categories'] ?? []);
    $citySeed = crc32(strtolower($cityName));
    $candidatePool = array_values(array_filter($machines, function ($m) use ($selectedCategory) {
        if ($selectedCategory !== 'All Categories' && (!isset($m['category']) || strtolower($m['category']) !== strtolower($selectedCategory))) return false;
        return true;
    }));
    usort($candidatePool, function ($a, $b) use ($prefCats, $citySeed, $countryName) {
        $aCatIdx = array_search(strtolower($a['category'] ?? ''), $prefCats, true);
        $bCatIdx = array_search(strtolower($b['category'] ?? ''), $prefCats, true);
        $aTier = ($aCatIdx === false) ? 99 : $aCatIdx;
        $bTier = ($bCatIdx === false) ? 99 : $bCatIdx;
        // Prioritize primary preferred category match first, then city-unique spread across matches
        if ($aTier !== $bTier) return $aTier <=> $bTier;
        $aDom = (strtolower(trim($a['country'] ?? '')) === strtolower(trim($countryName))) ? 1 : 0;
        $bDom = (strtolower(trim($b['country'] ?? '')) === strtolower(trim($countryName))) ? 1 : 0;
        if ($aTier === 0 && $aDom !== $bDom) return $bDom <=> $aDom;
        $ha = crc32(($a['id'] ?? '') . ':' . $citySeed);
        $hb = crc32(($b['id'] ?? '') . ':' . $citySeed);
        return $ha <=> $hb;
    });
    // Pick up to 3 diverse category matches so every zero-stock city presents a unique curated selection
    $picked = [];
    $seenCats = [];
    foreach ($candidatePool as $cand) {
        $ck = strtolower($cand['category'] ?? '');
        if (!isset($seenCats[$ck])) {
            $picked[] = $cand;
            $seenCats[$ck] = true;
            if (count($picked) >= 3) break;
        }
    }
    if (count($picked) < 3) {
        foreach ($candidatePool as $cand) {
            if (!in_array($cand, $picked, true)) {
                $picked[] = $cand;
                if (count($picked) >= 3) break;
            }
        }
    }
    $displayMachines = $picked;
}

// SEO Setup
$canonicalBase = 'https://joulemachinehub.com';
$canonicalUrl = $canonicalBase . '/' . ltrim(getCityUrl($cityName), '/');
$pageTitle = !empty($cityData['meta_title']) ? $cityData['meta_title'] : ("Used & New Industrial Machinery in " . $cityName . " | Joule Machine Hub");
$pageDesc = !empty($cityData['meta_desc']) ? $cityData['meta_desc'] : ("Buy verified used and new machinery in " . $cityName . ", " . $countryName . ".");
$pageKeywords = "used machinery " . strtolower($cityName) . ", new industrial machinery " . strtolower($cityName) . ", used industrial equipment " . strtolower($cityName) . ", " . strtolower($specialty) . " " . strtolower($cityName);
$geoPlacename = $cityName . ", " . $countryName;
$geoRegion = $cityData['country_code'];
$ogTitle = $pageTitle;
$ogDesc = $pageDesc;
$ogImage = $canonicalBase . '/' . ltrim($cityData['image'], '/');
$ogType = "website";
$isCityFiltered = ($selectedCategory !== 'All Categories' || $sortBy !== 'featured');
$pageRobots = $isCityFiltered
    ? 'noindex, follow'
    : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';

$regionEeat = file_exists(__DIR__ . '/data/region_eeat.php') ? require __DIR__ . '/data/region_eeat.php' : [];
$eeatMeta = $regionEeat['meta'] ?? [];
$cityEeat = $regionEeat['cities'][$cityName] ?? [];
$countryEeat = $regionEeat['countries'][$countryName] ?? [];
$eeatLastModified = date('Y-m-d', max((int)@filemtime(__FILE__), (int)@filemtime(__DIR__ . '/data/machines.php'), (int)@filemtime(__DIR__ . '/data/region_eeat.php')));

// City FAQs (City-specific FAQs for Indian hubs + region E-E-A-T FAQs for global hubs)
$cityFaqs = !empty($profile['custom_faqs']) ? $profile['custom_faqs'] : [
    [
        'q' => "Where can I physically inspect used or new machines in {$cityName}?",
        'a' => "Listed machines in {$cityName} are stationed across {$profile['estates']}. After submitting an enquiry on Joule Machine Hub, buyers coordinate physical dry-runs and nameplate verification directly with the seller."
    ],
    [
        'q' => "What technical checkpoints apply before buying machinery from {$cityName}, {$countryName}?",
        'a' => !empty($cityEeat['inspection_tips'])
            ? implode(' ', $cityEeat['inspection_tips'])
            : "Verify stamped builder nameplates, controller hours, and under-power video footage matching {$profile['power_info']}."
    ],
    [
        'q' => "What electrical voltage and seaport logistics apply for {$cityName}?",
        'a' => $profile['power_info'] . ' Export & dispatch routing: ' . $profile['logistics']
    ],
    [
        'q' => "How does Joule Machine Hub ensure listing trust and pricing transparency in {$cityName}?",
        'a' => trim(($eeatMeta['methodology_summary'] ?? '') . ' ' . ($eeatMeta['independence_statement'] ?? ''))
    ]
];

$schemaList = $isLocalStock ? $cityMachines : $displayMachines;

// JSON-LD Schema (Organization + WebSite + CollectionPage + BreadcrumbList + ItemList + Product Reviews + FAQPage)
if (!function_exists('getJmhOrganizationGraphNodes')) {
    require_once __DIR__ . '/includes/machine_template.php';
}
// Only emit Product Review JSON-LD + carousel for cities with actual local on-site stock (prevents duplicate review schema across zero-stock cities)
$citySpotlightMachine = null;
$cityReviewBundle = null;

$cityGraphNodes = [
    ...getJmhOrganizationGraphNodes($canonicalBase),
    [
        '@type' => 'CollectionPage',
        '@id' => $canonicalUrl . '#webpage',
        'name' => $pageTitle,
        'description' => $pageDesc,
        'url' => $canonicalUrl,
        'inLanguage' => 'en',
        'dateModified' => $eeatLastModified,
        'author' => ['@id' => $canonicalBase . '/#organization'],
        'publisher' => ['@id' => $canonicalBase . '/#organization'],
        'isPartOf' => ['@id' => $canonicalBase . '/#website']
    ],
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
                'name' => 'Cities',
                'item' => $canonicalBase . '/sitemap.php'
            ],
            [
                '@type' => 'ListItem',
                'position' => 3,
                'name' => $cityName . ' Hub',
                'item' => $canonicalUrl
            ]
        ]
    ],
    [
        '@type' => 'ItemList',
        'name' => $isLocalStock ? ('Available Machinery in ' . $cityName) : ('Verified Machinery Dispatchable to ' . $cityName . ', ' . $countryName),
        'numberOfItems' => count($schemaList),
        'itemListElement' => array_values(array_map(function($m, $pos) use ($canonicalBase) {
            return [
                '@type' => 'ListItem',
                'position' => $pos + 1,
                'name' => ($m['year'] ? $m['year'] . ' ' : '') . ($m['title'] ?? ''),
                'url' => $canonicalBase . '/' . ltrim(getMachineUrl($m), '/'),
                'image' => !empty($m['images'][0]) ? ($canonicalBase . '/' . ltrim($m['images'][0], '/')) : null
            ];
        }, array_slice($schemaList, 0, 10), array_keys(array_slice($schemaList, 0, 10))))
    ],
    [
        '@type' => 'FAQPage',
        'mainEntity' => array_map(function($f) {
            return [
                '@type' => 'Question',
                'name' => $f['q'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $f['a']
                ]
            ];
        }, $cityFaqs)
    ]
];

if ($cityReviewBundle) {
    $cityGraphNodes[] = $cityReviewBundle['schema'];
}

$jsonLd = [
    '@context' => 'https://schema.org/',
    '@graph' => $cityGraphNodes
];

require_once __DIR__ . '/includes/header.php';
?>

<!-- BREADCRUMBS -->
<div class="bg-white border-b border-slate-200 py-3 px-4">
  <div class="max-w-7xl mx-auto flex items-center flex-wrap gap-2 text-xs text-slate-500">
    <a href="/" class="hover:text-joule-brightblue font-bold flex items-center gap-1">
      <i class="fa-solid fa-house text-slate-400 text-[10px]"></i>
      <span>Home</span>
    </a>
    <span class="text-slate-300">/</span>
    <a href="/sitemap.php" class="hover:text-joule-brightblue font-medium">Manufacturing Hubs</a>
    <span class="text-slate-300">/</span>
    <span class="text-slate-900 font-black flex items-center gap-1.5">
      <?php echo getCountryFlagHtml($countryName, 'w-5 h-3.5'); ?>
      <span><?php echo htmlspecialchars($cityName); ?> Hub (<?php echo htmlspecialchars($countryName); ?>)</span>
    </span>
  </div>
</div>

<!-- CITY HERO BANNER -->
<section class="bg-gradient-to-br from-joule-navy via-joule-blue to-blue-950 text-white relative overflow-hidden border-b-4 border-joule-yellow py-10 sm:py-14">
  <div class="absolute inset-0 opacity-10 bg-[radial-gradient(#facc15_1px,transparent_1px)] [background-size:20px_20px] pointer-events-none"></div>

  <div class="max-w-7xl mx-auto px-4 relative z-10 space-y-6">
    <div class="max-w-3xl space-y-3">
      <div class="inline-flex items-center gap-2 bg-joule-yellow/20 border border-joule-yellow/50 text-joule-yellow px-3.5 py-1.5 rounded-full text-xs font-black uppercase tracking-wider">
        <i class="fa-solid fa-city"></i>
        <span>Industrial Hub • <?php echo getCountryFlagHtml($countryName, 'w-4 h-3'); ?> <?php echo htmlspecialchars($countryName); ?></span>
      </div>

      <h1 class="text-2xl sm:text-4xl lg:text-5xl font-black text-white leading-tight">
        <?php if ($isLocalStock): ?>
          Used Industrial Machinery Located in <span class="text-joule-yellow"><?php echo htmlspecialchars($cityName); ?></span>
        <?php else: ?>
          Used Industrial Machinery for Buyers in <span class="text-joule-yellow"><?php echo htmlspecialchars($cityName); ?></span>
        <?php endif; ?>
      </h1>

      <p class="text-blue-100 text-xs sm:text-sm sm:leading-relaxed font-medium">
        <?php echo htmlspecialchars($profile['overview']); ?>
      </p>
      <div class="pt-1">
        <a href="/sell-machinery" class="inline-flex items-center gap-2 bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black text-xs sm:text-sm px-4 py-2.5 rounded-xl shadow-md transition-colors">
          <i class="fa-solid fa-upload"></i>
          <span>Sell machinery in <?php echo htmlspecialchars($cityName); ?> &mdash; free registration for all users till 1 April 2027</span>
        </a>
      </div>

      <div class="flex flex-wrap gap-2 pt-2">
        <span class="bg-white/10 backdrop-blur-md border border-white/20 text-white px-3 py-1 rounded-lg text-xs font-bold">
          📍 <?php echo htmlspecialchars($subzone); ?>
        </span>
        <span class="bg-white/10 backdrop-blur-md border border-white/20 text-joule-yellow px-3 py-1 rounded-lg text-xs font-bold">
          ⚙️ <?php echo htmlspecialchars($specialty); ?>
        </span>
      </div>
    </div>

    <!-- Quick Trust Badges Strip -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 sm:gap-3 pt-4 border-t border-blue-800/80 text-xs">
      <div class="bg-white/10 backdrop-blur-md rounded-xl p-3 border border-white/10 flex items-center gap-2.5">
        <div class="w-9 h-9 rounded-xl bg-joule-yellow text-slate-950 flex items-center justify-center font-bold text-sm shrink-0">
          <i class="fa-solid fa-phone-volume"></i>
        </div>
        <div class="min-w-0">
          <div class="text-white font-black text-xs leading-tight">B2B Mediator Desk</div>
          <div class="text-[10px] text-blue-200 leading-tight line-clamp-2">Seller-listed stock</div>
        </div>
      </div>

      <div class="bg-white/10 backdrop-blur-md rounded-xl p-3 border border-white/10 flex items-center gap-2.5">
        <div class="w-9 h-9 rounded-xl bg-emerald-500 text-white flex items-center justify-center font-bold text-sm shrink-0">
          <i class="fa-solid fa-bolt"></i>
        </div>
        <div class="min-w-0">
          <div class="text-white font-black text-xs leading-tight">Inspection Desk</div>
          <div class="text-[10px] text-blue-200 leading-tight line-clamp-2">Scheduled on agreement</div>
        </div>
      </div>

      <div class="bg-white/10 backdrop-blur-md rounded-xl p-3 border border-white/10 flex items-center gap-2.5">
        <div class="w-9 h-9 rounded-xl bg-blue-500 text-white flex items-center justify-center font-bold text-sm shrink-0">
          <i class="fa-solid fa-boxes-stacked"></i>
        </div>
        <div class="min-w-0">
          <div class="text-white font-black text-xs leading-tight">Industrial Hub</div>
          <div class="text-[10px] text-blue-200 leading-tight line-clamp-2"><?php echo htmlspecialchars($cityName); ?></div>
        </div>
      </div>

      <div class="bg-white/10 backdrop-blur-md rounded-xl p-3 border border-white/10 flex items-center gap-2.5">
        <div class="w-9 h-9 rounded-xl bg-amber-400 text-slate-950 flex items-center justify-center font-bold text-sm shrink-0">
          <i class="fa-solid fa-ship"></i>
        </div>
        <div class="min-w-0">
          <div class="text-white font-black text-xs leading-tight">Port Access</div>
          <div class="text-[10px] text-blue-200 leading-tight line-clamp-2">Seaworthy loading</div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- MAIN CONTENT -->
<main class="max-w-7xl mx-auto px-4 py-8 sm:py-10 space-y-8 flex-1 w-full">

  <!-- ACTIVE CITIES QUICK-SWITCH BAR (Global & Indian Industrial Hubs) -->
  <div class="space-y-2">
    <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-black text-slate-500 uppercase tracking-wider">
      <span>Verified Global &amp; Indian Industrial Hubs:</span>
      <span class="text-joule-brightblue font-bold shrink-0 whitespace-nowrap"><?php echo count($cityHubs); ?> Industrial Hubs</span>
    </div>

    <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-2">
      <?php foreach ($cityHubs as $cKey => $cMeta): 
        $isActive = ($cKey === $cityName);
      ?>
        <a 
          href="/<?php echo htmlspecialchars(getCityUrl($cKey)); ?>"
          class="shrink-0 px-3.5 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-2 <?php echo $isActive ? 'bg-[#071626] text-white shadow-sm ring-2 ring-joule-yellow' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50'; ?>"
        >
          <?php echo getCountryFlagHtml($cMeta['country_code'] ?? 'JP', 'w-4 h-3'); ?>
          <span><?php echo htmlspecialchars($cKey); ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if (!$isLocalStock): ?>
    <div class="bg-gradient-to-br from-blue-50 via-white to-amber-50 rounded-2xl border-2 border-blue-200 p-5 sm:p-6 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
      <div class="space-y-1.5 min-w-0">
        <div class="inline-flex items-center gap-1.5 text-[10px] font-black uppercase tracking-wider text-joule-blue bg-blue-100 border border-blue-200 px-2.5 py-0.5 rounded-full">
          <i class="fa-solid fa-truck-fast text-joule-brightblue"></i>
          <span><?php echo htmlspecialchars($cityName); ?>, <?php echo htmlspecialchars($profile['state'] ?? $countryName); ?> Sourcing Desk</span>
        </div>
        <h2 class="text-lg sm:text-xl font-black text-slate-950">
          Direct Dispatch &amp; Seller Portal for <?php echo htmlspecialchars($cityName); ?> Factories
        </h2>
        <p class="text-xs text-slate-600 leading-relaxed max-w-3xl">
          Browse verified domestic <?php echo htmlspecialchars($countryName); ?> stock and global port-ready CNCs, power presses, cold formers, and injection molding equipment below ready for road or seaport dispatch into <strong><?php echo htmlspecialchars($subzone); ?></strong>. Have surplus machines in <?php echo htmlspecialchars($cityName); ?>? List them free on our marketplace.
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <a href="/register.php?role=seller" rel="nofollow" onclick="if (typeof openRegisterPopup === 'function') { openRegisterPopup('seller'); return false; }" class="bg-joule-yellow hover:bg-amber-400 text-slate-950 font-black text-xs px-4 py-2.5 rounded-xl border border-amber-300 shadow-xs transition-colors flex items-center gap-1.5 whitespace-nowrap">
          <i class="fa-solid fa-plus-circle"></i>
          <span>Sell in <?php echo htmlspecialchars($cityName); ?> (Free)</span>
        </a>
        <a href="/<?php echo htmlspecialchars(getCountryUrl($countryName)); ?>" class="bg-joule-blue hover:bg-blue-900 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-xs transition-colors flex items-center gap-1.5 whitespace-nowrap">
          <i class="fa-solid fa-globe"></i>
          <span>All <?php echo htmlspecialchars($countryName); ?> Stock</span>
        </a>
      </div>
    </div>
  <?php endif; ?>

  <!-- Available Machines Section Header -->
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-200 pb-4">
    <div class="min-w-0">
      <h2 class="text-xl sm:text-2xl font-black text-slate-950 flex flex-wrap items-center gap-2">
        <span><?php echo $isLocalStock ? ('Machines Located in ' . htmlspecialchars($cityName)) : ('Machines for Buyers in ' . htmlspecialchars($cityName) . ' (Dispatch from Actual Locations)'); ?></span>
        <span class="text-xs bg-joule-yellow text-slate-950 font-black px-2.5 py-0.5 rounded-full border border-amber-300 shrink-0">
          <?php echo $isLocalStock ? ('Located in ' . htmlspecialchars($cityName)) : 'Actual location shown on each card'; ?>
        </span>
      </h2>
      <p class="text-xs text-slate-500 mt-0.5">
        <?php echo $isLocalStock
          ? ('Listings stating machine location in ' . htmlspecialchars($cityName) . ', ' . htmlspecialchars($countryName) . '. Seller-supplied details — confirm location directly on enquiry.')
          : ('No machines are currently located directly in ' . htmlspecialchars($cityName) . '. Below are listings located elsewhere (each card shows its actual city &amp; country) matched for buyers in ' . htmlspecialchars($cityName) . '.'); ?>
      </p>
    </div>

    <div class="flex items-center gap-2 text-xs">
      <span class="text-slate-500 font-bold">Sort By:</span>
      <select 
        onchange="location = this.value;" 
        class="bg-white border-2 border-slate-300 rounded-lg px-3 py-1.5 text-xs font-bold text-slate-700 focus:outline-none focus:border-joule-blue cursor-pointer"
      >
        <option value="<?php echo htmlspecialchars(getCityUrl($cityName)); ?>?sort=featured" <?php echo $sortBy === 'featured' ? 'selected' : ''; ?>>Featured / Recommended</option>
        <option value="<?php echo htmlspecialchars(getCityUrl($cityName)); ?>?sort=yearNew" <?php echo $sortBy === 'yearNew' ? 'selected' : ''; ?>>Mfg Year: Newest First</option>
      </select>
    </div>
  </div>

  <!-- Machines Grid for this city -->
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <?php foreach ($displayMachines as $machine): 
      $topSpecs = array_slice($machine['specs'], 0, 3);
    ?>
      <div class="bg-white rounded-2xl border-2 border-slate-200 overflow-hidden hover:border-joule-blue hover:shadow-xl transition-all duration-300 flex flex-col group relative">
        
        <!-- Image Section -->
        <div class="relative aspect-[16/10] bg-slate-900 overflow-hidden">
          <a href="/<?php echo htmlspecialchars(getMachineUrl($machine)); ?>" class="block w-full h-full">
            <?php echo getMachineThumbPictureHtml($machine['images'][0], $machine['year'] . ' ' . $machine['brand'] . ' ' . $machine['model'] . ' ' . $machine['category'] . ' in ' . $cityName . ', ' . $countryName, 'w-full h-full object-cover group-hover:scale-105 transition-transform duration-500', 480, 300, 'lazy'); ?>
          </a>
          
          <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-black/30 pointer-events-none"></div>

          <!-- Stock / Item Badge -->
          

          <!-- Photos Badge -->
          <div class="absolute top-2.5 right-2.5 z-10">
            <span class="bg-slate-950/85 backdrop-blur-md text-white text-[10px] font-bold px-2 py-1 rounded-md border border-white/20 flex items-center gap-1 shadow-sm">
              <i class="fa-solid fa-camera text-joule-yellow text-[10px]"></i> <?php echo count($machine['images']); ?> Photos
            </span>
          </div>

          <!-- Bottom stats -->
          <div class="absolute bottom-2.5 left-2.5 right-2.5 flex items-center justify-between gap-1 text-white text-xs z-10">
            <span class="bg-slate-900/85 backdrop-blur-md px-2.5 py-1 rounded-md border border-white/20 font-semibold text-[10px] sm:text-[11px] truncate min-w-0">
              Year: <?php echo $machine['year']; ?> • <?php echo $machine['hours_run']; ?>
            </span>
            <span class="bg-emerald-600 font-bold px-2 py-1 rounded-md text-[9px] sm:text-[10px] shrink-0 whitespace-nowrap">
              ✓ Running Condition
            </span>
          </div>
        </div>

        <!-- Card Body Content -->
        <div class="p-4 sm:p-5 flex-1 flex flex-col justify-between space-y-4">
          <div>
            <div class="flex items-center justify-between gap-2 mb-1">
              <a href="/<?php echo htmlspecialchars(getCategoryUrl($machine['category'])); ?>" class="text-[10px] font-black uppercase tracking-wider text-joule-brightblue hover:underline min-w-0 truncate">
                <?php echo htmlspecialchars($machine['brand']); ?> • <?php echo htmlspecialchars($machine['category']); ?>
              </a>
              <span class="inline-flex items-center gap-1 text-[11px] font-bold text-slate-700 bg-slate-100 px-2 py-0.5 rounded-full border border-slate-200 shrink-0 max-w-[48%] truncate">
                <span class="shrink-0"><?php echo getCountryFlagHtml($machine['country'] ?? 'Japan', 'w-4 h-3'); ?></span>
                <span class="truncate"><?php echo htmlspecialchars(($machine['city'] ?? '') . (!empty($machine['country']) ? ', ' . $machine['country'] : '')); ?></span>
              </span>
            </div>

            <h3 class="text-base sm:text-lg font-black text-slate-950 group-hover:text-joule-brightblue transition-colors line-clamp-2 min-h-[2.75rem] max-h-[2.75rem] sm:min-h-[3.05rem] sm:max-h-[3.125rem] overflow-hidden leading-snug">
              <a href="/<?php echo htmlspecialchars(getMachineUrl($machine)); ?>">
                <?php echo htmlspecialchars($machine['title']); ?>
              </a>
            </h3>

            <!-- Price on Enquiry -->
            <div class="flex flex-wrap items-center gap-2 mt-2">
              <button
                type="button"
                onclick="openInquiryModal('<?php echo $machine['id']; ?>')"
                class="inline-flex items-center gap-1.5 text-sm font-black text-emerald-700 bg-emerald-50 hover:bg-emerald-100 px-3 py-1 rounded-lg border border-emerald-200 cursor-pointer transition-colors"
              >
                <i class="fa-solid fa-tags text-xs"></i>
                <span>Enquire for Price</span>
              </button>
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
                <span class="text-slate-400 block text-[9px] uppercase font-bold truncate">Machine Location</span>
                <span class="font-bold text-slate-800 truncate block"><?php echo htmlspecialchars(($machine['city'] ?? '') . ', ' . ($machine['country'] ?? '')); ?></span>
              </div>
            </div>

            <!-- Location & Seller Info -->
            <div class="border-t border-slate-100 pt-3 mt-3 text-xs text-slate-600 space-y-1">
              <div class="flex items-center gap-1.5 truncate">
                <i class="fa-solid fa-location-dot text-slate-400 text-xs shrink-0"></i>
                <span class="truncate">Located in: <?php echo htmlspecialchars(($machine['city'] ?? '') . ', ' . ($machine['country'] ?? '')); ?></span>
              </div>
              <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-1.5 min-w-0 truncate">
                  <i class="fa-solid fa-building text-slate-500 text-xs shrink-0"></i>
                  <span class="font-semibold text-slate-700 truncate">Seller name shared after enquiry</span>
                </div>
                <span class="text-[10px] bg-slate-100 text-slate-700 border border-slate-200 font-bold px-1.5 py-0.5 rounded shrink-0">
                  Seller-listed
                </span>
              </div>
            </div>
          </div>

          <!-- CTAs (2 buttons in a row on mobile) -->
          <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-100 jmh-mobile-grid-2">
            <button 
              type="button" 
              onclick="openInquiryModal('<?php echo $machine['id']; ?>')"
              class="col-span-1 col-1 w-full bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white font-black py-2.5 px-2 rounded-xl flex items-center justify-center gap-1.5 shadow-sm transition-all text-xs cursor-pointer text-center min-h-[42px]"
            >
              <i class="fa-solid fa-file-signature text-xs shrink-0"></i>
              <span class="truncate">Enquire Now</span>
            </button>

            <a 
              href="/<?php echo htmlspecialchars(getMachineUrl($machine)); ?>" 
              class="col-span-1 col-1 w-full bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold py-2.5 px-2 rounded-xl text-xs flex items-center justify-center gap-1 transition-colors text-center min-h-[42px]"
            >
              <span class="truncate">Full Specs</span>
              <i class="fa-solid fa-arrow-right text-[10px] shrink-0"></i>
            </a>
          </div>

        </div>

      </div>
    <?php endforeach; ?>
  </div>

  <?php if (!$isLocalStock): ?>
  <!-- City-Specific Sourcing Profile (Unique data-driven copy per city — avoids boilerplate overlap) -->
  <section id="city-seo-guide" class="bg-white rounded-2xl border-2 border-slate-200 p-6 sm:p-8 space-y-5 shadow-xs scroll-mt-36">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
      <div class="space-y-1">
        <h3 class="text-lg sm:text-xl font-black text-slate-950">
          <?php echo htmlspecialchars($cityName); ?>, <?php echo htmlspecialchars($profile['state'] ?? $countryName); ?> Industrial Machinery Profile
        </h3>
        <p class="text-xs text-slate-500">
          Local manufacturing corridors, utility power ratings, and freight ports serving <?php echo htmlspecialchars($cityName); ?>.
        </p>
      </div>
      <a href="/register.php?role=seller" rel="nofollow" onclick="if (typeof openRegisterPopup === 'function') { openRegisterPopup('seller'); return false; }" class="shrink-0 bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs px-4 py-2.5 rounded-xl shadow-xs transition-colors inline-flex items-center gap-1.5 self-start sm:self-auto">
        <i class="fa-solid fa-cloud-arrow-up"></i>
        <span>List <?php echo htmlspecialchars($cityName); ?> Surplus</span>
      </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 text-xs leading-relaxed text-slate-700">
      <div class="bg-slate-50 rounded-2xl p-4 border border-slate-200/80 space-y-1.5">
        <div class="font-black text-slate-900 text-xs uppercase tracking-wider flex items-center gap-1.5">
          <i class="fa-solid fa-location-dot text-rose-500"></i>
          <span><?php echo htmlspecialchars($cityName); ?> Zones</span>
        </div>
        <p><?php echo htmlspecialchars($profile['estates']); ?>.</p>
      </div>
      <div class="bg-slate-50 rounded-2xl p-4 border border-slate-200/80 space-y-1.5">
        <div class="font-black text-slate-900 text-xs uppercase tracking-wider flex items-center gap-1.5">
          <i class="fa-solid fa-plug-circle-bolt text-emerald-600"></i>
          <span>Utility Grid</span>
        </div>
        <p><?php echo htmlspecialchars($profile['power_info']); ?></p>
      </div>
      <div class="bg-slate-50 rounded-2xl p-4 border border-slate-200/80 space-y-1.5">
        <div class="font-black text-slate-900 text-xs uppercase tracking-wider flex items-center gap-1.5">
          <i class="fa-solid fa-truck-ramp-box text-blue-600"></i>
          <span>Port &amp; ICD Routing</span>
        </div>
        <p><?php echo htmlspecialchars($profile['logistics']); ?></p>
      </div>
    </div>

    <?php if (!empty($profile['sector_guide'])): ?>
      <p class="text-xs sm:text-sm text-slate-700 leading-relaxed"><?php echo htmlspecialchars($profile['sector_guide']); ?></p>
    <?php endif; ?>

    <!-- Tailored High-Demand Machinery Sectors for this City -->
    <?php
      global $categoryMap;
      $prefCatsList = !empty($profile['preferred_categories']) ? $profile['preferred_categories'] : ['CNC Machining Centers', 'Presses & Stamping', 'Cold Formers & Headers', 'Plastic Injection Molding'];
      $sectorCards = [];
      foreach ($prefCatsList as $pCatName) {
          if (empty($categoryMap)) continue;
          foreach ($categoryMap as $cInfo) {
              if (strtolower($cInfo['name'] ?? '') === strtolower($pCatName)) {
                  $sectorCards[] = $cInfo;
                  break;
              }
          }
      }
    ?>
    <?php if (!empty($sectorCards)): ?>
      <div class="flex flex-wrap items-center gap-2 pt-1">
        <span class="text-xs font-black text-slate-800 mr-1"><?php echo htmlspecialchars($cityName); ?> Demand Sectors:</span>
        <?php foreach (array_slice($sectorCards, 0, 4) as $sc): ?>
          <a href="/<?php echo htmlspecialchars(getCategoryUrl($sc['name'])); ?>" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-50 hover:bg-blue-50 border border-slate-200 hover:border-joule-brightblue text-xs font-bold text-slate-800 hover:text-joule-brightblue transition-colors">
            <i class="fa-solid <?php echo htmlspecialchars($sc['icon'] ?? 'fa-gears'); ?> text-[10px]"></i>
            <span><?php echo htmlspecialchars($sc['name']); ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <!-- City Industrial Profile, E-E-A-T Technical Review & Rigging Guide -->
  <div id="city-eeat-guide" class="jmh-lazy-section bg-white rounded-2xl border-2 border-slate-200 p-6 sm:p-8 space-y-6 shadow-xs scroll-mt-36">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-slate-100 pb-4">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-joule-blue text-joule-yellow flex items-center justify-center text-lg font-bold shrink-0">
          <i class="fa-solid fa-industry"></i>
        </div>
        <div>
          <h3 class="text-base sm:text-lg font-black text-slate-950">
            <?php echo htmlspecialchars($cityName); ?> Industrial Logistics, Power Testing &amp; Technical Verification
          </h3>
          <p class="text-xs text-slate-500">
            Technical inspection notes and dispatch logistics for <?php echo htmlspecialchars($cityName); ?>, <?php echo htmlspecialchars($countryName); ?>.
          </p>
        </div>
      </div>
      <div class="bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-[11px] shrink-0">
        <div class="font-black text-joule-blue flex items-center gap-1.5">
          <i class="fa-solid fa-shield-halved text-emerald-600"></i>
          <span><?php echo htmlspecialchars($cityEeat['authority'] ?? ($eeatMeta['reviewer_name'] ?? 'Joule Machine Hub Technical Desk')); ?></span>
        </div>
        <div class="text-slate-500 mt-0.5">Updated <?php echo htmlspecialchars($eeatLastModified); ?> &bull; Nameplate &amp; Video Reviewed</div>
      </div>
    </div>

    <?php if ($isLocalStock): ?>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs leading-relaxed text-slate-600">
      <div class="space-y-2">
        <div class="font-black text-slate-900 text-sm flex items-center gap-2">
          <i class="fa-solid fa-plug-circle-bolt text-emerald-600"></i>
          <span>Live Electrical Power Connection</span>
        </div>
        <p><?php echo htmlspecialchars($profile['power_info']); ?></p>
        <?php if (!empty($countryEeat['electrical_std'])): ?>
          <p class="text-[11px] text-slate-500"><strong>Regional Grid Note:</strong> <?php echo htmlspecialchars($countryEeat['electrical_std']); ?></p>
        <?php endif; ?>
      </div>

      <div class="space-y-2">
        <div class="font-black text-slate-900 text-sm flex items-center gap-2">
          <i class="fa-solid fa-truck-ramp-box text-blue-600"></i>
          <span>Heavy Crane Rigging &amp; Seaport Dispatch</span>
        </div>
        <p><?php echo htmlspecialchars($profile['logistics']); ?></p>
        <?php if (!empty($countryEeat['export_docs'])): ?>
          <p class="text-[11px] text-slate-500"><strong>Commercial &amp; Trade Compliance:</strong> <?php echo htmlspecialchars($countryEeat['export_docs']); ?></p>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($cityEeat)): ?>
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 border-t border-slate-100 pt-5 text-xs leading-relaxed text-slate-700">
        <div class="bg-slate-50 rounded-2xl p-4 sm:p-5 border border-slate-200/80 space-y-2">
          <div class="font-black text-slate-900 text-sm flex items-center gap-2">
            <i class="fa-solid fa-magnifying-glass-chart text-joule-brightblue"></i>
            <span><?php echo htmlspecialchars($cityName); ?> Buyer Engineering Insights</span>
          </div>
          <p><?php echo htmlspecialchars($cityEeat['eeat_insight'] ?? $profile['overview']); ?></p>
        </div>

        <div class="bg-slate-50 rounded-2xl p-4 sm:p-5 border border-slate-200/80 space-y-2.5">
          <div class="font-black text-slate-900 text-sm flex items-center gap-2">
            <i class="fa-solid fa-list-check text-emerald-600"></i>
            <span>Pre-Purchase Inspection Checklist for <?php echo htmlspecialchars($cityName); ?></span>
          </div>
          <?php if (!empty($cityEeat['inspection_tips'])): ?>
            <ul class="space-y-1.5 text-slate-700">
              <?php foreach ($cityEeat['inspection_tips'] as $tipIdx => $tip): ?>
                <li class="flex items-start gap-2">
                  <span class="w-4 h-4 rounded-full bg-joule-blue text-joule-yellow text-[9px] font-black flex items-center justify-center shrink-0 mt-0.5"><?php echo $tipIdx + 1; ?></span>
                  <span><?php echo htmlspecialchars($tip); ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <div class="border-t border-slate-100 pt-4 space-y-3">
      <div class="text-xs font-black uppercase tracking-wider text-slate-800">
        <?php echo htmlspecialchars($countryName); ?> Sourcing Network
      </div>
      <?php if ($isLocalStock): ?>
      <p class="text-xs text-slate-600 leading-relaxed">
        <strong>Key Estates &amp; Corridors:</strong> <?php echo htmlspecialchars($profile['estates']); ?>.
      </p>
      <?php endif; ?>
      <?php if (!empty($profile['sector_guide']) && $isLocalStock): ?>
        <p class="text-xs text-slate-600 leading-relaxed">
          <?php echo htmlspecialchars($profile['sector_guide']); ?>
        </p>
      <?php endif; ?>
      <?php if ($isLocalStock && !empty($eeatMeta['independence_statement'])): ?>
        <div class="bg-blue-50/70 border border-blue-200 rounded-xl p-3 text-[11px] text-slate-700 leading-relaxed">
          <strong class="text-joule-blue">Verification &amp; Marketplace Trust Policy:</strong> <?php echo htmlspecialchars($eeatMeta['methodology_summary']); ?> <?php echo htmlspecialchars($eeatMeta['independence_statement']); ?>
        </div>
      <?php endif; ?>
      <div class="flex flex-wrap gap-2 text-xs font-bold pt-1">
        <a href="/<?php echo htmlspecialchars(getCountryUrl($countryName)); ?>" class="px-3 py-1.5 rounded-xl bg-blue-50 text-joule-blue border border-blue-200 hover:bg-blue-100">
          All <?php echo htmlspecialchars($countryName); ?> Machinery
        </a>
        <?php foreach ($cityHubs as $sibCity => $sibMeta): ?>
          <?php if (strtolower(trim($sibMeta['country'] ?? '')) === strtolower(trim($countryName)) && strtolower(trim($sibCity)) !== strtolower(trim($cityName))): ?>
            <a href="/<?php echo htmlspecialchars(getCityUrl($sibCity)); ?>" class="px-3 py-1.5 rounded-xl bg-slate-50 text-slate-800 border border-slate-200 hover:bg-slate-100">
              <?php echo htmlspecialchars($sibCity); ?> Hub
            </a>
          <?php endif; ?>
        <?php endforeach; ?>
        <a href="/category" class="px-3 py-1.5 rounded-xl bg-slate-50 text-slate-800 border border-slate-200 hover:bg-slate-100">
          All Categories
        </a>
        <a href="/blog" class="px-3 py-1.5 rounded-xl bg-amber-50 text-amber-900 border border-amber-200 hover:bg-amber-100">
          Inspection &amp; Valuation Guides
        </a>
      </div>
    </div>
  </div>

  <?php if ($cityReviewBundle && $citySpotlightMachine): ?>
  <!-- Verified City Equipment & Buyer Reviews Carousel -->
  <?php echo renderVerifiedEquipmentReviewsSection($citySpotlightMachine, $cityReviewBundle['reviews'], $cityReviewBundle['tpl'], [
      'kicker' => 'Verified Hub Equipment Reviews',
      'heading' => 'Buyer &amp; Inspection Reviews: ' . htmlspecialchars($cityName)
  ]); ?>
  <?php endif; ?>

  <!-- Frequently Asked Questions -->
  <section class="bg-white rounded-2xl border-2 border-slate-200 p-6 sm:p-8 space-y-5 shadow-xs">
    <div class="border-b border-slate-100 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
      <div>
        <div class="inline-flex items-center gap-1.5 text-[11px] font-black uppercase tracking-wider text-joule-brightblue bg-blue-50 border border-blue-200 px-3 py-1 rounded-full mb-1.5">
          <i class="fa-solid fa-circle-question"></i>
          <span>Help &amp; FAQs</span>
        </div>
        <h3 class="text-lg sm:text-xl font-black text-slate-950">
          Frequently Asked Questions for <?php echo htmlspecialchars($cityName); ?> Machinery
        </h3>
        <p class="text-xs text-slate-500 mt-0.5">Click any question below to view details on inspection, documentation, and local sourcing.</p>
      </div>
    </div>

    <?php echo renderJmhFaqItems($cityFaqs); ?>
  </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
