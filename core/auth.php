<?php
/**
 * ============================================================
 *  অথেনটিকেশন ও সেশন সুরক্ষা (Authentication & Session Security)
 * ------------------------------------------------------------
 *  - নিরাপদ সেশন কুকি (HttpOnly, SameSite, Secure)
 *  - লগইনের পর Session ID রিজেনারেট (Session Fixation প্রতিরোধ)
 *  - ব্রুটফোর্স প্রতিরোধ (ভুল পাসওয়ার্ডে অস্থায়ী লক)
 *  - দীর্ঘ সময় অন্তর্জালে থাকলে অটো লগআউট
 * ============================================================
 */

// নিরাপদ সেশন শুরু (একবারই চলবে)
if (function_exists('secureSessionStart') === false) {
    function secureSessionStart() {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        if (session_status() === PHP_SESSION_NONE) {
            // পুরনো সেশন ডেটা ক্লিন করার জন্য স্ট্রিট মোড
            @ini_set('session.use_strict_mode', '1');
            @ini_set('session.use_only_cookies', '1');

            $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'secure'   => $secure,
                'httponly' => true,   // JavaScript সেশন কুকি পড়তে পারবে না
                'samesite' => 'Lax',  // CSRF সুরক্ষার একটি স্তর
            ]);
            session_start();
        }
    }
}

secureSessionStart();

/**
 * এডমিন লগইন করা আছে কিনা। সাথে নিষ্ক্রিয়-টাইমআউট (২ ঘণ্টা) পরীক্ষা করে।
 */
function isAdminLoggedIn() {
    if (!isset($_SESSION['admin_id']) || empty($_SESSION['admin_id'])) {
        return false;
    }
    // ২ ঘণ্টা কোনো কাজ না করলে সেশন বাতিল (নিরাপত্তার জন্য)
    $idleTimeout = 2 * 60 * 60;
    if (isset($_SESSION['admin_last_activity']) && (time() - $_SESSION['admin_last_activity'] > $idleTimeout)) {
        adminLogoutSession();
        return false;
    }
    $_SESSION['admin_last_activity'] = time();
    return true;
}

/**
 * লগইন সফল হলে সেশন সেট করে (পুরনো Session ID বদলে নতুন দেয় —
 * এতে Session Fixation আক্রমণ ঠেকানো যায়)।
 */
function adminLoginSession($adminId) {
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int)$adminId;
    $_SESSION['admin_last_activity'] = time();
    $_SESSION['login_attempts'] = 0;
    unset($_SESSION['lockout_until']);
}

/**
 * এডমিন সেশন শেষ করে।
 */
function adminLogoutSession() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'] ?? '', $params['secure'], $params['httponly']);
    }
    session_destroy();
}

/**
 * লগইন না করা থাকলে লগইন পেজে পাঠায়।
 */
function restrictAccess() {
    if (!isAdminLoggedIn()) {
        redirect('admin.php?page=login');
        exit;
    }
}

/**
 * ব্রুটফোর্স প্রতিরোধ: পরপর ৫ বার ভুল পাসওয়ার্ড দিলে
 * ৫ মিনিটের জন্য লগইন লক হয়ে যায়।
 * @return bool  লক চালু থাকলে true
 */
function isLoginLocked() {
    if (!empty($_SESSION['lockout_until']) && time() < (int)$_SESSION['lockout_until']) {
        return true;
    }
    if (!empty($_SESSION['lockout_until']) && time() >= (int)$_SESSION['lockout_until']) {
        // লকের সময় শেষ হলে কাউন্টার রিসেট
        $_SESSION['login_attempts'] = 0;
        unset($_SESSION['lockout_until']);
    }
    return false;
}

/**
 * ভুল লগইনের চেষ্টা রেকর্ড করে; ৫ বার হলে ৫ মিনিটের লক চালু করে।
 */
function recordFailedLogin() {
    $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
    if ($_SESSION['login_attempts'] >= 5) {
        $_SESSION['lockout_until'] = time() + (5 * 60); // ৫ মিনিট লক
    }
}

/**
 * লক কতক্ষণ বাকি আছে (সেকেন্ডে)।
 */
function lockoutRemainingSeconds() {
    return max(0, (int)($_SESSION['lockout_until'] ?? 0) - time());
}
