/* =========================================
   البيانات الحقيقية القادمة من قاعدة البيانات (SQLite)
========================================= */
const SHOPS = window.DB_SHOPS || [];
const PARTS = window.DB_PARTS || [];

const BRANDS_INFO = {
    toyota:   { name: "تويوتا",     models: ["كامري", "كورولا", "هايلوكس", "لاندكروزر", "برادو"] },
    lexus:    { name: "لكزس",       models: ["ES 350", "LX 570", "RX 350"] },
    mercedes: { name: "مرسيدس بنز", models: ["C-Class", "E-Class", "S-Class", "CLS 63"] },
    bmw:      { name: "بي إم دبليو", models: ["الفئة الثالثة", "الفئة الخامسة", "X5"] },
    hyundai:  { name: "هيونداي",    models: ["سوناتا", "إلنترا", "توسان", "سنتافي"] },
    kia:      { name: "كيا",        models: ["أوبتيما", "سيراتو", "سبورتاج", "سورينتو"] },
    nissan:   { name: "نيسان",      models: ["باترول", "صني", "التيما"] }
};

// شعارات فيكتور (SVG) مخصصة لكل ماركة سيارة + لونها المميز (تعمل بدون إنترنت وليست صوراً خارجية)
const BRAND_LOGOS = {
    'تويوتا': {
        color: '#ef4444',
        svg: `<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3.2"><ellipse cx="32" cy="32" rx="26" ry="18"/><ellipse cx="32" cy="32" rx="8" ry="17"/><ellipse cx="32" cy="24" rx="18" ry="7"/></svg>`
    },
    'لكزس': {
        color: '#f59e0b',
        svg: `<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="32" cy="32" rx="25" ry="19"/><path d="M26 19L19 39H43"/></svg>`
    },
    'مرسيدس بنز': {
        color: '#e2e8f0',
        svg: `<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linejoin="round"><circle cx="32" cy="32" r="24"/><path d="M32 8V32L12.5 45M32 32L51.5 45"/></svg>`
    },
    'بي إم دبليو': {
        color: '#38bdf8',
        svg: `<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3"><circle cx="32" cy="32" r="24"/><circle cx="32" cy="32" r="15"/><path d="M32 17V47M17 32H47"/><path d="M32 17A15 15 0 0 1 47 32H32Z" fill="currentColor" opacity="0.75"/><path d="M32 47A15 15 0 0 1 17 32H32Z" fill="currentColor" opacity="0.75"/></svg>`
    },
    'أودي': {
        color: '#f1f5f9',
        svg: `<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3.2"><circle cx="15" cy="32" r="9"/><circle cx="26.3" cy="32" r="9"/><circle cx="37.6" cy="32" r="9"/><circle cx="49" cy="32" r="9"/></svg>`
    },
    'هيونداي': {
        color: '#3b82f6',
        svg: `<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="32" cy="32" rx="26" ry="16"/><path d="M24 22L19 42M45 22L40 42M21.5 32.5C27 30 37 33 42.5 31.5"/></svg>`
    },
    'كيا': {
        color: '#f43f5e',
        svg: `<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="M11 40V24L22 33M11 33L22 24M29 24V40M38 40L46 24L53 40M41 35H50"/></svg>`
    },
    'نيسان': {
        color: '#ef4444',
        svg: `<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3.2"><path d="M14 25A20 20 0 0 1 50 25M50 39A20 20 0 0 1 14 39"/><rect x="7" y="26" width="50" height="12" rx="2"/><text x="32" y="34.5" text-anchor="middle" fill="currentColor" stroke="none" font-size="8.5" font-weight="900" font-family="sans-serif">NISSAN</text></svg>`
    },
    'هوندا': {
        color: '#dc2626',
        svg: `<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linejoin="round"><path d="M14 14H50L46 50H18L14 14Z"/><path d="M23 20L21 44M41 20L43 44M22 33C27 35 37 35 42 33"/></svg>`
    },
    'مازدا': {
        color: '#60a5fa',
        svg: `<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linejoin="round"><ellipse cx="32" cy="32" rx="25" ry="20"/><path d="M10 24C19 29 26 36 32 42C38 36 45 29 54 24"/></svg>`
    },
    'فورد': {
        color: '#2563eb',
        svg: `<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3.2"><ellipse cx="32" cy="32" rx="27" ry="15"/><text x="32" y="36.5" text-anchor="middle" fill="currentColor" stroke="none" font-size="14" font-weight="900" font-style="italic" font-family="serif">Ford</text></svg>`
    },
    'شفروليه': {
        color: '#eab308',
        svg: `<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linejoin="round"><path d="M8 26H24V20H40V26H56L52 38H40V44H24V38H12L8 26Z"/></svg>`
    },
    'جيمس (GMC)': {
        color: '#ef4444',
        svg: `<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3"><rect x="6" y="20" width="52" height="24" rx="5"/><text x="32" y="37" text-anchor="middle" fill="currentColor" stroke="none" font-size="16" font-weight="900" font-family="sans-serif">GMC</text></svg>`
    },
    'كاديلاك': {
        color: '#a855f7',
        svg: `<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round"><path d="M16 14H48V34C48 44 32 52 32 52C32 52 16 44 16 34V14Z"/><path d="M16 26H48M16 36H48M27 14V49M37 14V49"/></svg>`
    },
    'إنفينيتي': {
        color: '#94a3b8',
        svg: `<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linejoin="round"><ellipse cx="32" cy="32" rx="25" ry="18"/><path d="M22 48L32 23L42 48"/></svg>`
    },
    'جيب': {
        color: '#22c55e',
        svg: `<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><rect x="8" y="20" width="48" height="24" rx="6"/><circle cx="15" cy="32" r="3.5"/><circle cx="49" cy="32" r="3.5"/><path d="M24 25V39M28 25V39M32 25V39M36 25V39M40 25V39"/></svg>`
    },
    'لاند روفر': {
        color: '#10b981',
        svg: `<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3.2"><ellipse cx="32" cy="32" rx="26" ry="16"/><text x="32" y="30" text-anchor="middle" fill="currentColor" stroke="none" font-size="7.5" font-weight="900" font-family="sans-serif">LAND</text><text x="32" y="39" text-anchor="middle" fill="currentColor" stroke="none" font-size="7.5" font-weight="900" font-family="sans-serif">ROVER</text></svg>`
    },
    'أيسوزو': {
        color: '#f97316',
        svg: `<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3"><rect x="7" y="21" width="50" height="22" rx="4"/><text x="32" y="36" text-anchor="middle" fill="currentColor" stroke="none" font-size="11.5" font-weight="900" font-family="sans-serif">ISUZU</text></svg>`
    },
    'ميتسوبيشي': {
        color: '#ef4444',
        svg: `<svg viewBox="0 0 64 64" fill="currentColor"><polygon points="32,10 40,24 32,38 24,24"/><polygon points="32,38 48,38 56,52 40,52"/><polygon points="32,38 16,38 8,52 24,52"/></svg>`
    },
    'سوبارو': {
        color: '#3b82f6',
        svg: `<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3"><ellipse cx="32" cy="32" rx="26" ry="17"/><path d="M20 26L22 32L20 38L18 32ZM34 21L35.5 25L34 29L32.5 25ZM44 25L45.5 29L44 33L42.5 29ZM35 34L36.5 38L35 42L33.5 38Z" fill="currentColor"/></svg>`
    },
    'سوزوكي': {
        color: '#06b6d4',
        svg: `<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linejoin="round"><path d="M44 14L20 26L44 38L20 50"/><path d="M20 14L44 26M20 38L44 50" opacity="0.45"/></svg>`
    },
    'فولكس فاجن': {
        color: '#38bdf8',
        svg: `<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="32" cy="32" r="24"/><path d="M20 15L32 34L44 15"/><path d="M15 24L26 48L32 37L38 48L49 24"/></svg>`
    },
    'بيجو': {
        color: '#6366f1',
        svg: `<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round"><path d="M16 14H48V34C48 45 32 53 32 53C32 53 16 45 16 34V14Z"/><path d="M26 42L28 28L36 22L38 30L32 34L37 42" stroke-linecap="round"/></svg>`
    },
    'جيلي': {
        color: '#0ea5e9',
        svg: `<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round"><path d="M15 14H49V34C49 45 32 53 32 53C32 53 15 45 15 34V14Z"/><rect x="22" y="21" width="8" height="8" fill="currentColor" opacity="0.75"/><rect x="34" y="21" width="8" height="8"/><rect x="22" y="33" width="8" height="8"/><rect x="34" y="33" width="8" height="8" fill="currentColor" opacity="0.75"/></svg>`
    },
    'شانجان': {
        color: '#14b8a6',
        svg: `<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linejoin="round"><path d="M18 14L32 52L46 14L38 14L32 34L26 14Z"/></svg>`
    },
    'جاك': {
        color: '#f59e0b',
        svg: `<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linejoin="round"><ellipse cx="32" cy="32" rx="25" ry="18"/><polygon points="32,16 36,28 48,28 38,35 42,47 32,40 22,47 26,35 16,28 28,28"/></svg>`
    }
};

function getBrandVisual(brandKey) {
    const name = BRANDS_INFO[brandKey]?.name || brandKey || 'أخرى';
    const brandObj = BRAND_LOGOS[name];
    if (brandObj) {
        return { name, html: brandObj.svg, color: brandObj.color };
    }
    return { name, html: `<i class="fa-solid fa-gears"></i>`, color: '#94a3b8' };
}

const DEFAULT_IMG = "https://images.unsplash.com/photo-1486262715619-67b85e0b08d3?auto=format&fit=crop&w=600&q=80";

/* =========================================
   دوال مساعدة عامة + الإشعارات الفورية (Toast)
========================================= */
function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function showToast(message, icon = 'fa-circle-check') {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = 'toast';
    toast.innerHTML = `<i class="fa-solid ${icon}"></i><span>${escapeHtml(message)}</span>`;
    container.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(40px)';
        toast.style.transition = 'all 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// تتبع أحداث النظام وكشف الضغط المتكرر (الأمان)
const _clickTracker = {};
function trackClientEvent(eventType, eventDetail = '') {
    try {
        const now = Date.now();
        const key = eventType + ':' + eventDetail;
        if (!_clickTracker[key]) _clickTracker[key] = [];
        _clickTracker[key] = _clickTracker[key].filter(t => now - t < 6000);
        _clickTracker[key].push(now);

        if (_clickTracker[key].length > 5) {
            showToast('تم رصد نقرات متكررة سريعة، يرجى الانتظار قليلاً', 'fa-shield-halved');
            const spamFd = new FormData();
            spamFd.append('event_type', 'button_spam');
            spamFd.append('event_detail', `${eventType} | ${eventDetail} (${_clickTracker[key].length} clicks/6s)`);
            navigator.sendBeacon('log_event.php', spamFd);
            return false;
        }

        const fd = new FormData();
        fd.append('event_type', eventType);
        fd.append('event_detail', eventDetail);
        if (navigator.sendBeacon) {
            navigator.sendBeacon('log_event.php', fd);
        } else {
            fetch('log_event.php', { method: 'POST', body: fd, keepalive: true }).catch(() => {});
        }
    } catch {
        // تجاهل أخطاء التتبع بصمت
    }
    return true;
}

function getShopById(id) {
    return SHOPS.find(s => s.id === Number(id)) || SHOPS[0] || null;
}

// حساب حالة المحل بدقة الدقائق حسب أوقات الدوام المحفوظة (يدعم 24 ساعة)
function parseArabicTimeToMinutes(timeStr) {
    const m = timeStr.match(/(\d{1,2}):(\d{2})\s*(صباحاً|مساءً)?/);
    if (!m) return null;
    let h = parseInt(m[1], 10);
    const min = parseInt(m[2], 10);
    const period = m[3] || '';
    if (period === 'مساءً' && h < 12) h += 12;
    if (period === 'صباحاً' && h === 12) h = 0;
    return h * 60 + min;
}

function isShopOpen(shop) {
    if (shop.hoursText === 'مفتوح 24 ساعة' || (shop.openHour === 0 && shop.closeHour === 24)) {
        return true;
    }
    const now = new Date();
    const nowMins = now.getHours() * 60 + now.getMinutes();

    let openMins = shop.openHour * 60;
    let closeMins = shop.closeHour * 60;

    if (shop.hoursText && shop.hoursText.includes('-')) {
        const parts = shop.hoursText.split('-');
        const p1 = parseArabicTimeToMinutes(parts[0]);
        const p2 = parseArabicTimeToMinutes(parts[1]);
        if (p1 !== null && p2 !== null) {
            openMins = p1;
            closeMins = p2;
        }
    }

    if (closeMins < openMins) {
        return nowMins >= openMins || nowMins < closeMins;
    }
    return nowMins >= openMins && nowMins < closeMins;
}

function getStatusBadgeHTML(shop) {
    return isShopOpen(shop)
        ? `<span class="status-badge status-open">مفتوح الآن</span>`
        : `<span class="status-badge status-closed">مغلق الآن</span>`;
}

function calcDistanceKm(lat1, lon1, lat2, lon2) {
    const R = 6371;
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a =
        Math.sin(dLat / 2) * Math.sin(dLat / 2) +
        Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
        Math.sin(dLon / 2) * Math.sin(dLon / 2);
    return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}

// بناء عنصر الاتصال المدمج: كلمة "اتصال" وبجانبها أيقونة تلفون أرضي وأيقونة جوال
function createCallGroupElement(shop, logContext = '') {
    const phones = [shop.phone, ...(shop.extraPhones || [])].filter(p => p && String(p).trim() !== '');
    if (phones.length === 0) return null;

    const group = document.createElement('div');
    group.className = 'call-group';

    const label = document.createElement('span');
    label.className = 'call-group-label';
    label.innerHTML = `<i class="fa-solid fa-phone-volume"></i> اتصال`;
    group.appendChild(label);

    const iconsWrap = document.createElement('div');
    iconsWrap.className = 'call-icons-wrap';

    phones.forEach((phoneNum, idx) => {
        const a = document.createElement('a');
        a.href = `tel:${phoneNum}`;
        a.className = 'call-icon-btn';
        if (idx === 0) {
            a.title = `تلفون أرضي / أساسي: ${phoneNum}`;
            a.innerHTML = phones.length > 1
                ? `<i class="fa-solid fa-tty"></i>`
                : `<i class="fa-solid fa-mobile-screen-button"></i>`;
        } else {
            a.title = `جوال ${idx === 1 ? '' : idx}: ${phoneNum}`;
            a.innerHTML = `<i class="fa-solid fa-mobile-screen-button"></i>`;
        }
        a.addEventListener('click', () => {
            trackClientEvent('call_click', `${logContext || shop.name} -> ${phoneNum}`);
        });
        iconsWrap.appendChild(a);
    });

    group.appendChild(iconsWrap);
    return group;
}

/* =========================================
   القائمة الجانبية الاحترافية + المظهر (Sidebar & Theme)
========================================= */
const openSidebarBtn = document.getElementById('openSidebarBtn');
const closeSidebarBtn = document.getElementById('closeSidebarBtn');
const sidebar = document.getElementById('sidebar');
const sidebarOverlay = document.getElementById('sidebarOverlay');
const sidebarThemeBtn = document.getElementById('sidebarThemeBtn');
const sidebarSavedBtn = document.getElementById('sidebarSavedBtn');

function toggleSidebar(open) {
    if (!sidebar || !sidebarOverlay) return;
    sidebar.classList.toggle('open', open);
    sidebarOverlay.classList.toggle('open', open);
}

if (openSidebarBtn) openSidebarBtn.addEventListener('click', () => toggleSidebar(true));
if (closeSidebarBtn) closeSidebarBtn.addEventListener('click', () => toggleSidebar(false));
if (sidebarOverlay) sidebarOverlay.addEventListener('click', () => toggleSidebar(false));

if (sidebar) {
    sidebar.querySelectorAll('a.sidebar-link').forEach(link => {
        link.addEventListener('click', () => toggleSidebar(false));
    });
}

function updateThemeButtonUI() {
    if (!sidebarThemeBtn) return;
    const isLight = document.documentElement.getAttribute('data-theme') === 'light';
    sidebarThemeBtn.innerHTML = isLight
        ? '<i class="fa-solid fa-moon"></i><span>الوضع الداكن</span>'
        : '<i class="fa-solid fa-sun"></i><span>الوضع الفاتح</span>';
}

if (sidebarThemeBtn) {
    updateThemeButtonUI();
    sidebarThemeBtn.addEventListener('click', () => {
        const isLight = document.documentElement.getAttribute('data-theme') === 'light';
        if (isLight) {
            document.documentElement.removeAttribute('data-theme');
            localStorage.setItem('alwakala_theme', 'dark');
            showToast('تم تفعيل الوضع الداكن', 'fa-moon');
        } else {
            document.documentElement.setAttribute('data-theme', 'light');
            localStorage.setItem('alwakala_theme', 'light');
            showToast('تم تفعيل الوضع الفاتح', 'fa-sun');
        }
        updateThemeButtonUI();
    });
}

/* =========================================
   نظام المحفوظات والمقارنة (بدون تسجيل دخول)
========================================= */
function getSavedIds() {
    try {
        return JSON.parse(localStorage.getItem('alwakala_saved_parts') || '[]');
    } catch {
        return [];
    }
}

function saveIds(ids) {
    localStorage.setItem('alwakala_saved_parts', JSON.stringify(ids));
    updateSavedUI();
}

window.toggleSavePart = function (partId, btnElement = null) {
    const id = Number(partId);
    let ids = getSavedIds();
    const exists = ids.includes(id);

    if (exists) {
        ids = ids.filter(item => item !== id);
        showToast('تمت إزالة القطعة من المحفوظات', 'fa-heart-crack');
    } else {
        ids.push(id);
        showToast('تم حفظ القطعة للمقارنة', 'fa-heart');
    }

    saveIds(ids);

    document.querySelectorAll(`[data-save-id="${id}"]`).forEach(btn => {
        btn.classList.toggle('saved', !exists);
        btn.innerHTML = !exists
            ? '<i class="fa-solid fa-heart"></i>'
            : '<i class="fa-regular fa-heart"></i>';
    });

    if (btnElement && !btnElement.dataset.saveId) {
        btnElement.classList.toggle('saved', !exists);
        btnElement.innerHTML = !exists
            ? '<i class="fa-solid fa-heart"></i>'
            : '<i class="fa-regular fa-heart"></i>';
    }
};

function updateSavedUI() {
    const ids = getSavedIds();
    const badge = document.getElementById('savedCountBadge');
    const container = document.getElementById('savedListContainer');

    if (badge) {
        badge.textContent = ids.length;
        badge.style.display = ids.length > 0 ? 'flex' : 'none';
    }

    if (container) {
        const savedParts = PARTS.filter(p => ids.includes(p.id));
        if (savedParts.length === 0) {
            container.innerHTML = `<p style="color: var(--text-muted); text-align: center; padding: 40px 10px;">لا توجد قطع محفوظة بعد.<br>اضغط على أيقونة القلب لحفظ القطع ومقارنتها.</p>`;
            return;
        }

        container.innerHTML = savedParts.map(p => {
            const shop = getShopById(p.shopId);
            return `
                <div class="saved-item">
                    <img src="${escapeHtml(p.image)}" alt="${escapeHtml(p.name)}" onerror="this.src='${DEFAULT_IMG}'">
                    <div class="saved-item-info">
                        <h4><a href="part.php?id=${p.id}" style="color: inherit; text-decoration: none;">${escapeHtml(p.name)}</a></h4>
                        <small>${p.contactForPrice ? 'السعر عند التواصل' : escapeHtml(p.price)}</small>
                        <span style="font-size: 0.78rem; color: var(--text-muted);">${shop ? escapeHtml(shop.name) : ''}</span>
                    </div>
                    <button type="button" class="btn-remove-saved" onclick="toggleSavePart(${p.id})" title="إزالة">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                </div>
            `;
        }).join('');
    }
}

const closeSavedBtn = document.getElementById('closeSavedBtn');
const savedDrawer = document.getElementById('savedDrawer');
const savedOverlay = document.getElementById('savedOverlay');

function toggleSavedDrawer(open) {
    if (!savedDrawer || !savedOverlay) return;
    savedDrawer.classList.toggle('open', open);
    savedOverlay.classList.toggle('open', open);
}

if (sidebarSavedBtn) {
    sidebarSavedBtn.addEventListener('click', () => {
        toggleSidebar(false);
        toggleSavedDrawer(true);
    });
}
if (closeSavedBtn) closeSavedBtn.addEventListener('click', () => toggleSavedDrawer(false));
if (savedOverlay) savedOverlay.addEventListener('click', () => toggleSavedDrawer(false));

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        toggleSidebar(false);
        toggleSavedDrawer(false);
    }
});

updateSavedUI();

/* =========================================
   بناء بطاقة القطعة (مع زر المفضلة)
========================================= */
function createPartCardHTML(part, showShopName = true) {
    const shop = getShopById(part.shopId);
    const brandName = BRANDS_INFO[part.brand]?.name || part.brand;
    const isSaved = getSavedIds().includes(part.id);
    const priceHTML = part.contactForPrice
        ? `<span class="part-price contact-price"><i class="fa-brands fa-whatsapp"></i> السعر عند التواصل</span>`
        : `<span class="part-price">${escapeHtml(part.price)}</span>`;

    return `
        <div class="part-card">
            <div class="part-card-img">
                <img src="${escapeHtml(part.image)}" alt="${escapeHtml(part.name)}" onerror="this.src='${DEFAULT_IMG}'">
                <span class="condition-badge">${escapeHtml(part.condition)}</span>
                <button type="button" class="fav-float-btn ${isSaved ? 'saved' : ''}" data-save-id="${part.id}" onclick="toggleSavePart(${part.id}, this)" title="حفظ للمقارنة">
                    <i class="fa-${isSaved ? 'solid' : 'regular'} fa-heart"></i>
                </button>
            </div>
            <div class="part-card-body">
                <span class="part-card-car">${escapeHtml(brandName)} • ${escapeHtml(part.model)} • ${escapeHtml(part.category)}</span>
                <h3 class="part-card-title">${escapeHtml(part.name)}</h3>
                ${showShopName && shop ? `<div class="part-card-shop"><i class="fa-solid fa-store"></i> ${escapeHtml(shop.name)}</div>` : ''}
                <div class="part-card-footer">
                    ${priceHTML}
                    <a href="part.php?id=${part.id}" class="btn-details">التفاصيل</a>
                </div>
            </div>
        </div>
    `;
}

/* =========================================
   1. منطق الصفحة الرئيسية (index.php)
========================================= */
const shopsGrid = document.getElementById('shopsGrid');
const globalSearchForm = document.getElementById('globalSearchForm');
const brandSelect = document.getElementById('brandSelect');
const modelSelect = document.getElementById('modelSelect');

function renderShopsList() {
    if (!shopsGrid) return;

    if (SHOPS.length === 0) {
        shopsGrid.innerHTML = `<p style="color: var(--text-muted); grid-column: 1/-1; text-align: center; padding: 40px;">لا توجد محلات معتمدة مضافة حالياً.</p>`;
        return;
    }

    shopsGrid.innerHTML = SHOPS.map(shop => {
        const activeBrands = Array.from(new Set(PARTS.filter(p => p.shopId === shop.id).map(p => p.brand)));
        const displayBrands = activeBrands.length > 0 ? activeBrands : (shop.brands || []);
        const brandTags = displayBrands.slice(0, 5).map(b => `<span class="tag">${escapeHtml(BRANDS_INFO[b]?.name || b)}</span>`).join('');
        const deliveryHTML = shop.hasDelivery
            ? `<span class="delivery-badge"><i class="fa-solid fa-truck-fast"></i> يتوفر توصيل</span>`
            : '';
        const logoHTML = shop.logo
            ? `<img src="${escapeHtml(shop.logo)}" alt="${escapeHtml(shop.name)}" style="width:100%; height:100%; object-fit:cover; border-radius:inherit;" onerror="this.outerHTML='<i class=\\'fa-solid fa-store\\'></i>'">`
            : `<i class="fa-solid fa-store"></i>`;

        return `
            <a href="shop.php?id=${shop.id}" class="shop-card" data-lat="${shop.lat}" data-lng="${shop.lng}">
                <div class="shop-header">
                    <div class="shop-icon" style="overflow:hidden;">${logoHTML}</div>
                    <div class="shop-title">
                        <h3>${escapeHtml(shop.name)}</h3>
                        <div class="shop-badges-row">
                            <span class="badge-verified"><i class="fa-solid fa-circle-check"></i> موثوق</span>
                            ${getStatusBadgeHTML(shop)}
                            ${deliveryHTML}
                        </div>
                    </div>
                </div>
                <div class="shop-info">
                    <span><i class="fa-solid fa-location-dot"></i> ${escapeHtml(shop.address)}</span>
                    <span><i class="fa-regular fa-clock"></i> ${escapeHtml(shop.hoursText)}</span>
                    <span class="distance-tag" style="display:none;"><i class="fa-solid fa-route"></i> <strong class="dist-val"></strong></span>
                </div>
                <div class="shop-tags">
                    ${brandTags}
                    ${shop.conditionTag ? `<span class="tag tag-condition">${escapeHtml(shop.conditionTag)}</span>` : ''}
                </div>
                <div class="shop-footer">
                    <span>ادخل إلى عالم المحل</span>
                    <i class="fa-solid fa-arrow-left"></i>
                </div>
            </a>
        `;
    }).join('');
}

renderShopsList();

// سجل آخر ما بحثت عنه
function getRecentSearches() {
    try {
        return JSON.parse(localStorage.getItem('alwakala_recent_searches') || '[]');
    } catch {
        return [];
    }
}

function addRecentSearch(term) {
    if (!term) return;
    let list = getRecentSearches().filter(t => t !== term);
    list.unshift(term);
    list = list.slice(0, 4);
    localStorage.setItem('alwakala_recent_searches', JSON.stringify(list));
    renderRecentSearches();
}

function renderRecentSearches() {
    const box = document.getElementById('recentSearchesBox');
    const listEl = document.getElementById('recentSearchesList');
    if (!box || !listEl) return;

    const list = getRecentSearches();
    if (list.length === 0) {
        box.style.display = 'none';
        return;
    }

    box.style.display = 'flex';
    listEl.innerHTML = '';
    list.forEach(term => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'recent-tag';
        btn.textContent = term;
        btn.addEventListener('click', () => quickSearchTerm(term));
        listEl.appendChild(btn);
    });
}

window.quickSearchTerm = function (term) {
    const input = document.getElementById('searchQuery');
    if (input && globalSearchForm) {
        input.value = term;
        globalSearchForm.dispatchEvent(new Event('submit'));
    }
};

renderRecentSearches();

// تعبئة الموديلات ديناميكياً من القطع المتوفرة للشركة المختارة
if (brandSelect && modelSelect) {
    brandSelect.addEventListener('change', function () {
        const selected = this.value;
        modelSelect.innerHTML = '<option value="">فئة السيارة (الكل)</option>';
        if (!selected) return;

        const availableModels = Array.from(new Set(
            PARTS.filter(p => p.brand === selected || (BRANDS_INFO[p.brand]?.name === selected))
                 .map(p => p.model)
                 .filter(Boolean)
        ));

        availableModels.forEach(model => {
            const opt = document.createElement('option');
            opt.value = model;
            opt.textContent = model;
            modelSelect.appendChild(opt);
        });
    });
}

if (globalSearchForm) {
    const searchResultsSection = document.getElementById('searchResultsSection');
    const searchResultsGrid = document.getElementById('searchResultsGrid');
    const resultsCount = document.getElementById('resultsCount');
    const resetFiltersBtn = document.getElementById('resetFiltersBtn');
    const conditionFilter = document.getElementById('conditionFilter');
    const sortFilter = document.getElementById('sortFilter');

    function executeGlobalSearch() {
        const qRaw = document.getElementById('searchQuery').value.trim();
        const q = qRaw.toLowerCase();
        const brand = brandSelect.value;
        const model = modelSelect.value;
        const cond = conditionFilter ? conditionFilter.value : 'all';
        const sort = sortFilter ? sortFilter.value : 'default';

        if (qRaw) addRecentSearch(qRaw);
        trackClientEvent('search_query', `q=${qRaw} | brand=${brand} | model=${model}`);

        let filtered = PARTS.filter(p => {
            const matchText = !q || p.name.toLowerCase().includes(q) || (p.partNumber || '').toLowerCase().includes(q);
            const matchBrand = !brand || p.brand === brand || (BRANDS_INFO[p.brand]?.name === brand);
            const matchModel = !model || p.model.toLowerCase().includes(model.toLowerCase());
            const matchCond = cond === 'all' || p.condition.includes(cond);
            return matchText && matchBrand && matchModel && matchCond;
        });

        if (sort === 'cheapest') {
            filtered.sort((a, b) => a.priceNum - b.priceNum);
        }

        searchResultsSection.style.display = 'block';
        resetFiltersBtn.style.display = 'inline-flex';
        resultsCount.textContent = `${filtered.length} نتيجة`;

        if (filtered.length === 0) {
            searchResultsGrid.innerHTML = `<p style="color: var(--text-muted); grid-column: 1/-1; text-align: center; padding: 30px;">لا توجد قطع مطابقة لبحثك حالياً.</p>`;
        } else {
            searchResultsGrid.innerHTML = filtered.map(p => createPartCardHTML(p, true)).join('');
        }
    }

    globalSearchForm.addEventListener('submit', function (e) {
        e.preventDefault();
        executeGlobalSearch();
        searchResultsSection.scrollIntoView({ behavior: 'smooth' });
    });

    if (conditionFilter) {
        conditionFilter.addEventListener('change', () => {
            if (searchResultsSection.style.display === 'block') executeGlobalSearch();
        });
    }

    if (sortFilter) {
        sortFilter.addEventListener('change', () => {
            if (searchResultsSection.style.display === 'block') executeGlobalSearch();
        });
    }

    if (resetFiltersBtn) {
        resetFiltersBtn.addEventListener('click', () => {
            globalSearchForm.reset();
            modelSelect.innerHTML = '<option value="">فئة السيارة (الكل)</option>';
            searchResultsSection.style.display = 'none';
            resetFiltersBtn.style.display = 'none';
        });
    }

    // البحث الفوري في أسماء المحلات أو الشارع
    const shopNameSearch = document.getElementById('shopNameSearch');
    if (shopNameSearch && shopsGrid) {
        shopNameSearch.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            shopsGrid.querySelectorAll('.shop-card').forEach(card => {
                card.style.display = card.textContent.toLowerCase().includes(q) ? 'flex' : 'none';
            });
        });
    }

    // زر ترتيب المحلات حسب الأقرب
    const nearestBtn = document.getElementById('nearestBtn');
    if (nearestBtn && shopsGrid) {
        nearestBtn.addEventListener('click', () => {
            if (!navigator.geolocation) {
                showToast('متصفحك لا يدعم تحديد الموقع الجغرافي', 'fa-triangle-exclamation');
                return;
            }
            nearestBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> جاري تحديد موقعك...';

            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    const userLat = pos.coords.latitude;
                    const userLng = pos.coords.longitude;
                    const cards = Array.from(shopsGrid.querySelectorAll('.shop-card'));

                    cards.forEach(card => {
                        const lat = parseFloat(card.dataset.lat);
                        const lng = parseFloat(card.dataset.lng);
                        const dist = calcDistanceKm(userLat, userLng, lat, lng);
                        card.dataset.distance = dist;

                        const distTag = card.querySelector('.distance-tag');
                        const distVal = card.querySelector('.dist-val');
                        if (distTag && distVal) {
                            distTag.style.display = 'inline-block';
                            distVal.textContent = `يبعد عنك ${dist.toFixed(1)} كم`;
                        }
                    });

                    cards.sort((a, b) => parseFloat(a.dataset.distance) - parseFloat(b.dataset.distance));
                    cards.forEach(card => shopsGrid.appendChild(card));

                    nearestBtn.classList.add('active');
                    nearestBtn.innerHTML = '<i class="fa-solid fa-check"></i> تم الترتيب حسب الأقرب لك';
                    showToast('تم ترتيب المحلات من الأقرب إليك', 'fa-location-dot');
                },
                () => {
                    showToast('يرجى السماح بالوصول للموقع (GPS)', 'fa-triangle-exclamation');
                    nearestBtn.innerHTML = '<i class="fa-solid fa-location-crosshairs"></i> ترتيب المحلات حسب الأقرب لي';
                }
            );
        });
    }
}

/* =========================================
   2. منطق صفحة عالم المحل (shop.php)
========================================= */
const shopPage = document.querySelector('.shop-page');

if (shopPage) {
    const shopId = Number(shopPage.dataset.shopId);
    const shop = getShopById(shopId);

    if (shop) {
        const shopParts = PARTS.filter(p => p.shopId === shopId);

        // عرض شعار المحل إن وجد
        const avatarBox = document.getElementById('shopAvatarBox');
        if (avatarBox && shop.logo) {
            avatarBox.style.overflow = 'hidden';
            avatarBox.innerHTML = `<img src="${escapeHtml(shop.logo)}" alt="${escapeHtml(shop.name)}" style="width:100%; height:100%; object-fit:cover; border-radius:inherit;" onerror="this.outerHTML='<i class=\\'fa-solid fa-store\\'></i>'">`;
        }

        document.getElementById('shopName').textContent = shop.name;
        document.querySelector('#shopAddress span').textContent = shop.address;
        document.querySelector('#shopHoursText span').textContent = shop.hoursText;

        const statusBadge = document.getElementById('shopStatusBadge');
        if (statusBadge) {
            statusBadge.className = isShopOpen(shop) ? 'status-badge status-open' : 'status-badge status-closed';
            statusBadge.textContent = isShopOpen(shop) ? 'مفتوح الآن' : 'مغلق الآن';
        }

        const deliveryBadge = document.getElementById('shopDeliveryBadge');
        if (deliveryBadge && shop.hasDelivery) {
            deliveryBadge.style.display = 'inline-flex';
        }

        const waBaseText = encodeURIComponent('السلام عليكم، أتواصل معكم عبر منصة الوكالة (ALWAKALA)');
        const waBtn = document.getElementById('shopWhatsappBtn');
        if (waBtn) {
            if (shop.whatsapp) {
                waBtn.href = `https://wa.me/${shop.whatsapp}?text=${waBaseText}`;
                waBtn.addEventListener('click', () => trackClientEvent('whatsapp_click', `shop:${shop.name} (${shop.whatsapp})`));
            } else {
                waBtn.style.display = 'none';
            }
        }

        document.getElementById('shopMapBtn').href = `https://www.google.com/maps?q=${shop.lat},${shop.lng}`;

        // أزرار التواصل (واتساب + اتصال مدمج بأيقونة أرضي وجوال)
        const actionsBox = document.getElementById('shopBannerActions');
        const oldCallBtn = document.getElementById('shopCallBtn');
        if (actionsBox) {
            (shop.extraWhatsapps || []).forEach((w, idx) => {
                const a = document.createElement('a');
                a.href = `https://wa.me/${w}?text=${waBaseText}`;
                a.target = '_blank';
                a.className = 'btn-whatsapp';
                a.innerHTML = `<i class="fa-brands fa-whatsapp"></i> واتساب ${idx + 2}`;
                a.addEventListener('click', () => trackClientEvent('whatsapp_click', `shop:${shop.name} (${w})`));
                actionsBox.insertBefore(a, oldCallBtn || actionsBox.lastElementChild);
            });

            const callGroup = createCallGroupElement(shop, `shop:${shop.name}`);
            if (oldCallBtn) {
                if (callGroup) {
                    oldCallBtn.replaceWith(callGroup);
                } else {
                    oldCallBtn.remove();
                }
            } else if (callGroup) {
                actionsBox.appendChild(callGroup);
            }
        }

        let currentBrand = null;
        let currentModel = null;
        let currentCategory = 'all';

        const brandsSection = document.getElementById('brandsSection');
        const modelsSection = document.getElementById('modelsSection');
        const partsSection = document.getElementById('partsSection');
        const shopBrandsGrid = document.getElementById('shopBrandsGrid');
        const shopModelsGrid = document.getElementById('shopModelsGrid');
        const shopPartsGrid = document.getElementById('shopPartsGrid');
        const shopSearchInput = document.getElementById('shopSearchInput');
        const searchScopeBadge = document.getElementById('searchScopeBadge');
        const breadcrumb = document.getElementById('shopBreadcrumb');
        const categoriesBar = document.getElementById('categoriesBar');

        function updateBreadcrumb() {
            let html = `<button type="button" class="crumb ${!currentBrand ? 'active' : ''}" onclick="resetToBrands()"><i class="fa-solid fa-car"></i> شركات السيارات</button>`;
            if (currentBrand) {
                const bName = BRANDS_INFO[currentBrand]?.name || currentBrand;
                html += `<button type="button" class="crumb ${!currentModel ? 'active' : ''}" onclick="selectBrand('${escapeHtml(currentBrand).replace(/'/g, "\\'")}')">${escapeHtml(bName)}</button>`;
            }
            if (currentModel) {
                html += `<button type="button" class="crumb active">${escapeHtml(currentModel)}</button>`;
            }
            breadcrumb.innerHTML = html;

            if (currentModel) {
                const catText = currentCategory === 'all' ? 'الكل' : currentCategory;
                searchScopeBadge.textContent = `نطاق البحث: ${currentModel} (${catText})`;
            } else if (currentBrand) {
                searchScopeBadge.textContent = `نطاق البحث: كل سيارات ${BRANDS_INFO[currentBrand]?.name || currentBrand}`;
            } else {
                searchScopeBadge.textContent = `نطاق البحث: كل المحل`;
            }
        }

        // عرض شركات السيارات بشعارات الفيكتور المخصصة لكل ماركة
        function renderBrands() {
            const availableBrands = Array.from(new Set(shopParts.map(p => p.brand).filter(Boolean)));
            if (availableBrands.length === 0) {
                shopBrandsGrid.innerHTML = `<p style="color: var(--text-muted); grid-column: 1/-1; text-align: center; padding: 30px;">لا توجد قطع مضافة في هذا المحل حالياً.</p>`;
                return;
            }
            shopBrandsGrid.innerHTML = '';
            availableBrands.forEach(bKey => {
                const vis = getBrandVisual(bKey);
                const card = document.createElement('div');
                card.className = 'brand-card';
                card.innerHTML = `
                    <div class="brand-logo-circle" style="color: ${vis.color}; border-color: color-mix(in srgb, ${vis.color} 38%, var(--border));">
                        ${vis.html}
                    </div>
                    <h3>${escapeHtml(vis.name)}</h3>
                `;
                card.addEventListener('click', () => selectBrand(bKey));
                shopBrandsGrid.appendChild(card);
            });
        }

        window.resetToBrands = function () {
            currentBrand = null;
            currentModel = null;
            currentCategory = 'all';
            shopSearchInput.value = '';
            if (categoriesBar) categoriesBar.style.display = 'flex';
            brandsSection.style.display = 'block';
            modelsSection.style.display = 'none';
            partsSection.style.display = 'none';
            updateBreadcrumb();
        };

        window.selectBrand = function (brandKey) {
            currentBrand = brandKey;
            currentModel = null;
            currentCategory = 'all';
            shopSearchInput.value = '';
            if (categoriesBar) categoriesBar.style.display = 'flex';

            brandsSection.style.display = 'none';
            modelsSection.style.display = 'block';
            partsSection.style.display = 'none';

            const vis = getBrandVisual(brandKey);
            const availableModels = Array.from(new Set(
                shopParts.filter(p => p.brand === brandKey).map(p => p.model).filter(Boolean)
            ));

            document.getElementById('modelsTitle').textContent = `اختر فئة ${vis.name}`;
            shopModelsGrid.innerHTML = '';
            availableModels.forEach(m => {
                const card = document.createElement('div');
                card.className = 'model-card';
                card.innerHTML = `
                    <div class="brand-logo-circle"><i class="fa-solid fa-car-side"></i></div>
                    <h3>${escapeHtml(m)}</h3>
                `;
                card.addEventListener('click', () => selectModel(m));
                shopModelsGrid.appendChild(card);
            });

            updateBreadcrumb();
        };

        window.selectModel = function (modelName) {
            currentModel = modelName;
            currentCategory = 'all';
            shopSearchInput.value = '';
            if (categoriesBar) categoriesBar.style.display = 'flex';

            brandsSection.style.display = 'none';
            modelsSection.style.display = 'none';
            partsSection.style.display = 'block';

            document.querySelectorAll('.cat-btn').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.cat === 'all');
            });

            const bName = BRANDS_INFO[currentBrand]?.name || currentBrand;
            document.getElementById('partsTitle').textContent = `قطع ${bName} - ${currentModel}`;
            updateBreadcrumb();
            renderShopParts();
        };

        function renderShopParts(searchText = '') {
            const q = searchText.trim().toLowerCase();
            const filtered = shopParts.filter(p => {
                const matchBrand = !currentBrand || p.brand === currentBrand;
                const matchModel = !currentModel || p.model === currentModel;
                const matchCat = q.length > 0 || currentCategory === 'all' || p.category === currentCategory;
                const matchText = !q || p.name.toLowerCase().includes(q) || (p.partNumber || '').toLowerCase().includes(q) || (p.model || '').toLowerCase().includes(q);
                return matchBrand && matchModel && matchCat && matchText;
            });

            document.getElementById('shopPartsCount').textContent = `${filtered.length} قطعة`;
            if (filtered.length === 0) {
                shopPartsGrid.innerHTML = `<p style="color: var(--text-muted); grid-column: 1/-1; text-align: center; padding: 30px;">لا توجد قطع مطابقة في هذا القسم حالياً.</p>`;
            } else {
                shopPartsGrid.innerHTML = filtered.map(p => createPartCardHTML(p, false)).join('');
            }
        }

        document.querySelectorAll('.cat-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.cat-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                currentCategory = btn.dataset.cat;
                updateBreadcrumb();
                renderShopParts(shopSearchInput.value);
            });
        });

        // عند البحث في المحل: نخفي أزرار الفئات حتى لا تملأ شاشة الهاتف وتظهر النتائج فوراً
        shopSearchInput.addEventListener('input', function () {
            const val = this.value;
            if (val.trim().length > 0) {
                brandsSection.style.display = 'none';
                modelsSection.style.display = 'none';
                partsSection.style.display = 'block';
                if (categoriesBar) categoriesBar.style.display = 'none';
                document.getElementById('partsTitle').textContent = 'نتائج البحث داخل المحل';
                renderShopParts(val);
            } else if (!currentModel) {
                if (categoriesBar) categoriesBar.style.display = 'flex';
                if (currentBrand) {
                    modelsSection.style.display = 'block';
                    partsSection.style.display = 'none';
                } else {
                    brandsSection.style.display = 'block';
                    partsSection.style.display = 'none';
                }
            } else {
                if (categoriesBar) categoriesBar.style.display = 'flex';
                const bName = BRANDS_INFO[currentBrand]?.name || currentBrand;
                document.getElementById('partsTitle').textContent = `قطع ${bName} - ${currentModel}`;
                renderShopParts('');
            }
        });

        renderBrands();
        updateBreadcrumb();
    }
}

/* =========================================
   3. منطق صفحة تفاصيل القطعة (part.php)
========================================= */
const partPage = document.querySelector('.part-page');

if (partPage) {
    const partId = Number(partPage.dataset.partId);
    const part = PARTS.find(p => p.id === partId);
    const shop = part ? getShopById(part.shopId) : null;

    if (part && shop) {
        const brandName = BRANDS_INFO[part.brand]?.name || part.brand;

        document.getElementById('partImage').src = part.image;
        document.getElementById('partImage').onerror = function () { this.src = DEFAULT_IMG; };
        document.getElementById('partCondition').textContent = part.condition;
        document.getElementById('partCarInfo').textContent = `${brandName} - ${part.model}`;
        document.getElementById('partCategory').textContent = part.category;
        document.getElementById('partName').textContent = part.name;
        document.querySelector('#partNumber span').textContent = part.partNumber || 'غير متوفر';
        document.getElementById('partPrice').textContent = part.contactForPrice ? "السعر عند التواصل" : part.price;
        document.getElementById('partUpdated').innerHTML = `<i class="fa-regular fa-clock"></i> آخر تحديث: ${part.updated}`;
        document.getElementById('partDescription').textContent = part.description;

        // زر الحفظ في صفحة التفاصيل
        const partSaveBtn = document.getElementById('partSaveBtn');
        if (partSaveBtn) {
            const isSaved = getSavedIds().includes(part.id);
            partSaveBtn.dataset.saveId = part.id;
            partSaveBtn.classList.toggle('saved', isSaved);
            partSaveBtn.innerHTML = isSaved ? '<i class="fa-solid fa-heart"></i>' : '<i class="fa-regular fa-heart"></i>';
            partSaveBtn.addEventListener('click', () => toggleSavePart(part.id, partSaveBtn));
        }

        // زر الرجوع الذكي (يرجع للصفحة السابقة أو للمحل عند الفتح المباشر)
        const partBackLink = document.getElementById('partBackLink');
        if (partBackLink) {
            partBackLink.href = `shop.php?id=${shop.id}`;
            partBackLink.addEventListener('click', (e) => {
                if (window.history.length > 1 && document.referrer && document.referrer.indexOf(window.location.host) !== -1) {
                    e.preventDefault();
                    window.history.back();
                }
            });
        }

        // زر نسخ رقم القطعة (يُخفى إذا لم يوجد رقم)
        const copyPartNumBtn = document.getElementById('copyPartNumBtn');
        if (copyPartNumBtn) {
            if (!part.partNumber) {
                copyPartNumBtn.style.display = 'none';
            } else {
                copyPartNumBtn.addEventListener('click', () => {
                    navigator.clipboard.writeText(part.partNumber).then(() => {
                        showToast(`تم نسخ رقم القطعة: ${part.partNumber}`, 'fa-copy');
                    });
                });
            }
        }

        // زر مشاركة القطعة
        const sharePartBtn = document.getElementById('sharePartBtn');
        if (sharePartBtn) {
            sharePartBtn.addEventListener('click', () => {
                const shareData = {
                    title: `${part.name} - منصة الوكالة (ALWAKALA)`,
                    text: `شاهد هذه القطعة (${part.name}) لسيارة ${brandName} ${part.model} في ${shop.name}`,
                    url: window.location.href
                };
                if (navigator.share) {
                    navigator.share(shareData).catch(() => {});
                } else {
                    navigator.clipboard.writeText(window.location.href).then(() => {
                        showToast('تم نسخ رابط القطعة لمشاركته', 'fa-share-nodes');
                    });
                }
            });
        }

        // بيانات المحل
        document.getElementById('partShopName').textContent = shop.name;
        document.getElementById('partShopAddress').innerHTML = `<i class="fa-solid fa-location-dot"></i> ${escapeHtml(shop.address)}`;
        document.querySelector('#partShopHours span').textContent = shop.hoursText;

        const pStatus = document.getElementById('partShopStatus');
        if (pStatus) {
            pStatus.className = isShopOpen(shop) ? 'status-badge status-open' : 'status-badge status-closed';
            pStatus.textContent = isShopOpen(shop) ? 'مفتوح الآن' : 'مغلق الآن';
        }

        const pDelivery = document.getElementById('partShopDelivery');
        if (pDelivery && shop.hasDelivery) pDelivery.style.display = 'inline-flex';

        document.getElementById('visitShopBtn').href = `shop.php?id=${shop.id}`;

        const waMsg = `السلام عليكم، أستفسر عن قطعة (${part.name}) رقم (${part.partNumber || 'بدون رقم'}) لسيارة ${brandName} ${part.model} المعروضة في منصة الوكالة (ALWAKALA).`;
        const pWaBtn = document.getElementById('partWhatsappBtn');
        if (pWaBtn) {
            if (shop.whatsapp) {
                pWaBtn.href = `https://wa.me/${shop.whatsapp}?text=${encodeURIComponent(waMsg)}`;
                pWaBtn.addEventListener('click', () => trackClientEvent('whatsapp_click', `part:${part.name} @ ${shop.name}`));
            } else {
                pWaBtn.style.display = 'none';
            }
        }

        document.getElementById('partMapBtn').href = `https://www.google.com/maps?q=${shop.lat},${shop.lng}`;

        // أزرار الواتساب الإضافية + زر الاتصال المدمج (أرضي + جوال)
        const pActions = document.getElementById('partContactActions');
        const oldPartCallBtn = document.getElementById('partCallBtn');
        if (pActions) {
            (shop.extraWhatsapps || []).forEach((w, idx) => {
                const a = document.createElement('a');
                a.href = `https://wa.me/${w}?text=${encodeURIComponent(waMsg)}`;
                a.target = '_blank';
                a.className = 'btn-whatsapp';
                a.innerHTML = `<i class="fa-brands fa-whatsapp"></i> واتساب ${idx + 2}`;
                a.addEventListener('click', () => trackClientEvent('whatsapp_click', `part:${part.name} @ ${shop.name} (${w})`));
                pActions.insertBefore(a, oldPartCallBtn || pActions.lastElementChild);
            });

            const callGroup = createCallGroupElement(shop, `part:${part.name} @ ${shop.name}`);
            if (oldPartCallBtn) {
                if (callGroup) {
                    oldPartCallBtn.replaceWith(callGroup);
                } else {
                    oldPartCallBtn.remove();
                }
            } else if (callGroup) {
                pActions.appendChild(callGroup);
            }
        }

        // نظام الإبلاغ المطور (اختيار سريع + مربع نص حر)
        const openReportBtn = document.getElementById('openReportBtn');
        const reportOptions = document.getElementById('reportOptions');
        const reportThanks = document.getElementById('reportThanks');
        const reportDetails = document.getElementById('reportDetails');
        const submitReportBtn = document.getElementById('submitReportBtn');
        let selectedReason = '';

        if (openReportBtn && reportOptions) {
            openReportBtn.addEventListener('click', () => {
                reportOptions.style.display = reportOptions.style.display === 'none' ? 'block' : 'none';
            });
        }

        document.querySelectorAll('.btn-report-choice').forEach(btn => {
            btn.addEventListener('click', () => {
                const wasSelected = btn.classList.contains('selected');
                document.querySelectorAll('.btn-report-choice').forEach(b => b.classList.remove('selected'));
                if (!wasSelected) {
                    btn.classList.add('selected');
                    selectedReason = btn.dataset.reason;
                } else {
                    selectedReason = '';
                }
            });
        });

        if (submitReportBtn) {
            submitReportBtn.addEventListener('click', async () => {
                const detailsText = reportDetails ? reportDetails.value.trim() : '';
                const finalReason = selectedReason || (detailsText ? 'مشكلة أخرى' : '');

                if (!finalReason && !detailsText) {
                    showToast('يرجى اختيار سبب أو كتابة تفاصيل المشكلة', 'fa-triangle-exclamation');
                    return;
                }

                submitReportBtn.disabled = true;
                const origHTML = submitReportBtn.innerHTML;
                submitReportBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> جاري الإرسال...';

                const fd = new FormData();
                fd.append('action', 'report');
                fd.append('part_id', part.id);
                fd.append('shop_id', shop.id);
                fd.append('reason', finalReason);
                fd.append('details', detailsText);

                try {
                    const res = await fetch('part.php', { method: 'POST', body: fd });
                    const data = await res.json();
                    if (data.success) {
                        reportOptions.style.display = 'none';
                        openReportBtn.style.display = 'none';
                        reportThanks.style.display = 'block';
                        showToast('تم إرسال بلاغك بنجاح، شكراً لمساهمتك', 'fa-shield-halved');
                    } else {
                        showToast(data.message || 'تعذر إرسال البلاغ', 'fa-triangle-exclamation');
                    }
                } catch {
                    showToast('تعذر إرسال البلاغ، حاول مرة أخرى', 'fa-triangle-exclamation');
                } finally {
                    submitReportBtn.disabled = false;
                    submitReportBtn.innerHTML = origHTML;
                }
            });
        }
    }
}
