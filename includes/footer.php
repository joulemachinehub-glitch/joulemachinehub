<?php $showMobileStickyBar = empty($isPrivateSection); ?>
  <!-- ==================== CLEAN INDUSTRIAL B2B FOOTER (Exact Match to Reference Design) ==================== -->
  <footer class="bg-[#0b132b] text-slate-400 text-xs mt-auto relative z-10 border-t border-slate-800/80 <?php echo $showMobileStickyBar ? 'pb-20 lg:pb-0' : ''; ?> font-sans">
    
    <!-- MAIN 4-COLUMN FOOTER CONTENT (Responsive: 2 Columns on Mobile, 4 Columns on Tablet/Desktop) -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 lg:py-16">
      <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-12 gap-x-5 sm:gap-x-8 gap-y-9 lg:gap-12">
        
        <!-- Section 1 (Row 1 Left on Mobile, Col 1 on Desktop): Brand Logo, Bio & Socials -->
        <div class="col-span-2 md:col-span-1 lg:col-span-4 space-y-3.5 min-w-0">
          <!-- Logo matching Joule Machine Hub brand -->
          <a href="/" class="inline-block bg-white/95 px-3.5 py-2 rounded-xl shadow-sm group" title="Joule Machine Hub">
            <?php $footerLogoWebpVer = @filemtime(__DIR__ . '/../assets/images/logo-v2.webp') ?: ($logoVer ?? $assetVer ?? time()); ?>
            <picture class="block">
              <source srcset="/assets/images/logo-v2.webp?v=<?php echo $footerLogoWebpVer; ?>" type="image/webp">
              <img 
                src="/assets/images/logo-v2.png?v=<?php echo $logoVer ?? $assetVer ?? time(); ?>" 
                alt="Joule Machine Hub" 
                class="h-14 sm:h-16 w-auto max-w-full object-contain rounded-none transition-transform group-hover:scale-105"
                width="178"
                height="64"
                loading="lazy"
                decoding="async"
              >
            </picture>
          </a>

          <!-- Brand Bio -->
          <p class="text-xs text-slate-400 leading-relaxed max-w-sm">
            India's and worldwide trusted B2B portal for buying and selling second hand, used, and new industrial machinery.
          </p>

          <!-- Social Media Links (Official Facebook, Instagram & YouTube) -->
          <div class="flex items-center gap-2.5 pt-1 flex-wrap">
            <a 
              href="https://www.facebook.com/joulemachinehub" 
              target="_blank" 
              rel="noopener noreferrer" 
              class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-[#132238] hover:bg-slate-800 text-slate-200 hover:text-white border border-slate-700/80 hover:border-joule-yellow/60 text-xs font-bold transition-all shrink-0"
              aria-label="Follow Joule Machine Hub on Facebook"
              title="Joule Machine Hub on Facebook"
            >
              <svg class="w-3.5 h-3.5 text-blue-400 shrink-0" fill="currentColor" viewBox="0 0 320 512" aria-hidden="true"><path d="M80 299.3V512H196V299.3h86.5l18-97.8H196V166.9c0-51.7 20.3-71.5 72.7-71.5c16.3 0 29.4 .4 37 1.2V7.9C291.4 4 256.4 0 236.2 0C129.3 0 80 50.5 80 159.4v42.1H14v97.8H80z"/></svg>
              <span>Facebook</span>
            </a>

            <a 
              href="https://www.instagram.com/joulemachinehub/" 
              target="_blank" 
              rel="noopener noreferrer" 
              class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-[#132238] hover:bg-slate-800 text-slate-200 hover:text-white border border-slate-700/80 hover:border-joule-yellow/60 text-xs font-bold transition-all shrink-0"
              aria-label="Follow Joule Machine Hub on Instagram"
              title="Joule Machine Hub on Instagram"
            >
              <svg class="w-3.5 h-3.5 text-rose-400 shrink-0" fill="currentColor" viewBox="0 0 448 512" aria-hidden="true"><path d="M224.1 141c-63.6 0-114.9 51.3-114.9 114.9s51.3 114.9 114.9 114.9S339 319.5 339 255.9 287.7 141 224.1 141zm0 189.6c-41.1 0-74.7-33.5-74.7-74.7s33.5-74.7 74.7-74.7 74.7 33.5 74.7 74.7-33.6 74.7-74.7 74.7zm146.4-194.3c0 14.9-12 26.8-26.8 26.8-14.9 0-26.8-12-26.8-26.8s12-26.8 26.8-26.8 26.8 12 26.8 26.8zm76.1 27.2c-1.7-35.9-9.9-67.7-36.2-93.9-26.2-26.2-58-34.4-93.9-36.2-37-2.1-147.9-2.1-184.9 0-35.8 1.7-67.6 9.9-93.9 36.1s-34.4 58-36.2 93.9c-2.1 37-2.1 147.9 0 184.9 1.7 35.9 9.9 67.7 36.2 93.9s58 34.4 93.9 36.2c37 2.1 147.9 2.1 184.9 0 35.9-1.7 67.7-9.9 93.9-36.2 26.2-26.2 34.4-58 36.2-93.9 2.1-37 2.1-147.8 0-184.8zM398.8 388c-7.8 19.6-22.9 34.7-42.6 42.6-29.5 11.7-99.5 9-132.1 9s-102.7 2.6-132.1-9c-19.6-7.8-34.7-22.9-42.6-42.6-11.7-29.5-9-99.5-9-132.1s-2.6-102.7 9-132.1c7.8-19.6 22.9-34.7 42.6-42.6 29.5-11.7 99.5-9 132.1-9s102.7-2.6 132.1 9c19.6 7.8 34.7 22.9 42.6 42.6 11.7 29.5 9 99.5 9 132.1s2.7 102.7-9 132.1z"/></svg>
              <span>Instagram</span>
            </a>

            <a 
              href="https://www.youtube.com/@JouleMachinehub" 
              target="_blank" 
              rel="noopener noreferrer" 
              class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-[#132238] hover:bg-slate-800 text-slate-200 hover:text-white border border-slate-700/80 hover:border-joule-yellow/60 text-xs font-bold transition-all shrink-0"
              aria-label="Subscribe to Joule Machine Hub on YouTube"
              title="Joule Machine Hub on YouTube"
            >
              <svg class="w-3.5 h-3.5 text-red-500 shrink-0" fill="currentColor" viewBox="0 0 576 512" aria-hidden="true"><path d="M549.655 124.083c-6.281-23.65-24.787-42.276-48.284-48.597C458.781 64 288 64 288 64S117.22 64 74.629 75.486c-23.497 6.322-42.003 24.947-48.284 48.597-11.412 42.867-11.412 132.305-11.412 132.305s0 89.438 11.412 132.305c6.281 23.65 24.787 41.5 48.284 47.821C117.22 448 288 448 288 448s170.78 0 213.371-11.486c23.497-6.321 42.003-24.171 48.284-47.821 11.412-42.867 11.412-132.305 11.412-132.305s0-89.438-11.412-132.305zm-317.51 213.508V175.185l142.739 81.205-142.739 81.201z"/></svg>
              <span>YouTube</span>
            </a>
          </div>
        </div>

        <!-- Section 2 (Row 1 Right on Mobile, Col 2 on Desktop): CATEGORIES -->
        <div class="col-span-1 md:col-span-1 lg:col-span-2 space-y-3 min-w-0">
          <h4 class="text-white font-bold text-xs uppercase tracking-wider">
            CATEGORIES
          </h4>

          <ul class="space-y-2 text-xs text-slate-400">
            <li>
              <a href="/category/used-cnc-machining-centers" class="hover:text-white transition-colors block">CNC Machines</a>
            </li>
            <li>
              <a href="/category/used-lathes-turning" class="hover:text-white transition-colors block">Lathe Machines</a>
            </li>
            <li>
              <a href="/category/used-presses-stamping" class="hover:text-white transition-colors block">Power Presses</a>
            </li>
            <li>
              <a href="/category/used-cold-formers-headers" class="hover:text-white transition-colors block">Cold Formers</a>
            </li>
            <li>
              <a href="/category/used-plastic-injection-molding" class="hover:text-white transition-colors block">Injection Molding</a>
            </li>
            <li>
              <a href="/category/used-heavy-piling-drilling" class="hover:text-white transition-colors block">Piling &amp; Drilling</a>
            </li>
            <li>
              <a href="/category/used-filling-packaging-machinery" class="hover:text-white transition-colors block">Packaging Machines</a>
            </li>
            <li class="pt-1">
              <a href="/category" class="text-joule-yellow hover:text-amber-300 font-bold inline-flex items-center gap-1 transition-colors">
                <span>All Categories (13 Hubs)</span>
                <span>→</span>
              </a>
            </li>
          </ul>
        </div>

        <!-- Section 3 (Row 2 Left on Mobile, Col 3 on Desktop): POPULAR CITIES -->
        <div class="col-span-1 md:col-span-1 lg:col-span-3 space-y-3 min-w-0">
          <h4 class="text-white font-bold text-xs uppercase tracking-wider">
            POPULAR CITIES
          </h4>

          <ul class="grid grid-cols-2 gap-x-4 gap-y-2 text-xs text-slate-400">
            <li><a href="/city/nagoya" class="hover:text-white transition-colors block">Nagoya</a></li>
            <li><a href="/city/osaka" class="hover:text-white transition-colors block">Osaka</a></li>
            <li><a href="/city/tokyo" class="hover:text-white transition-colors block">Tokyo</a></li>
            <li><a href="/city/yokohama" class="hover:text-white transition-colors block">Yokohama</a></li>
            <li><a href="/city/shanghai" class="hover:text-white transition-colors block">Shanghai</a></li>
            <li><a href="/city/shenzhen" class="hover:text-white transition-colors block">Shenzhen</a></li>
            <li><a href="/city/ningbo" class="hover:text-white transition-colors block">Ningbo</a></li>
            <li><a href="/city/singapore" class="hover:text-white transition-colors block">Singapore</a></li>
            <li><a href="/city/kuala-lumpur" class="hover:text-white transition-colors block">Kuala Lumpur</a></li>
            <li><a href="/city/dusseldorf" class="hover:text-white transition-colors block">Düsseldorf</a></li>
            <li><a href="/city/taichung" class="hover:text-white transition-colors block">Taichung</a></li>
            <li><a href="/city/incheon" class="hover:text-white transition-colors block">Incheon</a></li>
          </ul>
          <div class="pt-1">
            <a href="/sitemap.php" class="text-joule-yellow hover:text-amber-300 font-bold inline-flex items-center gap-1 transition-colors text-xs">
              <span>All <?php echo !empty($cityHubs) ? count($cityHubs) : 23; ?> City Hubs</span>
              <span>→</span>
            </a>
          </div>
        </div>

        <!-- Section 4 (Row 2 Right on Mobile, Col 4 on Desktop): COMPANY & CONTACT INFO -->
        <div class="col-span-2 md:col-span-1 lg:col-span-3 space-y-3 min-w-0">
          <h4 class="text-white font-bold text-xs uppercase tracking-wider">
            COMPANY
          </h4>

          <ul class="space-y-2 text-xs text-slate-400">
            <li>
              <a href="/about" class="hover:text-white transition-colors block">About Us</a>
            </li>
            <li>
              <a href="/about" class="hover:text-white transition-colors block">How It Works</a>
            </li>
            <li>
              <a href="/blog" class="hover:text-joule-yellow transition-colors flex items-center gap-1.5 font-bold text-slate-300">
                <i class="fa-solid fa-newspaper text-[11px] text-joule-yellow"></i>
                <span>Machinery Blog &amp; Guides</span>
              </a>
            </li>
            <li>
              <a href="/" class="hover:text-white transition-colors block">Browse Machinery</a>
            </li>
            <li>
              <a href="/about" class="hover:text-white transition-colors block">Privacy Policy</a>
            </li>
            <li>
              <a href="/about" class="hover:text-white transition-colors block">Terms &amp; Conditions</a>
            </li>
          </ul>
        </div>

      </div>

      <!-- MACHINERY ALERTS & EMAIL SUBSCRIBE BAR -->
      <div class="mt-8 p-4 sm:p-5 rounded-2xl bg-[#101c3d] border border-slate-700/80 shadow-sm">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
          <div class="space-y-1 min-w-0">
            <div class="inline-flex items-center gap-1.5 text-[10px] font-black uppercase tracking-wider text-joule-yellow">
              <i class="fa-solid fa-envelope-circle-check"></i>
              <span>Machinery Updates &amp; Alerts</span>
            </div>
            <h4 class="text-white font-black text-sm sm:text-base leading-snug">
              Subscribe for Verified New &amp; Used Machine Alerts
            </h4>
            <p class="text-[11px] sm:text-xs text-slate-300 leading-relaxed">
              Get fresh industrial equipment listings and offers — emails delivered via <span class="text-joule-yellow font-bold">joulemachinehub@gmail.com</span>.
            </p>
          </div>

          <div class="w-full lg:w-auto shrink-0 min-w-0">
            <form
              id="footerSubscribeForm"
              action="/api/subscribe.php"
              method="POST"
              onsubmit="return submitFooterSubscribe(event)"
              class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full lg:w-auto"
            >
              <label for="footerSubscribeEmail" class="sr-only">Email address</label>
              <input
                type="email"
                id="footerSubscribeEmail"
                name="email"
                required
                placeholder="Enter your email address"
                autocomplete="email"
                class="w-full sm:w-64 lg:w-72 min-h-[44px] px-3.5 py-2.5 rounded-xl bg-slate-950/90 border border-slate-600/80 text-white placeholder-slate-400 text-xs font-medium focus:outline-none focus:border-joule-yellow focus:ring-1 focus:ring-joule-yellow min-w-0"
              >
              <button
                type="submit"
                id="footerSubscribeBtn"
                class="w-full sm:w-auto min-h-[44px] px-5 py-2.5 rounded-xl bg-joule-yellow hover:bg-amber-400 text-slate-950 font-black text-xs sm:text-sm inline-flex items-center justify-center gap-2 shrink-0 cursor-pointer transition-colors shadow-sm"
              >
                <i class="fa-solid fa-paper-plane text-xs"></i>
                <span>Subscribe</span>
              </button>
            </form>
            <div id="footerSubscribeMsg" role="status" aria-live="polite" class="hidden mt-2 text-xs font-bold"></div>
          </div>
        </div>
      </div>

      <!-- Global Country Hubs, India Hubs & OEM Manufacturers Quick Links Strip (Crawl Graph Reinforcement) -->
      <div class="mt-8 pt-6 border-t border-slate-800/80 space-y-3 text-[11px] text-slate-400">
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
          <span class="text-white font-bold uppercase tracking-wider shrink-0">India Hubs:</span>
          <a href="/city/chennai" class="hover:text-joule-yellow transition-colors">Chennai</a>
          <a href="/city/pune" class="hover:text-joule-yellow transition-colors">Pune</a>
          <a href="/city/bengaluru" class="hover:text-joule-yellow transition-colors">Bengaluru</a>
          <a href="/city/coimbatore" class="hover:text-joule-yellow transition-colors">Coimbatore</a>
          <a href="/city/mumbai" class="hover:text-joule-yellow transition-colors">Mumbai</a>
          <a href="/city/delhi" class="hover:text-joule-yellow transition-colors">Delhi NCR</a>
          <a href="/city/ahmedabad" class="hover:text-joule-yellow transition-colors">Ahmedabad</a>
          <a href="/city/rajkot" class="hover:text-joule-yellow transition-colors">Rajkot</a>
          <a href="/city/ludhiana" class="hover:text-joule-yellow transition-colors">Ludhiana</a>
          <a href="/city/faridabad" class="hover:text-joule-yellow transition-colors">Faridabad</a>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
            <span class="text-white font-bold uppercase tracking-wider shrink-0">Country Hubs:</span>
            <a href="/country/japan" class="hover:text-joule-yellow transition-colors">Japan</a>
            <a href="/country/china" class="hover:text-joule-yellow transition-colors">China</a>
            <a href="/country/singapore" class="hover:text-joule-yellow transition-colors">Singapore</a>
            <a href="/country/taiwan" class="hover:text-joule-yellow transition-colors">Taiwan</a>
            <a href="/country/germany" class="hover:text-joule-yellow transition-colors">Germany</a>
            <a href="/country/switzerland" class="hover:text-joule-yellow transition-colors">Switzerland</a>
            <a href="/country/south-korea" class="hover:text-joule-yellow transition-colors">South Korea</a>
            <a href="/country/italy" class="hover:text-joule-yellow transition-colors">Italy</a>
            <a href="/country/malaysia" class="hover:text-joule-yellow transition-colors">Malaysia</a>
            <a href="/country/india" class="hover:text-joule-yellow transition-colors">India</a>
          </div>
          <div class="flex flex-wrap items-center md:justify-end gap-x-3 gap-y-1.5">
            <span class="text-white font-bold uppercase tracking-wider shrink-0">OEM Hubs:</span>
            <a href="/manufacturer/komatsu" class="hover:text-joule-yellow transition-colors">Komatsu</a>
            <a href="/manufacturer/amada" class="hover:text-joule-yellow transition-colors">Amada</a>
            <a href="/manufacturer/dingli" class="hover:text-joule-yellow transition-colors">Dingli</a>
            <a href="/manufacturer/haitian" class="hover:text-joule-yellow transition-colors">Haitian</a>
            <a href="/manufacturer/sakamura" class="hover:text-joule-yellow transition-colors">Sakamura</a>
            <a href="/sitemap.php" class="text-joule-yellow hover:underline font-bold">HTML Sitemap</a>
            <a href="/sitemap.xml" class="text-slate-300 hover:text-joule-yellow hover:underline font-bold">XML Index</a>
          </div>
        </div>
      </div>
    </div>

    <!-- BOTTOM COPYRIGHT, COMMUNITY & CREDITS STRIP -->
    <div class="border-t border-slate-800/80 bg-[#070d1f]/60 py-5 sm:py-6 px-4 sm:px-6 lg:px-8">
      <div class="max-w-7xl mx-auto flex flex-col lg:flex-row items-center justify-between gap-3.5 lg:gap-4 text-xs text-slate-400 text-center lg:text-left">
        <div class="flex flex-col sm:flex-row flex-wrap items-center justify-center lg:justify-start gap-1.5 sm:gap-2.5 text-slate-400">
          <span class="text-slate-300 font-medium">Joule Machine Hub Private Limited</span>
          <span class="hidden sm:inline text-slate-700" aria-hidden="true">&bull;</span>
          <span class="inline-flex items-center gap-1.5">
            <span>Made with</span>
            <span class="text-red-500" aria-hidden="true">❤️</span>
            <span>for India's industrial community</span>
          </span>
        </div>

        <a 
          href="https://digizentrix.com/" 
          target="_blank" 
          rel="noopener noreferrer" 
          class="group inline-flex flex-wrap items-center justify-center text-center gap-x-1.5 gap-y-1 px-3.5 py-2 rounded-xl bg-slate-900/90 hover:bg-slate-800 border border-slate-700/80 hover:border-joule-yellow/60 text-xs transition-all duration-200 shadow-xs max-w-full"
          title="SEO, Website Design and Development by Digizentrix"
        >
          <span class="inline-flex items-center gap-1.5 text-slate-400 font-medium">
            <i class="fa-solid fa-code text-joule-yellow text-[11px] shrink-0 group-hover:scale-110 transition-transform"></i>
            <span>SEO, Website Design &amp; Development by</span>
          </span>
          <span class="font-black tracking-wide text-white group-hover:text-joule-yellow transition-colors inline-flex items-center gap-1 shrink-0">
            <span>Digizentrix</span>
            <i class="fa-solid fa-arrow-up-right-from-square text-[9px] text-amber-400/90 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 transition-transform"></i>
          </span>
        </a>
      </div>

  </footer>

  <!-- ==================== MODALS ==================== -->

  <!-- 1. DIRECT CALL SELLER MODAL -->
  <div id="callModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-3 sm:p-4 modal-backdrop">
    <div class="bg-white rounded-2xl max-w-md w-full max-h-[90vh] flex flex-col overflow-hidden shadow-2xl border-2 border-joule-blue relative animate-in fade-in duration-200">
      
      <!-- Modal Header (Blue & Yellow) -->
      <div class="bg-joule-blue text-white p-4 sm:p-5 flex items-center justify-between gap-2 border-b-2 border-joule-yellow shrink-0">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-10 h-10 rounded-xl bg-joule-yellow text-slate-950 flex items-center justify-center font-bold text-lg shrink-0">
            <i class="fa-solid fa-phone-volume"></i>
          </div>
          <div class="min-w-0">
            <div class="text-[10px] uppercase font-black tracking-wider text-joule-yellow">
              Direct Machine Connect
            </div>
            <h3 class="text-sm sm:text-base font-black text-white leading-tight">Contact Machine Seller Directly</h3>
          </div>
        </div>
        <button onclick="closeCallModal()" class="w-8 h-8 rounded-full bg-blue-950 text-slate-300 hover:text-white flex items-center justify-center cursor-pointer shrink-0">
          ✕
        </button>
      </div>

      <!-- Scrollable Modal Content -->
      <div class="overflow-y-auto flex-1">
        <!-- Machine Snippet in Call Modal -->
        <div class="bg-slate-50 border-b border-slate-200 p-3.5 flex items-center gap-3">
          <img id="callModalImg" src="" alt="Machine" width="56" height="56" loading="lazy" decoding="async" class="w-14 h-14 rounded-lg object-cover border border-slate-200 shrink-0">
          <div class="min-w-0 flex-1 text-xs">
            <div id="callModalTitle" class="font-bold text-slate-900 truncate"></div>
            <div id="callModalPrice" class="text-joule-brightblue font-black text-sm"></div>
            <div id="callModalLocation" class="text-slate-500 truncate mt-0.5"></div>
          </div>
        </div>

        <!-- Seller Info & Action -->
        <div class="p-4 sm:p-6 space-y-4">
          
          <div class="bg-blue-50/60 border border-blue-200/80 rounded-2xl p-4">
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0 flex-1">
              <div class="text-[10px] uppercase font-bold text-blue-700">Verified Plant / Owner</div>
              <div id="callModalSellerName" class="font-black text-slate-900 text-sm sm:text-base break-words"></div>
              <div id="callModalContactPerson" class="text-xs text-slate-600 mt-0.5 break-words"></div>
            </div>
            <span class="bg-emerald-100 text-emerald-800 text-[10px] font-black px-2 py-0.5 rounded-full shrink-0 whitespace-nowrap">
              ✓ Verified Seller
            </span>
          </div>

          <div class="grid grid-cols-2 gap-2 text-xs border-t border-blue-100 pt-3 mt-3 text-slate-600">
            <div class="min-w-0">
              <span class="text-slate-400 block text-[10px] uppercase font-semibold">Avg Response:</span>
              <span class="font-bold text-emerald-600">Under 10 mins</span>
            </div>
            <div class="min-w-0">
              <span class="text-slate-400 block text-[10px] uppercase font-semibold">Location:</span>
              <span id="callModalSellerCity" class="font-bold text-slate-800 break-words"></span>
            </div>
          </div>
        </div>

        <!-- BIG NATIVE CALL BUTTON -->
        <button type="button" onclick="closeCallModal(); openInquiryModal(window.jmhCurrentMachine);" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-black text-sm sm:text-base py-3 sm:py-3.5 px-4 sm:px-6 rounded-2xl flex items-center justify-center gap-2.5 sm:gap-3 shadow-lg shadow-emerald-600/30 transition-transform hover:scale-[1.01] cursor-pointer">
          <div class="w-7 h-7 rounded-full bg-white/20 flex items-center justify-center shrink-0">
            <i class="fa-solid fa-file-signature"></i>
          </div>
          <span>Fill Instant Enquiry Form</span>
        </button>

        </div>
      </div>

      <!-- Trust bar -->
      <div class="bg-slate-50 border-t border-slate-200 p-3 text-center text-[10px] text-slate-500 shrink-0">
        <i class="fa-solid fa-shield-halved text-blue-600 mr-1"></i> Joule Machine Hub: Verified B2B Industrial Machinery Sourcing Portal.
      </div>

    </div>
  </div>

  <!-- 2. GET BEST PRICE / INQUIRY MODAL (IndiaMART Inspired) -->
  <div id="inquiryModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-3 sm:p-4 modal-backdrop">
    <div class="bg-white rounded-2xl max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden shadow-2xl border-2 border-joule-blue relative animate-in fade-in duration-200">
      
      <div class="bg-joule-blue text-white p-4 sm:p-5 flex items-center justify-between gap-2 border-b-2 border-joule-yellow shrink-0">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-10 h-10 rounded-xl bg-joule-yellow text-slate-950 flex items-center justify-center font-bold text-lg shrink-0">
            <i class="fa-solid fa-tags"></i>
          </div>
          <div class="min-w-0">
            <span class="text-[10px] uppercase font-black text-joule-yellow">B2B Machinery Sourcing</span>
            <h3 class="text-sm sm:text-base font-black text-white leading-tight">Get Best Price &amp; Machine Details</h3>
          </div>
        </div>
        <button onclick="closeInquiryModal()" class="w-8 h-8 rounded-full bg-blue-950 text-slate-300 hover:text-white flex items-center justify-center cursor-pointer shrink-0">
          ✕
        </button>
      </div>

      <!-- Machine Summary -->
      <div class="bg-slate-50 border-b border-slate-200 p-3.5 flex items-center gap-3 shrink-0">
        <img id="inquiryModalImg" src="" alt="Machine" width="56" height="56" loading="lazy" decoding="async" class="w-14 h-14 rounded-lg object-cover border border-slate-200 shrink-0">
        <div class="min-w-0 flex-1 text-xs">
          <div id="inquiryModalTitle" class="font-bold text-slate-900 truncate"></div>
          <div id="inquiryModalMeta" class="text-[11px] font-semibold text-slate-600 truncate"></div>
          <div id="inquiryModalPrice" class="text-joule-brightblue font-black text-sm"></div>
          <div class="text-slate-500 text-[11px]">Seller: <span id="inquiryModalSeller" class="font-semibold text-slate-700"></span></div>
        </div>
      </div>

      <!-- Form (Scrollable) -->
      <div class="p-4 sm:p-6 overflow-y-auto flex-1">
        <div id="inquirySuccess" class="hidden text-center py-6 space-y-3">
          <div class="w-14 h-14 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto text-2xl font-bold">
            ✓
          </div>
          <h4 class="text-lg font-black text-slate-900">Inquiry Sent Directly to Seller!</h4>
          <p class="text-xs text-slate-600">The seller has been notified with your requirements and will call your phone shortly.</p>
          <button onclick="closeInquiryModal()" class="bg-joule-blue text-white font-bold text-xs py-2 px-6 rounded-xl mt-2">
            Continue Browsing
          </button>
        </div>

        <form id="inquiryForm" onsubmit="submitInquiry(event)" autocomplete="off" class="space-y-3 text-xs">
          <input type="hidden" name="form_type" value="inquiry">
          <input type="hidden" name="machine_id" id="inqMachineId" value="">
          <input type="hidden" name="machine_title" id="inqMachineTitle" value="">
          <input type="hidden" name="machine_brand" id="inqMachineBrand" value="">
          <input type="hidden" name="machine_model" id="inqMachineModel" value="">
          <input type="hidden" name="machine_category" id="inqMachineCategory" value="">
          <input type="hidden" name="machine_year" id="inqMachineYear" value="">
          <input type="hidden" name="machine_location" id="inqMachineLocation" value="">
          <input type="hidden" name="machine_url" id="inqMachineUrl" value="">
          <input type="hidden" name="machine_price" id="inqMachinePrice" value="">
          <input type="hidden" name="seller_name" id="inqSellerName" value="">

          <div id="inquiryError" class="hidden bg-rose-50 border border-rose-200 text-rose-700 font-bold text-xs px-3 py-2 rounded-xl"></div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="min-w-0">
              <label class="block text-slate-700 font-bold mb-1">Your Full Name *</label>
              <input type="text" name="name" id="inqName" required autocomplete="off" placeholder="Enter your full name" class="w-full min-w-0 px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs">
            </div>
            <div class="min-w-0">
              <label class="block text-slate-700 font-bold mb-1">Company Name *</label>
              <input type="text" name="company_name" id="inqCompany" required autocomplete="off" placeholder="Enter your company name" class="w-full min-w-0 px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs">
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="min-w-0">
              <label class="block text-slate-700 font-bold mb-1">Email Address *</label>
              <input type="email" name="email" id="inqEmail" required autocomplete="off" placeholder="Enter your email address" class="w-full min-w-0 px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs">
            </div>
            <div class="min-w-0">
              <label class="block text-slate-700 font-bold mb-1">Mobile / Phone Number *</label>
              <input type="tel" name="phone" id="inqPhone" required autocomplete="off" placeholder="Enter mobile number" class="w-full min-w-0 px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs font-bold">
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
            <div class="min-w-0">
              <label class="block text-slate-700 font-bold mb-1">Country *</label>
              <select name="country" id="inqCountry" required class="w-full min-w-0 px-2.5 py-2 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs bg-white font-semibold">
                <option value="">Select Country *</option>
              </select>
            </div>
            <div class="min-w-0">
              <label class="block text-slate-700 font-bold mb-1">State / Province *</label>
              <select name="state" id="inqState" required class="w-full min-w-0 px-2.5 py-2 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs bg-white font-semibold">
                <option value="">Select State *</option>
              </select>
            </div>
            <div class="min-w-0">
              <label class="block text-slate-700 font-bold mb-1">City *</label>
              <select name="city" id="inqCity" required class="w-full min-w-0 px-2.5 py-2 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs bg-white font-semibold">
                <option value="">Select City *</option>
              </select>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="min-w-0">
              <label class="block text-slate-700 font-bold mb-1">Target Budget Offer *</label>
              <input type="text" name="budget" id="inqBudget" required autocomplete="off" placeholder="Enter target budget" class="w-full min-w-0 px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs">
            </div>
            <div class="min-w-0">
              <label class="block text-slate-700 font-bold mb-1">Purchase Timeline *</label>
              <select name="timeline" id="inqTimeline" required class="w-full min-w-0 px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs bg-white">
                <option value="">Select purchase timeline...</option>
                <option value="Immediate (< 7 Days)">Immediate (&lt; 7 Days)</option>
                <option value="Within 1 Month">Within 1 Month</option>
                <option value="Within 2-3 Months">Within 2-3 Months</option>
              </select>
            </div>
          </div>

          <div>
            <label class="block text-slate-700 font-bold mb-1">Note to Seller *</label>
            <textarea name="note" id="inqNote" rows="2" required autocomplete="off" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs" placeholder="Enter your requirements or notes for seller"></textarea>
          </div>

          <div class="pt-2">
            <button type="submit" id="inqSubmitBtn" class="w-full bg-joule-yellow hover:bg-amber-400 text-slate-950 font-black py-3 px-4 rounded-xl text-sm shadow-md transition-all flex items-center justify-center gap-2 cursor-pointer">
              <i class="fa-solid fa-paper-plane"></i>
              <span>Send Inquiry Directly to Seller</span>
            </button>
          </div>
        </form>
      </div>

    </div>
  </div>

  <!-- 3. POST USED / NEW MACHINE MODAL -->
  <div id="postModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-3 sm:p-4 modal-backdrop overflow-y-auto">
    <div class="bg-white rounded-2xl max-w-2xl w-full my-auto overflow-hidden shadow-2xl border-2 border-joule-blue relative max-h-[90vh] flex flex-col">
      
      <div class="bg-joule-blue text-white p-4 sm:p-5 flex items-center justify-between gap-2 border-b-2 border-joule-yellow shrink-0">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-10 h-10 rounded-xl bg-joule-yellow text-slate-950 flex items-center justify-center font-bold text-lg shrink-0">
            <i class="fa-solid fa-plus"></i>
          </div>
          <div class="min-w-0">
            <span class="text-[10px] uppercase font-black text-joule-yellow">Direct Seller Listing</span>
            <h3 class="text-sm sm:text-base font-black text-white leading-tight">Post Your Used or New Machine for Sale</h3>
          </div>
        </div>
        <button onclick="closePostModal()" class="w-8 h-8 rounded-full bg-blue-950 text-slate-300 hover:text-white flex items-center justify-center cursor-pointer shrink-0">
          ✕
        </button>
      </div>

      <div class="p-4 sm:p-6 overflow-y-auto flex-1">
        <div id="postSuccess" class="hidden text-center py-8 space-y-3">
          <div class="w-16 h-16 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center mx-auto text-3xl font-bold">
            <i class="fa-solid fa-clock-rotate-left"></i>
          </div>
          <h4 class="text-xl font-black text-slate-900">Machine Submitted for Admin Approval!</h4>
          <p class="text-xs text-slate-600">Notification has been sent to the Admin Desk. Once approved by our admin, your machine will be published live on Joule Machine Hub.</p>
          <button onclick="window.location.reload()" class="bg-joule-blue text-white font-bold text-xs py-2.5 px-6 rounded-xl mt-3 cursor-pointer">
            Done
          </button>
        </div>

        <form id="postForm" onsubmit="submitPostMachine(event)" autocomplete="off" class="space-y-3.5 text-xs">
          <input type="hidden" name="form_type" value="post_machine">
          <div id="postError" class="hidden bg-rose-50 border border-rose-200 text-rose-700 font-bold text-xs px-3 py-2 rounded-xl"></div>
          <div class="bg-amber-50 border border-amber-200 text-amber-900 p-3 rounded-xl text-[11px] flex items-center gap-2">
            <i class="fa-solid fa-shield-halved text-amber-600 text-base shrink-0"></i>
            <span>Submit your machine details below. Admin receives an instant notification and reviews every listing before publishing it live.</span>
          </div>

          <div>
            <label class="block text-slate-700 font-bold mb-1">Machine Name & Model *</label>
            <input type="text" name="machine_name" required autocomplete="off" placeholder="Enter machine make & model" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs">
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
              <label class="block text-slate-700 font-bold mb-1">Category *</label>
              <select name="category" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs bg-white">
                <option>CNC & Machining Centers</option>
                <option>Lathes & Turning</option>
                <option>Plastic & Moulding</option>
                <option>Sheet Metal & Fabrication</option>
                <option>Compressors & Utilities</option>
              </select>
            </div>
            <div>
              <label class="block text-slate-700 font-bold mb-1">Brand / Make *</label>
              <input type="text" name="brand" required autocomplete="off" placeholder="Enter brand name" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs">
            </div>
            <div>
              <label class="block text-slate-700 font-bold mb-1">Year of Make *</label>
              <input type="number" name="year" required autocomplete="off" placeholder="Enter year" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs">
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-slate-700 font-bold mb-1">Demand Price (₹ Lakhs) *</label>
              <input type="text" name="price" required autocomplete="off" placeholder="Enter asking price" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs">
            </div>
            <div>
              <label class="block text-slate-700 font-bold mb-1">Condition *</label>
              <select name="condition" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs bg-white">
                <option>Brand New / Factory Unused</option>
                <option>Like New / Surplus Unused</option>
                <option>Excellent (Running Condition)</option>
                <option>Good / Factory Maintained</option>
                <option>Refurbished / Serviced</option>
              </select>
            </div>
          </div>

          <div class="border-t border-slate-200 pt-3">
            <div class="font-black text-slate-900 text-sm mb-2">Seller Contact &amp; Plant Details</div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block text-slate-700 font-bold mb-1">Contact Person *</label>
                <input type="text" name="contact_person" required autocomplete="off" placeholder="Enter your full name" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs">
              </div>
              <div>
                <label class="block text-slate-700 font-bold mb-1">Company / Plant Name *</label>
                <input type="text" name="company_name" required autocomplete="off" placeholder="Enter company name" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs">
              </div>
              <div>
                <label class="block text-slate-700 font-bold mb-1">Email Address *</label>
                <input type="email" name="seller_email" required autocomplete="off" placeholder="Enter email address" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs">
              </div>
              <div>
                <label class="block text-slate-700 font-bold mb-1">Seller Mobile Number *</label>
                <input type="tel" name="seller_mobile" required autocomplete="off" placeholder="Enter mobile number" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs font-bold text-slate-900">
              </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 mt-3">
              <div class="min-w-0">
                <label class="block text-slate-700 font-bold mb-1">Country *</label>
                <select name="country" id="postCountry" required class="w-full min-w-0 px-2.5 py-2 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs bg-white font-semibold">
                  <option value="">Select Country *</option>
                </select>
              </div>
              <div class="min-w-0">
                <label class="block text-slate-700 font-bold mb-1">State / Province *</label>
                <select name="state" id="postState" required class="w-full min-w-0 px-2.5 py-2 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs bg-white font-semibold">
                  <option value="">Select State *</option>
                </select>
              </div>
              <div class="min-w-0">
                <label class="block text-slate-700 font-bold mb-1">City *</label>
                <select name="city" id="postCity" required class="w-full min-w-0 px-2.5 py-2 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs bg-white font-semibold">
                  <option value="">Select City *</option>
                </select>
              </div>
            </div>
          </div>

          <div class="pt-2">
            <button type="submit" id="postSubmitBtn" class="w-full bg-joule-yellow hover:bg-amber-400 text-slate-950 font-black py-3 px-4 rounded-xl text-sm shadow-md transition-all flex items-center justify-center gap-2 cursor-pointer">
              <i class="fa-solid fa-paper-plane"></i>
              <span>Submit Machine for Admin Approval</span>
            </button>
          </div>
        </form>
      </div>

    </div>
  </div>

<?php if ($showMobileStickyBar): ?>
  <!-- UNIFIED MOBILE STICKY BOTTOM ACTION BAR (Native App Feel on Mobile & Tablet < 1024px) -->
  <aside id="mobileStickyActionBar" class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t-2 border-slate-200 px-2 sm:px-4 py-2 flex items-center justify-between gap-1.5 sm:gap-2 shadow-2xl floating-mobile-bar">
    <?php if (!empty($isSingleProductPage) && !empty($machine)): 
      $mForBar = $machine;
      if (function_exists('getMachineUrl')) {
        $mForBar['url'] = '/' . ltrim(getMachineUrl($machine), '/');
      }
      $mSafeJson = htmlspecialchars(json_encode($mForBar), ENT_QUOTES, 'UTF-8');
    ?>
      <!-- Product Page Specific Mobile Bar: Direct Inquiry Form & Best Price -->
      <?php
        $mForBar['price_display'] = 'Price on Enquiry';
        unset($mForBar['price'], $mForBar['price_usd'], $mForBar['price_inr'], $mForBar['value_raw']);
        $mSafeJson = htmlspecialchars(json_encode($mForBar), ENT_QUOTES, 'UTF-8');
      ?>
      <button type="button" onclick="openInquiryModal(<?php echo $mSafeJson; ?>)" class="flex-1 min-w-0 bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white font-black py-2.5 px-2 rounded-xl text-[11px] sm:text-xs flex items-center justify-center gap-1.5 shadow-md shadow-emerald-600/30 cursor-pointer whitespace-nowrap">
        <i class="fa-solid fa-file-signature text-xs shrink-0"></i>
        <span>Enquire Now</span>
      </button>

      <button type="button" onclick="openInquiryModal(<?php echo $mSafeJson; ?>)" class="flex-1 min-w-0 bg-joule-navy hover:bg-blue-900 text-joule-yellow border border-joule-yellow/40 font-bold py-2.5 px-2 sm:px-3 rounded-xl text-[11px] sm:text-xs flex items-center justify-center gap-1 cursor-pointer shadow-sm whitespace-nowrap">
        <i class="fa-solid fa-tags shrink-0"></i>
        <span>Best Price</span>
      </button>
    <?php elseif (str_contains($_SERVER['REQUEST_URI'] ?? '', 'blog') || str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'blog')): ?>
      <!-- Blog & Article Reading Mode: Browse Machines & Categories -->
      <a href="/" class="flex-1 min-w-0 bg-emerald-600 hover:bg-emerald-700 text-white font-black py-2.5 px-2 sm:px-3 rounded-xl text-[11px] sm:text-xs flex items-center justify-center gap-1 shadow-md shadow-emerald-600/30 cursor-pointer whitespace-nowrap">
        <i class="fa-solid fa-boxes-stacked text-xs shrink-0"></i>
        <span>Machines</span>
      </a>

      <a href="/category" class="flex-1 min-w-0 bg-joule-navy hover:bg-blue-900 text-joule-yellow border border-joule-yellow/40 font-bold py-2.5 px-2 sm:px-3 rounded-xl text-[11px] sm:text-xs flex items-center justify-center gap-1 cursor-pointer shadow-sm whitespace-nowrap">
        <i class="fa-solid fa-shapes text-xs shrink-0"></i>
        <span>Categories</span>
      </a>

      <a href="/blog" class="shrink-0 bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-300 font-bold py-2.5 px-2.5 sm:px-3 rounded-xl text-[11px] sm:text-xs flex items-center justify-center gap-1 cursor-pointer shadow-sm whitespace-nowrap">
        <i class="fa-solid fa-newspaper text-xs shrink-0"></i>
        <span>Guides</span>
      </a>
    <?php elseif (!empty($hasMobileFilterDrawer) || in_array(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), ['/', '/index.php'], true)): ?>
      <!-- Homepage Mobile Bar: Browse Machines, Categories & Live Filters -->
      <a href="/" class="flex-1 min-w-0 bg-emerald-600 hover:bg-emerald-700 text-white font-black py-2.5 px-2 rounded-xl text-[11px] sm:text-xs flex items-center justify-center gap-1 shadow-md shadow-emerald-600/30 cursor-pointer whitespace-nowrap">
        <i class="fa-solid fa-boxes-stacked text-xs shrink-0"></i>
        <span>Machines</span>
      </a>

      <a href="/category" class="flex-1 min-w-0 bg-joule-navy hover:bg-blue-900 text-joule-yellow border border-joule-yellow/40 font-bold py-2.5 px-2 sm:px-2.5 rounded-xl text-[11px] sm:text-xs flex items-center justify-center gap-1 cursor-pointer shadow-sm whitespace-nowrap">
        <i class="fa-solid fa-shapes text-xs shrink-0"></i>
        <span>Categories</span>
      </a>

      <button type="button" onclick="if (document.getElementById('mobileFilterDrawerModal')) { openMobileFilterDrawer(); } else { window.location.href = '/category'; }" class="shrink-0 bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-300 font-bold py-2.5 px-2.5 sm:px-3 rounded-xl text-[11px] sm:text-xs flex items-center justify-center gap-1 cursor-pointer shadow-sm whitespace-nowrap">
        <i class="fa-solid fa-sliders text-xs shrink-0"></i>
        <span>Filters</span>
      </button>
    <?php else: ?>
      <!-- Hub / Utility Page Mobile Bar: Browse Machines, Categories & Free Upload -->
      <a href="/" class="flex-1 min-w-0 bg-emerald-600 hover:bg-emerald-700 text-white font-black py-2.5 px-2 rounded-xl text-[11px] sm:text-xs flex items-center justify-center gap-1 shadow-md shadow-emerald-600/30 cursor-pointer whitespace-nowrap">
        <i class="fa-solid fa-boxes-stacked text-xs shrink-0"></i>
        <span>Machines</span>
      </a>

      <a href="/category" class="flex-1 min-w-0 bg-joule-navy hover:bg-blue-900 text-joule-yellow border border-joule-yellow/40 font-bold py-2.5 px-2 sm:px-2.5 rounded-xl text-[11px] sm:text-xs flex items-center justify-center gap-1 cursor-pointer shadow-sm whitespace-nowrap">
        <i class="fa-solid fa-shapes text-xs shrink-0"></i>
        <span>Categories</span>
      </a>

      <a href="/register.php?role=seller" rel="nofollow" onclick="if (typeof openRegisterPopup === 'function') { openRegisterPopup('seller'); return false; }" class="shrink-0 bg-joule-yellow hover:bg-amber-400 text-slate-950 border border-amber-300 font-black py-2.5 px-2.5 sm:px-3 rounded-xl text-[11px] sm:text-xs flex items-center justify-center gap-1 cursor-pointer shadow-sm whitespace-nowrap">
        <i class="fa-solid fa-plus-circle text-xs shrink-0"></i>
        <span>Post Free</span>
      </a>
    <?php endif; ?>
  </aside>
<?php endif; ?>

<?php
if (!function_exists('isHolidayFreeUploadOfferActive') && file_exists(__DIR__ . '/membership.php')) {
    require_once __DIR__ . '/membership.php';
}
$showHolidayOfferRegPopups = (
    function_exists('isHolidayFreeUploadOfferActive')
    && isHolidayFreeUploadOfferActive()
    && !(function_exists('isLoggedIn') && isLoggedIn())
);
?>
<?php if ($showHolidayOfferRegPopups): ?>
  <!-- 4. CHRISTMAS & NEW YEAR 3 MONTHS FREE OFFER ACKNOWLEDGEMENT POPUP (STEP 1) -->
  <div id="holidayOfferAckModal" class="fixed inset-0 z-[60] hidden flex items-center justify-center p-2.5 sm:p-4 modal-backdrop overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="holidayOfferModalTitle">
    <div class="fixed inset-0 bg-slate-950/75" onclick="closeHolidayOfferModal()"></div>
    <div class="relative z-10 bg-white rounded-2xl sm:rounded-3xl max-w-lg w-full my-auto overflow-hidden shadow-2xl border-2 border-joule-yellow max-h-[94vh] flex flex-col">
      <!-- Top Festive Header -->
      <div class="bg-gradient-to-br from-joule-blue via-[#0d2d57] to-slate-900 text-white px-10 sm:px-14 py-3 sm:py-6 border-b-4 border-joule-yellow relative shrink-0 text-center">
        <button type="button" onclick="closeHolidayOfferModal()" aria-label="Close offer popup" class="absolute top-2.5 right-2.5 sm:top-3.5 sm:right-3.5 w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center cursor-pointer text-xs sm:text-sm z-10">
          ✕
        </button>
        <div class="inline-flex items-center gap-1 sm:gap-1.5 bg-emerald-500/20 border border-emerald-400/50 text-emerald-300 px-2.5 sm:px-3 py-0.5 sm:py-1 rounded-full text-[9px] sm:text-[11px] font-black uppercase tracking-wider mb-1 sm:mb-2 max-w-full">
          <i class="fa-solid fa-gift shrink-0"></i>
          <span>Christmas &amp; New Year Special Offer</span>
        </div>
        <div id="holidayOfferModalTitle" class="text-xl sm:text-4xl font-black text-joule-yellow tracking-tight leading-none">
          3 MONTHS FREE
        </div>
        <div class="text-[11px] sm:text-base font-extrabold text-white mt-1 sm:mt-1.5">
          Product Listing &amp; Upload
        </div>
      </div>

      <!-- Body -->
      <div class="p-3 sm:p-6 overflow-y-auto space-y-2 sm:space-y-4 text-slate-700">
        <p class="text-[11px] sm:text-sm text-slate-700 leading-snug sm:leading-relaxed text-center font-medium">
          Enjoy 3 months of free product listing and upload on <strong class="text-joule-blue">Joule Machine Hub</strong>, starting from your offer activation date.
        </p>
        <div class="text-center text-[10px] sm:text-[11px] font-bold text-amber-800 bg-amber-50 border border-amber-200 rounded-xl px-2.5 sm:px-3 py-1.5 sm:py-2 leading-snug">
          Offer free till <strong>Dec 31, 2026 (23:59)</strong> &bull; Registrations from <strong>Jan 1, 2027</strong> follow the paid process.
        </div>

        <div class="bg-slate-50 border border-slate-200 rounded-xl sm:rounded-2xl p-2.5 sm:p-4 space-y-1.5 sm:space-y-2.5">
          <div class="text-[11px] sm:text-xs font-black uppercase tracking-wider text-joule-blue flex items-center gap-1.5">
            <i class="fa-solid fa-file-contract text-amber-500"></i>
            <span>Offer Terms</span>
          </div>
          <ol class="list-decimal pl-4 sm:pl-5 space-y-1 sm:space-y-1.5 text-[11px] sm:text-xs text-slate-700 leading-snug sm:leading-relaxed font-medium">
            <li>Product listing and upload are free for the first 3 months.</li>
            <li>The free period starts from the offer activation date.</li>
            <li>After 3 months, applicable subscription or listing charges will apply.</li>
            <li>You can choose a paid plan to continue listing your products.</li>
          </ol>
        </div>

        <label class="flex items-start gap-2 sm:gap-2.5 p-2 sm:p-3 rounded-xl bg-amber-50/70 border border-amber-200 cursor-pointer text-[11px] sm:text-xs text-slate-800 font-semibold select-none">
          <input
            type="checkbox"
            id="holidayOfferAgreeCheck"
            onchange="toggleHolidayOfferAgree()"
            class="w-4 h-4 rounded text-emerald-600 border-slate-400 focus:ring-emerald-500 mt-0.5 shrink-0 cursor-pointer"
          >
          <span>I have read and agree to the above offer terms.</span>
        </label>

        <div class="space-y-1.5 sm:space-y-2 pt-0.5 sm:pt-1 text-center">
          <button
            type="button"
            id="holidayOfferContinueBtn"
            onclick="acknowledgeHolidayOfferAndContinue()"
            disabled
            class="w-full bg-slate-200 text-slate-400 font-black text-xs sm:text-sm py-2.5 sm:py-3.5 px-4 sm:px-6 rounded-xl sm:rounded-2xl transition-all flex items-center justify-center gap-2 cursor-not-allowed"
          >
            <span>Acknowledge &amp; Continue</span>
            <i class="fa-solid fa-arrow-right text-xs"></i>
          </button>
          <p class="text-[10px] sm:text-[11px] font-semibold text-slate-500">
            Registration will open after acknowledgement.
          </p>
        </div>
      </div>
    </div>
  </div>

  <!-- 5. REGISTRATION POPUP MODAL (STEP 2 AFTER ACKNOWLEDGEMENT) -->
  <div id="registerPopupModal" class="fixed inset-0 z-[60] hidden flex items-center justify-center p-3 sm:p-4 modal-backdrop overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="registerPopupModalTitle">
    <div class="fixed inset-0 bg-slate-950/75" onclick="closeRegisterPopupModal()"></div>
    <div class="relative z-10 bg-white rounded-3xl max-w-xl w-full my-auto overflow-hidden shadow-2xl border-2 border-joule-yellow max-h-[92vh] flex flex-col">
      <div class="bg-joule-blue text-white px-12 sm:px-14 py-4 sm:py-5 border-b-4 border-joule-yellow relative shrink-0 text-center">
        <button type="button" onclick="closeRegisterPopupModal()" aria-label="Close registration popup" class="absolute top-3 right-3 sm:top-3.5 sm:right-3.5 w-8 h-8 rounded-full bg-blue-950 text-slate-300 hover:text-white flex items-center justify-center cursor-pointer text-sm z-10">
          ✕
        </button>
        <div class="inline-flex items-center gap-1.5 bg-emerald-500/20 border border-emerald-400/50 text-emerald-300 px-2.5 sm:px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider mb-1.5 sm:mb-2 max-w-full">
          <i class="fa-solid fa-circle-check shrink-0"></i>
          <span>3 Months Free Offer Acknowledged</span>
        </div>
        <h3 id="registerPopupModalTitle" class="text-lg sm:text-2xl font-black text-white leading-tight">Create Company Account</h3>
        <p class="text-[11px] text-blue-200 mt-1">Register your verified industrial seller account — 6-digit Email OTP sent after submit.</p>
      </div>

      <div class="p-4 sm:p-6 overflow-y-auto flex-1 space-y-3 sm:space-y-4">
        <div id="regModalError" class="hidden p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-semibold"></div>

        <form id="registerPopupForm" action="/register.php" method="POST" onsubmit="return validateRegisterPopupForm(event)" class="space-y-2.5 sm:space-y-3.5">
          <input type="hidden" name="offer_acknowledged" id="regPopupOfferAck" value="1">

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Full Name <span class="text-red-500">*</span></label>
              <input type="text" name="name" required placeholder="e.g. Rajesh Kumar" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Company Name <span class="text-red-500">*</span></label>
              <input type="text" name="company" required placeholder="e.g. Precision Forge Tech Ltd" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue">
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Email Address <span class="text-red-500">*</span></label>
              <input type="email" name="email" required placeholder="name@company.com" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Mobile Number <span class="text-red-500">*</span></label>
              <input type="tel" name="phone" required placeholder="+91 98765 43210" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue">
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 bg-slate-50 p-3 rounded-2xl border border-slate-200">
            <div class="min-w-0">
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Country <span class="text-red-500">*</span></label>
              <select id="regModalCountry" name="country" required class="w-full min-w-0 px-2.5 py-2 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold bg-white">
                <option value="">Select Country *</option>
              </select>
            </div>
            <div class="min-w-0">
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">State / Province <span class="text-red-500">*</span></label>
              <select id="regModalState" name="state" required class="w-full min-w-0 px-2.5 py-2 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold bg-white">
                <option value="">Select State *</option>
              </select>
            </div>
            <div class="min-w-0">
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">City <span class="text-red-500">*</span></label>
              <select id="regModalCity" name="city" required class="w-full min-w-0 px-2.5 py-2 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold bg-white">
                <option value="">Select City *</option>
              </select>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Password <span class="text-red-500">*</span></label>
              <input type="password" id="regModalPass" name="password" minlength="6" required placeholder="Min 6 characters" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Confirm Password <span class="text-red-500">*</span></label>
              <input type="password" id="regModalConfirmPass" name="confirm_password" minlength="6" required placeholder="Re-enter password" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold focus:outline-none focus:border-joule-blue">
            </div>
          </div>

          <label class="flex items-start gap-2 cursor-pointer text-xs text-slate-600">
            <input type="checkbox" name="terms" value="1" required class="w-4 h-4 rounded text-blue-600 border-slate-300 mt-0.5 shrink-0">
            <span>I agree to the <a href="/about" target="_blank" rel="noopener noreferrer" class="text-blue-600 underline font-bold">Terms &amp; Conditions</a> and <a href="/about" target="_blank" rel="noopener noreferrer" class="text-blue-600 underline font-bold">Privacy Policy</a> of Joule Machine Hub.</span>
          </label>

          <button type="submit" class="w-full bg-joule-yellow hover:bg-amber-400 text-slate-950 font-black text-sm py-3.5 px-6 rounded-2xl shadow-lg shadow-amber-400/20 transition-all flex items-center justify-center gap-2 cursor-pointer">
            <i class="fa-solid fa-user-plus"></i>
            <span>Create Account</span>
          </button>
        </form>

        <div class="pt-3 border-t border-slate-200 text-center text-xs text-slate-600">
          Already have an account?
          <a href="/login.php" rel="nofollow" class="text-blue-600 hover:text-blue-800 font-black ml-1">Login</a>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

  <!-- Pre-indexed Lightweight Machine Dataset Externalized & Cached (Zero HTML Bloat) -->
  <?php
    $jmhMiniJsonFile = __DIR__ . '/../assets/data/machines-mini.json';
    $jmhSrcLatest = max(
      (int)@filemtime(__DIR__ . '/../data/machines.php'),
      (int)@filemtime(__DIR__ . '/../data/machines_custom.json'),
      (int)@filemtime(__DIR__ . '/../data/seller_products.json')
    );
    if (!is_file($jmhMiniJsonFile) || (int)@filemtime($jmhMiniJsonFile) < $jmhSrcLatest) {
      @mkdir(dirname($jmhMiniJsonFile), 0775, true);
      $minMachines = [];
      if (!empty($machines)) {
        foreach ($machines as $m) {
          if (isset($m['id'])) {
            $mId = (string)$m['id'];
            $minMachines[$mId] = [
              'id' => $mId,
              'title' => $m['title'] ?? '',
              'price_display' => 'Price on Enquiry',
              'images' => [ !empty($m['images'][0]) ? '/' . ltrim($m['images'][0], '/') : '/assets/images/haas-vmc-1.jpg' ],
              'seller' => [ 'name' => $m['seller']['name'] ?? 'Technical Procurement Desk' ],
              'year' => $m['year'] ?? '',
              'brand' => $m['brand'] ?? '',
              'model' => $m['model'] ?? '',
              'category' => $m['category'] ?? '',
              'city' => $m['city'] ?? '',
              'country' => $m['country'] ?? '',
              'slug' => $m['slug'] ?? '',
              'url' => function_exists('getMachineUrl') ? ('/' . ltrim(getMachineUrl($m), '/')) : (!empty($m['slug']) ? '/product/' . ltrim($m['slug'], '/') : '')
            ];
          }
        }
      }
      @file_put_contents($jmhMiniJsonFile, json_encode($minMachines, JSON_UNESCAPED_SLASHES));
    }
    $jmhMiniVer = @filemtime($jmhMiniJsonFile) ?: ($assetVer ?? time());
    $locMinExists = is_file(__DIR__ . '/../assets/js/locations.min.js');
    $locFileRel = $locMinExists ? '/assets/js/locations.min.js' : '/assets/js/locations.js';
    $locJsVer = @filemtime(__DIR__ . '/..' . $locFileRel) ?: ($assetVer ?? time());
    $mainMinExists = is_file(__DIR__ . '/../assets/js/main.min.js');
    $mainFileRel = $mainMinExists ? '/assets/js/main.min.js' : '/assets/js/main.js';
    $mainJsVer = @filemtime(__DIR__ . '/..' . $mainFileRel) ?: ($assetVer ?? time());
    $needLocImmediately = in_array(basename($_SERVER['PHP_SELF'] ?? ''), ['register.php', 'dashboard.php', 'admin.php'], true);
  ?>
  <script>
    window.JMH_MACHINES_URL = "/assets/data/machines-mini.json?v=<?php echo $jmhMiniVer; ?>";
    window.JMH_LOCATIONS_URL = "<?php echo $locFileRel; ?>?v=<?php echo $locJsVer; ?>";
  </script>
  <?php if ($needLocImmediately): ?>
  <script defer src="<?php echo $locFileRel; ?>?v=<?php echo $locJsVer; ?>"></script>
  <?php endif; ?>
  <script defer src="<?php echo $mainFileRel; ?>?v=<?php echo $mainJsVer; ?>"></script>
</body>
</html>
