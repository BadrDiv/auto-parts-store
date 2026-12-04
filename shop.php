<?php
require_once 'includes/db.php';

$shopId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$today  = date('Y-m-d');

// التحقق من وجود المحل وأنه نشط وساري الاشتراك
$checkStmt = $pdo->prepare("
    SELECT id FROM shops
    WHERE id = ? AND active = 1 AND (sub_end IS NULL OR sub_end = '' OR sub_end >= ?)
");
$checkStmt->execute([$shopId, $today]);
if (!$checkStmt->fetch()) {
    header('Location: index.php');
    exit;
}

// 1. جلب المحلات النشطة والساري اشتراكها (للمحل الحالي ولقائمة المحفوظات)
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

// 2. جلب القطع المتوفرة التابعة لمحلات نشطة وساري اشتراكها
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

<main class="shop-page" data-shop-id="<?php echo $shopId; ?>">
    <!-- ترويسة المحل (معلوماته، دوامه، التوصيل، والتواصل) -->
    <section class="shop-banner">
        <div class="container">
            <a href="index.php" class="back-link">
                <i class="fa-solid fa-arrow-right"></i> العودة لجميع المحلات
            </a>

            <div class="shop-banner-card" id="shopHeaderInfo">
                <div class="shop-banner-main">
                    <div class="shop-avatar" id="shopAvatarBox"><i class="fa-solid fa-store"></i></div>
                    <div>
                        <div class="shop-name-row">
                            <h1 id="shopName">جاري التحميل...</h1>
                            <span class="badge-verified"><i class="fa-solid fa-circle-check"></i> محل موثوق</span>
                            <span class="status-badge" id="shopStatusBadge"></span>
                            <span class="delivery-badge" id="shopDeliveryBadge" style="display: none;">
                                <i class="fa-solid fa-truck-fast"></i> يتوفر توصيل
                            </span>
                        </div>
                        <p class="shop-address" id="shopAddress">
                            <i class="fa-solid fa-location-dot"></i> <span></span>
                        </p>
                        <p class="shop-hours" id="shopHoursText">
                            <i class="fa-regular fa-clock"></i> <span></span>
                        </p>
                    </div>
                </div>

                <div class="shop-banner-actions" id="shopBannerActions">
                    <a href="#" id="shopWhatsappBtn" target="_blank" class="btn-whatsapp">
                        <i class="fa-brands fa-whatsapp"></i> واتساب المحل
                    </a>
                    <a href="#" id="shopCallBtn" class="btn-call">
                        <i class="fa-solid fa-phone"></i> اتصال
                    </a>
                    <a href="#" id="shopMapBtn" target="_blank" class="btn-map">
                        <i class="fa-solid fa-map-location-dot"></i> الموقع على الخريطة
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- شريط البحث الخاص بهذا المحل فقط -->
    <section class="shop-search-bar">
        <div class="container">
            <div class="shop-search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="shopSearchInput" placeholder="ابحث داخل هذا المحل فقط (اسم القطعة أو رقمها)...">
                <span class="search-scope-badge" id="searchScopeBadge">نطاق البحث: كل المحل</span>
            </div>
        </div>
    </section>

    <!-- مسار التنقل (Breadcrumb) للرجوع السريع -->
    <section class="container">
        <div class="breadcrumb" id="shopBreadcrumb">
            <button type="button" class="crumb active" data-step="brands">
                <i class="fa-solid fa-car"></i> شركات السيارات
            </button>
        </div>
    </section>

    <!-- 1. قسم شرائح شركات السيارات -->
    <section class="section" id="brandsSection">
        <div class="container">
            <div class="section-header">
                <h2>اختر نوع السيارة</h2>
            </div>
            <div class="brands-grid" id="shopBrandsGrid"></div>
        </div>
    </section>

    <!-- 2. قسم الموديلات -->
    <section class="section" id="modelsSection" style="display: none;">
        <div class="container">
            <div class="section-header">
                <h2 id="modelsTitle">اختر فئة السيارة</h2>
            </div>
            <div class="models-grid" id="shopModelsGrid"></div>
        </div>
    </section>

    <!-- 3. قسم فئات القطع + عرض القطع -->
    <section class="section" id="partsSection" style="display: none;">
        <div class="container">
            <div class="section-header">
                <h2 id="partsTitle">القطع المتوفرة</h2>
                <span class="results-count" id="shopPartsCount">0 قطعة</span>
            </div>

            <!-- شريط الفئات الشامل -->
            <div class="categories-bar" id="categoriesBar">
                <button type="button" class="cat-btn active" data-cat="all">ALL (الكل)</button>
                <?php foreach ($PART_CATEGORIES as $cat): ?>
                    <button type="button" class="cat-btn" data-cat="<?php echo htmlspecialchars($cat); ?>">
                        <?php echo htmlspecialchars($cat); ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <!-- شبكة القطع -->
            <div class="parts-grid" id="shopPartsGrid"></div>
        </div>
    </section>
</main>

<!-- تمرير بيانات قاعدة البيانات إلى الجافاسكريبت -->
<script>
    window.DB_SHOPS = <?php echo json_encode($dbShops, JSON_UNESCAPED_UNICODE); ?>;
    window.DB_PARTS = <?php echo json_encode($dbParts, JSON_UNESCAPED_UNICODE); ?>;
</script>

<?php include 'includes/footer.php'; ?>













