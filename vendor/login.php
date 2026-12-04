<?php
session_start();
require_once '../includes/db.php';

// إذا كان صاحب المحل مسجل دخول مسبقاً، نحوله مباشرة للوحة التحكم
if (isset($_SESSION['vendor_logged_in']) && $_SESSION['vendor_logged_in'] === true) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!checkRateLimit($pdo, 'vendor_login_fail', 10)) {
        $error = 'محاولات دخول كثيرة، يرجى الانتظار دقيقة واحدة.';
    } elseif ($username !== '' && $password !== '') {
        $stmt = $pdo->prepare("SELECT * FROM shops WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $shop = $stmt->fetch();

        if ($shop && ($password === $shop['password'] || password_verify($password, $shop['password']))) {
            if ((int)$shop['active'] !== 1) {
                logEvent($pdo, 'vendor_login_fail', "Suspended shop: {$username}", $shop['id'], 'vendor');
                $error = 'تم إيقاف حساب محلك مؤقتاً. يرجى التواصل مع الإدارة.';
            } else {
                session_regenerate_id(true);
                $_SESSION['vendor_logged_in'] = true;
                $_SESSION['vendor_shop_id'] = (int)$shop['id'];
                $_SESSION['vendor_shop_name'] = $shop['name'];
                logEvent($pdo, 'vendor_login_success', "Shop: {$shop['name']} ({$username})", $shop['id'], 'vendor');
                header('Location: dashboard.php');
                exit;
            }
        } else {
            logEvent($pdo, 'vendor_login_fail', "Username tried: {$username}", null, 'vendor');
            $error = 'اسم المستخدم أو كلمة المرور غير صحيحة.';
        }
    } else {
        $error = 'يرجى إدخال اسم المستخدم وكلمة المرور.';
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>بوابة المحلات | تسجيل الدخول - الوكالة (ALWAKALA)</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/all.min.css">
    <link rel="stylesheet" href="../css/style.css?v=<?php echo @filemtime(__DIR__ . '/../css/style.css'); ?>">
    <script>
        if (localStorage.getItem('alwakala_theme') === 'light') {
            document.documentElement.setAttribute('data-theme', 'light');
        }
    </script>
    <style>
        .login-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .login-card {
            width: 100%;
            max-width: 430px;
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-top: 3px solid var(--accent);
            border-radius: var(--radius-lg);
            padding: 34px 28px;
            box-shadow: var(--card-shadow);
        }
        .login-header {
            text-align: center;
            margin-bottom: 26px;
        }
        .login-header .logo-icon {
            margin: 0 auto 14px;
            width: 56px;
            height: 56px;
            font-size: 1.6rem;
        }
        .login-header h1 {
            font-size: 1.55rem;
            font-weight: 900;
            margin-bottom: 6px;
        }
        .login-header p {
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        .form-group {
            margin-bottom: 16px;
        }
        .form-group label {
            display: block;
            font-size: 0.88rem;
            font-weight: 700;
            margin-bottom: 7px;
            color: var(--text-secondary);
        }
        .password-group {
            position: relative;
        }
        .password-group input {
            padding: 13px 42px 13px 44px;
        }
        .toggle-password {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            font-size: 1rem;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 2;
        }
        .toggle-password i {
            position: static;
            right: auto;
            color: inherit;
            pointer-events: auto;
        }
        .toggle-password:hover {
            color: var(--accent);
        }
        .forgot-row {
            text-align: left;
            margin-top: -8px;
            margin-bottom: 16px;
        }
        .forgot-link {
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--text-muted);
            text-decoration: none;
            transition: var(--transition);
        }
        .forgot-link:hover {
            color: var(--accent);
        }
        .alert-error {
            background: var(--danger-soft);
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: var(--danger);
            padding: 10px 14px;
            border-radius: var(--radius-sm);
            font-size: 0.88rem;
            font-weight: 700;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .login-footer {
            margin-top: 22px;
            padding-top: 18px;
            border-top: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            gap: 10px;
            text-align: center;
            font-size: 0.88rem;
        }
        .login-footer a {
            color: var(--text-muted);
            text-decoration: none;
            font-weight: 700;
            transition: var(--transition);
        }
        .login-footer a:hover { color: var(--accent); }
    </style>
</head>
<body>

<div class="login-wrapper">
    <div class="login-card">
        <div class="login-header">
            <div class="logo-icon logo-luxury">
                <svg viewBox="0 0 64 64" width="28" height="28" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M32 6L54 15V31C54 45 43 54 32 58C21 54 10 45 10 31V15L32 6Z" stroke="rgba(255,255,255,0.92)" stroke-width="3.2" stroke-linejoin="round"/>
                    <path d="M18 25L25 41L32 27L39 41L46 25" stroke="#ffffff" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M24 18L28 14L32 18L36 14L40 18" stroke="#fcd34d" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <h1>بوابة أصحاب المحلات</h1>
            <p>الوكالة (ALWAKALA) — سجّل دخولك لإدارة قطعك، أسعارك، وأوقات دوام محلك</p>
        </div>

        <?php if ($error): ?>
            <div class="alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="username">اسم المستخدم</label>
                <div class="input-group">
                    <i class="fa-solid fa-user"></i>
                    <input type="text" id="username" name="username" placeholder="أدخل اسم المستخدم" required>
                </div>
            </div>

            <div class="form-group">
                <label for="password">كلمة المرور</label>
                <div class="input-group password-group">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" id="password" name="password" placeholder="أدخل كلمة المرور" required>
                    <button type="button" class="toggle-password" onclick="togglePass('password', this)" title="إظهار/إخفاء كلمة المرور">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </div>
            </div>

            <div class="forgot-row">
                <a href="https://wa.me/<?php echo htmlspecialchars($SUPPORT_WHATSAPP); ?>?text=<?php echo urlencode('السلام عليكم، نسيت كلمة المرور لحساب محلي في منصة الوكالة (ALWAKALA) وأرجو إعادة تعيينها'); ?>" target="_blank" class="forgot-link">
                    <i class="fa-brands fa-whatsapp"></i> نسيت كلمة المرور؟
                </a>
            </div>

            <button type="submit" class="btn-primary" style="width: 100%; margin-top: 4px;">
                <span>تسجيل الدخول</span>
                <i class="fa-solid fa-right-to-bracket"></i>
            </button>
        </form>

        <div class="login-footer">
            <a href="https://wa.me/<?php echo htmlspecialchars($SUPPORT_WHATSAPP); ?>?text=<?php echo urlencode('السلام عليكم، أرغب في استضافة محلي على منصة الوكالة (ALWAKALA)'); ?>" target="_blank" style="color: var(--whatsapp);">
                <i class="fa-brands fa-whatsapp"></i> ليس لديك حساب؟ تواصل معنا لاستضافة محلك
            </a>
            <a href="../index.php">
                <i class="fa-solid fa-arrow-right"></i> العودة للصفحة الرئيسية
            </a>
        </div>
    </div>
</div>

<script>
function togglePass(inputId, btn) {
    const input = document.getElementById(inputId);
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>

</body>
</html>


