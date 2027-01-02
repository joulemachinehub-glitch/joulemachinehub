<?php
$pageTitle = "Add New Machine";
require_once __DIR__ . '/header.php';

$error = '';
$success = '';
$publishedSlug = '';
$publishedRef = '';
$publishedStatus = 'pending_approval';

// Check listing quota
$canUpload = $userStats['can_upload'];

// Default form values (re-populated from $_POST if validation returns an error)
$formValues = [
    'contact_person'  => (string)($currentUser['name'] ?? ''),
    'seller_company'  => (string)($currentUser['company'] ?? ''),
    'seller_email'    => (string)($currentUser['email'] ?? ''),
    'seller_phone'    => (string)($currentUser['phone'] ?? ''),
    'seller_location' => trim((string)(($currentUser['city'] ?? '') . (!empty($currentUser['country']) ? ', ' . $currentUser['country'] : ''))),
    'country'         => (string)($currentUser['country'] ?? 'India'),
    'state'           => (string)($currentUser['state'] ?? ''),
    'city'            => (string)($currentUser['city'] ?? ''),
    'currency_origin' => 'INR',
    'quantity'        => '1',
    'year'            => (string)(date('Y') - 4)
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canUpload && empty($_POST['is_draft'])) {
        $quotaMsg = !empty($hidePaymentsSection)
            ? "Listing Quota Reached: Your {$userSub['plan_name']} allows up to {$userSub['listing_limit']} machines."
            : "Listing Quota Reached: Your {$userSub['plan_name']} allows up to {$userSub['listing_limit']} machines. Please upgrade your membership to list additional machinery.";
        $error = $quotaMsg;
        $formValues = array_merge($formValues, $_POST);
    } else {
        $submissionStatus = !empty($_POST['is_draft']) ? 'draft' : 'pending_approval';

        $uploadData = $_POST;
        $uploadData['status'] = $submissionStatus;
        $uploadData['_photo_limit'] = min(5, intval($userSub['photo_limit'] ?? 5));

        $rawPrice = floatval(preg_replace('/[^0-9.]/', '', (string)($_POST['price'] ?? '')));
        $curr = strtoupper(trim((string)($_POST['currency_origin'] ?? 'INR')));
        $uploadData['currency_origin'] = $curr;
        $uploadData['value_raw'] = ($rawPrice > 0) ? ($curr . ' ' . number_format($rawPrice)) : '';

        if ($rawPrice > 0) {
            if (empty($uploadData['price_usd']) || floatval($uploadData['price_usd']) <= 0) {
                $uploadData['price_usd'] = ($curr === 'USD')
                    ? round($rawPrice, 2)
                    : (($curr === 'EUR') ? round($rawPrice * 1.08, 2) : round($rawPrice / 85, 2));
            }
        } else {
            $uploadData['price_usd'] = '';
        }

        $result = handleSellerMachineUpload($uploadData, $_FILES, $currentUser);
        if ($result['success']) {
            $publishedSlug = $result['product']['slug'] ?? '';
            $publishedRef = $result['product']['product_ref'] ?? '';
            $publishedStatus = $result['status'] ?? ($result['product']['status'] ?? 'pending_approval');
            $success = $result['message'];
            $userStats = getUserListingStats($userId);
            $canUpload = $userStats['can_upload'];
        } else {
            $error = $result['message'];
            $formValues = array_merge($formValues, $_POST);
        }
    }
}
?>

<!-- BREADCRUMB & HEADER -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2">
  <div>
    <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
      <a href="/dashboard" class="hover:text-blue-600">Dashboard</a>
      <span>/</span>
      <span class="text-slate-800 font-bold">Add New Machine</span>
    </div>
    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Add New Machinery Listing</h1>
    <p class="text-xs text-slate-500 mt-0.5">Complete all mandatory machine details for Admin approval and public website listing.</p>
  </div>
</div>

<?php if (!empty($hidePaymentsSection) || !empty($userSub['is_holiday_offer'])): ?>
  <div class="p-3.5 sm:p-4 rounded-2xl bg-gradient-to-r from-emerald-50 via-teal-50 to-amber-50 border border-emerald-300 text-emerald-950 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 shadow-xs">
    <div class="flex items-start sm:items-center gap-3">
      <div class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0">
        <i class="fa-solid fa-gift"></i>
      </div>
      <div class="text-xs leading-relaxed">
        <strong class="text-emerald-900">Free registration for all users till 1 April 2027.</strong>
        Upload your machine details and up to 5 photos for admin review before going live.
      </div>
    </div>
    <span class="text-[10px] font-black uppercase tracking-wider bg-emerald-600 text-white px-3 py-1 rounded-full shrink-0 self-start sm:self-center">Free Till 1 April 2027</span>
  </div>
<?php endif; ?>

<?php if (!empty($success)): ?>
  <?php $isNowLive = ($publishedStatus === 'active'); $isDraft = ($publishedStatus === 'draft'); ?>
  <script>
  document.addEventListener('DOMContentLoaded', function() {
    var evName = <?php echo json_encode($isDraft ? 'listing_draft_create' : 'listing_submit'); ?>;
    var payload = {
      page_type: 'dashboard_add_machine',
      category: <?php echo json_encode((string)($result['product']['category'] ?? '')); ?>,
      brand: <?php echo json_encode((string)($result['product']['brand'] ?? '')); ?>,
      city: <?php echo json_encode((string)($result['product']['city'] ?? '')); ?>,
      country: <?php echo json_encode((string)($result['product']['country'] ?? '')); ?>,
      listing_id: <?php echo json_encode((string)$publishedRef); ?>
    };
    if (typeof window.jmhTrackEvent === 'function') { window.jmhTrackEvent(evName, payload); }
    else if (typeof gtag === 'function') { gtag('event', evName, payload); }
  });
  </script>
  <div class="p-4 sm:p-5 rounded-2xl <?php echo $isNowLive ? 'bg-emerald-50 border-2 border-emerald-300 text-emerald-950' : ($isDraft ? 'bg-slate-50 border-2 border-slate-300 text-slate-900' : 'bg-amber-50 border-2 border-amber-300 text-amber-950'); ?> text-sm font-semibold flex items-start gap-3 sm:gap-3.5 shadow-sm">
    <div class="w-10 h-10 rounded-xl <?php echo $isNowLive ? 'bg-emerald-600' : ($isDraft ? 'bg-slate-600' : 'bg-amber-500'); ?> text-white flex items-center justify-center text-xl shrink-0">
      <i class="fa-solid <?php echo $isNowLive ? 'fa-circle-check' : ($isDraft ? 'fa-bookmark' : 'fa-hourglass-half'); ?>"></i>
    </div>
    <div class="space-y-2 flex-1 min-w-0">
      <div class="font-black text-base"><?php echo htmlspecialchars($success); ?></div>
      <div class="text-xs opacity-90">
        Reference ID: <strong class="font-mono"><?php echo htmlspecialchars($publishedRef); ?></strong> &bull;
        <?php if ($isNowLive): ?>
          Your machine is now live in the public catalog.
        <?php elseif ($isDraft): ?>
          Saved privately as a draft in your Seller Dashboard.
        <?php else: ?>
          Notification sent to Super Admin (<strong class="font-mono">joulemachinehub@gmail.com</strong>). Your machine will go live on the website immediately after Admin review &amp; approval.
        <?php endif; ?>
      </div>
      <div class="flex flex-wrap items-center gap-2.5 pt-1">
        <?php if ($isNowLive && !empty($publishedSlug)): ?>
          <a href="/product/<?php echo htmlspecialchars($publishedSlug); ?>" target="_blank" class="text-xs font-black text-slate-950 bg-gradient-to-r from-amber-400 to-yellow-400 hover:from-amber-500 hover:to-yellow-500 px-4 py-2 rounded-xl shadow-md transition-all inline-flex items-center gap-1.5 border border-amber-300">
            <span>View Live Machine on Website</span>
            <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
          </a>
        <?php endif; ?>
        <a href="my-machines.php" class="text-xs font-bold text-slate-900 bg-white hover:bg-slate-100 px-3.5 py-2 rounded-xl transition-colors border border-slate-300 inline-flex items-center gap-1.5">
          <i class="fa-solid fa-boxes-stacked text-xs"></i>
          <span>View in My Machines</span>
        </a>
        <a href="add-machine.php" class="text-xs font-bold opacity-80 hover:opacity-100 px-2 py-2">
          + Upload Another Machine
        </a>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
  <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-semibold flex items-center gap-3">
    <i class="fa-solid fa-circle-exclamation text-base shrink-0"></i>
    <div><?php echo htmlspecialchars($error); ?></div>
  </div>
<?php endif; ?>

<?php if (!$canUpload && empty($success)): ?>
  <div class="p-4 sm:p-5 rounded-2xl bg-amber-50 border-2 border-amber-300 text-amber-900 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div class="flex items-start sm:items-center gap-3.5 min-w-0">
      <div class="w-10 h-10 rounded-xl bg-amber-500 text-slate-950 flex items-center justify-center text-lg shrink-0 font-black shadow-md">
        <i class="fa-solid fa-crown"></i>
      </div>
      <div class="min-w-0">
        <h4 class="font-bold text-sm text-amber-950">Listing Limit Reached (<?php echo $userStats['listing_limit']; ?> Machines)</h4>
        <p class="text-xs text-amber-800 mt-0.5">
          Your current <?php echo htmlspecialchars($userSub['plan_name']); ?> allows up to <?php echo $userStats['listing_limit']; ?> machine listings.<?php echo empty($hidePaymentsSection) ? ' Upgrade to list more!' : ''; ?>
        </p>
      </div>
    </div>
    <a href="membership.php" class="bg-joule-yellow hover:bg-amber-400 text-slate-950 font-black text-xs py-2.5 px-5 rounded-xl shadow-md transition-all shrink-0 inline-flex items-center justify-center gap-1.5 w-full sm:w-auto">
      <i class="fa-solid <?php echo empty($hidePaymentsSection) ? 'fa-bolt' : 'fa-gift'; ?> text-[10px]"></i>
      <span><?php echo empty($hidePaymentsSection) ? 'Upgrade Plan' : 'View Free Plan'; ?></span>
    </a>
  </div>
<?php endif; ?>

<form action="add-machine.php" method="POST" enctype="multipart/form-data" class="space-y-6">
  <?php
  $isEditMode = false;
  require __DIR__ . '/partials/machine_form_sections.php';
  ?>

  <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-xs flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
    <div class="text-xs text-slate-500">
      <i class="fa-solid fa-shield-halved text-emerald-600 mr-1"></i>
      Submitted machinery undergoes verification by Admin before going live on the website.
    </div>

    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 sm:gap-3 w-full sm:w-auto">
      <button type="submit" name="is_draft" value="1" class="w-full sm:w-auto bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs py-3 px-5 rounded-xl border border-slate-300 transition-all cursor-pointer">
        <i class="fa-regular fa-bookmark mr-1"></i>
        <span>Save as Draft</span>
      </button>

      <button type="submit" class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs py-3 px-6 rounded-xl shadow-md transition-all cursor-pointer inline-flex items-center justify-center gap-2">
        <i class="fa-solid fa-paper-plane text-[11px]"></i>
        <span>Submit for Approval</span>
      </button>
    </div>
  </div>
</form>

<?php require_once __DIR__ . '/footer.php'; ?>
