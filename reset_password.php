<?php
session_start();
require_once 'config/db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error   = '';
$success = '';
$token   = trim($_GET['token'] ?? '');
$valid   = false;
$user    = null;

if (!empty($token)) {
    $stmt = $pdo->prepare(
        "SELECT id, fullname, email FROM users 
         WHERE reset_token = ? AND reset_expires > NOW()"
    );
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    if ($user) $valid = true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Xavfsizlik xatosi!';
    } else {
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        $passErrors = validatePassword($password);

        if (!empty($passErrors)) {
            $error = implode(' ', $passErrors);
        } elseif ($password !== $confirm) {
            $error = 'Parollar mos kelmadi!';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare(
                "UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?"
            );
            $stmt->execute([$hash, $user['id']]);
            $success = 'Parolingiz muvaffaqiyatli yangilandi!';
            $valid   = false;
        }
    }
}

function validatePassword($password) {
    $errors = [];
    if (strlen($password) < 8)             $errors[] = 'Kamida 8 ta belgi bo\'lishi kerak.';
    if (!preg_match('/[A-Z]/', $password)) $errors[] = 'Kamida 1 ta katta harf kerak.';
    if (!preg_match('/[a-z]/', $password)) $errors[] = 'Kamida 1 ta kichik harf kerak.';
    if (!preg_match('/[0-9]/', $password)) $errors[] = 'Kamida 1 ta raqam kerak.';
    if (!preg_match('/[\W_]/',  $password)) $errors[] = 'Kamida 1 ta maxsus belgi kerak (!@#$%).';
    return $errors;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once 'includes/header.php';
?>

<div class="auth-container">
    <div class="auth-box">
        <h2><span class="material-symbols-outlined">lock_reset</span> Yangi Parol O'rnatish</h2>

        <?php if ($error): ?>
            <div class="alert alert-error"><span class="material-symbols-outlined">cancel</span> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success">
                <span class="material-symbols-outlined">check_circle</span> <?= htmlspecialchars($success) ?>
                <br><a href="login.php">Kirish sahifasiga o'tish →</a>
            </div>
        <?php elseif (!$valid && !$success): ?>
            <div class="alert alert-error">
                <span class="material-symbols-outlined">cancel</span> Havola yaroqsiz yoki muddati o'tgan. 
                <a href="forgot_password.php">Qayta so'rash</a>
            </div>
        <?php endif; ?>

        <?php if ($valid): ?>
        <p class="auth-desc">Salom, <strong><?= htmlspecialchars($user['fullname']) ?></strong>! Yangi parol kiriting.</p>

        <form method="POST" action="reset_password.php?token=<?= htmlspecialchars($token) ?>">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

            <div class="form-group">
                <label><span class="material-symbols-outlined">lock</span> Yangi parol</label>
                <input type="password" name="password" id="new_password"
                       placeholder="Yangi parolni kiriting"
                       oninput="checkPasswordStrength(this.value)" required>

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

            <button type="submit" class="btn-primary" style="width:100%">
                <span class="material-symbols-outlined">lock_reset</span> Parolni yangilash
            </button>
        </form>
        <?php endif; ?>

        <p class="auth-link"><a href="login.php">← Kirish sahifasiga qaytish</a></p>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
