<?php
/**
 * ============================================================
 *  ক্লায়েন্ট রেজিস্ট্রেশন (Client Registration)
 * ------------------------------------------------------------
 *  - নাম, ইমেইল, ফোন (ঐচ্ছিক), পাসওয়ার্ড দিয়ে ফ্রি অ্যাকাউন্ট
 *  - CSRF সুরক্ষা + ইমেইল ইউনিক ভ্যালিডেশন + পাসওয়ার্ড হ্যাশ
 *  - রেজিস্ট্রেশন সফল হলে স্বয়ংক্রিয় লগইন
 *  - প্ল্যান পেজ থেকে এলে (?plan=ID) সরাসরি চেকআউটে পাঠায়
 * ============================================================
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/core/functions.php';
require_once __DIR__ . '/core/auth.php';

// আগে থেকেই লগইন থাকলে ড্যাশবোর্ডে পাঠানো
if (isset($_SESSION['client_account_id'])) {
    redirect(!empty($_GET['plan']) ? 'checkout.php?plan=' . (int)$_GET['plan'] : 'client_dashboard.php');
}

$error = '';
$name = $email = $phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $name     = trim((string)($_POST['name'] ?? ''));
    $email    = strtolower(trim((string)($_POST['email'] ?? '')));
    $phone    = trim((string)($_POST['phone'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['password_confirm'] ?? '');

    // ---- ভ্যালিডেশন ----
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $error = 'আপনার নাম লিখুন (কমপক্ষে ২ অক্ষর)।';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        $error = 'সঠিক ইমেইল ঠিকানা লিখুন।';
    } elseif ($phone !== '' && !preg_match('/^[0-9+\-\s]{6,20}$/', $phone)) {
        $error = 'ফোন নম্বর সঠিক ফরম্যাটে লিখুন (যেমন: 01712345678)।';
    } elseif (mb_strlen($password) < 6) {
        $error = 'পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।';
    } elseif ($password !== $confirm) {
        $error = 'দুটি পাসওয়ার্ড এক নয় — আবার লিখুন।';
    } else {
        // ইমেইল আগে ব্যবহার হয়েছে কিনা
        $stmt = $pdo->prepare("SELECT id FROM clients WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'এই ইমেইল দিয়ে আগেই অ্যাকাউন্ট খোলা আছে — লগইন করুন।';
        } else {
            // অ্যাকাউন্ট তৈরি (পাসওয়ার্ড হ্যাশ হিসেবে সেভ হয় — কখনো প্লেইন টেক্সট নয়)
            $insert = $pdo->prepare("INSERT INTO clients (name, email, phone, password_hash) VALUES (?, ?, ?, ?)");
            $insert->execute([$name, $email, $phone !== '' ? $phone : null, password_hash($password, PASSWORD_DEFAULT)]);

            session_regenerate_id(true);
            $_SESSION['client_account_id'] = (int)$pdo->lastInsertId();

            // প্ল্যান পেজ থেকে এসেছিলে সরাসরি চেকআউটে
            $planId = (int)($_GET['plan'] ?? 0);
            redirect($planId > 0 ? 'checkout.php?plan=' . $planId : 'client_dashboard.php?welcome=1');
        }
    }
}

$siteName = getSetting('site_name', 'SmartUID API');
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ফ্রি রেজিস্ট্রেশন - <?= htmlspecialchars($siteName) ?></title>
    <link rel="icon" href="<?= faviconLink() ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif+Bengali:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            background-color: #f8fafc;
            font-family: 'Noto Serif Bengali', serif;
            color: #0f172a;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            margin: 0;
            -webkit-font-smoothing: antialiased;
            line-height: 1.75;
        }
        .auth-wrap { flex: 1; display: flex; align-items: center; justify-content: center; padding: 48px 20px; }
        .auth-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 24px;
            padding: 3rem 2.75rem;
            width: 100%;
            max-width: 480px;
        }
        .brand-icon {
            width: 64px; height: 64px;
            background: rgba(0, 155, 255, 0.1);
            color: #009BFF; border-radius: 16px;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 1.75rem; margin-bottom: 1.5rem;
        }
        .auth-title { font-weight: 800; font-size: 1.75rem; letter-spacing: -0.02em; margin-bottom: 0.5rem; }
        .auth-subtitle { color: #64748b; font-size: 0.95rem; margin-bottom: 2.25rem; }
        .form-control-custom {
            background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px;
            padding: 0.9rem 1.2rem; font-size: 0.95rem; color: #0f172a; font-weight: 500;
        }
        .form-control-custom::placeholder { color: #94a3b8; }
        .form-control-custom:focus { background-color: #fff; border-color: #009BFF; box-shadow: 0 0 0 4px rgba(0,155,255,0.1); outline: none; }
        .form-label { font-size: 0.85rem; font-weight: 700; color: #334155; margin-bottom: 0.4rem; }
        .btn-primary-custom {
            background-color: #009BFF; color: #fff; border: none; border-radius: 12px;
            font-weight: 700; padding: 0.95rem; font-size: 1rem;
        }
        .btn-primary-custom:hover { background-color: #0082d6; color: #fff; transform: translateY(-2px); }
        .alert-custom {
            border-radius: 12px; font-size: 0.9rem; font-weight: 600; border: none;
            background-color: #fef2f2; color: #ef4444; padding: 1rem;
        }
        .auth-footer { color: #64748b; font-size: 0.9rem; font-weight: 600; }
        .auth-footer a { color: #009BFF; text-decoration: none; }
        .perk { display: flex; align-items: center; gap: 8px; color: #64748b; font-size: 0.85rem; font-weight: 600; }
        .perk i { color: #22c55e; }
        .pw-toggle { position: absolute; right: 14px; top: 50%; transform: translateY(-50%); border: none; background: transparent; color: #94a3b8; font-size: 1.05rem; }
    </style>
</head>
<body>
    <?php require_once __DIR__ . '/core/header.php'; ?>

    <div class="auth-wrap">
        <div class="auth-card">
            <div class="text-center">
                <div class="brand-icon"><i class="bi bi-person-plus-fill"></i></div>
                <h3 class="auth-title">ফ্রি অ্যাকাউন্ট খুলুন</h3>
                <p class="auth-subtitle mb-2">৩০ সেকেন্ডে রেজিস্ট্রেশন করে API কিনতে শুরু করুন</p>
                <div class="d-flex justify-content-center gap-3 mb-4 flex-wrap">
                    <span class="perk"><i class="bi bi-check2-circle"></i> রেজিস্ট্রেশন ফ্রি</span>
                    <span class="perk"><i class="bi bi-check2-circle"></i> লাইভ ড্যাশবোর্ড</span>
                    <span class="perk"><i class="bi bi-check2-circle"></i> দ্রুত সাপোর্ট</span>
                </div>
            </div>

            <?php if (isset($error) && $error !== ''): ?>
                <div class="alert alert-custom mb-4"><i class="bi bi-exclamation-circle-fill me-1"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" autocomplete="off">
                <?= csrfField() ?>
                <div class="mb-3">
                    <label class="form-label">পূর্ণ নাম</label>
                    <div class="position-relative">
                        <i class="bi bi-person position-absolute top-50 translate-middle-y" style="left: 1.15rem; color: #94a3b8;"></i>
                        <input type="text" name="name" class="form-control form-control-custom" style="padding-left: 2.9rem;" placeholder="আপনার নাম" value="<?= htmlspecialchars($name) ?>" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">ইমেইল ঠিকানা</label>
                    <div class="position-relative">
                        <i class="bi bi-envelope position-absolute top-50 translate-middle-y" style="left: 1.15rem; color: #94a3b8;"></i>
                        <input type="email" name="email" class="form-control form-control-custom" style="padding-left: 2.9rem;" placeholder="you@example.com" value="<?= htmlspecialchars($email) ?>" required>
                    </div>
                    <div class="form-text" style="font-size:.78rem;">লগইন ও পেমেন্ট যাচাইয়ে এই ইমেইল ব্যবহৃত হবে।</div>
                </div>
                <div class="mb-3">
                    <label class="form-label">ফোন নম্বর <span class="text-muted fw-normal">(ঐচ্ছিক)</span></label>
                    <div class="position-relative">
                        <i class="bi bi-telephone position-absolute top-50 translate-middle-y" style="left: 1.15rem; color: #94a3b8;"></i>
                        <input type="tel" name="phone" class="form-control form-control-custom" style="padding-left: 2.9rem;" placeholder="01712345678" value="<?= htmlspecialchars($phone) ?>">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">পাসওয়ার্ড</label>
                    <div class="position-relative">
                        <i class="bi bi-shield-lock position-absolute top-50 translate-middle-y" style="left: 1.15rem; color: #94a3b8;"></i>
                        <input type="password" name="password" id="pw1" class="form-control form-control-custom" style="padding-left: 2.9rem; padding-right: 3rem;" placeholder="কমপক্ষে ৬ অক্ষর" minlength="6" required>
                        <button type="button" class="pw-toggle" onclick="togglePw('pw1', this)"><i class="bi bi-eye"></i></button>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label">পাসওয়ার্ড আবার লিখুন</label>
                    <div class="position-relative">
                        <i class="bi bi-shield-check position-absolute top-50 translate-middle-y" style="left: 1.15rem; color: #94a3b8;"></i>
                        <input type="password" name="password_confirm" id="pw2" class="form-control form-control-custom" style="padding-left: 2.9rem; padding-right: 3rem;" placeholder="একই পাসওয়ার্ড আবার" minlength="6" required>
                        <button type="button" class="pw-toggle" onclick="togglePw('pw2', this)"><i class="bi bi-eye"></i></button>
                    </div>
                </div>
                <button class="btn btn-primary-custom w-100 mb-4"><i class="bi bi-person-plus-fill me-2"></i>অ্যাকাউন্ট তৈরি করুন</button>
            </form>

            <div class="text-center auth-footer">
                আগে থেকেই অ্যাকাউন্ট আছে? <a href="client_login.php">লগইন করুন</a>
            </div>
        </div>
    </div>

    <?php $contactUrl = getSetting('contact_url', '#'); ?>
    <footer class="text-center text-muted py-3" style="border-top: 1px solid #e2e8f0; font-size: 0.85rem;">
        &copy; <?= bnNum(date('Y')) ?> <strong><?= htmlspecialchars($siteName) ?></strong> ·
        <a href="index.php" class="text-decoration-none text-muted">হোম</a> ·
        <a href="<?= htmlspecialchars($contactUrl ?: '#') ?>" target="_blank" rel="noopener" class="text-decoration-none text-muted">সাপোর্ট</a>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePw(id, btn) {
            var input = document.getElementById(id);
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
        }
    </script>
</body>
</html>
