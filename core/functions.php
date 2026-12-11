<?php
/**
 * ============================================================
 *  কোর ফাংশন লাইব্রেরি (Core Functions Library)
 * ------------------------------------------------------------
 *  পুরনো সব ফাংশন অপরিবর্তিত আছে + নতুন হেল্পার যোগ করা হয়েছে:
 *  - সেটিংস ব্যবস্থাপনা (getSetting, saveSetting ...)
 *  - CSRF সুরক্ষা (csrfToken, csrfField, verifyCsrf)
 *  - বাংলা সংখ্যা ও তারিখ হেল্পার (bnNum, bnDate, bnDateTime)
 * ============================================================
 */

if (!function_exists('jsonResponse')) {
    /**
     * স্ট্যান্ডার্ড JSON রেসপন্স পাঠিয়ে এক্সিকিউশন বন্ধ করে।
     * @param bool $status   সফল হলে true, ব্যর্থ হলে false
     * @param mixed $payload সফল হলে ডেটা অবজেক্ট, ব্যর্থ হলে এরর মেসেজ (স্ট্রিং)
     */
    function jsonResponse($status, $payload) {
        header('Content-Type: application/json; charset=utf-8');
        $response = ['status' => (bool)$status];
        if ($status) {
            $response['data'] = $payload;
        } else {
            $response['message'] = $payload;
        }
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}

if (!function_exists('getIP')) {
    /**
     * ব্যবহারকারীর আসল IP ঠিকানা (Cloudflare/প্রক্সির আড়ালেও)।
     */
    function getIP() {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
            $ip = $_SERVER['HTTP_CF_CONNECTING_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        }
        // হেডার থেকে আসা ভ্যালু পরিষ্কার করা হয় (বৈধ IP না হলে ফাঁকা)
        $filtered = filter_var(trim($ip), FILTER_VALIDATE_IP);
        return $filtered !== false ? $filtered : ($_SERVER['REMOTE_ADDR'] ?? '');
    }
}

if (!function_exists('generateApiKey')) {
    /**
     * নিরাপদে ৩২-অক্ষরের র‍্যান্ডম API কী তৈরি করে।
     */
    function generateApiKey() {
        try {
            return strtoupper(bin2hex(random_bytes(16)));
        } catch (Exception $e) {
            return strtoupper(md5(uniqid(rand(), true)));
        }
    }
}

if (!function_exists('sanitize')) {
    /**
     * XSS (Cross-Site Scripting) থেকে ইনপুট পরিষ্কার করে।
     */
    function sanitize($data) {
        if (is_array($data)) {
            return array_map('sanitize', $data);
        }
        return htmlspecialchars(strip_tags(trim((string)$data)), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('redirect')) {
    /** নির্দিষ্ট URL-এ রিডাইরেক্ট করে স্ক্রিপ্ট বন্ধ করে। */
    function redirect($url) {
        header("Location: $url");
        exit;
    }
}

if (!function_exists('isExpired')) {
    /** তারিখ মেয়াদোত্তীর্ণ কিনা পরীক্ষা (মেয়াদের দিনের শেষ মুহূর্ত পর্যন্ত কার্যকর থাকে)। */
    function isExpired($date) {
        return (strtotime($date . ' 23:59:59') < time());
    }
}

if (!function_exists('formatCurrency')) {
    /** সংখ্যাকে মুদ্রায় রূপ দেয় (যেমন: 5.00 -> $5.00)। */
    function formatCurrency($amount, $symbol = '$') {
        return $symbol . number_format((float)$amount, 2, '.', ',');
    }
}

if (!function_exists('formatDate')) {
    /** তারিখকে পাঠযোগ্য ফরম্যাটে দেখায়। */
    function formatDate($date) {
        if (!$date) return "N/A";
        return date("d M, Y", strtotime($date));
    }
}

if (!function_exists('isLimitReached')) {
    /** ব্যবহারকারী রিকোয়েস্ট লিমিট ছাড়িয়ে গেছে কিনা। */
    function isLimitReached($used, $limit) {
        return ($used >= $limit);
    }
}

/* ============================================================
 *  নতুন হেল্পারগুলো (New Helpers)
 * ============================================================ */

if (!function_exists('e')) {
    /** আউটপুট এস্কেপিংয়ের সংক্ষিপ্ত রূপ (XSS সুরক্ষা)। */
    function e($value) {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('baseUrl')) {
    /**
     * সাইটের বেস URL স্বয়ংক্রিয়ভাবে গণনা করে (ডোমেইন ডাইনামিক)।
     * যেকোনো ডোমেইন/সাবফোল্ডারে রাখলে নিজে নিজে ঠিক লিংক তৈরি হয় —
     * কোডে কোনো হার্ডকোড করা ডোমেইন নেই।
     */
    function baseUrl() {
        static $base = null;
        if ($base !== null) return $base;
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
              || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
              || (($_SERVER['SERVER_PORT'] ?? '') === '443');
        $protocol = $https ? 'https' : 'http';
        $host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $dir      = rtrim(str_replace('\\', '/', dirname($_SERVER['PHP_SELF'] ?? '/')), '/');
        $base     = $protocol . '://' . $host . $dir;
        return $base;
    }
}

if (!function_exists('siteUrl')) {
    /** বেস URL-এর সাথে পাথ জোড়া দিয়ে সম্পূর্ণ লিংক তৈরি করে। */
    function siteUrl($path = '') {
        return baseUrl() . '/' . ltrim((string)$path, '/');
    }
}

if (!function_exists('apiEndpointUrl')) {
    /** পাবলিক API এন্ডপয়েন্টের সম্পূর্ণ ডাইনামিক লিংক। */
    function apiEndpointUrl() {
        return siteUrl('api.php');
    }
}

if (!function_exists('faviconLink')) {
    /**
     * ডাইনামিক favicon — সাইটের নামের প্রথম অক্ষর দিয়ে SVG আইকন তৈরি করে।
     * এডমিন প্যানেলে সাইটের নাম বদলালে আইকনের অক্ষরও নিজে নিজে বদলায়।
     */
    function faviconLink($color = '%23009BFF') {
        $name   = trim((string)getSetting('site_name', 'SmartUID API'));
        $letter = function_exists('mb_substr') ? mb_strtoupper(mb_substr($name, 0, 1)) : strtoupper(substr($name, 0, 1));
        if ($letter === '') $letter = 'S';
        $svg = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='22' fill='{$color}'/><text x='50' y='68' font-size='52' text-anchor='middle' fill='white' font-family='Arial' font-weight='bold'>{$letter}</text></svg>";
        return 'data:image/svg+xml,' . rawurlencode($svg);
    }
}

if (!function_exists('paymentMethods')) {
    /**
     * এডমিন প্যানেলে সেট করা পেমেন্ট মেথড ও নম্বরগুলো নিয়ে আসে।
     * ক্লায়েন্ট পেমেন্ট পেজে (checkout.php) এগুলোই দেখাবে।
     */
    function paymentMethods() {
        $list = [];
        for ($i = 1; $i <= 3; $i++) {
            $name   = trim((string)getSetting("payment_method_{$i}_name", ''));
            $number = trim((string)getSetting("payment_method_{$i}_number", ''));
            if ($name !== '' && $number !== '') {
                $list[] = ['name' => $name, 'number' => $number];
            }
        }
        return $list;
    }
}

if (!function_exists('defaultSettings')) {
    /**
     * সিস্টেমের ডিফল্ট সেটিংস। settings টেবিলে কোনো কী না থাকলে
     * এখানকার মান ব্যবহার হবে। এডমিন প্যানেল → সেটিংস থেকে বদলানো যায়।
     */
    function defaultSettings() {
        return [
            'site_name'           => 'SmartUID API',
            'currency_symbol'     => '৳',
            'contact_url'         => 'https://t.me/SmartUIDAPI',
            'notice_text'         => '',
            'maintenance_mode'    => '0',
            'maintenance_message' => 'সিস্টেম রক্ষণাবেক্ষণ চলছে। কিছুক্ষণ পর আবার চেষ্টা করুন।',
            'api_source_url'      => 'https://xoreez.xyz/api/idname.php',
            'api_timeout'         => '15',
            'ssl_verify'          => '1',
            'developer_credit'    => 'SmartUID API',
            'payment_method_1_name'   => 'bKash',
            'payment_method_1_number' => '',
            'payment_method_2_name'   => 'Nagad',
            'payment_method_2_number' => '',
            'payment_method_3_name'   => 'Rocket',
            'payment_method_3_number' => '',
            'payment_instructions'    => 'পেমেন্ট করার সময় অবশ্যই রেফারেন্স হিসেবে আপনার ইমেইল লিখুন। পেমেন্টের পর নিচের ফর্মে ট্রানজেকশন আইডি জমা দিন।',
        ];
    }
}

if (!function_exists('getSettings')) {
    /** settings টেবিলের সব মান নিয়ে আসে (ডিফল্টের সাথে মিলিয়ে)। স্ট্যাটিক ক্যাশসহ। */
    function getSettings($force = false) {
        static $cache = null;
        if ($cache !== null && !$force) {
            return $cache;
        }
        $rows = [];
        try {
            global $pdo;
            if ($pdo instanceof PDO) {
                $rows = $pdo->query("SELECT setting_key, setting_value FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);
            }
        } catch (Exception $e) {
            $rows = []; // settings টেবিল এখনো না থাকলে ডিফল্ট মান চলবে (upgrade.php চালালে তৈরি হবে)
        }
        $cache = array_merge(defaultSettings(), $rows);
        return $cache;
    }
}

if (!function_exists('getSetting')) {
    /** একটি নির্দিষ্ট সেটিংস মান নেয়। */
    function getSetting($key, $default = null) {
        $settings = getSettings();
        return $settings[$key] ?? $default;
    }
}

if (!function_exists('saveSetting')) {
    /** একটি সেটিংস মান সেভ/আপডেট করে। */
    function saveSetting($key, $value) {
        global $pdo;
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
                               ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $stmt->execute([$key, $value]);
        getSettings(true); // ক্যাশ রিফ্রেশ
        return true;
    }
}

if (!function_exists('csrfToken')) {
    /** সেশনের জন্য CSRF টোকেন তৈরি/নেয়। */
    function csrfToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrfField')) {
    /** ফর্মে বসানোর জন্য লুকানো CSRF ইনপুট ফিল্ড। */
    function csrfField() {
        return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
    }
}

if (!function_exists('verifyCsrf')) {
    /** POST রিকোয়েস্টের CSRF টোকেন যাচাই করে; ভুল হলে ব্লক করে। */
    function verifyCsrf() {
        $token = $_POST['csrf_token'] ?? '';
        if (empty($_SESSION['csrf_token']) || !is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
            http_response_code(403);
            die('নিরাপত্তা যাচাই ব্যর্থ হয়েছে (CSRF Token Mismatch)। পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।');
        }
        return true;
    }
}

if (!function_exists('bnNum')) {
    /** ইংরেজি সংখ্যাকে বাংলা সংখ্যায় রূপান্তর করে (0-9 -> ০-৯)। */
    function bnNum($value) {
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $bn = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
        return str_replace($en, $bn, (string)$value);
    }
}

if (!function_exists('bnDate')) {
    /** তারিখকে বাংলায় দেখায় (যেমন: ০৫ এপ্রিল, ২০২৬)। */
    function bnDate($date, $withTime = false) {
        if (empty($date) || $date === '0000-00-00') return '—';
        $ts = strtotime($date);
        if ($ts === false) return '—';
        $months = [1 => 'জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন',
                        'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
        $out = bnNum(date('j', $ts)) . ' ' . $months[(int)date('n', $ts)] . ', ' . bnNum(date('Y', $ts));
        if ($withTime) {
            $h = (int)date('G', $ts);
            if ($h >= 4 && $h < 6)       $period = 'ভোর';
            elseif ($h >= 6 && $h < 12)  $period = 'সকাল';
            elseif ($h >= 12 && $h < 16) $period = 'দুপুর';
            elseif ($h >= 16 && $h < 19) $period = 'বিকাল';
            else                         $period = 'রাত';
            $time = bnNum(date('g', $ts)) . ':' . bnNum(date('i', $ts));
            $out .= ' ' . $period . ' ' . $time;
        }
        return $out;
    }
}
