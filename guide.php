<?php
/**
 * ============================================================
 *  ব্যবহার গাইড (Usage Guide)
 * ------------------------------------------------------------
 *  - ধাপে ধাপে: অ্যাকাউন্ট খোলা → প্ল্যান কেনা → কী নেওয়া →
 *    API কল → এরর হ্যান্ডলিং → বেস্ট প্র্যাকটিস
 *  - PHP / JavaScript / Python রেডি কোড (বেস URL ডাইনামিক)
 * ============================================================
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/core/functions.php';
require_once __DIR__ . '/core/auth.php'; // সেশন নিরাপদে শুরু (কোনো আউটপুটের আগে — নেভবারে লগইন স্টেটের জন্য)

$siteName = getSetting('site_name', 'SmartUID API');
$apiUrl   = apiEndpointUrl();
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ব্যবহার গাইড | <?= htmlspecialchars($siteName) ?></title>
    <link rel="icon" href="<?= faviconLink() ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif+Bengali:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { background-color: #f8fafc; font-family: 'Noto Serif Bengali', serif; color: #0f172a; -webkit-font-smoothing: antialiased; line-height: 1.85; }
        .page-hero { background: linear-gradient(135deg, #0f172a, #1e3a5f); padding: 72px 20px; color: #fff; }
        .page-hero h1 { font-weight: 800; letter-spacing: -0.02em; }
        .page-hero p { color: #94a3b8; max-width: 640px; }

        .guide-nav { position: sticky; top: 86px; }
        .guide-nav .nav-link { color: #64748b; font-weight: 600; padding: 10px 16px; border-radius: 10px; margin-bottom: 4px; display: flex; align-items: center; gap: 10px; }
        .guide-nav .nav-link i { font-size: 1.05rem; }
        .guide-nav .nav-link:hover { background: rgba(0,155,255,0.08); color: #009BFF; }

        .step-block { background: #fff; border: 1px solid #e2e8f0; border-radius: 18px; padding: 28px; margin-bottom: 24px; scroll-margin-top: 90px; }
        .step-head { display: flex; align-items: center; gap: 14px; margin-bottom: 14px; }
        .step-badge { min-width: 42px; height: 42px; border-radius: 12px; background: rgba(0,155,255,0.1); color: #009BFF; font-weight: 800; font-size: 1.15rem; display: inline-flex; align-items: center; justify-content: center; }
        pre { background: #0f172a; color: #e2e8f0; border-radius: 14px; padding: 20px 24px; font-family: 'JetBrains Mono', monospace; font-size: 0.88rem; white-space: pre-wrap; word-break: break-all; }
        code.inline { background: rgba(0,155,255,0.08); color: #0077d9; padding: 3px 8px; border-radius: 6px; font-size: 0.85em; font-family: 'JetBrains Mono', monospace; }
        .tip-box { border-radius: 14px; padding: 16px 20px; font-size: 0.92rem; margin-top: 14px; }
        .tip-warn { background: rgba(245,158,11,0.08); border: 1px solid rgba(245,158,11,0.25); color: #92400e; }
        .tip-info { background: rgba(0,155,255,0.06); border: 1px solid rgba(0,155,255,0.2); color: #0c4a6e; }
        .tip-ok { background: rgba(34,197,94,0.07); border: 1px solid rgba(34,197,94,0.25); color: #166534; }
        .lang-tab { font-family: 'JetBrains Mono', monospace; font-weight: 600; }
        .nav-pills .nav-link { color: #64748b; border-radius: 10px; font-size: 0.88rem; }
        .nav-pills .nav-link.active { background: #009BFF; }
        @media (max-width: 991px) { .guide-nav { position: static; } }
    </style>
</head>
<body>
<?php require_once __DIR__ . '/core/header.php'; ?>

<section class="page-hero text-center text-md-start">
    <div class="container">
        <span style="display:inline-block; background:rgba(0,155,255,0.2); color:#7dd3fc; padding:5px 14px; border-radius:50px; font-size:0.78rem; font-weight:800; margin-bottom:14px;">STEP BY STEP</span>
        <h1 class="mb-2">ব্যবহার গাইড</h1>
        <p class="mb-0 fs-5">অ্যাকাউন্ট খোলা থেকে শুরু করে প্রোডাকশনে API ইন্টিগ্রেশন — পুরো প্রক্রিয়া ধাপে ধাপে, কোড উদাহরণসহ।</p>
    </div>
</section>

<div class="container py-5 px-3">
    <div class="row g-4">
        <div class="col-lg-3 d-none d-lg-block">
            <nav class="guide-nav nav flex-column p-3 bg-white border rounded-4">
                <a class="nav-link" href="#step1"><i class="bi bi-1-circle-fill"></i> অ্যাকাউন্ট খুলুন</a>
                <a class="nav-link" href="#step2"><i class="bi bi-2-circle-fill"></i> প্ল্যান কিনুন</a>
                <a class="nav-link" href="#step3"><i class="bi bi-3-circle-fill"></i> কী সংগ্রহ করুন</a>
                <a class="nav-link" href="#step4"><i class="bi bi-4-circle-fill"></i> প্রথম কল</a>
                <a class="nav-link" href="#step5"><i class="bi bi-5-circle-fill"></i> কোড উদাহরণ</a>
                <a class="nav-link" href="#step6"><i class="bi bi-6-circle-fill"></i> এরর হ্যান্ডলিং</a>
                <a class="nav-link" href="#step7"><i class="bi bi-7-circle-fill"></i> বেস্ট প্র্যাকটিস</a>
            </nav>
        </div>

        <div class="col-lg-9">

            <div class="step-block" id="step1">
                <div class="step-head"><span class="step-badge">১</span><h5 class="fw-bold mb-0">ফ্রি অ্যাকাউন্ট খুলুন</h5></div>
                <p class="text-muted mb-3"><a href="register.php" class="text-decoration-none fw-bold">রেজিস্ট্রেশন পেজে</a> গিয়ে নাম, ইমেইল ও একটি শক্তিশালী পাসওয়ার্ড দিন। ইমেইল ঠিকানাটি পরে লগইন ও পেমেন্ট যাচাইয়ে কাজে লাগবে, তাই বাস্তব ইমেইল ব্যবহার করুন।</p>
                <div class="tip-box tip-info"><i class="bi bi-info-circle me-1"></i> রেজিস্ট্রেশন সম্পূর্ণ ফ্রি — প্ল্যান কেনার আগে কোনো টাকা লাগে না।</div>
            </div>

            <div class="step-block" id="step2">
                <div class="step-head"><span class="step-badge">২</span><h5 class="fw-bold mb-0">প্রাইসিং প্ল্যান কিনুন</h5></div>
                <p class="text-muted mb-3">লগইন করে <a href="index.php#pricing" class="text-decoration-none fw-bold">প্রাইসিং সেকশনে</a> যান → পছন্দের প্ল্যানে "এখনই কিনুন" চাপুন → পেমেন্ট পেজে bKash / Nagad / Rocket নম্বরে টাকা পাঠিয়ে ফর্মে ট্রানজেকশন আইডি জমা দিন।</p>
                <p class="text-muted mb-3">জমা দেওয়ার পর অর্ডারটি <strong>"অপেক্ষমাণ"</strong> থাকবে — এডমিন পেমেন্ট যাচাই করে অনুমোদন দিলে অর্ডারটি <strong>"অনুমোদিত"</strong> হবে এবং সাথে সাথে নতুন API কী তৈরি হয়ে যাবে। স্ট্যাটাস আপনার ড্যাশবোর্ডেই দেখা যাবে।</p>
                <div class="tip-box tip-warn"><i class="bi bi-exclamation-triangle me-1"></i> পেমেন্টের সময় রেফারেন্সে আপনার রেজিস্ট্রেশন ইমেইল লিখুন — যাচাই দ্রুত হবে।</div>
            </div>

            <div class="step-block" id="step3">
                <div class="step-head"><span class="step-badge">৩</span><h5 class="fw-bold mb-0">API কী সংগ্রহ করুন</h5></div>
                <p class="text-muted mb-3">অর্ডার অনুমোদিত হলে <a href="client_dashboard.php" class="text-decoration-none fw-bold">ক্লায়েন্ট ড্যাশবোর্ডে</a> একটি ৩২-অক্ষরের গোপন কী দেখাবে (যেমন: <code class="inline">A1B2C3...</code>)। "কপি" বাটনে চেপে কী কপি করুন।</p>
                <p class="text-muted mb-0">এই কী প্রতিটি API রিকোয়েস্টে <code class="inline">key</code> প্যারামিটারে পাঠাতে হবে। কী কারও সাথে শেয়ার করবেন না — প্রতিটি কল আপনার লিমিট থেকে গোনা হয়।</p>
            </div>

            <div class="step-block" id="step4">
                <div class="step-head"><span class="step-badge">৪</span><h5 class="fw-bold mb-0">প্রথম রিকোয়েস্ট</h5></div>
                <p class="text-muted mb-3">সবচেয়ে সহজ পরীক্ষা — ব্রাউজারের অ্যাড্রেস বারে এই লিংকটি বসিয়ে আসল UID ও আপনার কী বসান:</p>
                <pre><?= e($apiUrl) ?>?uid=1234567890&key=আপনার_কী_এখানে</pre>
                <p class="text-muted mb-0">সব ঠিক থাকলে কয়েকশত মিলিসেকেন্ডে JSON রেসপন্স দেখবেন। অথবা <a href="playground.php" class="text-decoration-none fw-bold">প্লেগ্রাউন্ডে</a> গিয়ে সুন্দর ইন্টারফেসে টেস্ট করুন।</p>
            </div>

            <div class="step-block" id="step5">
                <div class="step-head"><span class="step-badge">৫</span><h5 class="fw-bold mb-0">কোড উদাহরণ</h5></div>
                <ul class="nav nav-pills mb-3 lang-tab" role="tablist">
                    <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#phpEx">PHP</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#jsEx">JavaScript</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#pyEx">Python</button></li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="phpEx">
<pre>&lt;?php
// <?= htmlspecialchars($siteName) ?> — PHP উদাহরণ
$apiUrl = "<?= e($apiUrl) ?>";
$uid    = "1234567890";        // প্লেয়ার UID
$key    = "YOUR_API_KEY";      // আপনার গোপন কী

$ch = curl_init("$apiUrl?uid=" . urlencode($uid) . "&key=" . urlencode($key));
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER =&gt; true, CURLOPT_TIMEOUT =&gt; 15]);
$response = curl_exec($ch);
curl_close($ch);

$result = json_decode($response, true);
if (!empty($result['status'])) {
    echo "প্লেয়ারের নাম: " . $result['data']['username'];
} else {
    echo "ত্রুটি: " . $result['message'];
}</pre>
                    </div>
                    <div class="tab-pane fade" id="jsEx">
<pre>// <?= htmlspecialchars($siteName) ?> — JavaScript (Node.js ও ব্রাউজার দুটোতেই চলে)
async function getPlayer(uid, key) {
  const url = "<?= e($apiUrl) ?>?uid=" + encodeURIComponent(uid) + "&key=" + encodeURIComponent(key);
  const res = await fetch(url);
  const data = await res.json();

  if (data.status) {
    console.log("প্লেয়ারের নাম:", data.data.username);
    return data.data.username;
  } else {
    console.error("ত্রুটি:", data.message);
    return null;
  }
}</pre>
                    </div>
                    <div class="tab-pane fade" id="pyEx">
<pre># <?= htmlspecialchars($siteName) ?> — Python উদাহরণ
import requests

API_URL = "<?= e($apiUrl) ?>"

def get_player(uid, api_key):
    res = requests.get(API_URL, params={"uid": uid, "key": api_key}, timeout=15)
    data = res.json()
    if data.get("status"):
        return data["data"]["username"]
    print("ত্রুটি:", data.get("message"))
    return None

print(get_player("1234567890", "YOUR_API_KEY"))</pre>
                    </div>
                </div>
            </div>

            <div class="step-block" id="step6">
                <div class="step-head"><span class="step-badge">৬</span><h5 class="fw-bold mb-0">এরর হ্যান্ডলিং</h5></div>
                <p class="text-muted mb-3">ব্যর্থ রিকোয়েস্টে <code class="inline">status: false</code> এবং <code class="inline">message</code> ফিল্ডে কারণ থাকে। প্রোডাকশন কোডে সবসময় এই দুটি কেস আলাদাভাবে হ্যান্ডেল করুন:</p>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead><tr><th>message</th><th>আপনার অ্যাপ কী করবে</th></tr></thead>
                        <tbody>
                            <tr><td><code class="inline">Request limit reached</code></td><td>ইউজারকে জানান কোটা শেষ; নতুন প্ল্যান কিনুন।</td></tr>
                            <tr><td><code class="inline">API Key has expired</code></td><td>মেয়াদ শেষ — নতুন প্ল্যান কিনে নতুন কী ব্যবহার করুন।</td></tr>
                            <tr><td><code class="inline">UID not found or Source API error</code></td><td>ভুল UID বা সোর্স সমস্যা — ১-২ সেকেন্ড পরে একবার রিট্রাই করুন।</td></tr>
                            <tr><td><code class="inline">Invalid API Key</code></td><td>কী কনফিগে ভুল — কী আবার যাচাই করুন।</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="tip-box tip-ok"><i class="bi bi-check2-circle me-1"></i> ভালো প্র্যাকটিস: সফল/ব্যর্থ দুই কেসেই ইউজার-ফ্রেন্ডলি বাংলা মেসেজ দেখান, raw JSON নয়।</div>
            </div>

            <div class="step-block mb-0" id="step7">
                <div class="step-head"><span class="step-badge">৭</span><h5 class="fw-bold mb-0">বেস্ট প্র্যাকটিস</h5></div>
                <ul class="text-muted mb-3">
                    <li><strong>কী সার্ভার-সাইডে রাখুন:</strong> ব্রাউজার/অ্যাপের ক্লায়েন্ট-সাইড কোডে কী প্রকাশ করবেন না — ব্যাকএন্ড থেকে কল করুন।</li>
                    <li><strong>টাইমআউট সেট করুন:</strong> নেটওয়ার্ক ঝুলে থাকলে অ্যাপ আটকে না যায় — ১৫ সেকেন্ড টাইমআউট যথেষ্ট।</li>
                    <li><strong>ক্যাশিং:</strong> একই UID বারবার লাগলে অ্যাপ-সাইডে সংক্ষিপ্ত ক্যাশ রাখুন — লিমিট বাঁচবে।</li>
                    <li><strong>লিমিট মনিটর:</strong> ড্যাশবোর্ডের চার্টে ব্যবহার দেখুন; ৮০% পার হলে আগেভাগে নতুন প্ল্যান কিনুন।</li>
                    <li><strong>রিট্রাই লজিক:</strong> সোর্স এররে ১-২ বার ছোট বিরতিতে রিট্রাই করুন, অতিরিক্ত লুপ নয়।</li>
                </ul>
                <div class="d-flex flex-wrap gap-2">
                    <a href="playground.php" class="btn btn-primary" style="background:#009BFF; border:none; border-radius:12px; font-weight:700;"><i class="bi bi-play-circle me-1"></i>প্লেগ্রাউন্ডে টেস্ট করুন</a>
                    <a href="endpoints.php" class="btn" style="border:1px solid #cbd5e1; border-radius:12px; font-weight:700; color:#0f172a;">এন্ডপয়েন্ট রেফারেন্স</a>
                </div>
            </div>

        </div>
    </div>
</div>

<footer class="py-4 text-center text-muted border-top bg-white">
    <p class="small mb-0">&copy; <?= bnNum(date('Y')) ?> <strong><?= htmlspecialchars($siteName) ?></strong>. সর্বস্বত্ব সংরক্ষিত।</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
