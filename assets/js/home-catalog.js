window.JMH_EXTRA_CARDS = null;
(function() {
  window.viewAllExpanded = false;

  const cfg = window.JMH_HOME_CFG || {};
  window.JMH_EXTRA_CARDS_URL = cfg.extraUrl || "";
  const liveState = Object.assign({search:"",category:"All Categories",country:"All Countries",city:"All Cities",brand:"All Brands",year:"all",sort:"featured"}, cfg.state || {});

  // Safe global drawer open/close (clones SSR #filterSidebar links lazily on first mobile open)
  window.openMobileFilterDrawer = function() {
    const body = document.getElementById('mobileFilterDrawerBody');
    if (body && !body.dataset.hydrated) {
      body.dataset.hydrated = '1';
      const sidebar = document.getElementById('filterSidebar');
      if (sidebar) {
        Array.from(sidebar.children).slice(1, 6).forEach(function(sec) {
          const clone = sec.cloneNode(true);
          clone.querySelectorAll('[id]').forEach(function(n) { n.removeAttribute('id'); });
          body.appendChild(clone);
        });
      }
    }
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

  let __extraLoading = null;
  window.loadExtraCatalogCardsAsync = function(cb) {
    if (Array.isArray(window.JMH_EXTRA_CARDS)) {
      if (cb) cb();
      return;
    }
    if (!window.JMH_EXTRA_CARDS_URL) {
      window.JMH_EXTRA_CARDS = [];
      if (cb) cb();
      return;
    }
    if (!__extraLoading) {
      __extraLoading = fetch(window.JMH_EXTRA_CARDS_URL)
        .then(function(r) { return r.json(); })
        .then(function(arr) { window.JMH_EXTRA_CARDS = Array.isArray(arr) ? arr : []; })
        .catch(function() { window.JMH_EXTRA_CARDS = []; });
    }
    __extraLoading.then(function() { if (cb) cb(); });
  };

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
      const picHtml = (m.thumb ? '<source srcset="' + escapeHtml(m.thumb) + '" type="image/webp">' : '') + '<img src="' + escapeHtml(m.img || "") + '" alt="' + titleHtml + ' - Plant Floor in ' + escapeHtml((m.city || "") + ", " + (m.ctry || "")) + '" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" width="640" height="400" loading="lazy" decoding="async">';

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
            '<picture class="block w-full h-full">' + picHtml + '</picture>' +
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
    if (window.viewAllExpanded && !Array.isArray(window.JMH_EXTRA_CARDS) && window.JMH_EXTRA_CARDS_URL) {
      window.loadExtraCatalogCardsAsync(function() {
        window.ensureExtraCatalogCards();
        window.applyCatalogFilters();
      });
      return;
    }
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

    if ((hasActive || window.viewAllExpanded || liveState.sort !== "featured") && !Array.isArray(window.JMH_EXTRA_CARDS) && window.JMH_EXTRA_CARDS_URL) {
      window.loadExtraCatalogCardsAsync(function() {
        window.ensureExtraCatalogCards();
        window.applyCatalogFilters();
      });
      return;
    }

    if ((hasActive || window.viewAllExpanded || liveState.sort !== "featured") && typeof window.ensureExtraCatalogCards === "function") {
      window.ensureExtraCatalogCards();
    }

    const cards = getCards();
    if (!cards.length) return;

    let visibleCount = 0;
    const totalCount = (cfg.total || cards.length);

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

  // Initialize on page load only when non-default filters/sort require client sync (avoids pointless DOM re-append)
  document.addEventListener("DOMContentLoaded", function() {
    const hasInitActive = (
      liveState.search !== "" ||
      (liveState.category !== "All Categories" && liveState.category !== "") ||
      (liveState.country !== "All Countries" && liveState.country !== "") ||
      (liveState.city !== "All Cities" && liveState.city !== "") ||
      (liveState.brand !== "All Brands" && liveState.brand !== "") ||
      (liveState.year !== "all" && liveState.year !== "") ||
      liveState.sort !== "featured"
    );
    if (hasInitActive) {
      applyCatalogFilters();
    }
  });
})();
