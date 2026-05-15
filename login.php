<?php
session_start();

require_once 'config/db.php';
require_once 'classes/User.php';
require_once 'includes/captcha.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Xavfsizlik xatosi! Sahifani yangilang.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);
        $captcha  = $_POST['captcha'] ?? '';

        if (empty($email) || empty($password)) {
            $error = 'Barcha maydonlarni to\'ldiring!';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Email formati noto\'g\'ri!';
        } else {
            $captchaResult = checkCaptcha($captcha);
            if (!$captchaResult['success']) {
                $error = $captchaResult['message'];
                generateCaptcha();
            } else {
                $userObj = new User($pdo);
                $result  = $userObj->login($email, $password, $remember);

                if ($result['success']) {
                    header('Location: dashboard.php');
                    exit;
                } else {
                    $error = $result['message'];
                    generateCaptcha();
                }
            }
        }
    }
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!isset($_SESSION['captcha_question'])) {
    generateCaptcha();
}

require_once 'includes/header.php';
?>

<div class="auth-container">
    <div class="auth-box">
        <h2><span class="material-symbols-outlined">key</span> Tizimga kirish</h2>

        <?php if (isset($_GET['timeout'])): ?>
            <div class="alert alert-error">
                <span class="material-symbols-outlined">schedule</span> Sessiya muddati tugadi. Qayta kiring!
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error"><span class="material-symbols-outlined">cancel</span> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <input type="hidden" name="csrf_token"
                   value="<?= $_SESSION['csrf_token'] ?>">

            <div class="form-group">
                <label><span class="material-symbols-outlined">email</span> Email</label>
                <input type="email" name="email"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                       placeholder="Email manzilingiz" required>
            </div>

            <div class="form-group">
                <label><span class="material-symbols-outlined">lock</span> Parol</label>
                <input type="password" name="password"
                       placeholder="Parolingiz" required>
            </div>

            <div class="form-group checkbox-group">
                <label>
                    <input type="checkbox" name="remember">
                    <span class="material-symbols-outlined">calendar_month</span> Meni eslab qol (7 kun)
                </label>
            </div>

            <?= showCaptcha() ?>

            <button type="submit" class="btn-primary">
                <span class="material-symbols-outlined">key</span> Kirish
            </button>

            <p class="auth-link">
                Akkauntingiz yo'qmi? 
                <a href="register.php">Ro'yxatdan o'tish</a>
            </p>

            <p class="auth-link">
                <a href="forgot_password.php"><span class="material-symbols-outlined">help</span> Parolni unutdingizmi?</a>
            </p>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
