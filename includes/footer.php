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
            <img 
              src="/assets/images/logo-v2.png?v=<?php echo $logoVer ?? $assetVer ?? time(); ?>" 
              alt="Joule Machine Hub" 
              class="h-14 sm:h-16 w-auto max-w-full object-contain rounded-none transition-transform group-hover:scale-105"
              width="178"
              height="64"
            >
          </a>

          <!-- Brand Bio -->
          <p class="text-xs text-slate-400 leading-relaxed max-w-sm">
            India's and worldwide trusted B2B portal for buying and selling second hand, used, and new industrial machinery.
          </p>

          <!-- Social Icons (LinkedIn, Instagram, Facebook) -->
          <div class="flex items-center gap-2.5 pt-1 flex-wrap">
            <!-- LinkedIn Button -->
            <a 
              href="javascript:void(0)" 
              class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-[#132238] hover:bg-[#1a2f4d] text-slate-300 hover:text-white flex items-center justify-center text-xs transition-all border border-slate-700/50 shrink-0"
              title="LinkedIn"
            >
              <i class="fa-brands fa-linkedin-in"></i>
            </a>

            <!-- Instagram Button -->
            <a 
              href="javascript:void(0)" 
              class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-[#132238] hover:bg-[#1a2f4d] text-slate-300 hover:text-white flex items-center justify-center text-xs transition-all border border-slate-700/50 shrink-0"
              title="Instagram"
            >
              <i class="fa-brands fa-instagram"></i>
            </a>

            <!-- Facebook Button -->
            <a 
              href="javascript:void(0)" 
              class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-[#132238] hover:bg-[#1a2f4d] text-slate-300 hover:text-white flex items-center justify-center text-xs transition-all border border-slate-700/50 shrink-0"
              title="Facebook"
            >
              <i class="fa-brands fa-facebook-f"></i>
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
            <li><a href="/city/kyoto" class="hover:text-white transition-colors block">Kyoto</a></li>
            <li><a href="/city/shanghai" class="hover:text-white transition-colors block">Shanghai</a></li>
            <li><a href="/city/ningbo" class="hover:text-white transition-colors block">Ningbo</a></li>
            <li><a href="/city/singapore" class="hover:text-white transition-colors block">Singapore</a></li>
            <li><a href="/city/kuala-lumpur" class="hover:text-white transition-colors block">Kuala Lumpur</a></li>
            <li><a href="/city/dusseldorf" class="hover:text-white transition-colors block">Düsseldorf</a></li>
            <li><a href="/city/taichung" class="hover:text-white transition-colors block">Taichung</a></li>
            <li><a href="/city/incheon" class="hover:text-white transition-colors block">Incheon</a></li>
            <li><a href="/city/como" class="hover:text-white transition-colors block">Como</a></li>
          </ul>
          <div class="pt-1">
            <a href="/sitemap.php#city-hubs" class="text-joule-yellow hover:text-amber-300 font-bold inline-flex items-center gap-1 transition-colors text-xs">
              <span>All 22 City Hubs</span>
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
              <a href="/about#how-it-works" class="hover:text-white transition-colors block">How It Works</a>
            </li>
            <li>
              <a href="/blog" class="hover:text-joule-yellow transition-colors flex items-center gap-1.5 font-bold text-slate-300">
                <i class="fa-solid fa-newspaper text-[11px] text-joule-yellow"></i>
                <span>Machinery Blog &amp; Guides</span>
              </a>
            </li>
            <?php
              if (file_exists(__DIR__ . '/../data/articles.php')) {
                  require_once __DIR__ . '/../data/articles.php';
              }
              if (!empty($articles) && is_array($articles)):
                foreach ($articles as $footerArt):
            ?>
            <li class="pl-3.5 border-l border-slate-800">
              <a href="/blog/<?php echo htmlspecialchars($footerArt['slug']); ?>" class="text-[11px] text-slate-400 hover:text-joule-yellow transition-colors block leading-snug">
                <?php echo htmlspecialchars($footerArt['short_title'] ?? $footerArt['title']); ?>
              </a>
            </li>
            <?php endforeach; endif; ?>
            <li>
              <button type="button" onclick="openRequirementModal()" class="hover:text-white transition-colors cursor-pointer text-left block">Contact Us</button>
            </li>
            <li>
              <a href="/#faqs" class="hover:text-white transition-colors block">Privacy Policy</a>
            </li>
            <li>
              <a href="/#faqs" class="hover:text-white transition-colors block">Terms &amp; Conditions</a>
            </li>
          </ul>
        </div>

      </div>
    </div>

    <!-- BOTTOM COPYRIGHT, COMMUNITY & CREDITS STRIP -->
    <div class="border-t border-slate-800/80 bg-[#070d1f]/60 py-5 sm:py-6 px-4 sm:px-6 lg:px-8">
      <div class="max-w-7xl mx-auto flex flex-col lg:flex-row items-center justify-between gap-3.5 lg:gap-4 text-xs text-slate-400 text-center lg:text-left">
        <div class="flex flex-col sm:flex-row flex-wrap items-center justify-center lg:justify-start gap-1.5 sm:gap-2.5 text-slate-400">
          <span class="text-slate-300 font-medium">&copy; <?php echo date('Y'); ?> Joule Machine Hub. All rights reserved.</span>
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
          <img id="callModalImg" src="" alt="Machine" class="w-14 h-14 rounded-lg object-cover border border-slate-200 shrink-0">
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
        <button type="button" onclick="closeCallModal(); openInquiryModal();" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-black text-sm sm:text-base py-3 sm:py-3.5 px-4 sm:px-6 rounded-2xl flex items-center justify-center gap-2.5 sm:gap-3 shadow-lg shadow-emerald-600/30 transition-transform hover:scale-[1.01] cursor-pointer">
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
        <img id="inquiryModalImg" src="" alt="Machine" class="w-14 h-14 rounded-lg object-cover border border-slate-200 shrink-0">
        <div class="min-w-0 flex-1 text-xs">
          <div id="inquiryModalTitle" class="font-bold text-slate-900 truncate"></div>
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
          <input type="hidden" name="machine_title" id="inqMachineTitle" value="">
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

  <!-- 4. POST REQUIREMENT MODAL (Matchmaking) -->
  <div id="requirementModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-3 sm:p-4 modal-backdrop">
    <div class="bg-white rounded-2xl max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden shadow-2xl border-2 border-joule-blue relative animate-in fade-in duration-200">
      
      <div class="bg-joule-blue text-white p-4 sm:p-5 flex items-center justify-between gap-2 border-b-2 border-joule-yellow shrink-0">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-10 h-10 rounded-xl bg-joule-yellow text-slate-950 flex items-center justify-center font-bold text-lg shrink-0">
            <i class="fa-solid fa-bullhorn"></i>
          </div>
          <div class="min-w-0">
            <span class="text-[10px] uppercase font-black text-joule-yellow">Direct Seller Broadcast</span>
            <h3 class="text-sm sm:text-base font-black text-white leading-tight">Post Your Buy Requirement</h3>
          </div>
        </div>
        <button onclick="closeRequirementModal()" class="w-8 h-8 rounded-full bg-blue-950 text-slate-300 hover:text-white flex items-center justify-center cursor-pointer shrink-0">
          ✕
        </button>
      </div>

      <div class="p-4 sm:p-6 overflow-y-auto flex-1">
        <div id="requirementSuccess" class="hidden text-center py-6 space-y-3">
          <div class="w-14 h-14 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto text-2xl font-bold">
            ✓
          </div>
          <h4 class="text-lg font-black text-slate-900">Requirement Broadcasted!</h4>
          <p class="text-xs text-slate-600">Verified machinery sellers matching your specifications have been notified and will call you directly.</p>
          <button onclick="closeRequirementModal()" class="bg-joule-blue text-white font-bold text-xs py-2 px-6 rounded-xl mt-2 cursor-pointer">
            Done
          </button>
        </div>

        <form id="requirementForm" onsubmit="submitRequirement(event)" autocomplete="off" class="space-y-3 text-xs">
          <input type="hidden" name="form_type" value="requirement">
          <div id="requirementError" class="hidden bg-rose-50 border border-rose-200 text-rose-700 font-bold text-xs px-3 py-2 rounded-xl"></div>
          <div>
            <label class="block text-slate-700 font-bold mb-1">Required Machine Type / Model *</label>
            <input type="text" name="required_machine" required autocomplete="off" placeholder="Enter machine type or model needed" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs">
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-slate-700 font-bold mb-1">Your Full Name *</label>
              <input type="text" name="buyer_name" required autocomplete="off" placeholder="Enter your full name" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs">
            </div>
            <div>
              <label class="block text-slate-700 font-bold mb-1">Company Name *</label>
              <input type="text" name="buyer_company" required autocomplete="off" placeholder="Enter company name" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs">
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-slate-700 font-bold mb-1">Email Address *</label>
              <input type="email" name="buyer_email" required autocomplete="off" placeholder="Enter your email address" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs">
            </div>
            <div>
              <label class="block text-slate-700 font-bold mb-1">Mobile / Phone Number *</label>
              <input type="tel" name="buyer_phone" required autocomplete="off" placeholder="Enter mobile number" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs font-bold text-slate-900">
            </div>
          </div>

          <div>
            <label class="block text-slate-700 font-bold mb-1">Your Budget Range *</label>
            <input type="text" name="budget" required autocomplete="off" placeholder="Enter target budget" class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs">
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
            <div class="min-w-0">
              <label class="block text-slate-700 font-bold mb-1">Country *</label>
              <select name="country" id="reqCountry" required class="w-full min-w-0 px-2.5 py-2 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs bg-white font-semibold">
                <option value="">Select Country *</option>
              </select>
            </div>
            <div class="min-w-0">
              <label class="block text-slate-700 font-bold mb-1">State / Province *</label>
              <select name="state" id="reqState" required class="w-full min-w-0 px-2.5 py-2 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs bg-white font-semibold">
                <option value="">Select State *</option>
              </select>
            </div>
            <div class="min-w-0">
              <label class="block text-slate-700 font-bold mb-1">City *</label>
              <select name="preferred_city" id="reqCity" required class="w-full min-w-0 px-2.5 py-2 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs bg-white font-semibold">
                <option value="">Select City *</option>
              </select>
            </div>
          </div>

          <div class="pt-2">
            <button type="submit" id="reqSubmitBtn" class="w-full bg-joule-yellow hover:bg-amber-400 text-slate-950 font-black py-3 px-4 rounded-xl text-sm shadow-md transition-all flex items-center justify-center gap-2 cursor-pointer border border-amber-300">
              <i class="fa-solid fa-paper-plane"></i>
              <span>Receive Direct Quotes from Verified Sellers</span>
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
      $mSafeJson = htmlspecialchars(json_encode($machine), ENT_QUOTES, 'UTF-8');
    ?>
      <!-- Product Page Specific Mobile Bar: Direct Inquiry Form & Best Price -->
      <button type="button" onclick="openInquiryModal(<?php echo $mSafeJson; ?>)" class="flex-1 min-w-0 bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white font-black py-2.5 px-2 rounded-xl text-[11px] sm:text-xs flex items-center justify-center gap-1.5 shadow-md shadow-emerald-600/30 cursor-pointer whitespace-nowrap">
        <i class="fa-solid fa-file-signature text-xs shrink-0"></i>
        <span>Enquire Now</span>
      </button>

      <button type="button" onclick="openInquiryModal(<?php echo $mSafeJson; ?>)" class="flex-1 min-w-0 bg-joule-navy hover:bg-blue-900 text-joule-yellow border border-joule-yellow/40 font-bold py-2.5 px-2 sm:px-3 rounded-xl text-[11px] sm:text-xs flex items-center justify-center gap-1 cursor-pointer shadow-sm whitespace-nowrap">
        <i class="fa-solid fa-tags shrink-0"></i>
        <span>Best Price</span>
      </button>
    <?php elseif (str_contains($_SERVER['REQUEST_URI'] ?? '', 'blog') || str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'blog')): ?>
      <!-- Blog & Article Reading Mode: Quick Inquiry & Categories -->
      <button type="button" onclick="openRequirementModal()" class="flex-1 min-w-0 bg-emerald-600 hover:bg-emerald-700 text-white font-black py-2.5 px-2 sm:px-3 rounded-xl text-[11px] sm:text-xs flex items-center justify-center gap-1 shadow-md shadow-emerald-600/30 cursor-pointer whitespace-nowrap">
        <i class="fa-solid fa-file-signature text-xs shrink-0"></i>
        <span>Post RFQ</span>
      </button>

      <a href="/category" class="flex-1 min-w-0 bg-joule-navy hover:bg-blue-900 text-joule-yellow border border-joule-yellow/40 font-bold py-2.5 px-2 sm:px-3 rounded-xl text-[11px] sm:text-xs flex items-center justify-center gap-1 cursor-pointer shadow-sm whitespace-nowrap">
        <i class="fa-solid fa-shapes text-xs shrink-0"></i>
        <span>Categories</span>
      </a>

      <a href="/blog" class="shrink-0 bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-300 font-bold py-2.5 px-2.5 sm:px-3 rounded-xl text-[11px] sm:text-xs flex items-center justify-center gap-1 cursor-pointer shadow-sm whitespace-nowrap">
        <i class="fa-solid fa-newspaper text-xs shrink-0"></i>
        <span>Guides</span>
      </a>
    <?php else: ?>
      <!-- Global Mobile Bar: Quick Enquiry & Filter/RFQ Drawer -->
      <button type="button" onclick="openRequirementModal()" class="flex-1 min-w-0 bg-emerald-600 hover:bg-emerald-700 text-white font-black py-2.5 px-2 rounded-xl text-[11px] sm:text-xs flex items-center justify-center gap-1 shadow-md shadow-emerald-600/30 cursor-pointer whitespace-nowrap">
        <i class="fa-solid fa-file-signature text-xs shrink-0"></i>
        <span>Enquire</span>
      </button>

      <button type="button" onclick="openRequirementModal()" class="flex-1 min-w-0 bg-joule-navy hover:bg-blue-900 text-joule-yellow border border-joule-yellow/40 font-bold py-2.5 px-2 sm:px-2.5 rounded-xl text-[11px] sm:text-xs flex items-center justify-center gap-1 cursor-pointer shadow-sm whitespace-nowrap">
        <i class="fa-solid fa-clipboard-list text-xs shrink-0"></i>
        <span>Post RFQ</span>
      </button>

      <button type="button" onclick="if (document.getElementById('mobileFilterDrawerModal')) { openMobileFilterDrawer(); } else { window.location.href = 'index.php#catalog'; }" class="shrink-0 bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-300 font-bold py-2.5 px-2.5 sm:px-3 rounded-xl text-[11px] sm:text-xs flex items-center justify-center gap-1 cursor-pointer shadow-sm whitespace-nowrap">
        <i class="fa-solid fa-sliders text-xs shrink-0"></i>
        <span>Filters</span>
      </button>
    <?php endif; ?>
  </aside>
<?php endif; ?>

  <!-- Pre-indexed Lightweight Machine Dataset for Ultra-Fast Modal Execution -->
  <script>
    window.JMH_MACHINES = <?php 
      $minMachines = [];
      if (!empty($machines)) {
        foreach ($machines as $m) {
          if (isset($m['id'])) {
            $mId = (string)$m['id'];
            $minMachines[$mId] = [
              'id' => $mId,
              'title' => $m['title'] ?? '',
              'price_display' => $m['price_display'] ?? '',
              'price' => $m['price'] ?? 0,
              'images' => [ !empty($m['images'][0]) ? '/' . ltrim($m['images'][0], '/') : '/assets/images/haas-vmc-1.jpg' ],
              'seller' => [ 'name' => $m['seller']['name'] ?? 'Technical Procurement Desk' ],
              'year' => $m['year'] ?? '',
              'brand' => $m['brand'] ?? '',
              'model' => $m['model'] ?? '',
              'category' => $m['category'] ?? '',
              'city' => $m['city'] ?? '',
              'country' => $m['country'] ?? ''
            ];
          }
        }
      }
      echo json_encode($minMachines, JSON_UNESCAPED_SLASHES);
    ?>;
  </script>

  <!-- JavaScript for Cascading Locations, Modals & Direct Calling -->
  <script src="/assets/js/locations.js?v=<?php echo $assetVer ?? time(); ?>"></script>
  <script src="/assets/js/main.js?v=<?php echo $assetVer ?? time(); ?>"></script>
</body>
</html>
