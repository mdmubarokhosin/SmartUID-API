<?php
/**
 * ============================================================
 *  ক্লায়েন্ট ড্যাশবোর্ড (Client Dashboard)
 * ------------------------------------------------------------
 *  দুটি ভিউ:
 *  ১. অ্যাকাউন্ট ভিউ (client_account_id সেশন): সব API কী,
 *     লাইভ চার্ট (Chart.js), অর্ডার স্ট্যাটাস, নতুন প্ল্যান কেনা
 *  ২. কী-ভিউ (client_key_id সেশন): ম্যানুয়াল তৈরি কী যার
 *     একাউন্ট নেই — শুধু সেই কী-এর স্ট্যাট ও লগ
 * ============================================================
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/core/functions.php';
require_once __DIR__ . '/core/auth.php';

// লগআউট (POST ফর্মে — GET লিংকে নয়, CSRF সুরক্ষাসহ)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['client_logout'])) {
    $_SESSION = [];
    session_destroy();
    redirect('client_login.php');
}

// ---- অথেনটিকেশন ----
$accountMode = isset($_SESSION['client_account_id']);
$keyMode     = isset($_SESSION['client_key_id']);

if (!$accountMode && !$keyMode) {
    redirect('client_login.php');
}

$siteName = getSetting('site_name', 'SmartUID API');
$notice   = trim((string)getSetting('notice_text', ''));
$currency = getSetting('currency_symbol', '৳');
$client   = null;
$keys     = [];   // অ্যাকাউন্টের সব API কী (users টেবিলের রো)
$orders   = [];   // অ্যাকাউন্টের সব অর্ডার

if ($accountMode) {
    $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ? LIMIT 1");
    $stmt->execute([(int)$_SESSION['client_account_id']]);
    $client = $stmt->fetch();
    if (!$client) {
        $_SESSION = [];
        session_destroy();
        redirect('client_login.php');
    }
    if ($client['status'] === 'blocked') {
        http_response_code(403);
        die('<div style="font-family:sans-serif;text-align:center;padding:60px 20px;"><h2>অ্যাকাউন্ট ব্লকড</h2><p>আপনার অ্যাকাউন্ট ব্লক করা হয়েছে। সাপোর্টে যোগাযোগ করুন।</p><a href="client_dashboard.php?logout=1">লগআউট</a></div>');
    }

    // সব কী আনা (পুরনো কী অ্যাকাউন্টে লিংক করা না থাকলে ইমেইল-নাম মিলিয়েও না — শুধু client_id)
    $stmt = $pdo->prepare("SELECT * FROM users WHERE client_id = ? ORDER BY id DESC");
    $stmt->execute([(int)$client['id']]);
    $keys = $stmt->fetchAll();

    // সব অর্ডার আনা
    $stmt = $pdo->prepare("SELECT o.*, p.name AS plan_name_now FROM orders o LEFT JOIN plans p ON p.id = o.plan_id WHERE o.client_id = ? ORDER BY o.id DESC LIMIT 20");
    $stmt->execute([(int)$client['id']]);
    $orders = $stmt->fetchAll();
}

// দেখানোর প্রাইমারি কী (অ্যাকাউন্টের প্রথম/নতুন কী, বা কী-ভিউয়ের কী)
if ($accountMode) {
    $primaryKey = $keys[0] ?? null;
} else {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([(int)$_SESSION['client_key_id']]);
    $primaryKey = $stmt->fetch() ?: null;
}

// চার্ট ডেটা — শেষ ১৪ দিনের সফল রিকোয়েস্ট (প্রাইমারি কী ভিত্তিক)
$chartLabels = [];
$chartData   = [];
if ($primaryKey) {
    $stmt = $pdo->prepare("SELECT DATE(created_at) AS d, COUNT(*) AS c
                           FROM api_logs
                           WHERE user_id = ? AND response_status = 'success'
                             AND created_at >= (CURDATE() - INTERVAL 13 DAY)
                           GROUP BY DATE(created_at)");
    $stmt->execute([(int)$primaryKey['id']]);
    $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    $monthsBn = [1 => 'জানু', 'ফেব্রু', 'মার্চ', 'এপ্রি', 'মে', 'জুন', 'জুলা', 'আগ', 'সেপ্ট', 'অক্টো', 'নভে', 'ডিসে'];
    for ($i = 13; $i >= 0; $i--) {
        $ts = strtotime("-{$i} days");
        $d  = date('Y-m-d', $ts);
        $chartLabels[] = bnNum(date('j', $ts)) . ' ' . $monthsBn[(int)date('n', $ts)];
        $chartData[]   = (int)($rows[$d] ?? 0);
    }
}

// সাম্প্রতিক লগ (প্রাইমারি কী)
$logs = [];
if ($primaryKey) {
    $stmt = $pdo->prepare("SELECT * FROM api_logs WHERE user_id = ? ORDER BY id DESC LIMIT 10");
    $stmt->execute([(int)$primaryKey['id']]);
    $logs = $stmt->fetchAll();
}

// স্ট্যাট হিসাব (প্রাইমারি কী)
if ($primaryKey) {
    $limit = (int)$primaryKey['request_limit'];
    $used  = (int)$primaryKey['used_requests'];
    $remaining = max(0, $limit - $used);
    $usage_percent = ($limit > 0) ? round(($used / $limit) * 100, 1) : 0;
    if ($usage_percent > 100) $usage_percent = 100;
    $progress_color = $usage_percent > 90 ? 'bg-danger' : ($usage_percent > 70 ? 'bg-warning' : 'bg-primary');
    $keyStatusColor = $primaryKey['status'] === 'active' ? 'success' : 'danger';
    $keyStatusLabel = $primaryKey['status'] === 'active' ? 'কী সক্রিয়' : 'কী ব্লকড';
    $days_left = (strtotime($primaryKey['expiry_date'] . ' 23:59:59') - time()) / (60 * 60 * 24);
    $days_text = $days_left > 0 ? bnNum(ceil($days_left)) . " দিন বাকি" : "মেয়াদ শেষ";
    $days_color = $days_left > 5 ? "text-success" : "text-danger";
}

$orderStatusMap = [
    'pending'  => ['অপেক্ষমাণ', 'warning'],
    'approved' => ['অনুমোদিত', 'success'],
    'rejected' => ['বাতিল', 'danger'],
];

$welcomeMsg = isset($_GET['welcome']) ? 'স্বাগতম! আপনার অ্যাকাউন্ট তৈরি হয়েছে — এখন প্রাইসিং প্ল্যান কিনে API শুরু করুন।' : '';
$orderedMsg = isset($_GET['ordered']) ? 'আপনার অর্ডার সফলভাবে জমা হয়েছে! এডমিন পেমেন্ট যাচাই করে অনুমোদন দিলেই এখানে API কী দেখা যাবে।' : '';
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ক্লায়েন্ট ড্যাশবোর্ড - <?= htmlspecialchars($siteName) ?></title>
    <link rel="icon" href="<?= faviconLink() ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif+Bengali:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --primary-color: #009BFF;
            --bg-light: #f8fafc;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
            --card-bg: #ffffff;
        }
        body {
            background-color: var(--bg-light);
            font-family: 'Noto Serif Bengali', serif;
            color: var(--text-main);
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
            line-height: 1.75;
        }
        .dashboard-card {
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 1.5rem;
            height: 100%;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02);
            transition: transform .2s ease, box-shadow .2s ease;
            word-wrap: break-word;
        }
        .dashboard-card:hover { transform: translateY(-2px); box-shadow: 0 10px 15px -3px rgba(0,0,0,0.05); }
        .card-icon {
            width: 48px; height: 48px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.5rem; margin-bottom: 1rem;
        }
        .icon-primary { background: rgba(0,155,255,0.1); color: var(--primary-color); }
        .icon-success { background: rgba(16,185,129,0.1); color: #10b981; }
        .icon-warning { background: rgba(245,158,11,0.1); color: #f59e0b; }
        .icon-purple  { background: rgba(139,92,246,0.1); color: #8b5cf6; }
        .stat-value { font-weight: 800; font-size: calc(1.5rem + 1vw); letter-spacing: -0.02em; margin-bottom: .25rem; }
        .stat-label { color: var(--text-muted); font-size: .875rem; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; }
        .api-key-box {
            background-color: #f1f5f9; border: 1px dashed #cbd5e1; border-radius: 12px;
            padding: 1rem; display: flex; flex-direction: row; align-items: center;
            justify-content: space-between; margin-top: 1rem; gap: 10px;
        }
        .api-key-text {
            font-family: 'JetBrains Mono', monospace; font-weight: 500; font-size: .9rem;
            letter-spacing: .5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        @media (max-width: 576px) {
            .api-key-box { flex-direction: column; align-items: stretch; }
            .api-key-text { white-space: normal; word-break: break-all; text-align: center; }
        }
        .table-responsive { border-radius: 12px; overflow-x: auto; -webkit-overflow-scrolling: touch; }
        .table-custom { margin-bottom: 0; min-width: 600px; }
        .table-custom th {
            font-weight: 600; text-transform: uppercase; font-size: .75rem; letter-spacing: .05em;
            color: var(--text-muted); border-bottom: 2px solid var(--border-color);
            padding: 1rem; background-color: var(--bg-light);
        }
        .table-custom td { padding: 1rem; vertical-align: middle; border-bottom: 1px solid var(--border-color); font-size: .95rem; color: #334155; }
        code { font-family: 'JetBrains Mono', monospace; background: rgba(0,155,255,0.1); color: var(--primary-color); padding: 4px 8px; border-radius: 6px; font-size: .85rem; }
        .progress-custom { height: 10px; border-radius: 10px; background-color: #e2e8f0; overflow: hidden; margin-top: 1rem; }
        .badge-custom { padding: 6px 12px; border-radius: 6px; font-weight: 600; font-size: .75rem; letter-spacing: .05em; }
        .chart-wrap { position: relative; height: 300px; }
        @media (max-width: 576px) { .chart-wrap { height: 240px; } }
        .welcome-hero { background: linear-gradient(135deg, #0f172a, #1e3a5f); border-radius: 20px; padding: 2rem; color: #fff; }
        .welcome-hero .hi { font-size: 1.4rem; font-weight: 800; }
        .order-badge-pending  { background: rgba(245,158,11,.12); color: #d97706; }
        .order-badge-approved { background: rgba(16,185,129,.12); color: #059669; }
        .order-badge-rejected { background: rgba(239,68,68,.12);  color: #dc2626; }
        .status-chip { font-weight: 700; font-size: .78rem; padding: 5px 14px; border-radius: 50px; display: inline-block; }
    </style>
</head>
<body>

    <?php require_once __DIR__ . '/core/header.php'; ?>

    <div class="container py-4 py-md-5 px-3" style="max-width: 1140px;">

        <?php if ($welcomeMsg !== ''): ?>
            <div class="alert alert-success d-flex align-items-center gap-2 border-0 rounded-4">
                <i class="bi bi-check-circle-fill fs-5"></i> <div><?= htmlspecialchars($welcomeMsg) ?></div>
            </div>
        <?php endif; ?>
        <?php if ($orderedMsg !== ''): ?>
            <div class="alert alert-warning d-flex align-items-center gap-2 border-0 rounded-4">
                <i class="bi bi-hourglass-split fs-5"></i> <div><?= htmlspecialchars($orderedMsg) ?></div>
            </div>
        <?php endif; ?>

        <!-- ওয়েলকাম হিরো -->
        <div class="welcome-hero mb-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <div class="hi"><i class="bi bi-hand-thumbs-up-fill me-2" style="color:#60a5fa;"></i><?= $accountMode ? 'স্বাগতম, ' . htmlspecialchars($client['name']) : 'আপনার API স্ট্যাটাস' ?></div>
                    <div class="mt-1" style="color:#94a3b8; font-size:.92rem;">
                        <?= $accountMode ? htmlspecialchars($client['email']) : 'ম্যানুয়াল কী সেশন' ?>
                        <?php if ($accountMode && $client['last_login']): ?> · শেষ লগইন: <?= bnDate($client['last_login'], true) ?><?php endif; ?>
                    </div>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <a href="index.php#pricing" class="btn btn-sm" style="background:#009BFF; color:#fff; border-radius:10px; font-weight:700;"><i class="bi bi-cart-plus me-1"></i> নতুন প্ল্যান কিনুন</a>
                    <form method="POST" class="m-0" onsubmit="return confirm('আপনি কি লগআউট করতে চান?');">
                        <?= csrfField() ?>
                        <button type="submit" name="client_logout" value="1" class="btn btn-sm" style="background:rgba(239,68,68,.15); color:#fca5a5; border:1px solid rgba(239,68,68,.3); border-radius:10px; font-weight:700;"><i class="bi bi-box-arrow-right me-1"></i> লগআউট</button>
                    </form>
                </div>
            </div>
        </div>

        <?php if ($notice !== ''): ?>
        <div class="alert alert-info d-flex align-items-center gap-2 border-0 rounded-4" style="background-color: rgba(0,155,255,0.08); color: #0c77c2;">
            <i class="bi bi-megaphone-fill fs-5"></i> <div><?= htmlspecialchars($notice) ?></div>
        </div>
        <?php endif; ?>

        <?php if ($accountMode && empty($keys)): ?>
        <!-- কোনো কী নেই — কেনার গাইড -->
        <div class="dashboard-card text-center py-5 mb-4">
            <i class="bi bi-key text-secondary opacity-50" style="font-size:3rem;"></i>
            <h4 class="fw-bold mt-3">এখনো কোনো API কী নেই</h4>
            <p class="text-muted mb-4" style="max-width:480px; margin-inline:auto;">প্রাইসিং প্ল্যান কিনলেই এখানে আপনার ব্যক্তিগত API কী তৈরি হয়ে যাবে। পেমেন্ট করে ট্রানজেকশন আইডি জমা দিন — অনুমোদনের পর কী সাথে সাথে দেখা যাবে।</p>
            <a href="index.php#pricing" class="btn btn-primary px-4 py-2" style="background:#009BFF; border:none; border-radius:12px; font-weight:700;"><i class="bi bi-cart-plus me-2"></i>প্ল্যান কিনুন</a>
        </div>
        <?php endif; ?>

        <?php if ($primaryKey): ?>
        <!-- প্রাইমারি কী বক্স -->
        <div class="dashboard-card mb-4">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-3 gap-2">
                <h5 class="fw-bold m-0"><i class="bi bi-key-fill text-primary me-2"></i> আপনার গোপন API কী</h5>
                <div class="d-flex gap-2 flex-wrap">
                    <a href="docs.php" class="btn btn-sm btn-outline-primary" style="border-radius:8px; font-weight:600;">ডকুমেন্টেশন</a>
                    <a href="playground.php" class="btn btn-sm btn-outline-success" style="border-radius:8px; font-weight:600;">প্লেগ্রাউন্ড টেস্ট</a>
                </div>
            </div>
            <p class="text-muted small mb-0">রিকোয়েস্ট অথেনটিকেট করতে এই কী ব্যবহার করুন। এটি প্রকাশ্যে শেয়ার করবেন না।</p>
            <div class="api-key-box">
                <span class="api-key-text" id="apiKeyText"><?= htmlspecialchars($primaryKey['api_key']) ?></span>
                <button class="btn btn-primary btn-sm flex-shrink-0" onclick="copyApiKey()" id="copyBtn" style="border-radius:8px; font-weight:600;">
                    <i class="bi bi-clipboard"></i> কপি
                </button>
            </div>
            <?php if ($accountMode && count($keys) > 1): ?>
            <p class="text-muted small mt-3 mb-0"><i class="bi bi-layers me-1"></i> আপনার মোট <?= bnNum(count($keys)) ?> টি কী আছে। সব কী নিচের তালিকায়।</p>
            <?php endif; ?>
        </div>

        <!-- স্ট্যাট কার্ড -->
        <div class="row g-3 g-md-4 mb-4">
            <div class="col-12 col-md-4">
                <div class="dashboard-card">
                    <div class="card-icon icon-primary"><i class="bi bi-bar-chart-fill"></i></div>
                    <div class="stat-value"><?= bnNum(number_format($used)) ?></div>
                    <div class="stat-label">ব্যবহৃত রিকোয়েস্ট</div>
                    <div class="progress-custom">
                        <div class="progress-bar <?= $progress_color ?>" role="progressbar" style="width: <?= $usage_percent ?>%"></div>
                    </div>
                    <div class="text-muted small mt-2 fw-semibold text-end"><?= bnNum($usage_percent) ?>% ব্যবহৃত</div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="dashboard-card">
                    <div class="card-icon icon-success"><i class="bi bi-layers-fill"></i></div>
                    <div class="stat-value"><?= bnNum(number_format($remaining)) ?></div>
                    <div class="stat-label">অবশিষ্ট কোটা</div>
                    <div class="text-muted small mt-3 fw-semibold"><i class="bi bi-info-circle me-1"></i> মোট <?= bnNum(number_format($limit)) ?> লিমিটের মধ্যে</div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="dashboard-card">
                    <div class="card-icon icon-warning"><i class="bi bi-calendar-event-fill"></i></div>
                    <div class="stat-value" style="font-size:1.5rem; margin-top:.5rem;"><?= bnDate($primaryKey['expiry_date']) ?></div>
                    <div class="stat-label mt-2">মেয়াদের তারিখ</div>
                    <div class="small mt-3 fw-bold <?= $days_color ?>"><i class="bi bi-clock-history me-1"></i> <?= $days_text ?></div>
                </div>
            </div>
        </div>

        <!-- লাইভ চার্ট (Chart.js) -->
        <div class="dashboard-card mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <h5 class="fw-bold m-0"><i class="bi bi-graph-up-arrow text-primary me-2"></i> শেষ ১৪ দিনের ব্যবহার</h5>
                <span class="status-chip <?= $primaryKey['status'] === 'active' ? 'order-badge-approved' : 'order-badge-rejected' ?>">
                    <i class="bi bi-record-circle-fill me-1"></i> <?= $keyStatusLabel ?>
                </span>
            </div>
            <div class="chart-wrap">
                <canvas id="usageChart"></canvas>
            </div>
        </div>

        <?php endif; ?>

        <?php if ($accountMode): ?>

        <!-- সব API কী তালিকা -->
        <?php if (count($keys) > 1): ?>
        <div class="dashboard-card p-0 overflow-hidden mb-4">
            <div class="p-3 p-md-4 border-bottom d-flex justify-content-between align-items-center bg-white">
                <h5 class="fw-bold m-0"><i class="bi bi-collection text-primary me-2"></i> আমার সব API কী</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-custom">
                    <thead><tr><th class="ps-4">কী</th><th>লিমিট</th><th>ব্যবহৃত</th><th>মেয়াদ</th><th class="pe-4">স্ট্যাটাস</th></tr></thead>
                    <tbody>
                        <?php foreach ($keys as $k): $kDays = (strtotime($k['expiry_date'] . ' 23:59:59') - time()) > 0; ?>
                        <tr>
                            <td class="ps-4"><code><?= htmlspecialchars(mb_substr($k['api_key'], 0, 10)) ?>…</code></td>
                            <td><?= bnNum(number_format((int)$k['request_limit'])) ?></td>
                            <td><?= bnNum(number_format((int)$k['used_requests'])) ?></td>
                            <td><?= bnDate($k['expiry_date']) ?></td>
                            <td class="pe-4">
                                <span class="status-chip <?= ($k['status'] === 'active' && $kDays) ? 'order-badge-approved' : 'order-badge-rejected' ?>">
                                    <?= ($k['status'] === 'active' && $kDays) ? 'সক্রিয়' : 'নিষ্ক্রিয়' ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- অর্ডার হিস্টরি -->
        <div class="dashboard-card p-0 overflow-hidden mb-4">
            <div class="p-3 p-md-4 border-bottom d-flex flex-column flex-sm-row justify-content-between align-items-sm-center bg-white gap-2">
                <h5 class="fw-bold m-0"><i class="bi bi-receipt text-primary me-2"></i> আমার অর্ডার / পেমেন্ট</h5>
                <a href="index.php#pricing" class="btn btn-sm btn-primary" style="background:#009BFF; border:none; border-radius:8px; font-weight:600;"><i class="bi bi-plus-lg me-1"></i>নতুন অর্ডার</a>
            </div>
            <div class="table-responsive">
                <table class="table table-custom">
                    <thead>
                        <tr>
                            <th class="ps-4">প্ল্যান</th>
                            <th>মূল্য</th>
                            <th>পেমেন্ট মেথড</th>
                            <th>TrxID</th>
                            <th>স্ট্যাটাস</th>
                            <th class="pe-4">তারিখ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)): ?>
                            <tr><td colspan="6" class="text-center py-5 text-muted fw-semibold">
                                <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary opacity-50"></i>
                                এখনো কোনো অর্ডার নেই — প্রাইসিং থেকে প্ল্যান কিনুন।
                            </td></tr>
                        <?php else: foreach ($orders as $o): $st = $orderStatusMap[$o['status']] ?? [$o['status'], 'secondary']; ?>
                            <tr>
                                <td class="ps-4 fw-bold"><?= htmlspecialchars($o['plan_name'] ?: ($o['plan_name_now'] ?? '—')) ?></td>
                                <td><?= htmlspecialchars($currency) ?><?= bnNum(number_format((float)$o['price'], floor((float)$o['price']) == (float)$o['price'] ? 0 : 2)) ?></td>
                                <td><?= htmlspecialchars($o['payment_method']) ?></td>
                                <td><code><?= htmlspecialchars($o['transaction_id']) ?></code></td>
                                <td>
                                    <span class="status-chip order-badge-<?= $o['status'] ?>"><?= htmlspecialchars($st[0]) ?></span>
                                    <?php if ($o['status'] === 'rejected' && !empty($o['admin_note'])): ?>
                                        <div class="small text-danger mt-1"><i class="bi bi-info-circle me-1"></i><?= htmlspecialchars($o['admin_note']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="pe-4 text-muted small"><?= bnDate($o['created_at'], true) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($primaryKey): ?>
        <!-- সাম্প্রতিক অ্যাক্টিভিটি -->
        <div class="dashboard-card p-0 overflow-hidden mb-4">
            <div class="p-3 p-md-4 border-bottom d-flex flex-column flex-sm-row justify-content-between align-items-sm-center bg-white gap-2">
                <h5 class="fw-bold m-0"><i class="bi bi-activity text-primary me-2"></i> সাম্প্রতিক অ্যাক্টিভিটি</h5>
                <span class="text-muted small fw-semibold">সর্বশেষ ১০টি রিকোয়েস্ট</span>
            </div>
            <div class="table-responsive">
                <table class="table table-custom">
                    <thead>
                        <tr>
                            <th class="ps-4">যাচাইকৃত UID</th>
                            <th>ফলাফল</th>
                            <th>IP অ্যাড্রেস</th>
                            <th class="text-end pe-4">সময়</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($logs)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-5 text-muted fw-semibold">
                                    <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary opacity-50"></i>
                                    এখনো কোনো API রিকোয়েস্ট করা হয়নি।
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach($logs as $log): ?>
                            <tr>
                                <td class="ps-4"><code><?= htmlspecialchars($log['uid']) ?></code></td>
                                <td>
                                    <?php if ($log['response_status'] === 'success'): ?>
                                        <span class="status-chip order-badge-approved">সফল</span>
                                    <?php else: ?>
                                        <span class="status-chip order-badge-rejected"><?= htmlspecialchars($log['response_status']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span style="font-family:'JetBrains Mono',monospace; font-size:.85rem; color:var(--text-muted);">
                                        <?= htmlspecialchars($log['ip_address'] ?? '—') ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4 text-muted small fw-medium">
                                    <?= bnDate($log['created_at'], true) ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- কুইক লিংক -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-md-4">
                <div class="dashboard-card text-center">
                    <div class="card-icon icon-primary mx-auto"><i class="bi bi-book"></i></div>
                    <h6 class="fw-bold">ডকুমেন্টেশন</h6>
                    <p class="text-muted small mb-3">সম্পূর্ণ API রেফারেন্স ও রেসপন্স ফরম্যাট।</p>
                    <a href="docs.php" class="btn btn-sm btn-outline-primary" style="border-radius:10px; font-weight:700;">পড়ুন</a>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="dashboard-card text-center">
                    <div class="card-icon icon-purple mx-auto"><i class="bi bi-map"></i></div>
                    <h6 class="fw-bold">ব্যবহার গাইড</h6>
                    <p class="text-muted small mb-3">ধাপে ধাপে ইন্টিগ্রেশন ও কোড উদাহরণ।</p>
                    <a href="guide.php" class="btn btn-sm btn-outline-primary" style="border-radius:10px; font-weight:700;">দেখুন</a>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="dashboard-card text-center">
                    <div class="card-icon icon-warning mx-auto"><i class="bi bi-headset"></i></div>
                    <h6 class="fw-bold">সাপোর্ট</h6>
                    <p class="text-muted small mb-3">যেকোনো সমস্যায় এডমিনের সাথে যোগাযোগ করুন।</p>
                    <a href="<?= htmlspecialchars(getSetting('contact_url', '#')) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary" style="border-radius:10px; font-weight:700;">যোগাযোগ</a>
                </div>
            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        function copyApiKey() {
            var apiKeyText = document.getElementById("apiKeyText").innerText;
            navigator.clipboard.writeText(apiKeyText).then(function() {
                var btn = document.getElementById("copyBtn");
                var originalHtml = btn.innerHTML;
                btn.innerHTML = '<i class="bi bi-check2"></i> কপি হয়েছে!';
                btn.classList.remove('btn-primary');
                btn.classList.add('btn-success');
                setTimeout(function() {
                    btn.innerHTML = originalHtml;
                    btn.classList.remove('btn-success');
                    btn.classList.add('btn-primary');
                }, 2000);
            });
        }

        <?php if ($primaryKey): ?>
        // Chart.js — শেষ ১৪ দিনের ব্যবহারের গ্রাফ
        new Chart(document.getElementById('usageChart'), {
            type: 'line',
            data: {
                labels: <?= json_encode($chartLabels, JSON_UNESCAPED_UNICODE) ?>,
                datasets: [{
                    label: 'সফল রিকোয়েস্ট',
                    data: <?= json_encode($chartData) ?>,
                    borderColor: '#009BFF',
                    backgroundColor: 'rgba(0,155,255,0.12)',
                    fill: true,
                    tension: 0.35,
                    pointRadius: 3,
                    pointBackgroundColor: '#009BFF',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } },
                    x: { grid: { display: false }, ticks: { maxTicksLimit: 8 } }
                }
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>
