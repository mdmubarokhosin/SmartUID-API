<?php
/**
 * প্রফেশনাল API ডকুমেন্টেশন
 * লোকেশন: /docs.php | বেস URL সম্পূর্ণ ডাইনামিক
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/core/functions.php';
require_once __DIR__ . '/core/auth.php'; // সেশন নিরাপদে শুরু (কোনো আউটপুটের আগে — নেভবারে লগইন স্টেটের জন্য)

// ডায়নামিক বেস URL গণনা (কোর হেল্পার দিয়ে — যেকোনো ডোমেইনে অটোমেটিক)
$baseUrl = baseUrl();
$apiUrl = $baseUrl . "/api.php";
$siteName = getSetting('site_name', 'SmartUID API');
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API ডকুমেন্টেশন | <?= htmlspecialchars($siteName) ?></title>
    
    <link rel="icon" href="<?= faviconLink() ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif+Bengali:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/themes/prism-tomorrow.min.css" rel="stylesheet" />
    
    <style>
        :root {
            --primary: #009BFF;
            --primary-soft: rgba(0, 155, 255, 0.1);
            --bg-body: #f8fafc;
            --bg-sidebar: #ffffff;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --code-bg: #0f172a;
        }

        body { 
            background-color: var(--bg-body); 
            font-family: 'Noto Serif Bengali', serif; 
            color: var(--text-dark);
            -webkit-font-smoothing: antialiased;
            scroll-behavior: smooth;
            line-height: 1.8;
        }

        code, pre {
            font-family: 'JetBrains Mono', monospace !important;
        }

        /* সাইডবার স্টাইলিং */
        .sidebar { 
            background: var(--bg-sidebar); 
            border-right: 1px solid var(--border); 
            height: calc(100vh - 70px); 
            position: sticky; 
            top: 70px; 
            padding: 2rem 1rem;
            z-index: 100;
        }
        
        .nav-link { 
            color: var(--text-muted); 
            font-weight: 600; 
            padding: 12px 15px; 
            border-radius: 10px; 
            transition: 0.3s;
            margin-bottom: 4px;
            display: flex;
            align-items: center;
        }
        .nav-link i { font-size: 1.1rem; margin-right: 10px; }
        .nav-link:hover { background: var(--primary-soft); color: var(--primary); }
        .nav-link.active { background: var(--primary); color: #fff; box-shadow: 0 4px 12px rgba(0, 155, 255, 0.2); }

        /* কনটেন্ট এরিয়া */
        .content-section { padding: 4rem 0; border-bottom: 1px solid var(--border); }
        .section-tag { 
            display: inline-block; 
            background: var(--primary-soft); 
            color: var(--primary); 
            padding: 4px 12px; 
            border-radius: 50px; 
            font-size: 0.75rem; 
            font-weight: 800; 
            text-transform: uppercase; 
            margin-bottom: 1rem;
        }

        /* টেবিল ও UI কম্পোনেন্ট */
        .table-custom { 
            background: #fff; 
            border-radius: 12px; 
            overflow: hidden; 
            border: 1px solid var(--border);
        }
        .table thead th { background: #f1f5f9; color: var(--text-muted); font-size: 0.8rem; text-transform: uppercase; border: none; padding: 15px; }
        .table td { padding: 15px; border-top: 1px solid var(--border); vertical-align: middle; }

        .endpoint-container {
            background: var(--code-bg);
            border-radius: 12px;
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 2rem;
        }
        .endpoint-path { font-family: 'JetBrains Mono', monospace; color: #38bdf8; font-size: 0.95rem; word-break: break-all; }
        .method-label { background: var(--primary); color: #fff; padding: 4px 10px; border-radius: 6px; font-weight: 800; font-size: 0.7rem; }

        /* কোড ব্লক */
        pre { border-radius: 16px !important; border: 1px solid #1e293b !important; padding: 20px !important; }
        
        @media (max-width: 768px) { 
            .sidebar { height: auto; position: relative; top: 0; border-right: none; padding: 1rem; border-bottom: 1px solid var(--border); }
            .content-section { padding: 2.5rem 1rem; }
            .endpoint-container { flex-direction: column; align-items: flex-start; }
        }
    </style>
</head>
<body>

<?php require_once __DIR__ . '/core/header.php'; ?>

<div class="container-fluid">
    <div class="row">
        <nav class="col-md-3 col-lg-2 sidebar d-none d-md-block">
            <div class="nav flex-column">
                <a class="nav-link active" href="#introduction"><i class="bi bi-house-door"></i> পরিচিতি</a>
                <a class="nav-link" href="#authentication"><i class="bi bi-shield-check"></i> নিরাপত্তা</a>
                <a class="nav-link" href="#endpoints"><i class="bi bi-terminal"></i> এন্ডপয়েন্ট</a>
                <a class="nav-link" href="#responses"><i class="bi bi-braces"></i> রেসপন্স ফরম্যাট</a>
                <a class="nav-link" href="#examples"><i class="bi bi-code-square"></i> ইন্টিগ্রেশন</a>
                <hr class="my-3" style="opacity:.15">
                <a class="nav-link" href="endpoints.php"><i class="bi bi-list-ul"></i> এন্ডপয়েন্ট রেফারেন্স</a>
                <a class="nav-link" href="playground.php"><i class="bi bi-play-circle"></i> লাইভ প্লেগ্রাউন্ড</a>
                <a class="nav-link" href="guide.php"><i class="bi bi-map"></i> ব্যবহার গাইড</a>
            </div>
        </nav>

        <main class="col-md-9 col-lg-10 ms-sm-auto px-md-5">
            
            <section id="introduction" class="content-section">
                <span class="section-tag">শুরু করুন</span>
                <h1 class="fw-bold display-5 mb-3" style="letter-spacing: -0.03em;">API ডকুমেন্টেশন</h1>
                <p class="text-muted fs-5 mb-4">বিশ্বের দ্রুততম ফ্রি ফায়ার UID রেজোলিউশন ইঞ্জিন ইন্টিগ্রেট করুন। রিয়েল-টাইম ডেটা লুকআপ দিয়ে হাই-পারফরম্যান্স গেমিং অ্যাপ তৈরি করুন।</p>
                
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="p-4 border rounded-4 bg-white">
                            <h6 class="fw-bold mb-2"><i class="bi bi-lightning-fill text-warning"></i> দ্রুত পারফরম্যান্স</h6>
                            <p class="small text-muted mb-0">আমাদের ইঞ্জিন ১৫০ms-এর মধ্যে রিকোয়েস্ট প্রসেস করে, এজ-ক্যাশড প্রক্সি লেয়ার ব্যবহার করে।</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-4 border rounded-4 bg-white">
                            <h6 class="fw-bold mb-2"><i class="bi bi-check-circle-fill text-success"></i> ৯৯.৯% নির্ভুলতা</h6>
                            <p class="small text-muted mb-0">ডিরেক্ট সিঙ্ক্রোনাইজেশন নিশ্চিত করে প্লেয়ারের নাম সবসময় হালনাগাদ থাকে।</p>
                        </div>
                    </div>
                </div>

                <div class="mt-4 p-4 rounded-4 d-flex flex-wrap justify-content-between align-items-center gap-3" style="background: rgba(0,155,255,0.07); border: 1px solid rgba(0,155,255,0.2);">
                    <div>
                        <h6 class="fw-bold mb-1">দ্রুত লিংক</h6>
                        <p class="small text-muted mb-0">এন্ডপয়েন্ট রেফারেন্স, লাইভ টেস্টিং ও ধাপে ধাপে গাইড — সব আলাদা পেজে সাজানো।</p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="endpoints.php" class="btn btn-sm btn-primary" style="background:#009BFF; border:none; border-radius:10px; font-weight:700;">এন্ডপয়েন্ট</a>
                        <a href="playground.php" class="btn btn-sm btn-primary" style="background:#009BFF; border:none; border-radius:10px; font-weight:700;">প্লেগ্রাউন্ড</a>
                        <a href="guide.php" class="btn btn-sm btn-outline-primary" style="border-radius:10px; font-weight:700;">গাইড</a>
                    </div>
                </div>
            </section>

            <section id="authentication" class="content-section">
                <h3 class="fw-bold mb-3">নিরাপত্তা ও অথেনটিকেশন</h3>
                <p class="text-muted"><?= htmlspecialchars($siteName) ?> API প্রাইভেট অ্যাক্সেস কী ব্যবহার করে। প্রতিটি রিকোয়েস্ট <code>key</code> প্যারামিটার দিয়ে অথেনটিকেট হয়। এই কী সুরক্ষিত রাখুন এবং কখনো ক্লায়েন্ট-সাইড কোডে প্রকাশ করবেন না। কী পেতে <a href="register.php" class="text-decoration-none fw-bold">ফ্রি রেজিস্ট্রেশন করে</a> প্রাইসিং প্ল্যান কিনুন — অনুমোদনের পর ড্যাশবোর্ডেই কী পাবেন।</p>
                
                <div class="endpoint-container">
                    <div>
                        <span class="method-label">GET</span>
                        <span class="endpoint-path"><?php echo $apiUrl; ?>?uid={UID}&key={YOUR_API_KEY}</span>
                    </div>
                    <button class="btn btn-sm btn-outline-info border-0 d-none d-sm-block" onclick="copyApiUrl()"><i class="bi bi-copy"></i></button>
                </div>
            </section>

            <section id="endpoints" class="content-section">
                <h3 class="fw-bold mb-4">প্রধান এন্ডপয়েন্ট</h3>
                <p class="text-muted">বৈধ সাংখ্যিক প্লেয়ার ID (UID) দিয়ে প্লেয়ারের নাম বের করুন। ক্লিন URL বিকল্পও রয়েছে: <code><?php echo $baseUrl; ?>/api/{UID}/{API_KEY}</code></p>
                
                <div class="table-custom mt-4">
                    <table class="table mb-0">
                        <thead>
                            <tr><th>প্যারামিটার</th><th>আবশ্যক</th><th>টাইপ</th><th>বর্ণনা</th></tr>
                        </thead>
                        <tbody>
                            <tr><td><code>uid</code></td><td><span class="text-danger">হ্যাঁ</span></td><td><code>Integer</code></td><td>ফ্রি ফায়ারের সাংখ্যিক প্লেয়ার ID।</td></tr>
                            <tr><td><code>key</code></td><td><span class="text-danger">হ্যাঁ</span></td><td><code>String</code></td><td>আপনার গোপন API অ্যাক্সেস কী (৩২ অক্ষরের)।</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section id="responses" class="content-section">
                <h3 class="fw-bold mb-4">রেসপন্স ফরম্যাট</h3>
                <p class="text-muted">সব রেসপন্স JSON অবজেক্ট আকারে দেওয়া হয়। সফল রিকোয়েস্টে <code>status: true</code> এবং <code>data</code> ফিল্ড থাকে; ব্যর্থ হলে <code>status: false</code> এবং <code>message</code> ফিল্ড থাকে।</p>
                
                <div class="row g-4 mt-2">
                    <div class="col-md-6">
                        <h6 class="fw-bold text-success mb-3"><i class="bi bi-check2-circle"></i> সফল রেসপন্স</h6>
                        <pre><code class="language-json">{
  "status": true,
  "data": {
    "username": "PlayerName",
    "developer": "<?= e(getSetting('developer_credit', 'SmartUID API')) ?>"
  }
}</code></pre>
                    </div>
                    <div class="col-md-6">
                        <h6 class="fw-bold text-danger mb-3"><i class="bi bi-exclamation-triangle"></i> ব্যর্থ রেসপন্স (উদাহরণ)</h6>
                        <pre><code class="language-json">{
  "status": false,
  "message": "Request limit reached"
}</code></pre>
                    </div>
                </div>

                <div class="table-custom mt-4">
                    <table class="table mb-0">
                        <thead>
                            <tr><th>মেসেজ</th><th>কারণ</th></tr>
                        </thead>
                        <tbody>
                            <tr><td><code>Missing UID or API Key</code></td><td>রিকোয়েস্টে uid বা key প্যারামিটার নেই।</td></tr>
                            <tr><td><code>Invalid UID</code></td><td>UID সংখ্যা নয়।</td></tr>
                            <tr><td><code>Invalid API Key</code></td><td>কী সিস্টেমে নেই বা ভুল টাইপ করা হয়েছে।</td></tr>
                            <tr><td><code>API Key is blocked</code></td><td>কী এডমিন কর্তৃক ব্লক করা হয়েছে।</td></tr>
                            <tr><td><code>API Key has expired</code></td><td>কী-এর মেয়াদ শেষ (মেয়াদের দিনের শেষ পর্যন্ত কার্যকর)।</td></tr>
                            <tr><td><code>Request limit reached</code></td><td>বরাদ্দকৃত সব রিকোয়েস্ট ব্যবহার হয়ে গেছে।</td></tr>
                            <tr><td><code>UID not found or Source API error</code></td><td>এই UID-এর প্লেয়ার পাওয়া যায়নি বা সোর্স সার্ভারে সমস্যা।</td></tr>
                            <tr><td><code>API is under maintenance...</code></td><td>সিস্টেম রক্ষণাবেক্ষণ মোডে আছে (অস্থায়ী)।</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section id="examples" class="content-section mb-5 border-0">
                <h3 class="fw-bold mb-4">টেকনিক্যাল ইন্টিগ্রেশন</h3>
                
                <div class="mb-5">
                    <h6 class="fw-bold text-primary"><i class="bi bi-filetype-php me-2"></i>PHP (cURL)</h6>
                    <pre><code class="language-php">&lt;?php
$api_url = "<?php echo $apiUrl; ?>?uid=12345&key=YOUR_KEY";
$curl = curl_init($api_url);
curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($curl);
curl_close($curl);

$result = json_decode($response, true);
if (!empty($result['status'])) {
    echo $result['data']['username'];
}
?&gt;</code></pre>
                </div>

                <div>
                    <h6 class="fw-bold text-warning"><i class="bi bi-filetype-js me-2"></i>JavaScript (ES6 Fetch)</h6>
                    <pre><code class="language-javascript">async function getPlayer(uid, key) {
  const url = `<?php echo $apiUrl; ?>?uid=${uid}&key=${key}`;
  const response = await fetch(url);
  const data = await response.json();
  
  if(data.status) {
    console.log("Player Name:", data.data.username);
  } else {
    console.error("Error:", data.message);
  }
}</code></pre>
                </div>
            </section>

            <footer class="py-5 text-center text-muted border-top bg-white">
                <p class="small mb-1">&copy; <?php echo bnNum(date('Y')); ?> <strong><?php echo htmlspecialchars($siteName); ?></strong>. সর্বস্বত্ব সংরক্ষিত।</p>
                <div class="small">
                    <a href="index.php" class="text-decoration-none text-muted me-3">হোম</a>
                    <a href="<?php echo htmlspecialchars(getSetting('contact_url', '#')); ?>" target="_blank" rel="noopener" class="text-decoration-none text-muted">সাপোর্ট</a>
                </div>
            </footer>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/prism.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/components/prism-json.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/components/prism-php.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/components/prism-javascript.min.js"></script>

<script>
    function copyApiUrl() {
        const path = "<?php echo $apiUrl; ?>?uid={UID}&key={YOUR_API_KEY}";
        navigator.clipboard.writeText(path);
        alert("এন্ডপয়েন্ট পাথ ক্লিপবোর্ডে কপি হয়েছে!");
    }
</script>
</body>
</html>
