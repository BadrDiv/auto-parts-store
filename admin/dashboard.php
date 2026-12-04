<?php
session_start();
require_once '../includes/db.php';

// تسجيل الخروج
if (isset($_GET['logout'])) {
    if (!empty($_SESSION['admin_logged_in'])) {
        logEvent($pdo, 'admin_logout', "Admin: " . ($_SESSION['admin_name'] ?? ''), $_SESSION['admin_id'] ?? null, 'admin');
    }
    session_destroy();
    header('Location: login.php');
    exit;
}

// حماية الصفحة: التأكد من تسجيل دخول الإدارة
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$currentAdminId   = intval($_SESSION['admin_id'] ?? 0);
$currentAdminName = $_SESSION['admin_name'] ?? 'مشرف';

// دالة مساعدة لحساب الأيام المتبقية للاشتراك
function calcSubDays($subEnd) {
    if (empty($subEnd)) return null;
    $today = new DateTime(date('Y-m-d'));
    $end   = new DateTime(substr($subEnd, 0, 10));
    return (int)$today->diff($end)->format('%r%a');
}

// دالة مساعدة لرفع شعار المحل من لوحة الإدارة
function handleAdminImageUpload($fileKey, $prefix = 'logo') {
    if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $_FILES[$fileKey]['tmp_name']);
    finfo_close($finfo);

    if (!isset($allowed[$mime])) {
        return false;
    }
    $uploadDir = __DIR__ . '/../images/uploads/';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0755, true);
    }
    $filename = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    if (move_uploaded_file($_FILES[$fileKey]['tmp_name'], $uploadDir . $filename)) {
        return 'images/uploads/' . $filename;
    }
    return false;
}

// معالجة طلبات AJAX من لوحة الإدارة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    $action = $_POST['action'];

    try {
        // 1. إضافة محل جديد (مع الشعار، مفتاح الدولة، تعدد الأرقام، والاشتراك)
        if ($action === 'add_shop') {
            $name       = trim($_POST['name'] ?? '');
            $address    = trim($_POST['address'] ?? '');
            $phone      = trim($_POST['phone'] ?? '');
            $waCode     = trim($_POST['wa_code'] ?? '967');
            $waRaw      = trim($_POST['whatsapp'] ?? '');
            $whatsapp   = formatWhatsappNumber($waCode, $waRaw);
            $username   = trim($_POST['username'] ?? '');
            $password   = trim($_POST['password'] ?? '');
            $lat        = trim($_POST['lat'] ?? '') !== '' ? (float)$_POST['lat'] : 15.3547;
            $lng        = trim($_POST['lng'] ?? '') !== '' ? (float)$_POST['lng'] : 44.2067;
            $delivery   = isset($_POST['delivery']) && $_POST['delivery'] === '1' ? 1 : 0;
            $subDays    = max(1, intval($_POST['sub_days'] ?? 30));

            $extraPhonesRaw = json_decode($_POST['extra_phones'] ?? '[]', true);
            $extraPhones = [];
            if (is_array($extraPhonesRaw)) {
                foreach ($extraPhonesRaw as $p) {
                    $p = trim($p);
                    if ($p !== '') $extraPhones[] = $p;
                }
            }

            $extraWaRaw = json_decode($_POST['extra_whatsapps'] ?? '[]', true);
            $extraWhatsapps = [];
            if (is_array($extraWaRaw)) {
                foreach ($extraWaRaw as $w) {
                    $formatted = formatWhatsappNumber($w['code'] ?? '967', $w['num'] ?? '');
                    if ($formatted !== '') $extraWhatsapps[] = $formatted;
                }
            }

            if ($name === '' || $username === '' || $password === '') {
                echo json_encode(['success' => false, 'message' => 'يرجى تعبئة جميع الحقول المطلوبة']);
                exit;
            }

            $chk = $pdo->prepare("SELECT id FROM shops WHERE username = ?");
            $chk->execute([$username]);
            if ($chk->fetch()) {
                echo json_encode(['success' => false, 'message' => 'اسم المستخدم مستخدم مسبقاً لمحل آخر']);
                exit;
            }

            $uploadedLogo = handleAdminImageUpload('logo_file', 'logo');
            if ($uploadedLogo === false) {
                echo json_encode(['success' => false, 'message' => 'صيغة صورة المحل غير مدعومة (استخدم JPG أو PNG أو WEBP)']);
                exit;
            }
            $logoPath = $uploadedLogo ?: '';

            $subStart = date('Y-m-d');
            $subEnd   = date('Y-m-d', strtotime("+$subDays days"));
            $hashedPass = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("
                INSERT INTO shops (name, username, password, address, phone, whatsapp, extra_phones, extra_whatsapps, logo, lat, lng, has_delivery, active, sub_start, sub_end)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)
            ");
            $stmt->execute([
                $name, $username, $hashedPass, $address, $phone, $whatsapp,
                json_encode($extraPhones, JSON_UNESCAPED_UNICODE),
                json_encode($extraWhatsapps, JSON_UNESCAPED_UNICODE),
                $logoPath, $lat, $lng, $delivery, $subStart, $subEnd
            ]);
            $newId = (int)$pdo->lastInsertId();

            logEvent($pdo, 'admin_add_shop', "Added shop #{$newId}: {$name} ({$username})", $currentAdminId, 'admin');

            echo json_encode([
                'success' => true,
                'shop' => [
                    'id'        => $newId,
                    'name'      => $name,
                    'logo'      => $logoPath,
                    'address'   => $address,
                    'username'  => $username,
                    'phone'     => $phone,
                    'delivery'  => (bool)$delivery,
                    'active'    => true,
                    'sub_start' => $subStart,
                    'sub_end'   => $subEnd,
                    'days_left' => calcSubDays($subEnd)
                ]
            ]);
            exit;
        }

        // 2. تمديد اشتراك المحل بعدد أيام مخصص
        if ($action === 'renew_sub') {
            $id   = intval($_POST['id'] ?? 0);
            $days = intval($_POST['days'] ?? 0);
            if ($days < 1) {
                echo json_encode(['success' => false, 'message' => 'يرجى إدخال عدد أيام صحيح (1 فأكثر)']);
                exit;
            }

            $stmt = $pdo->prepare("SELECT name, sub_end FROM shops WHERE id = ?");
            $stmt->execute([$id]);
            $shop = $stmt->fetch();
            if (!$shop) {
                echo json_encode(['success' => false, 'message' => 'المحل غير موجود']);
                exit;
            }

            $today = date('Y-m-d');
            $baseDate = (!empty($shop['sub_end']) && $shop['sub_end'] >= $today) ? $shop['sub_end'] : $today;
            $newEnd   = date('Y-m-d', strtotime($baseDate . " +$days days"));

            $upd = $pdo->prepare("UPDATE shops SET sub_start = COALESCE(NULLIF(sub_start, ''), ?), sub_end = ?, active = 1 WHERE id = ?");
            $upd->execute([$today, $newEnd, $id]);

            logEvent($pdo, 'admin_renew_sub', "Renewed shop #{$id} ({$shop['name']}) by +{$days} days -> {$newEnd}", $currentAdminId, 'admin');

            echo json_encode([
                'success'   => true,
                'sub_end'   => $newEnd,
                'days_left' => calcSubDays($newEnd)
            ]);
            exit;
        }

        // 3. إعادة تعيين كلمة مرور محل
        if ($action === 'reset_shop_pass') {
            $id      = intval($_POST['id'] ?? 0);
            $newPass = trim($_POST['new_password'] ?? '');
            if (strlen($newPass) < 4) {
                echo json_encode(['success' => false, 'message' => 'كلمة المرور يجب أن تكون 4 أحرف على الأقل']);
                exit;
            }
            $hashed = password_hash($newPass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE shops SET password = ? WHERE id = ?");
            $stmt->execute([$hashed, $id]);
            logEvent($pdo, 'admin_reset_pass', "Reset password for shop #{$id}", $currentAdminId, 'admin');
            echo json_encode(['success' => true]);
            exit;
        }

        // 4. تغيير كلمة مرور الأدمن الحالي فقط
        if ($action === 'change_admin_pass') {
            $current = trim($_POST['current_password'] ?? '');
            $newPass = trim($_POST['new_password'] ?? '');
            $confirm = trim($_POST['confirm_password'] ?? '');

            if ($current === '' || $newPass === '' || $confirm === '') {
                echo json_encode(['success' => false, 'message' => 'يرجى تعبئة جميع الحقول']);
                exit;
            }
            if ($newPass !== $confirm) {
                echo json_encode(['success' => false, 'message' => 'كلمة المرور الجديدة وتأكيدها غير متطابقين']);
                exit;
            }
            if (strlen($newPass) < 6) {
                echo json_encode(['success' => false, 'message' => 'كلمة المرور الجديدة يجب أن تكون 6 أحرف على الأقل']);
                exit;
            }

            $stmt = $pdo->prepare("SELECT password FROM admins WHERE id = ? LIMIT 1");
            $stmt->execute([$currentAdminId]);
            $admin = $stmt->fetch();

            if (!$admin || ($current !== $admin['password'] && !password_verify($current, $admin['password']))) {
                echo json_encode(['success' => false, 'message' => 'كلمة المرور الحالية غير صحيحة']);
                exit;
            }

            $hashed = password_hash($newPass, PASSWORD_DEFAULT);
            $upd = $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?");
            $upd->execute([$hashed, $currentAdminId]);
            logEvent($pdo, 'admin_change_pass', "Admin {$currentAdminName} updated own password", $currentAdminId, 'admin');

            echo json_encode(['success' => true, 'message' => 'تم تحديث كلمة مرور حسابك بنجاح']);
            exit;
        }

        if ($action === 'toggle_shop') {
            $id = intval($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE shops SET active = CASE WHEN active = 1 THEN 0 ELSE 1 END WHERE id = ?");
            $stmt->execute([$id]);
            logEvent($pdo, 'admin_toggle_shop', "Toggled status for shop #{$id}", $currentAdminId, 'admin');
            echo json_encode(['success' => true]);
            exit;
        }

        if ($action === 'delete_shop') {
            $id = intval($_POST['id'] ?? 0);

            $sStmt = $pdo->prepare("SELECT name, logo FROM shops WHERE id = ?");
            $sStmt->execute([$id]);
            $sRow = $sStmt->fetch();
            if ($sRow) {
                deleteImageFile($sRow['logo'] ?? '');
            }
            $pStmt = $pdo->prepare("SELECT image FROM parts WHERE shop_id = ?");
            $pStmt->execute([$id]);
            foreach ($pStmt->fetchAll() as $pRow) {
                deleteImageFile($pRow['image'] ?? '');
            }

            $stmt = $pdo->prepare("DELETE FROM shops WHERE id = ?");
            $stmt->execute([$id]);
            logEvent($pdo, 'admin_delete_shop', "Deleted shop #{$id}: " . ($sRow['name'] ?? ''), $currentAdminId, 'admin');
            echo json_encode(['success' => true]);
            exit;
        }

        if ($action === 'resolve_report') {
            $id = intval($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM reports WHERE id = ?");
            $stmt->execute([$id]);
            logEvent($pdo, 'admin_resolve_report', "Resolved report #{$id}", $currentAdminId, 'admin');
            echo json_encode(['success' => true]);
            exit;
        }

        // 5. جلب وتحديث سجل النظام (System Log)
        if ($action === 'fetch_logs') {
            $logsStmt = $pdo->query("SELECT * FROM system_log ORDER BY id DESC LIMIT 300");
            $logs = $logsStmt->fetchAll();

            $since10m = date('Y-m-d H:i:s', strtotime('-10 minutes'));
            $ipStmt = $pdo->prepare("
                SELECT ip_address, COUNT(*) AS req_count
                FROM system_log
                WHERE created_at >= ?
                GROUP BY ip_address
                ORDER BY req_count DESC
                LIMIT 10
            ");
            $ipStmt->execute([$since10m]);
            $topIps = $ipStmt->fetchAll();

            echo json_encode(['success' => true, 'logs' => $logs, 'top_ips' => $topIps]);
            exit;
        }

        if ($action === 'clear_logs') {
            $pdo->exec("DELETE FROM system_log");
            logEvent($pdo, 'admin_clear_logs', "System log cleared by {$currentAdminName}", $currentAdminId, 'admin');
            echo json_encode(['success' => true]);
            exit;
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'حدث خطأ في قاعدة البيانات']);
        exit;
    }
}

// جلب جميع المحلات
$shopsStmt = $pdo->query("SELECT id, name, logo, address, username, phone, has_delivery, active, sub_start, sub_end FROM shops ORDER BY id DESC");
$dbAdminShops = [];
foreach ($shopsStmt->fetchAll() as $s) {
    $dbAdminShops[] = [
        'id'        => (int)$s['id'],
        'name'      => $s['name'],
        'logo'      => $s['logo'] ?? '',
        'address'   => $s['address'],
        'username'  => $s['username'],
        'phone'     => $s['phone'],
        'delivery'  => (bool)$s['has_delivery'],
        'active'    => (bool)$s['active'],
        'sub_start' => $s['sub_start'] ?? '',
        'sub_end'   => $s['sub_end'] ?? '',
        'days_left' => calcSubDays($s['sub_end'] ?? '')
    ];
}

// جلب البلاغات مع تفاصيل النص الحر
$reportsStmt = $pdo->query("
    SELECT r.id, r.reason, r.details, r.created_at, s.name AS shop_name, p.name AS part_name
    FROM reports r
    LEFT JOIN shops s ON r.shop_id = s.id
    LEFT JOIN parts p ON r.part_id = p.id
    ORDER BY r.id DESC
");
$dbAdminReports = [];
foreach ($reportsStmt->fetchAll() as $r) {
    $dbAdminReports[] = [
        'id'       => (int)$r['id'],
        'shopName' => $r['shop_name'] ?: 'محل محذوف',
        'partName' => $r['part_name'] ?: 'قطعة محذوفة',
        'reason'   => $r['reason'],
        'details'  => $r['details'] ?? '',
        'date'     => date('Y-m-d H:i', strtotime($r['created_at']))
    ];
}

// جلب أحدث 300 سجل للنظام + أعلى الـ IPs نشاطاً في آخر 10 دقائق
$logsStmt = $pdo->query("SELECT * FROM system_log ORDER BY id DESC LIMIT 300");
$dbSystemLogs = $logsStmt->fetchAll();

$since10m = date('Y-m-d H:i:s', strtotime('-10 minutes'));
$ipStmt = $pdo->prepare("
    SELECT ip_address, COUNT(*) AS req_count
    FROM system_log
    WHERE created_at >= ?
    GROUP BY ip_address
    ORDER BY req_count DESC
    LIMIT 10
");
$ipStmt->execute([$since10m]);
$dbTopIps = $ipStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة الإدارة العليا | منصة الوكالة (ALWAKALA)</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/all.min.css">
    <link rel="stylesheet" href="../css/style.css?v=<?php echo @filemtime(__DIR__ . '/../css/style.css'); ?>">
    <script>
        if (localStorage.getItem('alwakala_theme') === 'light') {
            document.documentElement.setAttribute('data-theme', 'light');
        }
    </script>
    <style>
        .dash-header {
            background: var(--nav-bg);
            backdrop-filter: blur(16px);
            border-bottom: 1px solid var(--border);
            padding: 14px 0;
            position: sticky;
            top: 0;
            z-index: 900;
        }
        .dash-nav { display: flex; justify-content: space-between; align-items: center; gap: 14px; flex-wrap: wrap; }
        .admin-logo-icon {
            width: 44px; height: 44px; border-radius: 13px;
            background: linear-gradient(135deg, var(--gold), #d97706);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3rem; color: #fff; box-shadow: 0 6px 18px rgba(245, 158, 11, 0.3);
        }
        .dash-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .btn-logout {
            background: var(--danger-soft); color: var(--danger);
            border: 1px solid rgba(239, 68, 68, 0.3); padding: 8px 14px;
            border-radius: var(--radius-sm); text-decoration: none;
            font-weight: 800; font-size: 0.86rem; display: inline-flex; align-items: center; gap: 6px;
            transition: var(--transition);
        }
        .btn-logout:hover { background: var(--danger); color: #fff; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 18px; margin: 28px 0; }
        .stat-card {
            background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-md);
            padding: 20px; display: flex; align-items: center; gap: 16px; box-shadow: var(--card-shadow);
        }
        .stat-icon { width: 52px; height: 52px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; }
        .stat-info span { display: block; color: var(--text-muted); font-size: 0.84rem; font-weight: 700; }
        .stat-info strong { font-size: 1.55rem; font-weight: 900; }
        .dash-tabs { display: flex; gap: 10px; margin-bottom: 22px; flex-wrap: wrap; }
        .tab-btn {
            background: var(--bg-card); border: 1px solid var(--border); color: var(--text-secondary);
            padding: 10px 18px; border-radius: 50px; font-size: 0.9rem; font-weight: 800;
            cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: var(--transition);
        }
        .tab-btn.active {
            background: linear-gradient(135deg, var(--gold), #d97706); color: #fff;
            border-color: transparent; box-shadow: 0 6px 18px rgba(245, 158, 11, 0.3);
        }
        .panel-card {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius-lg); padding: 24px; box-shadow: var(--card-shadow); margin-bottom: 28px;
        }
        .panel-top { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; margin-bottom: 20px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 16px; }
        .field label { display: block; font-size: 0.85rem; font-weight: 700; margin-bottom: 6px; color: var(--text-secondary); }
        .field input, .field select {
            width: 100%; background: var(--bg-input); border: 1px solid var(--border); color: var(--text-main);
            padding: 11px 14px; border-radius: var(--radius-sm); font-size: 0.92rem; font-weight: 600; outline: none; transition: var(--transition);
        }
        .field input:focus, .field select:focus { border-color: var(--gold); box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.2); }
        .wa-row { display: flex; gap: 8px; }
        .wa-row select { width: 135px; flex-shrink: 0; }
        .extra-list { display: flex; flex-direction: column; gap: 8px; margin-top: 8px; }
        .extra-item { display: flex; gap: 8px; align-items: center; }
        .btn-mini-add {
            margin-top: 8px; background: var(--bg-input); border: 1px dashed var(--border);
            color: var(--gold); padding: 6px 12px; border-radius: 8px; font-size: 0.8rem; font-weight: 800; cursor: pointer;
        }
        .btn-mini-add:hover { border-color: var(--gold); }
        .password-wrap { position: relative; }
        .password-wrap input { padding-left: 42px; }
        .toggle-pass-btn {
            position: absolute; left: 10px; top: 50%; transform: translateY(-50%);
            background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: 0.95rem;
            width: 30px; height: 30px; display: flex; align-items: center; justify-content: center;
        }
        .checkbox-row { display: flex; align-items: center; gap: 10px; margin-top: 14px; cursor: pointer; font-weight: 700; font-size: 0.9rem; }
        .checkbox-row input { width: 18px; height: 18px; accent-color: var(--gold); }
        .table-wrap { overflow-x: auto; }
        .admin-table { width: 100%; border-collapse: collapse; min-width: 850px; }
        .admin-table th, .admin-table td { padding: 14px 12px; text-align: right; border-bottom: 1px solid var(--border); font-size: 0.9rem; }
        .admin-table th { color: var(--text-muted); font-weight: 800; font-size: 0.84rem; }
        .action-btns { display: flex; gap: 6px; flex-wrap: wrap; }
        .btn-sm-icon {
            width: 34px; height: 34px; border-radius: 8px; border: 1px solid var(--border);
            background: var(--bg-input); color: var(--text-main); cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center; text-decoration: none; transition: var(--transition);
        }
        .btn-sm-icon:hover { border-color: var(--gold); color: var(--gold); }
        .btn-sm-icon.del:hover { border-color: var(--danger); color: var(--danger); background: var(--danger-soft); }
        .btn-sm-icon.ok:hover { border-color: var(--accent); color: var(--accent); background: var(--accent-soft); }
        .sub-pill { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 0.78rem; font-weight: 800; }
        .sub-ok { background: var(--accent-soft); color: var(--accent); }
        .sub-exp { background: var(--danger-soft); color: var(--danger); }
        .modal-backdrop {
            position: fixed; inset: 0; background: rgba(0,0,0,0.65); z-index: 2000;
            display: none; align-items: center; justify-content: center; padding: 20px;
        }
        .modal-box {
            background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-lg);
            width: 100%; max-width: 440px; padding: 24px; box-shadow: var(--card-shadow);
        }
        .modal-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
        .quick-days-row { display: flex; gap: 8px; flex-wrap: wrap; margin: 10px 0 16px; }
        .quick-day-pill {
            background: var(--bg-input); border: 1px solid var(--border); color: var(--text-secondary);
            padding: 5px 12px; border-radius: 50px; font-size: 0.8rem; font-weight: 800; cursor: pointer;
        }
        .quick-day-pill:hover { border-color: var(--gold); color: var(--gold); }
        .ip-monitor-bar {
            display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 18px;
            padding: 14px; background: var(--bg-input); border: 1px solid var(--border); border-radius: var(--radius-sm);
        }
        .ip-chip {
            display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px;
            border-radius: 8px; font-size: 0.78rem; font-weight: 700;
            background: var(--bg-card); border: 1px solid var(--border);
        }
        .ip-chip.danger { border-color: var(--danger); color: var(--danger); background: var(--danger-soft); }
        .log-badge {
            display: inline-block; padding: 3px 9px; border-radius: 6px; font-size: 0.75rem; font-weight: 800;
            background: var(--bg-input); border: 1px solid var(--border);
        }
        .log-badge.danger { background: var(--danger-soft); color: var(--danger); border-color: rgba(239,68,68,0.35); }
        .log-badge.warn { background: var(--gold-soft); color: var(--gold); border-color: rgba(245,158,11,0.35); }
        .log-badge.ok { background: var(--accent-soft); color: var(--accent); border-color: rgba(16,185,129,0.35); }
    </style>
</head>
<body>

<header class="dash-header">
    <div class="container dash-nav">
        <div class="logo">
            <div class="admin-logo-icon"><i class="fa-solid fa-shield-halved"></i></div>
            <div class="logo-text">
                <span>الإدارة العليا</span>
                <small style="color: var(--gold);">مرحباً، <?php echo htmlspecialchars($currentAdminName); ?></small>
            </div>
        </div>

        <div class="dash-actions">
            <a href="../index.php" target="_blank" class="btn-filter">
                <i class="fa-solid fa-globe"></i> عرض الموقع
            </a>
            <button type="button" class="icon-btn" id="adminThemeBtn" title="تغيير المظهر">
                <i class="fa-solid fa-sun"></i>
            </button>
            <a href="?logout=1" class="btn-logout">
                <i class="fa-solid fa-right-from-bracket"></i> خروج
            </a>
        </div>
    </div>
</header>

<main class="container" style="padding-bottom: 50px;">
    <!-- إحصائيات المنصة -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon" style="background: var(--accent-soft); color: var(--accent);"><i class="fa-solid fa-store"></i></div>
            <div class="stat-info"><span>إجمالي المحلات</span><strong id="statShops">0</strong></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background: var(--gold-soft); color: var(--gold);"><i class="fa-solid fa-circle-check"></i></div>
            <div class="stat-info"><span>محلات نشطة</span><strong id="statActiveShops">0</strong></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background: var(--danger-soft); color: var(--danger);"><i class="fa-solid fa-flag"></i></div>
            <div class="stat-info"><span>بلاغات قيد المراجعة</span><strong id="statReports">0</strong></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background: rgba(6,182,212,0.12); color: var(--accent-2);"><i class="fa-solid fa-list-check"></i></div>
            <div class="stat-info"><span>أحداث السجل المسجلة</span><strong id="statLogs"><?php echo count($dbSystemLogs); ?></strong></div>
        </div>
    </div>

    <!-- التبويبات -->
    <div class="dash-tabs">
        <button type="button" class="tab-btn active" data-tab="shopsTab"><i class="fa-solid fa-store"></i> المحلات والاشتراكات</button>
        <button type="button" class="tab-btn" data-tab="addShopTab"><i class="fa-solid fa-plus"></i> إضافة محل جديد</button>
        <button type="button" class="tab-btn" data-tab="reportsTab"><i class="fa-solid fa-triangle-exclamation"></i> بلاغات الزبائن</button>
        <button type="button" class="tab-btn" data-tab="systemLogTab"><i class="fa-solid fa-shield-halved"></i> سجل النظام (System Log)</button>
        <button type="button" class="tab-btn" data-tab="securityTab"><i class="fa-solid fa-key"></i> أمان حسابي</button>
    </div>

    <!-- 1. تبويب إدارة المحلات -->
    <section id="shopsTab" class="panel-card tab-content">
        <div class="panel-top">
            <h2>قائمة المحلات المستضافة</h2>
            <div class="input-group" style="min-width: 260px;">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="adminShopSearch" placeholder="ابحث باسم المحل أو المستخدم...">
            </div>
        </div>

        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>المحل والعنوان</th>
                        <th>حساب الدخول</th>
                        <th>التواصل</th>
                        <th>الاشتراك</th>
                        <th>الحالة</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>
                <tbody id="adminShopsTable"></tbody>
            </table>
        </div>
    </section>

    <!-- 2. تبويب إضافة محل جديد -->
    <section id="addShopTab" class="panel-card tab-content" style="display: none;">
        <h2 style="margin-bottom: 20px;">استضافة محل جديد وإنشاء حسابه</h2>
        <form id="addShopForm" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="field">
                    <label>شعار / صورة المحل (اختياري)</label>
                    <input type="file" id="newShopLogo" accept="image/*">
                    <div class="file-status-note" id="newShopLogoNote"></div>
                </div>
                <div class="field">
                    <label>اسم المحل *</label>
                    <input type="text" id="newShopName" placeholder="مثال: محل الجزيرة لقطع الغيار" required>
                </div>
                <div class="field">
                    <label>العنوان / الشارع *</label>
                    <input type="text" id="newShopAddress" placeholder="مثال: شارع تعز - جولة 45" required>
                </div>
                <div class="field">
                    <label>رقم الاتصال الأساسي *</label>
                    <input type="text" id="newShopPhone" placeholder="777XXXXXX" required>
                    <div id="extraPhonesList" class="extra-list"></div>
                    <button type="button" class="btn-mini-add" onclick="addExtraPhone()">+ إضافة رقم اتصال آخر</button>
                </div>
                <div class="field">
                    <label>رقم الواتساب الأساسي *</label>
                    <div class="wa-row">
                        <select id="newShopWaCode">
                            <?php foreach ($COUNTRY_CODES as $code => $label): ?>
                                <option value="<?php echo $code; ?>"><?php echo $label; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" id="newShopWa" placeholder="777XXXXXX" required>
                    </div>
                    <div id="extraWaList" class="extra-list"></div>
                    <button type="button" class="btn-mini-add" onclick="addExtraWa()">+ إضافة رقم واتساب آخر</button>
                </div>
                <div class="field">
                    <label>اسم مستخدم صاحب المحل *</label>
                    <input type="text" id="newShopUser" placeholder="مثال: jazira_shop" required>
                </div>
                <div class="field">
                    <label>كلمة المرور *</label>
                    <input type="text" id="newShopPass" placeholder="مثال: 123456" required>
                </div>
                <div class="field">
                    <label>مدة الاشتراك الأولية (بالأيام) *</label>
                    <input type="number" id="newShopSubDays" min="1" value="30" required>
                </div>
                <div class="field">
                    <label>خط العرض (Latitude - GPS)</label>
                    <input type="text" id="newShopLat" placeholder="15.3547">
                </div>
                <div class="field">
                    <label>خط الطول (Longitude - GPS)</label>
                    <input type="text" id="newShopLng" placeholder="44.2067">
                </div>
            </div>

            <label class="checkbox-row">
                <input type="checkbox" id="newShopDelivery" checked>
                <span>المحل يوفر خدمة التوصيل</span>
            </label>

            <button type="submit" id="addShopBtn" class="btn-primary" style="margin-top: 22px; background: linear-gradient(135deg, var(--gold), #d97706);">
                <i class="fa-solid fa-store"></i> اعتماد المحل وإنشاء الحساب
            </button>
        </form>
    </section>

    <!-- 3. تبويب بلاغات الزبائن -->
    <section id="reportsTab" class="panel-card tab-content" style="display: none;">
        <h2 style="margin-bottom: 20px;">بلاغات المصداقية السرية من الزبائن</h2>
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>المحل</th>
                        <th>القطعة</th>
                        <th>السبب والتفاصيل</th>
                        <th>التاريخ (توقيت اليمن)</th>
                        <th>إجراء</th>
                    </tr>
                </thead>
                <tbody id="adminReportsTable"></tbody>
            </table>
        </div>
    </section>

    <!-- 4. تبويب سجل النظام (System Log) -->
    <section id="systemLogTab" class="panel-card tab-content" style="display: none;">
        <div class="panel-top">
            <div>
                <h2>سجل أحداث النظام والأمان (System Log)</h2>
                <p style="color: var(--text-muted); font-size: 0.85rem;">مراقبة الزيارات، تسجيل الدخول والخروج، البلاغات، الاتصالات، ومصادر الطلبات (IP) لرصد أي إغراق أو هجوم.</p>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <button type="button" class="btn-filter" id="refreshLogsBtn">
                    <i class="fa-solid fa-rotate"></i> تحديث السجل
                </button>
                <button type="button" class="btn-filter" id="clearLogsBtn" style="color: var(--danger); border-color: rgba(239,68,68,0.35);">
                    <i class="fa-solid fa-trash-can"></i> مسح السجل
                </button>
            </div>
        </div>

        <div class="ip-monitor-bar" id="topIpsContainer"></div>

        <div style="display:flex; gap:12px; flex-wrap:wrap; margin-bottom:16px;">
            <div class="input-group" style="flex:1; min-width:220px;">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="logSearchInput" placeholder="ابحث بـ IP أو التفاصيل أو المتصفح...">
            </div>
            <select id="logTypeFilter" class="mini-select" style="border-radius: var(--radius-sm); padding: 10px 14px;">
                <option value="all">جميع الأحداث</option>
                <option value="page_view">زيارات الصفحات</option>
                <option value="search_query">عمليات البحث</option>
                <option value="call_click">نقرات الاتصال</option>
                <option value="whatsapp_click">نقرات الواتساب</option>
                <option value="report_submitted">بلاغات الزبائن</option>
                <option value="admin_login_success">دخول الإدارة</option>
                <option value="admin_login_fail">فشل دخول الإدارة</option>
                <option value="vendor_login_success">دخول المحلات</option>
                <option value="vendor_login_fail">فشل دخول المحلات</option>
                <option value="button_spam">ضغط متكرر (سبام)</option>
                <option value="rate_limit_hit">تجاوز الحد (DDoS/Flood)</option>
            </select>
        </div>

        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>الحدث</th>
                        <th>التفاصيل</th>
                        <th>مصدر الطلب (IP)</th>
                        <th>المستخدم / الدور</th>
                        <th>المتصفح / الجهاز</th>
                        <th>الوقت</th>
                    </tr>
                </thead>
                <tbody id="systemLogTable"></tbody>
            </table>
        </div>
    </section>

    <!-- 5. تبويب أمان حسابي -->
    <section id="securityTab" class="panel-card tab-content" style="display: none;">
        <h2 style="margin-bottom: 8px;">تغيير كلمة مرور حسابي</h2>
        <p style="color: var(--text-muted); font-size: 0.88rem; margin-bottom: 20px;">
            هذا التعديل يخص حسابك الشخصي (<strong><?php echo htmlspecialchars($currentAdminName); ?></strong>) فقط ولا يؤثر على حساب شريكك.
        </p>
        <form id="changeAdminPassForm" style="max-width: 440px;">
            <div class="field" style="margin-bottom: 14px;">
                <label>كلمة المرور الحالية *</label>
                <div class="password-wrap">
                    <input type="password" id="curAdminPass" required>
                    <button type="button" class="toggle-pass-btn" onclick="togglePass('curAdminPass', this)"><i class="fa-solid fa-eye"></i></button>
                </div>
            </div>
            <div class="field" style="margin-bottom: 14px;">
                <label>كلمة المرور الجديدة *</label>
                <div class="password-wrap">
                    <input type="password" id="newAdminPass" required>
                    <button type="button" class="toggle-pass-btn" onclick="togglePass('newAdminPass', this)"><i class="fa-solid fa-eye"></i></button>
                </div>
            </div>
            <div class="field" style="margin-bottom: 18px;">
                <label>تأكيد كلمة المرور الجديدة *</label>
                <div class="password-wrap">
                    <input type="password" id="confAdminPass" required>
                    <button type="button" class="toggle-pass-btn" onclick="togglePass('confAdminPass', this)"><i class="fa-solid fa-eye"></i></button>
                </div>
            </div>
            <button type="submit" id="changeAdminPassBtn" class="btn-primary" style="background: linear-gradient(135deg, var(--gold), #d97706);">
                <i class="fa-solid fa-shield-halved"></i> حفظ كلمة المرور الجديدة
            </button>
        </form>
    </section>
</main>

<!-- نافذة تمديد الاشتراك بالأيام -->
<div class="modal-backdrop" id="renewSubModal">
    <div class="modal-box">
        <div class="modal-head">
            <h3><i class="fa-regular fa-clock" style="color: var(--gold);"></i> تمديد اشتراك المحل</h3>
            <button type="button" class="btn-sm-icon del" onclick="closeRenewModal()"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <p id="renewShopTitle" style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 14px;"></p>
        <form id="renewSubForm">
            <input type="hidden" id="renewShopId">
            <div class="field">
                <label>أدخل مدة التمديد بالأيام *</label>
                <input type="number" id="renewDaysInput" min="1" value="30" placeholder="مثال: 30 أو 90 أو 365" required>
            </div>
            <div class="quick-days-row">
                <button type="button" class="quick-day-pill" onclick="document.getElementById('renewDaysInput').value=7">7 أيام</button>
                <button type="button" class="quick-day-pill" onclick="document.getElementById('renewDaysInput').value=30">30 يوم (شهر)</button>
                <button type="button" class="quick-day-pill" onclick="document.getElementById('renewDaysInput').value=90">90 يوم</button>
                <button type="button" class="quick-day-pill" onclick="document.getElementById('renewDaysInput').value=365">365 يوم (سنة)</button>
            </div>
            <button type="submit" id="renewSubSubmitBtn" class="btn-primary" style="width: 100%; background: linear-gradient(135deg, var(--gold), #d97706);">
                <i class="fa-solid fa-check"></i> تأكيد تمديد الاشتراك
            </button>
        </form>
    </div>
</div>

<div class="toast-container" id="toastContainer"></div>

<script>
let adminShops = <?php echo json_encode($dbAdminShops, JSON_UNESCAPED_UNICODE); ?>;
let adminReports = <?php echo json_encode($dbAdminReports, JSON_UNESCAPED_UNICODE); ?>;
let systemLogs = <?php echo json_encode($dbSystemLogs, JSON_UNESCAPED_UNICODE); ?>;
let topIps = <?php echo json_encode($dbTopIps, JSON_UNESCAPED_UNICODE); ?>;
const countryCodesHtml = `<?php foreach ($COUNTRY_CODES as $c => $l) echo "<option value='$c'>$l</option>"; ?>`;

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}

function showToast(msg, icon = 'fa-circle-check') {
    const c = document.getElementById('toastContainer');
    const t = document.createElement('div');
    t.className = 'toast';
    t.innerHTML = `<i class="fa-solid ${icon}"></i><span>${escapeHtml(msg)}</span>`;
    c.appendChild(t);
    setTimeout(() => t.remove(), 3200);
}

function setBtnLoading(btn, loading, label = 'جاري الحفظ...') {
    if (!btn) return;
    if (loading) {
        if (!btn.dataset.origHtml) btn.dataset.origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.classList.remove('is-success');
        btn.classList.add('is-loading');
        btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> <span>${escapeHtml(label)}</span>`;
    } else {
        btn.disabled = false;
        btn.classList.remove('is-loading');
        if (btn.dataset.origHtml) btn.innerHTML = btn.dataset.origHtml;
    }
}

function flashBtnSuccess(btn, msg = 'تم بنجاح ✅') {
    if (!btn) return;
    if (!btn.dataset.origHtml) btn.dataset.origHtml = btn.innerHTML;
    btn.disabled = false;
    btn.classList.remove('is-loading');
    btn.classList.add('is-success');
    btn.innerHTML = `<i class="fa-solid fa-circle-check"></i> <span>${escapeHtml(msg)}</span>`;
    setTimeout(() => {
        btn.classList.remove('is-success');
        if (btn.dataset.origHtml) btn.innerHTML = btn.dataset.origHtml;
    }, 1800);
}

function togglePass(id, btn) {
    const inp = document.getElementById(id);
    const icon = btn.querySelector('i');
    if (inp.type === 'password') {
        inp.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        inp.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}

// إشعار اختيار صورة المحل قبل الرفع
const newShopLogoInp = document.getElementById('newShopLogo');
const newShopLogoNote = document.getElementById('newShopLogoNote');
if (newShopLogoInp && newShopLogoNote) {
    newShopLogoInp.addEventListener('change', function() {
        if (this.files && this.files[0]) {
            newShopLogoNote.style.display = 'flex';
            newShopLogoNote.className = 'file-status-note done';
            newShopLogoNote.innerHTML = `<i class="fa-solid fa-image"></i> تم اختيار الصورة: ${escapeHtml(this.files[0].name)}`;
        } else {
            newShopLogoNote.style.display = 'none';
        }
    });
}

function addExtraPhone() {
    const div = document.createElement('div');
    div.className = 'extra-item';
    div.innerHTML = `<input type="text" class="extra-phone-inp" placeholder="رقم اتصال إضافي"><button type="button" class="btn-sm-icon del" onclick="this.parentElement.remove()"><i class="fa-solid fa-xmark"></i></button>`;
    document.getElementById('extraPhonesList').appendChild(div);
}
function addExtraWa() {
    const div = document.createElement('div');
    div.className = 'extra-item';
    div.innerHTML = `<select class="extra-wa-code" style="width:125px; flex-shrink:0;">${countryCodesHtml}</select><input type="text" class="extra-wa-inp" placeholder="رقم واتساب إضافي"><button type="button" class="btn-sm-icon del" onclick="this.parentElement.remove()"><i class="fa-solid fa-xmark"></i></button>`;
    document.getElementById('extraWaList').appendChild(div);
}

// المظهر
const adminThemeBtn = document.getElementById('adminThemeBtn');
function syncTheme() {
    const isLight = document.documentElement.getAttribute('data-theme') === 'light';
    adminThemeBtn.innerHTML = isLight ? '<i class="fa-solid fa-moon"></i>' : '<i class="fa-solid fa-sun"></i>';
}
syncTheme();
adminThemeBtn.addEventListener('click', () => {
    const isLight = document.documentElement.getAttribute('data-theme') === 'light';
    if (isLight) {
        document.documentElement.removeAttribute('data-theme');
        localStorage.setItem('alwakala_theme', 'dark');
    } else {
        document.documentElement.setAttribute('data-theme', 'light');
        localStorage.setItem('alwakala_theme', 'light');
    }
    syncTheme();
});

// التبويبات
document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(s => s.style.display = 'none');
        btn.classList.add('active');
        document.getElementById(btn.dataset.tab).style.display = 'block';
    });
});

function renderAdminShops(filter = '') {
    const tbody = document.getElementById('adminShopsTable');
    const q = filter.trim().toLowerCase();
    const list = adminShops.filter(s => !q || s.name.toLowerCase().includes(q) || s.username.toLowerCase().includes(q));

    document.getElementById('statShops').textContent = adminShops.length;
    document.getElementById('statActiveShops').textContent = adminShops.filter(s => s.active).length;

    if (list.length === 0) {
        tbody.innerHTML = `<tr><td colspan="6" style="text-align:center; color:var(--text-muted); padding:28px;">لا توجد محلات مضافة بعد.</td></tr>`;
        return;
    }

    tbody.innerHTML = list.map(s => {
        let subHtml = `<span class="sub-pill sub-ok">غير محدد</span>`;
        if (s.days_left !== null) {
            if (s.days_left >= 0) {
                subHtml = `<span class="sub-pill sub-ok">متبقي ${s.days_left} يوم</span><div style="font-size:0.75rem; color:var(--text-muted);">ينتهي: ${escapeHtml(s.sub_end)}</div>`;
            } else {
                subHtml = `<span class="sub-pill sub-exp">منتهي منذ ${Math.abs(s.days_left)} يوم</span><div style="font-size:0.75rem; color:var(--text-muted);">انتهى: ${escapeHtml(s.sub_end)}</div>`;
            }
        }
        return `
        <tr>
            <td>
                <div style="display:flex; align-items:center; gap:10px;">
                    ${s.logo ? `<img src="../${escapeHtml(s.logo)}" style="width:38px;height:38px;border-radius:10px;object-fit:cover;border:1px solid var(--border);" onerror="this.style.display='none'">` : ''}
                    <div>
                        <strong>${escapeHtml(s.name)}</strong>
                        <div style="font-size:0.8rem; color:var(--text-muted);">${escapeHtml(s.address)}</div>
                    </div>
                </div>
            </td>
            <td><span class="tag">${escapeHtml(s.username)}</span></td>
            <td>${escapeHtml(s.phone)}</td>
            <td>${subHtml}</td>
            <td>
                <span class="status-badge ${s.active ? 'status-open' : 'status-closed'}">
                    ${s.active ? 'نشط' : 'موقوف'}
                </span>
            </td>
            <td>
                <div class="action-btns">
                    <a href="../shop.php?id=${s.id}" target="_blank" class="btn-sm-icon" title="معاينة المحل"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                    <button type="button" class="btn-sm-icon" onclick="openRenewModal(${s.id})" title="تمديد مدة الاشتراك بالأيام"><i class="fa-regular fa-clock"></i></button>
                    <button type="button" class="btn-sm-icon" onclick="resetShopPass(${s.id})" title="إعادة تعيين كلمة المرور"><i class="fa-solid fa-key"></i></button>
                    <button type="button" class="btn-sm-icon" onclick="toggleShopStatus(${s.id})" title="تفعيل / إيقاف المحل"><i class="fa-solid fa-power-off"></i></button>
                    <button type="button" class="btn-sm-icon del" onclick="deleteShop(${s.id})" title="حذف المحل"><i class="fa-solid fa-trash-can"></i></button>
                </div>
            </td>
        </tr>`;
    }).join('');
}

function renderAdminReports() {
    const tbody = document.getElementById('adminReportsTable');
    document.getElementById('statReports').textContent = adminReports.length;

    if (adminReports.length === 0) {
        tbody.innerHTML = `<tr><td colspan="5" style="text-align:center; color:var(--text-muted); padding:28px;">لا توجد بلاغات حالياً. كل المحلات ملتزمة!</td></tr>`;
        return;
    }

    tbody.innerHTML = adminReports.map(r => `
        <tr>
            <td><strong>${escapeHtml(r.shopName)}</strong></td>
            <td>${escapeHtml(r.partName)}</td>
            <td>
                <span style="color:var(--danger); font-weight:700;">${escapeHtml(r.reason)}</span>
                ${r.details ? `<div style="font-size:0.82rem; color:var(--text-secondary); margin-top:4px;">${escapeHtml(r.details)}</div>` : ''}
            </td>
            <td style="color:var(--text-muted); font-size:0.84rem;">${escapeHtml(r.date)}</td>
            <td>
                <button type="button" class="btn-sm-icon ok" onclick="resolveReport(${r.id})" title="تمت المعالجة"><i class="fa-solid fa-check"></i></button>
            </td>
        </tr>
    `).join('');
}

function renderSystemLogs() {
    const ipBar = document.getElementById('topIpsContainer');
    const tbody = document.getElementById('systemLogTable');
    const typeFilter = document.getElementById('logTypeFilter').value;
    const searchQ = document.getElementById('logSearchInput').value.trim().toLowerCase();

    document.getElementById('statLogs').textContent = systemLogs.length;

    if (topIps.length === 0) {
        ipBar.innerHTML = `<span style="color:var(--text-muted); font-size:0.82rem;">لا توجد طلبات مسجلة خلال آخر 10 دقائق.</span>`;
    } else {
        ipBar.innerHTML = `<strong style="font-size:0.82rem; align-self:center; color:var(--text-secondary);">أكثر المصادر نشاطاً (آخر 10 دقائق):</strong>` +
            topIps.map(item => {
                const isFlood = Number(item.req_count) >= 40;
                return `<span class="ip-chip ${isFlood ? 'danger' : ''}">
                    <i class="fa-solid ${isFlood ? 'fa-triangle-exclamation' : 'fa-network-wired'}"></i>
                    ${escapeHtml(item.ip_address)} : <strong>${item.req_count} طلب</strong>
                </span>`;
            }).join('');
    }

    const filtered = systemLogs.filter(l => {
        const matchType = typeFilter === 'all' || l.event_type === typeFilter;
        const text = `${l.event_type} ${l.event_detail} ${l.ip_address} ${l.user_agent} ${l.user_role}`.toLowerCase();
        const matchSearch = !searchQ || text.includes(searchQ);
        return matchType && matchSearch;
    });

    if (filtered.length === 0) {
        tbody.innerHTML = `<tr><td colspan="6" style="text-align:center; color:var(--text-muted); padding:28px;">لا توجد سجلات مطابقة.</td></tr>`;
        return;
    }

    tbody.innerHTML = filtered.map(l => {
        let badgeCls = '';
        if (['rate_limit_hit', 'button_spam', 'admin_login_fail', 'vendor_login_fail'].includes(l.event_type)) badgeCls = 'danger';
        else if (['report_submitted'].includes(l.event_type)) badgeCls = 'warn';
        else if (['admin_login_success', 'vendor_login_success'].includes(l.event_type)) badgeCls = 'ok';

        return `
        <tr>
            <td><span class="log-badge ${badgeCls}">${escapeHtml(l.event_type)}</span></td>
            <td style="max-width:260px; word-break:break-word; font-size:0.84rem;">${escapeHtml(l.event_detail)}</td>
            <td style="font-family:monospace; font-size:0.84rem;">${escapeHtml(l.ip_address)}</td>
            <td style="font-size:0.82rem;">${l.user_role ? escapeHtml(l.user_role) + (l.user_id ? ' #' + l.user_id : '') : 'زائر'}</td>
            <td style="max-width:200px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:0.78rem; color:var(--text-muted);" title="${escapeHtml(l.user_agent)}">${escapeHtml(l.user_agent)}</td>
            <td style="font-size:0.8rem; color:var(--text-muted); white-space:nowrap;">${escapeHtml(l.created_at)}</td>
        </tr>`;
    }).join('');
}

window.openRenewModal = function(id) {
    const shop = adminShops.find(s => s.id === id);
    if (!shop) return;
    document.getElementById('renewShopId').value = shop.id;
    document.getElementById('renewShopTitle').textContent = `المحل: ${shop.name} (${shop.sub_end ? 'ينتهي حالياً في ' + shop.sub_end : 'غير محدد'})`;
    document.getElementById('renewDaysInput').value = 30;
    document.getElementById('renewSubModal').style.display = 'flex';
};

window.closeRenewModal = function() {
    document.getElementById('renewSubModal').style.display = 'none';
};

document.getElementById('renewSubForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('renewSubSubmitBtn');
    const id = Number(document.getElementById('renewShopId').value);
    const days = Number(document.getElementById('renewDaysInput').value);

    setBtnLoading(btn, true, 'جاري التمديد...');
    const fd = new FormData();
    fd.append('action', 'renew_sub');
    fd.append('id', id);
    fd.append('days', days);

    try {
        const res = await fetch('', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            const shop = adminShops.find(s => s.id === id);
            if (shop) {
                shop.sub_end = data.sub_end;
                shop.days_left = data.days_left;
                shop.active = true;
            }
            renderAdminShops(document.getElementById('adminShopSearch').value);
            flashBtnSuccess(btn, 'تم التمديد ✅');
            showToast(`تم تمديد الاشتراك بنجاح (+${days} يوم)`);
            setTimeout(() => closeRenewModal(), 700);
        } else {
            setBtnLoading(btn, false);
            showToast(data.message || 'تعذر تمديد الاشتراك', 'fa-triangle-exclamation');
        }
    } catch {
        setBtnLoading(btn, false);
        showToast('تعذر الاتصال بالخادم', 'fa-triangle-exclamation');
    }
});

window.resetShopPass = async function(id) {
    const shop = adminShops.find(s => s.id === id);
    const name = shop ? shop.name : '';
    const newPass = prompt(`أدخل كلمة المرور الجديدة لمحل "${name}":`);
    if (!newPass) return;

    const fd = new FormData();
    fd.append('action', 'reset_shop_pass');
    fd.append('id', id);
    fd.append('new_password', newPass.trim());

    try {
        const res = await fetch('', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            showToast(`تم تغيير كلمة مرور "${name}" بنجاح`);
        } else {
            showToast(data.message || 'تعذر تغيير كلمة المرور', 'fa-triangle-exclamation');
        }
    } catch {
        showToast('تعذر الاتصال بالخادم', 'fa-triangle-exclamation');
    }
};

window.toggleShopStatus = async function(id) {
    const fd = new FormData();
    fd.append('action', 'toggle_shop');
    fd.append('id', id);
    try {
        const res = await fetch('', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            const shop = adminShops.find(s => s.id === id);
            if (shop) {
                shop.active = !shop.active;
                renderAdminShops(document.getElementById('adminShopSearch').value);
                showToast(shop.active ? 'تم تفعيل المحل بنجاح' : 'تم إيقاف المحل مؤقتاً');
            }
        }
    } catch {
        showToast('تعذر الاتصال بالخادم', 'fa-triangle-exclamation');
    }
};

window.deleteShop = async function(id) {
    if (!confirm('هل أنت متأكد من حذف هذا المحل نهائياً مع جميع قطعه وصوره؟')) return;
    const fd = new FormData();
    fd.append('action', 'delete_shop');
    fd.append('id', id);
    try {
        const res = await fetch('', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            adminShops = adminShops.filter(s => s.id !== id);
            renderAdminShops(document.getElementById('adminShopSearch').value);
            showToast('تم حذف المحل وصوره بنجاح');
        }
    } catch {
        showToast('تعذر الاتصال بالخادم', 'fa-triangle-exclamation');
    }
};

window.resolveReport = async function(id) {
    const fd = new FormData();
    fd.append('action', 'resolve_report');
    fd.append('id', id);
    try {
        const res = await fetch('', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            adminReports = adminReports.filter(r => r.id !== id);
            renderAdminReports();
            showToast('تم إغلاق البلاغ بنجاح');
        }
    } catch {
        showToast('تعذر الاتصال بالخادم', 'fa-triangle-exclamation');
    }
};

document.getElementById('adminShopSearch').addEventListener('input', function() {
    renderAdminShops(this.value);
});

document.getElementById('logTypeFilter').addEventListener('change', renderSystemLogs);
document.getElementById('logSearchInput').addEventListener('input', renderSystemLogs);

document.getElementById('refreshLogsBtn').addEventListener('click', async function() {
    const btn = this;
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> جاري التحديث...';
    const fd = new FormData();
    fd.append('action', 'fetch_logs');
    try {
        const res = await fetch('', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            systemLogs = data.logs || [];
            topIps = data.top_ips || [];
            renderSystemLogs();
            showToast('تم تحديث سجل النظام');
        }
    } catch {
        showToast('تعذر تحديث السجل', 'fa-triangle-exclamation');
    } finally {
        btn.disabled = false;
        btn.innerHTML = orig;
    }
});

document.getElementById('clearLogsBtn').addEventListener('click', async function() {
    if (!confirm('هل أنت متأكد من مسح جميع سجلات النظام؟')) return;
    const fd = new FormData();
    fd.append('action', 'clear_logs');
    try {
        const res = await fetch('', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            systemLogs = [];
            topIps = [];
            renderSystemLogs();
            showToast('تم مسح سجل النظام بنجاح');
        }
    } catch {
        showToast('تعذر مسح السجل', 'fa-triangle-exclamation');
    }
});

document.getElementById('addShopForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('addShopBtn');
    const logoFile = document.getElementById('newShopLogo').files[0];

    setBtnLoading(btn, true, logoFile ? 'جاري رفع الصورة وحفظ المحل...' : 'جاري حفظ المحل...');
    if (logoFile && newShopLogoNote) {
        newShopLogoNote.style.display = 'flex';
        newShopLogoNote.className = 'file-status-note uploading';
        newShopLogoNote.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> جاري رفع صورة المحل...';
    }

    const extraPhones = Array.from(document.querySelectorAll('.extra-phone-inp')).map(i => i.value.trim()).filter(Boolean);
    const extraWa = Array.from(document.querySelectorAll('#extraWaList .extra-item')).map(row => ({
        code: row.querySelector('.extra-wa-code').value,
        num: row.querySelector('.extra-wa-inp').value.trim()
    })).filter(w => w.num !== '');

    const fd = new FormData();
    fd.append('action', 'add_shop');
    fd.append('name', document.getElementById('newShopName').value.trim());
    fd.append('address', document.getElementById('newShopAddress').value.trim());
    fd.append('phone', document.getElementById('newShopPhone').value.trim());
    fd.append('wa_code', document.getElementById('newShopWaCode').value);
    fd.append('whatsapp', document.getElementById('newShopWa').value.trim());
    fd.append('extra_phones', JSON.stringify(extraPhones));
    fd.append('extra_whatsapps', JSON.stringify(extraWa));
    fd.append('username', document.getElementById('newShopUser').value.trim());
    fd.append('password', document.getElementById('newShopPass').value.trim());
    fd.append('sub_days', document.getElementById('newShopSubDays').value);
    fd.append('lat', document.getElementById('newShopLat').value.trim());
    fd.append('lng', document.getElementById('newShopLng').value.trim());
    fd.append('delivery', document.getElementById('newShopDelivery').checked ? '1' : '0');
    if (logoFile) fd.append('logo_file', logoFile);

    try {
        const res = await fetch('', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            adminShops.unshift(data.shop);
            this.reset();
            document.getElementById('extraPhonesList').innerHTML = '';
            document.getElementById('extraWaList').innerHTML = '';
            if (newShopLogoNote) newShopLogoNote.style.display = 'none';
            renderAdminShops();
            flashBtnSuccess(btn, 'تم اعتماد المحل ✅');
            showToast(`تم اعتماد "${data.shop.name}" وإنشاء حسابه بنجاح`);
            setTimeout(() => document.querySelector('[data-tab="shopsTab"]').click(), 700);
        } else {
            setBtnLoading(btn, false);
            if (logoFile && newShopLogoNote) {
                newShopLogoNote.className = 'file-status-note error';
                newShopLogoNote.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i> لم يكتمل الرفع';
            }
            showToast(data.message || 'تعذر إضافة المحل', 'fa-triangle-exclamation');
        }
    } catch {
        setBtnLoading(btn, false);
        showToast('حدث خطأ في الاتصال بالخادم', 'fa-triangle-exclamation');
    }
});

document.getElementById('changeAdminPassForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('changeAdminPassBtn');
    setBtnLoading(btn, true, 'جاري التحديث...');
    const fd = new FormData();
    fd.append('action', 'change_admin_pass');
    fd.append('current_password', document.getElementById('curAdminPass').value);
    fd.append('new_password', document.getElementById('newAdminPass').value);
    fd.append('confirm_password', document.getElementById('confAdminPass').value);

    try {
        const res = await fetch('', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            flashBtnSuccess(btn, 'تم التحديث ✅');
            this.reset();
            showToast(data.message || 'تم تحديث كلمة المرور');
        } else {
            setBtnLoading(btn, false);
            showToast(data.message || 'حدث خطأ', 'fa-triangle-exclamation');
        }
    } catch {
        setBtnLoading(btn, false);
        showToast('حدث خطأ في الاتصال بالخادم', 'fa-triangle-exclamation');
    }
});

renderAdminShops();
renderAdminReports();
renderSystemLogs();
</script>
</body>
</html>
