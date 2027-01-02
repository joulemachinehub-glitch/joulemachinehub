// Joule Machine Hub - Core Client Logic for Direct Calling & Modals

// GA4 & GTM Event Dispatcher Helper (Fix Pack 1 Item 9 — strictly non-PII parameters)
function jmhInferPageType() {
  const p = (window.location.pathname || '/').toLowerCase();
  if (p === '/' || p === '/index.php') return 'home';
  if (p.indexOf('/sell-machinery') === 0) return 'sell_machinery';
  if (p.indexOf('/product/') === 0 || p.indexOf('/machine/') === 0) return 'product';
  if (p === '/category' || p === '/categories') return 'categories_hub';
  if (p.indexOf('/category/') === 0) return 'category';
  if (p.indexOf('/country/') === 0) return 'country';
  if (p.indexOf('/city/') === 0) return 'city';
  if (p.indexOf('/manufacturer/') === 0) return 'manufacturer';
  if (p === '/blog' || p === '/blogs') return 'blog_hub';
  if (p.indexOf('/blog/') === 0) return 'blog_post';
  if (p.indexOf('/about') === 0) return 'about';
  if (p.indexOf('/register') === 0) return 'register';
  if (p.indexOf('/dashboard') === 0) return 'dashboard';
  if (p.indexOf('/admin') === 0) return 'admin';
  return 'page';
}

function jmhTrackEvent(eventName, extra) {
  extra = extra || {};
  const allowedKeys = ['page_type', 'category', 'brand', 'city', 'country', 'listing_id'];
  const payload = { page_type: extra.page_type || jmhInferPageType() };
  allowedKeys.forEach(function(k) {
    if (extra[k] !== undefined && extra[k] !== null && String(extra[k]).trim() !== '') {
      payload[k] = String(extra[k]).trim();
    }
  });
  try {
    if (typeof window.gtag === 'function') {
      window.gtag('event', eventName, payload);
    }
    if (window.dataLayer && Array.isArray(window.dataLayer)) {
      window.dataLayer.push(Object.assign({ event: eventName }, payload));
    }
  } catch (e) {}
}
window.jmhTrackEvent = jmhTrackEvent;

function dispatchGa4Event(eventName, params) {
  jmhTrackEvent(eventName, params || {});
}

let currentSimTimer = null;
let currentSimSeconds = 0;

// Open Direct Call Modal - Redirects immediately to Inquiry Form Fill
function openCallModal(machine) {
  openInquiryModal(machine);
}

function closeCallModal() {
  const modal = document.getElementById('callModal');
  if (modal) modal.classList.add('hidden');
}

// Simulated In-browser Call Connect
function startSimulatedCall() {
  const screen = document.getElementById('callSimScreen');
  const status = document.getElementById('simCallStatus');
  const timer = document.getElementById('simCallTimer');
  
  screen.classList.remove('hidden');
  status.innerText = "Connecting to Seller's Mobile...";
  timer.innerText = "Ringing...";
  currentSimSeconds = 0;

  if (currentSimTimer) clearInterval(currentSimTimer);

  setTimeout(function() {
    status.innerText = "Call Connected • Speaking with Owner";
    currentSimTimer = setInterval(function() {
      currentSimSeconds++;
      const mins = Math.floor(currentSimSeconds / 60).toString().padStart(2, '0');
      const secs = (currentSimSeconds % 60).toString().padStart(2, '0');
      timer.innerText = mins + ":" + secs;
    }, 1000);
  }, 2500);
}

function endSimulatedCall() {
  if (currentSimTimer) {
    clearInterval(currentSimTimer);
    currentSimTimer = null;
  }
  const screen = document.getElementById('callSimScreen');
  if (screen) screen.classList.add('hidden');
}

let __jmhLocLoading = null;
function initAllLocationCascades() {
  if (!window.JmhLocationCascade) return;
  [
    { countryId: 'inqCountry', stateId: 'inqState', cityId: 'inqCity' },
    { countryId: 'postCountry', stateId: 'postState', cityId: 'postCity' },
    { countryId: 'regModalCountry', stateId: 'regModalState', cityId: 'regModalCity' }
  ].forEach(function(cfg) {
    const el = document.getElementById(cfg.countryId);
    if (el && !el.dataset.locInit) {
      el.dataset.locInit = '1';
      window.JmhLocationCascade.init({
        countryId: cfg.countryId,
        stateId: cfg.stateId,
        cityId: cfg.cityId,
        countryPlaceholder: 'Select Country *',
        statePlaceholder: 'Select State *',
        cityPlaceholder: 'Select City *'
      });
    }
  });
}
function ensureLocationsLoaded(cb) {
  if (window.JmhLocationCascade) {
    initAllLocationCascades();
    if (cb) cb();
    return;
  }
  if (!__jmhLocLoading && window.JMH_LOCATIONS_URL) {
    __jmhLocLoading = new Promise(function(resolve) {
      const s = document.createElement('script');
      s.src = window.JMH_LOCATIONS_URL;
      s.async = true;
      s.onload = function() { initAllLocationCascades(); resolve(); };
      s.onerror = function() { resolve(); };
      document.head.appendChild(s);
    });
  }
  if (__jmhLocLoading && cb) __jmhLocLoading.then(cb);
  else if (cb) cb();
}

let __jmhMachLoading = null;
function ensureMachinesData(cb) {
  if (window.JMH_MACHINES && typeof window.JMH_MACHINES === 'object') {
    if (cb) cb();
    return;
  }
  if (!__jmhMachLoading && window.JMH_MACHINES_URL) {
    __jmhMachLoading = fetch(window.JMH_MACHINES_URL)
      .then(function(r) { return r.json(); })
      .then(function(data) { if (data && typeof data === 'object') window.JMH_MACHINES = data; })
      .catch(function() {});
  }
  if (__jmhMachLoading && cb) __jmhMachLoading.then(cb);
  else if (cb) cb();
}

// Open Inquiry / Get Best Price Modal
function openInquiryModal(machine) {
  if (typeof machine === 'string') {
    if (!window.JMH_MACHINES && window.JMH_MACHINES_URL) {
      const targetId = machine;
      ensureMachinesData(function() { openInquiryModal(targetId); });
      return;
    }
    if (window.JMH_MACHINES && window.JMH_MACHINES[machine]) {
      machine = window.JMH_MACHINES[machine];
    } else {
      try {
        machine = JSON.parse(machine);
      } catch (e) {
        if (window.JMH_MACHINES && window.JMH_MACHINES[machine]) {
          machine = window.JMH_MACHINES[machine];
        }
      }
    }
  }
  ensureLocationsLoaded();
  if (!machine || typeof machine !== 'object' || !machine.title) {
    if (typeof showToast === 'function') {
      showToast('Please select a machine listing and click Enquire Now.', 'fa-circle-info');
    }
    return;
  }

  window.jmhCurrentMachine = machine;

  jmhTrackEvent('buyer_enquiry_start', {
    category: machine.category || '',
    brand: machine.brand || '',
    city: machine.city || '',
    country: machine.country || '',
    listing_id: machine.id || machine.product_ref || machine.slug || ''
  });

  const machineId = machine.id || machine.product_ref || '';
  const machineTitle = machine.title || '';
  const machineBrand = machine.brand || '';
  const machineModel = machine.model || '';
  const machineCategory = machine.category || '';
  const machineYear = machine.year ? String(machine.year) : '';
  const machineLocation = [machine.city, machine.country].filter(Boolean).join(', ');
  const machinePrice = 'Price on Enquiry — Submit details below for best quote';
  const sellerName = (machine.seller && machine.seller.name) || machine.seller_company || 'Technical Procurement Desk';
  const machineImg = (Array.isArray(machine.images) && machine.images[0]) ? machine.images[0] : '/assets/images/haas-vmc-1.jpg';
  let machineUrl = window.location.href;
  if (machine.url) {
    try {
      machineUrl = new URL(machine.url, window.location.origin).href;
    } catch (e) {
      machineUrl = window.location.origin + '/' + String(machine.url).replace(/^\/+/, '');
    }
  } else if (machine.slug) {
    machineUrl = window.location.origin + '/product/' + String(machine.slug).replace(/^\/+/, '');
  }

  document.getElementById('inquiryModalTitle').innerText = machineTitle;
  const metaEl = document.getElementById('inquiryModalMeta');
  if (metaEl) {
    const metaParts = [machineBrand, machineModel, machineYear, machineLocation].filter(Boolean);
    metaEl.innerText = metaParts.join(' • ');
  }
  document.getElementById('inquiryModalPrice').innerText = machinePrice;
  document.getElementById('inquiryModalSeller').innerText = sellerName;
  document.getElementById('inquiryModalImg').src = machineImg;

  // Set hidden inputs for exact clicked machine context
  const setVal = (id, val) => {
    const el = document.getElementById(id);
    if (el) el.value = val || '';
  };
  setVal('inqMachineId', machineId);
  setVal('inqMachineTitle', machineTitle);
  setVal('inqMachineBrand', machineBrand);
  setVal('inqMachineModel', machineModel);
  setVal('inqMachineCategory', machineCategory);
  setVal('inqMachineYear', machineYear);
  setVal('inqMachineLocation', machineLocation);
  setVal('inqMachineUrl', machineUrl);
  setVal('inqMachinePrice', machinePrice);
  setVal('inqSellerName', sellerName);

  document.getElementById('inquiryForm').classList.remove('hidden');
  document.getElementById('inquirySuccess').classList.add('hidden');

  document.getElementById('inquiryModal').classList.remove('hidden');
}

function closeInquiryModal() {
  document.getElementById('inquiryModal').classList.add('hidden');
}

function showFormError(errEl, msg) {
  if (!errEl) {
    alert(msg);
    return;
  }
  errEl.textContent = msg;
  errEl.classList.remove('hidden');
}

function submitLeadForm(e, config) {
  e.preventDefault();
  const form = (e && e.currentTarget && e.currentTarget.tagName === 'FORM')
    ? e.currentTarget
    : document.getElementById(config.fallbackFormId);
  if (!form) return;

  if (typeof form.reportValidity === 'function' && !form.reportValidity()) {
    return;
  }

  const errEl = (config.errorId && document.getElementById(config.errorId))
    || form.querySelector('[id$="Error"]');
  if (errEl) {
    errEl.textContent = '';
    errEl.classList.add('hidden');
  }

  const btn = (config.btnId && document.getElementById(config.btnId))
    || form.querySelector('button[type="submit"]');
  const origHtml = btn ? btn.innerHTML : '';

  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>' + config.loadingText + '</span>';
  }

  const formData = new FormData(form);
  const subjectTitle = formData.get(config.titleField) || '';

  if (typeof config.onEvent === 'function') {
    config.onEvent(formData, subjectTitle);
  }

  fetch('/api/submit-lead.php', {
    method: 'POST',
    body: formData
  })
  .then(res => res.json().catch(() => ({ success: false, error: 'Invalid server response.' })).then(data => ({ ok: res.ok, data })))
  .then(({ ok, data }) => {
    if (!ok || !data || data.success === false) {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = origHtml;
      }
      showFormError(errEl, (data && data.error) ? data.error : 'Please complete all mandatory fields.');
      return;
    }
    const ref = data.lead_ref ? data.lead_ref : '';
    window.location.href = '/thank-you.php?type=' + encodeURIComponent(config.leadType) + '&ref=' + encodeURIComponent(ref) + '&machine=' + encodeURIComponent(subjectTitle);
  })
  .catch(err => {
    console.warn('Submission network fallback:', err);
    window.location.href = '/thank-you.php?type=' + encodeURIComponent(config.leadType) + '&machine=' + encodeURIComponent(subjectTitle);
  });
}

function submitInquiry(e) {
  submitLeadForm(e, {
    fallbackFormId: 'inquiryForm',
    errorId: 'inquiryError',
    btnId: 'inqSubmitBtn',
    loadingText: 'Sending Inquiry...',
    titleField: 'machine_title',
    leadType: 'inquiry',
    onEvent: function(formData) {
      const m = window.jmhCurrentMachine || {};
      const evPayload = {
        category: m.category || formData.get('category') || '',
        brand: m.brand || formData.get('brand') || '',
        city: m.city || '',
        country: m.country || '',
        listing_id: m.id || m.product_ref || m.slug || formData.get('machine_id') || ''
      };
      jmhTrackEvent('buyer_enquiry_submit', evPayload);
      jmhTrackEvent('rfq_submit', evPayload);
    }
  });
}

// Post Machine Modal
function openPostModal() {
  ensureLocationsLoaded();
  document.getElementById('postForm').classList.remove('hidden');
  document.getElementById('postSuccess').classList.add('hidden');
  document.getElementById('postModal').classList.remove('hidden');
}

function closePostModal() {
  document.getElementById('postModal').classList.add('hidden');
}

function submitPostMachine(e) {
  submitLeadForm(e, {
    fallbackFormId: 'postForm',
    errorId: 'postError',
    btnId: 'postSubmitBtn',
    loadingText: 'Submitting for Approval...',
    titleField: 'machine_name',
    leadType: 'post_machine',
    onEvent: function(formData) {
      jmhTrackEvent('listing_submit', {
        category: formData.get('category') || '',
        brand: formData.get('brand') || ''
      });
    }
  });
}

// Initialize cascading Country -> State -> City dropdowns if locations.js is already present
document.addEventListener('DOMContentLoaded', function() {
  if (window.JmhLocationCascade) {
    initAllLocationCascades();
  }
});

// Two-Step Holiday Offer Acknowledgement & Registration Popup Flow
window.JMH_OFFER_MODAL_MODE = 'popup';

function openHolidayOfferModal(opts) {
  const modal = document.getElementById('holidayOfferAckModal');
  if (!modal) return false;
  window.JMH_OFFER_MODAL_MODE = (opts && opts.targetMode) ? opts.targetMode : (document.getElementById('registerPageForm') ? 'page' : 'popup');

  const chk = document.getElementById('holidayOfferAgreeCheck');
  const btn = document.getElementById('holidayOfferContinueBtn');
  if (chk) chk.checked = false;
  if (btn) {
    btn.disabled = true;
    btn.className = 'w-full bg-slate-200 text-slate-400 font-black text-sm py-3.5 px-6 rounded-2xl transition-all flex items-center justify-center gap-2 cursor-not-allowed';
  }
  modal.classList.remove('hidden');
  return true;
}

function closeHolidayOfferModal() {
  const modal = document.getElementById('holidayOfferAckModal');
  if (modal) modal.classList.add('hidden');
}

function toggleHolidayOfferAgree() {
  const chk = document.getElementById('holidayOfferAgreeCheck');
  const btn = document.getElementById('holidayOfferContinueBtn');
  if (!chk || !btn) return;
  if (chk.checked) {
    btn.disabled = false;
    btn.className = 'w-full bg-joule-yellow hover:bg-amber-400 text-slate-950 font-black text-sm py-3.5 px-6 rounded-2xl shadow-lg shadow-amber-400/20 transition-all flex items-center justify-center gap-2 cursor-pointer border border-amber-300';
  } else {
    btn.disabled = true;
    btn.className = 'w-full bg-slate-200 text-slate-400 font-black text-sm py-3.5 px-6 rounded-2xl transition-all flex items-center justify-center gap-2 cursor-not-allowed';
  }
}

function acknowledgeHolidayOfferAndContinue() {
  const chk = document.getElementById('holidayOfferAgreeCheck');
  if (!chk || !chk.checked) return;
  try {
    sessionStorage.setItem('jmh_holiday_offer_ack', '1');
  } catch (e) {}
  closeHolidayOfferModal();

  const pageAckInput = document.getElementById('regPageOfferAck');
  if (pageAckInput) {
    pageAckInput.value = '1';
  }

  if (window.JMH_OFFER_MODAL_MODE === 'page' && document.getElementById('registerPageForm')) {
    const firstInput = document.querySelector('#registerPageForm input[name="name"]');
    if (firstInput) firstInput.focus();
    return;
  }
  openRegisterPopupModal();
}

function openRegisterPopupModal() {
  ensureLocationsLoaded();
  const modal = document.getElementById('registerPopupModal');
  if (!modal) {
    window.location.href = '/register.php?offer_ack=1';
    return;
  }
  const ackField = document.getElementById('regPopupOfferAck');
  if (ackField) ackField.value = '1';
  const errEl = document.getElementById('regModalError');
  if (errEl) {
    errEl.textContent = '';
    errEl.classList.add('hidden');
  }
  modal.classList.remove('hidden');
  const firstInput = document.querySelector('#registerPopupForm input[name="name"]');
  if (firstInput) setTimeout(() => firstInput.focus(), 50);
}

function closeRegisterPopupModal() {
  const modal = document.getElementById('registerPopupModal');
  if (modal) modal.classList.add('hidden');
}

function validateRegisterPopupForm(e) {
  const pass = document.getElementById('regModalPass');
  const confirmPass = document.getElementById('regModalConfirmPass');
  const errEl = document.getElementById('regModalError');
  if (pass && confirmPass && pass.value !== confirmPass.value) {
    if (e) e.preventDefault();
    if (errEl) {
      errEl.textContent = 'Passwords do not match. Please verify and re-enter.';
      errEl.classList.remove('hidden');
    }
    confirmPass.focus();
    return false;
  }
  return true;
}

window.openHolidayOfferModal = openHolidayOfferModal;
window.closeHolidayOfferModal = closeHolidayOfferModal;
window.toggleHolidayOfferAgree = toggleHolidayOfferAgree;
window.acknowledgeHolidayOfferAndContinue = acknowledgeHolidayOfferAndContinue;
window.openRegisterPopupModal = openRegisterPopupModal;
window.closeRegisterPopupModal = closeRegisterPopupModal;
window.validateRegisterPopupForm = validateRegisterPopupForm;

// Intercept all site-wide Register clicks so Offer Acknowledgement Popup opens first, followed by Register Popup
document.addEventListener('click', function(e) {
  const link = e.target && e.target.closest ? e.target.closest('a[href]') : null;
  if (!link) return;
  const href = link.getAttribute('href') || '';
  if (!/(?:^|\/)register(?:\.php)?(?:\?|#|$)/i.test(href)) return;
  if (link.hasAttribute('data-bypass-offer-gate')) return;

  const ackModal = document.getElementById('holidayOfferAckModal');
  if (!ackModal) return;

  jmhTrackEvent('seller_register_start', {});
  e.preventDefault();
  const drawer = document.getElementById('mobileMenuDrawer');
  if (drawer && !drawer.classList.contains('hidden')) {
    drawer.classList.add('hidden');
  }
  const onRegPage = !!document.getElementById('registerPageForm');
  openHolidayOfferModal({ targetMode: onRegPage ? 'page' : 'popup' });
});

// Homepage Promotional Image Popup (Desktop + Mobile Banner, Homepage Only)
function isHomeHolidayBannerDismissed() {
  try {
    if (localStorage.getItem('jmh_home_offer_closed') === '1') return true;
  } catch (e) {}
  try {
    if (sessionStorage.getItem('jmh_home_offer_closed') === '1') return true;
  } catch (e) {}
  return document.cookie.split(';').some(c => c.trim().indexOf('jmh_home_offer_closed=1') === 0);
}

function markHomeHolidayBannerDismissed() {
  try {
    localStorage.setItem('jmh_home_offer_closed', '1');
  } catch (e) {}
  try {
    sessionStorage.setItem('jmh_home_offer_closed', '1');
  } catch (e) {}
  document.cookie = 'jmh_home_offer_closed=1; path=/; max-age=2592000; SameSite=Lax';
}

function openHomeHolidayBannerModal() {
  const modal = document.getElementById('homeHolidayImageModal');
  if (!modal || isHomeHolidayBannerDismissed()) return;
  modal.classList.remove('hidden');
}

function closeHomeHolidayBannerModal(persistClose) {
  const modal = document.getElementById('homeHolidayImageModal');
  if (modal) modal.classList.add('hidden');
  if (persistClose !== false) {
    markHomeHolidayBannerDismissed();
  }
}

function handleHomeHolidayBannerClick(e) {
  if (e) e.preventDefault();
  closeHomeHolidayBannerModal(true);
  if (typeof openHolidayOfferModal === 'function') {
    openHolidayOfferModal({ targetMode: 'popup' });
    return false;
  }
  window.location.href = '/register.php?role=seller';
  return false;
}

window.openHomeHolidayBannerModal = openHomeHolidayBannerModal;
window.closeHomeHolidayBannerModal = closeHomeHolidayBannerModal;
window.handleHomeHolidayBannerClick = handleHomeHolidayBannerClick;

document.addEventListener('DOMContentLoaded', function() {
  const holidayModal = document.getElementById('homeHolidayImageModal');
  if (holidayModal && isHomeHolidayBannerDismissed()) {
    holidayModal.classList.add('hidden');
  } else if (holidayModal) {
    openHomeHolidayBannerModal();
  }
});

// Close modals on Escape key
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') {
    closeCallModal();
    closeInquiryModal();
    closePostModal();
    closeHomeHolidayBannerModal(true);
    closeHolidayOfferModal();
    closeRegisterPopupModal();
  }
});

// Mobile Header Navigation Drawer Toggle
function toggleMobileMenu() {
  const drawer = document.getElementById('mobileMenuDrawer');
  const icon = document.getElementById('mobileMenuIcon');
  if (drawer) {
    drawer.classList.toggle('hidden');
    if (icon) {
      if (drawer.classList.contains('hidden')) {
        icon.className = 'fa-solid fa-bars';
      } else {
        icon.className = 'fa-solid fa-xmark';
      }
    }
  }
}

// Mobile Catalog Filter Sidebar Toggle
function toggleMobileFilters() {
  const sidebar = document.getElementById('filterSidebar');
  const icon = document.getElementById('filterToggleIcon');
  if (sidebar) {
    sidebar.classList.toggle('hidden');
    if (icon) {
      if (sidebar.classList.contains('hidden')) {
        icon.innerHTML = '<i class="fa-solid fa-chevron-down"></i>';
      } else {
        icon.innerHTML = '<i class="fa-solid fa-chevron-up"></i>';
      }
    }
  }
}

// Unified Interactive FAQ Accordion Toggle (All answers start hidden; click question to reveal/collapse)
function toggleJmhFaq(btn) {
  if (!btn) return;
  const item = btn.closest('.jmh-faq-item');
  const group = btn.closest('.jmh-faq-group');
  if (!item) return;

  const ans = item.querySelector('.jmh-faq-ans');
  if (!ans) return;
  const willOpen = ans.classList.contains('hidden');

  const setFaqItemState = function(el, isOpen) {
    const elBtn = el.querySelector('.jmh-faq-btn');
    const elAns = el.querySelector('.jmh-faq-ans');
    const elIcon = el.querySelector('.jmh-faq-icon');
    const elNum = el.querySelector('.jmh-faq-num');

    if (elAns) elAns.classList.toggle('hidden', !isOpen);
    if (elBtn) elBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');

    el.classList.toggle('border-joule-blue', isOpen);
    el.classList.toggle('bg-white', isOpen);
    el.classList.toggle('shadow-md', isOpen);
    el.classList.toggle('ring-2', isOpen);
    el.classList.toggle('ring-blue-100', isOpen);
    el.classList.toggle('border-slate-200/90', !isOpen);
    el.classList.toggle('bg-slate-50/75', !isOpen);

    if (elIcon) {
      elIcon.classList.toggle('rotate-180', isOpen);
      elIcon.classList.toggle('bg-joule-blue', isOpen);
      elIcon.classList.toggle('text-joule-yellow', isOpen);
      elIcon.classList.toggle('border-joule-blue', isOpen);
      elIcon.classList.toggle('bg-white', !isOpen);
      elIcon.classList.toggle('text-slate-500', !isOpen);
      elIcon.classList.toggle('border-slate-200', !isOpen);
    }
    if (elNum) {
      elNum.classList.toggle('bg-joule-blue', isOpen);
      elNum.classList.toggle('text-joule-yellow', isOpen);
      elNum.classList.toggle('bg-blue-100', !isOpen);
      elNum.classList.toggle('text-joule-blue', !isOpen);
    }
  };

  if (group) {
    group.querySelectorAll('.jmh-faq-item').forEach(function(sibling) {
      if (sibling !== item) setFaqItemState(sibling, false);
    });
  }

  setFaqItemState(item, willOpen);
}

// Simple FAQ Accordion Toggle
function toggleFaq(id) {
  const ans = document.getElementById('faq-ans-' + id);
  const icon = document.getElementById('faq-icon-' + id);
  
  if (ans) {
    const isHidden = ans.classList.contains('hidden');
    
    // Close other FAQs for clean single-view accordion experience
    for (let i = 1; i <= 10; i++) {
      const otherAns = document.getElementById('faq-ans-' + i);
      const otherIcon = document.getElementById('faq-icon-' + i);
      if (otherAns && i !== id) {
        otherAns.classList.add('hidden');
      }
      if (otherIcon && i !== id) {
        otherIcon.classList.remove('rotate-180');
      }
    }

    if (isHidden) {
      ans.classList.remove('hidden');
      if (icon) icon.classList.add('rotate-180');
    } else {
      ans.classList.add('hidden');
      if (icon) icon.classList.remove('rotate-180');
    }
  }
}

// Toggle View All Machines on Homepage (Fallback only when index inline engine isn't active)
if (typeof window.toggleViewAllMachines !== 'function') {
  window.toggleViewAllMachines = function() {
    const extraCards = document.querySelectorAll('.machine-card-extra');
    const btnText = document.getElementById('viewAllText');
    const btnArrow = document.getElementById('viewAllArrow');
    if (!extraCards.length) return;

    const isHidden = extraCards[0].classList.contains('hidden');

    extraCards.forEach(card => {
      if (isHidden) {
        card.classList.remove('hidden');
      } else {
        card.classList.add('hidden');
      }
    });

    if (isHidden) {
      if (btnText) btnText.innerText = "Show Less (Show 10 Machines Only)";
      if (btnArrow) {
        btnArrow.classList.remove('fa-chevron-down');
        btnArrow.classList.add('fa-chevron-up');
      }
    } else {
      const totalCount = extraCards.length + 10;
      if (btnText) btnText.innerText = "View All Machines (" + totalCount + " Available - Load More)";
      if (btnArrow) {
        btnArrow.classList.remove('fa-chevron-up');
        btnArrow.classList.add('fa-chevron-down');
      }
      const catalogEl = document.getElementById('catalog');
      if (catalogEl) {
        catalogEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    }
  };
}

// Switch between Global Country Hubs and India City Hubs
function filterHubs(type) {
  const globalSec = document.getElementById('globalHubsSection');
  const indiaSec = document.getElementById('indiaHubsSection');
  const tabAll = document.getElementById('hubTabAll');
  const tabGlobal = document.getElementById('hubTabGlobal');
  const tabIndia = document.getElementById('hubTabIndia');

  [tabAll, tabGlobal, tabIndia].forEach(tab => {
    if (tab) {
      tab.classList.remove('bg-joule-blue', 'text-joule-yellow', 'shadow-md', 'font-black');
      tab.classList.add('bg-white', 'text-slate-700', 'font-bold');
    }
  });

  if (type === 'global') {
    if (globalSec) globalSec.classList.remove('hidden');
    if (indiaSec) indiaSec.classList.add('hidden');
    if (tabGlobal) {
      tabGlobal.classList.add('bg-joule-blue', 'text-joule-yellow', 'shadow-md', 'font-black');
      tabGlobal.classList.remove('bg-white', 'text-slate-700', 'font-bold');
    }
  } else if (type === 'india') {
    if (globalSec) globalSec.classList.add('hidden');
    if (indiaSec) indiaSec.classList.remove('hidden');
    if (tabIndia) {
      tabIndia.classList.add('bg-joule-blue', 'text-joule-yellow', 'shadow-md', 'font-black');
      tabIndia.classList.remove('bg-white', 'text-slate-700', 'font-bold');
    }
  } else {
    if (globalSec) globalSec.classList.remove('hidden');
    if (indiaSec) indiaSec.classList.remove('hidden');
    if (tabAll) {
      tabAll.classList.add('bg-joule-blue', 'text-joule-yellow', 'shadow-md', 'font-black');
      tabAll.classList.remove('bg-white', 'text-slate-700', 'font-bold');
    }
  }
}

// Mobile Bottom-Sheet Filter Drawer (hydrates lazily from SSR #filterSidebar)
function openMobileFilterDrawer() {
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
}

function closeMobileFilterDrawer() {
  const modal = document.getElementById('mobileFilterDrawerModal');
  if (modal) {
    modal.classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
  }
}

// ==========================================
// 1. MULTI-CURRENCY CONVERTER (INR / USD / EUR)
// ==========================================
// ==========================================
// 1. MULTI-CURRENCY CONVERTER & LOCATION AUTO-DETECTION
// ==========================================
const CURRENCY_RATES = {
  INR: { rate: 1, symbol: '₹', flag: '🇮🇳', label: 'INR (₹)', prefix: '₹' },
  USD: { rate: 84.5, symbol: '$', flag: '🇺🇸', label: 'USD ($)', prefix: '$' },
  EUR: { rate: 91.2, symbol: '€', flag: '🇪🇺', label: 'EUR (€)', prefix: '€' }
};

const EUR_COUNTRY_CODES = [
  'DE', 'FR', 'IT', 'ES', 'NL', 'BE', 'AT', 'CH', 'IE', 'PT', 
  'GR', 'FI', 'SE', 'NO', 'DK', 'PL', 'CZ', 'RO', 'HU', 'SK',
  'EE', 'LV', 'LT', 'SI', 'BG', 'HR', 'CY', 'LU', 'MT'
];

function getCookie(name) {
  const match = document.cookie.match(new RegExp('(^| )' + name + '=([^;]+)'));
  return match ? decodeURIComponent(match[2]) : null;
}

function getActiveCurrency() {
  const saved = localStorage.getItem('jmh_currency') || getCookie('jmh_currency');
  if (saved && CURRENCY_RATES[saved]) return saved;

  // 1. Read Server-Side Geo-Detection attribute
  const serverDetected = document.documentElement.getAttribute('data-detected-currency');
  if (serverDetected && CURRENCY_RATES[serverDetected]) return serverDetected;

  // 2. Client-side Timezone / Location heuristics
  try {
    const tz = Intl.DateTimeFormat().resolvedOptions().timeZone || '';
    if (tz === 'Asia/Kolkata' || tz === 'Asia/Calcutta' || tz.includes('India')) {
      return 'INR';
    }
    if (tz.startsWith('Europe/') || tz === 'Atlantic/Reykjavik') {
      return 'EUR';
    }
  } catch (e) {}

  return 'USD';
}

function formatInrPrice(inr) {
  if (inr >= 10000000) {
    return '₹' + (inr / 10000000).toFixed(2) + ' Crore';
  } else if (inr >= 100000) {
    return '₹' + (inr / 100000).toFixed(2) + ' Lakhs';
  } else {
    return '₹' + inr.toLocaleString('en-IN');
  }
}

function togglePagesDropdown(e) {
  if (e) e.stopPropagation();
  const menu = document.getElementById('pagesDropdownMenu');
  if (menu) menu.classList.toggle('hidden');
}

function closePagesDropdown() {
  const menu = document.getElementById('pagesDropdownMenu');
  if (menu) menu.classList.add('hidden');
}

function toggleCurrencyDropdown(e) {
  if (e) e.stopPropagation();
  const menu = document.getElementById('currencyDropdownMenu');
  if (menu) menu.classList.toggle('hidden');
}

document.addEventListener('click', function(e) {
  const wrap = document.getElementById('currencySwitcherWrap');
  if (wrap && !wrap.contains(e.target)) {
    const menu = document.getElementById('currencyDropdownMenu');
    if (menu) menu.classList.add('hidden');
  }

  const pagesWrap = document.getElementById('pagesDropdownWrap');
  if (pagesWrap && !pagesWrap.contains(e.target)) {
    const pagesMenu = document.getElementById('pagesDropdownMenu');
    if (pagesMenu) pagesMenu.classList.add('hidden');
  }
});

function setCurrency(curr, silent = false) {
  if (!CURRENCY_RATES[curr]) curr = 'INR';
  try {
    localStorage.setItem('jmh_currency', curr);
    document.cookie = "jmh_currency=" + encodeURIComponent(curr) + "; path=/; max-age=31536000; SameSite=Lax";
  } catch (e) {}

  const cfg = CURRENCY_RATES[curr];
  const codeEl = document.getElementById('currentCurrencyCode');
  const flagEl = document.getElementById('currentCurrencyFlag');
  const mobLabel = document.getElementById('mobileActiveCurrencyLabel');

  if (codeEl) codeEl.innerHTML = `${curr}<span class="hidden sm:inline"> (${cfg.symbol})</span>`;
  if (flagEl) flagEl.innerText = cfg.flag;
  if (mobLabel) mobLabel.innerText = cfg.label;

  const menu = document.getElementById('currencyDropdownMenu');
  if (menu) menu.classList.add('hidden');

  // All product prices removed — display Price on Enquiry across any legacy elements
  document.querySelectorAll('.machine-price-display').forEach(el => {
    el.innerText = 'Price on Enquiry';
  });

  if (!silent) {
    showToast(`Currency changed to ${cfg.label}`);
  }
}

// Initialize currency display silently using stored preference or timezone (no third-party blocking API call)
function initLocationCurrency() {
  const saved = localStorage.getItem('jmh_currency') || getCookie('jmh_currency');
  setCurrency(saved || getActiveCurrency(), true);
}

document.addEventListener('DOMContentLoaded', function() {
  initLocationCurrency();
});

// ==========================================
// 2. TOAST NOTIFICATION SYSTEM
// ==========================================
function showToast(msg, icon = 'fa-circle-check') {
  let toast = document.getElementById('jmhToast');
  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'jmhToast';
    toast.className = 'fixed top-5 right-5 z-50 transform -translate-y-16 opacity-0 transition-transform transition-opacity duration-300 pointer-events-none bg-slate-900 text-white border-2 border-joule-yellow px-4 py-2.5 rounded-2xl shadow-2xl flex items-center gap-2.5 text-xs font-bold';
    document.body.appendChild(toast);
  }

  toast.innerHTML = `<i class="fa-solid ${icon} text-joule-yellow text-sm"></i> <span>${msg}</span>`;
  toast.classList.remove('-translate-y-16', 'opacity-0', 'pointer-events-none');
  toast.classList.add('translate-y-0', 'opacity-100');

  setTimeout(() => {
    toast.classList.remove('translate-y-0', 'opacity-100');
    toast.classList.add('-translate-y-16', 'opacity-0', 'pointer-events-none');
  }, 2500);
}

// Share Machine Link
function shareMachine(title, url) {
  if (navigator.share) {
    navigator.share({ title: title, url: url || window.location.href }).catch(() => {});
  } else {
    navigator.clipboard.writeText(url || window.location.href);
    showToast('Listing link copied to clipboard!', 'fa-link');
  }
}

// ==========================================
// 3. ANIMATED METRIC COUNTERS
// ==========================================
function initMetricCounters() {
  const counters = document.querySelectorAll('.counter-metric');
  if (!counters.length) return;

  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        const el = entry.target;
        const target = parseFloat(el.getAttribute('data-target') || '0');
        const isDecimal = target % 1 !== 0;
        const duration = 1200;
        const startTime = performance.now();

        function updateCounter(currentTime) {
          const progress = Math.min((currentTime - startTime) / duration, 1);
          const currentVal = target * (1 - Math.pow(1 - progress, 3));
          el.innerText = isDecimal ? currentVal.toFixed(1) : Math.floor(currentVal);

          if (progress < 1) {
            requestAnimationFrame(updateCounter);
          } else {
            el.innerText = isDecimal ? target.toFixed(1) : target;
          }
        }

        requestAnimationFrame(updateCounter);
        observer.unobserve(el);
      }
    });
  }, { threshold: 0.3 });

  counters.forEach(c => observer.observe(c));
}

// ==========================================
// 4. MACHINE COMPARISON SYSTEM (Up to 3 machines)
// ==========================================
let comparedMachines = [];

function toggleCompareMachine(machine) {
  if (typeof machine === 'string') {
    if (!window.JMH_MACHINES && window.JMH_MACHINES_URL) {
      const targetId = machine;
      ensureMachinesData(function() { toggleCompareMachine(targetId); });
      return;
    }
    if (window.JMH_MACHINES && window.JMH_MACHINES[machine]) {
      machine = window.JMH_MACHINES[machine];
    } else {
      try { machine = JSON.parse(machine); } catch(e) {
        if (window.JMH_MACHINES && window.JMH_MACHINES[machine]) {
          machine = window.JMH_MACHINES[machine];
        }
      }
    }
  }
  if (!machine) return;

  const idx = comparedMachines.findIndex(m => m.id === machine.id);
  if (idx > -1) {
    comparedMachines.splice(idx, 1);
    showToast(`Removed from comparison`, 'fa-trash-can');
  } else {
    if (comparedMachines.length >= 3) {
      showToast('Maximum 3 machines can be compared at once', 'fa-triangle-exclamation');
      return;
    }
    comparedMachines.push(machine);
    showToast(`Added to comparison (${comparedMachines.length}/3)`, 'fa-code-compare');
  }

  updateCompareUI();
}

function updateCompareUI() {
  const dock = document.getElementById('compareFloatingBar');
  const countBadge = document.getElementById('compareCountBadge');
  
  if (dock && countBadge) {
    countBadge.innerText = comparedMachines.length;
    if (comparedMachines.length > 0) {
      dock.classList.remove('hidden');
    } else {
      dock.classList.add('hidden');
    }
  }

  // Update button states on cards
  document.querySelectorAll('[data-compare-btn-id]').forEach(btn => {
    const id = btn.getAttribute('data-compare-btn-id');
    const isSelected = comparedMachines.some(m => m.id === id);
    if (isSelected) {
      btn.classList.add('bg-joule-blue', 'text-joule-yellow', 'border-joule-blue');
      btn.classList.remove('text-slate-600', 'bg-white');
      btn.innerHTML = `<i class="fa-solid fa-check text-joule-yellow"></i> <span>Compared</span>`;
    } else {
      btn.classList.remove('bg-joule-blue', 'text-joule-yellow', 'border-joule-blue');
      btn.classList.add('text-slate-600', 'bg-white');
      btn.innerHTML = `<i class="fa-solid fa-code-compare text-blue-500"></i> <span>Compare</span>`;
    }
  });
}

function clearComparison() {
  comparedMachines = [];
  updateCompareUI();
  closeComparisonModal();
  showToast('Comparison cleared');
}

function openComparisonModal() {
  if (comparedMachines.length === 0) {
    showToast('Select at least 1 machine to compare');
    return;
  }

  const modal = document.getElementById('comparisonModal');
  const container = document.getElementById('comparisonTableBody');
  if (!modal || !container) return;

  const curr = getActiveCurrency();

  const desktopCols = comparedMachines.length >= 3 ? 'lg:grid-cols-3' : `lg:grid-cols-${comparedMachines.length}`;
  let html = `<div class="grid grid-cols-1 md:grid-cols-2 ${desktopCols} gap-4">`;
  comparedMachines.forEach(m => {
    const displayPrice = 'Price on Enquiry';

    html += `
      <div class="bg-white rounded-2xl border-2 border-slate-200 p-4 space-y-3 flex flex-col justify-between min-w-0">
        <div class="space-y-2 min-w-0">
          <div class="relative aspect-video rounded-xl overflow-hidden bg-slate-900">
            <img src="${m.images[0]}" alt="${m.title}" class="w-full h-full object-cover">
            <span class="absolute top-2 left-2 bg-joule-blue text-white text-[9px] font-black px-2 py-0.5 rounded max-w-[calc(100%-1rem)] truncate">${m.category}</span>
          </div>
          <div class="text-[10px] font-black uppercase text-blue-600">${m.brand}</div>
          <h4 class="font-black text-slate-950 text-sm leading-snug line-clamp-2">${m.title}</h4>
          <div class="text-sm font-black text-emerald-700">${displayPrice}</div>
          
          <div class="space-y-1.5 text-xs border-t border-slate-100 pt-2 text-slate-700">
            <div class="flex justify-between gap-2 py-1 border-b border-slate-50"><span class="text-slate-400 shrink-0">Mfg Year</span><span class="font-bold text-right">${m.year}</span></div>
            <div class="flex justify-between gap-2 py-1 border-b border-slate-50"><span class="text-slate-400 shrink-0">Hours Run</span><span class="font-bold text-right">${m.hours_run || 'N/A'}</span></div>
            <div class="flex justify-between gap-2 py-1 border-b border-slate-50"><span class="text-slate-400 shrink-0">Location</span><span class="font-bold truncate max-w-[140px] text-right">${m.city}, ${m.country || 'Global'}</span></div>
            <div class="flex justify-between gap-2 py-1 border-b border-slate-50"><span class="text-slate-400 shrink-0">Condition</span><span class="font-bold text-emerald-600 truncate max-w-[140px] text-right">${m.condition}</span></div>
          </div>
        </div>

        <div class="pt-2 border-t border-slate-100 space-y-2">
          <button type="button" onclick="closeComparisonModal(); openInquiryModal('${String(m.id || '').replace(/'/g, "\\'")}');" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-black py-2 rounded-xl text-xs flex items-center justify-center gap-1.5 shadow-sm cursor-pointer">
            <i class="fa-solid fa-file-signature"></i> Enquire Now (Fill Form)
          </button>
          <button type="button" onclick="toggleCompareMachine('${m.id}')" class="w-full text-center text-xs text-rose-600 font-bold hover:underline py-1">
            Remove
          </button>
        </div>
      </div>
    `;
  });
  html += `</div>`;

  container.innerHTML = html;
  modal.classList.remove('hidden');
}

function closeComparisonModal() {
  const modal = document.getElementById('comparisonModal');
  if (modal) modal.classList.add('hidden');
}

function initJmhReviewSliders() {
  document.querySelectorAll('[data-review-slider]').forEach(function(slider) {
    const track = slider.querySelector('[data-review-track]');
    const slides = Array.from(slider.querySelectorAll('[data-review-slide]'));
    const dots = Array.from(slider.querySelectorAll('[data-review-dot]'));
    const prevBtn = slider.querySelector('[data-review-prev]');
    const nextBtn = slider.querySelector('[data-review-next]');
    if (!track || !slides.length) return;

    let currentIdx = 0;

    function updateDots(activeIdx) {
      currentIdx = activeIdx;
      dots.forEach(function(dot, i) {
        const isActive = i === activeIdx;
        dot.setAttribute('aria-current', isActive ? 'true' : 'false');
        dot.classList.toggle('w-6', isActive);
        dot.classList.toggle('bg-joule-blue', isActive);
        dot.classList.toggle('w-2', !isActive);
        dot.classList.toggle('bg-slate-300', !isActive);
      });
    }

    function goToSlide(idx) {
      const total = slides.length;
      const targetIdx = ((idx % total) + total) % total;
      const maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);
      let targetLeft = slides[targetIdx].offsetLeft - slides[0].offsetLeft;
      if (targetIdx === total - 1 || targetLeft > maxScroll) {
        targetLeft = maxScroll;
      }
      track.scrollTo({ left: Math.max(0, targetLeft), behavior: 'smooth' });
      updateDots(targetIdx);
    }

    function syncActiveFromScroll() {
      const maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);
      if (maxScroll > 0 && track.scrollLeft >= maxScroll - 6) {
        updateDots(slides.length - 1);
        return;
      }
      let bestIdx = 0;
      let bestDist = Infinity;
      const baseLeft = slides[0].offsetLeft;
      slides.forEach(function(sl, i) {
        const dist = Math.abs((sl.offsetLeft - baseLeft) - track.scrollLeft);
        if (dist < bestDist) {
          bestDist = dist;
          bestIdx = i;
        }
      });
      updateDots(bestIdx);
    }

    let scrollTimer = null;
    track.addEventListener('scroll', function() {
      clearTimeout(scrollTimer);
      scrollTimer = setTimeout(syncActiveFromScroll, 60);
    }, { passive: true });

    if (prevBtn) {
      prevBtn.addEventListener('click', function() {
        goToSlide(currentIdx - 1);
      });
    }
    if (nextBtn) {
      nextBtn.addEventListener('click', function() {
        goToSlide(currentIdx + 1);
      });
    }
    dots.forEach(function(dot) {
      dot.addEventListener('click', function() {
        const idx = parseInt(dot.getAttribute('data-review-dot') || '0', 10);
        goToSlide(idx);
      });
    });

    // Mouse drag-to-swipe support on desktop
    let isDragging = false;
    let startX = 0;
    let startScrollLeft = 0;
    track.addEventListener('mousedown', function(e) {
      isDragging = true;
      startX = e.pageX;
      startScrollLeft = track.scrollLeft;
      track.style.scrollSnapType = 'none';
      track.style.scrollBehavior = 'auto';
    });
    window.addEventListener('mousemove', function(e) {
      if (!isDragging) return;
      const dx = e.pageX - startX;
      track.scrollLeft = startScrollLeft - dx;
    });
    window.addEventListener('mouseup', function() {
      if (!isDragging) return;
      isDragging = false;
      track.style.scrollSnapType = '';
      track.style.scrollBehavior = '';
      syncActiveFromScroll();
    });
  });
}

function submitFooterSubscribe(e) {
  if (e) e.preventDefault();
  const form = (e && e.target) ? e.target : document.getElementById('footerSubscribeForm');
  const emailInput = document.getElementById('footerSubscribeEmail');
  const btn = document.getElementById('footerSubscribeBtn');
  const msgEl = document.getElementById('footerSubscribeMsg');
  if (!form || !emailInput) return false;

  const email = (emailInput.value || '').trim();
  if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    if (msgEl) {
      msgEl.textContent = 'Please enter a valid email address.';
      msgEl.className = 'mt-2 text-xs font-bold text-rose-400';
    }
    return false;
  }

  const origHtml = btn ? btn.innerHTML : '';
  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-xs"></i> <span>Subscribing...</span>';
  }
  if (msgEl) {
    msgEl.className = 'hidden mt-2 text-xs font-bold';
    msgEl.textContent = '';
  }

  const fd = new FormData();
  fd.append('email', email);
  fd.append('source_page', window.location.pathname || '/');

  fetch('/api/subscribe.php', {
    method: 'POST',
    headers: { 'X-Requested-With': 'XMLHttpRequest' },
    body: fd
  })
  .then(res => res.json().catch(() => ({ success: false, error: 'Unable to subscribe right now.' })).then(data => ({ ok: res.ok, data })))
  .then(({ ok, data }) => {
    if (btn) {
      btn.disabled = false;
      btn.innerHTML = origHtml;
    }
    if (!ok || !data || data.success === false) {
      const errText = (data && data.error) ? data.error : 'Please enter a valid email address.';
      if (msgEl) {
        msgEl.textContent = errText;
        msgEl.className = 'mt-2 text-xs font-bold text-rose-400';
      }
      return;
    }
    if (!data.already_subscribed) {
      emailInput.value = '';
    }
    if (msgEl) {
      msgEl.textContent = data.message || 'Subscribed successfully!';
      msgEl.className = 'mt-2 text-xs font-bold text-emerald-400';
    }
    jmhTrackEvent('alert_signup', {});
    if (typeof showToast === 'function') {
      showToast(data.message || 'Subscribed successfully!');
    }
  })
  .catch(() => {
    if (btn) {
      btn.disabled = false;
      btn.innerHTML = origHtml;
    }
    if (msgEl) {
      msgEl.textContent = 'Network error. Please try again.';
      msgEl.className = 'mt-2 text-xs font-bold text-rose-400';
    }
  });
  return false;
}
window.submitFooterSubscribe = submitFooterSubscribe;

// Delegated tracking for whatsapp_click, call_click, and sell_page_cta_click (zero PII)
document.addEventListener('click', function(e) {
  const el = e.target && e.target.closest ? e.target.closest('a[href], [data-jmh-event]') : null;
  if (!el) return;
  const href = (el.getAttribute('href') || '').toLowerCase();
  if (href.indexOf('wa.me/') !== -1 || href.indexOf('api.whatsapp.com') !== -1) {
    jmhTrackEvent('whatsapp_click', {});
  } else if (href.indexOf('tel:') === 0) {
    jmhTrackEvent('call_click', {});
  } else if (el.getAttribute('data-jmh-event')) {
    jmhTrackEvent(el.getAttribute('data-jmh-event'), {});
  }
});

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', function() {
  const savedCurrency = getActiveCurrency();
  if (savedCurrency && savedCurrency !== 'INR') {
    setCurrency(savedCurrency, true);
  }
  initMetricCounters();
  initJmhReviewSliders();
});
