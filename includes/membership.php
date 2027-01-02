<?php
// Joule Machine Hub - Membership, Subscriptions, Payments & Billing Service
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/activity.php';

/**
 * Returns available membership subscription plans
 */
/**
 * Free registration offer window (owner-confirmed: free registration for all users till 1 April 2027).
 */
function isHolidayFreeUploadOfferActive(?int $nowTs = null): bool {
    $now = $nowTs ?? time();
    $start = strtotime('2026-12-01 00:00:00');
    $end = strtotime('2027-04-01 23:59:59');
    return ($now >= $start && $now <= $end);
}

/**
 * Single reusable metadata source for the Free Registration Offer (all site pages & dashboard).
 * Note: Blanks (commission, listing limit, after-1-April terms, approval time) are intentionally omitted.
 */
function getHolidayFreeUploadOfferInfo(): array {
    return [
        'active'           => isHolidayFreeUploadOfferActive(),
        'badge'            => 'Free Registration Offer',
        'title'            => 'Free registration for all users till 1 April 2027.',
        'subtitle'         => 'Free registration for all users till 1 April 2027.',
        'start_date'       => '2026-12-01',
        'end_date'         => '2027-04-01',
        'cutoff_label'     => '1 April 2027',
        'paid_start_label' => '',
        'valid_label'      => 'Free registration for all users till 1 April 2027.',
        'listing_limit'    => 500,
        'photo_limit'      => 5,
        'has_video'        => false,
        'price_label'      => 'Free'
    ];
}

/**
 * Reusable offer banner component used consistently across homepage, seller page, footer, and dashboard.
 */
function renderJmhFreeOfferBanner(string $ctaHref = '/sell-machinery', string $ctaLabel = 'Register Free & List Your Machine', bool $compact = false): string {
    if (!isHolidayFreeUploadOfferActive()) {
        return '';
    }
    $safeHref = htmlspecialchars($ctaHref, ENT_QUOTES, 'UTF-8');
    $safeLabel = htmlspecialchars($ctaLabel, ENT_QUOTES, 'UTF-8');
    if ($compact) {
        return '<div class="inline-flex flex-wrap items-center justify-center gap-2 px-3.5 py-2 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-950 text-xs font-bold">'
            . '<i class="fa-solid fa-gift text-emerald-600 shrink-0"></i>'
            . '<span>Free registration for all users till 1 April 2027.</span>'
            . '<a href="' . $safeHref . '" class="text-joule-blue underline font-black hover:text-blue-800 whitespace-nowrap">' . $safeLabel . ' &rarr;</a>'
            . '</div>';
    }
    return '<div class="bg-joule-navy bg-gradient-to-r from-joule-navy to-joule-blue rounded-2xl p-4 sm:p-5 text-white border-2 border-emerald-400 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3.5">'
        . '<div class="flex items-start sm:items-center gap-3 min-w-0">'
        . '<div class="w-10 h-10 rounded-xl bg-emerald-400 text-slate-950 flex items-center justify-center text-lg shrink-0"><i class="fa-solid fa-gift"></i></div>'
        . '<div class="min-w-0">'
        . '<p class="text-sm sm:text-base font-black text-white leading-snug">Free registration for all users till 1 April 2027.</p>'
        . '</div></div>'
        . '<a href="' . $safeHref . '" data-jmh-event="sell_page_cta_click" class="bg-joule-yellow hover:bg-amber-400 text-slate-950 font-black text-xs px-4 py-2.5 rounded-xl shadow-sm shrink-0 inline-flex items-center justify-center gap-1.5 whitespace-nowrap">'
        . '<span>' . $safeLabel . '</span>'
        . '<i class="fa-solid fa-arrow-right text-[10px]"></i>'
        . '</a></div>';
}

/**
 * Hide user dashboard payment sections during the free offer / active free grant.
 */
function shouldHideDashboardPaymentsSection(array $userSub): bool {
    return !empty($userSub['is_holiday_offer']) || isHolidayFreeUploadOfferActive();
}

function getMembershipPlans() {
    $holidayActive = isHolidayFreeUploadOfferActive();
    return [
        'free' => [
            'key'            => 'free',
            'name'           => $holidayActive ? 'Free Registration (Till 1 April 2027)' : 'Free Membership',
            'tagline'        => $holidayActive ? 'Free registration for all users till 1 April 2027.' : 'Starter seller access',
            'price_inr'      => 0,
            'price_usd'      => 0,
            'billing_period' => $holidayActive ? 'Free till 1 April 2027' : '',
            'badge'          => $holidayActive ? 'Free Offer' : 'Current Plan',
            'badge_color'    => $holidayActive ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : 'bg-slate-100 text-slate-700 border-slate-300',
            'listing_limit'  => $holidayActive ? 500 : 2,
            'photo_limit'    => 5,
            'has_video'      => false,
            'featured_limit' => 0,
            'analytics_tier' => $holidayActive ? 'Full Access' : 'Basic',
            'features'       => [
                'Free registration for all users till 1 April 2027',
                'Up to 5 photos per machine listing',
                'Direct buyer enquiry forwarding',
                'Admin review prior to publishing'
            ],
            'button_text'    => $holidayActive ? 'Active Free Access' : 'Current Plan',
            'popular'        => false
        ],
        'basic' => [
            'key'            => 'basic',
            'name'           => 'Basic Seller Plan',
            'tagline'        => 'For growing machine dealers & plant owners',
            'price_inr'      => 999,
            'price_usd'      => 15,
            'billing_period' => '/ month',
            'badge'          => 'Most Popular',
            'badge_color'    => 'bg-blue-100 text-blue-800 border-blue-300',
            'listing_limit'  => 10,
            'photo_limit'    => 5,
            'has_video'      => false,
            'featured_limit' => 2,
            'analytics_tier' => 'Standard',
            'features'       => [
                '10 machine listings',
                'Up to 5 photos per machine',
                'Technical brochure PDF upload',
                '2 featured listings included',
                'Standard lead analytics',
                'Priority verified seller badge'
            ],
            'button_text'    => 'Upgrade to Basic',
            'popular'        => true
        ],
        'premium' => [
            'key'            => 'premium',
            'name'           => 'Premium Pro Plan',
            'tagline'        => 'Maximum exposure for industrial plant liquidations',
            'price_inr'      => 2499,
            'price_usd'      => 35,
            'billing_period' => '/ month',
            'badge'          => 'Best Value',
            'badge_color'    => 'bg-amber-100 text-amber-800 border-amber-300',
            'listing_limit'  => 50,
            'photo_limit'    => 5,
            'has_video'      => false,
            'featured_limit' => 10,
            'analytics_tier' => 'Advanced',
            'features'       => [
                '50 machine listings',
                'Up to 5 photos per machine',
                'Technical brochure PDF uploads',
                '10 featured listings included',
                'Advanced buyer lead analytics',
                'Top search rank placement',
                'Dedicated account manager'
            ],
            'button_text'    => 'Choose Premium',
            'popular'        => false
        ],
        'enterprise' => [
            'key'            => 'enterprise',
            'name'           => 'Enterprise Unlimited',
            'tagline'        => 'Custom solutions for large OEMs & auctioneers',
            'price_inr'      => 9999,
            'price_usd'      => 120,
            'billing_period' => '/ month',
            'badge'          => 'Custom',
            'badge_color'    => 'bg-purple-100 text-purple-800 border-purple-300',
            'listing_limit'  => 500,
            'photo_limit'    => 5,
            'has_video'      => false,
            'featured_limit' => 50,
            'analytics_tier' => 'Enterprise',
            'features'       => [
                'Unlimited machine inventory',
                'Up to 5 photos per unit',
                'Brochure & CAD doc hosting',
                'Homepage brand showcase banner',
                'Direct CRM & webhook API feeds',
                'Instant phone lead SMS alerts'
            ],
            'button_text'    => 'Contact Enterprise',
            'popular'        => false
        ]
    ];
}

/**
 * Returns available Featured Machine promotional packages
 */
function getFeaturedPromotionPackages() {
    return [
        '7day' => [
            'key'          => '7day',
            'name'         => '7-Day Featured Listing',
            'days'         => 7,
            'price_inr'    => 499,
            'price_usd'    => 7,
            'description'  => 'Top placement in search results and category page for 7 days.'
        ],
        '15day' => [
            'key'          => '15day',
            'name'         => '15-Day Featured Listing',
            'days'         => 15,
            'price_inr'    => 899,
            'price_usd'    => 12,
            'description'  => 'Prominent featured badge + priority search ranking for 15 days.'
        ],
        '30day' => [
            'key'          => '30day',
            'name'         => '30-Day Featured Listing',
            'days'         => 30,
            'price_inr'    => 1499,
            'price_usd'    => 20,
            'description'  => 'Maximum visibility for an entire month across all relevant buyer searches.'
        ],
        'homepage' => [
            'key'          => 'homepage',
            'name'         => 'Homepage Spotlight Promotion',
            'days'         => 30,
            'price_inr'    => 2499,
            'price_usd'    => 35,
            'description'  => 'Guaranteed featured card on Joule Machine Hub homepage for 30 days.'
        ]
    ];
}

/**
 * Get active user subscription with plan details
 */
function getUserSubscription($userId) {
    $plans = getMembershipPlans();
    $subFile = __DIR__ . '/../data/subscriptions.json';
    $subs = file_exists($subFile) ? (json_decode(file_get_contents($subFile), true) ?: []) : [];

    $userSub = null;
    foreach ($subs as $s) {
        if (($s['user_id'] ?? '') === $userId) {
            $userSub = $s;
            break;
        }
    }

    // Default to free if none active
    if (!$userSub) {
        $userSub = [
            'user_id'    => $userId,
            'plan_key'   => 'free',
            'plan_name'  => 'Free Membership',
            'amount'     => 0,
            'currency'   => 'INR',
            'status'     => 'active',
            'start_date' => date('Y-m-d H:i:s'),
            'end_date'   => date('Y-m-d H:i:s', strtotime('+10 years'))
        ];
    }

    $planKey = $userSub['plan_key'] ?? 'free';
    $planMeta = $plans[$planKey] ?? $plans['free'];
    $holidayActive = isHolidayFreeUploadOfferActive();

    $hasPersonalHolidayGrant = (($userSub['gateway'] ?? '') === 'holiday_3m_free_offer' || !empty($userSub['offer_activated_at']));
    if ($hasPersonalHolidayGrant && $planKey === 'free') {
        $grantEndTs = strtotime((string)($userSub['end_date'] ?? ''));
        $grantValid = ($grantEndTs !== false && $grantEndTs > time());
        $holiday = getHolidayFreeUploadOfferInfo();
        return array_merge($userSub, [
            'plan_name'          => $grantValid ? $planMeta['name'] : 'Free Membership',
            'plan_details'       => $planMeta,
            'listing_limit'      => $grantValid ? max(intval($planMeta['listing_limit']), $holiday['listing_limit']) : 2,
            'photo_limit'        => 5,
            'has_video'          => false,
            'end_date'           => $userSub['end_date'],
            'offer_activated_at' => $userSub['offer_activated_at'] ?? ($userSub['start_date'] ?? date('Y-m-d H:i:s')),
            'is_active'          => $grantValid,
            'is_holiday_offer'   => $grantValid
        ]);
    }

    if ($holidayActive && $planKey === 'free') {
        $holiday = getHolidayFreeUploadOfferInfo();
        $defaultOfferEnd = date('Y-m-d H:i:s', strtotime('+3 months'));
        return array_merge($userSub, [
            'plan_name'       => $planMeta['name'],
            'plan_details'    => $planMeta,
            'listing_limit'   => max(intval($planMeta['listing_limit']), $holiday['listing_limit']),
            'photo_limit'     => 5,
            'has_video'       => false,
            'end_date'        => $defaultOfferEnd,
            'is_active'       => true,
            'is_holiday_offer'=> true
        ]);
    }

    return array_merge($userSub, [
        'plan_details'     => $planMeta,
        'listing_limit'    => $holidayActive ? max(intval($planMeta['listing_limit']), 500) : $planMeta['listing_limit'],
        'photo_limit'      => 5,
        'has_video'        => false,
        'is_active'        => ($userSub['status'] === 'active' && strtotime($userSub['end_date']) > time()),
        'is_holiday_offer' => $holidayActive
    ]);
}

/**
 * Activate a 3-Month Free Holiday Offer pass starting on the user's exact offer activation date.
 */
function activateHolidayFreeOfferSubscription(string $userId, ?string $activatedAt = null): array {
    $startTs = ($activatedAt && strtotime($activatedAt) !== false) ? strtotime($activatedAt) : time();
    $startDate = date('Y-m-d H:i:s', $startTs);
    $endDate = date('Y-m-d H:i:s', strtotime('+3 months', $startTs));
    $plans = getMembershipPlans();
    $freePlan = $plans['free'] ?? [];

    $record = [
        'user_id'            => $userId,
        'plan_key'           => 'free',
        'plan_name'          => $freePlan['name'] ?? 'Free Registration (Till 1 April 2027)',
        'amount'             => 0,
        'currency'           => 'INR',
        'gateway'            => 'holiday_3m_free_offer',
        'txn_id'             => 'FREE-3M-' . date('Ymd', $startTs),
        'status'             => 'active',
        'start_date'         => $startDate,
        'end_date'           => $endDate,
        'offer_activated_at' => $startDate,
        'updated_at'         => date('Y-m-d H:i:s')
    ];

    $subFile = __DIR__ . '/../data/subscriptions.json';
    jmhMutateJsonFile($subFile, static function ($subs) use ($userId, $record) {
        if (!is_array($subs)) $subs = [];
        $updated = false;
        foreach ($subs as &$s) {
            if ((string)($s['user_id'] ?? '') === $userId) {
                if (($s['gateway'] ?? '') === 'holiday_3m_free_offer' || ($s['plan_key'] ?? 'free') === 'free') {
                    $s = $record;
                }
                $updated = true;
                break;
            }
        }
        unset($s);
        if (!$updated) {
            $subs[] = $record;
        }
        return $subs;
    }, []);

    $pdo = getDbConnection();
    if ($pdo) {
        try {
            $pdo->prepare("DELETE FROM `user_subscriptions` WHERE `user_id` = ?")->execute([$userId]);
            $stmt = $pdo->prepare("
                INSERT INTO `user_subscriptions` (
                    `user_id`, `plan_key`, `plan_name`, `amount`, `currency`,
                    `gateway`, `txn_id`, `status`, `start_date`, `offer_activated_at`, `end_date`
                ) VALUES (?, ?, ?, 0, 'INR', 'holiday_3m_free_offer', ?, 'active', ?, ?, ?)
            ");
            $stmt->execute([$userId, 'free', $record['plan_name'], $record['txn_id'], $startDate, $startDate, $endDate]);
        } catch (Throwable $e) {
            error_log("Holiday offer DB activation skipped: " . $e->getMessage());
        }
    }

    return ['success' => true, 'subscription' => $record];
}

/**
 * Activate or update a user subscription
 */
function activateUserSubscription($userId, $planKey, $amount, $currency = 'INR', $gateway = 'razorpay', $txnId = null) {
    $plans = getMembershipPlans();
    if (!isset($plans[$planKey])) {
        return ['success' => false, 'message' => 'Invalid plan selected.'];
    }

    $plan = $plans[$planKey];
    $txnId = $txnId ?: 'TXN-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 12));
    $startDate = date('Y-m-d H:i:s');
    $endDate = date('Y-m-d H:i:s', strtotime('+30 days'));

    $subRecord = [
        'user_id'    => $userId,
        'plan_key'   => $planKey,
        'plan_name'  => $plan['name'],
        'amount'     => $amount,
        'currency'   => $currency,
        'gateway'    => $gateway,
        'txn_id'     => $txnId,
        'status'     => 'active',
        'start_date' => $startDate,
        'end_date'   => $endDate,
        'updated_at' => date('Y-m-d H:i:s')
    ];

    // Save atomically to subscriptions.json
    $subFile = __DIR__ . '/../data/subscriptions.json';
    jmhMutateJsonFile($subFile, static function ($subs) use ($userId, $subRecord) {
        if (!is_array($subs)) $subs = [];
        $updated = false;
        foreach ($subs as &$s) {
            if (($s['user_id'] ?? '') === $userId) {
                $s = $subRecord;
                $updated = true;
                break;
            }
        }
        unset($s);
        if (!$updated) {
            $subs[] = $subRecord;
        }
        return $subs;
    }, []);

    $pdo = getDbConnection();
    if ($pdo) {
        try {
            $pdo->prepare("DELETE FROM `user_subscriptions` WHERE `user_id` = ?")->execute([$userId]);
            $stmtSub = $pdo->prepare("
                INSERT INTO `user_subscriptions` (
                    `user_id`, `plan_key`, `plan_name`, `amount`, `currency`,
                    `gateway`, `txn_id`, `status`, `start_date`, `end_date`
                ) VALUES (?, ?, ?, ?, ?, ?, ?, 'active', ?, ?)
            ");
            $stmtSub->execute([$userId, $planKey, $plan['name'], $amount, $currency, $gateway, $txnId, $startDate, $endDate]);
        } catch (Throwable $e) {
            error_log("Subscription DB insert failed: " . $e->getMessage());
        }
    }

    // Update user record in session & users.json
    if (isset($_SESSION['user'])) {
        $_SESSION['user']['plan'] = $planKey;
        $_SESSION['user']['plan_expiry'] = $endDate;
    }

    // Create payment transaction & invoice record
    createPaymentRecord(
        $userId,
        'membership',
        $plan['name'],
        $amount,
        $currency,
        $gateway,
        'paid',
        $txnId
    );

    if (function_exists('logUserActivity')) {
        logUserActivity('billing', 'plan_upgraded', "Activated {$plan['name']} subscription", "Amount: {$currency} {$amount} | Gateway: {$gateway} | TXN: {$txnId}", $_SESSION['user'] ?? ['id' => $userId], $txnId);
    }

    return ['success' => true, 'message' => "Successfully upgraded to {$plan['name']}!", 'subscription' => $subRecord];
}

/**
 * Logs a payment and generates invoice
 */
function createPaymentRecord($userId, $type, $title, $amount, $currency = 'INR', $gateway = 'razorpay', $status = 'paid', $txnId = null) {
    $invoiceId = 'INV-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));
    $txnId = $txnId ?: 'TXN-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 10));

    $record = [
        'invoice_id' => $invoiceId,
        'user_id'    => $userId,
        'title'      => $title,
        'type'       => $type,
        'amount'     => $amount,
        'currency'   => $currency,
        'gateway'    => $gateway,
        'txn_id'     => $txnId,
        'status'     => $status,
        'date'       => date('Y-m-d H:i:s'),
        'created_at' => date('Y-m-d H:i:s')
    ];

    $payFile = __DIR__ . '/../data/payments.json';
    jmhMutateJsonFile($payFile, static function ($payments) use ($record) {
        if (!is_array($payments)) $payments = [];
        array_unshift($payments, $record);
        return $payments;
    }, []);

    $pdo = getDbConnection();
    if ($pdo) {
        try {
            $stPay = $pdo->prepare("
                INSERT INTO `payments` (`invoice_id`, `user_id`, `title`, `type`, `amount`, `currency`, `gateway`, `txn_id`, `status`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE `status` = VALUES(`status`)
            ");
            $stPay->execute([$invoiceId, $userId, $title, $type, $amount, $currency, $gateway, $txnId, $status]);
        } catch (Throwable $e) {
            error_log("Payment DB insert failed: " . $e->getMessage());
        }
    }

    if (function_exists('logUserActivity') && $type !== 'membership') {
        logUserActivity('billing', 'payment_completed', "Completed payment: {$title}", "Invoice: {$invoiceId} | {$currency} {$amount} via {$gateway}", $_SESSION['user'] ?? ['id' => $userId], $invoiceId);
    }

    return $record;
}

/**
 * Returns all payment history for a user
 */
function getUserPayments($userId) {
    $payFile = __DIR__ . '/../data/payments.json';
    if (!file_exists($payFile)) return [];
    $payments = json_decode(file_get_contents($payFile), true) ?: [];
    
    $userPayments = [];
    foreach ($payments as $p) {
        if (($p['user_id'] ?? '') === $userId) {
            $userPayments[] = $p;
        }
    }
    return $userPayments;
}

/**
 * Get single invoice details
 */
function getInvoiceDetails($invoiceId, $userId) {
    $payments = getUserPayments($userId);
    foreach ($payments as $p) {
        if (($p['invoice_id'] ?? '') === $invoiceId) {
            return $p;
        }
    }
    return null;
}

/**
 * Calculates user listing statistics for dashboard cards
 */
function getUserListingStats($userId) {
    require_once __DIR__ . '/seller.php';
    $products = getSellerProductsList($userId);

    $total = count($products);
    $approved = 0;
    $pending = 0;
    $rejected = 0;
    $draft = 0;
    $sold = 0;

    foreach ($products as $p) {
        $st = strtolower($p['status'] ?? 'pending');
        if (in_array($st, ['approved', 'active', 'published'])) {
            $approved++;
        } elseif (in_array($st, ['pending', 'pending_approval'])) {
            $pending++;
        } elseif ($st === 'rejected') {
            $rejected++;
        } elseif ($st === 'draft') {
            $draft++;
        } elseif ($st === 'sold') {
            $sold++;
        } else {
            $pending++;
        }
    }

    // Get count of enquiries
    $leadsFile = __DIR__ . '/../data/leads.json';
    $leads = file_exists($leadsFile) ? (json_decode(file_get_contents($leadsFile), true) ?: []) : [];
    $totalEnquiries = 0;
    foreach ($leads as $l) {
        // Count all inquiries if seller, or inquiries matching seller's email/name/machine
        if (!empty($userId)) {
            $totalEnquiries++;
        }
    }

    $sub = getUserSubscription($userId);

    return [
        'total'           => $total,
        'approved'        => $approved,
        'pending'         => $pending,
        'rejected'        => $rejected,
        'draft'           => $draft,
        'sold'            => $sold,
        'total_enquiries' => $totalEnquiries,
        'listing_limit'   => $sub['listing_limit'],
        'can_upload'      => ($total < $sub['listing_limit']),
        'remaining'       => max(0, $sub['listing_limit'] - $total),
        'plan_name'       => $sub['plan_name']
    ];
}
