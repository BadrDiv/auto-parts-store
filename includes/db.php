<?php
// =========================================================
// منصة الوكالة (ALWAKALA) - الاتصال بقاعدة البيانات والإعدادات المركزية
// الإصدار V5.6
// =========================================================

// 1. تحميل إعدادات البيئة المعزولة (.env)
function loadEnv($path) {
    if (!file_exists($path)) return [];
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $vars = [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') continue;
        $parts = explode('=', $line, 2);
        if (count($parts) === 2) {
            $vars[trim($parts[0])] = trim($parts[1]);
        }
    }
    return $vars;
}

$ENV = loadEnv(__DIR__ . '/../.env');

// 2. ضبط التوقيت المحلي
date_default_timezone_set($ENV['TIMEZONE'] ?? 'Asia/Aden');

// 3. الاتصال بقاعدة البيانات
$db_file = __DIR__ . '/../' . ($ENV['DB_PATH'] ?? 'alwakala.db');

try {
    $pdo = new PDO("sqlite:" . $db_file);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("PRAGMA foreign_keys = ON;");
    $pdo->exec("PRAGMA journal_mode = WAL;");

    // ---------------------------------------------------------
    // 4. إنشاء الجداول تلقائياً
    // ---------------------------------------------------------

    // أ) جدول الإدارة العليا
    $pdo->exec("CREATE TABLE IF NOT EXISTS admins (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT UNIQUE NOT NULL,
        password TEXT NOT NULL,
        created_at TEXT DEFAULT CURRENT_TIMESTAMP
    )");

    // إضافة الحسابين الافتراضيين إذا كان الجدول فارغاً
    $adminCount = $pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();
    if ($adminCount == 0) {
        $user1 = $ENV['ADMIN_USER_1'] ?? 'badr';
        $pass1 = password_hash($ENV['ADMIN_PASS_1'] ?? 'Temp@1234', PASSWORD_DEFAULT);
        $user2 = $ENV['ADMIN_USER_2'] ?? 'nasrallah';
        $pass2 = password_hash($ENV['ADMIN_PASS_2'] ?? 'Temp@1234', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO admins (username, password) VALUES (?, ?)");
        $stmt->execute([$user1, $pass1]);
        $stmt->execute([$user2, $pass2]);
    }

    // ب) جدول المحلات
    $pdo->exec("CREATE TABLE IF NOT EXISTS shops (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        username TEXT UNIQUE NOT NULL,
        password TEXT NOT NULL,
        address TEXT DEFAULT '',
        phone TEXT DEFAULT '',
        whatsapp TEXT DEFAULT '',
        extra_phones TEXT DEFAULT '[]',
        extra_whatsapps TEXT DEFAULT '[]',
        logo TEXT DEFAULT '',
        lat REAL DEFAULT 15.3547,
        lng REAL DEFAULT 44.2067,
        open_hour INTEGER DEFAULT 8,
        close_hour INTEGER DEFAULT 21,
        hours_text TEXT DEFAULT '8:00 صباحاً - 9:00 مساءً',
        has_delivery INTEGER DEFAULT 0,
        condition_tag TEXT DEFAULT 'جديد + تشليح',
        brands TEXT DEFAULT '[]',
        active INTEGER DEFAULT 1,
        sub_start TEXT DEFAULT '',
        sub_end TEXT DEFAULT '',
        created_at TEXT DEFAULT CURRENT_TIMESTAMP
    )");

    // ج) جدول القطع
    $pdo->exec("CREATE TABLE IF NOT EXISTS parts (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        shop_id INTEGER NOT NULL,
        name TEXT NOT NULL,
        part_number TEXT DEFAULT '',
        brand TEXT DEFAULT '',
        model TEXT DEFAULT '',
        category TEXT DEFAULT '',
        condition TEXT DEFAULT 'جديد فقط',
        price TEXT DEFAULT '',
        price_num REAL DEFAULT 999999999,
        contact_for_price INTEGER DEFAULT 0,
        image TEXT DEFAULT '',
        description TEXT DEFAULT '',
        available INTEGER DEFAULT 1,
        updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE
    )");

    // د) جدول البلاغات (مع مربع نص حر)
    $pdo->exec("CREATE TABLE IF NOT EXISTS reports (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        shop_id INTEGER NOT NULL,
        part_id INTEGER NOT NULL,
        reason TEXT NOT NULL,
        details TEXT DEFAULT '',
        ip_address TEXT DEFAULT '',
        created_at TEXT DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE,
        FOREIGN KEY (part_id) REFERENCES parts(id) ON DELETE CASCADE
    )");

    // هـ) جدول سجل النظام (System Log)
    $pdo->exec("CREATE TABLE IF NOT EXISTS system_log (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        event_type TEXT NOT NULL,
        event_detail TEXT DEFAULT '',
        ip_address TEXT DEFAULT '',
        user_agent TEXT DEFAULT '',
        user_id INTEGER DEFAULT NULL,
        user_role TEXT DEFAULT '',
        created_at TEXT DEFAULT CURRENT_TIMESTAMP
    )");

    // ---------------------------------------------------------
    // 5. التحديث التلقائي الآمن لقاعدة بيانات قديمة (Auto-Migration)
    // ---------------------------------------------------------
    function addColumnIfNotExists($pdo, $table, $column, $definition) {
        $stmt = $pdo->query("PRAGMA table_info($table)");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN, 1);
        if (!empty($columns) && !in_array($column, $columns)) {
            $pdo->exec("ALTER TABLE $table ADD COLUMN $column $definition");
        }
    }

    addColumnIfNotExists($pdo, 'shops', 'logo', 'TEXT DEFAULT ""');
    addColumnIfNotExists($pdo, 'shops', 'sub_start', 'TEXT DEFAULT ""');
    addColumnIfNotExists($pdo, 'shops', 'sub_end', 'TEXT DEFAULT ""');
    addColumnIfNotExists($pdo, 'shops', 'extra_phones', 'TEXT DEFAULT "[]"');
    addColumnIfNotExists($pdo, 'shops', 'extra_whatsapps', 'TEXT DEFAULT "[]"');
    addColumnIfNotExists($pdo, 'reports', 'ip_address', 'TEXT DEFAULT ""');
    addColumnIfNotExists($pdo, 'reports', 'details', 'TEXT DEFAULT ""');

} catch (PDOException $e) {
    die("خطأ في الاتصال بقاعدة البيانات: " . $e->getMessage());
}

// ---------------------------------------------------------
// 6. نظام سجل النظام (System Log)
// ---------------------------------------------------------
function logEvent($pdo, $type, $detail = '', $userId = null, $role = '') {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);
        $now = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare("INSERT INTO system_log (event_type, event_detail, ip_address, user_agent, user_id, user_role, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$type, $detail, $ip, $ua, $userId, $role, $now]);
    } catch (PDOException $e) {
        // لا نوقف التطبيق بسبب خطأ في السجل
    }
}

// تسجيل كل زيارة (فقط GET requests للصفحات الرئيسية)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && !isset($_GET['download_csv_template'])) {
    $page = basename($_SERVER['PHP_SELF']);
    if (in_array($page, ['index.php', 'shop.php', 'part.php'])) {
        logEvent($pdo, 'page_view', $page);
    }
}

// ---------------------------------------------------------
// 7. حماية من الطلبات المتكررة (Rate Limiting بسيط)
// ---------------------------------------------------------
function checkRateLimit($pdo, $action, $maxPerMinute = 30) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $since = date('Y-m-d H:i:s', strtotime('-1 minute'));
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM system_log WHERE ip_address = ? AND event_type = ? AND created_at >= ?");
    $stmt->execute([$ip, $action, $since]);
    $count = (int)$stmt->fetchColumn();
    if ($count >= $maxPerMinute) {
        logEvent($pdo, 'rate_limit_hit', "Action: $action, Count: $count from IP: $ip");
        return false;
    }
    return true;
}

// ---------------------------------------------------------
// 8. القوائم الشاملة المشتركة
// ---------------------------------------------------------
$CAR_BRANDS = [
    'أودي', 'أيسوزو', 'إنفينيتي', 'بي إم دبليو', 'بيجو', 'تويوتا', 'جاك', 'جيب',
    'جيلي', 'جيمس (GMC)', 'شانجان', 'شفروليه', 'سوبارو', 'سوزوكي', 'فورد',
    'فولكس فاجن', 'كاديلاك', 'كيا', 'لاند روفر', 'لكزس', 'مازدا', 'مرسيدس بنز',
    'ميتسوبيشي', 'نيسان', 'هوندا', 'هيونداي', 'أخرى'
];

$PART_CATEGORIES = [
    'المحرك والميكانيكا',
    'الجيربوكس والدفرنس',
    'الهيكل الخارجي والسمكرة',
    'الكهرباء والحساسات',
    'الفرامل والمكابح',
    'نظام التبريد والرديتر',
    'العفشة ونظام التعليق',
    'الفلاتر والزيوت',
    'الإضاءة والأنوار',
    'الداخلية والمقاعد',
    'التكييف',
    'الإكسسوارات والزينة',
    'أخرى'
];

$COUNTRY_CODES = [
    '967' => 'اليمن (+967)',
    '966' => 'السعودية (+966)',
    '971' => 'الإمارات (+971)',
    '968' => 'عمان (+968)',
    '965' => 'الكويت (+965)',
    '974' => 'قطر (+974)',
    '973' => 'البحرين (+973)',
    '20'  => 'مصر (+20)',
    '962' => 'الأردن (+962)'
];

$SUPPORT_WHATSAPP = $ENV['SUPPORT_WHATSAPP'] ?? '967770037401';

// ---------------------------------------------------------
// 9. دوال مساعدة عامة
// ---------------------------------------------------------
function formatWhatsappNumber($code, $number) {
    $number = preg_replace('/[^0-9]/', '', $number);
    $code = preg_replace('/[^0-9]/', '', $code);
    if (empty($number)) return '';
    if (strpos($number, $code) === 0) {
        return $number;
    }
    $number = ltrim($number, '0');
    return $code . $number;
}

function deleteImageFile($relativePath) {
    if (empty($relativePath)) return;
    if (strpos($relativePath, 'http') === 0) return;
    $fullPath = __DIR__ . '/../' . ltrim($relativePath, '/');
    if (file_exists($fullPath) && is_file($fullPath)) {
        @unlink($fullPath);
    }
}

// الحد الأقصى للأرقام الإضافية (1-2 ، الباقي للبريميوم)
$MAX_EXTRA_PHONES = 2;
$MAX_EXTRA_WHATSAPPS = 2;
?>
