<?php
/**
 * ============================================================
 *  এন্ডপয়েন্ট রেফারেন্স পেজ (Endpoints Reference)
 * ------------------------------------------------------------
 *  - সাইটের সব API এন্ডপয়েন্ট, প্যারামিটার, রেসপন্স কোড
 *  - বেস URL সম্পূর্ণ ডাইনামিক — যে ডোমেইনে চলবে সেটাই দেখাবে
 * ============================================================
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/core/functions.php';
require_once __DIR__ . '/core/auth.php'; // সেশন নিরাপদে শুরু (কোনো আউটপুটের আগে — নেভবারে লগইন স্টেটের জন্য)

$siteName = getSetting('site_name', 'SmartUID API');
$apiUrl   = apiEndpointUrl();
$cleanUrl = baseUrl() . '/api/{UID}/{API_KEY}';

$endpoints = [
    [
        'method'  => 'GET',
        'name'    => 'UID রেজোলিউশন (কুয়েরি প্যারামিটার)',
        'desc'    => 'মূল এন্ডপয়েন্ট — uid ও key দুটি কুয়েরি প্যারামিটার দিয়ে প্লেয়ারের নাম বের করা হয়। সব হোস্টিংয়ে কাজ করে।',
        'path'    => $apiUrl . '?uid={UID}&key={YOUR_API_KEY}',
        'tag'     => 'প্রধান',
    ],
    [
        'method'  => 'GET',
        'name'    => 'UID রেজোলিউশন (ক্লিন URL)',
        'desc'    => 'সুন্দর ক্লিন ফরম্যাট — Apache/LiteSpeed সার্ভারে .htaccess চালু থাকলে স্বয়ংক্রিয়ভাবে কাজ করে।',
        'path'    => $cleanUrl,
        'tag'     => 'বিকল্প',
    ],
];
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>এন্ডপয়েন্ট রেফারেন্স | <?= htmlspecialchars($siteName) ?></title>
    <link rel="icon" href="<?= faviconLink() ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif+Bengali:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { background-color: #f8fafc; font-family: 'Noto Serif Bengali', serif; color: #0f172a; -webkit-font-smoothing: antialiased; line-height: 1.8; }
        code, pre, .mono { font-family: 'JetBrains Mono', monospace; }
        .page-hero { background: linear-gradient(135deg, #0f172a, #1e3a5f); padding: 72px 20px; color: #fff; }
        .page-hero h1 { font-weight: 800; letter-spacing: -0.02em; }
        .page-hero p { color: #94a3b8; max-width: 640px; }

        .ep-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 18px; overflow: hidden; margin-bottom: 24px; }
        .ep-head { padding: 20px 24px; border-bottom: 1px solid #e2e8f0; display: flex; flex-wrap: wrap; align-items: center; gap: 12px; }
        .method-label { background: #009BFF; color: #fff; padding: 4px 12px; border-radius: 8px; font-weight: 800; font-size: 0.75rem; letter-spacing: 0.05em; }
        .ep-tag { background: rgba(0,155,255,0.1); color: #009BFF; font-size: 0.72rem; font-weight: 800; padding: 4px 12px; border-radius: 50px; }
        .ep-path { background: #0f172a; color: #38bdf8; padding: 18px 24px; font-size: 0.9rem; word-break: break-all; display: flex; justify-content: space-between; align-items: center; gap: 12px; }
        .ep-body { padding: 24px; }

        .table-custom { background: #fff; border-radius: 14px; overflow: hidden; border: 1px solid #e2e8f0; }
        .table thead th { background: #f1f5f9; color: #64748b; font-size: 0.8rem; text-transform: uppercase; border: none; padding: 14px; }
        .table td { padding: 14px; border-top: 1px solid #e2e8f0; vertical-align: middle; font-size: 0.95rem; }

        .status-pill { font-weight: 700; font-size: 0.8rem; padding: 4px 12px; border-radius: 50px; display: inline-block; }
        .sp-200 { background: rgba(34,197,94,0.12); color: #16a34a; }
        .sp-4xx { background: rgba(239,68,68,0.12); color: #dc2626; }
        .info-card { border-radius: 18px; padding: 24px; height: 100%; border: 1px solid #e2e8f0; background: #fff; }
        .info-icon { width: 44px; height: 44px; border-radius: 12px; background: rgba(0,155,255,0.1); color: #009BFF; display: inline-flex; align-items: center; justify-content: center; font-size: 1.25rem; margin-bottom: 14px; }
        code.inline { background: rgba(0,155,255,0.08); color: #0077d9; padding: 3px 8px; border-radius: 6px; font-size: 0.85em; }
    </style>
</head>
<body>
<?php require_once __DIR__ . '/core/header.php'; ?>

<section class="page-hero text-center text-md-start">
    <div class="container">
        <span style="display:inline-block; background:rgba(0,155,255,0.2); color:#7dd3fc; padding:5px 14px; border-radius:50px; font-size:0.78rem; font-weight:800; margin-bottom:14px;">API REFERENCE</span>
        <h1 class="mb-2">এন্ডপয়েন্ট রেফারেন্স</h1>
        <p class="mb-0 fs-5">সব API এন্ডপয়েন্ট, প্যারামিটার, রেসপন্স ও এরর কোডের সম্পূর্ণ তালিকা। বেস URL স্বয়ংক্রিয়ভাবে আপনার ডোমেইন থেকে তৈরি হয়।</p>
    </div>
</section>

<div class="container py-5 px-3" style="max-width: 960px;">

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="info-card">
                <div class="info-icon"><i class="bi bi-globe2"></i></div>
                <h6 class="fw-bold">বেস URL (ডাইনামিক)</h6>
                <p class="text-muted small mb-0 mono"><?= e(baseUrl()) ?>/ — আপনি যে ডোমেইনে সাইট চালাবেন, সব লিংক সেই ডোমেইন থেকেই অটোমেটিক তৈরি হয়। কোডে কোনো হার্ডকোড ডোমেইন নেই।</p>
            </div>
        </div>
        <div class="col-md-6">
            <div class="info-card">
                <div class="info-icon"><i class="bi bi-shield-lock"></i></div>
                <h6 class="fw-bold">অথেনটিকেশন</h6>
                <p class="text-muted small mb-0">প্রতিটি রিকোয়েস্টে <code class="inline">key</code> প্যারামিটারে ৩২-অক্ষরের গোপন API কী পাঠাতে হয়। কী পেতে <a href="register.php">রেজিস্টার করে প্ল্যান কিনুন</a>।</p>
            </div>
        </div>
    </div>

    <h3 class="fw-bold mb-4"><i class="bi bi-terminal text-primary me-2"></i>এন্ডপয়েন্ট তালিকা</h3>

    <?php foreach ($endpoints as $ep): ?>
    <div class="ep-card">
        <div class="ep-head">
            <span class="method-label"><?= $ep['method'] ?></span>
            <strong><?= htmlspecialchars($ep['name']) ?></strong>
            <span class="ep-tag ms-auto"><?= htmlspecialchars($ep['tag']) ?></span>
        </div>
        <div class="ep-path">
            <span><?= e($ep['path']) ?></span>
            <button class="btn btn-sm btn-outline-light border-0 flex-shrink-0" onclick="copyText(this, '<?= e($ep['path']) ?>')" title="কপি"><i class="bi bi-copy"></i></button>
        </div>
        <div class="ep-body text-muted"><?= htmlspecialchars($ep['desc']) ?></div>
    </div>
    <?php endforeach; ?>

    <h3 class="fw-bold mt-5 mb-3"><i class="bi bi-braces text-primary me-2"></i>রিকোয়েস্ট প্যারামিটার</h3>
    <div class="table-custom">
        <table class="table mb-0">
            <thead><tr><th>প্যারামিটার</th><th>আবশ্যক</th><th>টাইপ</th><th>বর্ণনা</th></tr></thead>
            <tbody>
                <tr><td><code class="inline">uid</code></td><td><span class="text-danger fw-bold">হ্যাঁ</span></td><td>Integer</td><td>ফ্রি ফায়ারের সাংখ্যিক প্লেয়ার ID (শুধু ডিজিট, ৫-১২ অক্ষর)।</td></tr>
                <tr><td><code class="inline">key</code></td><td><span class="text-danger fw-bold">হ্যাঁ</span></td><td>String</td><td>আপনার ৩২-অক্ষরের গোপন API কী (আপনার ড্যাশবোর্ডে পাওয়া যায়)।</td></tr>
            </tbody>
        </table>
    </div>

    <h3 class="fw-bold mt-5 mb-3"><i class="bi bi-arrow-left-right text-primary me-2"></i>রেসপন্স ফরম্যাট</h3>
    <p class="text-muted">সব রেসপন্স <code class="inline">application/json</code>। সফল হলে <code class="inline">status: true</code> + <code class="inline">data</code> অবজেক্ট; ব্যর্থ হলে <code class="inline">status: false</code> + <code class="inline">message</code>।</p>
    <div class="row g-3">
        <div class="col-md-6">
            <div class="ep-card mb-0">
                <div class="ep-head"><span class="status-pill sp-200">সফল</span><strong>status: true</strong></div>
                <div class="ep-body p-0"><pre class="m-0" style="background:#0f172a; color:#e2e8f0; padding:20px 24px; border-radius:0;"><code>{
  "status": true,
  "data": {
    "username": "PlayerName",
    "developer": "SmartUID API"
  }
}</code></pre></div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="ep-card mb-0">
                <div class="ep-head"><span class="status-pill sp-4xx">ব্যর্থ</span><strong>status: false</strong></div>
                <div class="ep-body p-0"><pre class="m-0" style="background:#0f172a; color:#e2e8f0; padding:20px 24px; border-radius:0;"><code>{
  "status": false,
  "message": "Invalid API Key"
}</code></pre></div>
            </div>
        </div>
    </div>

    <h3 class="fw-bold mt-5 mb-3"><i class="bi bi-exclamation-triangle text-warning me-2"></i>এরর মেসেজ ও কারণ</h3>
    <div class="table-custom">
        <table class="table mb-0">
            <thead><tr><th>message</th><th>কারণ ও সমাধান</th></tr></thead>
            <tbody>
                <tr><td><code class="inline">Missing UID or API Key</code></td><td>uid বা key প্যারামিটার পাঠানো হয়নি — দুটোই যুক্ত করুন।</td></tr>
                <tr><td><code class="inline">Invalid UID</code></td><td>UID সংখ্যা নয় — শুধু ডিজিট পাঠান।</td></tr>
                <tr><td><code class="inline">Invalid API Key</code></td><td>কী সিস্টেমে নেই বা ভুল — ড্যাশবোর্ড থেকে কী আবার কপি করুন।</td></tr>
                <tr><td><code class="inline">API Key is blocked</code></td><td>কী এডমিন কর্তৃক ব্লক করা হয়েছে — সাপোর্টে যোগাযোগ করুন।</td></tr>
                <tr><td><code class="inline">API Key has expired</code></td><td>মেয়াদ শেষ — নতুন প্ল্যান কিনুন।</td></tr>
                <tr><td><code class="inline">Request limit reached</code></td><td>বরাদ্দকৃত সব রিকোয়েস্ট শেষ — নতুন প্ল্যান কিনে নতুন কী নিন।</td></tr>
                <tr><td><code class="inline">UID not found or Source API error</code></td><td>এই UID-এর প্লেয়ার পাওয়া যায়নি বা সোর্স সার্ভারে সমস্যা — কিছুক্ষণ পর আবার চেষ্টা করুন।</td></tr>
                <tr><td><code class="inline">API is under maintenance...</code></td><td>সিস্টেম রক্ষণাবেক্ষণ মোডে আছে — অস্থায়ী, কিছুক্ষণ পরে চেষ্টা করুন।</td></tr>
            </tbody>
        </table>
    </div>

    <div class="mt-5 p-4 rounded-4 d-flex flex-wrap justify-content-between align-items-center gap-3" style="background: rgba(0,155,255,0.07); border: 1px solid rgba(0,155,255,0.2);">
        <div>
            <h5 class="fw-bold mb-1">লাইভে পরীক্ষা করে দেখুন</h5>
            <p class="text-muted small mb-0">প্লেগ্রাউন্ড পেজ থেকে সরাসরি ব্রাউজারেই API কল চালিয়ে রেসপন্স দেখুন।</p>
        </div>
        <div class="d-flex gap-2">
            <a href="playground.php" class="btn btn-primary" style="background:#009BFF; border:none; border-radius:12px; font-weight:700;"><i class="bi bi-play-circle me-1"></i>প্লেগ্রাউন্ড</a>
            <a href="docs.php" class="btn" style="border:1px solid #cbd5e1; border-radius:12px; font-weight:700; color:#0f172a;">ডকুমেন্টেশন</a>
        </div>
    </div>
</div>

<footer class="py-4 text-center text-muted border-top bg-white">
    <p class="small mb-0">&copy; <?= bnNum(date('Y')) ?> <strong><?= htmlspecialchars($siteName) ?></strong>. সর্বস্বত্ব সংরক্ষিত।</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function copyText(btn, txt) {
        navigator.clipboard.writeText(txt).then(function () {
            var old = btn.innerHTML;
            btn.innerHTML = '<i class="bi bi-check2"></i>';
            setTimeout(function () { btn.innerHTML = old; }, 1500);
        });
    }
</script>
</body>
</html>
