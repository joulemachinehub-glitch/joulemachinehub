<?php
// Joule Machine Hub - Email OTP Verification Gate (Step 2 of Registration)
// Enforces valid 6-Digit Email OTP entry before creating/activating account & opening dashboard
if (!headers_sent()) {
    header("Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0");
    header("Pragma: no-cache");
    header("X-LiteSpeed-Cache-Control: no-cache");
    header("X-Robots-Tag: noindex, nofollow, noarchive, nosnippet", true);
}

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/data/machines.php';

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'joulemachinehub.com';
$pageTitle = "Verify Email OTP | Joule Machine Hub";
$pageDesc = "Enter the 6-digit OTP sent to your email address to verify and open your Joule Machine Hub dashboard.";
$canonicalUrl = $protocol . $host . "/verify-otp.php";
$pageRobots = "noindex, nofollow, noarchive, nosnippet";

// If already logged in, redirect to dashboard
if (isLoggedIn()) {
    header('Location: dashboard/index.php');
    exit;
}

$pending = getPendingSellerRegistration();
if (!$pending) {
    header('Location: register.php');
    exit;
}

$error = '';
$success = '';

// Handle Actions (Verify, Resend, Cancel)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'verify';

    if ($action === 'resend') {
        $resendResult = resendSellerRegistrationOtp();
        if ($resendResult['success']) {
            $success = $resendResult['message'];
            $pending = getPendingSellerRegistration() ?: $pending;
        } else {
            $error = $resendResult['message'];
            $pending = getPendingSellerRegistration() ?: $pending;
        }
    } elseif ($action === 'cancel') {
        cancelPendingSellerRegistration();
        header('Location: register.php');
        exit;
    } elseif ($action === 'verify') {
        // Prefer visible 6-digit boxes if submitted, fall back to hidden field or legacy otp input
        $boxOtp = trim($_POST['e1'] ?? '') . trim($_POST['e2'] ?? '') . trim($_POST['e3'] ?? '') . trim($_POST['e4'] ?? '') . trim($_POST['e5'] ?? '') . trim($_POST['e6'] ?? '');
        $hiddenOtp = trim($_POST['email_otp'] ?? '');
        $enteredEmailOtp = (strlen(preg_replace('/[^0-9]/', '', $boxOtp)) === 6) ? $boxOtp : ($hiddenOtp !== '' ? $hiddenOtp : $boxOtp);

        if (empty(preg_replace('/[^0-9]/', '', $enteredEmailOtp)) && isset($_POST['otp'])) {
            $enteredEmailOtp = trim($_POST['otp']);
        }

        $verifyResult = verifySellerRegistrationOtp($enteredEmailOtp);
        if ($verifyResult['success']) {
            $_SESSION['registered_just_now'] = true;
            header('Location: dashboard/index.php?registered=1&verified=1');
            exit;
        } else {
            $error = $verifyResult['message'];
            $pending = getPendingSellerRegistration() ?: $pending;
        }
    }
}

$email = $pending['email'] ?? '';
$expiresAt = intval($pending['expires_at'] ?? (time() + 900));
$remainingSeconds = max(0, $expiresAt - time());
$lastSentAt = intval($pending['last_sent_at'] ?? 0);
$resendCooldown = max(0, 60 - (time() - $lastSentAt));
$attempts = intval($pending['attempts'] ?? 0);
$isExpired = ($remainingSeconds <= 0);
$isLocked = ($attempts >= 5);
$submitDisabled = ($isExpired || $isLocked);

require_once __DIR__ . '/includes/header.php';
?>

<main class="min-h-[85vh] bg-slate-900 py-8 sm:py-16 px-3 sm:px-4 flex items-center justify-center">
  <div class="max-w-lg w-full bg-white rounded-3xl border-2 border-joule-yellow shadow-2xl overflow-hidden animate-in fade-in duration-300">
    
    <!-- Top Header Banner -->
    <div class="bg-joule-blue text-white p-5 sm:p-7 text-center border-b-4 border-joule-yellow relative">
      <div class="w-14 h-14 rounded-2xl bg-joule-yellow text-slate-950 flex items-center justify-center font-black text-2xl mx-auto mb-3 shadow-lg border-2 border-amber-300">
        <i class="fa-solid fa-envelope-open-text"></i>
      </div>
      <span class="inline-block uppercase tracking-wider text-[10px] font-black bg-white/20 text-yellow-300 px-3 py-1 rounded-full mb-1.5">
        Email Verification &bull; Step 2 of 2
      </span>
      <h1 class="text-xl sm:text-2xl font-black text-white">Verify Your Email OTP</h1>
      <p class="text-xs text-blue-200 mt-1 max-w-sm mx-auto">
        Enter the 6-digit verification code sent to your email address to activate and open your seller dashboard.
      </p>
    </div>

    <!-- Verification Card Body -->
    <div class="p-4 sm:p-8 space-y-5 sm:space-y-6">

      <!-- Target Email Summary -->
      <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
        <div class="space-y-0.5 min-w-0">
          <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Verification Email Sent To:</span>
          <div class="font-extrabold text-joule-blue break-all flex items-center gap-1.5">
            <i class="fa-solid fa-envelope text-amber-500 text-[11px] shrink-0"></i>
            <span><?php echo htmlspecialchars($email); ?></span>
          </div>
        </div>
        <span class="shrink-0 w-fit inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-blue-100 text-joule-blue font-extrabold text-[10px] uppercase">
          <i class="fa-solid fa-lock text-[9px]"></i> OTP Required
        </span>
      </div>

      <!-- Alerts -->
      <?php if (!empty($error)): ?>
        <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-semibold flex items-center gap-3">
          <i class="fa-solid fa-circle-exclamation text-base shrink-0"></i>
          <div><?php echo htmlspecialchars($error); ?></div>
        </div>
      <?php endif; ?>

      <?php if (!empty($success)): ?>
        <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center gap-3">
          <i class="fa-solid fa-circle-check text-base shrink-0 text-emerald-600"></i>
          <div><?php echo htmlspecialchars($success); ?></div>
        </div>
      <?php endif; ?>

      <!-- Email 6-Digit OTP Verification Form -->
      <form action="verify-otp.php" method="POST" id="emailOtpForm" class="space-y-6">
        <input type="hidden" name="action" value="verify">
        <input type="hidden" name="email_otp" id="fullEmailOtp" value="">

        <!-- Email OTP Input Section -->
        <div class="space-y-2.5 p-3 sm:p-5 rounded-2xl bg-blue-50/40 border border-blue-200/80">
          <div class="flex items-center justify-between gap-2">
            <label for="e1" class="text-xs font-black text-slate-800 uppercase tracking-wider flex items-center gap-1.5 min-w-0">
              <i class="fa-solid fa-key text-joule-brightblue shrink-0"></i>
              <span class="truncate">Email Verification Code</span>
            </label>
            <span class="text-[11px] text-slate-400 font-medium shrink-0 whitespace-nowrap">6 digits</span>
          </div>
          
          <div class="grid grid-cols-6 gap-1 sm:gap-2.5 max-w-[340px] mx-auto pt-1" id="emailOtpBoxes">
            <?php for ($i = 1; $i <= 6; $i++): ?>
              <input 
                type="text" 
                name="e<?php echo $i; ?>" 
                id="e<?php echo $i; ?>" 
                inputmode="numeric" 
                pattern="[0-9]*" 
                maxlength="1" 
                autocomplete="<?php echo $i === 1 ? 'one-time-code' : 'off'; ?>" 
                required 
                <?php echo $submitDisabled ? 'disabled' : ''; ?>
                class="email-digit w-full min-w-0 h-11 sm:h-14 text-center font-black text-lg sm:text-2xl rounded-xl border-2 border-slate-300 text-slate-900 focus:outline-none focus:border-joule-blue focus:ring-2 focus:ring-blue-200 transition-all bg-white disabled:bg-slate-100 disabled:text-slate-400"
              >
            <?php endfor; ?>
          </div>
          <div class="text-[11px] text-slate-500 text-center pt-0.5">
            Enter the 6-digit code sent to <strong class="text-slate-700"><?php echo htmlspecialchars($email); ?></strong>
          </div>
        </div>

        <!-- Expiration Countdown Indicator -->
        <div class="flex items-center justify-between text-xs font-bold text-slate-500 px-1">
          <span class="flex items-center gap-1.5">
            <i class="fa-solid fa-clock text-amber-500"></i>
            <span>OTP expires in:</span>
          </span>
          <span id="countdownTimer" class="font-black text-rose-600 text-sm"><?php echo $isExpired ? 'EXPIRED' : '--:--'; ?></span>
        </div>

        <!-- Submit Button -->
        <button 
          type="submit" 
          id="verifySubmitBtn"
          <?php echo $submitDisabled ? 'disabled' : ''; ?>
          class="w-full py-4 px-6 rounded-2xl bg-gradient-to-r from-amber-400 to-yellow-400 hover:from-amber-500 hover:to-yellow-500 text-slate-950 font-black text-xs uppercase tracking-wider shadow-lg shadow-amber-400/20 transition-all hover:scale-[1.01] cursor-pointer flex items-center justify-center gap-2 border border-amber-300 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:scale-100"
        >
          <i class="fa-solid fa-shield-halved text-base"></i>
          <span>Verify Email &amp; Open Dashboard</span>
        </button>

      </form>

      <!-- Resend & Edit Details Actions -->
      <div class="pt-4 border-t border-slate-100 space-y-3 text-xs">
        <div class="flex flex-col sm:flex-row items-center justify-between gap-2">
          <form action="verify-otp.php" method="POST" class="inline">
            <input type="hidden" name="action" value="resend">
            <button 
              type="submit" 
              id="resendBtn" 
              class="text-joule-brightblue hover:text-blue-700 font-bold hover:underline cursor-pointer flex items-center gap-1"
            >
              <i class="fa-solid fa-rotate-right text-[11px]"></i>
              <span>Resend Email OTP</span>
              <span id="resendCountdown" class="text-slate-400 hidden"></span>
            </button>
          </form>

          <form action="verify-otp.php" method="POST" class="inline">
            <input type="hidden" name="action" value="cancel">
            <button 
              type="submit" 
              onclick="return confirm('Cancel this verification and edit your registration details?');"
              class="text-slate-500 hover:text-slate-700 font-semibold cursor-pointer flex items-center gap-1"
            >
              <i class="fa-solid fa-pen-to-square text-[11px]"></i>
              <span>Edit Email / Details</span>
            </button>
          </form>
        </div>

        <!-- Trust Note -->
        <div class="bg-blue-50/60 rounded-xl p-3 text-[11px] text-slate-600 flex items-start gap-2 border border-blue-100">
          <i class="fa-solid fa-circle-info text-blue-600 mt-0.5 shrink-0"></i>
          <span>Your account will only activate and open once the correct 6-digit Email OTP is entered. Check your <strong>Inbox</strong> or <strong>Spam / Junk</strong> folder if you do not see the email.</span>
        </div>
      </div>

    </div>

  </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const emailDigits = [
    document.getElementById('e1'),
    document.getElementById('e2'),
    document.getElementById('e3'),
    document.getElementById('e4'),
    document.getElementById('e5'),
    document.getElementById('e6')
  ];
  const fullEmailInput = document.getElementById('fullEmailOtp');
  const otpForm = document.getElementById('emailOtpForm');

  if (emailDigits[0] && !emailDigits[0].disabled) {
    emailDigits[0].focus();
  }

  function syncInputs() {
    let emailCode = '';
    emailDigits.forEach(d => {
      if (d) emailCode += (d.value || '').replace(/[^0-9]/g, '');
    });
    if (fullEmailInput) fullEmailInput.value = emailCode;
    return emailCode;
  }

  emailDigits.forEach((input, index) => {
    if (!input) return;

    input.addEventListener('input', function() {
      const digits = this.value.replace(/[^0-9]/g, '');
      if (digits.length > 1) {
        // Support browser one-time-code / SMS-free autofill populating multiple characters into e1
        for (let i = 0; i < emailDigits.length && (index + i) < emailDigits.length; i++) {
          emailDigits[index + i].value = digits.charAt(i) || '';
        }
        const focusIdx = Math.min(index + digits.length, emailDigits.length - 1);
        emailDigits[focusIdx].focus();
      } else {
        this.value = digits;
        if (this.value && index < emailDigits.length - 1) {
          emailDigits[index + 1].focus();
        }
      }
      syncInputs();
    });

    input.addEventListener('keydown', function(e) {
      if (e.key === 'Backspace' && !this.value && index > 0) {
        emailDigits[index - 1].focus();
      } else if (e.key === 'ArrowLeft' && index > 0) {
        emailDigits[index - 1].focus();
      } else if (e.key === 'ArrowRight' && index < emailDigits.length - 1) {
        emailDigits[index + 1].focus();
      }
    });

    input.addEventListener('paste', function(e) {
      e.preventDefault();
      const pasteData = (e.clipboardData || window.clipboardData).getData('text').replace(/[^0-9]/g, '');
      if (pasteData) {
        for (let i = 0; i < emailDigits.length; i++) {
          emailDigits[i].value = pasteData.charAt(i) || '';
        }
        const nextIdx = Math.min(pasteData.length, emailDigits.length - 1);
        emailDigits[nextIdx].focus();
        syncInputs();
      }
    });
  });

  if (otpForm) {
    otpForm.addEventListener('submit', function(e) {
      const code = syncInputs();
      if (code.length !== 6) {
        e.preventDefault();
        const firstEmpty = emailDigits.find(d => d && !d.value);
        if (firstEmpty && !firstEmpty.disabled) firstEmpty.focus();
      }
    });
  }

  // 15-Minute Expiration Countdown
  let remainingSeconds = <?php echo (int)$remainingSeconds; ?>;
  const countdownEl = document.getElementById('countdownTimer');
  const submitBtn = document.getElementById('verifySubmitBtn');

  function updateTimer() {
    if (remainingSeconds <= 0) {
      if (countdownEl) countdownEl.textContent = 'EXPIRED';
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
      }
      return;
    }

    const mins = Math.floor(remainingSeconds / 60);
    const secs = remainingSeconds % 60;
    if (countdownEl) {
      countdownEl.textContent = String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
    }
    remainingSeconds--;
  }

  updateTimer();
  if (remainingSeconds > 0) {
    setInterval(updateTimer, 1000);
  }

  // Dynamic 60-second Resend Cooldown based on last_sent_at
  const resendBtn = document.getElementById('resendBtn');
  const resendCountdown = document.getElementById('resendCountdown');
  let resendSeconds = <?php echo (int)$resendCooldown; ?>;

  if (resendBtn && resendCountdown && resendSeconds > 0) {
    resendBtn.disabled = true;
    resendBtn.classList.add('opacity-60', 'cursor-not-allowed');
    resendCountdown.classList.remove('hidden');
    resendCountdown.textContent = '(' + resendSeconds + 's)';

    const resendTimer = setInterval(function() {
      resendSeconds--;
      if (resendSeconds <= 0) {
        clearInterval(resendTimer);
        resendBtn.disabled = false;
        resendBtn.classList.remove('opacity-60', 'cursor-not-allowed');
        resendCountdown.classList.add('hidden');
      } else {
        resendCountdown.textContent = '(' + resendSeconds + 's)';
      }
    }, 1000);
  }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
