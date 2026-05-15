<?php
session_start();
require_once 'config/db.php';
require_once 'classes/User.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id  = $_SESSION['user_id'];
$userObj  = new User($pdo);
$userInfo = $userObj->getInfo($user_id);

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Xavfsizlik xatosi!';
    } else {
        $form_type = $_POST['form_type'] ?? '';

        if ($form_type === 'update_name') {
            $fullname = trim($_POST['fullname'] ?? '');
            if (strlen($fullname) < 3) {
                $error = 'Ism kamida 3 ta harfdan iborat bo\'lsin!';
            } else {
                $fullname = ucfirst(strtolower($fullname));
                $stmt = $pdo->prepare("UPDATE users SET fullname = ? WHERE id = ?");
                $stmt->execute([$fullname, $user_id]);
                $_SESSION['fullname'] = $fullname;
                $success = 'Ismingiz muvaffaqiyatli yangilandi!';
                $userInfo = $userObj->getInfo($user_id);
            }
        }

        if ($form_type === 'update_password') {
            $current  = $_POST['current_password'] ?? '';
            $new      = $_POST['new_password'] ?? '';
            $confirm  = $_POST['confirm_password'] ?? '';

            if (!password_verify($current, $userInfo['password'])) {
                $error = 'Joriy parol noto\'g\'ri!';
            } elseif ($new !== $confirm) {
                $error = 'Yangi parollar mos kelmadi!';
            } elseif (strlen($new) < 8 ||
                      !preg_match('/[A-Z]/', $new) ||
                      !preg_match('/[a-z]/', $new) ||
                      !preg_match('/[0-9]/', $new) ||
                      !preg_match('/[\W_]/', $new)) {
                $error = 'Parol talablarini bajaring!';
            } else {
                $hash = password_hash($new, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hash, $user_id]);
                $success = 'Parolingiz muvaffaqiyatli yangilandi!';
            }
        }
    }
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM diaries WHERE user_id = ?");
$stmt->execute([$user_id]);
$totalDiaries = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM notes WHERE user_id = ?");
$stmt->execute([$user_id]);
$totalNotes = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM notes WHERE user_id = ? AND is_done = 1");
$stmt->execute([$user_id]);
$donNotes = $stmt->fetch()['total'];

require_once 'includes/header.php';
?>

<div class="profile-page">

    <div class="profile-header">
        <div class="profile-avatar">
            <?= strtoupper(substr($userInfo['fullname'], 0, 1)) ?>
        </div>
        <div class="profile-info">
            <h2><?= htmlspecialchars(ucfirst($userInfo['fullname'])) ?></h2>
            <p><span class="material-symbols-outlined">email</span> <?= htmlspecialchars($userInfo['email']) ?></p>
            <p><span class="material-symbols-outlined">calendar_today</span> Ro'yxatdan o'tgan: <?= date('d.m.Y', strtotime($userInfo['created_at'])) ?></p>
        </div>
    </div>

    <div class="profile-stats">
        <div class="pstat-card">
            <h3><?= $totalDiaries ?></h3>
            <p><span class="material-symbols-outlined">auto_stories</span> Kundalik yozuvlar</p>
        </div>
        <div class="pstat-card">
            <h3><?= $totalNotes ?></h3>
            <p><span class="material-symbols-outlined">edit_note</span> Jami eslatmalar</p>
        </div>
        <div class="pstat-card">
            <h3><?= $donNotes ?></h3>
            <p><span class="material-symbols-outlined">task_alt</span> Bajarilgan eslatmalar</p>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error"><span class="material-symbols-outlined">cancel</span> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><span class="material-symbols-outlined">check_circle</span> <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <div class="profile-grid">

        <div class="profile-card">
            <h3><span class="material-symbols-outlined">person</span> Ismni o'zgartirish</h3>
            <form method="POST" action="profile.php">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="form_type" value="update_name">
                <div class="form-group">
                    <label>To'liq ism</label>
                    <input type="text" name="fullname"
                           value="<?= htmlspecialchars($userInfo['fullname']) ?>"
                           required>
                </div>
                <button type="submit" class="btn-primary"><span class="material-symbols-outlined">save</span> Saqlash</button>
            </form>
        </div>

        <div class="profile-card">
            <h3><span class="material-symbols-outlined">lock</span> Parolni o'zgartirish</h3>
            <form method="POST" action="profile.php">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="form_type" value="update_password">
                <div class="form-group">
                    <label>Joriy parol</label>
                    <input type="password" name="current_password"
                           placeholder="Joriy parolingiz" required>
                </div>
                <div class="form-group">
                    <label>Yangi parol</label>
                    <input type="password" name="new_password"
                           id="new_pass"
                           placeholder="Yangi parol"
                           oninput="checkPasswordStrength(this.value)"
                           required>
                    <div class="password-requirements" id="pass-req">
                        <p class="req-title">Parol talablari:</p>
                        <ul>
                            <li id="req-length"  class="req">&#x2717; Kamida 8 ta belgi</li>
                            <li id="req-upper"   class="req">&#x2717; Kamida 1 ta katta harf</li>
                            <li id="req-lower"   class="req">&#x2717; Kamida 1 ta kichik harf</li>
                            <li id="req-number"  class="req">&#x2717; Kamida 1 ta raqam</li>
                            <li id="req-special" class="req">&#x2717; Kamida 1 ta maxsus belgi</li>
                        </ul>
                    </div>
                </div>
                <div class="form-group">
                    <label>Parolni tasdiqlang</label>
                    <input type="password" name="confirm_password"
                           placeholder="Yangi parolni qayta kiriting" required>
                </div>
                <button type="submit" class="btn-primary"><span class="material-symbols-outlined">lock_reset</span> Yangilash</button>
            </form>
        </div>

    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
