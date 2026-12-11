<?php
/**
 * ============================================================
 *  আপস্ট্রিম API হ্যান্ডলার (Upstream API Handler)
 * ------------------------------------------------------------
 *  ফ্রি ফায়ার UID থেকে প্লেয়ারের নাম আনার ক্লাস।
 *  - আপস্ট্রিম URL, টাইমআউট, SSL ভেরিফিকেশন এখন এডমিন প্যানেলের
 *    সেটিংস থেকে নিয়ন্ত্রণ করা যায়
 *  - SSL সার্টিফিকেট যাচাই ডিফল্টভাবে চালু (MITM আক্রমণ প্রতিরোধ)
 * ============================================================
 */
class ApiHandler {

    /**
     * UID দিয়ে প্লেয়ারের নাম এনে দেয়। ব্যর্থ হলে null রিটার্ন করে।
     * @param string $uid ফ্রি ফায়ার প্লেয়ার UID
     * @return string|null
     */
    public static function fetchUsername($uid) {
        global $pdo;

        // এডমিন প্যানেলের সেটিংস থেকে মান নেওয়া হয়
        $sourceUrl = getSetting('api_source_url', 'https://xoreez.xyz/api/idname.php');
        $timeout   = max(3, (int) getSetting('api_timeout', 15));
        $sslVerify = (getSetting('ssl_verify', '1') === '1');

        // সোর্স URL-এ uid প্যারামিটার যোগ করা
        $url = $sourceUrl . (strpos($sourceUrl, '?') !== false ? '&' : '?') . 'uid=' . urlencode($uid);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_MAXREDIRS, 2);
        curl_setopt($ch, CURLOPT_USERAGENT, 'SmartUID-API/1.0');

        // SSL যাচাই: এডমিন প্যানেল থেকে বন্ধ করা যায় (সোর্স API-তে সমস্যা হলে),
        // তবে ডিফল্ট চালু থাকে — নিরাপত্তার জন্য
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $sslVerify);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $sslVerify ? 2 : 0);

        $response = curl_exec($ch);
        $error    = curl_error($ch);
        $status   = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($error || $response === false || $status >= 400) {
            error_log('[API HANDLER] Source request failed. URL: ' . $url . ' cURL: ' . $error . ' HTTP: ' . $status);
            return null;
        }

        $data = json_decode($response, true);
        if (!is_array($data)) {
            error_log('[API HANDLER] Source returned invalid JSON: ' . substr((string)$response, 0, 300));
            return null;
        }

        $username = $data['username'] ?? ($data['name'] ?? null);
        return ($username !== null && $username !== '') ? (string)$username : null;
    }
}
