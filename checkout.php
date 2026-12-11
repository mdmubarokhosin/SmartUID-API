<?php
/**
 * ============================================================
 *  চেকআউট / পেমেন্ট পেজ (Checkout & Payment Submission)
 * ------------------------------------------------------------
 *  - প্ল্যান কেনার সম্পূর্ণ সিস্টেম — টেলিগ্রামে যাওয়া নেই
 *  - পেমেন্ট মেথড ও নম্বর এডমিন প্যানেলের সেটিংস থেকে ডাইনামিক
 *  - ক্লায়েন্ট পেমেন্ট করে ট্রানজেকশন আইডি জমা দেয় → অর্ডার
 *    "অপেক্ষমাণ" হয় → এডমিন অনুমোদন দিলে API কী তৈরি হয়
 *  - লগইন না করা থাকলে লগইন পেজে পাঠায় (?plan= মনে রেখে)
 * ============================================================
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/core/functions.php';
require_once __DIR__ . '/core/auth.php';

$planId = (int)($_GET['plan'] ?? 0);

// লগইন চেক — না করা থাকলে লগইন পেজে (?plan= মনে রেখে)
if (!isset($_SESSION['client_account_id'])) {
    redirect('client_login.php' . ($planId > 0 ? '?plan=' . $planId : ''));
}

$clientId = (int)$_SESSION['client_account_id'];

// ক্লায়েন্ট অ্যাকাউন্ট যাচাই
$stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ? LIMIT 1");
$stmt->execute([$clientId]);
$client = $stmt->fetch();
if (!$client) {
    $_SESSION = [];
    session_destroy();
    redirect('client_login.php');
}
if ($client['status'] === 'blocked') {
    http_response_code(403);
    die('আপনার অ্যাকাউন্ট ব্লক করা হয়েছে। সাপোর্টে যোগাযোগ করুন।');
}

// প্ল্যান লোড
$stmt = $pdo->prepare("SELECT * FROM plans WHERE id = ? LIMIT 1");
$stmt->execute([$planId]);
$plan = $stmt->fetch();

if (!$plan) {
    // প্ল্যান না পাওয়া গেলে প্ল্যান তালিকা দেখানো হয়
    $allPlans = $pdo->query("SELECT * FROM plans ORDER BY price ASC")->fetchAll();
    $siteName = getSetting('site_name', 'SmartUID API');
    $currency = getSetting('currency_symbol', '৳');
    ?><!DOCTYPE html><html lang="bn"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>প্ল্যান নির্বাচন - <?= htmlspecialchars($siteName) ?></title>
    <link rel="icon" href="<?= faviconLink() ?>">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif+Bengali:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>body{font-family:'Noto Serif Bengali',serif;background:#f8fafc;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:20px}.c{background:#fff;border:1px solid #e2e8f0;border-radius:20px;padding:2.5rem;max-width:560px;width:100%}</style></head>
    <body><div class="c text-center">
        <i class="bi bi-cart-x text-danger" style="font-size:2.5rem;"></i>
        <h4 class="fw-bold mt-3">প্ল্যান নির্বাচন করুন</h4>
        <p class="text-muted mb-4">কোন প্ল্যান কিনবেন সেটি বেছে নিন:</p>
        <?php foreach ($allPlans as $p): ?>
            <a href="checkout.php?plan=<?= (int)$p['id'] ?>" class="btn btn-outline-primary w-100 mb-2 py-3 text-start d-flex justify-content-between align-items-center" style="border-radius:12px; font-weight:700;">
                <span><?= htmlspecialchars($p['name']) ?> — <?= bnNum((int)$p['request_limit']) ?> রিকোয়েস্ট / <?= bnNum((int)$p['duration_days']) ?> দিন</span>
                <span class="text-nowrap"><?= htmlspecialchars($currency) ?><?= bnNum(number_format((float)$p['price'], floor((float)$p['price']) == (float)$p['price'] ? 0 : 2)) ?></span>
            </a>
        <?php endforeach; ?>
        <a href="index.php#pricing" class="text-decoration-none small text-muted d-block mt-3">← হোমপেজের প্রাইসিংয়ে ফিরে যান</a>
    </div></body></html><?php
    exit;
}

$currency   = getSetting('currency_symbol', '৳');
$methods    = paymentMethods();          // এডমিন সেট করা পেমেন্ট মেথড
$instrText  = trim((string)getSetting('payment_instructions', ''));
$siteName   = getSetting('site_name', 'SmartUID API');
$error      = '';

// ফর্ম সাবমিট → অর্ডার তৈরি
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $method     = trim((string)($_POST['payment_method'] ?? ''));
    $sender     = trim((string)($_POST['sender_number'] ?? ''));
    $trxId      = strtoupper(trim((string)($_POST['transaction_id'] ?? '')));

    // মেথড কনফিগার করা থাকলে তার তালিকার ভেতরেরটিই হতে হবে;
    // না থাকলে যেকোনো লেখা চলবে (যেমন "অন্যান্য")
    if ($method === '') {
        $error = 'পেমেন্ট মেথড নির্বাচন করুন।';
    } elseif (!empty($methods) && !in_array($method, array_map(fn($m) => $m['name'], $methods), true)) {
        $error = 'পেমেন্ট মেথড নির্বাচন করুন।';
    } elseif ($sender !== '' && !preg_match('/^[0-9+\-\s]{6,20}$/', $sender)) {
        $error = 'প্রেরকের নম্বর সঠিক ফরম্যাটে লিখুন।';
    } elseif (!preg_match('/^[A-Za-z0-9]{6,30}$/', $trxId)) {
        $error = 'ট্রানজেকশন আইডি ৬-৩০ অক্ষরের (ইংরেজি/সংখ্যা) হতে হবে।';
    } else {
        // একই ট্রানজেকশন আইডি আগে জমা দিয়েছে কিনা (ডুপ্লিকেট ঠেকানো)
        $stmt = $pdo->prepare("SELECT id FROM orders WHERE client_id = ? AND transaction_id = ? LIMIT 1");
        $stmt->execute([$clientId, $trxId]);
        if ($stmt->fetch()) {
            $error = 'এই ট্রানজেকশন আইডি আগেই জমা দেওয়া হয়েছে! সঠিক আইডি দিন বা ড্যাশবোর্ডে অর্ডার স্ট্যাটাস দেখুন।';
        } else {
            $insert = $pdo->prepare("INSERT INTO orders (client_id, plan_id, plan_name, price, payment_method, sender_number, transaction_id, status)
                                     VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
            $insert->execute([
                $clientId, (int)$plan['id'], $plan['name'], $plan['price'],
                $method, $sender !== '' ? $sender : null, $trxId
            ]);
            redirect('client_dashboard.php?ordered=' . (int)$pdo->lastInsertId());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>পেমেন্ট ও চেকআউট - <?= htmlspecialchars($siteName) ?></title>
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
            -webkit-font-smoothing: antialiased;
            line-height: 1.75;
        }
        .checkout-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 22px; padding: 2.25rem; height: 100%; }
        .plan-summary { background: linear-gradient(135deg, #0f172a, #1e3a5f); border-radius: 18px; padding: 1.75rem; color: #fff; }
        .plan-price-big { font-size: 2.5rem; font-weight: 800; letter-spacing: -0.02em; }
        .sum-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px dashed #e2e8f0; font-size: 0.92rem; color: #64748b; }
        .sum-row:last-child { border-bottom: none; }
        .sum-row b { color: #0f172a; }
        .method-option {
            border: 1px solid #e2e8f0; border-radius: 14px; padding: 14px 18px;
            display: flex; align-items: center; gap: 12px; cursor: pointer;
            transition: all .2s; background: #f8fafc; margin-bottom: 10px; font-weight: 700;
        }
        .method-option:hover { border-color: #009BFF; }
        .method-option input { accent-color: #009BFF; width: 18px; height: 18px; }
        .method-option:has(input:checked) { border-color: #009BFF; background: rgba(0,155,255,0.06); }
        .method-number { font-family: 'JetBrains Mono', monospace; color: #64748b; font-weight: 500; font-size: 0.9rem; margin-left: auto; }
        .form-control-custom {
            background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px;
            padding: 0.9rem 1.15rem; font-size: 0.95rem; color: #0f172a; font-weight: 500;
        }
        .form-control-custom:focus { background-color: #fff; border-color: #009BFF; box-shadow: 0 0 0 4px rgba(0,155,255,0.1); outline: none; }
        .form-label { font-size: 0.85rem; font-weight: 700; color: #334155; margin-bottom: 0.4rem; }
        .btn-primary-custom {
            background-color: #009BFF; color: #fff; border: none; border-radius: 12px;
            font-weight: 700; padding: 0.95rem; font-size: 1rem;
        }
        .btn-primary-custom:hover { background-color: #0082d6; color: #fff; transform: translateY(-2px); }
        .alert-custom { border-radius: 12px; font-size: 0.9rem; font-weight: 600; border: none; padding: 1rem; }
        .instr-box { background: rgba(0,155,255,0.06); border: 1px solid rgba(0,155,255,0.2); border-radius: 14px; padding: 16px 20px; font-size: 0.9rem; color: #0c4a6e; }
        .step-pill { background: rgba(0,155,255,0.1); color: #009BFF; font-size: 0.75rem; font-weight: 800; padding: 4px 12px; border-radius: 50px; }
    </style>
</head>
<body>
    <?php require_once __DIR__ . '/core/header.php'; ?>

    <div class="container py-5 px-3" style="max-width: 980px;">
        <div class="d-flex align-items-center gap-2 mb-1">
            <span class="step-pill">ধাপ ২ / ২</span>
        </div>
        <h2 class="fw-bold mb-1" style="letter-spacing:-0.02em;">পেমেন্ট করে অর্ডার জমা দিন</h2>
        <p class="text-muted mb-4">পেমেন্ট শেষ করে নিচের ফর্মে তথ্য দিন — এডমিন যাচাই করে অনুমোদন দিলেই ড্যাশবোর্ডে API কী চালু হয়ে যাবে।</p>

        <div class="row g-4">
            <!-- প্ল্যান সামারি -->
            <div class="col-md-5">
                <div class="checkout-card">
                    <h6 class="fw-bold text-uppercase text-muted mb-3" style="font-size:.8rem;">অর্ডার সামারি</h6>
                    <div class="plan-summary mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span style="color:#7dd3fc; font-weight:700; font-size:.85rem;"><?= htmlspecialchars($plan['name']) ?> প্ল্যান</span>
                            <i class="bi bi-stars" style="color:#7dd3fc;"></i>
                        </div>
                        <div class="plan-price-big"><?= htmlspecialchars($currency) ?><?= bnNum(number_format((float)$plan['price'], floor((float)$plan['price']) == (float)$plan['price'] ? 0 : 2)) ?></div>
                    </div>
                    <div class="sum-row"><span>রিকোয়েস্ট লিমিট</span><b><?= bnNum(number_format((int)$plan['request_limit'])) ?> টি</b></div>
                    <div class="sum-row"><span>মেয়াদ</span><b><?= bnNum((int)$plan['duration_days']) ?> দিন</b></div>
                    <div class="sum-row"><span>অ্যাকাউন্ট</span><b><?= htmlspecialchars($client['name']) ?></b></div>
                    <div class="sum-row"><span>ইমেইল</span><b style="font-size:.85rem;"><?= htmlspecialchars($client['email']) ?></b></div>
                    <a href="index.php#pricing" class="btn w-100 mt-3" style="border:1px solid #e2e8f0; border-radius:12px; font-weight:700; color:#0f172a; background:#f8fafc;"><i class="bi bi-arrow-left me-1"></i>প্ল্যান বদলান</a>
                </div>
            </div>

            <!-- পেমেন্ট ফর্ম -->
            <div class="col-md-7">
                <div class="checkout-card">
                    <?php if ($error !== ''): ?>
                        <div class="alert alert-custom mb-4" style="background:#fef2f2; color:#ef4444;"><i class="bi bi-exclamation-circle-fill me-1"></i> <?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <h6 class="fw-bold mb-2"><i class="bi bi-wallet2 text-primary me-2"></i>১. পেমেন্ট করুন</h6>
                    <?php if (!empty($methods)): ?>
                        <div class="mb-3">
                            <?php foreach ($methods as $m): ?>
                                <label class="method-option">
                                    <input type="radio" name="m_pick" value="<?= htmlspecialchars($m['name']) ?>" onclick="pickMethod(this.value)">
                                    <i class="bi bi-phone-fill text-primary"></i>
                                    <?= htmlspecialchars($m['name']) ?>
                                    <span class="method-number"><?= htmlspecialchars($m['number']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="instr-box mb-3">
                            <i class="bi bi-info-circle me-1"></i> পেমেন্ট নম্বর কনফিগার করা নেই — এডমিনের সাথে <a href="<?= htmlspecialchars(getSetting('contact_url', '#')) ?>" target="_blank" rel="noopener" class="fw-bold text-decoration-none">যোগাযোগ করে</a> পেমেন্ট করুন।
                        </div>
                    <?php endif; ?>

                    <?php if ($instrText !== ''): ?>
                        <div class="instr-box mb-4"><i class="bi bi-journal-text me-1"></i> <?= htmlspecialchars($instrText) ?></div>
                    <?php endif; ?>

                    <h6 class="fw-bold mb-3"><i class="bi bi-receipt text-primary me-2"></i>২. অর্ডার জমা দিন</h6>
                    <form method="POST" autocomplete="off">
                        <?= csrfField() ?>
                        <div class="mb-3">
                            <label class="form-label">পেমেন্ট মেথড</label>
                            <select name="payment_method" id="pmSelect" class="form-select form-control-custom" required>
                                <option value="">— নির্বাচন করুন —</option>
                                <?php foreach ($methods as $m): ?>
                                    <option value="<?= htmlspecialchars($m['name']) ?>"><?= htmlspecialchars($m['name']) ?></option>
                                <?php endforeach; ?>
                                <?php if (empty($methods)): ?>
                                    <option value="অন্যান্য">অন্যান্য (এডমিনের সাথে কথা বলে)</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">প্রেরকের নম্বর <span class="text-muted fw-normal">(যে নম্বর থেকে টাকা পাঠিয়েছেন)</span></label>
                            <input type="tel" name="sender_number" class="form-control form-control-custom" placeholder="01712345678">
                        </div>
                        <div class="mb-4">
                            <label class="form-label">ট্রানজেকশন আইডি (TrxID)</label>
                            <div class="position-relative">
                                <i class="bi bi-hash position-absolute top-50 translate-middle-y" style="left: 1.15rem; color: #94a3b8;"></i>
                                <input type="text" name="transaction_id" class="form-control form-control-custom" style="padding-left: 2.9rem;" placeholder="যেমন: 8N7X2K9QF1" pattern="[A-Za-z0-9]{6,30}" required>
                            </div>
                            <div class="form-text" style="font-size:.78rem;">পেমেন্ট অ্যাপের SMS/হিস্টরিতে পাওয়া Transaction ID লিখুন।</div>
                        </div>
                        <button class="btn btn-primary-custom w-100 mb-2"><i class="bi bi-send-check-fill me-2"></i>অর্ডার জমা দিন</button>
                        <p class="text-center text-muted small mb-0">জমা দিলে অর্ডার "অপেক্ষমাণ" অবস্থায় যাবে — ড্যাশবোর্ডে স্ট্যাটাস দেখতে পারবেন।</p>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function pickMethod(name) {
            var sel = document.getElementById('pmSelect');
            for (var i = 0; i < sel.options.length; i++) {
                if (sel.options[i].value === name) { sel.selectedIndex = i; break; }
            }
        }
    </script>
</body>
</html>
