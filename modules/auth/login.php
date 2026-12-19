<?php
/**
 * User Login Authentication
 * Russel's Glass, Wood and Metals
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/security.php';
require_once __DIR__ . '/../../includes/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header("Location: " . BASE_URL . "/modules/dashboard/index.php");
    exit;
}

$error = '';
$usernameVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfOrDie();

    // Brute-force lockout check (5 failed attempts -> 5-minute cooldown)
    $lockUntil = (int)($_SESSION['login_lock_until'] ?? 0);
    if ($lockUntil > time()) {
        $waitSec = $lockUntil - time();
        $error = "Too many failed login attempts. Please wait {$waitSec} seconds before trying again.";
    } else {
        $usernameVal = sanitize($_POST['username'] ?? '');
        $password = (string)($_POST['password'] ?? '');

        if (empty($usernameVal) || empty($password)) {
            $error = "Please enter both username and password.";
        } else {
            $pdo = getDBConnection();
            $stmt = $pdo->prepare("
                SELECT u.*, r.role_name 
                FROM users u
                JOIN roles r ON u.role_id = r.id
                WHERE u.username = ?
                LIMIT 1
            ");
            $stmt->execute([$usernameVal]);
            $user = $stmt->fetch();

            // Check user existence
            if ($user) {
                if ($user['status'] !== 'Active') {
                    $error = "Your account has been deactivated. Please contact the Owner/Manager.";
                } else {
                    // Strictly verify hashed password in production mode
                    $isValidPassword = password_verify($password, $user['password']);

                    // Seed password fallback ONLY allowed in Demo Mode (APP_ENV=demo)
                    if (!$isValidPassword && ALLOW_DEMO_LOGIN_FALLBACK) {
                        if (($user['username'] === 'admin' && $password === 'admin123') ||
                            ($user['username'] === 'sales' && $password === 'sales123') ||
                            ($user['username'] === 'secretary' && $password === 'secretary123') ||
                            ($user['username'] === 'cashier' && $password === 'cashier123') ||
                            (($user['username'] === 'fabricator' || $user['username'] === 'installer') && $password === 'staff123')) {
                            $isValidPassword = true;
                        }
                    }

                    if ($isValidPassword) {
                        // Reset failed login counter
                        unset($_SESSION['login_fail_count'], $_SESSION['login_lock_until']);

                        // Auto-rehash password to keep hash algorithm current
                        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT) || (ALLOW_DEMO_LOGIN_FALLBACK && !password_verify($password, $user['password']))) {
                            $newHash = password_hash($password, PASSWORD_DEFAULT);
                            $rehashStmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                            $rehashStmt->execute([$newHash, $user['id']]);
                        }

                        // Step 1 passed -> Initiate 2-Factor Authentication (6-digit OTP)
                        session_regenerate_id(true);
                        $otp = (string)random_int(100000, 999999);
                        $otpSent = false;
                        if (IS_PRODUCTION && !empty($user['email'])) {
                            $subject = APP_SHORT_NAME . " - Your 2FA Login Code";
                            $body = "Your 6-digit verification code is: {$otp}\n\nThis code expires in 5 minutes. If you did not try to sign in, contact the Owner immediately.";
                            $headers = "From: " . OTP_FROM_EMAIL . "\r\nContent-Type: text/plain; charset=UTF-8";
                            $otpSent = @mail($user['email'], $subject, $body, $headers);
                        }

                        $_SESSION['pending_2fa'] = [
                            'user_id'       => (int)$user['id'],
                            'role_id'       => (int)$user['role_id'],
                            'role_name'     => $user['role_name'],
                            'username'      => $user['username'],
                            'fullname'      => $user['fullname'],
                            'email'         => $user['email'] ?? '',
                            'otp_hash'      => password_hash($otp, PASSWORD_DEFAULT),
                            'otp_sent'      => $otpSent,
                            'expires_at'    => time() + 300,
                            'last_sent_at'  => time(),
                            'attempts'      => 0,
                        ];
                        if (SHOW_DEMO_OTP) {
                            $_SESSION['pending_2fa']['demo_otp'] = $otp;
                        }

                        logActivity($user['id'], 'USER_LOGIN_2FA_ISSUED', 'Password verified; 6-digit 2FA OTP issued (' . APP_ENV . ' mode)');
                        session_write_close();
                        header("Location: " . BASE_URL . "/modules/auth/verify_2fa.php");
                        exit;
                    } else {
                        $_SESSION['login_fail_count'] = (int)($_SESSION['login_fail_count'] ?? 0) + 1;
                        if ($_SESSION['login_fail_count'] >= 5) {
                            $_SESSION['login_lock_until'] = time() + 300;
                            $error = "Too many failed login attempts. Account sign-in temporarily locked for 5 minutes.";
                        } else {
                            $remaining = 5 - $_SESSION['login_fail_count'];
                            $error = "Invalid username or password. ({$remaining} attempts remaining)";
                        }
                    }
                }
            } else {
                $_SESSION['login_fail_count'] = (int)($_SESSION['login_fail_count'] ?? 0) + 1;
                if ($_SESSION['login_fail_count'] >= 5) {
                    $_SESSION['login_lock_until'] = time() + 300;
                    $error = "Too many failed login attempts. Please wait 5 minutes before trying again.";
                } else {
                    $error = "Invalid username or password.";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in | <?= APP_NAME ?></title>
    <link href="<?= BASE_URL ?>/assets/vendor/css/fontawesome.min.css" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        body {
            background-color: #173e73;
            background: radial-gradient(circle at 50% 40%, #1e4b8a 0%, #13335e 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
        }

        /* Top right theme icon */
        .top-theme-btn {
            position: absolute;
            top: 24px;
            right: 28px;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: rgba(15, 23, 42, 0.45);
            border: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #94a3b8;
            cursor: pointer;
            transition: all 0.2s;
        }
        .top-theme-btn:hover {
            color: #ffffff;
            background: rgba(15, 23, 42, 0.7);
        }

        /* Centered login box */
        .login-card {
            width: 100%;
            max-width: 420px;
            background: #142137;
            border-radius: 14px;
            padding: 38px 36px 32px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.35), 0 0 1px rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.06);
        }

        @media (max-width: 480px) {
            body {
                padding: 14px;
            }
            .top-theme-btn {
                top: 14px;
                right: 14px;
            }
            .login-card {
                padding: 28px 20px 24px;
                border-radius: 12px;
            }
            .form-input {
                font-size: 16px !important;
            }
        }

        /* Brand logo/title */
        .brand-title {
            font-size: 1.18rem;
            font-weight: 800;
            letter-spacing: 0.04em;
            color: #ffffff;
            text-transform: uppercase;
            margin-bottom: 2px;
            display: flex;
            align-items: center;
            gap: 2px;
        }
        .brand-title span {
            color: #3b82f6;
        }

        .brand-subtitle {
            font-size: 0.72rem;
            color: #8fa0ba;
            font-weight: 500;
            margin-bottom: 30px;
            letter-spacing: 0.02em;
        }

        /* Welcome text */
        .welcome-title {
            font-size: 1.45rem;
            font-weight: 600;
            color: #ffffff;
            margin-bottom: 6px;
            letter-spacing: -0.01em;
        }

        .welcome-desc {
            font-size: 0.82rem;
            color: #8fa0ba;
            margin-bottom: 26px;
        }

        /* Form elements */
        .form-group {
            margin-bottom: 18px;
        }

        .form-label {
            display: block;
            font-size: 0.8rem;
            color: #8fa0ba;
            margin-bottom: 7px;
            font-weight: 400;
        }

        .form-input {
            width: 100%;
            padding: 11px 14px;
            background: #0d1726;
            border: 1px solid #233554;
            border-radius: 8px;
            color: #f8fafc;
            font-size: 0.88rem;
            outline: none;
            transition: all 0.2s ease;
        }

        .form-input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.2);
            background: #0b1422;
        }

        .form-input::placeholder {
            color: #475569;
        }

        /* Sign in button */
        .btn-signin {
            width: 100%;
            padding: 11px;
            background: #1d72fe;
            color: #ffffff;
            border: none;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            margin-top: 8px;
            transition: background 0.2s ease, transform 0.1s ease;
        }

        .btn-signin:hover {
            background: #155ecc;
        }

        .btn-signin:active {
            transform: scale(0.99);
        }

        /* Footer disclaimer */
        .footer-note {
            font-size: 0.72rem;
            color: #6b7c96;
            line-height: 1.45;
            margin-top: 24px;
        }

        /* Alert error banner */
        .error-alert {
            background: rgba(220, 38, 38, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.4);
            color: #fca5a5;
            padding: 9px 12px;
            border-radius: 6px;
            font-size: 0.78rem;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-alert {
            background: rgba(59, 130, 246, 0.15);
            border: 1px solid rgba(59, 130, 246, 0.4);
            color: #93c5fd;
            padding: 9px 12px;
            border-radius: 6px;
            font-size: 0.78rem;
            margin-bottom: 18px;
        }

        /* Light Theme Alternate for Login */
        body.login-light {
            background: #e9eff8;
            background: radial-gradient(circle at 50% 40%, #f1f5f9 0%, #dbe4f0 100%);
        }
        body.login-light .top-theme-btn {
            background: rgba(255, 255, 255, 0.85);
            border-color: #cbd5e1;
            color: #475569;
        }
        body.login-light .top-theme-btn:hover {
            color: #0f172a;
            background: #ffffff;
        }
        body.login-light .login-card {
            background: #ffffff;
            border-color: #cbd5e1;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08), 0 2px 4px rgba(0, 0, 0, 0.04);
        }
        body.login-light .brand-title {
            color: #0f172a;
        }
        body.login-light .brand-subtitle,
        body.login-light .welcome-desc,
        body.login-light .form-label,
        body.login-light .footer-note {
            color: #64748b;
        }
        body.login-light .welcome-title {
            color: #0f172a;
        }
        body.login-light .form-input {
            background: #f8fafc;
            border-color: #cbd5e1;
            color: #0f172a;
        }
        body.login-light .form-input:focus {
            background: #ffffff;
            border-color: #2563eb;
            color: #0f172a;
        }
    </style>
    <!-- Prevent theme flicker on login page -->
    <script>
        (function() {
            var theme = localStorage.getItem('russels_theme');
            if (theme === 'light') {
                document.documentElement.classList.add('login-light');
            }
        })();
    </script>
</head>
<body>
<script>
    if (localStorage.getItem('russels_theme') === 'light') {
        document.body.classList.add('login-light');
    }
</script>

<!-- Top right light/dark subtle icon matching design -->
<div class="top-theme-btn" id="loginThemeToggle" title="Toggle theme">
    <i class="fa-regular fa-sun" id="loginThemeIcon" style="font-size: 0.85rem;"></i>
</div>

<div class="login-card">
    <!-- Brand -->
    <div class="brand-title">
        RUSSEL'S<span>FABRICATION</span>
    </div>
    <div class="brand-subtitle">Order, Inventory & Jobs</div>

    <!-- Heading -->
    <h2 class="welcome-title">Welcome back</h2>
    <p class="welcome-desc">Sign in to manage company operations.</p>

    <?php foreach (getFlashes() as $flash): ?>
        <div class="info-alert">
            <?= e($flash['message']) ?>
        </div>
    <?php endforeach; ?>

    <?php if (!empty($error)): ?>
        <div class="error-alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <div><?= e($error) ?></div>
        </div>
    <?php endif; ?>

    <form action="<?= BASE_URL ?>/modules/auth/login.php" method="POST" autocomplete="off">
        <?= csrfField() ?>

        <div class="form-group">
            <label for="username" class="form-label">Username</label>
            <input type="text" 
                   class="form-input" 
                   id="username" 
                   name="username" 
                   value="<?= e($usernameVal) ?>" 
                   required 
                   autofocus>
        </div>

        <div class="form-group">
            <label for="password" class="form-label">Password</label>
            <input type="password" 
                   class="form-input" 
                   id="password" 
                   name="password" 
                   required>
        </div>

        <button type="submit" class="btn-signin">
            Sign in
        </button>
    </form>
</div>

<script>
    (function() {
        const themeKey = 'russels_theme';
        const toggleBtn = document.getElementById('loginThemeToggle');
        const icon = document.getElementById('loginThemeIcon');

        function setLoginTheme(theme) {
            if (theme === 'light') {
                document.body.classList.add('login-light');
                document.documentElement.classList.add('login-light');
                if (icon) icon.className = 'fa-regular fa-moon';
            } else {
                document.body.classList.remove('login-light');
                document.documentElement.classList.remove('login-light');
                if (icon) icon.className = 'fa-regular fa-sun';
            }
        }

        // Apply saved theme (default to dark if not set)
        const savedTheme = localStorage.getItem(themeKey) || 'dark';
        setLoginTheme(savedTheme);

        if (toggleBtn) {
            toggleBtn.addEventListener('click', function() {
                const isLight = document.body.classList.contains('login-light');
                const nextTheme = isLight ? 'dark' : 'light';
                localStorage.setItem(themeKey, nextTheme);
                setLoginTheme(nextTheme);
            });
        }
    })();
</script>

</body>
</html>
