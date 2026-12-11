<?php
/**
 * ============================================================
 *  পাবলিক সাইটের নেভিগেশন বার (Public Site Navigation)
 * ------------------------------------------------------------
 *  - সাইটের নাম এডমিন প্যানেলের সেটিংস থেকে ডাইনামিক আসে
 *  - সব পেজের লিংক: হোম, এন্ডপয়েন্ট, ডকুমেন্টেশন, প্লেগ্রাউন্ড,
 *    ব্যবহার গাইড, প্ল্যান
 *  - ক্লায়েন্ট লগইন থাকলে ড্যাশবোর্ড বাটন, না থাকলে
 *    রেজিস্ট্রেশন + লগইন বাটন (সব স্বয়ংক্রিয়)
 * ============================================================
 */

require_once __DIR__ . '/auth.php'; // ক্লায়েন্ট সেশন পড়ার জন্য (লগইন স্টেট চেক) — header.php core/ ফোল্ডারে থাকে

$_clientLoggedIn  = isset($_SESSION['client_account_id']) || isset($_SESSION['client_key_id']);
$_siteNameHeader  = getSetting('site_name', 'SmartUID API');
$_currentPageHdr  = basename($_SERVER['PHP_SELF'] ?? '');

/** নেভ লিংক সক্রিয় কিনা (একই পেজ হলে হাইলাইট) */
if (!function_exists('_navActive')) {
    function _navActive($file) {
        global $_currentPageHdr;
        return $_currentPageHdr === $file;
    }
}
?>
<nav class="navbar navbar-expand-lg navbar-light sticky-top" style="background-color: rgba(255, 255, 255, 0.88); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); border-bottom: 1px solid #e2e8f0; padding: 0.85rem 0; z-index: 1050;">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php" style="font-size: 1.35rem; letter-spacing: -0.03em; color: #0f172a;">
            <span style="width: 36px; height: 36px; background: linear-gradient(135deg, #009BFF, #0077d9); border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; color: #fff; font-size: 1.05rem; font-weight: 800;"><?= e(mb_substr($_siteNameHeader, 0, 1)) ?></span>
            <?= htmlspecialchars($_siteNameHeader) ?>
        </a>
        <button class="navbar-toggler border-0 p-2 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#headerNav" aria-controls="headerNav" aria-expanded="false" aria-label="Toggle navigation" style="background-color: #f1f5f9; border-radius: 10px;">
            <span class="navbar-toggler-icon" style="width: 1.2em; height: 1.2em;"></span>
        </button>
        <div class="collapse navbar-collapse mt-3 mt-lg-0" id="headerNav">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0 align-items-lg-center" style="gap: 0.25rem;">
                <li class="nav-item"><a class="nav-link text-center px-3 py-2" href="index.php" style="color: <?= _navActive('index.php') ? '#009BFF' : '#475569' ?>; font-weight: 600; font-size: 0.92rem; border-radius: 50px;">হোম</a></li>
                <li class="nav-item"><a class="nav-link text-center px-3 py-2" href="index.php#pricing" style="color: #475569; font-weight: 600; font-size: 0.92rem; border-radius: 50px;">প্রাইসিং</a></li>
                <li class="nav-item"><a class="nav-link text-center px-3 py-2" href="endpoints.php" style="color: <?= _navActive('endpoints.php') ? '#009BFF' : '#475569' ?>; font-weight: 600; font-size: 0.92rem; border-radius: 50px;">এন্ডপয়েন্ট</a></li>
                <li class="nav-item"><a class="nav-link text-center px-3 py-2" href="docs.php" style="color: <?= _navActive('docs.php') ? '#009BFF' : '#475569' ?>; font-weight: 600; font-size: 0.92rem; border-radius: 50px;">ডকুমেন্টেশন</a></li>
                <li class="nav-item"><a class="nav-link text-center px-3 py-2" href="playground.php" style="color: <?= _navActive('playground.php') ? '#009BFF' : '#475569' ?>; font-weight: 600; font-size: 0.92rem; border-radius: 50px;">প্লেগ্রাউন্ড</a></li>
                <li class="nav-item"><a class="nav-link text-center px-3 py-2" href="guide.php" style="color: <?= _navActive('guide.php') ? '#009BFF' : '#475569' ?>; font-weight: 600; font-size: 0.92rem; border-radius: 50px;">ব্যবহার গাইড</a></li>
            </ul>
            <div class="d-flex flex-column flex-lg-row gap-2 mt-2 mt-lg-0 align-items-lg-center">
                <?php if ($_clientLoggedIn): ?>
                    <a href="client_dashboard.php" class="btn w-100" style="background-color: #009BFF; border: none; color: #ffffff; border-radius: 50px; font-weight: 700; padding: 9px 26px; font-size: 0.92rem;">
                        <i class="bi bi-speedometer2 me-1"></i> ড্যাশবোর্ড
                    </a>
                <?php else: ?>
                    <a href="client_login.php" class="btn w-100" style="background-color: rgba(0, 155, 255, 0.1); border: none; color: #009BFF; border-radius: 50px; font-weight: 700; padding: 9px 26px; font-size: 0.92rem;">
                        <i class="bi bi-box-arrow-in-right me-1"></i> লগইন
                    </a>
                    <a href="register.php" class="btn w-100" style="background-color: #009BFF; border: none; color: #ffffff; border-radius: 50px; font-weight: 700; padding: 9px 26px; font-size: 0.92rem;">
                        <i class="bi bi-person-plus-fill me-1"></i> রেজিস্টার
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
