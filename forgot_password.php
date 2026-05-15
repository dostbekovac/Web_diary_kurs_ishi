<?php
session_start();
require_once 'config/db.php';
require_once 'includes/captcha.php';
require_once 'includes/mailer.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Xavfsizlik xatosi!';
    } else {
        $email = trim($_POST['email'] ?? '');

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'To\'g\'ri email kiriting!';
        } else {
            $stmt = $pdo->prepare("SELECT id, fullname FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user) {
                // Token yaratish
                $token   = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', time() + 3600);

                $stmt = $pdo->prepare(
                    "UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?"
                );
                $stmt->execute([$token, $expires, $user['id']]);

                $reset_link = "http://" . $_SERVER['HTTP_HOST'] . "/diary_app/reset_password.php?token=$token";

                // Haqiqiy email yuborish
                $result = sendResetEmail($email, $user['fullname'], $reset_link);

                if ($result['success']) {
                    $success = 'Emailingizga parolni tiklash havolasi yuborildi! Spam papkasini ham tekshiring.';
                } else {
                    // Email yuborishda xato — havolani ko'rsatamiz (faqat local uchun)
                    $success = 'Email yuborishda xato yuz berdi. Havola: <a href="' . $reset_link . '">' . $reset_link . '</a>';
                }
            } else {
                // Xavfsizlik uchun bir xil xabar — email bazada yo'q bo'lsa ham
                $success = 'Agar bu email tizimda ro\'yxatdan o\'tgan bo\'lsa, tiklash havolasi yuboriladi!';
            }
        }
    }
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once 'includes/header.php';
?>

<div class="auth-container">
    <div class="auth-box">
        <h2>🔑 Parolni Unutdingizmi?</h2>
        <p class="auth-desc">
            Emailingizni kiriting, parolni tiklash havolasi yuboramiz.
        </p>

        <?php if ($error): ?>
            <div class="alert alert-error">❌ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">✅ <?= $success ?></div>
        <?php endif; ?>

        <?php if (!$success): ?>
        <form method="POST" action="forgot_password.php">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

            <div class="form-group">
                <label>📧 Email</label>
                <input type="email" name="email"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                       placeholder="Email manzilingiz" required>
            </div>

            <button type="submit" class="btn-primary" style="width:100%">
                📨 Havola yuborish
            </button>
        </form>
        <?php endif; ?>

        <p class="auth-link">
            <a href="login.php">← Kirish sahifasiga qaytish</a>
        </p>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>