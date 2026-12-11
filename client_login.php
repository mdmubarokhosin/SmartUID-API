<?php
/**
 * ============================================================
 *  ক্লায়েন্ট লগইন (Client Login)
 * ------------------------------------------------------------
 *  - ট্যাব ১: ইমেইল + পাসওয়ার্ড দিয়ে অ্যাকাউন্ট লগইন (মূল)
 *  - ট্যাব ২: API কী দিয়ে লগইন (পুরনো ব্যবস্থা — ম্যানুয়াল তৈরি
 *    করা কী যার একাউন্ট নেই, তাদের জন্যও চালু)
 *  - ব্রুটফোর্স প্রতিরোধ (৫ বার ভুল দিলে ৫ মিনিট লক)
 *  - প্ল্যান পেজ থেকে এলে (?plan=ID) লগইনের পর চেকআউটে পাঠায়
 * ============================================================
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/core/functions.php';
require_once __DIR__ . '/core/auth.php';

if (isset($_SESSION['client_account_id'])) {
    redirect(!empty($_GET['plan']) ? 'checkout.php?plan=' . (int)$_GET['plan'] : 'client_dashboard.php');
}

$error = '';
$activeTab = 'account';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $loginMode = ($_POST['login_mode'] ?? '') === 'api_key' ? 'api_key' : 'account';

    // লক চেক (ব্রুটফোর্স প্রতিরোধ)
    if (isLoginLocked()) {
        $error = 'পরপর ভুল চেষ্টার কারণে ' . bnNum(ceil(lockoutRemainingSeconds() / 60)) . ' মিনিটের জন্য লগইন বন্ধ আছে। পরে আবার চেষ্টা করুন।';
    } elseif ($loginMode === 'account') {
        $activeTab = 'account';
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $error = 'ইমেইল ও পাসওয়ার্ড দুটোই লিখুন।';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM clients WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $client = $stmt->fetch();

            if ($client && password_verify($password, $client['password_hash'])) {
                if ($client['status'] === 'blocked') {
                    $error = 'আপনার অ্যাকাউন্ট ব্লক করা হয়েছে। সাপোর্টে যোগাযোগ করুন।';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['client_account_id'] = (int)$client['id'];
                    $pdo->prepare("UPDATE clients SET last_login = NOW() WHERE id = ?")->execute([$client['id']]);
                    $planId = (int)($_GET['plan'] ?? 0);
                    redirect($planId > 0 ? 'checkout.php?plan=' . $planId : 'client_dashboard.php');
                }
            } else {
                recordFailedLogin();
                $error = 'ইমেইল বা পাসওয়ার্ড ভুল। আবার চেষ্টা করুন।';
            }
        }
    } else {
        // ---- API কী লগইন (পুরনো ব্যবস্থা) ----
        $activeTab = 'api_key';
        $key = strtoupper(trim((string)($_POST['api_key'] ?? '')));
        $stmt = $pdo->prepare("SELECT * FROM users WHERE api_key = ?");
        $stmt->execute([$key]);
        $keyRow = $stmt->fetch();

        if ($keyRow) {
            session_regenerate_id(true);
            // কী-টির একাউন্ট থাকলে সেই অ্যাকাউন্টেই লগইন করান
            if (!empty($keyRow['client_id'])) {
                $_SESSION['client_account_id'] = (int)$keyRow['client_id'];
            } else {
                $_SESSION['client_key_id'] = (int)$keyRow['id'];
            }
            $planId = (int)($_GET['plan'] ?? 0);
            redirect($planId > 0 ? 'checkout.php?plan=' . $planId : 'client_dashboard.php');
        } else {
            recordFailedLogin();
            $error = 'ভুল API কী! সঠিক কী দিয়ে আবার চেষ্টা করুন।';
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
    <title>ক্লায়েন্ট লগইন - <?= htmlspecialchars($siteName) ?></title>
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
        .login-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 24px;
            padding: 3.5rem 2.5rem;
            width: 100%;
            max-width: 460px;
        }
        .brand-icon {
            width: 64px; height: 64px;
            background: rgba(0, 155, 255, 0.1);
            color: #009BFF; border-radius: 16px;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 1.75rem; margin-bottom: 1.5rem;
        }
        .login-title { font-weight: 800; font-size: 1.75rem; letter-spacing: -0.02em; margin-bottom: 0.5rem; }
        .login-subtitle { color: #64748b; font-size: 0.95rem; margin-bottom: 2rem; }
        .nav-tabs-custom { gap: 8px; border: none; margin-bottom: 1.75rem; }
        .nav-tabs-custom .nav-link {
            border: 1px solid #e2e8f0; border-radius: 12px;
            color: #64748b; font-weight: 700; font-size: 0.9rem;
            padding: 10px 18px; width: 100%;
        }
        .nav-tabs-custom .nav-link.active { background: rgba(0,155,255,0.08); border-color: #009BFF; color: #009BFF; }
        .form-control-custom {
            background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px;
            padding: 1rem 1.25rem; font-size: 0.95rem; color: #0f172a; font-weight: 500;
        }
        .form-control-custom::placeholder { color: #94a3b8; }
        .form-control-custom:focus { background-color: #ffffff; border-color: #009BFF; box-shadow: 0 0 0 4px rgba(0,155,255,0.1); outline: none; }
        .form-label { font-size: 0.85rem; font-weight: 700; color: #334155; margin-bottom: 0.45rem; }
        .btn-primary-custom {
            background-color: #009BFF; color: #ffffff; border: none; border-radius: 12px;
            font-weight: 700; padding: 1rem; font-size: 1rem;
        }
        .btn-primary-custom:hover { background-color: #0082d6; color: #ffffff; transform: translateY(-2px); }
        .alert-custom {
            border-radius: 12px; font-size: 0.9rem; font-weight: 600; border: none;
            background-color: #fef2f2; color: #ef4444; padding: 1rem;
            display: flex; align-items: center; gap: 0.5rem;
        }
        .login-footer { color: #64748b; font-size: 0.9rem; font-weight: 600; }
        .login-footer a { color: #009BFF; text-decoration: none; }
        .pw-toggle { position: absolute; right: 14px; top: 50%; transform: translateY(-50%); border: none; background: transparent; color: #94a3b8; font-size: 1.05rem; }
    </style>
</head>
<body>
    <?php require_once __DIR__ . '/core/header.php'; ?>

    <div class="auth-wrap">
        <div class="login-card">
            <div class="text-center">
                <div class="brand-icon"><i class="bi bi-box-arrow-in-right"></i></div>
                <h3 class="login-title">ক্লায়েন্ট লগইন</h3>
                <p class="login-subtitle">অ্যাকাউন্ট খুলুন বা সরাসরি API কী দিয়ে ঢুকুন</p>
            </div>

            <?php if (isset($error) && $error !== ''): ?>
                <div class="alert alert-custom mb-4"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <ul class="nav nav-tabs nav-tabs-custom nav-fill" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?= $activeTab === 'account' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#tabAccount" type="button" role="tab"><i class="bi bi-person me-1"></i> একাউন্ট লগইন</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?= $activeTab === 'api_key' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#tabKey" type="button" role="tab"><i class="bi bi-key me-1"></i> API কী দিয়ে</button>
                </li>
            </ul>

            <div class="tab-content">
                <!-- একাউন্ট লগইন -->
                <div class="tab-pane fade <?= $activeTab === 'account' ? 'show active' : '' ?>" id="tabAccount">
                    <form method="POST" autocomplete="off">
                        <?= csrfField() ?>
                        <input type="hidden" name="login_mode" value="account">
                        <div class="mb-3">
                            <label class="form-label">ইমেইল ঠিকানা</label>
                            <div class="position-relative">
                                <i class="bi bi-envelope position-absolute top-50 translate-middle-y" style="left: 1.15rem; color: #94a3b8;"></i>
                                <input type="email" name="email" class="form-control form-control-custom" style="padding-left: 2.9rem;" placeholder="you@example.com" value="<?= htmlspecialchars($email) ?>" required>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">পাসওয়ার্ড</label>
                            <div class="position-relative">
                                <i class="bi bi-shield-lock position-absolute top-50 translate-middle-y" style="left: 1.15rem; color: #94a3b8;"></i>
                                <input type="password" name="password" id="pw" class="form-control form-control-custom" style="padding-left: 2.9rem; padding-right: 3rem;" placeholder="আপনার পাসওয়ার্ড" required>
                                <button type="button" class="pw-toggle" onclick="togglePw()"><i class="bi bi-eye" id="pwIcon"></i></button>
                            </div>
                        </div>
                        <button class="btn btn-primary-custom w-100 mb-3">লগইন করুন</button>
                    </form>
                    <div class="text-center login-footer">
                        অ্যাকাউন্ট নেই? <a href="register.php">ফ্রি রেজিস্টার করুন</a>
                    </div>
                </div>

                <!-- API কী লগইন -->
                <div class="tab-pane fade <?= $activeTab === 'api_key' ? 'show active' : '' ?>" id="tabKey">
                    <form method="POST" autocomplete="off">
                        <?= csrfField() ?>
                        <input type="hidden" name="login_mode" value="api_key">
                        <div class="mb-3">
                            <label class="form-label">API কী</label>
                            <div class="position-relative">
                                <i class="bi bi-shield-lock position-absolute top-50 translate-middle-y" style="left: 1.15rem; color: #94a3b8;"></i>
                                <input type="text" name="api_key" class="form-control form-control-custom" style="padding-left: 2.9rem;" placeholder="আপনার API কী পেস্ট করুন" required>
                            </div>
                            <div class="form-text" style="font-size:.78rem;">কী-টির একাউন্ট লিংক থাকলে সরাসরি সেই অ্যাকাউন্টে ঢুকবেন।</div>
                        </div>
                        <button class="btn btn-primary-custom w-100 mb-3"><i class="bi bi-speedometer2 me-2"></i>ড্যাশবোর্ডে প্রবেশ</button>
                    </form>
                </div>
            </div>

            <div class="text-center mt-4">
                <a href="index.php" class="login-footer" style="color:#64748b; text-decoration:none;">
                    <i class="bi bi-arrow-right"></i> হোমপেজে ফিরে যান
                </a>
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
        function togglePw() {
            var input = document.getElementById('pw');
            var icon = document.getElementById('pwIcon');
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
        }
    </script>
</body>
</html>
