<?php
require_once 'includes/db.php';

// التأكد من وجود عمود ip_address و details في جدول reports
if (function_exists('addColumnIfNotExists')) {
    addColumnIfNotExists($pdo, 'reports', 'ip_address', 'TEXT DEFAULT ""');
    addColumnIfNotExists($pdo, 'reports', 'details', 'TEXT DEFAULT ""');
}

// 1. استقبال وحفظ بلاغ الزبون في قاعدة البيانات (مع منع الإغراق لنفس الـ IP كل 24 ساعة + سجل النظام)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'report') {
    header('Content-Type: application/json; charset=utf-8');
    $rPartId  = intval($_POST['part_id'] ?? 0);
    $rShopId  = intval($_POST['shop_id'] ?? 0);
    $rReason  = trim($_POST['reason'] ?? '');
    $rDetails = substr(trim($_POST['details'] ?? ''), 0, 1000);
    $userIp   = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

    if ($rReason === '' && $rDetails !== '') {
        $rReason = 'مشكلة أخرى';
    }

    if (!checkRateLimit($pdo, 'report_submitted', 5)) {
        echo json_encode(['success' => false, 'message' => 'تم إرسال عدد كبير من البلاغات، يرجى المحاولة لاحقاً.']);
        exit;
    }

    if ($rPartId > 0 && $rShopId > 0 && ($rReason !== '' || $rDetails !== '')) {
        // فحص إذا كان نفس الجهاز بلّغ على نفس المحل خلال آخر 24 ساعة
        $since = date('Y-m-d H:i:s', strtotime('-24 hours'));
        $chk = $pdo->prepare("SELECT id FROM reports WHERE shop_id = ? AND ip_address = ? AND created_at >= ? LIMIT 1");
        $chk->execute([$rShopId, $userIp, $since]);
        if ($chk->fetch()) {
            echo json_encode(['success' => false, 'message' => 'لقد قمت بإرسال بلاغ على هذا المحل مسبقاً خلال آخر 24 ساعة.']);
            exit;
        }

        $now = date('Y-m-d H:i:s'); // توقيت اليمن (+3)
        $stmt = $pdo->prepare("INSERT INTO reports (shop_id, part_id, reason, details, ip_address, created_at) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$rShopId, $rPartId, $rReason, $rDetails, $userIp, $now]);
        logEvent($pdo, 'report_submitted', "ShopID: $rShopId | PartID: $rPartId | Reason: $rReason" . ($rDetails ? " | Details: " . substr($rDetails, 0, 120) : ""));
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'يرجى تحديد سبب المشكلة أو كتابة التفاصيل.']);
    }
    exit;
}

$partId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$today  = date('Y-m-d');

// 2. التحقق من وجود القطعة وأنها متوفرة ومحلها نشط وساري الاشتراك + جلب بياناتها لمعاينة واتساب (OG)
$checkStmt = $pdo->prepare("
    SELECT p.*, s.name AS shop_name FROM parts p
    INNER JOIN shops s ON p.shop_id = s.id
    WHERE p.id = ? AND p.available = 1 AND s.active = 1
      AND (s.sub_end IS NULL OR s.sub_end = '' OR s.sub_end >= ?)
");
$checkStmt->execute([$partId, $today]);
$currentPart = $checkStmt->fetch();
if (!$currentPart) {
    header('Location: index.php');
    exit;
}

// تجهيز وسوم معاينة واتساب (Open Graph)
$scheme   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$baseUrl  = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? '') . rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
$partImg  = $currentPart['image'] ?: 'https://images.unsplash.com/photo-1486262715619-67b85e0b08d3?auto=format&fit=crop&w=600&q=80';
$ogImage  = (strpos($partImg, 'http') === 0) ? $partImg : $baseUrl . '/' . ltrim($partImg, '/');
$ogPrice  = $currentPart['contact_for_price'] ? 'السعر عند التواصل' : $currentPart['price'];
$ogTitle  = $currentPart['name'] . ' - ' . $ogPrice;
$ogDesc   = $currentPart['brand'] . ' ' . $currentPart['model'] . ' | متوفرة لدى: ' . $currentPart['shop_name'];
$ogUrl    = $baseUrl . '/part.php?id=' . $partId;

// 3. جلب المحلات النشطة والساري اشتراكها
$shopsStmt = $pdo->prepare("
    SELECT * FROM shops
    WHERE active = 1 AND (sub_end IS NULL OR sub_end = '' OR sub_end >= ?)
    ORDER BY id DESC
");
$shopsStmt->execute([$today]);
$dbShops = [];
foreach ($shopsStmt->fetchAll() as $s) {
    $dbShops[] = [
        'id'             => (int)$s['id'],
        'name'           => $s['name'],
        'logo'           => $s['logo'] ?? '',
        'address'        => $s['address'],
        'phone'          => $s['phone'],
        'whatsapp'       => $s['whatsapp'],
        'extraPhones'    => json_decode($s['extra_phones'] ?? '[]', true) ?: [],
        'extraWhatsapps' => json_decode($s['extra_whatsapps'] ?? '[]', true) ?: [],
        'lat'            => (float)$s['lat'],
        'lng'            => (float)$s['lng'],
        'openHour'       => (int)$s['open_hour'],
        'closeHour'      => (int)$s['close_hour'],
        'hoursText'      => $s['hours_text'],
        'hasDelivery'    => (bool)$s['has_delivery'],
        'conditionTag'   => $s['condition_tag'],
        'brands'         => json_decode($s['brands'] ?? '[]', true) ?: []
    ];
}

// 4. جلب القطع المتوفرة التابعة لمحلات نشطة وساري اشتراكها
$partsStmt = $pdo->prepare("
    SELECT p.* FROM parts p
    INNER JOIN shops s ON p.shop_id = s.id
    WHERE p.available = 1 AND s.active = 1 AND (s.sub_end IS NULL OR s.sub_end = '' OR s.sub_end >= ?)
    ORDER BY p.id DESC
");
$partsStmt->execute([$today]);
$dbParts = [];
foreach ($partsStmt->fetchAll() as $p) {
    $dbParts[] = [
        'id'              => (int)$p['id'],
        'shopId'          => (int)$p['shop_id'],
        'name'            => $p['name'],
        'partNumber'      => $p['part_number'] ?? '',
        'brand'           => $p['brand'],
        'model'           => $p['model'],
        'category'        => $p['category'],
        'condition'       => $p['condition'],
        'price'           => $p['price'],
        'priceNum'        => $p['contact_for_price'] ? 999999999 : (float)$p['price_num'],
        'contactForPrice' => (bool)$p['contact_for_price'],
        'updated'         => date('Y-m-d', strtotime($p['updated_at'])),
        'image'           => $p['image'] ?: 'https://images.unsplash.com/photo-1486262715619-67b85e0b08d3?auto=format&fit=crop&w=600&q=80',
        'description'     => $p['description'] ?? ''
    ];
}

include 'includes/header.php';
?>

<main class="part-page" data-part-id="<?php echo $partId; ?>">
    <div class="container">
        <a href="index.php" id="partBackLink" class="back-link">
            <i class="fa-solid fa-arrow-right"></i> رجوع
        </a>

        <div class="part-details-layout" id="partDetailsContainer">
            <!-- صورة القطعة -->
            <div class="part-image-box">
                <img id="partImage" src="" alt="صورة القطعة">
                <span class="condition-badge" id="partCondition">جديد</span>
                <button type="button" class="fav-float-btn" id="partSaveBtn" title="حفظ في المفضلة">
                    <i class="fa-regular fa-heart"></i>
                </button>
            </div>

            <!-- تفاصيل القطعة -->
            <div class="part-info-box">
                <div class="part-meta-top">
                    <span class="part-car-tag" id="partCarInfo">تويوتا - كامري</span>
                    <span class="part-cat-tag" id="partCategory">كهربائيات</span>
                </div>

                <div class="part-title-row">
                    <h1 id="partName">جاري التحميل...</h1>
                    <button type="button" class="btn-share" id="sharePartBtn" title="مشاركة القطعة">
                        <i class="fa-solid fa-share-nodes"></i> مشاركة
                    </button>
                </div>

                <!-- رقم القطعة مع زر النسخ السريع -->
                <div class="part-number-row">
                    <p class="part-number" id="partNumber">رقم القطعة: <span>---</span></p>
                    <button type="button" class="btn-copy-num" id="copyPartNumBtn" title="نسخ رقم القطعة">
                        <i class="fa-regular fa-copy"></i> نسخ الرقم
                    </button>
                </div>

                <div class="part-price-box">
                    <span class="price-label">السعر:</span>
                    <strong class="price-value" id="partPrice">---</strong>
                    <span class="last-updated" id="partUpdated">
                        <i class="fa-regular fa-clock"></i> آخر تحديث: اليوم
                    </span>
                </div>

                <p class="part-description" id="partDescription"></p>

                <!-- بطاقة المحل المالك للقطعة -->
                <div class="part-shop-card">
                    <div class="part-shop-header">
                        <div>
                            <div class="shop-name-row" style="margin-bottom: 4px;">
                                <h3 id="partShopName">اسم المحل</h3>
                                <span class="status-badge" id="partShopStatus"></span>
                                <span class="delivery-badge" id="partShopDelivery" style="display: none;">
                                    <i class="fa-solid fa-truck-fast"></i> يتوفر توصيل
                                </span>
                            </div>
                            <p id="partShopAddress"><i class="fa-solid fa-location-dot"></i> العنوان</p>
                            <p id="partShopHours" class="shop-hours-sm"><i class="fa-regular fa-clock"></i> <span></span></p>
                        </div>
                        <a href="#" id="visitShopBtn" class="btn-outline-sm">زيارة المحل</a>
                    </div>

                    <div class="part-contact-actions" id="partContactActions">
                        <a href="#" id="partWhatsappBtn" target="_blank" class="btn-whatsapp">
                            <i class="fa-brands fa-whatsapp"></i> اطلبها عبر واتساب
                        </a>
                        <a href="#" id="partCallBtn" class="btn-call">
                            <i class="fa-solid fa-phone"></i> اتصال مباشر
                        </a>
                        <a href="#" id="partMapBtn" target="_blank" class="btn-map">
                            <i class="fa-solid fa-map-location-dot"></i> الاتجاهات
                        </a>
                    </div>
                </div>

                <!-- زر الإبلاغ عن مشكلة (مفتوح مع مربع نص حر) -->
                <div class="report-box">
                    <button type="button" class="btn-report" id="openReportBtn">
                        <i class="fa-solid fa-flag"></i> إبلاغ عن مشكلة
                    </button>
                    <div class="report-options" id="reportOptions" style="display: none;">
                        <p>ما هي المشكلة التي واجهتها؟ (اختر سبباً سريعاً أو اكتب ما تريد أدناه)</p>
                        <div class="report-btns">
                            <button type="button" class="btn-report-choice" data-reason="السعر غير مطابق للواقع">السعر غير مطابق للواقع</button>
                            <button type="button" class="btn-report-choice" data-reason="القطعة غير متوفرة في المحل">القطعة غير متوفرة في المحل</button>
                            <button type="button" class="btn-report-choice" data-reason="معلومات غير دقيقة">معلومات غير دقيقة</button>
                        </div>
                        <textarea id="reportDetails" class="report-textarea" placeholder="اكتب تفاصيل المشكلة أو أي ملاحظة تريد إرسالها بحرية..."></textarea>
                        <button type="button" class="btn-report-submit" id="submitReportBtn">
                            <i class="fa-solid fa-paper-plane"></i> إرسال البلاغ
                        </button>
                    </div>
                    <p class="report-thanks" id="reportThanks" style="display: none;">
                        <i class="fa-solid fa-circle-check"></i> شكراً لك! تم استلام بلاغك لمراجعة مصداقية المحل.
                    </p>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- تمرير بيانات قاعدة البيانات إلى الجافاسكريبت -->
<script>
    window.DB_SHOPS = <?php echo json_encode($dbShops, JSON_UNESCAPED_UNICODE); ?>;
    window.DB_PARTS = <?php echo json_encode($dbParts, JSON_UNESCAPED_UNICODE); ?>;
</script>

<?php include 'includes/footer.php'; ?>


















