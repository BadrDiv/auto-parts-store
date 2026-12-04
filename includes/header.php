<?php
$pageTitle = isset($ogTitle) ? $ogTitle . ' | الوكالة - ALWAKALA' : 'الوكالة | ALWAKALA — دليل محلات قطع غيار السيارات';
$pageDesc  = isset($ogDesc)  ? $ogDesc  : 'منصة الوكالة (ALWAKALA) — أسرع دليل لقطع غيار السيارات، ابحث في جميع المحلات وقارن الأسعار';
$pageImage = isset($ogImage) ? $ogImage : '';
$pageUrl   = isset($ogUrl)   ? $ogUrl   : '';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>

    <!-- وسوم معاينة الروابط في واتساب (Open Graph) -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?php echo htmlspecialchars($pageTitle); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($pageDesc); ?>">
    <?php if ($pageImage): ?>
        <meta property="og:image" content="<?php echo htmlspecialchars($pageImage); ?>">
    <?php endif; ?>
    <?php if ($pageUrl): ?>
        <meta property="og:url" content="<?php echo htmlspecialchars($pageUrl); ?>">
    <?php endif; ?>

    <!-- خط عربي عصري -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <!-- مكتبة الأيقونات -->
    <link rel="stylesheet" href="css/all.min.css">
    <!-- ملف التصميم -->
    <link rel="stylesheet" href="css/style.css?v=<?php echo @filemtime(__DIR__ . '/../css/style.css'); ?>">
    <!-- تطبيق الوضع المحفوظ (فاتح/داكن) فوراً قبل عرض الصفحة -->
    <script>
        if (localStorage.getItem('alwakala_theme') === 'light') {
            document.documentElement.setAttribute('data-theme', 'light');
        }
    </script>
</head>
<body>

<header class="navbar">
    <div class="container nav-content">
        <a href="index.php" class="logo">
            <div class="logo-icon logo-luxury">
                <svg viewBox="0 0 64 64" width="26" height="26" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M32 6L54 15V31C54 45 43 54 32 58C21 54 10 45 10 31V15L32 6Z" stroke="rgba(255,255,255,0.92)" stroke-width="3.2" stroke-linejoin="round"/>
                    <path d="M18 25L25 41L32 27L39 41L46 25" stroke="#ffffff" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M24 18L28 14L32 18L36 14L40 18" stroke="#fcd34d" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <div class="logo-text">
                <div class="logo-title-row">
                    <span>الوكالة</span>
                    <em class="logo-en-tag">ALWAKALA</em>
                </div>
                <small>دليل قطع الغيار المعتمد</small>
            </div>
        </a>

        <!-- زر فتح القائمة الجانبية -->
        <button type="button" class="sidebar-toggle-btn" id="openSidebarBtn" title="القائمة">
            <i class="fa-solid fa-bars"></i>
        </button>
    </div>
</header>

<!-- القائمة الجانبية الاحترافية -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="logo" style="gap:10px;">
            <div class="logo-icon logo-luxury" style="width:38px;height:38px;">
                <svg viewBox="0 0 64 64" width="22" height="22" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M32 6L54 15V31C54 45 43 54 32 58C21 54 10 45 10 31V15L32 6Z" stroke="rgba(255,255,255,0.92)" stroke-width="3.2" stroke-linejoin="round"/>
                    <path d="M18 25L25 41L32 27L39 41L46 25" stroke="#ffffff" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M24 18L28 14L32 18L36 14L40 18" stroke="#fcd34d" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <div style="line-height:1.15;">
                <span style="font-weight:900;font-size:1.1rem;display:block;">الوكالة</span>
                <small style="font-size:0.65rem;letter-spacing:1.4px;color:var(--gold);font-weight:800;">ALWAKALA</small>
            </div>
        </div>
        <button type="button" class="sidebar-close-btn" id="closeSidebarBtn">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    <nav class="sidebar-nav">
        <a href="index.php" class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
            <i class="fa-solid fa-house"></i>
            <span>الرئيسية</span>
        </a>
        <a href="index.php#shops-section" class="sidebar-link">
            <i class="fa-solid fa-store"></i>
            <span>المحلات المعتمدة</span>
        </a>
        <button type="button" class="sidebar-link" id="sidebarSavedBtn">
            <i class="fa-regular fa-heart"></i>
            <span>المحفوظات والمقارنة</span>
            <span class="sidebar-badge" id="savedCountBadge">0</span>
        </button>
        <a href="vendor/login.php" class="sidebar-link">
            <i class="fa-solid fa-store"></i>
            <span>بوابة المحلات</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <button type="button" class="sidebar-link" id="sidebarThemeBtn">
            <i class="fa-solid fa-sun"></i>
            <span>تغيير المظهر</span>
        </button>
    </div>
</aside>

<!-- القائمة الجانبية للمحفوظات (المقارنة) -->
<div class="drawer-overlay" id="savedOverlay"></div>
<aside class="saved-drawer" id="savedDrawer">
    <div class="drawer-header">
        <h3><i class="fa-solid fa-heart" style="color: var(--danger);"></i> القطع المحفوظة</h3>
        <button type="button" class="close-drawer" id="closeSavedBtn">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    <div class="drawer-body" id="savedListContainer">
        <!-- القطع المحفوظة تنعرض هنا -->
    </div>
</aside>

