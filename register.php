<?php
session_start();

require_once 'config/db.php';
require_once 'classes/User.php';
require_once 'includes/captcha.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Xavfsizlik xatosi! Sahifani yangilang.';
    } else {
        $fullname = trim($_POST['fullname'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';
        $captcha  = $_POST['captcha'] ?? '';

        if (empty($fullname) || empty($email) || empty($password) || empty($confirm)) {
            $error = 'Barcha maydonlarni to\'ldiring!';
        } elseif (strlen($fullname) < 3) {
            $error = 'Ism kamida 3 ta harfdan iborat bo\'lishi kerak!';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Email formati noto\'g\'ri!';
        } elseif (strlen($password) < 6) {
            $error = 'Parol kamida 6 ta belgidan iborat bo\'lishi kerak!';
        } elseif ($password !== $confirm) {
            $error = 'Parollar mos kelmadi!';
        } else {
            $captchaResult = checkCaptcha($captcha);
            if (!$captchaResult['success']) {
                $error = $captchaResult['message'];
                generateCaptcha();
            } else {
                $userObj = new User($pdo);
                $result  = $userObj->register($fullname, $email, $password);

                if ($result['success']) {
                    $success = $result['message'];
                    generateCaptcha();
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
        <h2><span class="material-symbols-outlined">assignment</span> Ro'yxatdan o'tish</h2>

        <?php if ($error): ?>
            <div class="alert alert-error"><span class="material-symbols-outlined">cancel</span> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <span class="material-symbols-outlined">check_circle</span> <?= htmlspecialchars($success) ?>
                <a href="login.php">Kirish</a>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php">
            <input type="hidden" name="csrf_token" 
                   value="<?= $_SESSION['csrf_token'] ?>">

            <div class="form-group">
                <label><span class="material-symbols-outlined">person</span> To'liq ism</label>
                <input type="text" name="fullname" 
                       value="<?= htmlspecialchars($_POST['fullname'] ?? '') ?>"
                       placeholder="Ismingizni kiriting" required>
            </div>

            <div class="form-group">
                <label><span class="material-symbols-outlined">email</span> Email</label>
                <input type="email" name="email" 
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                       placeholder="Email manzilingiz" required>
            </div>

            <div class="form-group">
                <label><span class="material-symbols-outlined">lock</span> Parol</label>
                <input type="password" name="password" id="reg_password" placeholder="Kamida 8 ta belgi" oninput="checkPasswordStrength(this.value)" required>

                <div class="password-requirements" id="pass-req">
                <p class="req-title">Parol talablari:</p>
                <ul>
                    <li id="req-length"  class="req">&#x2717; Kamida 8 ta belgi</li>
                    <li id="req-upper"   class="req">&#x2717; Kamida 1 ta katta harf (A-Z)</li>
                    <li id="req-lower"   class="req">&#x2717; Kamida 1 ta kichik harf (a-z)</li>
                    <li id="req-number"  class="req">&#x2717; Kamida 1 ta raqam (0-9)</li>
                    <li id="req-special" class="req">&#x2717; Kamida 1 ta maxsus belgi (!@#$%)</li>
                </ul>
                </div>
            </div>

            <div class="form-group">
                <label><span class="material-symbols-outlined">lock</span> Parolni tasdiqlang</label>
                <input type="password" name="confirm_password" 
                       placeholder="Parolni qayta kiriting" required>
            </div>

            <?= showCaptcha() ?>

            <button type="submit" class="btn-primary">
                <span class="material-symbols-outlined">assignment</span> Ro'yxatdan o'tish
            </button>

            <p class="auth-link">
                Akkauntingiz bormi? <a href="login.php">Kirish</a>
            </p>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
