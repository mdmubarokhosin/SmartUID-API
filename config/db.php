<?php
/**
 * ============================================================
 *  ডাটাবেস কনফিগারেশন ফাইল (Database Configuration)
 * ------------------------------------------------------------
 *  ভবিষ্যতে এডিট করার জন্য: নিচের ৪টি মান আপনার হোস্টিং অনুযায়ী
 *  পরিবর্তন করুন। cPanel-এর "MySQL Databases" সেকশনে এই তথ্য
 *  পাবেন।
 * ============================================================
 */

// ---------- এই ৪টি মান আপনার হোস্টিং অনুযায়ী পরিবর্তন করুন ----------
$host    = 'localhost';           // ডাটাবেস হোস্ট (সাধারণত localhost)
$db      = 'SmartUIDAPI';      // ডাটাবেসের নাম
$user    = 'SmartUIDAPI';      // ডাটাবেস ইউজারনেম
$pass    = 'DB_PASSWORD';      // ডাটাবেস পাসওয়ার্ড
// ------------------------------------------------------------

$charset = 'utf8mb4';

date_default_timezone_set('Asia/Dhaka'); // সাইটের সময় বাংলাদেশের সময় অনুযায়ী দেখাবে

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

// PDO সেটিংস: এরর দেখানো + অ্যাসোসিয়েটিভ অ্যারে + নিরাপদ প্রিপেয়ার্ড স্টেটমেন্ট
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // নিরাপত্তার জন্য ভিজিটরকে আসল এরর দেখানো হয় না (ডাটাবেসের তথ্য ফাঁস হয় না),
    // আসল এরর সার্ভারের error log-এ সেভ হয়।
    error_log('[DB CONNECTION ERROR] ' . $e->getMessage());
    http_response_code(503);
    die('ডাটাবেস কানেকশন সমস্যা হয়েছে। কনফিগারেশন ফাইল (config/db.php) ও ডাটাবেস চালু আছে কিনা পরীক্ষা করুন।');
}
