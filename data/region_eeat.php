<?php
/**
 * Region-Specific E-E-A-T Technical Knowledge Base (Countries & Cities)
 * Zero duplicate boilerplate: bespoke engineering, electrical, inspection,
 * customs/logistics, and marketplace transparency guidance for every hub.
 */

return [
    'meta' => [
        'reviewer_name' => 'Joule Machine Hub Technical Engineering Desk',
        'methodology_summary' => 'Verified against stamped OEM builder nameplates, factory electrical schematics, under-power media, and seller disclosure records prior to buyer introduction.',
        'independence_statement' => 'Joule Machine Hub operates strictly as an independent online B2B machinery marketplace and does not own inventory or conduct physical certification on behalf of OEMs. Final dry-run, dimensional, and chartered engineer evaluations are arranged directly between buyer and seller.',
    ],

    'countries' => [
        'Japan' => [
            'authority_role' => 'Japanese Metal Forming & Precision CNC Technical Desk',
            'electrical_std' => '200V / 220V 3-phase (50Hz Eastern Japan / 60Hz Western Japan). Buyers in 380V–415V markets typically pair units with an appropriately kVA-rated step-down isolation transformer.',
            'export_docs' => 'Stamped Japanese OEM builder plate photos, commercial invoice, packing list, export sea-freight crating spec, and third-party pre-shipment residual life certificate support via Port of Nagoya, Yokohama, Osaka, or Kobe.',
            'experience_checks' => [
                'Mechanical Stamping Presses (Komatsu, Aida, Yamada Dobby, Nagao): inspect wet clutch/brake air gap, tie-rod hydraulic preload gauges, and bolster parallelism under slow-inch cycling.',
                'Cold Headers & Parts Formers (Sakamura, Daido, Jyoto, Naitoh, Asahi Sunac): check main crank bearing temperature stability, PKO cam lobe profiles, and bushing cut-off squareness on sample wire slugs.',
                'Precision CNCs (Yasda): verify linear scale zero-return repeatability, spindle taper drawbar pull force, and chiller thermal stability logs.',
            ],
            'ecosystem_deep_dive' => 'Japanese industrial equipment remains prized worldwide because builders such as Komatsu, Aida, Sakamura, Daido, Jyoto, and Yasda cast heavily ribbed Meehanite iron frames and adhere to JIS B tolerances that outlast lighter contemporary frames. Plants in Aichi, Kansai, and Kanto operate multi-stage preventive lubrication regimes, preserving crankshafts, bull gears, and hardened transfer ways well into second and third production life cycles. Before shipment, international importers review original riveted nameplates detailing exact model codes, press stroke length, die height, and kW ratings so plant electricians and riggers prepare pit foundations and step-down transformers prior to container arrival.',
            'custom_faqs' => [
                ['q' => 'Do Japanese 200V / 220V machines work on 415V 50Hz industrial power in India or Southeast Asia?', 'a' => 'Yes. Almost all 200V/220V Japanese presses, cold formers, and CNCs run reliably in 415V 50Hz facilities once paired with an adequately sized 3-phase step-down isolation transformer matched to main motor and control kVA ratings.'],
                ['q' => 'How do buyers verify the true manufacturing year of used Japanese presses and headers?', 'a' => 'Buyers receive high-resolution photographs of the original stamped Japanese builder plate (Meiban) riveted to the machine frame alongside original electrical wiring diagram cabinets showing build year, serial number, and stroke tonnage.'],
                ['q' => 'Which Japanese seaports handle breakbulk and container loading for listed machinery?', 'a' => 'Heavy machines dispatch from Nagoya (Chukyo corridor), Yokohama/Tokyo (Kanto corridor), and Osaka/Kobe (Kansai corridor) via 40ft High-Cube, Open-Top, or Flat-Rack ocean containers.'],
                ['q' => 'Can buyers inspect Sakamura, Komatsu, or Yasda equipment before container stuffing?', 'a' => 'Yes. After submitting an enquiry through Joule Machine Hub, buyers coordinate directly with the seller for live under-power video walkthroughs or physical plant inspections before shipping arrangement.'],
            ],
        ],
        'China' => [
            'authority_role' => 'East China Automation, Molding & Access Equipment Technical Desk',
            'electrical_std' => '380V 3-phase 50Hz (industrial machinery, Haitian molding, Taide CNC, Xiaojin packaging) and 220V single-phase / 24V DC (Dingli electric scissor lifts & Shanghai Optech EL testers).',
            'export_docs' => 'Original Chinese OEM nameplate records, commercial invoice, packing list, container stuffing photos (Shanghai, Ningbo-Zhoushan, Yantian/Shenzhen, Tianjin), and CE/ISO technical sheets where issued by maker.',
            'experience_checks' => [
                'Haitian Servo Molding Presses (Ningbo): measure toggle pin grease pressure, observe KEBA controller shot-weight repeatability across dry cycles, and inspect hydraulic servo motor drive alarms.',
                'Taide Drilling & Tapping CNCs (Shenzhen): test high-RPM BT30/BT40 tool-changer arm smoothness, Fanuc/Mitsubishi servo load meters, and table backlash.',
                'Dingli Lifts, Xiaojin Filling & Optech Testers: inspect deep-cycle battery load retention, pneumatic dosing piston seal wear, and NIR EL camera calibration samples.',
            ],
            'ecosystem_deep_dive' => 'Across Ningbo, Shenzhen, Shanghai, and Hebei, Chinese machinery plants operate high-volume lines equipped with standardized international controls—including KEBA, Fanuc, Mitsubishi, and Delta PLC architectures—making spare components readily accessible worldwide. Because Ningbo-Zhoushan, Shanghai, and Yantian are the world\'s highest-frequency container terminals, sea-freight lead times to Mumbai JNPT, Mundra, Chennai, Europe, and Middle Eastern ports stay predictable and economical. Buyers focus carefully on inspecting servo hydraulic pump cleanliness, linear guideway wipers, and controller error logs to separate high-maintenance export surplus units from worn units prior to booking container space.',
            'custom_faqs' => [
                ['q' => 'What electrical compatibility should international buyers verify on Chinese CNC and molding lines?', 'a' => 'Heavy machines from Ningbo, Shenzhen, and Shijiazhuang operate on 380V 50Hz 3-phase power, which adapts smoothly to 400V–415V grids via neutral/tap adjustment or voltage stabilization. Single-phase testers and 24V battery chargers use 220V 50Hz.'],
                ['q' => 'Are controller manuals and spare drives commonly available for Haitian and Taide machines?', 'a' => 'Yes. Haitian Mars II machines utilize widely supported KEBA controllers and standard permanent-magnet servo drives, while Taide CNC machining centers integrate mainstream CNC controls with globally stocked spindle bearings and ballscrews.'],
                ['q' => 'Which ports ship verified equipment from Ningbo, Shanghai, Shenzhen, and Hebei?', 'a' => 'Equipment loads directly through Ningbo-Zhoushan (molding presses), Port of Shanghai (access platforms and testers), Yantian/Shekou (Shenzhen CNCs), and Port of Tianjin (Shijiazhuang filling systems).'],
                ['q' => 'Does Joule Machine Hub inspect containers or broker customs duty directly?', 'a' => 'No. Joule Machine Hub introduces verified buyers and sellers through our mediator portal. Pre-shipment inspections, custom brokerage, and ocean freight contracts are settled directly between buyer, seller, and nominated freight forwarders.'],
            ],
        ],
        'Switzerland' => [
            'authority_role' => 'Swiss Jura Precision Turning & Multi-Spindle Lathe Technical Desk',
            'electrical_std' => '400V 3-phase 50Hz European industrial standard with strict harmonic stability and regulated chilled cutting-oil filtration.',
            'export_docs' => 'Original Swiss builder plate details from Moutier, commercial invoice, European transit certificates, and customs crating manifests via Antwerp or Rotterdam ocean terminals.',
            'experience_checks' => [
                'Tornos Multi-Spindle Drum Indexing: inspect Geneva mechanism indexing lock repeatability and carrier drum radial bearing play across all 6 spindles.',
                'Collet Chucks & Camshaft Backlash: verify pusher tube wear, tool-slide dovetail scraping marks, and feed finger repeatability across bar stock changeovers.',
                'Cutting-Oil Filtration & Mist Recovery: inspect clean-oil pump pressure and sump sediment condition to confirm thermal balance on long shifts.',
            ],
            'ecosystem_deep_dive' => 'Precision turning workshops in Switzerland\'s Jura Valley—anchored in Moutier—maintain strict ISO/DIN metallurgical maintenance standards for multi-spindle automatic lathes such as Tornos Bechler. Unlike general CNC turning lathes, Swiss mechanical cam-driven and hybrid multi-spindle machines produce watch gears, medical bone screws, fluid fittings, and hydraulic valve spools simultaneously across six spindles in seconds per part. Buyers evaluating Swiss screw machines prioritize inspecting spindle carrier wear, original tooling cam sets, bar-loader synchronization, and mist-collection ducting so micrometer-level concentricity transfers reliably when relocated.',
            'custom_faqs' => [
                ['q' => 'Why do precision manufacturers source used Tornos multi-spindle lathes from Switzerland?', 'a' => 'Swiss heritage lathes from Moutier are built with hand-scraped cast ways and hardened spindle carriers that retain tight concentricity tolerances for high-volume medical, automotive, and electrical brass turning even after decades of service.'],
                ['q' => 'Are bar feeders and original collet tooling included with Swiss multi-spindle machines?', 'a' => 'Included accessories such as silent bar feeders, spare cam sets, and pick-off attachments vary per unit; confirm exact inventory items directly through the listing enquiry form.'],
                ['q' => 'How is a Swiss lathe transported safely without distorting spindle alignment?', 'a' => 'Sellers and European riggers drain neat cutting oil, lock the spindle drum carrier, mount shock-absorbing skids, and seal the machine inside moisture-barrier vacuum crating for overland truck delivery to Antwerp or Rotterdam seaports.'],
                ['q' => 'What electrical power does a 400V 50Hz Swiss lathe require in India or Asia?', 'a' => 'European 400V 50Hz 3-phase power matches Indian 415V 50Hz 3-phase supply closely; plants typically install an industrial servo voltage stabilizer to hold voltage within plus or minus 3%.'],
            ],
        ],
        'Singapore' => [
            'authority_role' => 'ASEAN Maritime Heavy Stamping & Port Consolidation Desk',
            'electrical_std' => '200V / 220V (Japanese-origin Singapore plant presses) or 415V 50Hz Singapore industrial grid—check exact nameplate wiring before energization.',
            'export_docs' => 'PSA Singapore export release, builder serial verification plates, crane rigging/disassembly checklists, and direct Flat-Rack or 40ft Open-Top booking from Jurong / Tuas.',
            'experience_checks' => [
                '300T–400T Heavy Bolster Deflection: inspect bolster T-slots for hairline cracks and measure slide parallel accuracy from left-to-right and front-to-back.',
                'Pneumatic Counterbalance & Clutch Wear: evaluate flywheel brake stopping angles (ms/degrees) and air-receiver moisture traps against tropical humidity.',
                'Foundation Anchor & Tie-Rod Integrity: review hydraulic overload release valves and tie-rod nut seating marks prior to crane disassembly.',
            ],
            'ecosystem_deep_dive' => 'Singapore\'s Jurong and Tuas heavy manufacturing estates combine Japanese-grade stamping technology—particularly 300-ton to 400-ton Aida and Amada straight-side power presses—with immediate proximity to PSA deepwater terminals. For international buyers in India, Malaysia, Indonesia, Thailand, and the Middle East, sourcing pre-owned presses positioned in Singapore cuts multi-leg feeder vessel delays because flatbed low-loaders can lift, shrink-wrap, and stage machines directly beside major trunk ocean routes. Given Singapore\'s coastal humidity, proactive buyers examine electrical control relays, pneumatic seals, and slideway oil-film films prior to crating.',
            'custom_faqs' => [
                ['q' => 'Why is Jurong, Singapore a major hub for 300T to 400T used Aida and Amada presses?', 'a' => 'Multinational stamping plants in Jurong operated Japanese heavy power presses under strict preventive maintenance schedules and enjoy direct proximity to PSA container and flat-rack ocean terminals.'],
                ['q' => 'How are oversized presses weighing over 30 tons shipped out of Singapore?', 'a' => 'Experienced Jurong riggers dismantle crown/motor assemblies where height exceeds open-top container gauge, shrink-wrap brightways with VCI anti-corrosion film, and lash frames onto certified 40ft Flat-Rack platforms.'],
                ['q' => 'Do Singapore presses match 50Hz electrical grids in India and ASEAN?', 'a' => 'Singapore runs 415V 50Hz utility power, though Japanese-built units installed there often include built-in step-down transformers to 200V/220V—verify the listed cabinet voltage on enquiry.'],
                ['q' => 'Can buyers inspect equipment in Jurong in person before purchase?', 'a' => 'Yes. After enquiry submission and agreement with the seller desk, buyers or independent marine surveyors may inspect the press directly on the floor before lashing.'],
            ],
        ],
        'Malaysia' => [
            'authority_role' => 'ASEAN Geotechnical Foundation & Heavy Crawler Rig Technical Desk',
            'electrical_std' => 'Self-contained heavy diesel-hydraulic mobile rigs paired with 415V 50Hz electric depth vibrators and yard power test leads.',
            'export_docs' => 'Serial plate verification, maintenance & engine-hour logs, non-hazardous hydraulic fluid drain certificates, and Port Klang Westports/Northport RORO/Flat-Rack manifests.',
            'experience_checks' => [
                'Vibrocat Hydraulic Winch & Mast Rails: check crowd winch wire ropes, leader mast wear pads, and main hydraulic pump pressure under stall load.',
                'Depth Vibrator Eccentric Bearings: test depth vibrator motor insulation resistance (megger test) and listen for bearing rumble under dry rotation.',
                'Crawler Undercarriage & Travel Motors: evaluate track shoe tension, sprocket tooth wear, and final drive gear oil for metallic particles.',
            ],
            'ecosystem_deep_dive' => 'Across Kuala Lumpur and Selangor\'s Port Klang industrial corridor, geotechnical contractors operate heavy Keller deep vibrator rigs and vibro-compaction crawler assemblies engineered for marine reclamation, bridge approaches, and high-rise stone column foundations. Evaluating pre-owned foundation rigs differs fundamentally from factory CNCs: hours logged on diesel power packs, hydraulic hose burst dates, undercarriage track-link elongation, and electric depth vibrator winding insulation govern field reliability on remote infrastructure sites. Proximity to Port Klang terminals allows cost-effective Roll-on/Roll-off (RORO) or low-bed dismantle export into Indian, Middle Eastern, and Southeast Asian civil engineering corridors.',
            'custom_faqs' => [
                ['q' => 'What geotechnical checks are critical before buying a Keller Vibrocat crawler rig?', 'a' => 'Contractors should verify hydraulic pump flow pressures, leader mast straightness, crawler undercarriage pad wear, winch brake holding torque, and electrical megger readings on the attached depth vibrator motor.'],
                ['q' => 'How are Vibrocat rigs shipped out of Kuala Lumpur to overseas project sites?', 'a' => 'Heavy crawler foundation rigs dispatch directly through nearby Port Klang (Westports/Northport) either by Roll-on/Roll-off (RORO) vessel or partially dismantled across Flat-Rack containers.'],
                ['q' => 'Does Joule Machine Hub supply spare hydraulic seals or Keller site engineers?', 'a' => 'No. Joule Machine Hub is an independent B2B equipment marketplace linking buyers directly with the equipment seller; inspection, parts sourcing, and transport logistics are arranged directly with the owner.'],
                ['q' => 'Can buyers inspect engine hours and maintenance records before visiting Malaysia?', 'a' => 'Yes. Request hour-meter screenshots, oil sample notes, and operating yard videos directly through the machine enquiry popup.'],
            ],
        ],
        'Germany' => [
            'authority_role' => 'European Heavy Machine Tool & Electromechanical Systems Desk',
            'electrical_std' => '400V / 50Hz 3-phase DIN/CE standard industrial power (compatible with 415V 50Hz grids) and 230V AC single-phase bench tooling.',
            'export_docs' => 'Original German manufacturer plates (DIN/CE markings), commercial export invoice, packing specification, and overland dispatch to Rotterdam, Antwerp, or Hamburg seaports.',
            'experience_checks' => [
                'Wotan Cylindrical Bore Grinders (Düsseldorf): inspect workhead spindle radial runout, hydrostatic/hydrodynamic slideway oil pressure, and internal wheel spindle bearings.',
                'ebm-papst Winding & Coil Presses (Mulfingen): test wire-tensioner servo calibration, coil-press toggle depth repeatability, and single-phase 230V PLC diagnostics.',
                'Protective Crating & Rust Prevention: verify bright cast-iron tables and cylindrical ways are wiped with VCI inhibitor prior to sealed ocean transit.',
            ],
            'ecosystem_deep_dive' => 'German machine builders in North Rhine-Westphalia (Düsseldorf) and Baden-Württemberg (Mulfingen) build equipment with extraordinary mass, stress-relieved cast beds, and precision ground ways capable of holding tight cylindricity across heavy bores or precision motor coils. German plant maintenance culture prioritizes clean hydraulic filtration and scheduled bearing replacements, yielding pre-owned machines sought by aerospace, energy gearbox, and automotive drive-motor plants worldwide. For buyers importing into India or Asia, verifying 400V 50Hz compatibility and obtaining CE/DGFT Chartered Engineer documentation smooths customs valuation at destination seaports.',
            'custom_faqs' => [
                ['q' => 'Why do global toolrooms seek used Wotan internal cylindrical grinders from Germany?', 'a' => 'Wotan-Werke engineered ultra-rigid deep-bore cylindrical grinders up to 500 mm bore and 500 mm grinding depth with heavy workheads capable of holding tight concentricity in hardened sleeves and hydraulic barrels.'],
                ['q' => 'Are 400V 50Hz German machines compatible with Indian 415V 50Hz grids?', 'a' => 'Yes. German 400V 50Hz 3-phase equipment operates directly on standard 415V 50Hz industrial feeds cleanly when paired with industrial surge and phase protection, while 230V winding benches plug straight into stabilized single-phase feeds.'],
                ['q' => 'Which seaports are used for German machinery shipments from Düsseldorf and Mulfingen?', 'a' => 'Heavy machines from North Rhine-Westphalia dispatch primarily via Rotterdam or Antwerp ports via Rhine/road corridors, while Baden-Württemberg units route via Rotterdam or Bremerhaven/Hamburg.'],
                ['q' => 'How do buyers review technical plates and operating condition before traveling to Germany?', 'a' => 'Submit an online enquiry to request builder plate images, axis/spindle runout checks, and shop-floor video demos directly from the seller.'],
            ],
        ],
        'Taiwan' => [
            'authority_role' => 'Taiwan Fastener Cold-Heading & Multislide Forming Technical Desk',
            'electrical_std' => '220V / 380V 60Hz Taiwan industrial power (confirm 50Hz motor/VFD re-tap or transformer adjustment for 50Hz destination factories).',
            'export_docs' => 'Taiwanese builder nameplate documentation, commercial invoice, packing list, wooden skid fumigation certification (ISPM-15), and container loading at Kaohsiung or Taichung Port.',
            'experience_checks' => [
                'Chun Zu Cold Bolt Formers (Kaohsiung): inspect wire-feed roll serrations, cut-off quill & knife shear clearance, and punch-block gib adjustment for hex flange bolts.',
                'TS Precision PROFORMA Strip Formers (Taichung): examine 4-slide radial cam rollers for flat spots, press-head toggle repeatability, and strip pitch feeder tolerance.',
                '60Hz to 50Hz Electrical Verification: check AC main drive inverter specs and coolant/oil pump motor plates so speed & thermal cooling remain in-spec in 50Hz grids.',
            ],
            'ecosystem_deep_dive' => 'Kaohsiung and Taichung anchor one of the world\'s most specialized fastener and sheet-clip machinery clusters. Taiwanese OEMs including Chun Zu Machinery Industry and TS Precision built rugged multi-die cold bolt headers and radial-cam four-slide strip formers that power Tier-1 automotive hardware factories across India, Southeast Asia, Europe, and North America. Crucially for international buyers, Taiwanese fastener machines use metric imperial-friendly tooling standards and affordable spare cam/transfer sets. Careful electrical verification of 60Hz main motors vs VFD drives ensures seamless commissioning inside 50Hz facilities overseas.',
            'custom_faqs' => [
                ['q' => 'Do 60Hz Taiwanese Chun Zu and TS Precision machines require changes to run on 50Hz power?', 'a' => 'Inverter-driven axes adapt readily once voltage is matched; fixed-frequency 60Hz AC oil/coolant pumps or main induction motors may run roughly 17% slower at 50Hz unless operated through a VFD or swapped for 50Hz motors—confirm motor plates before purchase.'],
                ['q' => 'What parts can Chun Zu CBF-35S and TS Precision NF-40 machines produce?', 'a' => 'Chun Zu cold bolt formers manufacture structural bolts, automotive studs, and stepped shafts at high speed, while TS Precision PROFORMA 4-slide formers manufacture electrical terminals, spring clips, and complex multi-bend wire/strip parts.'],
                ['q' => 'Which ports export Taiwanese industrial machinery globally?', 'a' => 'Equipment loads cleanly at Port of Kaohsiung (Taiwan\'s largest deepwater container hub) and Port of Taichung using ISPM-15 fumigated timber skids and dehumidified containers.'],
                ['q' => 'Can buyers request tooling lists and sample test parts?', 'a' => 'Yes. Enquire directly on the machine page to ask the seller for existing punch/die holders, cam sets, and sample part inspection photos.'],
            ],
        ],
        'South Korea' => [
            'authority_role' => 'Korean High-Speed Multi-Station Cold Former Technical Desk',
            'electrical_std' => '220V / 380V 3-phase 60Hz South Korean industrial standard; verify VFD frequency matching and neutral grounding prior to 50Hz installation.',
            'export_docs' => 'Stamped Korean OEM builder plate verification, commercial invoice, packing list, ISPM-15 crating certificate, and container booking via Port of Incheon or Busan.',
            'experience_checks' => [
                'Jinu Precision PF-Series 6-Station Headers: inspect high-speed 160 SPM transfer finger synchronization, crank wrist-pin clearance, and die-block alignment.',
                'High-Pressure Forced Lube Circuit: verify multi-point oil distribution manifold gauges and return-filter magnetic plugs for brass or babbitt debris.',
                'Wire Straightener & Main Clutch Assembly: test pneumatic brake stoppage response and variable-speed drive parameter stability.',
            ],
            'ecosystem_deep_dive' => 'Incheon and Namdong Industrial Complex host advanced Korean fastener equipment makers led by Jinu Precision, famous for stiff multi-station cold parts formers rated around 120 Tons at up to 160 strokes per minute. South Korean automotive and electronics hardware plants maintain disciplined lubrication logs and run metric tool-holder standards compatible with Japanese and Taiwanese die shops. Buyers importing Korean headers through Port of Incheon inspect clutch brake air pressure, forced-lubrication pump pressure drops, and main inverter capacity so high-speed 6-station forming lines commission cleanly abroad.',
            'custom_faqs' => [
                ['q' => 'Why do fastener manufacturers source Jinu Precision cold formers from South Korea?', 'a' => 'Jinu Precision parts formers combine high stroke rates (up to 160 SPM) with 6-station transfer versatility and accessible spare tooling compatibility at attractive secondary acquisition cost compared to new European headers.'],
                ['q' => 'What checks apply when running a Korean 60Hz cold header in a 50Hz country?', 'a' => 'Inspect main drive inverter rating (VFD handles 50Hz/60Hz input smoothly) and verify auxiliary oil-lubrication pump motor nameplates for 50Hz thermal operation.'],
                ['q' => 'How is machinery dispatched out of Incheon?', 'a' => 'Incheon industrial plants sit minutes from Port of Incheon container terminals with direct feeder and main-line connections worldwide.'],
                ['q' => 'How can buyers obtain machine videos and nameplate documentation?', 'a' => 'Click Enquire Now on the Korean machine listing to request high-res serial plate images, operating cycle videos, and inspection scheduling directly from the seller.'],
            ],
        ],
        'Italy' => [
            'authority_role' => 'Northern Italy Digital Textile & Printing Engineering Desk',
            'electrical_std' => '400V 3-phase 50Hz European industrial supply with regulated compressed air and climate-controlled ink temperature circuits.',
            'export_docs' => 'Italian OEM builder plate documentation, CE conformity marks, commercial invoice, vacuum-sealed printhead transport packaging, and export via Port of Genoa or Milan cargo terminals.',
            'experience_checks' => [
                'MS Printing Solutions Digital Textile Systems (Como): evaluate Kyocera/Ricoh piezoelectric nozzle-test patterns across full print width and ink degassing pump stability.',
                'Thermo-Adhesive Belt & Dryer Alignment: check sticky-belt tracking tension, fabric washing drum spray jets, and curing tunnel thermal uniformity.',
                'RIP Software & Ink Flushing Status: verify whether heads are properly flushed with storage/preserving fluid if powered down prior to ocean freight.',
            ],
            'ecosystem_deep_dive' => 'Como in Northern Italy\'s Lombardy region stands alongside Milan as the world\'s historic innovation cluster for digital fabric printing and industrial finishing engineering, led by MS Printing Solutions. Unlike heavy steel-forming presses, evaluating pre-owned Italian digital textile printers centers critically on printhead firing health, linear encoder cleanliness, belt-tracking servo accuracy, and whether ink circuits were professionally flushed before decommissioning. International buyers sourcing equipment out of Como verify head test charts and printhead serial dates alongside transport climate sealing via Milan air-cargo or Genoa seaport.',
            'custom_faqs' => [
                ['q' => 'What is the most important inspection step before buying a used MS Printing digital textile printer in Italy?', 'a' => 'Always request a recent nozzle-check print pattern, confirm exact printhead hours/replacements, and ensure ink delivery lines are either running live or properly flushed with manufacturer storage solution prior to crating.'],
                ['q' => 'Do 400V 50Hz Italian printing lines run on Indian 415V 50Hz power?', 'a' => 'Yes. Both regions operate at 50Hz; using a precision digital servo voltage stabilizer alongside clean compressed air and humidity control preserves printhead longevity.'],
                ['q' => 'How are large-format digital printers shipped out of Como?', 'a' => 'Technicians drain/cap ink tanks, lock carriage gantries, wrap assemblies inside anti-static climate crates, and dispatch via overland truck to Genoa seaport or Milan Malpensa cargo freight.'],
                ['q' => 'Are print samples and RIP configuration details shared on enquiry?', 'a' => 'Yes. Submit an enquiry directly on the machine page to request fabric test samples, belt condition photos, and seller walkthrough videos.'],
            ],
        ],
        'India' => [
            'authority_role' => 'Indian Automotive Forging, Stamping, CNC & Plastics Technical Desk',
            'electrical_std' => '415V / 440V 3-phase 50Hz national industrial standard (often upgraded with Delta VFDB, Control Techniques, or Siemens Sinamics VFD drives).',
            'export_docs' => 'Domestic Indian GST Tax Invoice, E-Way Bill interstate transport documentation, OEM builder plates, and import-export support via Chennai, JNPT Mumbai, Mundra, or Pipavav seaports.',
            'experience_checks' => [
                'Domestic Cold Forging Headers (Sakamura BPF-540 Chennai): inspect under-power oil cooling flow, Over Top PKO (1–5) ejection timing, universal finger transfer wear, and Delta/Control Techniques VFD fault history.',
                'Regional CNC & Stamping Capacity (Pune, Bengaluru, Coimbatore, Faridabad): verify 415V step-down transformer capacity for imported Japanese 200V units and measure hydraulic clutch oil clarity.',
                'Multi-Hub Interstate Rigging Logistics: verify overhead gantry height, low-bed hydraulic axle capacity (e.g., ~44 Ton Sakamura lines), and floor anchor layouts before dispatch.',
            ],
            'ecosystem_deep_dive' => 'India\'s manufacturing network spans specialized regional hubs—fasteners and automotive forging in Chennai and Ludhiana, Tier-1 sheet stamping in Pune and Faridabad, aerospace CNC turning in Bengaluru and Coimbatore, plastics molding in Ahmedabad, and machine-tool precision in Rajkot and Mumbai. Purchasing verified domestic inventory such as the under-power Sakamura BPF-540 in Chennai eliminates ocean transit delays, customs clearance fees, and foreign-currency transformer surprises, while physical plant visits allow maintenance engineers to inspect parts output live on the shop floor. Where specific multi-axis CNCs or specialized presses are sourced abroad, Joule Machine Hub connects Indian plants directly with port-ready international owners feeding JNPT, Mundra, Pipavav, and Chennai terminals.',
            'custom_faqs' => [
                ['q' => 'What advantages do Indian buyers get when sourcing verified domestic machines like the Chennai Sakamura BPF-540?', 'a' => 'Domestic equipment eliminates international sea-freight waits and import duty clearance, supports immediate physical plant inspection under 415V 50Hz power, and moves directly by low-bed highway trailer with GST Tax Invoice and E-Way Bill.'],
                ['q' => 'Which Indian industrial hubs does Joule Machine Hub cover?', 'a' => 'Dedicated sourcing hubs cover Chennai, Pune, Bengaluru, Coimbatore, Mumbai, Delhi, Ahmedabad, Rajkot, Ludhiana, and Faridabad—connecting buyers to both local assets and dispatch-ready national/global machinery.'],
                ['q' => 'Do domestic machines include electrical VFD and HMI upgrade documentation?', 'a' => 'Yes. Listings such as the Chennai Sakamura BPF-540 explicitly specify upgraded Siemens Simatic HMI, Delta VFDB, Control Techniques drives, and 75 kW motor details for plant electricians.'],
                ['q' => 'Can Indian factory owners list idle CNCs, presses, or headers for free?', 'a' => 'Yes. Verified Indian industrial plants and machinery owners can register free (no payment required under our special launch offer) to list up to 500 machines and receive direct B2B buyer enquiries.'],
            ],
        ],
    ],

    'cities' => [
        // 10 Major India Hubs
        'Chennai' => [
            'authority' => 'Tamil Nadu Automotive Forging & Export Corridor Technical Desk',
            'eeat_insight' => 'Ambattur, Guindy, Maraimalai Nagar, Sriperumbudur, and Oragadam plants rely heavily on multi-station cold headers and heavy blanking presses running multi-shift OEM schedules. When evaluating heavy cold forging machinery in Chennai, engineers prioritize checking oil cooler thermal drop, eccentric shaft main bearing clearances, and retrofitted VFD/HMI panel stability against warm coastal operating environments.',
            'inspection_tips' => [
                'Verify Over Top PKO punch knock-out adjustment and wire stop sensors under slow-inch under-power run.',
                'Check 415V VFD cabinet cooling fans and filter mats cleanly against humid industrial bay conditions.',
                'Confirm floor pit depth & 45-ton overhead crane/gantry bay clearance before booking multi-axle trailer haulage.',
            ],
        ],
        'Pune' => [
            'authority' => 'Maharashtra Automotive Press, CNC & Die-Mold Engineering Desk',
            'eeat_insight' => 'Pimpri-Chinchwad (PCMC), Chakan MIDC, Bhosari, and Ranjangaon Tier-1 suppliers demand tight slide parallelism and dependable hydraulic overload protection on 200T–630T straight-side stamping presses as well as rigid vertical machining centers for progressive dies. Most imported lines arrive via nearby JNPT Nhava Sheva along the Mumbai–Pune Expressway.',
            'inspection_tips' => [
                'Test wet-clutch air exhaust speed, brake stop-angle consistency, and slide gib clearances before press erection.',
                'Confirm step-down transformer kVA capacity if commissioning 200V Japanese Komatsu/Aida presses on Chakan MIDC 415V feeds.',
                'Audit bolster T-slot flatness and die-cushion nitrogen pressure retention prior to tooling setup.',
            ],
        ],
        'Bengaluru' => [
            'authority' => 'Karnataka Precision CNC, Aerospace & Sub-Micron Tooling Desk',
            'eeat_insight' => 'Peenya Industrial Area, Bommasandra, Jigani, and Bidadi house precision aerospace, EV drivetrain, and defence toolrooms where sub-micron geometric tolerances dictate machine selection. Engineers look closely at linear scale feedback health, spindle drawbar clamping force, oil-chiller delta-T performance, and servo tuning stability.',
            'inspection_tips' => [
                'Inspect spindle taper runout with test arbor and verify automatic tool-changer arm cam timing.',
                'Review axis pitch error compensation tables and confirm ballscrew backlash stays within micrometer specs.',
                'Install industrial online voltage stabilizers on BESCOM 415V feeders to protect Fanuc/Yasda servo amplifiers.',
            ],
        ],
        'Coimbatore' => [
            'authority' => 'Tamil Nadu Pump, Valve, Foundry & Precision Turning Desk',
            'eeat_insight' => 'Kurichi SIDCO, Peelamedu, Arasur, and Sulur precision subcontracting shops turn stainless pump shafts, brass valve stems, and ductile iron impellers requiring high-repeatability Swiss multi-spindle lathes and rigid machining centers connected along NH-544 to Chennai and Kochi seaports.',
            'inspection_tips' => [
                'Check Tornos 6-spindle carrier drum index lock pins and collet chuck concentricity under bar feed cycles.',
                'Verify cutting-oil filtration and brass/cast-iron chip-conveyor scraper integrity on continuous turning shifts.',
                'Assess nearby Kochi/Chennai road trailer schedules for sub-24-hour domestic machine transfer.',
            ],
        ],
        'Mumbai' => [
            'authority' => 'Western Port Gateway Heavy Fabrication & Molding Technical Desk',
            'eeat_insight' => 'Factories across Navi Mumbai TTC, Rabale, Turbhe, Thane-Belapur, Taloja, and Vasai MIDC act as both industrial users and Western India\'s fastest JNPT port-import staging hubs for high-tonnage mechanical presses, servo injection molding machines, and warehouse scissor lifts.',
            'inspection_tips' => [
                'Inspect marine/coastal corrosion protection (VCI oil film on bare cast ways) when staging import containers near JNPT.',
                'Check 415V MSEDCL / Tata Power phase-balance stability and crane clearance inside compact TTC industrial sheds.',
                'Schedule direct port-drayage flatbeds cleanly to avoid demurrage when unloading overseas 40ft Flat-Rack machinery.',
            ],
        ],
        'Delhi' => [
            'authority' => 'Delhi NCR Strip Forming, Switchgear Stamping & Print Packaging Desk',
            'eeat_insight' => 'Okhla, Bawana DSIIDC, Naraina, Patparganj, and Mayapuri manufacturers serve electronics hardware, switchgear clips, commercial packaging, and wide-format signage using TS Precision 4-slide strip formers, high-speed presses, Xiaojin cartridge packers, and solvent/textile printers.',
            'inspection_tips' => [
                'Verify cam-follower bearing surfaces and progressive feed-pitch accuracy on multislide wire/strip formers.',
                'Inspect air-dryer filtration and PLC memory battery dates on automated packaging and solvent printing systems.',
                'Confirm ICD Tughlakabad (TKD) or ICD Patparganj rail-import routing for containerized equipment.',
            ],
        ],
        'Ahmedabad' => [
            'authority' => 'Gujarat Plastics Injection Molding, Filling & GIDC Engineering Desk',
            'eeat_insight' => 'Vatva, Naroda, Odhav, Changodar, and Sanand GIDC clusters operate multi-shift packaging, automotive trim, and chemical container lines centered around Haitian Mars II and Ferromatik servo-hydraulic molding presses linked directly via dedicated freight routes to Mundra and Pipavav seaports.',
            'inspection_tips' => [
                'Check tie-bar parallelism, toggle bushing pin lubrication pressure, and KEBA screw-cushion consistency.',
                'Test closed-loop oil cooler sizing and cooling-tower water hardness before summer ambient peaks.',
                'Coordinate Mundra/Pipavav container clearance into Changodar or Vatva GIDC unloading docks cleanly.',
            ],
        ],
        'Rajkot' => [
            'authority' => 'Saurashtra Machine Tool, Fastener Header & Bearing Grinding Desk',
            'eeat_insight' => 'Shapar-Veraval, Metoda, and Aji GIDC factories specialize in precision bearings, automotive castings, brass fittings, and high-tensile fasteners, demanding heavy internal cylindrical grinders and multi-die cold bolt headers backed by rapid port access at Pipavav and Mundra.',
            'inspection_tips' => [
                'Inspect cut-off die block rigidity and wire-feed grip slippage on Chun Zu & Sakamura bolt formers.',
                'Measure workhead concentricity and hydraulic wheel-dressing slide smoothness on Wotan cylindrical grinders.',
                'Match 415V PGVCL feeder capacity with soft-starter or VFD drives on high-inertia cold heading flywheels.',
            ],
        ],
        'Ludhiana' => [
            'authority' => 'Punjab Fastener Cold Heading, Transfer Header & Press Hub Desk',
            'eeat_insight' => 'Focal Point, Dhandari Kalan, and Gill Road anchor India\'s densest fastener and auto-part forging ecosystem, consuming Japanese, Taiwanese, and Korean 5-die and 6-die cold parts formers alongside ICD Ludhiana rail container clearance directly onto GT Road.',
            'inspection_tips' => [
                'Audit 5-station & 6-station universal transfer finger timing and punch knock-out cam wear under full stroke.',
                'Inspect dual wire feed-roll hydraulic clamping pressure and motorized wire-stop safety interlocks.',
                'Plan NH-44 multi-axle low-bed haulage for domestic Chennai units or ICD Dhandari Kalan delivery for imports.',
            ],
        ],
        'Faridabad' => [
            'authority' => 'Haryana Sheet Metal Stamping, Tractor & Die Press Cluster Desk',
            'eeat_insight' => 'IMT Faridabad, Sector 24, Sector 25, and Ballabgarh house dense sheet metal stamping, tractor chassis, and two-wheeler tier suppliers seeking rigid 200T–630T mechanical power presses, progressive feeding lines, and heavy forging headers routed cleanly via ICD Faridabad / Ballabgarh.',
            'inspection_tips' => [
                'Check pneumatic die cushion cylinder seals and flywheel brake clutch pads prior to continuous blanking runs.',
                'Verify bolster window size, shut height range, and slide knockout bar compatibility with existing progressive dies.',
                'Confirm pit-foundation concrete depth drawings beforehand for presses exceeding 300 tons.',
            ],
        ],

        // 22 Global Industrial Hubs
        'Nagoya' => [
            'authority' => 'Chukyo Automotive Cold Forming & High-Speed Press Technical Desk',
            'eeat_insight' => 'Nagoya serves the heartland of Toyota-belt fastener and stamping production, hosting high-speed Yamada Dobby stamping presses and Daido multi-station cold formers kept under meticulous oil-analysis maintenance programs adjacent to Port of Nagoya.',
            'inspection_tips' => ['Verify dynamic balancer oil seals on high-speed presses.', 'Check Daido cold former transfer gear backlash & PKO springs.', 'Use Port of Nagoya open-top/flat-rack loading infrastructure.'],
        ],
        'Osaka' => [
            'authority' => 'Kansai Heavy Parts Former & Power Press Technical Desk',
            'eeat_insight' => 'Higashiosaka and Sakai workshops lead Japan\'s long-shaft cold extrusion industry using Jyoto NS5/NS6 parts formers up to 290 tf forging capacity and Nagao 300T mechanical presses with rapid access to Osaka Port terminals.',
            'inspection_tips' => ['Inspect long-shaft ejection guide bushes and forced oil coolers.', 'Review flywheel brake pad thickness under wet-run test.', 'Pack inside moisture-barrier export skids for Osaka containerization.'],
        ],
        'Tokyo' => [
            'authority' => 'Kanto Mechanical Straight-Side Stamping Press Technical Desk',
            'eeat_insight' => 'Tokyo and Keihin industrial districts house multi-hundred-ton Komatsu straight-side double-crank stamping presses prized globally for rigid weldments and low frame deflection during multi-stage progressive die blanking.',
            'inspection_tips' => ['Verify hydraulic overload protection (HOLP) pressure build and release.', 'Check digital slide height indicator calibration.', 'Dispatch directly out of Port of Tokyo or Yokohama.'],
        ],
        'Yokohama' => [
            'authority' => 'Kanagawa Precision Parts Former & Cold Header Technical Desk',
            'eeat_insight' => 'Yokohama industrial estates host reliable Naitoh PF-series multi-station cold headers featuring heavy 37 kW drives engineered for steady fastener output alongside direct Yokohama deepwater port access.',
            'inspection_tips' => ['Inspect shear quill condition and cut-off cam lobe wear.', 'Verify 37 kW motor insulation & V-belt drive tension.', 'Stage inside 20ft/40ft containers at Port of Yokohama.'],
        ],
        'Okayama' => [
            'authority' => 'Chugoku Sub-Micron CNC Jig Boring & Toolmaking Technical Desk',
            'eeat_insight' => 'Okayama precision machine shops operate heavy 7.5-ton Yasda YBM-640V2 CNC jig borers inside climate-controlled bays for aerospace housings, precision gearboxes, and optical die-mould pockets.',
            'inspection_tips' => ['Verify spindle bearing oil-air lubricator and thermal jacket pressure.', 'Test Z/X/Y linear encoder backlash with dial gauge checks.', 'Use specialized air-ride flatbed transport to Mizushima Port.'],
        ],
        'Kanagawa' => [
            'authority' => 'Keihin Progressive Stamping & Heavy Aida Press Technical Desk',
            'eeat_insight' => 'Kanagawa facilities operate heavy 200T to 500T Aida PMX and HMX mechanical power presses designed for tight dynamic deflection tolerances in precision electrical motor laminations and automotive brackets.',
            'inspection_tips' => ['Measure parallel slide accuracy across all four gib posts.', 'Inspect tie-rod preload indicators and counterbalance tank pressure.', 'Route directly to Yokohama/Tokyo maritime piers.'],
        ],
        'Ishikawa' => [
            'authority' => 'Hokuriku Mechanical Forming & Gap-Frame Press Technical Desk',
            'eeat_insight' => 'Ishikawa plants maintain reliable Komatsu E2W and H1F series 200T mechanical presses widely used across heavy brackets, appliance stamping, and precision blanking lines with clean builder plate provenance.',
            'inspection_tips' => ['Inspect C-frame throat gap opening alignment under load.', 'Verify rotary cam limit switch contacts cleanly.', 'Dispatch cleanly via Kanazawa or Toyama export corridors.'],
        ],
        'Aichi' => [
            'authority' => 'Aichi High-Speed Fastener Cold Heading Technical Desk',
            'eeat_insight' => 'Aichi\'s fastener corridor operates Asahi Sunac high-speed multi-blow headers engineered for compact automotive rivets, pins, and precision screw blanks under consistent Japanese preventive care.',
            'inspection_tips' => ['Test main wire straighten/feed pinch roller slip under cycling.', 'Audit cut-off knife timing and punch shift repeatability.', 'Consolidate via Port of Nagoya container terminals.'],
        ],
        'Kyoto' => [
            'authority' => 'Kyoto Sakamura Bolt Former & Cold Forging Technical Desk',
            'eeat_insight' => 'Kyoto is home territory to Sakamura Machine Co., Ltd., hosting BP-series bolt formers respected worldwide for rigid cast frames, crisp transfer finger geometry, and sustained forging accuracy across decades.',
            'inspection_tips' => ['Verify transfer finger jaw wear and main cam gear play.', 'Audit PKO knockout pins and lubrication distributor valves.', 'Arrange overland transport cleanly to Osaka/Kobe seaports.'],
        ],
        'Shanghai' => [
            'authority' => 'East China Aerial Access & Photovoltaic Testing Equipment Desk',
            'eeat_insight' => 'Shanghai equipment yards combine Dingli self-propelled electric scissor lifts and Shanghai Optech solar PV electroluminescence testing systems steps away from the world\'s busiest deepwater container port.',
            'inspection_tips' => ['Test scissor-lift hydraulic lift/lowering hold valves with rated load.', 'Verify NIR EL camera resolution samples on test PV cell modules.', 'Stuff cleanly at Shanghai Port terminals for sea transit.'],
        ],
        'Ningbo' => [
            'authority' => 'Ningbo Servo Injection Molding Capital Technical Desk',
            'eeat_insight' => 'As Haitian Plastics Machinery\'s home cluster, Ningbo offers verified Mars II MA1200II and MA1600II servo-hydraulic presses with clean screw/barrel wear records and direct Beilun deepwater loading.',
            'inspection_tips' => ['Check platen tie-bar strain balance & KEBA controller hours.', 'Inspect screw check-ring seal & servo pump oil cleanliness.', 'Load directly onto Port of Ningbo-Zhoushan vessels.'],
        ],
        'Shenzhen' => [
            'authority' => 'South China High-Speed CNC Tapping & Drilling Technical Desk',
            'eeat_insight' => 'Shenzhen Baoan and Guangming CNC parks supply compact Taide T-500 high-speed vertical drilling and tapping machining centers engineered for 3C housings, manifolds, and small precision components.',
            'inspection_tips' => ['Test high-speed ATC tool indexing time and spindle vibration.', 'Verify linear guideways and coolant tank pump performance.', 'Ship smoothly through nearby Yantian or Shekou ports.'],
        ],
        'Shijiazhuang' => [
            'authority' => 'Hebei Automated Cartridge Filling & Packaging Technical Desk',
            'eeat_insight' => 'Shijiazhuang industrial parks build Xiaojin automated silicone and PU cartridge sealant lines uniting empty-tube feeding, metering dosing cylinders, plunger insertion, and date coding.',
            'inspection_tips' => ['Verify pneumatic dosing valve O-rings and PLC HMI screens.', 'Check vacuum plunger inserter seal integrity during dry cycle.', 'Connect via highway trailer directly to Tianjin Port.'],
        ],
        'Moutier' => [
            'authority' => 'Swiss Jura Valley Multi-Spindle Precision Lathe Desk',
            'eeat_insight' => 'Moutier is the historic cradle of Swiss screw machining, offering Tornos Bechler SAS 16-6 multi-spindle automatic lathes built for simultaneous 6-spindle high-output turning of turned brass and steel parts.',
            'inspection_tips' => ['Evaluate Geneva spindle-drum locking index play carefully.', 'Confirm included cam sets, collets, and bar-feeder model.', 'Pack inside vacuum anti-rust crates for Rotterdam/Antwerp transit.'],
        ],
        'Singapore' => [
            'authority' => 'Jurong & Tuas Heavy Maritime Stamping Technical Desk',
            'eeat_insight' => 'Jurong heavy engineering facilities house Japanese 300T–400T mechanical power presses maintained to Singapore industrial safety standards with immediate flat-rack loading onto PSA Singapore ocean liners.',
            'inspection_tips' => ['Check bolster T-slots and press brake stop-time diagnostics.', 'Inspect control panel seals for tropical moisture protection.', 'Schedule PSA Jurong berth crating without inland re-handling.'],
        ],
        'Kuala Lumpur' => [
            'authority' => 'Klang Valley Keller Deep Vibrator & Foundation Rig Desk',
            'eeat_insight' => 'Klang Valley civil equipment yards maintain heavy Keller Vibrocat VC166 crawler rigs and vibro hangers engineered for marine/highway stone-column compaction near Port Klang RORO berths.',
            'inspection_tips' => ['Test hydraulic winch pressure, mast guides & vibrator megger ohms.', 'Inspect track chains and final drive gear oil.', 'Dispatch via Port Klang RORO or Flat-Rack liner services.'],
        ],
        'Düsseldorf' => [
            'authority' => 'Rhine-Ruhr Wotan Heavy Bore Grinding Technical Desk',
            'eeat_insight' => 'Düsseldorf machine tool plants maintain heavy Wotan Sn208/8G internal cylindrical grinders engineered for 500 mm bore precision finish grinding inside hydraulic cylinders, gear rings, and spindle sleeves.',
            'inspection_tips' => ['Check workhead spindle runout and internal grinding spindle bearings.', 'Verify hydrostatic slide pressure & coolant filtration.', 'Ship cleanly via Rhine corridor to Rotterdam/Antwerp seaports.'],
        ],
        'Mulfingen' => [
            'authority' => 'Baden-Württemberg Coil Pressing & Motor Winding Technical Desk',
            'eeat_insight' => 'Mulfingen precision electrical engineering plants supply German-spec ebm-papst single-spindle flyer winding and coil-pressing equipment optimized for compact stator assembly lines.',
            'inspection_tips' => ['Verify wire-guide nozzle concentricity and electronic tensioners.', 'Test 230V AC single-phase PLC sequence & safety light-curtains.', 'Route crated machines smoothly via Stuttgart freight corridors.'],
        ],
        'Kaohsiung' => [
            'authority' => 'Southern Taiwan High-Speed Cold Bolt Former Technical Desk',
            'eeat_insight' => 'Kaohsiung and Gangshan host the densest concentration of Chun Zu Machinery multi-station bolt formers, supported by deep local spare-tooling ecosystems and immediate Port of Kaohsiung container loading.',
            'inspection_tips' => ['Verify transfer finger jaw alignment & cut-off quill squareness.', 'Check 60Hz motor/VFD specs vs 50Hz destination power.', 'Stuff cleanly at Kaohsiung Port with ISPM-15 export skids.'],
        ],
        'Taichung' => [
            'authority' => 'Central Taiwan Multislide Radial-Cam Strip Former Desk',
            'eeat_insight' => 'Taichung Precision Machinery Park houses TS Precision PROFORMA 4-slide strip and wire forming machines engineered for high-speed automotive terminal clips, springs, and stamped copper brackets.',
            'inspection_tips' => ['Inspect 4-slide cam lobe wear and die-block toggle clearances.', 'Confirm strip straightener roller condition and feeder pitch.', 'Dispatch quickly via Port of Taichung ocean freight.'],
        ],
        'Incheon' => [
            'authority' => 'Korean Fastener Cold Heading & High-SPM Parts Former Desk',
            'eeat_insight' => 'Namdong Industrial Complex in Incheon builds and runs high-speed 160 SPM Jinu Precision PF-series 6-station cold parts formers minutes away from Port of Incheon container terminals.',
            'inspection_tips' => ['Test forced lubrication manifold pressures at high stroke speed.', 'Audit 6-station transfer synchronization and clutch brake pads.', 'Check 380V/220V VFD frequency parameters prior to Incheon dispatch.'],
        ],
        'Como' => [
            'authority' => 'Lombardy Digital Textile & Printing Engineering Desk',
            'eeat_insight' => 'Como in Northern Italy maintains MS Printing Solutions digital textile roll printers engineered for fashion silk and cotton mills, requiring printhead care and servo belt accuracy verification before shipment.',
            'inspection_tips' => ['Examine recent nozzle-check print charts across every head row.', 'Confirm sticky-belt adhesion/wash mechanism and ink flush status.', 'Arrange air-cargo (Milan Malpensa) or ocean (Genoa) climate crating.'],
        ],
    ],
];
