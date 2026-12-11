<?php
/**
 * ============================================================
 *  API এন্ডপয়েন্ট (Public API Endpoint)
 * ------------------------------------------------------------
 *  ব্যবহার: /api.php?uid={UID}&key={API_KEY}
 *  ক্লিন URL: /api/{UID}/{API_KEY}
 *
 *  রেসপন্স ফরম্যাট আগের মতোই আছে (পুরনো ক্লায়েন্ট কোনো সমস্যা
 *  ছাড়াই চালাতে পারবে)। ফিক্স করা হয়েছে:
 *  - মেয়াদোত্তীর্ণ কী মেয়াদের দিনের শেষ পর্যন্ত কাজ করে (আগে ভোর ৬টায় বন্ধ হয়ে যেত)
 *  - একসাথে অনেক রিকোয়েস্ট এলেও লিমিট ছাড়ানো সম্ভব নয় (atomic update)
 *  - ব্যর্থ রিকোয়েস্টও লগ হয় (invalid/blocked/expired/limit)
 *  - রক্ষণাবেক্ষণ মোড (এডমিন প্যানেল থেকে চালু/বন্ধ)
 *  - API কী ও UID ইনপুট ভ্যালিডেশন
 * ============================================================
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/core/functions.php';
require_once __DIR__ . '/core/api_handler.php';

// ইনপুট নেওয়া ও পরিষ্কার করা
$uid = trim((string)($_GET['uid'] ?? ''));
$key = strtoupper(trim((string)($_GET['key'] ?? '')));

if (!$uid || !$key) {
    jsonResponse(false, "Missing UID or API Key");
}

// UID অবশ্যই সংখ্যা হতে হবে (ফ্রি ফায়ার UID সবসময় সাংখ্যিক)
if (!ctype_digit($uid)) {
    jsonResponse(false, "Invalid UID");
}

// রক্ষণাবেক্ষণ মোড চালু থাকলে সব রিকোয়েস্ট বন্ধ
if (getSetting('maintenance_mode', '0') === '1') {
    jsonResponse(false, "API is under maintenance. Please try again later.");
}

// API কী যাচাই
$stmt = $pdo->prepare("SELECT * FROM users WHERE api_key = ? LIMIT 1");
$stmt->execute([$key]);
$user = $stmt->fetch();

if (!$user) {
    logApiAttempt(null, $uid, 'invalid_key');
    jsonResponse(false, "Invalid API Key");
}

if ($user['status'] !== 'active') {
    logApiAttempt((int)$user['id'], $uid, 'blocked');
    jsonResponse(false, "API Key is blocked");
}

// মেয়াদ পরীক্ষা — মেয়াদের দিনের শেষ মুহূর্ত (রাত ১১:৫৯:৫৯) পর্যন্ত কার্যকর
if (strtotime($user['expiry_date'] . ' 23:59:59') < time()) {
    logApiAttempt((int)$user['id'], $uid, 'expired');
    jsonResponse(false, "API Key has expired");
}

if ((int)$user['used_requests'] >= (int)$user['request_limit']) {
    logApiAttempt((int)$user['id'], $uid, 'limit_reached');
    jsonResponse(false, "Request limit reached");
}

// সোর্স API থেকে প্লেয়ারের নাম আনা
$username = ApiHandler::fetchUsername($uid);

if ($username === null) {
    logApiAttempt((int)$user['id'], $uid, 'source_error');
    jsonResponse(false, "UID not found or Source API error");
}

// ব্যবহার গণনা — atomic update: "এখনো লিমিট বাকি আছে" শর্তসাপেক্ষে বাড়ানো হয়,
// তাই একসাথে অনেক রিকোয়েস্ট এলেও লিমিটের বেশি গোনা হবে না
$update = $pdo->prepare("UPDATE users SET used_requests = used_requests + 1
                         WHERE id = ? AND used_requests < request_limit");
$update->execute([$user['id']]);

if ($update->rowCount() === 0) {
    // এই ফাঁকে লিমিট শেষ হয়ে গেছে
    logApiAttempt((int)$user['id'], $uid, 'limit_reached');
    jsonResponse(false, "Request limit reached");
}

// সফল রিকোয়েস্ট লগ
logApiAttempt((int)$user['id'], $uid, 'success');

// রেসপন্স (আগের ফরম্যাট অপরিবর্তিত — developer ক্রেডিট এডমিন প্যানেলের
// সেটিংস থেকে ডাইনামিক আসে)
jsonResponse(true, ["username" => $username, "developer" => getSetting('developer_credit', 'SmartUID API')]);

/**
 * API রিকোয়েস্টের লগ সেভ করে (সফল/ব্যর্থ সব ধরনের)।
 * লগ সেভ ব্যর্থ হলেও মূল রেসপন্স কাজ চালিয়ে যায়।
 */
function logApiAttempt($userId, $uid, $status) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO api_logs (user_id, uid, ip_address, response_status)
                               VALUES (?, ?, ?, ?)");
        $stmt->execute([$userId, mb_substr($uid, 0, 50), getIP(), $status]);
    } catch (Exception $e) {
        error_log('[API LOG ERROR] ' . $e->getMessage());
    }
}
