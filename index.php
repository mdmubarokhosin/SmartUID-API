<?php
/**
 * ============================================================
 *  হোমপেজ (Homepage)
 * ------------------------------------------------------------
 *  - প্রাইসিং প্ল্যান ডাটাবেস থেকে ডাইনামিক দেখায়
 *  - কেনার বাটন: লগইন থাকলে সরাসরি চেকআউট, না থাকলে রেজিস্ট্রেশন
 *  - লাইভ স্ট্যাটস, হাউ-ইট-ওয়ার্কস, FAQ — সব ডাইনামিক
 * ============================================================
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/core/functions.php';
require_once __DIR__ . '/core/auth.php';

$plans = $pdo->query("SELECT * FROM plans ORDER BY price ASC")->fetchAll();
$siteName   = getSetting('site_name', 'SmartUID API');
$currency   = getSetting('currency_symbol', '৳');
$contactUrl = getSetting('contact_url', '#');

// লাইভ স্ট্যাটস (ডাটাবেস থেকে — তথ্যবহুল হোমপেজ)
try {
    $totalRequests = (int)$pdo->query("SELECT COALESCE(SUM(used_requests),0) FROM users")->fetchColumn();
    $activeKeys    = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status='active' AND expiry_date >= CURDATE()")->fetchColumn();
    $totalClients  = (int)$pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn();
} catch (Exception $e) {
    $totalRequests = 0; $activeKeys = 0; $totalClients = 0;
}

// ক্লায়েন্ট লগইন অবস্থা (কেনার বাটনের জন্য)
$clientLoggedIn = isset($_SESSION['client_account_id']);

// FAQ (তথ্যবহুল কনটেন্ট)
$faqs = [
    ['API কী পাবো কীভাবে?', 'রেজিস্ট্রেশন করে প্রাইসিং প্ল্যান কিনলে এডমিন অনুমোদনের পর আপনার ড্যাশবোর্ডে ব্যক্তিগত API কী তৈরি হয়ে যাবে। কী দিয়ে সাথে সাথেই কল করা শুরু করতে পারবেন।'],
    ['একটি কী দিয়ে কত রিকোয়েস্ট করা যায়?', 'আপনি যে প্ল্যান কিনবেন সে অনুযায়ী রিকোয়েস্ট লিমিট নির্ধারিত হয়। ড্যাশবোর্ডে লাইভ চার্টে ব্যবহারের হিসাব দেখতে পারবেন। লিমিট শেষ হলে আবার প্ল্যান কিনে নতুন কী নেওয়া যায়।'],
    ['পেমেন্ট কীভাবে করব?', 'প্ল্যান কিনতে চাপ দিলে পেমেন্ট পেজ খুলবে — সেখানে bKash / Nagad / Rocket নম্বর দেওয়া থাকে। পেমেন্ট করে ট্রানজেকশন আইডি জমা দিলে এডমিন যাচাই করে অনুমোদন করবেন।'],
    ['কী কি কোড থেকে কল করা যায়?', 'যেকোনো ভাষা দিয়ে যেকোনো জায়গা থেকে (PHP, JavaScript, Python, Dart...) GET রিকোয়েস্ট দিলেই JSON রেসপন্স পাওয়া যায়। ব্যবহার গাইড পেজে রেডি কোড দেওয়া আছে।'],
    ['মেয়াদ শেষ হলে কী হবে?', 'মেয়াদের দিনের শেষ মুহূর্ত পর্যন্ত কী কাজ করে। মেয়াদ শেষে নতুন প্ল্যান কিনলে নতুন কী ও নতুন মেয়াদ পাওয়া যায় — পুরনো লগ ও স্ট্যাটস ড্যাশবোর্ডে থেকে যায়।'],
];
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= htmlspecialchars($siteName) ?> — ফ্রি ফায়ার UID রেজোলিউশন API. দ্রুতগতির, নির্ভরযোগ্য প্লেয়ার নাম লুকআপ সার্ভিস।">
    <title><?= htmlspecialchars($siteName) ?> - প্রিমিয়াম API সলিউশন</title>
    <link rel="icon" href="<?= faviconLink() ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif+Bengali:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --primary-color: #009BFF;
            --primary-hover: #0082d6;
            --dark-bg: #090e17;
            --card-bg: #ffffff;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
        }
        body {
            background-color: #f8fafc;
            font-family: 'Noto Serif Bengali', serif;
            color: var(--text-main);
            -webkit-font-smoothing: antialiased;
            line-height: 1.75;
        }

        /* হিরো সেকশন */
        .hero-section {
            background-color: transparent;
            padding: 110px 20px 90px;
            position: relative;
            border-bottom: 1px solid var(--border-color);
        }
        @media (min-width: 992px) { .hero-section { padding: 150px 0 130px; } }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            padding: 6px 16px;
            border-radius: 50px;
            background: rgba(0, 155, 255, 0.1);
            color: var(--primary-color);
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 24px;
            border: 1px solid rgba(0, 155, 255, 0.2);
        }

        .hero-title {
            font-weight: 800;
            letter-spacing: -0.02em;
            font-size: 2.25rem;
            line-height: 1.35;
            color: var(--text-main);
            margin-bottom: 24px;
        }
        @media (min-width: 768px) { .hero-title { font-size: 3.5rem; } }

        .hero-subtitle {
            font-size: 1.125rem;
            color: var(--text-muted);
            max-width: 640px;
            margin: 0 auto 40px;
            line-height: 1.8;
        }

        /* বাটন */
        .btn-custom {
            border-radius: 12px;
            font-weight: 600;
            padding: 14px 32px;
            font-size: 1rem;
            transition: all 0.2s ease;
            border: none;
        }
        .btn-primary-custom { background-color: var(--primary-color); color: #ffffff; }
        .btn-primary-custom:hover { background-color: var(--primary-hover); color: #ffffff; transform: translateY(-2px); }
        .btn-outline-custom { background-color: transparent; border: 1px solid var(--border-color); color: var(--text-main); }
        .btn-outline-custom:hover { border-color: var(--text-main); background-color: var(--text-main); color: #ffffff; transform: translateY(-2px); }

        /* লাইভ স্ট্যাটস স্ট্রিপ */
        .stats-strip {
            background: var(--dark-bg);
            padding: 44px 20px;
        }
        .stat-box { text-align: center; padding: 10px; }
        .stat-num {
            font-size: 2rem;
            font-weight: 800;
            color: #60a5fa;
            letter-spacing: -0.02em;
            line-height: 1.2;
        }
        @media (min-width: 768px) { .stat-num { font-size: 2.5rem; } }
        .stat-cap { color: #94a3b8; font-size: 0.9rem; font-weight: 600; margin-top: 6px; }

        /* এন্ডপয়েন্ট প্রিভিউ বক্স */
        .endpoint-preview {
            background: #0f172a;
            border-radius: 16px;
            padding: 20px 24px;
            color: #38bdf8;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.92rem;
            word-break: break-all;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            max-width: 760px;
            margin: 0 auto;
        }
        .method-chip { background: #22c55e; color: #fff; font-size: 0.68rem; font-weight: 800; padding: 4px 10px; border-radius: 6px; white-space: nowrap; }
        @media (max-width: 576px) { .endpoint-preview { flex-direction: column; align-items: flex-start; } }

        /* ফিচার সেকশন */
        .features-section { padding: 90px 20px; background-color: var(--card-bg); border-bottom: 1px solid var(--border-color); }
        .section-title { font-weight: 800; font-size: 2rem; letter-spacing: -0.02em; color: var(--text-main); margin-bottom: 16px; }
        @media (min-width: 768px) { .section-title { font-size: 2.25rem; } }
        .section-subtitle { color: var(--text-muted); font-size: 1.125rem; }
        .feature-box {
            border: 1px solid var(--border-color);
            border-radius: 24px;
            padding: 2.5rem 2rem;
            height: 100%;
            transition: all 0.3s ease;
            background-color: #f8fafc;
        }
        .feature-box:hover { border-color: var(--primary-color); background-color: var(--card-bg); transform: translateY(-4px); }
        .feature-icon-wrapper {
            width: 56px; height: 56px; border-radius: 14px;
            background-color: rgba(0, 155, 255, 0.1);
            color: var(--primary-color);
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 1.5rem; margin-bottom: 24px;
        }
        .feature-title { font-weight: 700; font-size: 1.25rem; margin-bottom: 12px; }

        /* হাউ-ইট-ওয়ার্কস */
        .how-section { padding: 90px 20px; }
        .step-card { position: relative; text-align: center; padding: 2rem 1.5rem; height: 100%; }
        .step-num {
            width: 56px; height: 56px; margin: 0 auto 20px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-hover));
            color: #fff; font-weight: 800; font-size: 1.4rem;
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 8px 20px rgba(0, 155, 255, 0.3);
        }
        .step-line {
            position: absolute; top: 48px; left: calc(50% + 48px); right: calc(-50% + 48px);
            border-top: 2px dashed #cbd5e1;
        }
        @media (max-width: 767px) { .step-line { display: none; } }

        /* প্রাইসিং সেকশন */
        .pricing-section { padding: 90px 20px; }
        .plan-card {
            transition: all 0.3s ease;
            border: 1px solid var(--border-color);
            border-radius: 24px;
            background-color: var(--card-bg);
            padding: 2.5rem;
        }
        .plan-card:hover { border-color: var(--primary-color); transform: translateY(-6px); }
        .plan-name { font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--primary-color); font-size: 0.875rem; margin-bottom: 16px; }
        .plan-price-wrapper { margin-bottom: 32px; padding-bottom: 32px; border-bottom: 1px solid var(--border-color); }
        .plan-price { font-size: 3rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.02em; line-height: 1; }
        .plan-price span { font-size: 1rem; color: var(--text-muted); font-weight: 500; }
        .feature-list { margin-bottom: 40px; }
        .feature-list li {
            padding-bottom: 16px; margin-bottom: 16px; color: #334155;
            display: flex; align-items: flex-start; font-size: 0.95rem; font-weight: 500;
        }
        .feature-list li:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
        .check-icon { color: var(--primary-color); font-size: 1.1rem; margin-right: 12px; margin-top: 4px; }
        .plan-desc { color: var(--text-muted); font-size: 0.875rem; line-height: 1.6; margin-top: 24px; padding-top: 24px; border-top: 1px solid var(--border-color); }
        .btn-plan {
            border: 1px solid var(--primary-color);
            background-color: var(--primary-color);
            color: #ffffff;
            border-radius: 12px;
            font-weight: 700;
            transition: all 0.2s ease;
        }
        .btn-plan:hover { background-color: var(--primary-hover); border-color: var(--primary-hover); color: #ffffff; transform: translateY(-2px); }

        /* FAQ */
        .faq-section { padding: 90px 20px; background: var(--card-bg); border-top: 1px solid var(--border-color); }
        .accordion-button { font-family: 'Noto Serif Bengali', serif; font-weight: 700; font-size: 1.05rem; color: var(--text-main); }
        .accordion-button:not(.collapsed) { background-color: rgba(0, 155, 255, 0.08); color: var(--primary-color); box-shadow: none; }
        .accordion-item { border-radius: 14px !important; margin-bottom: 14px; border: 1px solid var(--border-color); overflow: hidden; }
        .accordion-body { color: var(--text-muted); }

        /* CTA ব্যান্ড */
        .cta-band { background: linear-gradient(135deg, #0f172a, #1e3a5f); padding: 80px 20px; text-align: center; }
        .cta-title { color: #fff; font-weight: 800; font-size: 2rem; margin-bottom: 16px; }
        .cta-text { color: #94a3b8; max-width: 560px; margin: 0 auto 32px; }

        /* ফুটার */
        .site-footer { padding: 48px 20px 28px; border-top: 1px solid var(--border-color); background-color: var(--card-bg); color: var(--text-muted); font-size: 0.9rem; }
        .footer-link { color: var(--text-muted); text-decoration: none; display: block; padding: 4px 0; transition: color .2s; }
        .footer-link:hover { color: var(--primary-color); }
        .footer-head { font-weight: 800; color: var(--text-main); font-size: 0.95rem; margin-bottom: 12px; }
    </style>
</head>
<body>
    <?php require_once __DIR__ . '/core/header.php'; ?>

    <section class="hero-section text-center">
        <div class="container">
            <div class="hero-badge">
                <i class="bi bi-stars me-2"></i> প্রিমিয়াম API সার্ভিস
            </div>
            <h1 class="hero-title">আল্টিমেট ফ্রি ফায়ার<br>UID রেজোলিউশন API</h1>
            <p class="hero-subtitle">আপনার গেমিং অ্যাপ্লিকেশনে মুহূর্তের মধ্যে, অত্যন্ত নির্ভরযোগ্য প্লেয়ার নাম লুকআপ সুবিধা যোগ করুন। <?= htmlspecialchars($siteName) ?> নির্মিত — সহজ ইন্টিগ্রেশন ও এন্টারপ্রাইজ-মানের পারফরম্যান্সের জন্য।</p>
            <div class="d-flex flex-column flex-sm-row justify-content-center gap-3">
                <a href="register.php" class="btn btn-primary-custom btn-custom"><i class="bi bi-person-plus-fill me-2"></i>ফ্রি রেজিস্টার করুন</a>
                <a href="docs.php" class="btn btn-outline-custom btn-custom">ডকুমেন্টেশন পড়ুন</a>
            </div>
        </div>
    </section>

    <!-- লাইভ স্ট্যাটস স্ট্রিপ -->
    <section class="stats-strip">
        <div class="container">
            <div class="row g-3">
                <div class="col-6 col-md-3 stat-box">
                    <div class="stat-num"><?= bnNum(number_format($totalRequests)) ?></div>
                    <div class="stat-cap"><i class="bi bi-activity me-1"></i>মোট প্রসেসড রিকোয়েস্ট</div>
                </div>
                <div class="col-6 col-md-3 stat-box">
                    <div class="stat-num"><?= bnNum(number_format($activeKeys)) ?></div>
                    <div class="stat-cap"><i class="bi bi-key-fill me-1"></i>সক্রিয় API কী</div>
                </div>
                <div class="col-6 col-md-3 stat-box">
                    <div class="stat-num"><?= bnNum(number_format($totalClients)) ?></div>
                    <div class="stat-cap"><i class="bi bi-people-fill me-1"></i>নিবন্ধিত ক্লায়েন্ট</div>
                </div>
                <div class="col-6 col-md-3 stat-box">
                    <div class="stat-num">৯৯.৯%</div>
                    <div class="stat-cap"><i class="bi bi-shield-check me-1"></i>আপটাইম নিশ্চয়তা</div>
                </div>
            </div>
        </div>
    </section>

    <!-- হাউ-ইট-ওয়ার্কস -->
    <section class="how-section">
        <div class="container">
            <div class="text-center mb-5 pb-2">
                <h2 class="section-title">কীভাবে শুরু করবেন?</h2>
                <p class="section-subtitle">মাত্র ৩টি ধাপে আপনার অ্যাপে লাইভ API চালু হয়ে যাবে।</p>
            </div>
            <div class="row g-4">
                <div class="col-12 col-md-4">
                    <div class="step-card">
                        <div class="step-num">১</div>
                        <h5 class="fw-bold mb-2">ফ্রি রেজিস্ট্রেশন</h5>
                        <p class="text-muted mb-0">নাম, ইমেইল ও পাসওয়ার্ড দিয়ে কয়েক সেকেন্ডে অ্যাকাউন্ট খুলুন। কোনো চার্জ নেই।</p>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="step-card">
                        <div class="step-num">২</div>
                        <h5 class="fw-bold mb-2">প্ল্যান কিনুন</h5>
                        <p class="text-muted mb-0">পছন্দের প্রাইসিং প্ল্যান বেছে নিয়ে bKash / Nagad / Rocket দিয়ে পেমেন্ট করে ট্রানজেকশন আইডি জমা দিন।</p>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="step-card">
                        <div class="step-num">৩</div>
                        <h5 class="fw-bold mb-2">API কল শুরু করুন</h5>
                        <p class="text-muted mb-0">অনুমোদনের পর ড্যাশবোর্ডে API কী পাবেন — সাথে সাথেই যেকোনো ভাষা থেকে কল করা শুরু করুন।</p>
                    </div>
                </div>
            </div>

            <div class="mt-5">
                <div class="endpoint-preview">
                    <div><span class="method-chip me-2">GET</span> <?= e(apiEndpointUrl()) ?>?uid={UID}&amp;key={YOUR_API_KEY}</div>
                    <button class="btn btn-sm btn-outline-light border-0 flex-shrink-0" onclick="copyEndpoint(this)" title="কপি করুন"><i class="bi bi-copy"></i></button>
                </div>
                <p class="text-center text-muted small mt-3 mb-0">আপনার ডোমেইনেই অটোমেটিক কাজ করে — কোডে কিছু বদলাতে হয় না। <a href="endpoints.php">সব এন্ডপয়েন্ট দেখুন →</a></p>
            </div>
        </div>
    </section>

    <section class="features-section">
        <div class="container">
            <div class="text-center mb-5 pb-2">
                <h2 class="section-title">কেন <?= htmlspecialchars($siteName) ?>?</h2>
                <p class="section-subtitle">যারা নিখুঁততা ও গতি চান — এমন ডেভেলপারদের জন্য তৈরি।</p>
            </div>
            <div class="row g-4">
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="feature-box text-center">
                        <div class="feature-icon-wrapper"><i class="bi bi-lightning-charge-fill"></i></div>
                        <h4 class="feature-title">বিদ্যুৎগতি</h4>
                        <p class="text-muted mb-0">সারা বিশ্বে প্রায় তাৎক্ষণিক রেসপন্স টাইম — অত্যন্ত অপটিমাইজড নেটওয়ার্ক আর্কিটেকচারের কারণে।</p>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="feature-box text-center">
                        <div class="feature-icon-wrapper"><i class="bi bi-shield-check"></i></div>
                        <h4 class="feature-title">নির্ভরযোগ্য স্থিতিশীলতা</h4>
                        <p class="text-muted mb-0">৯৯.৯৯% আপটাইম নিশ্চয়তা। ভৌগোলিকভাবে বিতরণী সার্ভার ব্যবস্থা নিশ্চিত করে আপনার অ্যাপ কখনো ব্যর্থ হবে না।</p>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="feature-box text-center">
                        <div class="feature-icon-wrapper"><i class="bi bi-lock-fill"></i></div>
                        <h4 class="feature-title">সর্বোচ্চ মানের নিরাপত্তা</h4>
                        <p class="text-muted mb-0">এন্ড-টু-এন্ড এনক্রিপশন ও স্মার্ট রেট লিমিটিং — আপনার API কী ও ডেটা সম্পূর্ণ সুরক্ষিত।</p>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="feature-box text-center">
                        <div class="feature-icon-wrapper"><i class="bi bi-graph-up-arrow"></i></div>
                        <h4 class="feature-title">লাইভ অ্যানালিটিক্স</h4>
                        <p class="text-muted mb-0">ড্যাশবোর্ডে ১৪ দিনের ব্যবহারের গ্রাফ, লিমিট প্রগ্রেস ও প্রতিটি রিকোয়েস্টের লগ — সব এক জায়গায়।</p>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="feature-box text-center">
                        <div class="feature-icon-wrapper"><i class="bi bi-code-slash"></i></div>
                        <h4 class="feature-title">সহজ ইন্টিগ্রেশন</h4>
                        <p class="text-muted mb-0">একটি GET রিকোয়েস্টই যথেষ্ট। PHP, JavaScript, Python — যেকোনো ভাষার রেডি উদাহরণ গাইডে দেওয়া আছে।</p>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="feature-box text-center">
                        <div class="feature-icon-wrapper"><i class="bi bi-headset"></i></div>
                        <h4 class="feature-title">দ্রুত সাপোর্ট</h4>
                        <p class="text-muted mb-0">যেকোনো সমস্যায় সরাসরি এডমিনের সাথে যোগাযোগ করুন — সাপোর্ট টিম সবসময় প্রস্তুত।</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="pricing" class="pricing-section">
        <div class="container">
            <div class="text-center mb-5 pb-2">
                <h2 class="section-title">স্বচ্ছ প্রাইসিং</h2>
                <p class="section-subtitle">কোনো গোপন চার্জ নেই। আপনার ব্যবহারকারী বাড়ার সাথে সাথে সহজেই স্কেল করুন।</p>
            </div>

            <div class="row g-4 justify-content-center">
                <?php if (empty($plans)): ?>
                    <div class="col-12 text-center text-muted py-5">
                        <i class="bi bi-box fs-1 d-block mb-3 opacity-50"></i>
                        এখনো কোনো প্ল্যান যোগ করা হয়নি। খুব শীঘ্রই আসছে!
                    </div>
                <?php endif; ?>
                <?php foreach($plans as $plan): ?>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="plan-card d-flex flex-column h-100">
                        <div class="plan-name"><?= htmlspecialchars($plan['name']) ?></div>

                        <div class="plan-price-wrapper">
                            <div class="plan-price"><?= htmlspecialchars($currency) ?><?= bnNum(number_format((float)$plan['price'], (floor((float)$plan['price']) == (float)$plan['price'] ? 0 : 2))) ?> <span>/প্ল্যান</span></div>
                        </div>

                        <ul class="list-unstyled feature-list flex-grow-1">
                            <li>
                                <i class="bi bi-check-circle-fill check-icon"></i>
                                <span><strong><?= bnNum(number_format((int)$plan['request_limit'])) ?></strong> টি UID রিকোয়েস্ট</span>
                            </li>
                            <li>
                                <i class="bi bi-check-circle-fill check-icon"></i>
                                <span><strong><?= bnNum($plan['duration_days']) ?></strong> দিন সক্রিয় অ্যাক্সেস</span>
                            </li>
                            <li>
                                <i class="bi bi-check-circle-fill check-icon"></i>
                                <span>প্রিমিয়াম ডেভেলপার সাপোর্ট</span>
                            </li>
                            <li>
                                <i class="bi bi-check-circle-fill check-icon"></i>
                                <span>লাইভ অ্যানালিটিক্স ড্যাশবোর্ড</span>
                            </li>
                            <?php $desc = trim((string)$plan['description']); if ($desc !== '' && mb_strtolower($desc) !== 'nai'): ?>
                            <li class="plan-desc d-block pb-0 mb-0 border-0">
                                <?= htmlspecialchars($desc) ?>
                            </li>
                            <?php endif; ?>
                        </ul>

                        <a href="<?= $clientLoggedIn ? 'checkout.php?plan=' . (int)$plan['id'] : 'register.php?plan=' . (int)$plan['id'] ?>" class="btn btn-plan w-100 py-3 mt-auto text-decoration-none text-center">
                            <i class="bi bi-cart-plus me-2"></i>এখনই কিনুন
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <p class="text-center text-muted small mt-4 mb-0"><i class="bi bi-info-circle me-1"></i> পেমেন্ট করার পর এডমিন যাচাই করে অনুমোদন দিলেই ড্যাশবোর্ডে API কী চালু হয়ে যাবে।</p>
        </div>
    </section>

    <!-- FAQ -->
    <section class="faq-section">
        <div class="container" style="max-width: 820px;">
            <div class="text-center mb-5 pb-2">
                <h2 class="section-title">সাধারণ প্রশ্নোত্তর</h2>
                <p class="section-subtitle">ব্যবহারকারীদের সবচেয়ে কমন প্রশ্নগুলোর উত্তর।</p>
            </div>
            <div class="accordion" id="faqAccordion">
                <?php foreach ($faqs as $i => $faq): ?>
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button <?= $i > 0 ? 'collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#faq<?= $i ?>">
                            <i class="bi bi-patch-question me-2 text-primary"></i> <?= htmlspecialchars($faq[0]) ?>
                        </button>
                    </h2>
                    <div id="faq<?= $i ?>" class="accordion-collapse collapse <?= $i === 0 ? 'show' : '' ?>" data-bs-parent="#faqAccordion">
                        <div class="accordion-body"><?= htmlspecialchars($faq[1]) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- CTA ব্যান্ড -->
    <section class="cta-band">
        <div class="container">
            <h2 class="cta-title">আজই শুরু করুন — রেজিস্ট্রেশন সম্পূর্ণ ফ্রি</h2>
            <p class="cta-text">অ্যাকাউন্ট খুলুন, প্ল্যান কিনুন আর কয়েক মিনিটেই আপনার অ্যাপে লাইভ প্লেয়ার লুকআপ চালু করুন।</p>
            <div class="d-flex flex-column flex-sm-row justify-content-center gap-3">
                <a href="register.php" class="btn btn-custom" style="background-color: var(--primary-color); color: #fff;"><i class="bi bi-person-plus-fill me-2"></i>ফ্রি অ্যাকাউন্ট খুলুন</a>
                <a href="playground.php" class="btn btn-custom" style="background-color: transparent; color: #fff; border: 1px solid rgba(255,255,255,0.35);"><i class="bi bi-play-circle me-2"></i>লাইভ প্লেগ্রাউন্ড</a>
            </div>
        </div>
    </section>

    <footer class="site-footer">
        <div class="container">
            <div class="row g-4 pb-4">
                <div class="col-12 col-md-5">
                    <div class="fw-bold fs-5 mb-2" style="color: var(--text-main);"><?= htmlspecialchars($siteName) ?></div>
                    <p class="mb-0">ফ্রি ফায়ার প্লেয়ারের UID থেকে নাম বের করার দ্রুত ও নির্ভরযোগ্য API সার্ভিস। সহজ ইন্টিগ্রেশন, লাইভ অ্যানালিটিক্স ও নিরাপদ পেমেন্ট — সব এক প্ল্যাটফর্মে।</p>
                </div>
                <div class="col-6 col-md-3">
                    <div class="footer-head">প্রোডাক্ট</div>
                    <a class="footer-link" href="index.php#pricing">প্রাইসিং</a>
                    <a class="footer-link" href="endpoints.php">এন্ডপয়েন্ট</a>
                    <a class="footer-link" href="playground.php">প্লেগ্রাউন্ড</a>
                </div>
                <div class="col-6 col-md-2">
                    <div class="footer-head">রিসোর্স</div>
                    <a class="footer-link" href="docs.php">ডকুমেন্টেশন</a>
                    <a class="footer-link" href="guide.php">ব্যবহার গাইড</a>
                    <a class="footer-link" href="client_login.php">লগইন</a>
                </div>
                <div class="col-6 col-md-2">
                    <div class="footer-head">সাপোর্ট</div>
                    <a class="footer-link" href="<?= htmlspecialchars($contactUrl ?: '#') ?>" target="_blank" rel="noopener"><i class="bi bi-chat-dots me-1"></i>যোগাযোগ</a>
                </div>
            </div>
            <div class="text-center pt-3" style="border-top: 1px solid var(--border-color);">
                &copy; <?= bnNum(date('Y')) ?> <strong><?= htmlspecialchars($siteName) ?></strong>. সর্বস্বত্ব সংরক্ষিত।
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function copyEndpoint(btn) {
            var url = "<?= e(apiEndpointUrl()) ?>?uid={UID}&key={YOUR_API_KEY}";
            navigator.clipboard.writeText(url).then(function () {
                var old = btn.innerHTML;
                btn.innerHTML = '<i class="bi bi-check2"></i>';
                setTimeout(function () { btn.innerHTML = old; }, 1500);
            });
        }
    </script>
</body>
</html>
