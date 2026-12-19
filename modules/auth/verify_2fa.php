<?php
/**
 * 2-Factor Authentication (2FA) OTP Verification
 * Russel's Glass, Wood and Metals
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/security.php';
require_once __DIR__ . '/../../includes/functions.php';

if (isLoggedIn()) {
    header("Location: " . BASE_URL . "/modules/dashboard/index.php");
    exit;
}

$pending = $_SESSION['pending_2fa'] ?? null;
if (!$pending || empty($pending['user_id'])) {
    setFlash('warning', 'Please sign in with your username and password first.');
    session_write_close();
    header("Location: " . BASE_URL . "/modules/auth/login.php");
    exit;
}

$error = '';
$info = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfOrDie();

    if (isset($_POST['resend_otp'])) {
        $lastSent = (int)($pending['last_sent_at'] ?? 0);
        if (IS_PRODUCTION && (time() - $lastSent) < 30) {
            $wait = 30 - (time() - $lastSent);
            $error = "Please wait {$wait} seconds before requesting a new code.";
        } else {
            $newOtp = (string)random_int(100000, 999999);
            $otpSent = false;
            if (IS_PRODUCTION && !empty($pending['email'])) {
                $subject = APP_SHORT_NAME . " - Your 2FA Login Code";
                $body = "Your new 6-digit verification code is: {$newOtp}\n\nThis code expires in 5 minutes.";
                $headers = "From: " . OTP_FROM_EMAIL . "\r\nContent-Type: text/plain; charset=UTF-8";
                $otpSent = @mail($pending['email'], $subject, $body, $headers);
            }
            $_SESSION['pending_2fa']['otp_hash']     = password_hash($newOtp, PASSWORD_DEFAULT);
            $_SESSION['pending_2fa']['otp_sent']     = $otpSent;
            $_SESSION['pending_2fa']['expires_at']   = time() + 300;
            $_SESSION['pending_2fa']['last_sent_at'] = time();
            $_SESSION['pending_2fa']['attempts']     = 0;
            if (SHOW_DEMO_OTP) {
                $_SESSION['pending_2fa']['demo_otp'] = $newOtp;
            } else {
                unset($_SESSION['pending_2fa']['demo_otp']);
            }
            $pending = $_SESSION['pending_2fa'];
            $info = SHOW_DEMO_OTP
                ? 'A new 6-digit verification code has been generated.'
                : ($otpSent
                    ? 'A new 6-digit verification code has been sent to your registered email.'
                    : 'A new code was generated, but email delivery is not configured yet. Please check your SMTP/SMS gateway.');
        }
    } else {
        $code = preg_replace('/\D/', '', (string)($_POST['otp_code'] ?? ''));

        if (time() > (int)$pending['expires_at']) {
            $error = 'Your 2FA code has expired. Click "Resend Code" to generate a new one.';
        } elseif ((int)$pending['attempts'] >= 5) {
            unset($_SESSION['pending_2fa']);
            setFlash('danger', 'Too many invalid 2FA attempts. Please sign in again.');
            session_write_close();
            header("Location: " . BASE_URL . "/modules/auth/login.php");
            exit;
        } elseif (strlen($code) !== 6 || !password_verify($code, $pending['otp_hash'])) {
            $_SESSION['pending_2fa']['attempts'] = (int)$pending['attempts'] + 1;
            $left = 5 - $_SESSION['pending_2fa']['attempts'];
            $error = "Invalid 6-digit verification code. ({$left} attempts left)";
        } else {
            // 2FA Passed -> Regenerate Session ID + Bind Anti-Hijacking Fingerprint
            session_regenerate_id(true);

            $_SESSION['user_id']   = (int)$pending['user_id'];
            $_SESSION['role_id']   = (int)$pending['role_id'];
            $_SESSION['role_name'] = $pending['role_name'];
            $_SESSION['username']  = $pending['username'];
            $_SESSION['fullname']  = $pending['fullname'];
            unset($_SESSION['pending_2fa']);

            initSessionFingerprint();

            logActivity($_SESSION['user_id'], 'USER_LOGIN_2FA_VERIFIED', 'User passed 2FA verification and started fingerprinted session');
            setFlash('success', "Welcome back, " . $_SESSION['fullname'] . "!");
            session_write_close();
            header("Location: " . BASE_URL . "/modules/dashboard/index.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>2FA Verification | <?= APP_NAME ?></title>
    <link href="<?= BASE_URL ?>/assets/vendor/css/fontawesome.min.css" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        body {
            background: radial-gradient(circle at 50% 40%, #1e4b8a 0%, #13335e 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            color: #f8fafc;
        }
        .card-2fa {
            width: 100%;
            max-width: 420px;
            background: #142137;
            border-radius: 14px;
            padding: 34px 30px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.35);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .title { font-size: 1.35rem; font-weight: 700; margin-bottom: 6px; }
        .desc { font-size: 0.85rem; color: #94a3b8; margin-bottom: 20px; line-height: 1.5; }
        .otp-banner {
            background: rgba(59, 130, 246, 0.14);
            border: 1px dashed rgba(96, 165, 250, 0.5);
            border-radius: 10px;
            padding: 12px;
            text-align: center;
            margin-bottom: 20px;
        }
        .otp-banner small { display: block; color: #93c5fd; font-size: 0.75rem; margin-bottom: 4px; }
        .otp-code-display { font-size: 1.65rem; font-weight: 800; letter-spacing: 0.3em; color: #ffffff; }
        .form-label { display: block; font-size: 0.8rem; color: #cbd5e1; margin-bottom: 6px; }
        .otp-input {
            width: 100%;
            padding: 12px 14px;
            border-radius: 8px;
            border: 1px solid #334155;
            background: #0f172a;
            color: #ffffff;
            font-size: 1.25rem;
            letter-spacing: 0.35em;
            text-align: center;
            margin-bottom: 16px;
        }
        .otp-input:focus { outline: none; border-color: #3b82f6; }
        .btn-verify {
            width: 100%;
            padding: 11px;
            background: #2563eb;
            color: #ffffff;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            margin-bottom: 10px;
        }
        .btn-verify:hover { background: #1d4ed8; }
        .btn-secondary-link {
            background: transparent;
            border: 1px solid #334155;
            color: #cbd5e1;
            width: 100%;
            padding: 9px;
            border-radius: 8px;
            font-size: 0.85rem;
            cursor: pointer;
        }
        .alert-err { background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.4); color: #fca5a5; padding: 10px 12px; border-radius: 8px; font-size: 0.84rem; margin-bottom: 14px; }
        .alert-ok { background: rgba(34, 197, 94, 0.15); border: 1px solid rgba(34, 197, 94, 0.4); color: #86efac; padding: 10px 12px; border-radius: 8px; font-size: 0.84rem; margin-bottom: 14px; }
        .back-link { display: block; text-align: center; margin-top: 16px; font-size: 0.8rem; color: #94a3b8; text-decoration: none; }
        .back-link:hover { color: #ffffff; }
    </style>
</head>
<body>
    <div class="card-2fa">
        <div class="title"><i class="fa-solid fa-shield-halved" style="color:#3b82f6; margin-right:6px;"></i> Two-Factor Verification</div>
        <div class="desc">
            Signing in as <strong><?= e($pending['fullname']) ?></strong> (<?= e($pending['role_name']) ?>).
            Enter the 6-digit One-Time Passcode (OTP) valid for 5 minutes.
        </div>

        <?php if (SHOW_DEMO_OTP && !empty($pending['demo_otp'])): ?>
            <div class="otp-banner">
                <small>Verification Code (Demo Mode 2FA)</small>
                <div class="otp-code-display"><?= e($pending['demo_otp']) ?></div>
            </div>
        <?php else: ?>
            <div class="otp-banner" style="border-style:solid;">
                <small>Production 2FA Enabled</small>
                <div style="font-size:0.84rem; color:#e2e8f0; margin-top:4px;">
                    <?php if (!empty($pending['otp_sent'])): ?>
                        We sent a 6-digit code to <strong><?= e($pending['email']) ?></strong>.
                    <?php else: ?>
                        Email/SMS OTP delivery is not configured on this server yet. Contact the Owner or configure SMTP/SMS in <code>.env</code>.
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert-err"><i class="fa-solid fa-circle-exclamation"></i> <?= e($error) ?></div>
        <?php endif; ?>
        <?php if (!empty($info)): ?>
            <div class="alert-ok"><i class="fa-solid fa-circle-check"></i> <?= e($info) ?></div>
        <?php endif; ?>

        <form method="POST" action="<?= BASE_URL ?>/modules/auth/verify_2fa.php" autocomplete="off">
            <?= csrfField() ?>
            <label for="otp_code" class="form-label">Enter 6-Digit Code</label>
            <input type="text" id="otp_code" name="otp_code" class="otp-input" maxlength="6" inputmode="numeric" pattern="[0-9]{6}" placeholder="000000" required autofocus>
            <button type="submit" class="btn-verify"><i class="fa-solid fa-lock-open"></i> Verify &amp; Sign In</button>
        </form>

        <form method="POST" action="<?= BASE_URL ?>/modules/auth/verify_2fa.php">
            <?= csrfField() ?>
            <input type="hidden" name="resend_otp" value="1">
            <button type="submit" class="btn-secondary-link"><i class="fa-solid fa-rotate-right"></i> Resend New Code</button>
        </form>

        <a href="<?= BASE_URL ?>/modules/auth/logout.php" class="back-link">&larr; Cancel and return to Login</a>
    </div>
</body>
</html>
