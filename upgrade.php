<?php
/**
 * ============================================================
 *  ডাটাবেস আপগ্রেড স্ক্রিপ্ট v2 (একবারই চালাতে হবে)
 * ------------------------------------------------------------
 *  কাজ: বিদ্যমান ডাটাবেসে নতুন সিস্টেমের জন্য দরকারি সব টেবিল,
 *  কলাম ও সেটিংস যোগ করা:
 *    - clients টেবিল (ক্লায়েন্ট রেজিস্ট্রেশন)
 *    - orders টেবিল (প্ল্যান কেনা / পেমেন্ট অর্ডার)
 *    - users টেবিলে client_id কলাম (কী ↔ অ্যাকাউন্ট লিংক)
 *    - নতুন সেটিংস (পেমেন্ট নম্বর, ডেভেলপার ক্রেডিট)
 *    - নতুন ব্র্যান্ড নাম ও এডমিন লগইন admin/admin সেট
 *
 *  ⚠ আপনার বিদ্যমান কোনো ডেটা (ইউজার, কী, প্ল্যান, লগ) মুছবে না।
 *
 *  ব্যবহারবিধি:
 *  1. নতুন ফাইলগুলো হোস্টিংয়ে আপলোড করুন
 *  2. ব্রাউজারে এই ফাইলটি একবার খুলুন: https://yourdomain.com/upgrade.php
 *  3. "সফল" দেখালে নিচের বাটন দিয়ে এই ফাইলটি ডিলিট করুন (নিরাপত্তার জন্য বাধ্যতামূলক)
 * ============================================================
 */

require_once __DIR__ . '/config/db.php';

$steps = [];
$colExists = function ($table, $col) use ($pdo) {
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_COLUMN);
        return in_array($col, $cols, true);
    } catch (Exception $e) {
        return false;
    }
};

// ---- ধাপ ১: clients টেবিল (ক্লায়েন্ট রেজিস্ট্রেশন) ----
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `clients` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `name` varchar(100) NOT NULL,
        `email` varchar(190) NOT NULL,
        `phone` varchar(20) DEFAULT NULL,
        `password_hash` varchar(255) NOT NULL,
        `status` enum('active','blocked') DEFAULT 'active',
        `created_at` timestamp NULL DEFAULT current_timestamp(),
        `last_login` datetime DEFAULT NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `email` (`email`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $steps[] = ['clients টেবিল তৈরি / বিদ্যমান আছে', true];
} catch (Exception $e) {
    $steps[] = ['clients টেবিল তৈরি ব্যর্থ: ' . $e->getMessage(), false];
}

// ---- ধাপ ২: orders টেবিল (প্ল্যান কেনার অর্ডার) ----
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `orders` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `client_id` int(11) NOT NULL,
        `plan_id` int(11) DEFAULT NULL,
        `plan_name` varchar(100) DEFAULT NULL,
        `price` decimal(10,2) NOT NULL,
        `payment_method` varchar(30) NOT NULL,
        `sender_number` varchar(50) DEFAULT NULL,
        `transaction_id` varchar(100) NOT NULL,
        `status` enum('pending','approved','rejected') DEFAULT 'pending',
        `admin_note` varchar(255) DEFAULT NULL,
        `created_at` timestamp NULL DEFAULT current_timestamp(),
        `processed_at` datetime DEFAULT NULL,
        PRIMARY KEY (`id`),
        KEY `client_id` (`client_id`),
        KEY `idx_status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $steps[] = ['orders টেবিল তৈরি / বিদ্যমান আছে', true];
} catch (Exception $e) {
    $steps[] = ['orders টেবিল তৈরি ব্যর্থ: ' . $e->getMessage(), false];
}

// ---- ধাপ ৩: users টেবিলে client_id কলাম (কী ↔ অ্যাকাউন্ট লিংক) ----
try {
    if (!$colExists('users', 'client_id')) {
        $pdo->exec("ALTER TABLE users ADD COLUMN client_id int(11) DEFAULT NULL AFTER id, ADD KEY client_id (client_id)");
        $steps[] = ['users টেবিলে client_id কলাম যোগ হয়েছে', true];
    } else {
        $steps[] = ['users টেবিলে client_id আগেই আছে', true];
    }
} catch (Exception $e) {
    $steps[] = ['client_id কলাম যোগ ব্যর্থ: ' . $e->getMessage(), false];
}

// ---- ধাপ ৪: ডিফল্ট সেটিংস যোগ (শুধু যেগুলো নেই — পুরনো মান অপরিবর্তিত থাকে) ----
$defaults = [
    'site_name'                 => 'SmartUID API',
    'currency_symbol'           => '৳',
    'contact_url'               => 'https://t.me/SmartUIDAPI',
    'notice_text'               => '',
    'maintenance_mode'          => '0',
    'maintenance_message'       => 'সিস্টেম রক্ষণাবেক্ষণ চলছে। কিছুক্ষণ পর আবার চেষ্টা করুন।',
    'api_source_url'            => 'https://xoreez.xyz/api/idname.php',
    'api_timeout'               => '15',
    'ssl_verify'                => '1',
    'developer_credit'          => 'SmartUID API',
    'payment_method_1_name'     => 'bKash',
    'payment_method_1_number'   => '',
    'payment_method_2_name'     => 'Nagad',
    'payment_method_2_number'   => '',
    'payment_method_3_name'     => 'Rocket',
    'payment_method_3_number'   => '',
    'payment_instructions'      => 'পেমেন্ট করার সময় অবশ্যই রেফারেন্স হিসেবে আপনার ইমেইল লিখুন। পেমেন্টের পর ফর্মে ট্রানজেকশন আইডি জমা দিন।',
];
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `settings` (
        `setting_key` VARCHAR(50) NOT NULL,
        `setting_value` TEXT DEFAULT NULL,
        `updated_at` TIMESTAMP NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
        PRIMARY KEY (`setting_key`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $stmt = $pdo->prepare("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)");
    $added = 0;
    foreach ($defaults as $k => $v) {
        $stmt->execute([$k, $v]);
        if ($stmt->rowCount() > 0) $added++;
    }
    $steps[] = ["নতুন সেটিংস যোগ হয়েছে (নতুন: {$added} টি)", true];
} catch (Exception $e) {
    $steps[] = ['সেটিংস যোগ ব্যর্থ: ' . $e->getMessage(), false];
}

// ---- ধাপ ৫: পুরনো ব্র্যান্ড নাম আপডেট ("Dev Sketvia" সব জায়গায় বদলে নতুন নাম) ----
try {
    $updatedBrand = 0;
    $cur = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'site_name'")->fetchColumn();
    if ($cur !== false && strtolower(trim((string)$cur)) === 'dev sketvia') {
        $pdo->prepare("UPDATE settings SET setting_value = 'SmartUID API' WHERE setting_key = 'site_name'")->execute();
        $updatedBrand++;
    }
    $cur = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'contact_url'")->fetchColumn();
    if ($cur !== false && strpos((string)$cur, 'DeveloperSketvia01') !== false) {
        $pdo->prepare("UPDATE settings SET setting_value = 'https://t.me/SmartUIDAPI' WHERE setting_key = 'contact_url'")->execute();
        $updatedBrand++;
    }
    $steps[] = ['পুরনো ব্র্যান্ড তথ্য আপডেট হয়েছে' . ($updatedBrand > 0 ? ' (' . $updatedBrand . ' টি সেটিংস)' : ' (আগেই আপডেটেড ছিল)'), true];
} catch (Exception $e) {
    $steps[] = ['ব্র্যান্ড আপডেট ব্যর্থ: ' . $e->getMessage(), false];
}

// ---- ধাপ ৬: এডমিন লগইন সেট — admin / admin (আপনার অনুরোধমতো) ----
try {
    $hash = '$2y$10$Y.ARcGXvenIow3NArum.o.tvah605sloWvSr1CpVQWSkGzCdJsr5W'; // password_hash('admin')
    $stmt = $pdo->query("SELECT id FROM admins LIMIT 1");
    $adminRow = $stmt->fetch();
    if ($adminRow) {
        $pdo->prepare("UPDATE admins SET username = 'admin', password = ? WHERE id = ?")->execute([$hash, $adminRow['id']]);
    } else {
        $pdo->prepare("INSERT INTO admins (username, password) VALUES ('admin', ?)")->execute([$hash]);
    }
    $steps[] = ['এডমিন লগইন সেট হয়েছে → ইউজারনেম: admin | পাসওয়ার্ড: admin', true];
} catch (Exception $e) {
    $steps[] = ['এডমিন লগইন সেট ব্যর্থ: ' . $e->getMessage(), false];
}

// ---- ধাপ ৭: api_logs টেবিলে তারিখের ইনডেক্স (চার্ট দ্রুত করার জন্য) ----
try {
    $exists = $pdo->query("SHOW INDEX FROM api_logs WHERE Key_name = 'idx_created_at'")->fetch();
    if (!$exists) {
        $pdo->exec("ALTER TABLE api_logs ADD INDEX idx_created_at (created_at)");
        $steps[] = ['api_logs টেবিলে তারিখ ইনডেক্স যোগ হয়েছে', true];
    } else {
        $steps[] = ['api_logs ইনডেক্স আগেই আছে', true];
    }
} catch (Exception $e) {
    $steps[] = ['ইনডেক্স যোগ ব্যর্থ (গুরুতর নয়): ' . $e->getMessage(), false];
}

$allOk = !in_array(false, array_column($steps, 1), true);

// ---- সেলফ-ডিলিট ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['self_delete'])) {
    @unlink(__FILE__);
    header('Location: admin.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ডাটাবেস আপগ্রেড v2</title>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif+Bengali:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { font-family: 'Noto Serif Bengali', serif; background: #09090b; color: #e4e4e7; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 20px; }
        .card { background: #111113; border: 1px solid #27272a; border-radius: 18px; padding: 28px; max-width: 560px; width: 100%; }
        .ok { color: #34d399; } .fail { color: #f87171; }
        .step { display: flex; gap: 10px; align-items: flex-start; padding: 10px 0; border-bottom: 1px dashed #27272a; font-size: 14px; }
        .step:last-child { border-bottom: none; }
        button { background: #dc2626; color: #fff; border: none; border-radius: 12px; padding: 12px 24px; font-family: inherit; font-size: 14px; font-weight: 700; cursor: pointer; width: 100%; }
        button:hover { background: #b91c1c; }
    </style>
</head>
<body>
    <div class="card">
        <h1 style="font-size: 20px; margin: 0 0 6px;"><i class="bi bi-database-gear" style="color:#f97316"></i> ডাটাবেস আপগ্রেড v2</h1>
        <p style="font-size: 13px; color: #a1a1aa; margin: 0 0 18px;">নতুন ক্লায়েন্ট রেজিস্ট্রেশন, অর্ডার/পেমেন্ট সিস্টেম ও এডমিন প্যানেলের জন্য প্রয়োজনীয় সেটআপ। আপনার বিদ্যমান ডেটা অক্ষত থাকবে।</p>

        <?php foreach ($steps as $s): ?>
            <div class="step">
                <i class="bi <?= $s[1] ? 'bi-check-circle-fill ok' : 'bi-x-circle-fill fail' ?>"></i>
                <span><?= htmlspecialchars($s[0]) ?></span>
            </div>
        <?php endforeach; ?>

        <?php if ($allOk): ?>
            <div style="margin-top: 18px; padding: 12px 14px; border-radius: 12px; background: rgba(16,185,129,.1); border: 1px solid rgba(16,185,129,.3); color: #6ee7b7; font-size: 13px;">
                <i class="bi bi-check-circle-fill"></i> <strong>আপগ্রেড সফল হয়েছে!</strong><br>
                এডমিন লগইন: <strong>admin / admin</strong> — লগইনের পর Settings → এডমিন অ্যাকাউন্ট থেকে বদলে নিন।<br>
                এখন নিরাপত্তার জন্য নিচের বাটন দিয়ে এই ফাইলটি ডিলিট করুন।
            </div>
            <form method="POST" style="margin-top: 16px;">
                <button type="submit" name="self_delete" value="1"><i class="bi bi-trash3"></i> আপগ্রেড ফাইল ডিলিট করুন ও এডমিন প্যানেলে যান</button>
            </form>
        <?php else: ?>
            <div style="margin-top: 18px; padding: 12px 14px; border-radius: 12px; background: rgba(239,68,68,.1); border: 1px solid rgba(239,68,68,.3); color: #fca5a5; font-size: 13px;">
                <i class="bi bi-x-circle-fill"></i> কিছু ধাপ ব্যর্থ হয়েছে। ডাটাবেস কানেকশন ও ইউজার পারমিশন পরীক্ষা করুন।
            </div>
        <?php endif; ?>

        <p style="font-size: 12px; color: #71717a; margin: 16px 0 0;">পরবর্তী ধাপ: <strong>admin.php</strong> খুলুন — ইউজারনেম <strong>admin</strong>, পাসওয়ার্ড <strong>admin</strong>।</p>
    </div>
</body>
</html>
