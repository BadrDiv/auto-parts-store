<?php
require_once 'includes/db.php';

$today = date('Y-m-d');

// 1. جلب المحلات النشطة والساري اشتراكها فقط من قاعدة البيانات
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

// 2. جلب القطع المتوفرة التابعة لمحلات نشطة وساري اشتراكها فقط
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

<main>
    <!-- القسم الرئيسي والبحث الشامل -->
    <section class="hero">
        <div class="container">
            <div class="hero-badge">
                <i class="fa-solid fa-crown" style="color: var(--gold);"></i> الوكالة (ALWAKALA) — أسرع دليل لقطع غيار
                السيارات
            </div>
            <h1>قطعة سيارتك في مكان واحد <span>وبدون لف ودوران</span></h1>
            <p class="hero-subtitle">
                ابحث في جميع المحلات مرة واحدة، قارن الأسعار والمسافة، أو ادخل مباشرة لمحلك المفضل.
            </p>

            <!-- صندوق البحث الذكي -->
            <div class="search-card">
                <form id="globalSearchForm">
                    <div class="search-grid">
                        <div class="input-group">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input type="text" id="searchQuery" name="q"
                                placeholder="اسم القطعة أو رقمها (مثال: دينمو، فحمات، شمعات...)">
                        </div>

                        <div class="input-group">
                            <i class="fa-solid fa-car"></i>
                            <select id="brandSelect" name="brand">
                                <option value="">نوع السيارة (الكل)</option>
                                <?php foreach ($CAR_BRANDS as $b): ?>
                                <option value="<?php echo htmlspecialchars($b); ?>"><?php echo htmlspecialchars($b); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="input-group">
                            <i class="fa-solid fa-car-side"></i>
                            <select id="modelSelect" name="model">
                                <option value="">فئة السيارة (الكل)</option>
                            </select>
                        </div>

                        <button type="submit" class="btn-primary">
                            <span>بحث شامل</span>
                            <i class="fa-solid fa-arrow-left"></i>
                        </button>
                    </div>

                    <!-- فلاتر البحث المتقدمة (الحالة + الترتيب + الأقرب) -->
                    <div class="search-sub-filters">
                        <div class="sub-filter-group">
                            <select id="conditionFilter" class="mini-select">
                                <option value="all">الحالة: الكل (جديد وتشليح)</option>
                                <option value="جديد">جديد فقط</option>
                                <option value="تشليح">تشليح فقط</option>
                            </select>

                            <select id="sortFilter" class="mini-select">
                                <option value="default">الترتيب: الافتراضي</option>
                                <option value="cheapest">السعر: الأرخص أولاً</option>
                            </select>
                        </div>

                        <div class="quick-actions">
                            <button type="button" class="btn-filter" id="nearestBtn">
                                <i class="fa-solid fa-location-crosshairs"></i>
                                <span>ترتيب المحلات حسب الأقرب لي</span>
                            </button>
                            <button type="button" class="btn-filter" id="resetFiltersBtn" style="display: none;">
                                <i class="fa-solid fa-rotate-right"></i>
                                <span>مسح البحث</span>
                            </button>
                        </div>
                    </div>
                </form>

                <!-- سجل آخر ما بحثت عنه -->
                <div class="recent-searches" id="recentSearchesBox" style="display: none;">
                    <span class="recent-label"><i class="fa-solid fa-clock-rotate-left"></i> آخر ما بحثت عنه:</span>
                    <div class="recent-tags" id="recentSearchesList"></div>
                </div>
            </div>
        </div>
    </section>

    <!-- قسم نتائج البحث الشامل (يظهر فقط عند البحث) -->
    <section class="section" id="searchResultsSection" style="display: none;">
        <div class="container">
            <div class="section-header">
                <h2>نتائج البحث في جميع المحلات</h2>
                <span class="results-count" id="resultsCount">0 نتيجة</span>
            </div>
            <div class="parts-grid" id="searchResultsGrid">
                <!-- النتائج تنعرض هنا تلقائياً -->
            </div>
        </div>
    </section>

    <!-- قسم المحلات المستضافة -->
    <section class="section" id="shops-section">
        <div class="container">
            <div class="section-header shops-header-bar">
                <div>
                    <h2>المحلات المعتمدة</h2>
                    <p class="section-desc">اضغط على أي محل للدخول إلى عالمه الخاص وتصفح قطعه فقط</p>
                </div>

                <!-- شريط البحث الفوري بأسماء المحلات -->
                <div class="input-group shop-finder-input">
                    <i class="fa-solid fa-store"></i>
                    <input type="text" id="shopNameSearch" placeholder="ابحث باسم المحل أو الشارع...">
                </div>
            </div>

            <!-- شبكة المحلات (تتعبأ تلقائياً مع حالة الدوام وشارة التوصيل) -->
            <div class="shops-grid" id="shopsGrid"></div>
        </div>
    </section>
</main>

<!-- تمرير بيانات قاعدة البيانات إلى الجافاسكريبت -->
<script>
window.DB_SHOPS = <?php echo json_encode($dbShops, JSON_UNESCAPED_UNICODE); ?>;
window.DB_PARTS = <?php echo json_encode($dbParts, JSON_UNESCAPED_UNICODE); ?>;
</script>

<?php include 'includes/footer.php'; ?>