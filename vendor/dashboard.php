<?php
session_start();
require_once '../includes/db.php';

// تسجيل الخروج
if (isset($_GET['logout'])) {
    if (!empty($_SESSION['vendor_logged_in'])) {
        logEvent($pdo, 'vendor_logout', "Shop: " . ($_SESSION['vendor_shop_name'] ?? ''), $_SESSION['vendor_shop_id'] ?? null, 'vendor');
    }
    session_destroy();
    header('Location: login.php');
    exit;
}

// حماية الصفحة: التأكد من تسجيل دخول صاحب المحل
if (!isset($_SESSION['vendor_logged_in']) || $_SESSION['vendor_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$shopId = (int)($_SESSION['vendor_shop_id'] ?? 0);

// جلب بيانات المحل الحالية والتأكد من وجوده ونشاطه
$shopStmt = $pdo->prepare("SELECT * FROM shops WHERE id = ? AND active = 1 LIMIT 1");
$shopStmt->execute([$shopId]);
$shopData = $shopStmt->fetch();

if (!$shopData) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// تحميل نموذج CSV جاهز للاستيراد الجماعي
if (isset($_GET['download_csv_template'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="alwakala_parts_template.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['اسم القطعة', 'رقم القطعة', 'شركة السيارة', 'الموديل', 'التصنيف', 'الحالة', 'السعر', 'الوصف']);
    fputcsv($out, ['دينمو شحن أصلي', '27060-0V010', 'تويوتا', 'كامري', 'الكهرباء والحساسات', 'جديد فقط', '45000 ريال', 'أصلي وكالة مع ضمان الفحص']);
    fputcsv($out, ['فحمات فرامل أمامية', '04465-33471', 'لكزس', 'ES350', 'الفرامل والمكابح', 'جديد + تشليح', '', 'اترك السعر فارغاً ليظهر عند التواصل']);
    fclose($out);
    exit;
}

$shopName = $shopData['name'];
$_SESSION['vendor_shop_name'] = $shopName;
$DEFAULT_IMG = "https://images.unsplash.com/photo-1486262715619-67b85e0b08d3?auto=format&fit=crop&w=600&q=80";

// حساب الأيام المتبقية للاشتراك
$subDaysLeft = null;
if (!empty($shopData['sub_end'])) {
    $todayDt = new DateTime(date('Y-m-d'));
    $endDt   = new DateTime(substr($shopData['sub_end'], 0, 10));
    $subDaysLeft = (int)$todayDt->diff($endDt)->format('%r%a');
}

// دالة مساعدة لرفع الصور إلى مجلد images/uploads/
function handleImageUpload($fileKey, $prefix = 'part') {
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

// دالة تنسيق وقت 24 ساعة (HH:MM) إلى صيغة عربية واضحة
function formatArabicTime($hhmm) {
    $parts = explode(':', $hhmm);
    $h24 = intval($parts[0] ?? 8);
    $min = str_pad(intval($parts[1] ?? 0), 2, '0', STR_PAD_LEFT);
    $period = ($h24 >= 12) ? 'مساءً' : 'صباحاً';
    $h12 = $h24 % 12;
    if ($h12 === 0) $h12 = 12;
    return "{$h12}:{$min} {$period}";
}

// دالة استخراج قيمة time (HH:MM) الافتراضية للحقلين من البيانات المحفوظة
function extractTimeInput($hourInt, $hoursText, $isClose = false) {
    $h = str_pad(max(0, min(23, intval($hourInt))), 2, '0', STR_PAD_LEFT);
    $m = '00';
    if (preg_match_all('/(\d{1,2}):(\d{2})/', $hoursText ?? '', $matches) && !empty($matches[2])) {
        $idx = $isClose && isset($matches[2][1]) ? 1 : 0;
        $m = $matches[2][$idx] ?? '00';
    }
    return "{$h}:{$m}";
}

// دالة فصل مفتاح الدولة عن رقم الواتساب عند العرض
function splitWhatsappNumber($fullNumber, $countryCodes) {
    $clean = preg_replace('/[^0-9]/', '', $fullNumber ?? '');
    foreach (array_keys($countryCodes) as $code) {
        $codeStr = (string)$code;
        if (strpos($clean, $codeStr) === 0 && strlen($clean) > strlen($codeStr)) {
            return [$codeStr, substr($clean, strlen($codeStr))];
        }
    }
    return ['967', $clean];
}

// تحديث قائمة شركات السيارات المعتمدة لدى المحل
function syncShopBrands($pdo, $shopId) {
    $bStmt = $pdo->prepare("SELECT DISTINCT brand FROM parts WHERE shop_id = ? AND brand != ''");
    $bStmt->execute([$shopId]);
    $brands = $bStmt->fetchAll(PDO::FETCH_COLUMN);
    $upd = $pdo->prepare("UPDATE shops SET brands = ? WHERE id = ?");
    $upd->execute([json_encode(array_values($brands), JSON_UNESCAPED_UNICODE), $shopId]);
}

// معالجة طلبات AJAX من لوحة التاجر
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    $action = $_POST['action'];

    try {
        // 1. إضافة قطعة جديدة
        if ($action === 'add_part') {
            $name            = trim($_POST['name'] ?? '');
            $partNumber      = trim($_POST['part_number'] ?? '');
            $brand           = trim($_POST['brand'] ?? '');
            $model           = trim($_POST['model'] ?? '');
            $category        = trim($_POST['category'] ?? 'أخرى');
            $condition       = trim($_POST['condition'] ?? 'جديد فقط');
            $contactForPrice = isset($_POST['contact_for_price']) && $_POST['contact_for_price'] === '1' ? 1 : 0;
            $priceText       = trim($_POST['price'] ?? '');
            $description     = trim($_POST['description'] ?? '');

            if ($name === '' || $model === '' || $brand === '') {
                echo json_encode(['success' => false, 'message' => 'يرجى تعبئة جميع الحقول المطلوبة']);
                exit;
            }
            if (!in_array($brand, $CAR_BRANDS, true)) {
                echo json_encode(['success' => false, 'message' => 'يرجى اختيار شركة السيارة من القائمة المقترحة فقط']);
                exit;
            }

            $uploadedImg = handleImageUpload('image_file', 'part');
            if ($uploadedImg === false) {
                echo json_encode(['success' => false, 'message' => 'صيغة الصورة غير مدعومة (استخدم JPG أو PNG أو WEBP)']);
                exit;
            }
            $image = $uploadedImg ?: $DEFAULT_IMG;

            if ($contactForPrice || $priceText === '') {
                $contactForPrice = 1;
                $priceText = 'السعر عند التواصل';
                $priceNum = 999999999;
            } else {
                $numericOnly = preg_replace('/[^0-9.]/', '', $priceText);
                $priceNum = $numericOnly !== '' ? (float)$numericOnly : 999999999;
            }

            $stmt = $pdo->prepare("
                INSERT INTO parts (shop_id, name, part_number, brand, model, category, condition, price, price_num, contact_for_price, image, description, available)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
            ");
            $stmt->execute([$shopId, $name, $partNumber, $brand, $model, $category, $condition, $priceText, $priceNum, $contactForPrice, $image, $description]);
            $newId = (int)$pdo->lastInsertId();

            syncShopBrands($pdo, $shopId);
            logEvent($pdo, 'vendor_add_part', "Added part #{$newId}: {$name} ({$brand} {$model})", $shopId, 'vendor');

            echo json_encode([
                'success' => true,
                'part' => [
                    'id'              => $newId,
                    'name'            => $name,
                    'partNumber'      => $partNumber,
                    'brand'           => $brand,
                    'model'           => $model,
                    'category'        => $category,
                    'condition'       => $condition,
                    'price'           => $priceText,
                    'contactForPrice' => (bool)$contactForPrice,
                    'description'     => $description,
                    'available'       => true,
                    'image'           => $image
                ]
            ]);
            exit;
        }

        // 2. تعديل قطعة موجودة
        if ($action === 'edit_part') {
            $id              = intval($_POST['id'] ?? 0);
            $name            = trim($_POST['name'] ?? '');
            $partNumber      = trim($_POST['part_number'] ?? '');
            $brand           = trim($_POST['brand'] ?? '');
            $model           = trim($_POST['model'] ?? '');
            $category        = trim($_POST['category'] ?? 'أخرى');
            $condition       = trim($_POST['condition'] ?? 'جديد فقط');
            $contactForPrice = isset($_POST['contact_for_price']) && $_POST['contact_for_price'] === '1' ? 1 : 0;
            $priceText       = trim($_POST['price'] ?? '');
            $description     = trim($_POST['description'] ?? '');

            if ($name === '' || $model === '' || $brand === '') {
                echo json_encode(['success' => false, 'message' => 'يرجى تعبئة جميع الحقول المطلوبة']);
                exit;
            }
            if (!in_array($brand, $CAR_BRANDS, true)) {
                echo json_encode(['success' => false, 'message' => 'يرجى اختيار شركة السيارة من القائمة المقترحة فقط']);
                exit;
            }

            $oldStmt = $pdo->prepare("SELECT image FROM parts WHERE id = ? AND shop_id = ? LIMIT 1");
            $oldStmt->execute([$id, $shopId]);
            $oldPart = $oldStmt->fetch();
            if (!$oldPart) {
                echo json_encode(['success' => false, 'message' => 'القطعة غير موجودة']);
                exit;
            }

            $image = $oldPart['image'] ?: $DEFAULT_IMG;
            $uploadedImg = handleImageUpload('image_file', 'part');
            if ($uploadedImg === false) {
                echo json_encode(['success' => false, 'message' => 'صيغة الصورة غير مدعومة']);
                exit;
            }
            if ($uploadedImg) {
                deleteImageFile($oldPart['image'] ?? '');
                $image = $uploadedImg;
            }

            if ($contactForPrice || $priceText === '') {
                $contactForPrice = 1;
                $priceText = 'السعر عند التواصل';
                $priceNum = 999999999;
            } else {
                $numericOnly = preg_replace('/[^0-9.]/', '', $priceText);
                $priceNum = $numericOnly !== '' ? (float)$numericOnly : 999999999;
            }

            $stmt = $pdo->prepare("
                UPDATE parts
                SET name = ?, part_number = ?, brand = ?, model = ?, category = ?, condition = ?,
                    price = ?, price_num = ?, contact_for_price = ?, image = ?, description = ?, updated_at = CURRENT_TIMESTAMP
                WHERE id = ? AND shop_id = ?
            ");
            $stmt->execute([$name, $partNumber, $brand, $model, $category, $condition, $priceText, $priceNum, $contactForPrice, $image, $description, $id, $shopId]);

            syncShopBrands($pdo, $shopId);
            logEvent($pdo, 'vendor_edit_part', "Edited part #{$id}: {$name}", $shopId, 'vendor');

            echo json_encode([
                'success' => true,
                'part' => [
                    'id'              => $id,
                    'name'            => $name,
                    'partNumber'      => $partNumber,
                    'brand'           => $brand,
                    'model'           => $model,
                    'category'        => $category,
                    'condition'       => $condition,
                    'price'           => $priceText,
                    'contactForPrice' => (bool)$contactForPrice,
                    'description'     => $description,
                    'image'           => $image
                ]
            ]);
            exit;
        }

        // 3. استيراد القطع جماعياً (CSV) - متوافق مع الهاتف والكمبيوتر
        if ($action === 'import_csv') {
            if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
                echo json_encode(['success' => false, 'message' => 'يرجى اختيار ملف CSV صالح']);
                exit;
            }
            $origName = strtolower($_FILES['csv_file']['name'] ?? '');
            if (!preg_match('/\.(csv|txt)$/i', $origName)) {
                echo json_encode(['success' => false, 'message' => 'يرجى اختيار ملف بصيغة .csv فقط']);
                exit;
            }

            $handle = fopen($_FILES['csv_file']['tmp_name'], 'r');
            if (!$handle) {
                echo json_encode(['success' => false, 'message' => 'تعذر قراءة الملف']);
                exit;
            }

            // تخطي BOM إن وجد وقراءة سطر العناوين
            $bom = fread($handle, 3);
            if ($bom !== "\xEF\xBB\xBF") {
                rewind($handle);
            }
            fgetcsv($handle); // تخطي صف العناوين

            $inserted = 0;
            $stmt = $pdo->prepare("
                INSERT INTO parts (shop_id, name, part_number, brand, model, category, condition, price, price_num, contact_for_price, image, description, available)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
            ");

            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) < 4) continue;
                $name       = trim($row[0] ?? '');
                $partNumber = trim($row[1] ?? '');
                $brand      = trim($row[2] ?? 'أخرى');
                if (!in_array($brand, $CAR_BRANDS, true)) $brand = 'أخرى';
                $model      = trim($row[3] ?? '');
                $category   = trim($row[4] ?? 'أخرى');
                $condition  = trim($row[5] ?? 'جديد فقط');
                $priceText  = trim($row[6] ?? '');
                $desc       = trim($row[7] ?? '');

                if ($name === '' || $model === '') continue;

                if ($priceText === '') {
                    $contactForPrice = 1;
                    $priceText = 'السعر عند التواصل';
                    $priceNum = 999999999;
                } else {
                    $contactForPrice = 0;
                    $numOnly = preg_replace('/[^0-9.]/', '', $priceText);
                    $priceNum = $numOnly !== '' ? (float)$numOnly : 999999999;
                }

                $stmt->execute([$shopId, $name, $partNumber, $brand, $model, $category, $condition, $priceText, $priceNum, $contactForPrice, $DEFAULT_IMG, $desc]);
                $inserted++;
            }
            fclose($handle);

            syncShopBrands($pdo, $shopId);
            logEvent($pdo, 'vendor_import_csv', "Imported {$inserted} parts from CSV", $shopId, 'vendor');

            echo json_encode(['success' => true, 'count' => $inserted]);
            exit;
        }

        if ($action === 'toggle_part') {
            $id = intval($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE parts SET available = CASE WHEN available = 1 THEN 0 ELSE 1 END, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND shop_id = ?");
            $stmt->execute([$id, $shopId]);
            logEvent($pdo, 'vendor_toggle_part', "Toggled availability for part #{$id}", $shopId, 'vendor');
            echo json_encode(['success' => true]);
            exit;
        }

        if ($action === 'delete_part') {
            $id = intval($_POST['id'] ?? 0);
            $imgStmt = $pdo->prepare("SELECT name, image FROM parts WHERE id = ? AND shop_id = ?");
            $imgStmt->execute([$id, $shopId]);
            $imgRow = $imgStmt->fetch();
            if ($imgRow) {
                deleteImageFile($imgRow['image'] ?? '');
            }
            $stmt = $pdo->prepare("DELETE FROM parts WHERE id = ? AND shop_id = ?");
            $stmt->execute([$id, $shopId]);
            syncShopBrands($pdo, $shopId);
            logEvent($pdo, 'vendor_delete_part', "Deleted part #{$id}: " . ($imgRow['name'] ?? ''), $shopId, 'vendor');
            echo json_encode(['success' => true]);
            exit;
        }

        // 4. حفظ إعدادات المحل (شعار المحل، حقلي الوقت type="time"، وتقييد الأرقام الإضافية بحد أقصى 2)
        if ($action === 'save_settings') {
            $sName     = trim($_POST['name'] ?? $shopName);
            $sAddress  = trim($_POST['address'] ?? '');
            $sPhone    = trim($_POST['phone'] ?? '');
            $waCode    = trim($_POST['wa_code'] ?? '967');
            $waRaw     = trim($_POST['whatsapp'] ?? '');
            $sWhatsapp = formatWhatsappNumber($waCode, $waRaw);
            $sDelivery = isset($_POST['delivery']) && $_POST['delivery'] === '1' ? 1 : 0;
            $is24h     = isset($_POST['is_24h']) && $_POST['is_24h'] === '1';

            if ($is24h) {
                $sOpenHour  = 0;
                $sCloseHour = 24;
                $sHoursText = 'مفتوح 24 ساعة';
            } else {
                $openTime  = trim($_POST['open_time'] ?? '08:00');
                $closeTime = trim($_POST['close_time'] ?? '21:00');
                if (!preg_match('/^\d{2}:\d{2}$/', $openTime)) $openTime = '08:00';
                if (!preg_match('/^\d{2}:\d{2}$/', $closeTime)) $closeTime = '21:00';

                $sOpenHour  = intval(explode(':', $openTime)[0]);
                $sCloseHour = intval(explode(':', $closeTime)[0]);
                $sHoursText = formatArabicTime($openTime) . ' - ' . formatArabicTime($closeTime);
            }

            // الأرقام الإضافية (محدودة بـ $MAX_EXTRA_PHONES و $MAX_EXTRA_WHATSAPPS)
            $extraPhonesRaw = json_decode($_POST['extra_phones'] ?? '[]', true);
            $extraPhones = [];
            if (is_array($extraPhonesRaw)) {
                foreach ($extraPhonesRaw as $p) {
                    $p = trim($p);
                    if ($p !== '') $extraPhones[] = $p;
                }
            }
            $extraPhones = array_slice($extraPhones, 0, $MAX_EXTRA_PHONES);

            $extraWaRaw = json_decode($_POST['extra_whatsapps'] ?? '[]', true);
            $extraWhatsapps = [];
            if (is_array($extraWaRaw)) {
                foreach ($extraWaRaw as $w) {
                    $formatted = formatWhatsappNumber($w['code'] ?? '967', $w['num'] ?? '');
                    if ($formatted !== '') $extraWhatsapps[] = $formatted;
                }
            }
            $extraWhatsapps = array_slice($extraWhatsapps, 0, $MAX_EXTRA_WHATSAPPS);

            // شعار/بروفايل المحل
            $logoPath = $shopData['logo'] ?? '';
            $uploadedLogo = handleImageUpload('logo_file', 'logo');
            if ($uploadedLogo === false) {
                echo json_encode(['success' => false, 'message' => 'صيغة شعار المحل غير مدعومة']);
                exit;
            }
            if ($uploadedLogo) {
                deleteImageFile($logoPath);
                $logoPath = $uploadedLogo;
            }

            $stmt = $pdo->prepare("
                UPDATE shops
                SET name = ?, address = ?, phone = ?, whatsapp = ?, extra_phones = ?, extra_whatsapps = ?,
                    open_hour = ?, close_hour = ?, hours_text = ?, has_delivery = ?, logo = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $sName, $sAddress, $sPhone, $sWhatsapp,
                json_encode($extraPhones, JSON_UNESCAPED_UNICODE),
                json_encode($extraWhatsapps, JSON_UNESCAPED_UNICODE),
                $sOpenHour, $sCloseHour, $sHoursText, $sDelivery, $logoPath, $shopId
            ]);
            $_SESSION['vendor_shop_name'] = $sName;

            logEvent($pdo, 'vendor_save_settings', "Updated settings for shop #{$shopId}" . ($uploadedLogo ? " (new logo uploaded)" : ""), $shopId, 'vendor');

            echo json_encode([
                'success'      => true,
                'shopName'     => $sName,
                'hoursText'    => $sHoursText,
                'logo'         => $logoPath,
                'logoUploaded' => (bool)$uploadedLogo
            ]);
            exit;
        }

        // 5. تغيير كلمة مرور التاجر
        if ($action === 'change_password') {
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
            if (strlen($newPass) < 4) {
                echo json_encode(['success' => false, 'message' => 'كلمة المرور يجب أن تكون 4 أحرف على الأقل']);
                exit;
            }
            if ($current !== $shopData['password'] && !password_verify($current, $shopData['password'])) {
                echo json_encode(['success' => false, 'message' => 'كلمة المرور الحالية غير صحيحة']);
                exit;
            }

            $hashed = password_hash($newPass, PASSWORD_DEFAULT);
            $upd = $pdo->prepare("UPDATE shops SET password = ? WHERE id = ?");
            $upd->execute([$hashed, $shopId]);

            logEvent($pdo, 'vendor_change_pass', "Shop #{$shopId} updated password", $shopId, 'vendor');
            echo json_encode(['success' => true, 'message' => 'تم تغيير كلمة المرور بنجاح']);
            exit;
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'حدث خطأ في قاعدة البيانات']);
        exit;
    }
}

// جلب قطع هذا المحل
$partsStmt = $pdo->prepare("SELECT * FROM parts WHERE shop_id = ? ORDER BY id DESC");
$partsStmt->execute([$shopId]);
$dbVendorParts = [];
foreach ($partsStmt->fetchAll() as $p) {
    $dbVendorParts[] = [
        'id'              => (int)$p['id'],
        'name'            => $p['name'],
        'partNumber'      => $p['part_number'] ?? '',
        'brand'           => $p['brand'],
        'model'           => $p['model'],
        'category'        => $p['category'],
        'condition'       => $p['condition'],
        'price'           => $p['contact_for_price'] ? 'السعر عند التواصل' : $p['price'],
        'contactForPrice' => (bool)$p['contact_for_price'],
        'description'     => $p['description'] ?? '',
        'available'       => (bool)$p['available'],
        'image'           => $p['image'] ?: $DEFAULT_IMG
    ];
}

$existingExtraPhones = array_slice(json_decode($shopData['extra_phones'] ?? '[]', true) ?: [], 0, $MAX_EXTRA_PHONES);
$existingExtraWa     = array_slice(json_decode($shopData['extra_whatsapps'] ?? '[]', true) ?: [], 0, $MAX_EXTRA_WHATSAPPS);
$isCurrently24h      = ($shopData['hours_text'] === 'مفتوح 24 ساعة' || ((int)$shopData['open_hour'] === 0 && (int)$shopData['close_hour'] === 24));
$defaultOpenTime     = $isCurrently24h ? '08:00' : extractTimeInput($shopData['open_hour'] ?? 8, $shopData['hours_text'] ?? '', false);
$defaultCloseTime    = $isCurrently24h ? '21:00' : extractTimeInput($shopData['close_hour'] ?? 21, $shopData['hours_text'] ?? '', true);
list($mainWaCode, $mainWaLocal) = splitWhatsappNumber($shopData['whatsapp'] ?? '', $COUNTRY_CODES);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم المحل | <?php echo htmlspecialchars($shopName); ?> — الوكالة (ALWAKALA)</title>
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
            background: var(--nav-bg); backdrop-filter: blur(16px); border-bottom: 1px solid var(--border);
            padding: 14px 0; position: sticky; top: 0; z-index: 900;
        }
        .dash-nav { display: flex; justify-content: space-between; align-items: center; gap: 14px; flex-wrap: wrap; }
        .dash-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .btn-logout {
            background: var(--danger-soft); color: var(--danger); border: 1px solid rgba(239, 68, 68, 0.3);
            padding: 8px 14px; border-radius: var(--radius-sm); text-decoration: none; font-weight: 800; font-size: 0.86rem;
            display: inline-flex; align-items: center; gap: 6px; transition: var(--transition);
        }
        .btn-logout:hover { background: var(--danger); color: #fff; }
        .shop-logo-avatar {
            width: 44px; height: 44px; border-radius: 50%; object-fit: cover; border: 2px solid var(--accent);
        }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 18px; margin: 28px 0; }
        .stat-card {
            background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-md);
            padding: 20px; display: flex; align-items: center; gap: 16px; box-shadow: var(--card-shadow);
        }
        .stat-icon {
            width: 52px; height: 52px; border-radius: 14px; background: var(--accent-soft); color: var(--accent);
            display: flex; align-items: center; justify-content: center; font-size: 1.4rem;
        }
        .stat-info span { display: block; color: var(--text-muted); font-size: 0.84rem; font-weight: 700; }
        .stat-info strong { font-size: 1.4rem; font-weight: 900; }
        .dash-tabs { display: flex; gap: 10px; margin-bottom: 22px; flex-wrap: wrap; }
        .tab-btn {
            background: var(--bg-card); border: 1px solid var(--border); color: var(--text-secondary);
            padding: 10px 18px; border-radius: 50px; font-size: 0.9rem; font-weight: 800; cursor: pointer;
            display: inline-flex; align-items: center; gap: 8px; transition: var(--transition);
        }
        .tab-btn.active {
            background: linear-gradient(135deg, var(--accent), var(--accent-2)); color: #fff;
            border-color: transparent; box-shadow: 0 6px 18px var(--accent-glow);
        }
        .panel-card {
            background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-lg);
            padding: 24px; box-shadow: var(--card-shadow); margin-bottom: 28px;
        }
        .panel-top { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; margin-bottom: 20px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 16px; }
        .field label { display: block; font-size: 0.85rem; font-weight: 700; margin-bottom: 6px; color: var(--text-secondary); }
        .field input, .field select, .field textarea {
            width: 100%; background: var(--bg-input); border: 1px solid var(--border); color: var(--text-main);
            padding: 11px 14px; border-radius: var(--radius-sm); font-size: 0.92rem; font-weight: 600; outline: none; transition: var(--transition);
        }
        .field input:focus, .field select:focus, .field textarea:focus { border-color: var(--accent); box-shadow: 0 0 0 3px var(--accent-glow); }
        .wa-row { display: flex; gap: 8px; }
        .wa-row select { width: 130px; flex-shrink: 0; }
        .extra-list { display: flex; flex-direction: column; gap: 8px; margin-top: 8px; }
        .extra-item { display: flex; gap: 8px; align-items: center; }
        .btn-mini-add {
            margin-top: 8px; background: var(--bg-input); border: 1px dashed var(--border);
            color: var(--accent); padding: 6px 12px; border-radius: 8px; font-size: 0.8rem; font-weight: 800; cursor: pointer;
        }
        .premium-limit-hint {
            margin-top: 6px; font-size: 0.76rem; color: var(--gold); font-weight: 700;
            display: flex; align-items: center; gap: 5px;
        }
        .checkbox-row { display: flex; align-items: center; gap: 10px; margin-top: 12px; cursor: pointer; font-weight: 700; font-size: 0.9rem; }
        .checkbox-row input { width: 18px; height: 18px; accent-color: var(--accent); }
        .table-wrap { overflow-x: auto; }
        .parts-table { width: 100%; border-collapse: collapse; min-width: 720px; }
        .parts-table th, .parts-table td { padding: 14px 12px; text-align: right; border-bottom: 1px solid var(--border); font-size: 0.9rem; }
        .parts-table th { color: var(--text-muted); font-weight: 800; font-size: 0.84rem; }
        .table-part-cell { display: flex; align-items: center; gap: 12px; }
        .table-part-cell img { width: 48px; height: 48px; border-radius: 10px; object-fit: cover; border: 1px solid var(--border); }
        .action-btns { display: flex; gap: 6px; }
        .btn-sm-icon {
            width: 34px; height: 34px; border-radius: 8px; border: 1px solid var(--border);
            background: var(--bg-input); color: var(--text-main); cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center; transition: var(--transition);
        }
        .btn-sm-icon:hover { border-color: var(--accent); color: var(--accent); }
        .btn-sm-icon.del:hover { border-color: var(--danger); color: var(--danger); background: var(--danger-soft); }
        .password-wrap { position: relative; }
        .password-wrap input { padding-left: 42px; }
        .toggle-pass-btn {
            position: absolute; left: 10px; top: 50%; transform: translateY(-50%);
            background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: 0.95rem;
            width: 30px; height: 30px; display: flex; align-items: center; justify-content: center;
        }
        .modal-backdrop {
            position: fixed; inset: 0; background: rgba(0,0,0,0.65); z-index: 2000;
            display: none; align-items: center; justify-content: center; padding: 20px;
        }
        .modal-box {
            background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-lg);
            width: 100%; max-width: 680px; max-height: 90vh; overflow-y: auto; padding: 24px;
        }
        .modal-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; }
    </style>
</head>
<body>

<header class="dash-header">
    <div class="container dash-nav">
        <div class="logo">
            <span id="headerShopAvatarWrap">
                <?php if (!empty($shopData['logo'])): ?>
                    <img id="headerShopLogo" src="../<?php echo htmlspecialchars($shopData['logo']); ?>" class="shop-logo-avatar" alt="شعار المحل">
                <?php else: ?>
                    <div class="logo-icon" id="headerShopIcon"><i class="fa-solid fa-store"></i></div>
                <?php endif; ?>
            </span>
            <div class="logo-text">
                <span id="headerShopName"><?php echo htmlspecialchars($shopName); ?></span>
                <small>لوحة تحكم صاحب المحل</small>
            </div>
        </div>

        <div class="dash-actions">
            <a href="../shop.php?id=<?php echo $shopId; ?>" target="_blank" class="btn-filter">
                <i class="fa-solid fa-arrow-up-right-from-square"></i> معاينة محلي
            </a>
            <button type="button" class="icon-btn" id="dashThemeBtn" title="تغيير المظهر">
                <i class="fa-solid fa-sun"></i>
            </button>
            <a href="?logout=1" class="btn-logout">
                <i class="fa-solid fa-right-from-bracket"></i> خروج
            </a>
        </div>
    </div>
</header>

<main class="container" style="padding-bottom: 50px;">
    <!-- إحصائيات سريعة + عداد الاشتراك -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon"><i class="fa-solid fa-boxes-stacked"></i></div>
            <div class="stat-info"><span>إجمالي القطع</span><strong id="statTotal">0</strong></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="color: var(--accent-2); background: rgba(6,182,212,0.12);"><i class="fa-solid fa-circle-check"></i></div>
            <div class="stat-info"><span>قطع متوفرة</span><strong id="statAvailable">0</strong></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="color: var(--gold); background: var(--gold-soft);"><i class="fa-solid fa-clock"></i></div>
            <div class="stat-info"><span>أوقات الدوام</span><strong style="font-size: 0.98rem;" id="statHours"><?php echo htmlspecialchars($shopData['hours_text']); ?></strong></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="color: <?php echo ($subDaysLeft !== null && $subDaysLeft < 0) ? 'var(--danger)' : 'var(--accent)'; ?>; background: <?php echo ($subDaysLeft !== null && $subDaysLeft < 0) ? 'var(--danger-soft)' : 'var(--accent-soft)'; ?>;">
                <i class="fa-solid fa-calendar-days"></i>
            </div>
            <div class="stat-info">
                <span>حالة الاشتراك</span>
                <strong style="font-size: 1rem;">
                    <?php
                    if ($subDaysLeft === null) {
                        echo 'نشط';
                    } elseif ($subDaysLeft >= 0) {
                        echo "متبقي {$subDaysLeft} يوم";
                    } else {
                        echo 'منتهي الاشتراك';
                    }
                    ?>
                </strong>
                <?php if (!empty($shopData['sub_end'])): ?>
                    <small style="color:var(--text-muted); font-size:0.75rem;">ينتهي: <?php echo htmlspecialchars($shopData['sub_end']); ?></small>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- التبويبات -->
    <div class="dash-tabs">
        <button type="button" class="tab-btn active" data-tab="partsTab"><i class="fa-solid fa-gears"></i> إدارة القطع والأسعار</button>
        <button type="button" class="tab-btn" data-tab="addPartTab"><i class="fa-solid fa-plus"></i> إضافة قطعة جديدة</button>
        <button type="button" class="tab-btn" data-tab="csvTab"><i class="fa-solid fa-file-csv"></i> استيراد إكسل (CSV)</button>
        <button type="button" class="tab-btn" data-tab="settingsTab"><i class="fa-solid fa-sliders"></i> إعدادات المحل والدوام</button>
        <button type="button" class="tab-btn" data-tab="securityTab"><i class="fa-solid fa-key"></i> كلمة المرور</button>
    </div>

    <!-- قائمة شركات السيارات الموحدة (datalist) -->
    <datalist id="carBrandsList">
        <?php foreach ($CAR_BRANDS as $b): ?>
            <option value="<?php echo htmlspecialchars($b); ?>">
        <?php endforeach; ?>
    </datalist>

    <!-- 1. تبويب عرض وإدارة القطع -->
    <section id="partsTab" class="panel-card tab-content">
        <div class="panel-top">
            <h2>القطع المعروضة في محلك</h2>
            <div class="input-group" style="min-width: 260px;">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="vendorPartSearch" placeholder="ابحث في قطعك...">
            </div>
        </div>

        <div class="table-wrap">
            <table class="parts-table">
                <thead>
                    <tr>
                        <th>القطعة</th>
                        <th>السيارة والفئة</th>
                        <th>الحالة</th>
                        <th>السعر</th>
                        <th>التوفر</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>
                <tbody id="vendorPartsTable"></tbody>
            </table>
        </div>
    </section>

    <!-- 2. تبويب إضافة قطعة جديدة -->
    <section id="addPartTab" class="panel-card tab-content" style="display: none;">
        <h2 style="margin-bottom: 20px;">إضافة قطعة غيار جديدة</h2>
        <form id="addPartForm" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="field">
                    <label>اسم القطعة *</label>
                    <input type="text" id="pName" placeholder="مثال: دينمو شحن أصلي" required>
                </div>
                <div class="field">
                    <label>رقم القطعة (Part Number)</label>
                    <input type="text" id="pNumber" placeholder="مثال: 27060-0V010">
                </div>
                <div class="field">
                    <label>شركة السيارة * (اختر من القائمة)</label>
                    <input type="text" id="pBrand" list="carBrandsList" placeholder="اكتب اسم الشركة للاختيار (مثال: تويوتا)" autocomplete="off" required>
                </div>
                <div class="field">
                    <label>فئة / موديل السيارة *</label>
                    <input type="text" id="pModel" placeholder="مثال: كامري" required>
                </div>
                <div class="field">
                    <label>تصنيف القطعة *</label>
                    <select id="pCategory" required>
                        <?php foreach ($PART_CATEGORIES as $c): ?>
                            <option value="<?php echo htmlspecialchars($c); ?>"><?php echo htmlspecialchars($c); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>حالة القطعة *</label>
                    <select id="pCondition" required>
                        <option value="جديد فقط">جديد فقط</option>
                        <option value="تشليح فقط">تشليح فقط</option>
                        <option value="جديد + تشليح">جديد + تشليح</option>
                    </select>
                </div>
                <div class="field">
                    <label>السعر (بالريال)</label>
                    <input type="text" id="pPrice" placeholder="مثال: 45,000 ريال">
                    <label class="checkbox-row">
                        <input type="checkbox" id="pContactPrice"> السعر عند التواصل (واتساب)
                    </label>
                </div>
                <div class="field">
                    <label>صورة القطعة (من الاستوديو)</label>
                    <input type="file" id="pImageFile" accept="image/*">
                    <div class="file-status-note" id="pImageNote"></div>
                </div>
            </div>

            <div class="field" style="margin-top: 16px;">
                <label>وصف وملاحظات إضافية</label>
                <textarea id="pDesc" rows="3" placeholder="مثال: أصلي وكالة مع ضمان الفحص..."></textarea>
            </div>

            <button type="submit" id="addPartSubmitBtn" class="btn-primary" style="margin-top: 20px;">
                <i class="fa-solid fa-floppy-disk"></i> حفظ ونشر القطعة
            </button>
        </form>
    </section>

    <!-- 3. تبويب استيراد إكسل (CSV) -->
    <section id="csvTab" class="panel-card tab-content" style="display: none;">
        <h2 style="margin-bottom: 10px;">استيراد القطع جماعياً (إكسل / CSV)</h2>
        <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 18px;">
            حمّل النموذج الجاهز، عبّئ قطع محلك فيه، ثم ارفعه هنا ليتم نشر جميع القطع دفعة واحدة.
        </p>
        <a href="?download_csv_template=1" class="btn-filter" style="display: inline-flex; margin-bottom: 22px;">
            <i class="fa-solid fa-download"></i> تحميل نموذج الإكسل الجاهز (CSV)
        </a>

        <form id="csvImportForm" enctype="multipart/form-data" style="max-width: 460px;">
            <div class="field" style="margin-bottom: 16px;">
                <label>اختر ملف CSV *</label>
                <!-- بدون قيد accept الصارم حتى يعمل متصفح الملفات في الهواتف بسلاسة -->
                <input type="file" id="csvFile" required>
                <div class="file-status-note" id="csvFileNote"></div>
            </div>
            <button type="submit" id="csvSubmitBtn" class="btn-primary">
                <i class="fa-solid fa-upload"></i> رفع واستيراد القطع
            </button>
        </form>
    </section>

    <!-- 4. تبويب إعدادات المحل والدوام -->
    <section id="settingsTab" class="panel-card tab-content" style="display: none;">
        <h2 style="margin-bottom: 20px;">إعدادات المحل وأوقات الدوام</h2>
        <form id="shopSettingsForm" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="field">
                    <label>شعار / بروفايل المحل</label>
                    <input type="file" id="sLogoFile" accept="image/*">
                    <div class="file-status-note" id="sLogoNote"></div>
                </div>
                <div class="field">
                    <label>اسم المحل</label>
                    <input type="text" id="sName" value="<?php echo htmlspecialchars($shopData['name']); ?>" required>
                </div>
                <div class="field">
                    <label>العنوان / الشارع</label>
                    <input type="text" id="sAddress" value="<?php echo htmlspecialchars($shopData['address']); ?>" required>
                </div>
                <div class="field">
                    <label>رقم الاتصال الأساسي</label>
                    <input type="text" id="sPhone" value="<?php echo htmlspecialchars($shopData['phone']); ?>" required>
                    <div id="vExtraPhonesList" class="extra-list">
                        <?php foreach ($existingExtraPhones as $ep): ?>
                            <div class="extra-item">
                                <input type="text" class="v-extra-phone" value="<?php echo htmlspecialchars($ep); ?>">
                                <button type="button" class="btn-sm-icon del" onclick="removeExtraField(this, 'phone')"><i class="fa-solid fa-xmark"></i></button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" id="addExtraPhoneBtn" class="btn-mini-add" onclick="addVendorExtraPhone()">+ إضافة رقم اتصال آخر</button>
                    <div class="premium-limit-hint">
                        <i class="fa-solid fa-crown"></i> الحد الأقصى <?php echo $MAX_EXTRA_PHONES; ?> أرقام إضافية (المزيد متاح في باقة بريميوم)
                    </div>
                </div>
                <div class="field">
                    <label>رقم الواتساب الأساسي</label>
                    <div class="wa-row">
                        <select id="sWaCode">
                            <?php foreach ($COUNTRY_CODES as $code => $label): ?>
                                <option value="<?php echo $code; ?>" <?php echo ((string)$code === (string)$mainWaCode) ? 'selected' : ''; ?>><?php echo $label; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" id="sWhatsapp" value="<?php echo htmlspecialchars($mainWaLocal); ?>" required>
                    </div>
                    <div id="vExtraWaList" class="extra-list">
                        <?php foreach ($existingExtraWa as $ew):
                            list($ewCode, $ewLocal) = splitWhatsappNumber($ew, $COUNTRY_CODES);
                        ?>
                            <div class="extra-item">
                                <select class="v-extra-wa-code" style="width:120px; flex-shrink:0;">
                                    <?php foreach ($COUNTRY_CODES as $code => $label): ?>
                                        <option value="<?php echo $code; ?>" <?php echo ((string)$code === (string)$ewCode) ? 'selected' : ''; ?>><?php echo $label; ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="text" class="v-extra-wa-num" value="<?php echo htmlspecialchars($ewLocal); ?>">
                                <button type="button" class="btn-sm-icon del" onclick="removeExtraField(this, 'wa')"><i class="fa-solid fa-xmark"></i></button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" id="addExtraWaBtn" class="btn-mini-add" onclick="addVendorExtraWa()">+ إضافة رقم واتساب آخر</button>
                    <div class="premium-limit-hint">
                        <i class="fa-solid fa-crown"></i> الحد الأقصى <?php echo $MAX_EXTRA_WHATSAPPS; ?> أرقام إضافية (المزيد متاح في باقة بريميوم)
                    </div>
                </div>
            </div>

            <!-- ساعات الدوام بحقلي time فقط أو 24 ساعة -->
            <div style="margin-top: 20px; padding-top: 18px; border-top: 1px solid var(--border);">
                <label class="checkbox-row" style="margin-bottom: 14px;">
                    <input type="checkbox" id="sIs24h" <?php echo $isCurrently24h ? 'checked' : ''; ?>>
                    <span>المحل مفتوح 24 ساعة</span>
                </label>

                <div id="customHoursWrap" class="form-grid" style="<?php echo $isCurrently24h ? 'display:none;' : ''; ?>">
                    <div class="field">
                        <label>وقت الفتح</label>
                        <input type="time" id="sOpenTime" value="<?php echo htmlspecialchars($defaultOpenTime); ?>">
                    </div>
                    <div class="field">
                        <label>وقت الإغلاق</label>
                        <input type="time" id="sCloseTime" value="<?php echo htmlspecialchars($defaultCloseTime); ?>">
                    </div>
                </div>
            </div>

            <label class="checkbox-row" style="margin-top: 18px;">
                <input type="checkbox" id="sDelivery" <?php echo (int)$shopData['has_delivery'] === 1 ? 'checked' : ''; ?>>
                <span>تفعيل شارة "يتوفر توصيل" على صفحة محلي</span>
            </label>

            <button type="submit" id="saveSettingsBtn" class="btn-primary" style="margin-top: 22px;">
                <i class="fa-solid fa-check"></i> حفظ الإعدادات
            </button>
        </form>
    </section>

    <!-- 5. تبويب تغيير كلمة المرور -->
    <section id="securityTab" class="panel-card tab-content" style="display: none;">
        <h2 style="margin-bottom: 18px;">تغيير كلمة مرور المحل</h2>
        <form id="changeVendorPassForm" style="max-width: 440px;">
            <div class="field" style="margin-bottom: 14px;">
                <label>كلمة المرور الحالية *</label>
                <div class="password-wrap">
                    <input type="password" id="vCurPass" required>
                    <button type="button" class="toggle-pass-btn" onclick="togglePass('vCurPass', this)"><i class="fa-solid fa-eye"></i></button>
                </div>
            </div>
            <div class="field" style="margin-bottom: 14px;">
                <label>كلمة المرور الجديدة *</label>
                <div class="password-wrap">
                    <input type="password" id="vNewPass" required>
                    <button type="button" class="toggle-pass-btn" onclick="togglePass('vNewPass', this)"><i class="fa-solid fa-eye"></i></button>
                </div>
            </div>
            <div class="field" style="margin-bottom: 18px;">
                <label>تأكيد كلمة المرور الجديدة *</label>
                <div class="password-wrap">
                    <input type="password" id="vConfPass" required>
                    <button type="button" class="toggle-pass-btn" onclick="togglePass('vConfPass', this)"><i class="fa-solid fa-eye"></i></button>
                </div>
            </div>
            <button type="submit" id="changePassSubmitBtn" class="btn-primary">
                <i class="fa-solid fa-shield-halved"></i> تحديث كلمة المرور
            </button>
        </form>
    </section>
</main>

<!-- نافذة تعديل القطعة -->
<div class="modal-backdrop" id="editPartModal">
    <div class="modal-box">
        <div class="modal-head">
            <h3>تعديل بيانات القطعة</h3>
            <button type="button" class="btn-sm-icon del" onclick="closeEditModal()"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="editPartForm" enctype="multipart/form-data">
            <input type="hidden" id="editId">
            <div class="form-grid">
                <div class="field"><label>اسم القطعة *</label><input type="text" id="editName" required></div>
                <div class="field"><label>رقم القطعة</label><input type="text" id="editNumber"></div>
                <div class="field">
                    <label>شركة السيارة *</label>
                    <input type="text" id="editBrand" list="carBrandsList" autocomplete="off" required>
                </div>
                <div class="field"><label>الموديل *</label><input type="text" id="editModel" required></div>
                <div class="field">
                    <label>التصنيف *</label>
                    <select id="editCategory" required>
                        <?php foreach ($PART_CATEGORIES as $c): ?>
                            <option value="<?php echo htmlspecialchars($c); ?>"><?php echo htmlspecialchars($c); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>الحالة *</label>
                    <select id="editCondition" required>
                        <option value="جديد فقط">جديد فقط</option>
                        <option value="تشليح فقط">تشليح فقط</option>
                        <option value="جديد + تشليح">جديد + تشليح</option>
                    </select>
                </div>
                <div class="field">
                    <label>السعر</label>
                    <input type="text" id="editPrice">
                    <label class="checkbox-row"><input type="checkbox" id="editContactPrice"> السعر عند التواصل</label>
                </div>
                <div class="field">
                    <label>تغيير الصورة (اختياري)</label>
                    <input type="file" id="editImageFile" accept="image/*">
                    <div class="file-status-note" id="editImageNote"></div>
                </div>
            </div>
            <div class="field" style="margin-top: 14px;">
                <label>الوصف</label>
                <textarea id="editDesc" rows="2"></textarea>
            </div>
            <button type="submit" id="editPartSubmitBtn" class="btn-primary" style="margin-top: 18px;">
                <i class="fa-solid fa-check"></i> حفظ التعديلات
            </button>
        </form>
    </div>
</div>

<div class="toast-container" id="toastContainer"></div>

<script>
const DEFAULT_IMG = "<?php echo $DEFAULT_IMG; ?>";
const VALID_BRANDS = <?php echo json_encode($CAR_BRANDS, JSON_UNESCAPED_UNICODE); ?>;
const MAX_EXTRA_PHONES = <?php echo (int)$MAX_EXTRA_PHONES; ?>;
const MAX_EXTRA_WA = <?php echo (int)$MAX_EXTRA_WHATSAPPS; ?>;
const countryCodesHtml = `<?php foreach ($COUNTRY_CODES as $c => $l) echo "<option value='$c'>$l</option>"; ?>`;
let vendorParts = <?php echo json_encode($dbVendorParts, JSON_UNESCAPED_UNICODE); ?>;

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}

function imgSrc(path) {
    if (!path) return DEFAULT_IMG;
    return path.startsWith('http') ? path : '../' + path;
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

// تتبع اختيار الملفات وإظهار تفاعل فوري
function bindFileIndicator(inputId, noteId, labelText = 'تم اختيار الصورة') {
    const inp = document.getElementById(inputId);
    const note = document.getElementById(noteId);
    if (!inp || !note) return;
    inp.addEventListener('change', function() {
        if (this.files && this.files[0]) {
            note.style.display = 'flex';
            note.className = 'file-status-note done';
            note.innerHTML = `<i class="fa-solid fa-check-circle"></i> ${escapeHtml(labelText)}: ${escapeHtml(this.files[0].name)}`;
        } else {
            note.style.display = 'none';
        }
    });
}
bindFileIndicator('pImageFile', 'pImageNote', 'تم اختيار صورة القطعة');
bindFileIndicator('editImageFile', 'editImageNote', 'تم اختيار صورة جديدة');
bindFileIndicator('sLogoFile', 'sLogoNote', 'تم اختيار شعار المحل');
bindFileIndicator('csvFile', 'csvFileNote', 'تم اختيار الملف');

// منع إدخال قيمة شركة سيارة غير موجودة في القائمة
function enforceDatalistBrand(inputEl) {
    if (!inputEl) return;
    inputEl.addEventListener('change', function() {
        const val = this.value.trim();
        if (val !== '' && !VALID_BRANDS.includes(val)) {
            showToast('يرجى اختيار شركة السيارة من القائمة المقترحة فقط', 'fa-triangle-exclamation');
            this.value = '';
        }
    });
}
enforceDatalistBrand(document.getElementById('pBrand'));
enforceDatalistBrand(document.getElementById('editBrand'));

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

function updateExtraButtonsVisibility() {
    const pCount = document.querySelectorAll('#vExtraPhonesList .extra-item').length;
    const wCount = document.querySelectorAll('#vExtraWaList .extra-item').length;
    const pBtn = document.getElementById('addExtraPhoneBtn');
    const wBtn = document.getElementById('addExtraWaBtn');
    if (pBtn) pBtn.style.display = pCount >= MAX_EXTRA_PHONES ? 'none' : 'inline-block';
    if (wBtn) wBtn.style.display = wCount >= MAX_EXTRA_WA ? 'none' : 'inline-block';
}

function removeExtraField(btn) {
    btn.parentElement.remove();
    updateExtraButtonsVisibility();
}

function addVendorExtraPhone() {
    const count = document.querySelectorAll('#vExtraPhonesList .extra-item').length;
    if (count >= MAX_EXTRA_PHONES) {
        showToast(`الحد الأقصى ${MAX_EXTRA_PHONES} أرقام إضافية (ميزة للبريميوم)`, 'fa-crown');
        return;
    }
    const div = document.createElement('div');
    div.className = 'extra-item';
    div.innerHTML = `<input type="text" class="v-extra-phone" placeholder="رقم اتصال إضافي"><button type="button" class="btn-sm-icon del" onclick="removeExtraField(this)"><i class="fa-solid fa-xmark"></i></button>`;
    document.getElementById('vExtraPhonesList').appendChild(div);
    updateExtraButtonsVisibility();
}

function addVendorExtraWa() {
    const count = document.querySelectorAll('#vExtraWaList .extra-item').length;
    if (count >= MAX_EXTRA_WA) {
        showToast(`الحد الأقصى ${MAX_EXTRA_WA} أرقام واتساب إضافية (ميزة للبريميوم)`, 'fa-crown');
        return;
    }
    const div = document.createElement('div');
    div.className = 'extra-item';
    div.innerHTML = `<select class="v-extra-wa-code" style="width:120px; flex-shrink:0;">${countryCodesHtml}</select><input type="text" class="v-extra-wa-num" placeholder="رقم واتساب إضافي"><button type="button" class="btn-sm-icon del" onclick="removeExtraField(this)"><i class="fa-solid fa-xmark"></i></button>`;
    document.getElementById('vExtraWaList').appendChild(div);
    updateExtraButtonsVisibility();
}

// المظهر
const dashThemeBtn = document.getElementById('dashThemeBtn');
function syncThemeIcon() {
    const isLight = document.documentElement.getAttribute('data-theme') === 'light';
    dashThemeBtn.innerHTML = isLight ? '<i class="fa-solid fa-moon"></i>' : '<i class="fa-solid fa-sun"></i>';
}
syncThemeIcon();
dashThemeBtn.addEventListener('click', () => {
    const isLight = document.documentElement.getAttribute('data-theme') === 'light';
    if (isLight) {
        document.documentElement.removeAttribute('data-theme');
        localStorage.setItem('alwakala_theme', 'dark');
    } else {
        document.documentElement.setAttribute('data-theme', 'light');
        localStorage.setItem('alwakala_theme', 'light');
    }
    syncThemeIcon();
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

// خيار 24 ساعة
document.getElementById('sIs24h').addEventListener('change', function() {
    document.getElementById('customHoursWrap').style.display = this.checked ? 'none' : 'grid';
});

// عرض جدول القطع وتحديث الإحصائيات
function renderVendorParts(filter = '') {
    const tbody = document.getElementById('vendorPartsTable');
    const q = filter.trim().toLowerCase();
    const list = vendorParts.filter(p => !q || p.name.toLowerCase().includes(q) || p.model.toLowerCase().includes(q) || (p.partNumber || '').toLowerCase().includes(q));

    document.getElementById('statTotal').textContent = vendorParts.length;
    document.getElementById('statAvailable').textContent = vendorParts.filter(p => p.available).length;

    if (list.length === 0) {
        tbody.innerHTML = `<tr><td colspan="6" style="text-align:center; color:var(--text-muted); padding:28px;">لا توجد قطع مضافة بعد.</td></tr>`;
        return;
    }

    tbody.innerHTML = list.map(p => `
        <tr>
            <td>
                <div class="table-part-cell">
                    <img src="${escapeHtml(imgSrc(p.image))}" onerror="this.src='${DEFAULT_IMG}'">
                    <div>
                        <strong>${escapeHtml(p.name)}</strong>
                        <div style="font-size:0.78rem; color:var(--text-muted);">${escapeHtml(p.partNumber || 'بدون رقم')}</div>
                    </div>
                </div>
            </td>
            <td>${escapeHtml(p.brand)} - ${escapeHtml(p.model)}<br><small style="color:var(--accent);">${escapeHtml(p.category)}</small></td>
            <td><span class="tag tag-condition">${escapeHtml(p.condition)}</span></td>
            <td><strong>${escapeHtml(p.price)}</strong></td>
            <td>
                <span class="status-badge ${p.available ? 'status-open' : 'status-closed'}">
                    ${p.available ? 'متوفرة' : 'نفذت'}
                </span>
            </td>
            <td>
                <div class="action-btns">
                    <button type="button" class="btn-sm-icon" onclick="openEditModal(${p.id})" title="تعديل القطعة"><i class="fa-solid fa-pen"></i></button>
                    <button type="button" class="btn-sm-icon" onclick="toggleAvailability(${p.id})" title="تغيير التوفر"><i class="fa-solid fa-eye${p.available ? '' : '-slash'}"></i></button>
                    <button type="button" class="btn-sm-icon del" onclick="deletePart(${p.id})" title="حذف القطعة"><i class="fa-solid fa-trash-can"></i></button>
                </div>
            </td>
        </tr>
    `).join('');
}

// نافذة التعديل
window.openEditModal = function(id) {
    const p = vendorParts.find(x => x.id === id);
    if (!p) return;
    document.getElementById('editId').value = p.id;
    document.getElementById('editName').value = p.name;
    document.getElementById('editNumber').value = p.partNumber;
    document.getElementById('editBrand').value = p.brand;
    document.getElementById('editModel').value = p.model;
    document.getElementById('editCategory').value = p.category;
    document.getElementById('editCondition').value = p.condition;
    document.getElementById('editContactPrice').checked = p.contactForPrice;
    document.getElementById('editPrice').value = p.contactForPrice ? '' : p.price;
    document.getElementById('editPrice').disabled = p.contactForPrice;
    document.getElementById('editDesc').value = p.description || '';
    document.getElementById('editImageFile').value = '';
    const note = document.getElementById('editImageNote');
    if (note) note.style.display = 'none';
    document.getElementById('editPartModal').style.display = 'flex';
};
window.closeEditModal = function() {
    document.getElementById('editPartModal').style.display = 'none';
};

document.getElementById('editContactPrice').addEventListener('change', function() {
    const inp = document.getElementById('editPrice');
    inp.disabled = this.checked;
    if (this.checked) inp.value = '';
});

document.getElementById('editPartForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const brandVal = document.getElementById('editBrand').value.trim();
    if (!VALID_BRANDS.includes(brandVal)) {
        showToast('يرجى اختيار شركة السيارة من القائمة المقترحة فقط', 'fa-triangle-exclamation');
        document.getElementById('editBrand').focus();
        return;
    }

    const btn = document.getElementById('editPartSubmitBtn');
    const file = document.getElementById('editImageFile').files[0];
    const note = document.getElementById('editImageNote');
    setBtnLoading(btn, true, file ? 'جاري رفع الصورة وحفظ التعديلات...' : 'جاري حفظ التعديلات...');
    if (file && note) {
        note.style.display = 'flex';
        note.className = 'file-status-note uploading';
        note.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> جاري رفع الصورة...';
    }

    const fd = new FormData();
    fd.append('action', 'edit_part');
    fd.append('id', document.getElementById('editId').value);
    fd.append('name', document.getElementById('editName').value.trim());
    fd.append('part_number', document.getElementById('editNumber').value.trim());
    fd.append('brand', brandVal);
    fd.append('model', document.getElementById('editModel').value.trim());
    fd.append('category', document.getElementById('editCategory').value);
    fd.append('condition', document.getElementById('editCondition').value);
    fd.append('price', document.getElementById('editPrice').value.trim());
    fd.append('contact_for_price', document.getElementById('editContactPrice').checked ? '1' : '0');
    fd.append('description', document.getElementById('editDesc').value.trim());
    if (file) fd.append('image_file', file);

    try {
        const res = await fetch('', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            const idx = vendorParts.findIndex(x => x.id === data.part.id);
            if (idx !== -1) vendorParts[idx] = { ...vendorParts[idx], ...data.part };
            renderVendorParts(document.getElementById('vendorPartSearch').value);
            flashBtnSuccess(btn, 'تم التعديل ✅');
            if (file && note) {
                note.className = 'file-status-note done';
                note.innerHTML = '<i class="fa-solid fa-circle-check"></i> تم رفع الصورة وحفظها';
            }
            showToast('تم حفظ تعديلات القطعة بنجاح');
            setTimeout(() => closeEditModal(), 700);
        } else {
            setBtnLoading(btn, false);
            showToast(data.message || 'تعذر تعديل القطعة', 'fa-triangle-exclamation');
        }
    } catch {
        setBtnLoading(btn, false);
        showToast('تعذر الاتصال بالخادم', 'fa-triangle-exclamation');
    }
});

window.toggleAvailability = async function(id) {
    const fd = new FormData();
    fd.append('action', 'toggle_part');
    fd.append('id', id);
    try {
        const res = await fetch('', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            const item = vendorParts.find(p => p.id === id);
            if (item) {
                item.available = !item.available;
                renderVendorParts(document.getElementById('vendorPartSearch').value);
                showToast(item.available ? 'تم تفعيل توفر القطعة' : 'تم إخفاء القطعة (نفذت الكمية)');
            }
        }
    } catch {
        showToast('تعذر الاتصال بالخادم', 'fa-triangle-exclamation');
    }
};

window.deletePart = async function(id) {
    if (!confirm('هل أنت متأكد من حذف هذه القطعة؟')) return;
    const fd = new FormData();
    fd.append('action', 'delete_part');
    fd.append('id', id);
    try {
        const res = await fetch('', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            vendorParts = vendorParts.filter(p => p.id !== id);
            renderVendorParts(document.getElementById('vendorPartSearch').value);
            showToast('تم حذف القطعة وصورتها بنجاح');
        }
    } catch {
        showToast('تعذر الاتصال بالخادم', 'fa-triangle-exclamation');
    }
};

document.getElementById('vendorPartSearch').addEventListener('input', function() {
    renderVendorParts(this.value);
});

const pContactPrice = document.getElementById('pContactPrice');
const pPrice = document.getElementById('pPrice');
pContactPrice.addEventListener('change', () => {
    pPrice.disabled = pContactPrice.checked;
    if (pContactPrice.checked) pPrice.value = '';
});

// إضافة قطعة جديدة (مع قفل التكرار + تفريغ النموذج + تحديث الإحصائيات + علامة صح)
document.getElementById('addPartForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const brandVal = document.getElementById('pBrand').value.trim();
    if (!VALID_BRANDS.includes(brandVal)) {
        showToast('يرجى اختيار شركة السيارة من القائمة المقترحة فقط', 'fa-triangle-exclamation');
        document.getElementById('pBrand').focus();
        return;
    }

    const btn = document.getElementById('addPartSubmitBtn');
    const file = document.getElementById('pImageFile').files[0];
    const note = document.getElementById('pImageNote');

    setBtnLoading(btn, true, file ? 'جاري رفع الصورة ونشر القطعة...' : 'جاري حفظ ونشر القطعة...');
    if (file && note) {
        note.style.display = 'flex';
        note.className = 'file-status-note uploading';
        note.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> جاري رفع الصورة...';
    }

    const fd = new FormData();
    fd.append('action', 'add_part');
    fd.append('name', document.getElementById('pName').value.trim());
    fd.append('part_number', document.getElementById('pNumber').value.trim());
    fd.append('brand', brandVal);
    fd.append('model', document.getElementById('pModel').value.trim());
    fd.append('category', document.getElementById('pCategory').value);
    fd.append('condition', document.getElementById('pCondition').value);
    fd.append('price', pPrice.value.trim());
    fd.append('contact_for_price', pContactPrice.checked ? '1' : '0');
    fd.append('description', document.getElementById('pDesc').value.trim());
    if (file) fd.append('image_file', file);

    try {
        const res = await fetch('', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            vendorParts.unshift(data.part);
            this.reset();
            pPrice.disabled = false;
            if (note) note.style.display = 'none';
            renderVendorParts();
            flashBtnSuccess(btn, 'تم نشر القطعة ✅');
            showToast('تمت إضافة القطعة ونشرها بنجاح ✅');
        } else {
            setBtnLoading(btn, false);
            if (file && note) {
                note.className = 'file-status-note error';
                note.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i> فشل رفع الصورة';
            }
            showToast(data.message || 'تعذر إضافة القطعة', 'fa-triangle-exclamation');
        }
    } catch {
        setBtnLoading(btn, false);
        showToast('تعذر الاتصال بالخادم، حاول مرة أخرى', 'fa-triangle-exclamation');
    }
});

// استيراد CSV
document.getElementById('csvImportForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const file = document.getElementById('csvFile').files[0];
    if (!file) return;
    if (!/\.(csv|txt)$/i.test(file.name)) {
        showToast('يرجى اختيار ملف بصيغة .csv فقط', 'fa-triangle-exclamation');
        return;
    }

    const btn = document.getElementById('csvSubmitBtn');
    setBtnLoading(btn, true, 'جاري رفع واستيراد القطع...');

    const fd = new FormData();
    fd.append('action', 'import_csv');
    fd.append('csv_file', file);

    try {
        const res = await fetch('', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            flashBtnSuccess(btn, `تم استيراد ${data.count} قطعة ✅`);
            showToast(`تم استيراد ${data.count} قطعة بنجاح! جاري التحديث...`);
            setTimeout(() => location.reload(), 1200);
        } else {
            setBtnLoading(btn, false);
            showToast(data.message || 'تعذر استيراد الملف', 'fa-triangle-exclamation');
        }
    } catch {
        setBtnLoading(btn, false);
        showToast('تعذر استيراد الملف', 'fa-triangle-exclamation');
    }
});

// حفظ إعدادات المحل (مع إشعارات رفع شعار المحل + تحديث الإحصائيات فوراً)
document.getElementById('shopSettingsForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('saveSettingsBtn');
    const logoFile = document.getElementById('sLogoFile').files[0];
    const logoNote = document.getElementById('sLogoNote');

    setBtnLoading(btn, true, logoFile ? 'جاري رفع الصورة وحفظ الإعدادات...' : 'جاري حفظ الإعدادات...');
    if (logoFile && logoNote) {
        logoNote.style.display = 'flex';
        logoNote.className = 'file-status-note uploading';
        logoNote.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> جاري رفع صورة المحل...';
    }

    const extraPhones = Array.from(document.querySelectorAll('.v-extra-phone')).map(i => i.value.trim()).filter(Boolean).slice(0, MAX_EXTRA_PHONES);
    const extraWa = Array.from(document.querySelectorAll('#vExtraWaList .extra-item')).map(row => ({
        code: row.querySelector('.v-extra-wa-code').value,
        num: row.querySelector('.v-extra-wa-num').value.trim()
    })).filter(w => w.num !== '').slice(0, MAX_EXTRA_WA);

    const fd = new FormData();
    fd.append('action', 'save_settings');
    fd.append('name', document.getElementById('sName').value.trim());
    fd.append('address', document.getElementById('sAddress').value.trim());
    fd.append('phone', document.getElementById('sPhone').value.trim());
    fd.append('wa_code', document.getElementById('sWaCode').value);
    fd.append('whatsapp', document.getElementById('sWhatsapp').value.trim());
    fd.append('extra_phones', JSON.stringify(extraPhones));
    fd.append('extra_whatsapps', JSON.stringify(extraWa));
    fd.append('is_24h', document.getElementById('sIs24h').checked ? '1' : '0');
    fd.append('open_time', document.getElementById('sOpenTime').value || '08:00');
    fd.append('close_time', document.getElementById('sCloseTime').value || '21:00');
    fd.append('delivery', document.getElementById('sDelivery').checked ? '1' : '0');
    if (logoFile) fd.append('logo_file', logoFile);

    try {
        const res = await fetch('', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            document.getElementById('statHours').textContent = data.hoursText;
            document.getElementById('headerShopName').textContent = data.shopName;
            if (data.logo) {
                const wrap = document.getElementById('headerShopAvatarWrap');
                if (wrap) {
                    wrap.innerHTML = `<img id="headerShopLogo" src="../${escapeHtml(data.logo)}?t=${Date.now()}" class="shop-logo-avatar" alt="شعار المحل">`;
                }
            }
            if (data.logoUploaded && logoNote) {
                logoNote.style.display = 'flex';
                logoNote.className = 'file-status-note done';
                logoNote.innerHTML = '<i class="fa-solid fa-circle-check"></i> تم رفع صورة المحل وحفظها بنجاح ✅';
                document.getElementById('sLogoFile').value = '';
            }
            flashBtnSuccess(btn, 'تم الحفظ ✅');
            showToast(data.logoUploaded ? 'تم رفع صورة المحل وحفظ الإعدادات بنجاح ✅' : 'تم حفظ إعدادات المحل وأوقات الدوام بنجاح ✅');
        } else {
            setBtnLoading(btn, false);
            if (logoFile && logoNote) {
                logoNote.className = 'file-status-note error';
                logoNote.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i> فشل رفع الصورة';
            }
            showToast(data.message || 'تعذر حفظ الإعدادات', 'fa-triangle-exclamation');
        }
    } catch {
        setBtnLoading(btn, false);
        showToast('تعذر الاتصال بالخادم', 'fa-triangle-exclamation');
    }
});

// تغيير كلمة المرور
document.getElementById('changeVendorPassForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('changePassSubmitBtn');
    setBtnLoading(btn, true, 'جاري التحديث...');

    const fd = new FormData();
    fd.append('action', 'change_password');
    fd.append('current_password', document.getElementById('vCurPass').value);
    fd.append('new_password', document.getElementById('vNewPass').value);
    fd.append('confirm_password', document.getElementById('vConfPass').value);

    try {
        const res = await fetch('', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            flashBtnSuccess(btn, 'تم التحديث ✅');
            this.reset();
            showToast(data.message || 'تم التحديث');
        } else {
            setBtnLoading(btn, false);
            showToast(data.message || 'حدث خطأ', 'fa-triangle-exclamation');
        }
    } catch {
        setBtnLoading(btn, false);
        showToast('تعذر الاتصال بالخادم', 'fa-triangle-exclamation');
    }
});

renderVendorParts();
updateExtraButtonsVisibility();
</script>
</body>
</html>
