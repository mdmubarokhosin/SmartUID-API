<?php
/**
 * ============================================================
 *  এডমিন প্যানেল (Admin Panel) — সম্পূর্ণ সিস্টেম কন্ট্রোল
 * ------------------------------------------------------------
 *  টেকনোলজি: Tailwind CSS + Bootstrap Icons + Chart.js
 *  পেজসমূহ: ড্যাশবোর্ড | অর্ডার | ক্লায়েন্ট | API কী | প্রাইসিং প্ল্যান | API লগ | সেটিংস
 *
 *  নিরাপত্তা বৈশিষ্ট্য:
 *  - লগইন ছাড়া কোনো পেজ/অ্যাকশন চলবে না
 *  - প্রতিটি ফর্মে CSRF টোকেন
 *  - সব ডেটা-পরিবর্তনকারী কাজ POST পদ্ধতিতে
 *  - ভুল পাসওয়ার্ডে ৫ বারের পর ৫ মিনিট লগইন লক
 *  - নিরাপদ সেশন (HttpOnly কুকি, Session Fixation প্রতিরোধ)
 * ============================================================
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/core/functions.php';
require_once __DIR__ . '/core/auth.php';

$page = $_GET['page'] ?? 'dashboard';

/* ============================================================
 *  লগইন অংশ — লগইন না করা থাকলে শুধু লগইন পেজ দেখাবে
 * ============================================================ */
if (!isAdminLoggedIn()) {

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_login'])) {
        if (isLoginLocked()) {
            $loginError = 'পরপর অনেকবার ভুল চেষ্টার কারণে লগইন সাময়িকভাবে লক আছে। ' . bnNum(ceil(lockoutRemainingSeconds() / 60)) . ' মিনিট পর আবার চেষ্টা করুন।';
        } else {
            $username = trim((string)($_POST['username'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ? LIMIT 1");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                adminLoginSession($admin['id']);
                redirect('admin.php');
            } else {
                recordFailedLogin();
                $left = 5 - (int)($_SESSION['login_attempts'] ?? 0);
                $loginError = 'ভুল ইউজারনেম বা পাসওয়ার্ড।' . ($left > 0 ? ' বাকি চেষ্টা: ' . bnNum(max(0, $left)) : ' লগইন ৫ মিনিটের জন্য লক হয়েছে।');
            }
        }
    }
    ?>
    <!DOCTYPE html>
    <html lang="bn">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>এডমিন লগইন | <?= htmlspecialchars(getSetting('site_name', 'SmartUID API')) ?></title>
        <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='22' fill='%23f97316'/><text x='50' y='68' font-size='52' text-anchor='middle' fill='white' font-family='Arial' font-weight='bold'>A</text></svg>">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Noto+Serif+Bengali:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = { theme: { extend: { fontFamily: {
                serifbn: ['"Noto Serif Bengali"', 'serif'],
                mono: ['"JetBrains Mono"', 'monospace']
            } } } };
        </script>
        <style> body { font-family: 'Noto Serif Bengali', serif; } </style>
    </head>
    <body class="bg-[#09090b] text-zinc-100 min-h-screen flex items-center justify-center px-4 relative overflow-hidden">
        <!-- পেছনের গ্রেডিয়েন্ট সাজসজ্জা -->
        <div class="absolute -top-32 -left-32 w-96 h-96 bg-orange-500/10 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-32 -right-32 w-96 h-96 bg-sky-500/10 rounded-full blur-3xl"></div>

        <div class="w-full max-w-md relative z-10">
            <div class="text-center mb-8">
                <div class="w-20 h-20 mx-auto rounded-2xl bg-gradient-to-br from-orange-500 to-orange-600 flex items-center justify-center text-3xl shadow-lg shadow-orange-500/20">
                    <i class="bi bi-shield-lock-fill"></i>
                </div>
                <h1 class="mt-5 text-2xl font-bold tracking-tight">এডমিন প্যানেল</h1>
                <p class="text-zinc-400 text-sm mt-1"><?= htmlspecialchars(getSetting('site_name', 'SmartUID API')) ?> — সিস্টেম কন্ট্রোল</p>
            </div>

            <?php if (isset($loginError)): ?>
            <div class="mb-4 rounded-xl border border-red-500/30 bg-red-500/10 text-red-300 px-4 py-3 text-sm flex items-center gap-2">
                <i class="bi bi-exclamation-triangle-fill"></i> <?= $loginError ?>
            </div>
            <?php endif; ?>

            <div class="rounded-2xl border border-zinc-800 bg-[#111113] p-6 sm:p-8 shadow-2xl">
                <form method="POST" autocomplete="off">
                    <div class="mb-4">
                        <label class="block text-sm font-semibold text-zinc-300 mb-2">ইউজারনেম</label>
                        <div class="relative">
                            <i class="bi bi-person absolute left-4 top-1/2 -translate-y-1/2 text-zinc-500"></i>
                            <input type="text" name="username" required autofocus
                                   class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 outline-none pl-11 pr-4 py-3 text-sm placeholder-zinc-600 transition"
                                   placeholder="এডমিন ইউজারনেম">
                        </div>
                    </div>
                    <div class="mb-6">
                        <label class="block text-sm font-semibold text-zinc-300 mb-2">পাসওয়ার্ড</label>
                        <div class="relative">
                            <i class="bi bi-key absolute left-4 top-1/2 -translate-y-1/2 text-zinc-500"></i>
                            <input type="password" name="password" required
                                   class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 outline-none pl-11 pr-4 py-3 text-sm placeholder-zinc-600 transition"
                                   placeholder="আপনার পাসওয়ার্ড">
                        </div>
                    </div>
                    <button type="submit" name="admin_login" value="1"
                            class="w-full rounded-xl bg-orange-500 hover:bg-orange-600 active:scale-[.98] transition text-white font-bold py-3.5 flex items-center justify-center gap-2 shadow-lg shadow-orange-500/20">
                        <i class="bi bi-box-arrow-in-right"></i> লগইন করুন
                    </button>
                </form>
            </div>

            <p class="text-center text-zinc-600 text-xs mt-6"><i class="bi bi-lock-fill me-1"></i> নিরাপদ সেশন সুরক্ষিত — অননুমোদিত প্রবেশ রেকর্ড করা হয়</p>
        </div>
    </body>
    </html>
    <?php
    exit;
}

/* ============================================================
 *  লগআউট
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_logout'])) {
    verifyCsrf();
    adminLogoutSession();
    redirect('admin.php?page=login');
}

/* ============================================================
 *  POST অ্যাকশনসমূহ (সবগুলোতে CSRF যাচাই বাধ্যতামূলক)
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    // ---------- API কী তৈরি ----------
    if (isset($_POST['add_user'])) {
        $name   = trim((string)($_POST['u_name'] ?? ''));
        $limit  = max(1, (int)($_POST['u_limit'] ?? 100));
        $expiry = $_POST['u_expiry'] ?? '';
        if ($name === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiry)) {
            redirect('admin.php?page=users&err=' . urlencode('নাম ও সঠিক মেয়াদের তারিখ দিন'));
        }
        $key = generateApiKey();
        $stmt = $pdo->prepare("INSERT INTO users (username, api_key, request_limit, expiry_date, status) VALUES (?, ?, ?, ?, 'active')");
        $stmt->execute([$name, $key, $limit, $expiry]);
        redirect('admin.php?page=users&msg=' . urlencode('নতুন API কী তৈরি হয়েছে'));
    }

    // ---------- API কী এডিট ----------
    if (isset($_POST['edit_user'])) {
        $id     = (int)($_POST['e_u_id'] ?? 0);
        $name   = trim((string)($_POST['e_u_name'] ?? ''));
        $limit  = max(1, (int)($_POST['e_u_limit'] ?? 100));
        $expiry = $_POST['e_u_expiry'] ?? '';
        $status = ($_POST['e_u_status'] ?? 'active') === 'blocked' ? 'blocked' : 'active';
        if ($id <= 0 || $name === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiry)) {
            redirect('admin.php?page=users&err=' . urlencode('সঠিক তথ্য দিন'));
        }
        $stmt = $pdo->prepare("UPDATE users SET username = ?, request_limit = ?, expiry_date = ?, status = ? WHERE id = ?");
        $stmt->execute([$name, $limit, $expiry, $status, $id]);
        redirect('admin.php?page=users&msg=' . urlencode('API কী আপডেট হয়েছে'));
    }

    // ---------- API কী ডিলিট ----------
    if (isset($_POST['delete_user'])) {
        $id = (int)($_POST['d_u_id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]); // api_logs FK CASCADE দিয়ে মুছে যাবে
        }
        redirect('admin.php?page=users&msg=' . urlencode('API কী ও তার লগ ডিলিট হয়েছে'));
    }

    // ---------- API কী স্ট্যাটাস টগল (ব্লক/আনব্লক) ----------
    if (isset($_POST['toggle_user'])) {
        $id = (int)($_POST['t_u_id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare("UPDATE users SET status = IF(status='active', 'blocked', 'active') WHERE id = ?")->execute([$id]);
        }
        redirect('admin.php?page=users&msg=' . urlencode('কী-এর স্ট্যাটাস পরিবর্তন হয়েছে'));
    }

    // ---------- API কী রিজেনারেট (নতুন কী) ----------
    if (isset($_POST['regen_key'])) {
        $id = (int)($_POST['r_u_id'] ?? 0);
        if ($id > 0) {
            $newKey = generateApiKey();
            $pdo->prepare("UPDATE users SET api_key = ? WHERE id = ?")->execute([$newKey, $id]);
        }
        redirect('admin.php?page=users&msg=' . urlencode('নতুন API কী তৈরি করা হয়েছে (পুরনো কী এখন কাজ করবে না)'));
    }

    // ---------- প্ল্যান তৈরি ----------
    if (isset($_POST['add_plan'])) {
        $name = trim((string)($_POST['p_name'] ?? ''));
        $price = max(0, (float)($_POST['p_price'] ?? 0));
        $limit = max(1, (int)($_POST['p_limit'] ?? 100));
        $days  = max(1, (int)($_POST['p_days'] ?? 30));
        $desc  = trim((string)($_POST['p_desc'] ?? ''));
        if ($name === '') redirect('admin.php?page=plans&err=' . urlencode('প্ল্যানের নাম দিন'));
        $stmt = $pdo->prepare("INSERT INTO plans (name, price, request_limit, duration_days, description) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $price, $limit, $days, $desc]);
        redirect('admin.php?page=plans&msg=' . urlencode('প্ল্যান তৈরি হয়েছে'));
    }

    // ---------- প্ল্যান এডিট ----------
    if (isset($_POST['edit_plan'])) {
        $id = (int)($_POST['e_p_id'] ?? 0);
        $name = trim((string)($_POST['e_p_name'] ?? ''));
        $price = max(0, (float)($_POST['e_p_price'] ?? 0));
        $limit = max(1, (int)($_POST['e_p_limit'] ?? 100));
        $days  = max(1, (int)($_POST['e_p_days'] ?? 30));
        $desc  = trim((string)($_POST['e_p_desc'] ?? ''));
        if ($id > 0 && $name !== '') {
            $stmt = $pdo->prepare("UPDATE plans SET name = ?, price = ?, request_limit = ?, duration_days = ?, description = ? WHERE id = ?");
            $stmt->execute([$name, $price, $limit, $days, $desc, $id]);
        }
        redirect('admin.php?page=plans&msg=' . urlencode('প্ল্যান আপডেট হয়েছে'));
    }

    // ---------- প্ল্যান ডিলিট ----------
    if (isset($_POST['delete_plan'])) {
        $id = (int)($_POST['d_p_id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare("DELETE FROM plans WHERE id = ?")->execute([$id]);
        }
        redirect('admin.php?page=plans&msg=' . urlencode('প্ল্যান ডিলিট হয়েছে'));
    }

    // ---------- লগ পরিষ্কার ----------
    if (isset($_POST['clear_logs'])) {
        $pdo->exec("DELETE FROM api_logs");
        redirect('admin.php?page=' . ($page === 'logs' ? 'logs' : 'settings') . '&msg=' . urlencode('সব API লগ পরিষ্কার করা হয়েছে'));
    }

    // ---------- এডমিন অ্যাকাউন্ট আপডেট (ইউজারনেম/পাসওয়ার্ড পরিবর্তন) ----------
    if (isset($_POST['save_admin_account'])) {
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ? LIMIT 1");
        $stmt->execute([(int)$_SESSION['admin_id']]);
        $me = $stmt->fetch();

        $username = trim((string)($_POST['username'] ?? ''));
        $current  = (string)($_POST['current_password'] ?? '');
        $new      = (string)($_POST['new_password'] ?? '');
        $confirm  = (string)($_POST['confirm_password'] ?? '');

        if (!$me || !password_verify($current, $me['password'])) {
            redirect('admin.php?page=settings&err=' . urlencode('বর্তমান পাসওয়ার্ড সঠিক নয়'));
        }
        if ($username === '' || !preg_match('/^[A-Za-z0-9_.]{3,50}$/', $username)) {
            redirect('admin.php?page=settings&err=' . urlencode('ইউজারনেম ৩-৫০ অক্ষরের হতে হবে (শুধু ইংরেজি অক্ষর, সংখ্যা, ডট, আন্ডারস্কোর)'));
        }
        $chk = $pdo->prepare("SELECT id FROM admins WHERE username = ? AND id != ?");
        $chk->execute([$username, $me['id']]);
        if ($chk->fetch()) {
            redirect('admin.php?page=settings&err=' . urlencode('এই ইউজারনেম ইতিমধ্যে ব্যবহৃত হচ্ছে'));
        }
        if ($new !== '') {
            if (strlen($new) < 8) {
                redirect('admin.php?page=settings&err=' . urlencode('নতুন পাসওয়ার্ড কমপক্ষে ৮ অক্ষরের হতে হবে'));
            }
            if ($new !== $confirm) {
                redirect('admin.php?page=settings&err=' . urlencode('নতুন পাসওয়ার্ড দুটি পরস্পর মিলছে না'));
            }
            $pdo->prepare("UPDATE admins SET username = ?, password = ? WHERE id = ?")
                ->execute([$username, password_hash($new, PASSWORD_BCRYPT), $me['id']]);
        } else {
            $pdo->prepare("UPDATE admins SET username = ? WHERE id = ?")->execute([$username, $me['id']]);
        }
        redirect('admin.php?page=settings&msg=' . urlencode('এডমিন অ্যাকাউন্ট সফলভাবে আপডেট হয়েছে'));
    }

    // ---------- সাইট সেটিংস সেভ ----------
    if (isset($_POST['save_site_settings'])) {
        $siteName = trim((string)($_POST['site_name'] ?? ''));
        $currency = trim((string)($_POST['currency_symbol'] ?? '৳'));
        $contact  = trim((string)($_POST['contact_url'] ?? ''));
        $notice   = trim((string)($_POST['notice_text'] ?? ''));
        $devCredit = trim((string)($_POST['developer_credit'] ?? ''));
        if ($siteName === '') redirect('admin.php?page=settings&err=' . urlencode('সাইটের নাম দিন'));
        saveSetting('site_name', $siteName);
        saveSetting('currency_symbol', $currency !== '' ? $currency : '৳');
        saveSetting('contact_url', $contact);
        saveSetting('notice_text', $notice);
        saveSetting('developer_credit', $devCredit !== '' ? $devCredit : $siteName);
        redirect('admin.php?page=settings&msg=' . urlencode('সাইট সেটিংস সেভ হয়েছে'));
    }

    // ---------- পেমেন্ট সেটিংস সেভ (ক্লায়েন্ট চেকআউট পেজে দেখাবে) ----------
    if (isset($_POST['save_payment_settings'])) {
        for ($i = 1; $i <= 3; $i++) {
            $mName   = trim((string)($_POST["payment_method_{$i}_name"] ?? ''));
            $mNumber = trim((string)($_POST["payment_method_{$i}_number"] ?? ''));
            saveSetting("payment_method_{$i}_name", $mName);
            saveSetting("payment_method_{$i}_number", $mNumber);
        }
        saveSetting('payment_instructions', trim((string)($_POST['payment_instructions'] ?? '')));
        redirect('admin.php?page=settings&msg=' . urlencode('পেমেন্ট সেটিংস সেভ হয়েছে — চেকআউট পেজে সাথে সাথে দেখা যাবে'));
    }

    // ---------- অর্ডার অনুমোদন (API কী তৈরি হয় এখান থেকেই) ----------
    if (isset($_POST['approve_order'])) {
        $id = (int)($_POST['o_id'] ?? 0);
        $stmt = $pdo->prepare("SELECT o.*, c.name AS client_name, c.id AS cid FROM orders o JOIN clients c ON c.id = o.client_id WHERE o.id = ? LIMIT 1");
        $stmt->execute([$id]);
        $order = $stmt->fetch();

        if (!$order) {
            redirect('admin.php?page=orders&err=' . urlencode('অর্ডার পাওয়া যায়নি'));
        }
        if ($order['status'] !== 'pending') {
            redirect('admin.php?page=orders&err=' . urlencode('এই অর্ডার আগেই প্রসেস করা হয়েছে'));
        }

        // প্ল্যানের তথ্য নিয়ে নতুন API কী তৈরি
        $pStmt = $pdo->prepare("SELECT * FROM plans WHERE id = ? LIMIT 1");
        $pStmt->execute([(int)$order['plan_id']]);
        $plan = $pStmt->fetch();
        $planLimit = $plan ? (int)$plan['request_limit'] : 100;
        $planDays  = $plan ? (int)$plan['duration_days'] : 30;

        $newKey = generateApiKey();
        $expiry = date('Y-m-d', strtotime('+' . $planDays . ' days'));
        $ins = $pdo->prepare("INSERT INTO users (client_id, username, api_key, request_limit, expiry_date, status) VALUES (?, ?, ?, ?, ?, 'active')");
        $ins->execute([(int)$order['client_id'], $order['client_name'], $newKey, $planLimit, $expiry]);

        $pdo->prepare("UPDATE orders SET status = 'approved', admin_note = NULL, processed_at = NOW() WHERE id = ?")->execute([$id]);
        redirect('admin.php?page=orders&msg=' . urlencode('অর্ডার অনুমোদিত — নতুন API কী তৈরি হয়েছে (' . $newKey . ')'));
    }

    // ---------- অর্ডার বাতিল ----------
    if (isset($_POST['reject_order'])) {
        $id   = (int)($_POST['o_id'] ?? 0);
        $note = trim((string)($_POST['r_note'] ?? ''));
        $stmt = $pdo->prepare("SELECT id, status FROM orders WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $order = $stmt->fetch();
        if (!$order) {
            redirect('admin.php?page=orders&err=' . urlencode('অর্ডার পাওয়া যায়নি'));
        }
        if ($order['status'] !== 'pending') {
            redirect('admin.php?page=orders&err=' . urlencode('এই অর্ডার আগেই প্রসেস করা হয়েছে'));
        }
        $pdo->prepare("UPDATE orders SET status = 'rejected', admin_note = ?, processed_at = NOW() WHERE id = ?")
            ->execute([$note !== '' ? $note : null, $id]);
        redirect('admin.php?page=orders&msg=' . urlencode('অর্ডার বাতিল করা হয়েছে'));
    }

    // ---------- ক্লায়েন্ট স্ট্যাটাস টগল (ব্লক/আনব্লক) ----------
    if (isset($_POST['toggle_client'])) {
        $id = (int)($_POST['tc_id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare("UPDATE clients SET status = IF(status='active', 'blocked', 'active') WHERE id = ?")->execute([$id]);
        }
        redirect('admin.php?page=clients&msg=' . urlencode('ক্লায়েন্টের স্ট্যাটাস পরিবর্তন হয়েছে'));
    }

    // ---------- ক্লায়েন্ট পাসওয়ার্ড রিসেট ----------
    if (isset($_POST['reset_client_password'])) {
        $id  = (int)($_POST['rp_id'] ?? 0);
        $new = (string)($_POST['rp_new'] ?? '');
        if ($id <= 0 || strlen($new) < 6) {
            redirect('admin.php?page=clients&err=' . urlencode('নতুন পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের দিন'));
        }
        $pdo->prepare("UPDATE clients SET password_hash = ? WHERE id = ?")
            ->execute([password_hash($new, PASSWORD_DEFAULT), $id]);
        redirect('admin.php?page=clients&msg=' . urlencode('ক্লায়েন্টের পাসওয়ার্ড রিসেট হয়েছে'));
    }

    // ---------- ক্লায়েন্ট ডিলিট (তার অর্ডার ও কী সহ) ----------
    if (isset($_POST['delete_client'])) {
        $id = (int)($_POST['dc_id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare("DELETE FROM clients WHERE id = ?")->execute([$id]);
        }
        redirect('admin.php?page=clients&msg=' . urlencode('ক্লায়েন্ট, তার অর্ডার ও API কী ডিলিট হয়েছে'));
    }

    // ---------- API সিস্টেম সেটিংস সেভ ----------
    if (isset($_POST['save_api_settings'])) {
        $source = trim((string)($_POST['api_source_url'] ?? ''));
        $timeout = (int)($_POST['api_timeout'] ?? 15);
        if ($source === '' || !filter_var($source, FILTER_VALIDATE_URL)) {
            redirect('admin.php?page=settings&err=' . urlencode('সোর্স API-এর সঠিক URL দিন (http/https সহ)'));
        }
        if ($timeout < 3 || $timeout > 60) {
            redirect('admin.php?page=settings&err=' . urlencode('টাইমআউট ৩-৬০ সেকেন্ডের মধ্যে দিন'));
        }
        saveSetting('api_source_url', $source);
        saveSetting('api_timeout', (string)$timeout);
        saveSetting('ssl_verify', isset($_POST['ssl_verify']) ? '1' : '0');
        saveSetting('maintenance_mode', isset($_POST['maintenance_mode']) ? '1' : '0');
        saveSetting('maintenance_message', trim((string)($_POST['maintenance_message'] ?? '')));
        redirect('admin.php?page=settings&msg=' . urlencode('API সিস্টেম সেটিংস সেভ হয়েছে'));
    }

    // অজানা POST হলে ড্যাশবোর্ডে ফিরে যাওয়া
    redirect('admin.php');
}

/* ============================================================
 *  ডেটা ফেচিং (পেজ অনুযায়ী)
 * ============================================================ */
$validPages = ['dashboard', 'users', 'plans', 'logs', 'settings', 'orders', 'clients'];
if (!in_array($page, $validPages, true)) $page = 'dashboard';

$adminStmt = $pdo->prepare("SELECT username FROM admins WHERE id = ? LIMIT 1");
$adminStmt->execute([(int)$_SESSION['admin_id']]);
$adminUsername = (string)($adminStmt->fetchColumn() ?: 'admin');

$settings = getSettings();

// সব পেজে ব্যবহারযোগ্য স্ট্যাটাস লেবেল
$apiStatusLabels = [
    'success'       => ['সফল', 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30'],
    'invalid_key'   => ['অবৈধ কী', 'bg-red-500/10 text-red-400 border-red-500/30'],
    'blocked'       => ['ব্লকড', 'bg-red-500/10 text-red-400 border-red-500/30'],
    'expired'       => ['মেয়াদ শেষ', 'bg-amber-500/10 text-amber-400 border-amber-500/30'],
    'limit_reached' => ['লিমিট শেষ', 'bg-amber-500/10 text-amber-400 border-amber-500/30'],
    'source_error'  => ['সোর্স এরর', 'bg-red-500/10 text-red-400 border-red-500/30'],
    'maintenance'   => ['রক্ষণাবেক্ষণ', 'bg-zinc-500/10 text-zinc-400 border-zinc-500/30'],
];

if ($page === 'dashboard') {
    $stats = [
        'total_users'    => (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
        'active_users'   => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status='active' AND expiry_date >= CURDATE()")->fetchColumn(),
        'blocked_users'  => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status='blocked'")->fetchColumn(),
        'expired_users'  => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status='active' AND expiry_date < CURDATE()")->fetchColumn(),
        'total_requests' => (int)$pdo->query("SELECT COALESCE(SUM(used_requests),0) FROM users")->fetchColumn(),
        'today_requests' => (int)$pdo->query("SELECT COUNT(*) FROM api_logs WHERE DATE(created_at) = CURDATE()")->fetchColumn(),
        'total_logs'     => (int)$pdo->query("SELECT COUNT(*) FROM api_logs")->fetchColumn(),
        'total_plans'    => (int)$pdo->query("SELECT COUNT(*) FROM plans")->fetchColumn(),
        'total_clients'  => (int)$pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn(),
        'pending_orders' => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn(),
        'orders_today'   => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn(),
    ];

    // সাম্প্রতিক অর্ডার (ড্যাশবোর্ড কার্ডে)
    $recentOrders = $pdo->query("SELECT o.*, c.name AS client_name FROM orders o JOIN clients c ON c.id = o.client_id ORDER BY o.id DESC LIMIT 5")->fetchAll();

    // শেষ ১৪ দিনের রিকোয়েস্ট চার্টের ডেটা
    $chartRows = $pdo->query("SELECT DATE(created_at) AS d, COUNT(*) AS c
                              FROM api_logs
                              WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
                              GROUP BY DATE(created_at)")->fetchAll(PDO::FETCH_KEY_PAIR);
    $chartLabels = []; $chartData = [];
    for ($i = 13; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-$i days"));
        $chartLabels[] = bnNum(date('j M', strtotime($d)));
        $chartData[] = (int)($chartRows[$d] ?? 0);
    }

    // কী স্ট্যাটাস বিতরণ (ডোনাট চার্ট)
    $doughnut = [$stats['active_users'], $stats['blocked_users'], $stats['expired_users']];

    // সর্বোচ্চ ব্যবহারকারী
    $topUsers = $pdo->query("SELECT u.username, COUNT(l.id) AS c
                             FROM api_logs l JOIN users u ON u.id = l.user_id
                             GROUP BY l.user_id, u.username
                             ORDER BY c DESC LIMIT 5")->fetchAll();

    // সাম্প্রতিক লগ
    $recentLogs = $pdo->query("SELECT l.*, u.username FROM api_logs l
                               LEFT JOIN users u ON u.id = l.user_id
                               ORDER BY l.id DESC LIMIT 8")->fetchAll();
}

if ($page === 'users') {
    $search   = trim((string)($_GET['q'] ?? ''));
    $fStatus  = $_GET['status'] ?? '';
    if (!in_array($fStatus, ['active', 'blocked'], true)) $fStatus = '';
    $per = in_array((int)($_GET['per'] ?? 10), [10, 25, 50], true) ? (int)($_GET['per'] ?? 10) : 10;
    $cur = max(1, (int)($_GET['p'] ?? 1));

    $where = []; $params = [];
    if ($search !== '') {
        $where[] = "(username LIKE ? OR api_key LIKE ?)";
        $params[] = "%$search%"; $params[] = "%$search%";
    }
    if ($fStatus !== '') { $where[] = "status = ?"; $params[] = $fStatus; }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $cnt = $pdo->prepare("SELECT COUNT(*) FROM users $whereSql");
    $cnt->execute($params);
    $totalUsers = (int)$cnt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalUsers / $per));
    if ($cur > $totalPages) $cur = $totalPages;

    $stmt = $pdo->prepare("SELECT * FROM users $whereSql ORDER BY id DESC LIMIT $per OFFSET " . (($cur - 1) * $per));
    $stmt->execute($params);
    $users = $stmt->fetchAll();

    $plans = $pdo->query("SELECT * FROM plans ORDER BY price ASC")->fetchAll();
}

if ($page === 'plans') {
    $plans = $pdo->query("SELECT * FROM plans ORDER BY price ASC")->fetchAll();
}

if ($page === 'orders') {
    $fStatus = trim((string)($_GET['status'] ?? ''));
    if (!in_array($fStatus, ['pending', 'approved', 'rejected'], true)) $fStatus = '';
    $per = in_array((int)($_GET['per'] ?? 15), [15, 30, 60], true) ? (int)($_GET['per'] ?? 15) : 15;
    $cur = max(1, (int)($_GET['p'] ?? 1));

    $where = []; $params = [];
    if ($fStatus !== '') { $where[] = "o.status = ?"; $params[] = $fStatus; }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $cnt = $pdo->prepare("SELECT COUNT(*) FROM orders o $whereSql");
    $cnt->execute($params);
    $totalOrders = (int)$cnt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalOrders / $per));
    if ($cur > $totalPages) $cur = $totalPages;

    $stmt = $pdo->prepare("SELECT o.*, c.name AS client_name, c.email AS client_email
                           FROM orders o JOIN clients c ON c.id = o.client_id
                           $whereSql ORDER BY (o.status = 'pending') DESC, o.id DESC
                           LIMIT $per OFFSET " . (($cur - 1) * $per));
    $stmt->execute($params);
    $orders = $stmt->fetchAll();

    $orderCounts = $pdo->query("SELECT status, COUNT(*) c FROM orders GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
    $currencyO = getSetting('currency_symbol', '৳');
}

if ($page === 'clients') {
    $search = trim((string)($_GET['q'] ?? ''));
    $per = in_array((int)($_GET['per'] ?? 10), [10, 25, 50], true) ? (int)($_GET['per'] ?? 10) : 10;
    $cur = max(1, (int)($_GET['p'] ?? 1));

    $where = []; $params = [];
    if ($search !== '') {
        $where[] = "(name LIKE ? OR email LIKE ? OR phone LIKE ?)";
        $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $cnt = $pdo->prepare("SELECT COUNT(*) FROM clients $whereSql");
    $cnt->execute($params);
    $totalClients = (int)$cnt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalClients / $per));
    if ($cur > $totalPages) $cur = $totalPages;

    $stmt = $pdo->prepare("SELECT c.*,
                           (SELECT COUNT(*) FROM users u WHERE u.client_id = c.id) AS key_count,
                           (SELECT COUNT(*) FROM orders o WHERE o.client_id = c.id AND o.status = 'pending') AS pending_orders
                           FROM clients c $whereSql
                           ORDER BY c.id DESC LIMIT $per OFFSET " . (($cur - 1) * $per));
    $stmt->execute($params);
    $clients = $stmt->fetchAll();
}

if ($page === 'logs') {
    $search  = trim((string)($_GET['q'] ?? ''));
    $fStatus = trim((string)($_GET['log_status'] ?? ''));
    $per = in_array((int)($_GET['per'] ?? 15), [15, 30, 60], true) ? (int)($_GET['per'] ?? 15) : 15;
    $cur = max(1, (int)($_GET['p'] ?? 1));

    $where = []; $params = [];
    if ($search !== '') {
        $where[] = "(l.uid LIKE ? OR l.ip_address LIKE ? OR u.username LIKE ?)";
        $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
    }
    if ($fStatus !== '') { $where[] = "l.response_status = ?"; $params[] = $fStatus; }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $cnt = $pdo->prepare("SELECT COUNT(*) FROM api_logs l LEFT JOIN users u ON u.id = l.user_id $whereSql");
    $cnt->execute($params);
    $totalLogs = (int)$cnt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalLogs / $per));
    if ($cur > $totalPages) $cur = $totalPages;

    $stmt = $pdo->prepare("SELECT l.*, u.username FROM api_logs l
                           LEFT JOIN users u ON u.id = l.user_id
                           $whereSql ORDER BY l.id DESC LIMIT $per OFFSET " . (($cur - 1) * $per));
    $stmt->execute($params);
    $logs = $stmt->fetchAll();

    $logStatusCounts = $pdo->query("SELECT response_status, COUNT(*) c FROM api_logs GROUP BY response_status")->fetchAll(PDO::FETCH_KEY_PAIR);
}

?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>এডমিন প্যানেল | <?= htmlspecialchars($settings['site_name']) ?></title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='22' fill='%23f97316'/><text x='50' y='68' font-size='52' text-anchor='middle' fill='white' font-family='Arial' font-weight='bold'>A</text></svg>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif+Bengali:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: { fontFamily: {
            serifbn: ['"Noto Serif Bengali"', 'serif'],
            mono: ['"JetBrains Mono"', 'monospace']
        } } } };
    </script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <style>
        body { font-family: 'Noto Serif Bengali', serif; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #09090b; }
        ::-webkit-scrollbar-thumb { background: #3f3f46; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #52525b; }
        input[type=date]::-webkit-calendar-picker-indicator { filter: invert(0.7); }
    </style>
</head>
<body class="bg-[#09090b] text-zinc-100 min-h-screen">

<!-- মোবাইল সাইডবার ওভারলে -->
<div id="sidebarOverlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/60 z-30 hidden lg:hidden"></div>

<!-- সাইডবার -->
<aside id="sidebar" class="fixed inset-y-0 left-0 z-40 w-72 bg-[#0e0e10] border-r border-zinc-800 flex flex-col -translate-x-full lg:translate-x-0 transition-transform duration-300">
    <div class="h-16 flex items-center gap-3 px-5 border-b border-zinc-800">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-orange-500 to-orange-600 flex items-center justify-center text-lg shadow-lg shadow-orange-500/20">
            <i class="bi bi-hdd-stack-fill"></i>
        </div>
        <div>
            <div class="font-bold leading-tight"><?= htmlspecialchars($settings['site_name']) ?></div>
            <div class="text-[11px] text-zinc-500">এডমিন কন্ট্রোল প্যানেল</div>
        </div>
    </div>

    <nav class="flex-1 overflow-y-auto py-4">
        <div class="px-5 pb-2 text-[11px] font-bold uppercase tracking-wider text-zinc-600">প্রধান</div>
        <a href="admin.php?page=dashboard" class="flex items-center gap-3 px-5 py-2.5 text-sm font-medium border-l-2 transition <?= $page === 'dashboard' ? 'border-orange-500 text-orange-400 bg-orange-500/5' : 'border-transparent text-zinc-400 hover:text-zinc-100 hover:bg-zinc-800/50' ?>">
            <i class="bi bi-speedometer2 text-base"></i> ড্যাশবোর্ড
        </a>

        <div class="px-5 pt-5 pb-2 text-[11px] font-bold uppercase tracking-wider text-zinc-600">ব্যবস্থাপনা</div>
        <a href="admin.php?page=orders" class="flex items-center gap-3 px-5 py-2.5 text-sm font-medium border-l-2 transition <?= $page === 'orders' ? 'border-orange-500 text-orange-400 bg-orange-500/5' : 'border-transparent text-zinc-400 hover:text-zinc-100 hover:bg-zinc-800/50' ?>">
            <i class="bi bi-receipt text-base"></i> অর্ডার / পেমেন্ট
            <?php $pendingOrdersCount = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn(); if ($pendingOrdersCount > 0): ?>
            <span class="ml-auto text-[11px] px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-400 border border-amber-500/30 font-bold"><?= bnNum($pendingOrdersCount) ?> অপেক্ষমাণ</span>
            <?php endif; ?>
        </a>
        <a href="admin.php?page=clients" class="flex items-center gap-3 px-5 py-2.5 text-sm font-medium border-l-2 transition <?= $page === 'clients' ? 'border-orange-500 text-orange-400 bg-orange-500/5' : 'border-transparent text-zinc-400 hover:text-zinc-100 hover:bg-zinc-800/50' ?>">
            <i class="bi bi-people-fill text-base"></i> ক্লায়েন্ট
            <span class="ml-auto text-[11px] px-2 py-0.5 rounded-full bg-zinc-800 text-zinc-400"><?= bnNum($pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn()) ?></span>
        </a>
        <a href="admin.php?page=users" class="flex items-center gap-3 px-5 py-2.5 text-sm font-medium border-l-2 transition <?= $page === 'users' ? 'border-orange-500 text-orange-400 bg-orange-500/5' : 'border-transparent text-zinc-400 hover:text-zinc-100 hover:bg-zinc-800/50' ?>">
            <i class="bi bi-key-fill text-base"></i> API কী
            <span class="ml-auto text-[11px] px-2 py-0.5 rounded-full bg-zinc-800 text-zinc-400"><?= bnNum($pdo->query("SELECT COUNT(*) FROM users")->fetchColumn()) ?></span>
        </a>
        <a href="admin.php?page=plans" class="flex items-center gap-3 px-5 py-2.5 text-sm font-medium border-l-2 transition <?= $page === 'plans' ? 'border-orange-500 text-orange-400 bg-orange-500/5' : 'border-transparent text-zinc-400 hover:text-zinc-100 hover:bg-zinc-800/50' ?>">
            <i class="bi bi-tags-fill text-base"></i> প্রাইসিং প্ল্যান
        </a>
        <a href="admin.php?page=logs" class="flex items-center gap-3 px-5 py-2.5 text-sm font-medium border-l-2 transition <?= $page === 'logs' ? 'border-orange-500 text-orange-400 bg-orange-500/5' : 'border-transparent text-zinc-400 hover:text-zinc-100 hover:bg-zinc-800/50' ?>">
            <i class="bi bi-activity text-base"></i> API লগ
        </a>

        <div class="px-5 pt-5 pb-2 text-[11px] font-bold uppercase tracking-wider text-zinc-600">সিস্টেম</div>
        <a href="admin.php?page=settings" class="flex items-center gap-3 px-5 py-2.5 text-sm font-medium border-l-2 transition <?= $page === 'settings' ? 'border-orange-500 text-orange-400 bg-orange-500/5' : 'border-transparent text-zinc-400 hover:text-zinc-100 hover:bg-zinc-800/50' ?>">
            <i class="bi bi-gear-fill text-base"></i> সেটিংস
        </a>
        <a href="index.php" target="_blank" class="flex items-center gap-3 px-5 py-2.5 text-sm font-medium border-l-2 border-transparent text-zinc-400 hover:text-zinc-100 hover:bg-zinc-800/50 transition">
            <i class="bi bi-box-arrow-up-right text-base"></i> সাইট দেখুন
        </a>
    </nav>

    <div class="border-t border-zinc-800 p-4">
        <div class="flex items-center gap-3 mb-3">
            <div class="w-9 h-9 rounded-full bg-orange-500/15 border border-orange-500/30 flex items-center justify-center text-orange-400 font-bold text-sm">
                <?= strtoupper(mb_substr(e($adminUsername), 0, 2)) ?>
            </div>
            <div class="min-w-0">
                <div class="text-sm font-semibold truncate"><?= htmlspecialchars($adminUsername) ?></div>
                <div class="text-[11px] text-zinc-500">এডমিন</div>
            </div>
        </div>
        <form method="POST">
            <?= csrfField() ?>
            <button type="submit" name="admin_logout" value="1"
                    class="w-full flex items-center justify-center gap-2 rounded-xl border border-red-500/30 bg-red-500/10 hover:bg-red-500/20 text-red-400 text-sm font-semibold py-2.5 transition">
                <i class="bi bi-box-arrow-right"></i> লগআউট
            </button>
        </form>
    </div>
</aside>

<!-- মূল কনটেন্ট -->
<div class="lg:ml-72">
    <!-- টপবার -->
    <header class="sticky top-0 z-20 h-16 bg-[#09090b]/90 backdrop-blur border-b border-zinc-800 flex items-center px-4 sm:px-6 gap-4">
        <button onclick="toggleSidebar()" class="lg:hidden text-zinc-400 hover:text-white text-xl" aria-label="মেনু">
            <i class="bi bi-list"></i>
        </button>
        <h2 class="font-bold text-lg tracking-tight">
            <?php
            $pageTitles = ['dashboard' => 'ড্যাশবোর্ড', 'orders' => 'অর্ডার / পেমেন্ট ব্যবস্থাপনা', 'clients' => 'ক্লায়েন্ট ব্যবস্থাপনা', 'users' => 'API কী ব্যবস্থাপনা', 'plans' => 'প্রাইসিং প্ল্যান', 'logs' => 'API লগ', 'settings' => 'সিস্টেম সেটিংস'];
            echo $pageTitles[$page];
            ?>
        </h2>
        <div class="ml-auto flex items-center gap-3">
            <?php if (getSetting('maintenance_mode', '0') === '1'): ?>
            <span class="hidden sm:inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-1 rounded-full bg-amber-500/10 text-amber-400 border border-amber-500/30">
                <i class="bi bi-wrench-adjustable"></i> রক্ষণাবেক্ষণ মোড চালু
            </span>
            <?php endif; ?>
            <span class="hidden sm:flex items-center gap-1.5 text-[11px] text-zinc-500">
                <i class="bi bi-circle-fill text-[6px] text-emerald-400"></i> সিস্টেম চালু আছে
            </span>
        </div>
    </header>

    <main class="p-4 sm:p-6 pb-16">
        <!-- সফল/ব্যর্থ বার্তা (টোস্ট) -->
        <?php if (isset($_GET['msg']) || isset($_GET['err'])): ?>
        <div id="toast" class="fixed top-20 right-4 z-[60] max-w-sm rounded-xl border px-4 py-3 text-sm flex items-start gap-2 shadow-2xl <?= isset($_GET['err']) ? 'border-red-500/40 bg-red-950/90 text-red-200' : 'border-emerald-500/40 bg-emerald-950/90 text-emerald-200' ?>">
            <i class="bi <?= isset($_GET['err']) ? 'bi-exclamation-triangle-fill' : 'bi-check-circle-fill' ?> mt-0.5"></i>
            <span><?= isset($_GET['err']) ? e($_GET['err']) : e($_GET['msg']) ?></span>
            <button onclick="document.getElementById('toast').remove()" class="ml-1 opacity-60 hover:opacity-100"><i class="bi bi-x-lg text-xs"></i></button>
        </div>
        <?php endif; ?>

        <?php if ($page === 'dashboard'): ?>

        <!-- ==================== ড্যাশবোর্ড ==================== -->
        <div class="grid grid-cols-2 xl:grid-cols-3 gap-3 sm:gap-4 mb-6">
            <div class="rounded-2xl border border-zinc-800 bg-[#111113] p-4 sm:p-5">
                <div class="flex items-center justify-between">
                    <span class="text-zinc-400 text-xs sm:text-sm font-medium">মোট API কী</span>
                    <i class="bi bi-key-fill text-orange-400"></i>
                </div>
                <div class="text-2xl sm:text-3xl font-extrabold mt-2"><?= bnNum(number_format($stats['total_users'])) ?></div>
                <div class="text-[11px] sm:text-xs text-zinc-500 mt-1">সক্রিয়: <?= bnNum($stats['active_users']) ?> | ব্লকড: <?= bnNum($stats['blocked_users']) ?></div>
            </div>
            <div class="rounded-2xl border border-zinc-800 bg-[#111113] p-4 sm:p-5">
                <div class="flex items-center justify-between">
                    <span class="text-zinc-400 text-xs sm:text-sm font-medium">আজকের রিকোয়েস্ট</span>
                    <i class="bi bi-lightning-charge-fill text-sky-400"></i>
                </div>
                <div class="text-2xl sm:text-3xl font-extrabold mt-2"><?= bnNum(number_format($stats['today_requests'])) ?></div>
                <div class="text-[11px] sm:text-xs text-zinc-500 mt-1">মোট লগ: <?= bnNum(number_format($stats['total_logs'])) ?></div>
            </div>
            <div class="rounded-2xl border border-zinc-800 bg-[#111113] p-4 sm:p-5">
                <div class="flex items-center justify-between">
                    <span class="text-zinc-400 text-xs sm:text-sm font-medium">অপেক্ষমাণ অর্ডার</span>
                    <i class="bi bi-receipt text-amber-400"></i>
                </div>
                <div class="text-2xl sm:text-3xl font-extrabold mt-2 <?= $stats['pending_orders'] > 0 ? 'text-amber-400' : '' ?>"><?= bnNum($stats['pending_orders']) ?></div>
                <div class="text-[11px] sm:text-xs text-zinc-500 mt-1">
                    <?php if ($stats['pending_orders'] > 0): ?><a href="admin.php?page=orders" class="text-amber-400 font-semibold hover:text-amber-300">অনুমোদন দিন →</a><?php else: ?>আজ নতুন অর্ডার: <?= bnNum($stats['orders_today']) ?><?php endif; ?>
                </div>
            </div>
            <div class="rounded-2xl border border-zinc-800 bg-[#111113] p-4 sm:p-5">
                <div class="flex items-center justify-between">
                    <span class="text-zinc-400 text-xs sm:text-sm font-medium">নিবন্ধিত ক্লায়েন্ট</span>
                    <i class="bi bi-people-fill text-violet-400"></i>
                </div>
                <div class="text-2xl sm:text-3xl font-extrabold mt-2"><?= bnNum(number_format($stats['total_clients'])) ?></div>
                <div class="text-[11px] sm:text-xs text-zinc-500 mt-1"><a href="admin.php?page=clients" class="hover:text-zinc-300">ক্লায়েন্ট ব্যবস্থাপনা →</a></div>
            </div>
            <div class="rounded-2xl border border-zinc-800 bg-[#111113] p-4 sm:p-5">
                <div class="flex items-center justify-between">
                    <span class="text-zinc-400 text-xs sm:text-sm font-medium">মোট ব্যবহৃত রিকোয়েস্ট</span>
                    <i class="bi bi-arrow-repeat text-emerald-400"></i>
                </div>
                <div class="text-2xl sm:text-3xl font-extrabold mt-2"><?= bnNum(number_format($stats['total_requests'])) ?></div>
                <div class="text-[11px] sm:text-xs text-zinc-500 mt-1">সব কী মিলিয়ে</div>
            </div>
            <div class="rounded-2xl border border-zinc-800 bg-[#111113] p-4 sm:p-5">
                <div class="flex items-center justify-between">
                    <span class="text-zinc-400 text-xs sm:text-sm font-medium">মেয়াদ শেষ / প্ল্যান</span>
                    <i class="bi bi-hourglass-split text-amber-400"></i>
                </div>
                <div class="text-2xl sm:text-3xl font-extrabold mt-2"><?= bnNum($stats['expired_users']) ?> <span class="text-base font-bold text-zinc-600">/ <?= bnNum($stats['total_plans']) ?></span></div>
                <div class="text-[11px] sm:text-xs text-zinc-500 mt-1">মেয়াদোত্তীর্ণ কী / মোট প্ল্যান</div>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 mb-6">
            <!-- ১৪ দিনের চার্ট -->
            <div class="xl:col-span-2 rounded-2xl border border-zinc-800 bg-[#111113] p-5">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-bold flex items-center gap-2"><i class="bi bi-graph-up-arrow text-orange-400"></i> শেষ ১৪ দিনের রিকোয়েস্ট</h3>
                    <span class="text-xs text-zinc-500">প্রতিদিনের মোট API কল</span>
                </div>
                <div class="h-64 sm:h-72"><canvas id="chartRequests"></canvas></div>
            </div>
            <!-- স্ট্যাটাস ডোনাট -->
            <div class="rounded-2xl border border-zinc-800 bg-[#111113] p-5">
                <h3 class="font-bold flex items-center gap-2 mb-4"><i class="bi bi-pie-chart-fill text-orange-400"></i> কী স্ট্যাটাস বিতরণ</h3>
                <div class="h-52 sm:h-56"><canvas id="chartStatus"></canvas></div>
                <div class="grid grid-cols-3 gap-2 mt-4 text-center text-xs">
                    <div class="rounded-lg bg-emerald-500/10 border border-emerald-500/20 py-2">
                        <div class="font-bold text-emerald-400 text-base"><?= bnNum($stats['active_users']) ?></div><div class="text-zinc-500">সক্রিয়</div>
                    </div>
                    <div class="rounded-lg bg-amber-500/10 border border-amber-500/20 py-2">
                        <div class="font-bold text-amber-400 text-base"><?= bnNum($stats['expired_users']) ?></div><div class="text-zinc-500">মেয়াদ শেষ</div>
                    </div>
                    <div class="rounded-lg bg-red-500/10 border border-red-500/20 py-2">
                        <div class="font-bold text-red-400 text-base"><?= bnNum($stats['blocked_users']) ?></div><div class="text-zinc-500">ব্লকড</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- সাম্প্রতিক অর্ডার -->
        <div class="rounded-2xl border border-zinc-800 bg-[#111113] overflow-hidden mb-6">
            <div class="p-5 pb-3 flex items-center justify-between">
                <h3 class="font-bold flex items-center gap-2"><i class="bi bi-receipt text-amber-400"></i> সাম্প্রতিক অর্ডার</h3>
                <a href="admin.php?page=orders" class="text-xs text-orange-400 hover:text-orange-300 font-semibold">সব অর্ডার দেখুন <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-zinc-500 text-xs border-y border-zinc-800 bg-[#0e0e10]">
                            <th class="text-left font-semibold px-5 py-3">ক্লায়েন্ট</th>
                            <th class="text-left font-semibold px-5 py-3">প্ল্যান</th>
                            <th class="text-left font-semibold px-5 py-3">মূল্য</th>
                            <th class="text-left font-semibold px-5 py-3 hidden sm:table-cell">TrxID</th>
                            <th class="text-left font-semibold px-5 py-3">স্ট্যাটাস</th>
                            <th class="text-right font-semibold px-5 py-3">তারিখ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentOrders)): ?>
                            <tr><td colspan="6" class="px-5 py-8 text-center text-zinc-500">এখনো কোনো অর্ডার নেই।</td></tr>
                        <?php else: foreach ($recentOrders as $ro):
                            $roMap = ['pending' => ['অপেক্ষমাণ', 'bg-amber-500/10 text-amber-400 border-amber-500/30'],
                                      'approved' => ['অনুমোদিত', 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30'],
                                      'rejected' => ['বাতিল', 'bg-red-500/10 text-red-400 border-red-500/30']];
                            $roS = $roMap[$ro['status']] ?? ['অজানা', 'bg-zinc-500/10 text-zinc-400 border-zinc-500/30']; ?>
                            <tr class="border-b border-zinc-800/60 hover:bg-zinc-800/20 transition">
                                <td class="px-5 py-3 font-medium"><?= htmlspecialchars($ro['client_name']) ?></td>
                                <td class="px-5 py-3"><?= htmlspecialchars($ro['plan_name']) ?></td>
                                <td class="px-5 py-3 font-bold text-orange-400"><?= htmlspecialchars(getSetting('currency_symbol', '৳')) ?><?= bnNum(number_format((float)$ro['price'], floor((float)$ro['price']) == (float)$ro['price'] ? 0 : 2)) ?></td>
                                <td class="px-5 py-3 font-mono text-zinc-300 hidden sm:table-cell"><?= htmlspecialchars($ro['transaction_id']) ?></td>
                                <td class="px-5 py-3"><span class="text-[11px] font-bold px-2 py-1 rounded-full border <?= $roS[1] ?>"><?= $roS[0] ?></span></td>
                                <td class="px-5 py-3 text-right text-zinc-500 text-xs whitespace-nowrap"><?= bnDate($ro['created_at'], true) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
            <!-- সর্বোচ্চ ব্যবহারকারী -->
            <div class="rounded-2xl border border-zinc-800 bg-[#111113] p-5">
                <h3 class="font-bold flex items-center gap-2 mb-4"><i class="bi bi-trophy-fill text-amber-400"></i> সর্বোচ্চ ব্যবহারকারী</h3>
                <?php if (empty($topUsers)): ?>
                    <p class="text-zinc-500 text-sm">এখনো কোনো ব্যবহারের তথ্য নেই।</p>
                <?php else: foreach ($topUsers as $i => $tu): ?>
                    <div class="flex items-center gap-3 py-2 border-b border-zinc-800/60 last:border-0">
                        <span class="w-6 h-6 rounded-lg flex items-center justify-center text-xs font-bold <?= $i === 0 ? 'bg-amber-500/20 text-amber-400' : 'bg-zinc-800 text-zinc-400' ?>"><?= bnNum($i + 1) ?></span>
                        <span class="text-sm font-medium truncate"><?= htmlspecialchars($tu['username']) ?></span>
                        <span class="ml-auto text-sm font-bold text-orange-400"><?= bnNum(number_format((int)$tu['c'])) ?></span>
                    </div>
                <?php endforeach; endif; ?>
            </div>

            <!-- সাম্প্রতিক লগ -->
            <div class="xl:col-span-2 rounded-2xl border border-zinc-800 bg-[#111113] overflow-hidden">
                <div class="p-5 pb-3 flex items-center justify-between">
                    <h3 class="font-bold flex items-center gap-2"><i class="bi bi-clock-history text-sky-400"></i> সাম্প্রতিক অ্যাক্টিভিটি</h3>
                    <a href="admin.php?page=logs" class="text-xs text-orange-400 hover:text-orange-300 font-semibold">সব লগ দেখুন <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-zinc-500 text-xs border-y border-zinc-800 bg-[#0e0e10]">
                                <th class="text-left font-semibold px-5 py-3">ক্লায়েন্ট</th>
                                <th class="text-left font-semibold px-5 py-3">UID</th>
                                <th class="text-left font-semibold px-5 py-3 hidden sm:table-cell">IP</th>
                                <th class="text-left font-semibold px-5 py-3">স্ট্যাটাস</th>
                                <th class="text-right font-semibold px-5 py-3">সময়</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentLogs)): ?>
                                <tr><td colspan="5" class="px-5 py-8 text-center text-zinc-500">এখনো কোনো লগ নেই।</td></tr>
                            <?php else: foreach ($recentLogs as $l):
                                $sl = $apiStatusLabels[$l['response_status']] ?? ['অজানা', 'bg-zinc-500/10 text-zinc-400 border-zinc-500/30']; ?>
                                <tr class="border-b border-zinc-800/60 hover:bg-zinc-800/20 transition">
                                    <td class="px-5 py-3 font-medium"><?= htmlspecialchars($l['username'] ?? 'অজানা') ?></td>
                                    <td class="px-5 py-3 font-mono text-zinc-300"><?= htmlspecialchars($l['uid']) ?></td>
                                    <td class="px-5 py-3 font-mono text-zinc-500 hidden sm:table-cell"><?= htmlspecialchars($l['ip_address'] ?? '—') ?></td>
                                    <td class="px-5 py-3"><span class="text-[11px] font-bold px-2 py-1 rounded-full border <?= $sl[1] ?>"><?= $sl[0] ?></span></td>
                                    <td class="px-5 py-3 text-right text-zinc-500 text-xs whitespace-nowrap"><?= bnDate($l['created_at'], true) ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <?php elseif ($page === 'orders'): ?>

        <!-- ==================== অর্ডার / পেমেন্ট ব্যবস্থাপনা ==================== -->
        <div class="flex flex-wrap items-center gap-2 mb-5">
            <a href="admin.php?page=orders" class="text-xs font-bold px-3 py-2 rounded-full border transition <?= $fStatus === '' ? 'bg-orange-500/10 text-orange-400 border-orange-500/30' : 'text-zinc-400 border-zinc-700 hover:text-zinc-100' ?>">
                সব (<?= bnNum(array_sum($orderCounts)) ?>)
            </a>
            <?php foreach ([['pending', 'অপেক্ষমাণ'], ['approved', 'অনুমোদিত'], ['rejected', 'বাতিল']] as $os): ?>
            <a href="admin.php?page=orders&status=<?= $os[0] ?>" class="text-xs font-bold px-3 py-2 rounded-full border transition <?= $fStatus === $os[0] ? 'bg-orange-500/10 text-orange-400 border-orange-500/30' : 'text-zinc-400 border-zinc-700 hover:text-zinc-100' ?>">
                <?= $os[1] ?> (<?= bnNum($orderCounts[$os[0]] ?? 0) ?>)
            </a>
            <?php endforeach; ?>
        </div>

        <div class="rounded-2xl border border-zinc-800 bg-[#111113] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm" style="min-width: 860px;">
                    <thead>
                        <tr class="text-zinc-500 text-xs border-b border-zinc-800 bg-[#0e0e10]">
                            <th class="text-left font-semibold px-4 py-3">ক্লায়েন্ট</th>
                            <th class="text-left font-semibold px-4 py-3">প্ল্যান</th>
                            <th class="text-left font-semibold px-4 py-3">মূল্য</th>
                            <th class="text-left font-semibold px-4 py-3">পেমেন্ট</th>
                            <th class="text-left font-semibold px-4 py-3">TrxID</th>
                            <th class="text-left font-semibold px-4 py-3">স্ট্যাটাস</th>
                            <th class="text-right font-semibold px-4 py-3">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)): ?>
                            <tr><td colspan="7" class="px-5 py-10 text-center text-zinc-500">
                                <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                                <?= $fStatus === 'pending' ? 'কোনো অপেক্ষমাণ অর্ডার নেই — সব ঠিক আছে!' : 'এই ফিল্টারে কোনো অর্ডার নেই।' ?>
                            </td></tr>
                        <?php else: foreach ($orders as $o):
                            $oMap = ['pending' => ['অপেক্ষমাণ', 'bg-amber-500/10 text-amber-400 border-amber-500/30'],
                                     'approved' => ['অনুমোদিত', 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30'],
                                     'rejected' => ['বাতিল', 'bg-red-500/10 text-red-400 border-red-500/30']];
                            $oS = $oMap[$o['status']] ?? ['অজানা', 'bg-zinc-500/10 text-zinc-400 border-zinc-500/30']; ?>
                            <tr class="border-b border-zinc-800/60 hover:bg-zinc-800/20 transition align-top">
                                <td class="px-4 py-3">
                                    <div class="font-semibold"><?= htmlspecialchars($o['client_name']) ?></div>
                                    <div class="text-[11px] text-zinc-500"><?= htmlspecialchars($o['client_email']) ?></div>
                                </td>
                                <td class="px-4 py-3"><?= htmlspecialchars($o['plan_name']) ?></td>
                                <td class="px-4 py-3 font-bold text-orange-400"><?= htmlspecialchars($currencyO) ?><?= bnNum(number_format((float)$o['price'], floor((float)$o['price']) == (float)$o['price'] ? 0 : 2)) ?></td>
                                <td class="px-4 py-3">
                                    <div><?= htmlspecialchars($o['payment_method']) ?></div>
                                    <?php if (!empty($o['sender_number'])): ?><div class="text-[11px] text-zinc-500 font-mono"><?= htmlspecialchars($o['sender_number']) ?></div><?php endif; ?>
                                </td>
                                <td class="px-4 py-3 font-mono text-zinc-300"><?= htmlspecialchars($o['transaction_id']) ?></td>
                                <td class="px-4 py-3">
                                    <span class="text-[11px] font-bold px-2 py-1 rounded-full border <?= $oS[1] ?>"><?= $oS[0] ?></span>
                                    <div class="text-[11px] text-zinc-500 mt-1"><?= bnDate($o['created_at'], true) ?></div>
                                    <?php if ($o['status'] === 'rejected' && !empty($o['admin_note'])): ?>
                                        <div class="text-[11px] text-red-400 mt-1">নোট: <?= htmlspecialchars($o['admin_note']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <?php if ($o['status'] === 'pending'): ?>
                                    <div class="inline-flex flex-col gap-2 items-end">
                                        <form method="POST" onsubmit="return confirm('অনুমোদন দিলে এই ক্লায়েন্টের জন্য নতুন API কী তৈরি হবে। চালিয়ে যাবেন?');">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="o_id" value="<?= (int)$o['id'] ?>">
                                            <button type="submit" name="approve_order" value="1" class="rounded-lg bg-emerald-500/10 border border-emerald-500/30 hover:bg-emerald-500/20 text-emerald-400 text-xs font-bold px-3 py-2 transition">
                                                <i class="bi bi-check-lg"></i> অনুমোদন
                                            </button>
                                        </form>
                                        <form method="POST" onsubmit="var n = prompt('বাতিল করার কারণ (ঐচ্ছিক):'); if (n === null) return false; this.querySelector('[name=r_note]').value = n;">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="o_id" value="<?= (int)$o['id'] ?>">
                                            <input type="hidden" name="r_note" value="">
                                            <button type="submit" name="reject_order" value="1" class="rounded-lg bg-red-500/10 border border-red-500/30 hover:bg-red-500/20 text-red-400 text-xs font-bold px-3 py-2 transition">
                                                <i class="bi bi-x-lg"></i> বাতিল
                                            </button>
                                        </form>
                                    </div>
                                    <?php else: ?>
                                    <span class="text-[11px] text-zinc-600">প্রসেসড: <?= bnDate($o['processed_at'], true) ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if ($totalPages > 1): ?>
        <div class="flex items-center justify-center gap-2 mt-5 flex-wrap">
            <?php
            $qsBase = 'admin.php?page=orders' . ($fStatus !== '' ? '&status=' . $fStatus : '') . '&per=' . $per;
            for ($i = max(1, $cur - 2); $i <= min($totalPages, $cur + 2); $i++): ?>
                <a href="<?= $qsBase ?>&p=<?= $i ?>" class="text-xs font-bold px-3 py-2 rounded-lg border transition <?= $i === $cur ? 'bg-orange-500 text-white border-orange-500' : 'text-zinc-400 border-zinc-700 hover:text-zinc-100' ?>"><?= bnNum($i) ?></a>
            <?php endfor; ?>
            <span class="text-xs text-zinc-600 ml-2">মোট <?= bnNum($totalOrders) ?> টি অর্ডার</span>
        </div>
        <?php endif; ?>

        <?php elseif ($page === 'clients'): ?>

        <!-- ==================== ক্লায়েন্ট ব্যবস্থাপনা ==================== -->
        <div class="flex flex-wrap items-center gap-3 mb-5">
            <form method="GET" class="flex items-center gap-2 flex-1 min-w-[220px] max-w-md">
                <input type="hidden" name="page" value="clients">
                <div class="relative flex-1">
                    <i class="bi bi-search absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-500 text-sm"></i>
                    <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="নাম / ইমেইল / ফোন খুঁজুন..."
                           class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none pl-10 pr-3 py-2.5 text-sm">
                </div>
                <button class="rounded-xl bg-zinc-800 hover:bg-zinc-700 text-zinc-300 text-sm font-bold px-4 py-2.5 transition">খুঁজুন</button>
            </form>
        </div>

        <div class="rounded-2xl border border-zinc-800 bg-[#111113] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm" style="min-width: 900px;">
                    <thead>
                        <tr class="text-zinc-500 text-xs border-b border-zinc-800 bg-[#0e0e10]">
                            <th class="text-left font-semibold px-4 py-3">ক্লায়েন্ট</th>
                            <th class="text-left font-semibold px-4 py-3">ফোন</th>
                            <th class="text-left font-semibold px-4 py-3">API কী</th>
                            <th class="text-left font-semibold px-4 py-3">অপেক্ষমাণ অর্ডার</th>
                            <th class="text-left font-semibold px-4 py-3">স্ট্যাটাস</th>
                            <th class="text-left font-semibold px-4 py-3 hidden md:table-cell">জয়েন</th>
                            <th class="text-right font-semibold px-4 py-3">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($clients)): ?>
                            <tr><td colspan="7" class="px-5 py-10 text-center text-zinc-500">
                                <i class="bi bi-people fs-2 d-block mb-2 opacity-50"></i>
                                কোনো ক্লায়েন্ট পাওয়া যায়নি।
                            </td></tr>
                        <?php else: foreach ($clients as $c): ?>
                            <tr class="border-b border-zinc-800/60 hover:bg-zinc-800/20 transition align-top">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <span class="w-9 h-9 rounded-full bg-violet-500/15 border border-violet-500/30 flex items-center justify-center text-violet-400 font-bold text-xs"><?= strtoupper(mb_substr(e($c['name']), 0, 2)) ?></span>
                                        <div>
                                            <div class="font-semibold"><?= htmlspecialchars($c['name']) ?></div>
                                            <div class="text-[11px] text-zinc-500"><?= htmlspecialchars($c['email']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 font-mono text-zinc-400"><?= htmlspecialchars($c['phone'] ?? '—') ?></td>
                                <td class="px-4 py-3"><span class="text-xs font-bold px-2 py-1 rounded-lg bg-zinc-800 text-zinc-300"><?= bnNum($c['key_count']) ?> টি</span></td>
                                <td class="px-4 py-3">
                                    <?php if ($c['pending_orders'] > 0): ?>
                                        <a href="admin.php?page=orders&status=pending" class="text-xs font-bold px-2 py-1 rounded-full bg-amber-500/10 text-amber-400 border border-amber-500/30"><?= bnNum($c['pending_orders']) ?> টি — দেখুন</a>
                                    <?php else: ?><span class="text-zinc-600 text-xs">—</span><?php endif; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <form method="POST">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="tc_id" value="<?= (int)$c['id'] ?>">
                                        <button type="submit" name="toggle_client" value="1" class="text-[11px] font-bold px-2.5 py-1 rounded-full border transition <?= $c['status'] === 'active' ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30 hover:bg-emerald-500/20' : 'bg-red-500/10 text-red-400 border-red-500/30 hover:bg-red-500/20' ?>">
                                            <?= $c['status'] === 'active' ? 'সক্রিয়' : 'ব্লকড' ?>
                                        </button>
                                    </form>
                                </td>
                                <td class="px-4 py-3 text-zinc-500 text-xs hidden md:table-cell">
                                    <?= bnDate($c['created_at']) ?>
                                    <?php if ($c['last_login']): ?><div>লগইন: <?= bnDate($c['last_login'], true) ?></div><?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex flex-col gap-2 items-end">
                                        <form method="POST" class="flex items-center gap-1" onsubmit="return confirm('এই ক্লায়েন্টের পাসওয়ার্ড নতুন মানে রিসেট হবে। চালিয়ে যাবেন?');">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="rp_id" value="<?= (int)$c['id'] ?>">
                                            <input type="text" name="rp_new" minlength="6" required placeholder="নতুন পাসওয়ার্ড" class="rounded-lg bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-2 py-1.5 text-xs w-36">
                                            <button type="submit" name="reset_client_password" value="1" class="rounded-lg bg-sky-500/10 border border-sky-500/30 hover:bg-sky-500/20 text-sky-400 text-xs font-bold px-2.5 py-1.5 transition" title="পাসওয়ার্ড রিসেট">
                                                <i class="bi bi-key"></i>
                                            </button>
                                        </form>
                                        <form method="POST" onsubmit="return confirm('ক্লায়েন্ট ডিলিট করলে তার সব অর্ডার ও API কী ও লগ মুছে যাবে! নিশ্চিত?');">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="dc_id" value="<?= (int)$c['id'] ?>">
                                            <button type="submit" name="delete_client" value="1" class="rounded-lg bg-red-500/10 border border-red-500/30 hover:bg-red-500/20 text-red-400 text-xs font-bold px-2.5 py-1.5 transition">
                                                <i class="bi bi-trash3"></i> ডিলিট
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if ($totalPages > 1): ?>
        <div class="flex items-center justify-center gap-2 mt-5 flex-wrap">
            <?php
            $qsBase = 'admin.php?page=clients' . ($search !== '' ? '&q=' . urlencode($search) : '') . '&per=' . $per;
            for ($i = max(1, $cur - 2); $i <= min($totalPages, $cur + 2); $i++): ?>
                <a href="<?= $qsBase ?>&p=<?= $i ?>" class="text-xs font-bold px-3 py-2 rounded-lg border transition <?= $i === $cur ? 'bg-orange-500 text-white border-orange-500' : 'text-zinc-400 border-zinc-700 hover:text-zinc-100' ?>"><?= bnNum($i) ?></a>
            <?php endfor; ?>
            <span class="text-xs text-zinc-600 ml-2">মোট <?= bnNum($totalClients) ?> জন ক্লায়েন্ট</span>
        </div>
        <?php endif; ?>

        <?php elseif ($page === 'users'): ?>

        <!-- ==================== API কী ব্যবস্থাপনা ==================== -->
        <div class="flex flex-wrap items-center gap-3 mb-5">
            <button onclick="openModal('newKeyModal')" class="rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-sm font-bold px-4 py-2.5 flex items-center gap-2 transition shadow-lg shadow-orange-500/10">
                <i class="bi bi-plus-lg"></i> নতুন API কী তৈরি
            </button>

            <!-- সার্চ ও ফিল্টার (সম্পূর্ণ কার্যকর) -->
            <form method="GET" class="flex flex-wrap items-center gap-2 ml-auto">
                <input type="hidden" name="page" value="users">
                <div class="relative">
                    <i class="bi bi-search absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-500 text-sm"></i>
                    <input type="text" name="q" value="<?= e($search) ?>" placeholder="নাম বা কী দিয়ে খুঁজুন"
                           class="rounded-xl bg-[#161618] border border-zinc-700 focus:border-orange-500 outline-none pl-10 pr-4 py-2.5 text-sm w-52 sm:w-64 transition">
                </div>
                <select name="status" class="rounded-xl bg-[#161618] border border-zinc-700 focus:border-orange-500 outline-none px-3 py-2.5 text-sm transition">
                    <option value="">সব স্ট্যাটাস</option>
                    <option value="active" <?= $fStatus === 'active' ? 'selected' : '' ?>>সক্রিয়</option>
                    <option value="blocked" <?= $fStatus === 'blocked' ? 'selected' : '' ?>>ব্লকড</option>
                </select>
                <select name="per" onchange="this.form.submit()" class="rounded-xl bg-[#161618] border border-zinc-700 focus:border-orange-500 outline-none px-3 py-2.5 text-sm transition">
                    <option value="10" <?= $per === 10 ? 'selected' : '' ?>>১০ / পেজ</option>
                    <option value="25" <?= $per === 25 ? 'selected' : '' ?>>২৫ / পেজ</option>
                    <option value="50" <?= $per === 50 ? 'selected' : '' ?>>৫০ / পেজ</option>
                </select>
                <button type="submit" class="rounded-xl border border-zinc-700 hover:border-zinc-500 px-4 py-2.5 text-sm font-semibold transition"><i class="bi bi-funnel"></i> ফিল্টার</button>
            </form>
        </div>

        <!-- নতুন কী তৈরির মোডাল -->
        <div id="newKeyModal" data-modal class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/70" onclick="closeModal('newKeyModal')"></div>
            <div class="relative w-full max-w-md rounded-2xl border border-zinc-700 bg-[#111113] shadow-2xl">
                <div class="flex items-center justify-between px-6 py-4 border-b border-zinc-800">
                    <h4 class="font-bold flex items-center gap-2"><i class="bi bi-key-fill text-orange-400"></i> নতুন API কী তৈরি</h4>
                    <button onclick="closeModal('newKeyModal')" class="text-zinc-500 hover:text-white"><i class="bi bi-x-lg"></i></button>
                </div>
                <form method="POST">
                    <?= csrfField() ?>
                    <div class="p-6 space-y-4">
                        <div>
                            <label class="block text-sm font-semibold text-zinc-300 mb-1.5">ক্লায়েন্টের নাম <span class="text-red-400">*</span></label>
                            <input type="text" name="u_name" required class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition" placeholder="যেমন: রাকিব ভাই">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-zinc-300 mb-1.5">প্ল্যান নির্বাচন (লিমিট ও মেয়াদ অটো-ফিল হবে)</label>
                            <select onchange="applyPlan(this)" class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition">
                                <option value="">— কাস্টম (ম্যানুয়াল) —</option>
                                <?php foreach ($plans as $pp): ?>
                                <option value="<?= (int)$pp['id'] ?>" data-limit="<?= (int)$pp['request_limit'] ?>" data-days="<?= (int)$pp['duration_days'] ?>">
                                    <?= htmlspecialchars($pp['name']) ?> — <?= bnNum($pp['request_limit']) ?> রিকোয়েস্ট / <?= bnNum($pp['duration_days']) ?> দিন
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-zinc-300 mb-1.5">রিকোয়েস্ট লিমিট <span class="text-red-400">*</span></label>
                                <input type="number" id="u_limit" name="u_limit" min="1" value="100" required class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-zinc-300 mb-1.5">মেয়াদ (তারিখ) <span class="text-red-400">*</span></label>
                                <input type="date" id="u_expiry" name="u_expiry" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" required class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition">
                            </div>
                        </div>
                        <p class="text-xs text-zinc-500 flex items-start gap-1.5"><i class="bi bi-info-circle mt-0.5"></i> API কী স্বয়ংক্রিয়ভাবে ৩২ অক্ষরের নিরাপদ কোড হিসেবে তৈরি হবে।</p>
                    </div>
                    <div class="px-6 py-4 border-t border-zinc-800 flex gap-3 justify-end">
                        <button type="button" onclick="closeModal('newKeyModal')" class="rounded-xl border border-zinc-700 hover:border-zinc-500 px-5 py-2.5 text-sm font-semibold transition">বাতিল</button>
                        <button type="submit" name="add_user" value="1" class="rounded-xl bg-orange-500 hover:bg-orange-600 px-5 py-2.5 text-sm font-bold text-white transition"><i class="bi bi-check-lg"></i> তৈরি করুন</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- কী তালিকা টেবিল -->
        <div class="rounded-2xl border border-zinc-800 bg-[#111113] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm min-w-[820px]">
                    <thead>
                        <tr class="text-zinc-500 text-xs border-b border-zinc-800 bg-[#0e0e10]">
                            <th class="text-left font-semibold px-4 py-3">ID</th>
                            <th class="text-left font-semibold px-4 py-3">ক্লায়েন্ট</th>
                            <th class="text-left font-semibold px-4 py-3">API কী</th>
                            <th class="text-left font-semibold px-4 py-3">ব্যবহার</th>
                            <th class="text-left font-semibold px-4 py-3">মেয়াদ</th>
                            <th class="text-left font-semibold px-4 py-3">স্ট্যাটাস</th>
                            <th class="text-right font-semibold px-4 py-3">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr><td colspan="7" class="px-4 py-10 text-center text-zinc-500"><i class="bi bi-inbox fs-4 d-block mb-2 opacity-50"></i>কোনো API কী পাওয়া যায়নি।</td></tr>
                        <?php else: foreach ($users as $u):
                            $usedPct = ((int)$u['request_limit'] > 0) ? min(100, round(((int)$u['used_requests'] / (int)$u['request_limit']) * 100)) : 0;
                            $isExpired = strtotime($u['expiry_date'] . ' 23:59:59') < time();
                            $barColor = $usedPct > 90 ? 'bg-red-500' : ($usedPct > 70 ? 'bg-amber-500' : 'bg-emerald-500');
                        ?>
                        <tr class="border-b border-zinc-800/60 hover:bg-zinc-800/20 transition">
                            <td class="px-4 py-3 text-zinc-500 font-mono">#<?= bnNum($u['id']) ?></td>
                            <td class="px-4 py-3 font-medium"><?= htmlspecialchars($u['username']) ?></td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <code class="font-mono text-xs text-orange-300 bg-orange-500/10 border border-orange-500/20 rounded-lg px-2 py-1"><?= htmlspecialchars($u['api_key']) ?></code>
                                    <button type="button" onclick="copyText('<?= htmlspecialchars($u['api_key']) ?>', this)" title="কী কপি করুন"
                                            class="text-zinc-500 hover:text-orange-400 transition"><i class="bi bi-clipboard"></i></button>
                                </div>
                            </td>
                            <td class="px-4 py-3 min-w-[140px]">
                                <div class="flex items-center gap-2 text-xs">
                                    <span class="font-bold text-zinc-200"><?= bnNum(number_format((int)$u['used_requests'])) ?></span>
                                    <span class="text-zinc-600">/ <?= bnNum(number_format((int)$u['request_limit'])) ?></span>
                                    <span class="text-zinc-500">(<?= bnNum($usedPct) ?>%)</span>
                                </div>
                                <div class="h-1.5 rounded-full bg-zinc-800 mt-1.5 overflow-hidden">
                                    <div class="h-full rounded-full <?= $barColor ?>" style="width: <?= $usedPct ?>%"></div>
                                </div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap <?= $isExpired ? 'text-red-400 font-bold' : 'text-zinc-300' ?>">
                                <?= bnDate($u['expiry_date']) ?> <?= $isExpired ? '<i class="bi bi-exclamation-circle text-xs"></i>' : '' ?>
                            </td>
                            <td class="px-4 py-3">
                                <!-- স্ট্যাটাস টগল (POST + CSRF) -->
                                <form method="POST" onsubmit="return confirm('স্ট্যাটাস পরিবর্তন করবেন?');">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="t_u_id" value="<?= (int)$u['id'] ?>">
                                    <button type="submit" name="toggle_user" value="1" class="text-[11px] font-bold px-2.5 py-1 rounded-full border transition <?= $u['status'] === 'active' ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30 hover:bg-emerald-500/20' : 'bg-red-500/10 text-red-400 border-red-500/30 hover:bg-red-500/20' ?>" title="ক্লিক করলে স্ট্যাটাস বদলাবে">
                                        <?= $u['status'] === 'active' ? 'সক্রিয়' : 'ব্লকড' ?>
                                    </button>
                                </form>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button onclick="openModal('editUser<?= (int)$u['id'] ?>')" title="এডিট" class="w-8 h-8 rounded-lg bg-zinc-800 hover:bg-zinc-700 flex items-center justify-center transition"><i class="bi bi-pencil-square text-xs"></i></button>
                                    <form method="POST" onsubmit="return confirm('নতুন API কী তৈরি করবেন? পুরনো কী বাতিল হয়ে যাবে!');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="r_u_id" value="<?= (int)$u['id'] ?>">
                                        <button type="submit" name="regen_key" value="1" title="নতুন কী তৈরি" class="w-8 h-8 rounded-lg bg-zinc-800 hover:bg-sky-600 flex items-center justify-center transition"><i class="bi bi-arrow-repeat text-xs"></i></button>
                                    </form>
                                    <form method="POST" onsubmit="return confirm('নিশ্চিতভাবে ডিলিট করবেন? এই কী-এর সব লগও মুছে যাবে!');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="d_u_id" value="<?= (int)$u['id'] ?>">
                                        <button type="submit" name="delete_user" value="1" title="ডিলিট" class="w-8 h-8 rounded-lg bg-zinc-800 hover:bg-red-600 flex items-center justify-center transition"><i class="bi bi-trash text-xs"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>

                        <!-- এডিট মোডাল -->
                        <div id="editUser<?= (int)$u['id'] ?>" data-modal class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
                            <div class="absolute inset-0 bg-black/70" onclick="closeModal('editUser<?= (int)$u['id'] ?>')"></div>
                            <div class="relative w-full max-w-md rounded-2xl border border-zinc-700 bg-[#111113] shadow-2xl">
                                <div class="flex items-center justify-between px-6 py-4 border-b border-zinc-800">
                                    <h4 class="font-bold flex items-center gap-2"><i class="bi bi-pencil-fill text-sky-400"></i> API কী এডিট — <?= htmlspecialchars($u['username']) ?></h4>
                                    <button onclick="closeModal('editUser<?= (int)$u['id'] ?>')" class="text-zinc-500 hover:text-white"><i class="bi bi-x-lg"></i></button>
                                </div>
                                <form method="POST">
                                    <?= csrfField() ?>
                                    <div class="p-6 space-y-4">
                                        <input type="hidden" name="e_u_id" value="<?= (int)$u['id'] ?>">
                                        <div>
                                            <label class="block text-sm font-semibold text-zinc-300 mb-1.5">ক্লায়েন্টের নাম <span class="text-red-400">*</span></label>
                                            <input type="text" name="e_u_name" value="<?= htmlspecialchars($u['username']) ?>" required class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition">
                                        </div>
                                        <div class="grid grid-cols-2 gap-4">
                                            <div>
                                                <label class="block text-sm font-semibold text-zinc-300 mb-1.5">রিকোয়েস্ট লিমিট</label>
                                                <input type="number" name="e_u_limit" value="<?= (int)$u['request_limit'] ?>" min="1" required class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition">
                                            </div>
                                            <div>
                                                <label class="block text-sm font-semibold text-zinc-300 mb-1.5">মেয়াদ (তারিখ)</label>
                                                <input type="date" name="e_u_expiry" value="<?= htmlspecialchars($u['expiry_date']) ?>" required class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition">
                                            </div>
                                        </div>
                                        <div>
                                            <label class="block text-sm font-semibold text-zinc-300 mb-1.5">স্ট্যাটাস</label>
                                            <select name="e_u_status" class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition">
                                                <option value="active" <?= $u['status'] === 'active' ? 'selected' : '' ?>>সক্রিয়</option>
                                                <option value="blocked" <?= $u['status'] === 'blocked' ? 'selected' : '' ?>>ব্লকড</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="px-6 py-4 border-t border-zinc-800 flex gap-3 justify-end">
                                        <button type="button" onclick="closeModal('editUser<?= (int)$u['id'] ?>')" class="rounded-xl border border-zinc-700 hover:border-zinc-500 px-5 py-2.5 text-sm font-semibold transition">বাতিল</button>
                                        <button type="submit" name="edit_user" value="1" class="rounded-xl bg-orange-500 hover:bg-orange-600 px-5 py-2.5 text-sm font-bold text-white transition"><i class="bi bi-check-lg"></i> সেভ করুন</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- পেজিনেশন -->
            <?php if ($totalPages > 1): ?>
            <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-t border-zinc-800 bg-[#0e0e10]">
                <span class="text-xs text-zinc-500">মোট <?= bnNum(number_format($totalUsers)) ?> টি কী — পেজ <?= bnNum($cur) ?>/<?= bnNum($totalPages) ?></span>
                <div class="flex gap-1.5">
                    <?php for ($i = 1; $i <= $totalPages; $i++):
                        $qs = http_build_query(array_filter(['page' => 'users', 'q' => $search, 'status' => $fStatus, 'per' => $per, 'p' => $i])); ?>
                        <a href="admin.php?<?= $qs ?>" class="w-8 h-8 rounded-lg flex items-center justify-center text-xs font-bold transition <?= $i === $cur ? 'bg-orange-500 text-white' : 'bg-zinc-800 text-zinc-400 hover:bg-zinc-700' ?>"><?= bnNum($i) ?></a>
                    <?php endfor; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <?php elseif ($page === 'plans'): ?>

        <!-- ==================== প্রাইসিং প্ল্যান ==================== -->
        <div class="mb-5">
            <button onclick="openModal('newPlanModal')" class="rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-sm font-bold px-4 py-2.5 flex items-center gap-2 transition shadow-lg shadow-orange-500/10">
                <i class="bi bi-plus-lg"></i> নতুন প্ল্যান তৈরি
            </button>
            <p class="text-xs text-zinc-500 mt-2 flex items-center gap-1.5"><i class="bi bi-info-circle"></i> এখানে তৈরি প্ল্যান হোমপেজের প্রাইসিং সেকশনে স্বয়ংক্রিয়ভাবে দেখা যাবে এবং API কী তৈরির সময় ব্যবহার করা যাবে।</p>
        </div>

        <!-- নতুন প্ল্যান মোডাল -->
        <div id="newPlanModal" data-modal class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/70" onclick="closeModal('newPlanModal')"></div>
            <div class="relative w-full max-w-md rounded-2xl border border-zinc-700 bg-[#111113] shadow-2xl">
                <div class="flex items-center justify-between px-6 py-4 border-b border-zinc-800">
                    <h4 class="font-bold flex items-center gap-2"><i class="bi bi-tags-fill text-orange-400"></i> নতুন প্ল্যান তৈরি</h4>
                    <button onclick="closeModal('newPlanModal')" class="text-zinc-500 hover:text-white"><i class="bi bi-x-lg"></i></button>
                </div>
                <form method="POST">
                    <?= csrfField() ?>
                    <div class="p-6 space-y-4">
                        <div>
                            <label class="block text-sm font-semibold text-zinc-300 mb-1.5">প্ল্যানের নাম <span class="text-red-400">*</span></label>
                            <input type="text" name="p_name" required class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition" placeholder="যেমন: প্রিমিয়াম">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-zinc-300 mb-1.5">মূল্য (<?= htmlspecialchars($settings['currency_symbol']) ?>)</label>
                            <input type="number" name="p_price" step="0.01" min="0" required class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition" placeholder="100">
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-zinc-300 mb-1.5">রিকোয়েস্ট লিমিট</label>
                                <input type="number" name="p_limit" min="1" required class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition" placeholder="200">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-zinc-300 mb-1.5">মেয়াদ (দিন)</label>
                                <input type="number" name="p_days" min="1" required class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition" placeholder="30">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-zinc-300 mb-1.5">সংক্ষিপ্ত বর্ণনা (ঐচ্ছিক)</label>
                            <input type="text" name="p_desc" class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition" placeholder="এই প্ল্যানে যা যা থাকছে...">
                        </div>
                    </div>
                    <div class="px-6 py-4 border-t border-zinc-800 flex gap-3 justify-end">
                        <button type="button" onclick="closeModal('newPlanModal')" class="rounded-xl border border-zinc-700 hover:border-zinc-500 px-5 py-2.5 text-sm font-semibold transition">বাতিল</button>
                        <button type="submit" name="add_plan" value="1" class="rounded-xl bg-orange-500 hover:bg-orange-600 px-5 py-2.5 text-sm font-bold text-white transition"><i class="bi bi-check-lg"></i> তৈরি করুন</button>
                    </div>
                </form>
            </div>
        </div>

        <?php if (empty($plans)): ?>
            <div class="rounded-2xl border border-zinc-800 bg-[#111113] py-14 text-center text-zinc-500">
                <i class="bi bi-tags text-3xl block mb-2 opacity-50"></i>
                এখনো কোনো প্ল্যান তৈরি করা হয়নি।
            </div>
        <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            <?php foreach ($plans as $p): ?>
            <div class="rounded-2xl border border-zinc-800 bg-[#111113] p-5 flex flex-col hover:border-orange-500/40 transition">
                <div class="flex items-start justify-between mb-3">
                    <h4 class="font-bold text-lg text-orange-400 uppercase tracking-wide"><?= htmlspecialchars($p['name']) ?></h4>
                    <span class="text-xs text-zinc-600 font-mono">#<?= bnNum($p['id']) ?></span>
                </div>
                <div class="text-3xl font-extrabold mb-4"><?= htmlspecialchars($settings['currency_symbol']) ?><?= bnNum(number_format((float)$p['price'], (floor((float)$p['price']) == (float)$p['price'] ? 0 : 2))) ?></div>
                <div class="space-y-2 text-sm text-zinc-400 mb-4">
                    <div class="flex items-center gap-2"><i class="bi bi-lightning-charge-fill text-orange-400"></i> <?= bnNum(number_format((int)$p['request_limit'])) ?> টি রিকোয়েস্ট</div>
                    <div class="flex items-center gap-2"><i class="bi bi-calendar3 text-orange-400"></i> <?= bnNum($p['duration_days']) ?> দিন মেয়াদ</div>
                    <?php if (trim((string)$p['description']) !== '' && mb_strtolower(trim((string)$p['description'])) !== 'nai'): ?>
                    <div class="flex items-start gap-2 text-zinc-500"><i class="bi bi-chat-left-text mt-1 text-orange-400"></i> <span><?= htmlspecialchars($p['description']) ?></span></div>
                    <?php endif; ?>
                </div>
                <div class="mt-auto flex gap-2 pt-4 border-t border-zinc-800">
                    <button onclick="openModal('editPlan<?= (int)$p['id'] ?>')" class="flex-1 rounded-xl bg-zinc-800 hover:bg-zinc-700 py-2.5 text-sm font-semibold flex items-center justify-center gap-2 transition"><i class="bi bi-pencil-square"></i> এডিট</button>
                    <form method="POST" onsubmit="return confirm('নিশ্চিতভাবে এই প্ল্যান ডিলিট করবেন?');" class="flex-1">
                        <?= csrfField() ?>
                        <input type="hidden" name="d_p_id" value="<?= (int)$p['id'] ?>">
                        <button type="submit" name="delete_plan" value="1" class="w-full rounded-xl bg-red-500/10 border border-red-500/30 hover:bg-red-500/20 text-red-400 py-2.5 text-sm font-semibold flex items-center justify-center gap-2 transition"><i class="bi bi-trash"></i> ডিলিট</button>
                    </form>
                </div>
            </div>

            <!-- প্ল্যান এডিট মোডাল -->
            <div id="editPlan<?= (int)$p['id'] ?>" data-modal class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-black/70" onclick="closeModal('editPlan<?= (int)$p['id'] ?>')"></div>
                <div class="relative w-full max-w-md rounded-2xl border border-zinc-700 bg-[#111113] shadow-2xl">
                    <div class="flex items-center justify-between px-6 py-4 border-b border-zinc-800">
                        <h4 class="font-bold flex items-center gap-2"><i class="bi bi-pencil-fill text-sky-400"></i> প্ল্যান এডিট — <?= htmlspecialchars($p['name']) ?></h4>
                        <button onclick="closeModal('editPlan<?= (int)$p['id'] ?>')" class="text-zinc-500 hover:text-white"><i class="bi bi-x-lg"></i></button>
                    </div>
                    <form method="POST">
                        <?= csrfField() ?>
                        <div class="p-6 space-y-4">
                            <input type="hidden" name="e_p_id" value="<?= (int)$p['id'] ?>">
                            <div>
                                <label class="block text-sm font-semibold text-zinc-300 mb-1.5">প্ল্যানের নাম <span class="text-red-400">*</span></label>
                                <input type="text" name="e_p_name" value="<?= htmlspecialchars($p['name']) ?>" required class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-zinc-300 mb-1.5">মূল্য (<?= htmlspecialchars($settings['currency_symbol']) ?>)</label>
                                <input type="number" name="e_p_price" step="0.01" min="0" value="<?= htmlspecialchars($p['price']) ?>" required class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition">
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-semibold text-zinc-300 mb-1.5">রিকোয়েস্ট লিমিট</label>
                                    <input type="number" name="e_p_limit" value="<?= (int)$p['request_limit'] ?>" min="1" required class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition">
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold text-zinc-300 mb-1.5">মেয়াদ (দিন)</label>
                                    <input type="number" name="e_p_days" value="<?= (int)$p['duration_days'] ?>" min="1" required class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-zinc-300 mb-1.5">সংক্ষিপ্ত বর্ণনা</label>
                                <input type="text" name="e_p_desc" value="<?= htmlspecialchars((string)$p['description']) ?>" class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition">
                            </div>
                        </div>
                        <div class="px-6 py-4 border-t border-zinc-800 flex gap-3 justify-end">
                            <button type="button" onclick="closeModal('editPlan<?= (int)$p['id'] ?>')" class="rounded-xl border border-zinc-700 hover:border-zinc-500 px-5 py-2.5 text-sm font-semibold transition">বাতিল</button>
                            <button type="submit" name="edit_plan" value="1" class="rounded-xl bg-orange-500 hover:bg-orange-600 px-5 py-2.5 text-sm font-bold text-white transition"><i class="bi bi-check-lg"></i> সেভ করুন</button>
                        </div>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php elseif ($page === 'logs'): ?>

        <!-- ==================== API লগ ==================== -->
        <?php
            $slMap = [
                'success'       => ['success', 'সফল'],
                'invalid_key'   => ['invalid_key', 'অবৈধ কী'],
                'blocked'       => ['blocked', 'ব্লকড'],
                'expired'       => ['expired', 'মেয়াদ শেষ'],
                'limit_reached' => ['limit_reached', 'লিমিট শেষ'],
                'source_error'  => ['source_error', 'সোর্স এরর'],
                'maintenance'   => ['maintenance', 'রক্ষণাবেক্ষণ'],
            ];
        ?>
        <!-- স্ট্যাটাস সারাংশ -->
        <div class="grid grid-cols-3 md:grid-cols-6 gap-2 sm:gap-3 mb-5">
            <?php foreach ($slMap as $key => [$slug, $label]):
                $cnt = (int)($logStatusCounts[$slug] ?? 0);
                $sl = $apiStatusLabels[$slug]; ?>
                <a href="admin.php?page=logs&log_status=<?= $slug ?>" class="rounded-xl border border-zinc-800 bg-[#111113] p-3 text-center hover:border-zinc-600 transition <?= $fStatus === $slug ? 'ring-1 ring-orange-500' : '' ?>">
                    <div class="font-extrabold text-lg"><?= bnNum(number_format($cnt)) ?></div>
                    <div class="text-[11px] font-semibold <?= explode(' ', $sl[1])[1] ?>"><?= $label ?></div>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- ফিল্টার -->
        <div class="flex flex-wrap items-center gap-2 mb-4">
            <form method="GET" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="page" value="logs">
                <div class="relative">
                    <i class="bi bi-search absolute left-3.5 top-1/2 -translate-y-1/2 text-zinc-500 text-sm"></i>
                    <input type="text" name="q" value="<?= e($search) ?>" placeholder="UID, IP বা ক্লায়েন্ট নাম খুঁজুন"
                           class="rounded-xl bg-[#161618] border border-zinc-700 focus:border-orange-500 outline-none pl-10 pr-4 py-2.5 text-sm w-52 sm:w-72 transition">
                </div>
                <select name="log_status" class="rounded-xl bg-[#161618] border border-zinc-700 focus:border-orange-500 outline-none px-3 py-2.5 text-sm transition">
                    <option value="">সব স্ট্যাটাস</option>
                    <?php foreach ($slMap as $slug => [$sk, $label]): ?>
                        <option value="<?= $slug ?>" <?= $fStatus === $slug ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="per" onchange="this.form.submit()" class="rounded-xl bg-[#161618] border border-zinc-700 focus:border-orange-500 outline-none px-3 py-2.5 text-sm transition">
                    <option value="15" <?= $per === 15 ? 'selected' : '' ?>>১৫ / পেজ</option>
                    <option value="30" <?= $per === 30 ? 'selected' : '' ?>>৩০ / পেজ</option>
                    <option value="60" <?= $per === 60 ? 'selected' : '' ?>>৬০ / পেজ</option>
                </select>
                <button type="submit" class="rounded-xl border border-zinc-700 hover:border-zinc-500 px-4 py-2.5 text-sm font-semibold transition"><i class="bi bi-funnel"></i> ফিল্টার</button>
            </form>
            <form method="POST" onsubmit="return confirm('সব API লগ মুছে ফেলবেন? এটি ফেরানো যাবে না!');" class="ml-auto">
                <?= csrfField() ?>
                <button type="submit" name="clear_logs" value="1" class="rounded-xl bg-red-500/10 border border-red-500/30 hover:bg-red-500/20 text-red-400 px-4 py-2.5 text-sm font-semibold transition"><i class="bi bi-trash3"></i> সব লগ পরিষ্কার</button>
            </form>
        </div>

        <!-- লগ টেবিল -->
        <div class="rounded-2xl border border-zinc-800 bg-[#111113] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm min-w-[760px]">
                    <thead>
                        <tr class="text-zinc-500 text-xs border-b border-zinc-800 bg-[#0e0e10]">
                            <th class="text-left font-semibold px-4 py-3">ID</th>
                            <th class="text-left font-semibold px-4 py-3">ক্লায়েন্ট</th>
                            <th class="text-left font-semibold px-4 py-3">UID</th>
                            <th class="text-left font-semibold px-4 py-3">IP অ্যাড্রেস</th>
                            <th class="text-left font-semibold px-4 py-3">স্ট্যাটাস</th>
                            <th class="text-right font-semibold px-4 py-3">সময়</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr><td colspan="6" class="px-4 py-10 text-center text-zinc-500">কোনো লগ পাওয়া যায়নি।</td></tr>
                        <?php else: foreach ($logs as $l):
                            $sl = $apiStatusLabels[$l['response_status']] ?? ['অজানা', 'bg-zinc-500/10 text-zinc-400 border-zinc-500/30']; ?>
                            <tr class="border-b border-zinc-800/60 hover:bg-zinc-800/20 transition">
                                <td class="px-4 py-3 text-zinc-500 font-mono">#<?= bnNum($l['id']) ?></td>
                                <td class="px-4 py-3 font-medium"><?= htmlspecialchars($l['username'] ?? 'অজানা') ?></td>
                                <td class="px-4 py-3"><code class="font-mono text-xs text-sky-300 bg-sky-500/10 border border-sky-500/20 rounded-lg px-2 py-1"><?= htmlspecialchars($l['uid']) ?></code></td>
                                <td class="px-4 py-3 font-mono text-zinc-500"><?= htmlspecialchars($l['ip_address'] ?? '—') ?></td>
                                <td class="px-4 py-3"><span class="text-[11px] font-bold px-2 py-1 rounded-full border <?= $sl[1] ?>"><?= $sl[0] ?></span></td>
                                <td class="px-4 py-3 text-right text-zinc-500 text-xs whitespace-nowrap"><?= bnDate($l['created_at'], true) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
            <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-t border-zinc-800 bg-[#0e0e10]">
                <span class="text-xs text-zinc-500">মোট <?= bnNum(number_format($totalLogs)) ?> টি লগ — পেজ <?= bnNum($cur) ?>/<?= bnNum($totalPages) ?></span>
                <div class="flex gap-1.5">
                    <?php for ($i = 1; $i <= $totalPages; $i++):
                        $qs = http_build_query(array_filter(['page' => 'logs', 'q' => $search, 'log_status' => $fStatus, 'per' => $per, 'p' => $i])); ?>
                        <a href="admin.php?<?= $qs ?>" class="w-8 h-8 rounded-lg flex items-center justify-center text-xs font-bold transition <?= $i === $cur ? 'bg-orange-500 text-white' : 'bg-zinc-800 text-zinc-400 hover:bg-zinc-700' ?>"><?= bnNum($i) ?></a>
                    <?php endfor; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <?php elseif ($page === 'settings'): ?>

        <!-- ==================== সিস্টেম সেটিংস ==================== -->
        <div class="max-w-3xl space-y-5">

            <!-- এডমিন অ্যাকাউন্ট -->
            <div class="rounded-2xl border border-zinc-800 bg-[#111113]">
                <div class="px-6 py-4 border-b border-zinc-800 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-orange-500/15 border border-orange-500/25 flex items-center justify-center text-orange-400 text-lg"><i class="bi bi-person-gear"></i></div>
                    <div>
                        <h3 class="font-bold">এডমিন অ্যাকাউন্ট</h3>
                        <p class="text-xs text-zinc-500">এডমিন ইউজারনেম ও পাসওয়ার্ড এখান থেকে পরিবর্তন করুন</p>
                    </div>
                </div>
                <form method="POST" class="p-6 space-y-4">
                    <?= csrfField() ?>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-zinc-300 mb-1.5">নতুন ইউজারনেম</label>
                            <input type="text" name="username" value="<?= htmlspecialchars($adminUsername) ?>" required class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-zinc-300 mb-1.5">বর্তমান পাসওয়ার্ড <span class="text-red-400">*</span></label>
                            <input type="password" name="current_password" required class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition" placeholder="নিরাপত্তার জন্য দিন">
                        </div>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-zinc-300 mb-1.5">নতুন পাসওয়ার্ড</label>
                            <input type="password" name="new_password" class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition" placeholder="না বদলাতে চাইলে খালি রাখুন">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-zinc-300 mb-1.5">নতুন পাসওয়ার্ড (আবার)</label>
                            <input type="password" name="confirm_password" class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition" placeholder="আবার লিখুন">
                        </div>
                    </div>
                    <p class="text-xs text-zinc-500 flex items-start gap-1.5"><i class="bi bi-shield-check mt-0.5"></i> নিরাপত্তার নিয়ম: পাসওয়ার্ড কমপক্ষে ৮ অক্ষরের রাখুন। পাসওয়ার্ড না বদলাতে চাইলে খালি রাখুন — শুধু ইউজারনেম বদলাবে।</p>
                    <button type="submit" name="save_admin_account" value="1" class="rounded-xl bg-orange-500 hover:bg-orange-600 px-6 py-2.5 text-sm font-bold text-white transition"><i class="bi bi-save"></i> অ্যাকাউন্ট সেভ করুন</button>
                </form>
            </div>

            <!-- সাইট সেটিংস -->
            <div class="rounded-2xl border border-zinc-800 bg-[#111113]">
                <div class="px-6 py-4 border-b border-zinc-800 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-sky-500/15 border border-sky-500/25 flex items-center justify-center text-sky-400 text-lg"><i class="bi bi-globe"></i></div>
                    <div>
                        <h3 class="font-bold">সাইট সেটিংস</h3>
                        <p class="text-xs text-zinc-500">সাইটের নাম, মুদ্রা, যোগাযোগ লিংক ও নোটিশ</p>
                    </div>
                </div>
                <form method="POST" class="p-6 space-y-4">
                    <?= csrfField() ?>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-zinc-300 mb-1.5">সাইটের নাম</label>
                            <input type="text" name="site_name" value="<?= htmlspecialchars($settings['site_name']) ?>" required class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-zinc-300 mb-1.5">মুদ্রার প্রতীক (প্রাইসিং দেখাতে)</label>
                            <input type="text" name="currency_symbol" value="<?= htmlspecialchars($settings['currency_symbol']) ?>" class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition" placeholder="৳">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-zinc-300 mb-1.5">সাপোর্ট/যোগাযোগ লিংক (ফুটার ও ক্লায়েন্ট ড্যাশবোর্ডে দেখাবে)</label>
                        <input type="url" name="contact_url" value="<?= htmlspecialchars($settings['contact_url']) ?>" class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition" placeholder="https://t.me/...">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-zinc-300 mb-1.5">API রেসপন্সে ডেভেলপার ক্রেডিট (developer ফিল্ড)</label>
                        <input type="text" name="developer_credit" value="<?= htmlspecialchars($settings['developer_credit'] ?? $settings['site_name']) ?>" class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition" placeholder="যেমন: <?= htmlspecialchars($settings['site_name']) ?>">
                    </div>
                    <div class="rounded-xl border border-zinc-800 bg-[#0e0e10] px-4 py-3 text-xs text-zinc-400 flex items-start gap-2">
                        <i class="bi bi-link-45deg mt-0.5 text-orange-400 text-base"></i>
                        <div>
                            সাইটের মূল লিংক (সম্পূর্ণ ডাইনামিক — যে ডোমেইনে চলবে সেটাই স্বয়ংক্রিয় হবে):
                            <span class="font-mono text-orange-300"><?= e(baseUrl()) ?>/</span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-zinc-300 mb-1.5">ক্লায়েন্ট ড্যাশবোর্ড নোটিশ (ঐচ্ছিক)</label>
                        <textarea name="notice_text" rows="2" class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition resize-none" placeholder="যেমন: নতুন প্ল্যানে ২০% ছাড় চলছে!"><?= htmlspecialchars($settings['notice_text']) ?></textarea>
                    </div>
                    <button type="submit" name="save_site_settings" value="1" class="rounded-xl bg-orange-500 hover:bg-orange-600 px-6 py-2.5 text-sm font-bold text-white transition"><i class="bi bi-save"></i> সেটিংস সেভ করুন</button>
                </form>
            </div>

            <!-- পেমেন্ট সেটিংস (ক্লায়েন্ট চেকআউট পেজে দেখাবে) -->
            <div class="rounded-2xl border border-zinc-800 bg-[#111113]">
                <div class="px-6 py-4 border-b border-zinc-800 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-500/15 border border-amber-500/25 flex items-center justify-center text-amber-400 text-lg"><i class="bi bi-wallet2"></i></div>
                    <div>
                        <h3 class="font-bold">পেমেন্ট সেটিংস</h3>
                        <p class="text-xs text-zinc-500">ক্লায়েন্ট চেকআউট পেজে যে পেমেন্ট নম্বর ও নির্দেশনা দেখাবে</p>
                    </div>
                </div>
                <form method="POST" class="p-6 space-y-4">
                    <?= csrfField() ?>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-semibold text-zinc-300 mb-1.5">মেথড ১ নাম</label>
                                <input type="text" name="payment_method_1_name" value="<?= htmlspecialchars($settings['payment_method_1_name'] ?? 'bKash') ?>" class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition" placeholder="bKash">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-zinc-300 mb-1.5">নম্বর</label>
                                <input type="text" name="payment_method_1_number" value="<?= htmlspecialchars($settings['payment_method_1_number'] ?? '') ?>" class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm font-mono transition" placeholder="01XXXXXXXXX">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-semibold text-zinc-300 mb-1.5">মেথড ২ নাম</label>
                                <input type="text" name="payment_method_2_name" value="<?= htmlspecialchars($settings['payment_method_2_name'] ?? 'Nagad') ?>" class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition" placeholder="Nagad">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-zinc-300 mb-1.5">নম্বর</label>
                                <input type="text" name="payment_method_2_number" value="<?= htmlspecialchars($settings['payment_method_2_number'] ?? '') ?>" class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm font-mono transition">
                            </div>
                        </div>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-semibold text-zinc-300 mb-1.5">মেথড ৩ নাম</label>
                                <input type="text" name="payment_method_3_name" value="<?= htmlspecialchars($settings['payment_method_3_name'] ?? 'Rocket') ?>" class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition" placeholder="Rocket">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-zinc-300 mb-1.5">নম্বর</label>
                                <input type="text" name="payment_method_3_number" value="<?= htmlspecialchars($settings['payment_method_3_number'] ?? '') ?>" class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm font-mono transition">
                            </div>
                        </div>
                        <div class="flex items-end">
                            <p class="text-xs text-zinc-500"><i class="bi bi-info-circle me-1"></i> নাম ও নম্বর দুটোই পূরণ হলে সেটি চেকআউট পেজে দেখাবে। খালি রাখলে দেখাবে না।</p>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-zinc-300 mb-1.5">পেমেন্ট নির্দেশনা (ক্লায়েন্ট কীভাবে পেমেন্ট করবে)</label>
                        <textarea name="payment_instructions" rows="3" class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition resize-none"><?= htmlspecialchars($settings['payment_instructions'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" name="save_payment_settings" value="1" class="rounded-xl bg-orange-500 hover:bg-orange-600 px-6 py-2.5 text-sm font-bold text-white transition"><i class="bi bi-save"></i> পেমেন্ট সেটিংস সেভ করুন</button>
                </form>
            </div>

            <!-- API সিস্টেম সেটিংস -->
            <div class="rounded-2xl border border-zinc-800 bg-[#111113]">
                <div class="px-6 py-4 border-b border-zinc-800 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-500/15 border border-emerald-500/25 flex items-center justify-center text-emerald-400 text-lg"><i class="bi bi-cpu"></i></div>
                    <div>
                        <h3 class="font-bold">API সিস্টেম সেটিংস</h3>
                        <p class="text-xs text-zinc-500">সোর্স API, টাইমআউট, SSL যাচাই ও রক্ষণাবেক্ষণ মোড</p>
                    </div>
                </div>
                <form method="POST" class="p-6 space-y-4">
                    <?= csrfField() ?>
                    <div>
                        <label class="block text-sm font-semibold text-zinc-300 mb-1.5">সোর্স API URL (UID থেকে নাম আনার সার্ভার)</label>
                        <input type="url" name="api_source_url" value="<?= htmlspecialchars($settings['api_source_url']) ?>" required class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm font-mono transition">
                        <p class="text-xs text-zinc-500 mt-1.5 flex items-start gap-1.5"><i class="bi bi-info-circle mt-0.5"></i> সোর্স বদলাতে চাইলে শুধু এখানে নতুন URL দিন — কোড এডিট করা লাগবে না।</p>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-zinc-300 mb-1.5">রিকোয়েস্ট টাইমআউট (সেকেন্ড)</label>
                            <input type="number" name="api_timeout" value="<?= (int)$settings['api_timeout'] ?>" min="3" max="60" required class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition">
                        </div>
                        <div class="space-y-3 pt-1">
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" name="ssl_verify" value="1" <?= $settings['ssl_verify'] === '1' ? 'checked' : '' ?> class="w-4 h-4 accent-orange-500 rounded">
                                <span class="text-sm text-zinc-300 font-medium">SSL সার্টিফিকেট যাচাই চালু <span class="text-zinc-500 text-xs">(নিরাপদ)</span></span>
                            </label>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" name="maintenance_mode" value="1" <?= $settings['maintenance_mode'] === '1' ? 'checked' : '' ?> class="w-4 h-4 accent-amber-500 rounded">
                                <span class="text-sm text-zinc-300 font-medium">রক্ষণাবেক্ষণ মোড <span class="text-amber-400 text-xs">(চালু করলে API সাময়িক বন্ধ থাকবে)</span></span>
                            </label>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-zinc-300 mb-1.5">রক্ষণাবেক্ষণ মোডের বার্তা</label>
                        <input type="text" name="maintenance_message" value="<?= htmlspecialchars($settings['maintenance_message']) ?>" class="w-full rounded-xl bg-[#1a1a1d] border border-zinc-700 focus:border-orange-500 outline-none px-4 py-2.5 text-sm transition">
                    </div>
                    <button type="submit" name="save_api_settings" value="1" class="rounded-xl bg-orange-500 hover:bg-orange-600 px-6 py-2.5 text-sm font-bold text-white transition"><i class="bi bi-save"></i> সেটিংস সেভ করুন</button>
                </form>
            </div>

            <!-- ডেঞ্জার জোন -->
            <div class="rounded-2xl border border-red-500/30 bg-red-950/10">
                <div class="px-6 py-4 border-b border-red-500/20 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-red-500/15 border border-red-500/25 flex items-center justify-center text-red-400 text-lg"><i class="bi bi-exclamation-triangle"></i></div>
                    <div>
                        <h3 class="font-bold text-red-300">ডেঞ্জার জোন</h3>
                        <p class="text-xs text-zinc-500">এই অংশের কাজ ফেরানো যায় না — সাবধানে ব্যবহার করুন</p>
                    </div>
                </div>
                <div class="p-6">
                    <form method="POST" onsubmit="return confirm('সব API লগ স্থায়ীভাবে মুছে যাবে — নিশ্চিত?');">
                        <?= csrfField() ?>
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="text-sm font-semibold text-zinc-200">সব API লগ পরিষ্কার করুন</div>
                                <div class="text-xs text-zinc-500 mt-0.5">বর্তমানে মোট <?= bnNum(number_format((int)$pdo->query("SELECT COUNT(*) FROM api_logs")->fetchColumn())) ?> টি লগ আছে। ডিলিট করলে ড্যাশবোর্ডের চার্টও রিসেট হবে।</div>
                            </div>
                            <button type="submit" name="clear_logs" value="1" class="rounded-xl bg-red-500 hover:bg-red-600 text-white px-5 py-2.5 text-sm font-bold transition"><i class="bi bi-trash3"></i> সব লগ ডিলিট</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <?php endif; ?>
    </main>
</div>

<script>
    // ---------- সাইডবার (মোবাইল) ----------
    function toggleSidebar() {
        const sb = document.getElementById('sidebar');
        const ov = document.getElementById('sidebarOverlay');
        sb.classList.toggle('-translate-x-full');
        ov.classList.toggle('hidden');
    }

    // ---------- মোডাল ----------
    function openModal(id) { document.getElementById(id).classList.remove('hidden'); }
    function closeModal(id) { document.getElementById(id).classList.add('hidden'); }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') document.querySelectorAll('[data-modal]').forEach(function (m) { m.classList.add('hidden'); });
    });

    // ---------- টোস্ট অটো-হাইড ----------
    (function () {
        const t = document.getElementById('toast');
        if (t) setTimeout(function () { t.style.transition = 'opacity .5s'; t.style.opacity = '0'; setTimeout(function () { t.remove(); }, 500); }, 4000);
    })();

    // ---------- API কী কপি ----------
    function copyText(txt, btn) {
        navigator.clipboard.writeText(txt).then(function () {
            if (!btn) return;
            const old = btn.innerHTML;
            btn.innerHTML = '<i class="bi bi-check2"></i>';
            setTimeout(function () { btn.innerHTML = old; }, 1500);
        });
    }

    // ---------- প্ল্যান নির্বাচন করলে লিমিট ও মেয়াদ অটো-ফিল ----------
    function applyPlan(sel) {
        const opt = sel.options[sel.selectedIndex];
        if (opt && opt.dataset.limit) {
            document.getElementById('u_limit').value = opt.dataset.limit;
            const d = new Date();
            d.setDate(d.getDate() + parseInt(opt.dataset.days, 10));
            document.getElementById('u_expiry').value = d.toISOString().slice(0, 10);
        }
    }

<?php if ($page === 'dashboard'): ?>
    // ---------- ড্যাশবোর্ড চার্ট (Chart.js) ----------
    if (typeof Chart !== 'undefined') {
        Chart.defaults.font.family = '"Noto Serif Bengali", serif';
        Chart.defaults.color = '#a1a1aa';

        // শেষ ১৪ দিনের রিকোয়েস্ট (বার চার্ট)
        const reqCtx = document.getElementById('chartRequests');
        if (reqCtx) {
            new Chart(reqCtx, {
                type: 'bar',
                data: {
                    labels: <?= json_encode($chartLabels, JSON_UNESCAPED_UNICODE) ?>,
                    datasets: [{
                        label: 'রিকোয়েস্ট',
                        data: <?= json_encode($chartData) ?>,
                        backgroundColor: 'rgba(249, 115, 22, 0.55)',
                        borderColor: '#f97316',
                        borderWidth: 2,
                        borderRadius: 6,
                        borderSkipped: false
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { grid: { display: false }, ticks: { maxRotation: 45, font: { size: 10 } } },
                        y: { beginAtZero: true, grid: { color: 'rgba(63, 63, 70, 0.3)' }, ticks: { precision: 0 } }
                    }
                }
            });
        }

        // কী স্ট্যাটাস বিতরণ (ডোনাট চার্ট)
        const statusCtx = document.getElementById('chartStatus');
        if (statusCtx) {
            new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: ['সক্রিয়', 'মেয়াদ শেষ', 'ব্লকড'],
                    datasets: [{
                        data: <?= json_encode($doughnut) ?>,
                        backgroundColor: ['#10b981', '#f59e0b', '#ef4444'],
                        borderColor: '#111113',
                        borderWidth: 3,
                        hoverOffset: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: false,
                    cutout: '68%',
                    plugins: { legend: { position: 'bottom', labels: { padding: 12, boxWidth: 12 } } }
                }
            });
        }
    }
<?php endif; ?>
</script>
</body>
</html>
