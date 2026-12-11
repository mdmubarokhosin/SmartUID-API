<?php
/**
 * ============================================================
 *  API প্লেগ্রাউন্ড (Interactive API Playground)
 * ------------------------------------------------------------
 *  - ব্রাউজার থেকেই লাইভ API কল চালিয়ে রেসপন্স দেখা যায়
 *  - uid + key ইনপুট দিয়ে টেস্ট, রেসপন্স টাইম ও স্ট্যাটাস দেখা যায়
 *  - key ব্রাউজারের localStorage-এ সেভ থাকে (শুধু আপনার ডিভাইসে)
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
    <title>API প্লেগ্রাউন্ড | <?= htmlspecialchars($siteName) ?></title>
    <link rel="icon" href="<?= faviconLink() ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif+Bengali:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { background-color: #f8fafc; font-family: 'Noto Serif Bengali', serif; color: #0f172a; -webkit-font-smoothing: antialiased; line-height: 1.8; }
        .page-hero { background: linear-gradient(135deg, #0f172a, #1e3a5f); padding: 72px 20px; color: #fff; }
        .page-hero h1 { font-weight: 800; letter-spacing: -0.02em; }
        .page-hero p { color: #94a3b8; max-width: 640px; }

        .pg-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 18px; padding: 28px; }
        .form-control-custom {
            background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px;
            padding: 0.85rem 1.15rem; font-size: 0.95rem; color: #0f172a; font-weight: 500;
            font-family: 'JetBrains Mono', monospace;
        }
        .form-control-custom:focus { background-color: #fff; border-color: #009BFF; box-shadow: 0 0 0 4px rgba(0,155,255,0.1); outline: none; }
        .btn-run {
            background: #009BFF; color: #fff; border: none; border-radius: 12px;
            font-weight: 700; padding: 12px 34px; transition: all .2s;
        }
        .btn-run:hover { background: #0082d6; color: #fff; transform: translateY(-2px); }
        .btn-run:disabled { opacity: .6; transform: none; }

        .result-box { background: #0f172a; border-radius: 16px; padding: 22px; color: #e2e8f0; font-family: 'JetBrains Mono', monospace; font-size: 0.9rem; white-space: pre-wrap; word-break: break-all; min-height: 140px; max-height: 420px; overflow-y: auto; }
        .status-chip { font-weight: 800; font-size: 0.8rem; padding: 5px 14px; border-radius: 50px; display: inline-flex; align-items: center; gap: 6px; }
        .chip-ok { background: rgba(34,197,94,.15); color: #22c55e; }
        .chip-fail { background: rgba(239,68,68,.15); color: #ef4444; }
        .chip-wait { background: rgba(234,179,8,.15); color: #ca8a04; }
        .metric { background: #f1f5f9; border-radius: 12px; padding: 12px 18px; text-align: center; }
        .metric b { font-size: 1.15rem; font-family: 'JetBrains Mono', monospace; }
        .metric small { color: #64748b; font-weight: 600; }

        .url-preview { background: #0f172a; color: #38bdf8; border-radius: 12px; padding: 14px 18px; font-family: 'JetBrains Mono', monospace; font-size: 0.85rem; word-break: break-all; margin-top: 14px; }
        .kv-hint { background: rgba(0,155,255,0.06); border: 1px solid rgba(0,155,255,0.18); border-radius: 14px; padding: 16px 20px; font-size: 0.9rem; color: #334155; }
        .spinner-sm { width: 1rem; height: 1rem; border-width: 2px; }
    </style>
</head>
<body>
<?php require_once __DIR__ . '/core/header.php'; ?>

<section class="page-hero text-center text-md-start">
    <div class="container">
        <span style="display:inline-block; background:rgba(0,155,255,0.2); color:#7dd3fc; padding:5px 14px; border-radius:50px; font-size:0.78rem; font-weight:800; margin-bottom:14px;">LIVE TESTING</span>
        <h1 class="mb-2">API প্লেগ্রাউন্ড</h1>
        <p class="mb-0 fs-5">ব্রাউজার থেকেই লাইভ রিকোয়েস্ট পাঠান — UID ও আপনার API কী দিয়ে সাথে সাথে আসল রেসপন্স, স্ট্যাটাস ও রেসপন্স টাইম দেখুন।</p>
    </div>
</section>

<div class="container py-5 px-3" style="max-width: 880px;">

    <div class="pg-card mb-4">
        <h5 class="fw-bold mb-4"><i class="bi bi-sliders text-primary me-2"></i>রিকোয়েস্ট প্যারামিটার</h5>
        <form id="pgForm" onsubmit="return runTest(event)">
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label fw-bold" style="font-size:.85rem;">UID (প্লেয়ার আইডি)</label>
                    <input type="text" id="pgUid" class="form-control form-control-custom" placeholder="যেমন: 1234567890" value="" required>
                </div>
                <div class="col-md-7">
                    <label class="form-label fw-bold" style="font-size:.85rem;">API কী</label>
                    <input type="text" id="pgKey" class="form-control form-control-custom" placeholder="আপনার ৩২-অক্ষরের গোপন কী" required>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-4 align-items-center">
                <button type="submit" class="btn btn-run" id="runBtn"><i class="bi bi-play-fill me-1"></i> রিকোয়েস্ট পাঠান</button>
                <button type="button" class="btn" style="border:1px solid #cbd5e1; border-radius:12px; font-weight:700; color:#0f172a;" onclick="fillSample()"><i class="bi bi-magic me-1"></i>উদাহরণ বসান</button>
                <button type="button" class="btn" style="border:1px solid #cbd5e1; border-radius:12px; font-weight:700; color:#dc2626;" onclick="clearSaved()"><i class="bi bi-eraser me-1"></i>সেভ করা কী মুছুন</button>
            </div>
        </form>

        <div class="url-preview" id="urlPreview">GET <?= e($apiUrl) ?>?uid=...&amp;key=...</div>
    </div>

    <div class="pg-card mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <h5 class="fw-bold mb-0"><i class="bi bi-terminal text-primary me-2"></i>রেসপন্স</h5>
            <div class="d-flex gap-2 align-items-center">
                <span class="status-chip chip-wait" id="statusChip"><i class="bi bi-hourglass"></i> অপেক্ষমাণ</span>
            </div>
        </div>
        <div class="row g-2 mb-3">
            <div class="col-4"><div class="metric"><b id="mTime">—</b><br><small>রেসপন্স টাইম</small></div></div>
            <div class="col-4"><div class="metric"><b id="mSize">—</b><br><small>সাইজ</small></div></div>
            <div class="col-4"><div class="metric"><b id="mDate">—</b><br><small>কল টাইম</small></div></div>
        </div>
        <div class="result-box" id="resultBox">// রিকোয়েস্ট পাঠালে এখানে রেসপন্স দেখা যাবে...</div>
        <div class="d-flex justify-content-end mt-3">
            <button class="btn btn-sm" style="border:1px solid #cbd5e1; border-radius:10px; font-weight:700; color:#0f172a;" onclick="copyResult()"><i class="bi bi-clipboard me-1"></i>রেসপন্স কপি</button>
        </div>
    </div>

    <div class="kv-hint mb-4">
        <h6 class="fw-bold mb-2"><i class="bi bi-lightbulb text-warning me-2"></i>কী নেই?</h6>
        <p class="mb-1">প্লেগ্রাউন্ডে টেস্ট করতে বৈধ API কী লাগবে। <a href="register.php" class="fw-bold text-decoration-none">ফ্রি রেজিস্ট্রেশন করে</a> প্রাইসিং প্ল্যান কিনলে ড্যাশবোর্ডেই কী পেয়ে যাবেন।</p>
        <p class="mb-0">আপনার কী শুধু আপনার ব্রাউজারে (localStorage) সেভ হয় — সার্ভারে কোথাও জমা থাকে না। ব্যবহার শেষে "সেভ করা কী মুছুন" চাপুন।</p>
    </div>
</div>

<footer class="py-4 text-center text-muted border-top bg-white">
    <p class="small mb-0">&copy; <?= bnNum(date('Y')) ?> <strong><?= htmlspecialchars($siteName) ?></strong>. সর্বস্বত্ব সংরক্ষিত।</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    var API_URL = "<?= e($apiUrl) ?>";

    // আগে সেভ করা কী/UID লোড (শুধু এই ব্রাউজারে)
    (function loadSaved() {
        try {
            var k = localStorage.getItem('pg_key') || '';
            var u = localStorage.getItem('pg_uid') || '';
            if (k) document.getElementById('pgKey').value = k;
            if (u) document.getElementById('pgUid').value = u;
            updatePreview();
        } catch (e) {}
    })();

    document.getElementById('pgUid').addEventListener('input', updatePreview);
    document.getElementById('pgKey').addEventListener('input', updatePreview);

    function updatePreview() {
        var u = document.getElementById('pgUid').value.trim() || '{UID}';
        var k = document.getElementById('pgKey').value.trim() || '{YOUR_API_KEY}';
        document.getElementById('urlPreview').textContent = 'GET ' + API_URL + '?uid=' + u + '&key=' + k;
    }

    function fillSample() {
        document.getElementById('pgUid').value = '1234567890';
        updatePreview();
    }

    function clearSaved() {
        try { localStorage.removeItem('pg_key'); localStorage.removeItem('pg_uid'); } catch (e) {}
        document.getElementById('pgKey').value = '';
        document.getElementById('pgUid').value = '';
        updatePreview();
    }

    function setChip(cls, icon, text) {
        var c = document.getElementById('statusChip');
        c.className = 'status-chip ' + cls;
        c.innerHTML = '<i class="bi ' + icon + '"></i> ' + text;
    }

    var lastResponse = '';

    function runTest(ev) {
        ev.preventDefault();
        var uid = document.getElementById('pgUid').value.trim();
        var key = document.getElementById('pgKey').value.trim();
        if (!uid || !key) return false;

        try { localStorage.setItem('pg_key', key); localStorage.setItem('pg_uid', uid); } catch (e) {}

        var btn = document.getElementById('runBtn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm spinner-sm me-1"></span> চলছে...';
        setChip('chip-wait', 'bi-hourglass-split', 'রিকোয়েস্ট চলছে...');
        document.getElementById('resultBox').textContent = '// সোর্স সার্ভারের কাছে রিকোয়েস্ট যাচ্ছে...';

        var started = Date.now();
        fetch(API_URL + '?uid=' + encodeURIComponent(uid) + '&key=' + encodeURIComponent(key))
            .then(function (r) { return r.text(); })
            .then(function (text) {
                var elapsed = Date.now() - started;
                var pretty = text;
                try { pretty = JSON.stringify(JSON.parse(text), null, 2); } catch (e) {}
                lastResponse = pretty;
                document.getElementById('resultBox').textContent = pretty;

                var ok = false;
                try { ok = JSON.parse(text).status === true; } catch (e) {}
                setChip(ok ? 'chip-ok' : 'chip-fail', ok ? 'bi-check-circle-fill' : 'bi-x-circle-fill', ok ? 'সফল' : 'ব্যর্থ');

                document.getElementById('mTime').textContent = elapsed + ' ms';
                document.getElementById('mSize').textContent = (new Blob([text]).size) + ' B';
                document.getElementById('mDate').textContent = new Date().toLocaleTimeString('bn-BD');
            })
            .catch(function (err) {
                setChip('chip-fail', 'bi-wifi-off', 'নেটওয়ার্ক ত্রুটি');
                document.getElementById('resultBox').textContent = '// রিকোয়েস্ট ব্যর্থ হয়েছে: ' + err;
            })
            .finally(function () {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-play-fill me-1"></i> রিকোয়েস্ট পাঠান';
            });
        return false;
    }

    function copyResult() {
        if (!lastResponse) return;
        navigator.clipboard.writeText(lastResponse);
    }
</script>
</body>
</html>
