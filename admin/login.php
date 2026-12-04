<?php
session_start();
require_once '../includes/db.php';

if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!checkRateLimit($pdo, 'admin_login_fail', 10)) {
        $error = 'محاولات دخول كثيرة، يرجى الانتظار دقيقة واحدة.';
    } elseif ($username !== '' && $password !== '') {
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && ($password === $admin['password'] || password_verify($password, $admin['password']))) {
            // تجديد معرف الجلسة للأمان
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['username'];
            logEvent($pdo, 'admin_login_success', "Admin: {$admin['username']}", $admin['id'], 'admin');
            header('Location: dashboard.php');
            exit;
        } else {
            logEvent($pdo, 'admin_login_fail', "Username tried: {$username}", null, 'admin');
            $error = 'بيانات الدخول غير صحيحة.';
        }
    } else {
        $error = 'يرجى إدخال اسم المشرف وكلمة المرور.';
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة الإدارة العليا | الوكالة - ALWAKALA</title>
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
            max-width: 420px;
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-top: 3px solid var(--gold);
            border-radius: var(--radius-lg);
            padding: 34px 28px;
            box-shadow: var(--card-shadow);
        }
        .login-header {
            text-align: center;
            margin-bottom: 24px;
        }
        .admin-badge-icon {
            width: 58px;
            height: 58px;
            margin: 0 auto 14px;
            border-radius: 16px;
            background: linear-gradient(135deg, var(--gold), #d97706);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            box-shadow: 0 8px 22px rgba(245, 158, 11, 0.3);
        }
        .login-header h1 { font-size: 1.5rem; font-weight: 900; margin-bottom: 4px; }
        .login-header p { color: var(--text-muted); font-size: 0.88rem; }
        .form-group { margin-bottom: 16px; }
        .form-group label {
            display: block;
            font-size: 0.86rem;
            font-weight: 700;
            margin-bottom: 6px;
            color: var(--text-secondary);
        }
        /* تنسيق زر العين داخل حقل كلمة المرور */
        .password-group {
            position: relative;
        }
        .password-group input {
            padding: 13px 42px 13px 44px; /* مساحة لأيقونة القفل يميناً وأيقونة العين يساراً */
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
            color: var(--gold);
        }
        .alert-error {
            background: var(--danger-soft);
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: var(--danger);
            padding: 10px 14px;
            border-radius: var(--radius-sm);
            font-size: 0.86rem;
            font-weight: 700;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .back-home {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: var(--text-muted);
            text-decoration: none;
            font-size: 0.88rem;
            font-weight: 700;
        }
        .back-home:hover { color: var(--accent); }
    </style>
</head>
<body>

<div class="login-wrapper">
    <div class="login-card">
        <div class="login-header">
            <div class="admin-badge-icon"><i class="fa-solid fa-shield-halved"></i></div>
            <h1>لوحة الإدارة العليا</h1>
            <p>الوكالة (ALWAKALA) — إدارة المحلات المستضافة، الحسابات، ومراقبة المصداقية</p>
        </div>

        <?php if ($error): ?>
            <div class="alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>اسم المشرف</label>
                <div class="input-group">
                    <i class="fa-solid fa-user-shield"></i>
                    <input type="text" name="username" placeholder="أدخل اسم المشرف" required>
                </div>
            </div>

            <div class="form-group">
                <label>كلمة المرور</label>
                <div class="input-group password-group">
                    <i class="fa-solid fa-key"></i>
                    <input type="password" id="adminPassword" name="password" placeholder="أدخل كلمة المرور" required>
                    <button type="button" class="toggle-password" onclick="togglePass('adminPassword', this)" title="إظهار/إخفاء كلمة المرور">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-primary" style="width: 100%; background: linear-gradient(135deg, var(--gold), #d97706);">
                <span>دخول للإدارة</span>
                <i class="fa-solid fa-right-to-bracket"></i>
            </button>
        </form>

        <a href="../index.php" class="back-home">
            <i class="fa-solid fa-arrow-right"></i> العودة للموقع الرئيسي
        </a>
    </div>
</div>

<script>
// دالة إظهار وإخفاء كلمة المرور
function togglePass(inputId, btn) {
    const input = document.getElementById(inputId);
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}
</script>

</body>
</html>





