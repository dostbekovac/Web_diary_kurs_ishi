<?php
session_start();

require_once 'config/db.php';
require_once 'classes/User.php';
require_once 'classes/Diary.php';
require_once 'classes/Note.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

$userObj  = new User($pdo);
$diaryObj = new Diary($pdo, $user_id);
$noteObj  = new Note($pdo, $user_id);

$userInfo      = $userObj->getInfo($user_id);
$totalDiaries  = $diaryObj->countAll();
$totalNotes    = $noteObj->countAll();
$pendingNotes  = $noteObj->countPending();
$recentDiaries = $diaryObj->getRecentTitles();
$urgentNotes   = $noteObj->getHighPriorityTitles();

switch ($userInfo['role']) {
    case 'admin':
        $roleLabel = '<span class="material-symbols-outlined">settings</span> Administrator';
        $roleClass = 'role-admin';
        break;
    case 'user':
        $roleLabel = '<span class="material-symbols-outlined">person</span> ';
        $roleClass = 'role-user';
        break;
    default:
        $roleLabel = '<span class="material-symbols-outlined">help</span> Noma\'lum';
        $roleClass = 'role-unknown';
}

$moodIcons = [
    'happy'   => '<span class="material-symbols-outlined">sentiment_very_satisfied</span>',
    'sad'     => '<span class="material-symbols-outlined">sentiment_very_dissatisfied</span>',
    'neutral' => '<span class="material-symbols-outlined">sentiment_neutral</span>',
    'angry'   => '<span class="material-symbols-outlined">mood_bad</span>',
    'excited' => '<span class="material-symbols-outlined">sentiment_satisfied</span>',
];

require_once 'includes/header.php';
?>

<div class="dashboard">

    <div class="welcome-box">
        <h2><span class="material-symbols-outlined">waving_hand</span> Xush kelibsiz, 
            <?= htmlspecialchars(ucfirst($userInfo['fullname'])) ?>!
        </h2>
        <span class="role-badge <?= $roleClass ?>">
            <?= $roleLabel ?>
        </span>
        <p class="join-date">
            <span class="material-symbols-outlined">calendar_today</span> Ro'yxatdan o'tgan: 
            <?= Diary::formatDate($userInfo['created_at']) ?>
        </p>
    </div>

    <div class="stats-grid">
        <div class="stat-card blue">
            <div class="stat-icon"><span class="material-symbols-outlined">auto_stories</span></div>
            <div class="stat-info">
                <h3><?= $totalDiaries ?></h3>
                <p>Kundalik yozuvlar</p>
            </div>
            <a href="diary.php" class="stat-link">Ko'rish →</a>
        </div>

        <div class="stat-card green">
            <div class="stat-icon"><span class="material-symbols-outlined">edit_note</span></div>
            <div class="stat-info">
                <h3><?= $totalNotes ?></h3>
                <p>Jami eslatmalar</p>
            </div>
            <a href="notes.php" class="stat-link">Ko'rish →</a>
        </div>

        <div class="stat-card orange">
            <div class="stat-icon"><span class="material-symbols-outlined">hourglass_empty</span></div>
            <div class="stat-info">
                <h3><?= $pendingNotes ?></h3>
                <p>Bajarilmagan eslatmalar</p>
            </div>
            <a href="notes.php" class="stat-link">Ko'rish →</a>
        </div>
    </div>

    <div class="dashboard-grid">

        <div class="dashboard-card">
            <div class="card-header">
                <h3><span class="material-symbols-outlined">auto_stories</span> So'nggi kundalik yozuvlar</h3>
                <a href="diary.php" class="btn-sm">Hammasi</a>
            </div>
            <ul class="recent-list">
                <?php if (empty($recentDiaries)): ?>
                    <li class="empty-item">Hali yozuv yo'q. 
                        <a href="diary.php">Birinchisini yozing!</a>
                    </li>
                <?php else: ?>
                    <?php foreach ($recentDiaries as $item): ?>
                        <li>
                            <span class="mood-icon">
                                <?= $moodIcons[$item['mood']] ?? '<span class="material-symbols-outlined">sentiment_neutral</span>' ?>
                            </span>
                            <a href="diary.php?id=<?= $item['id'] ?>">
                                <?= htmlspecialchars($item['title']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>

        <div class="dashboard-card">
            <div class="card-header">
                <h3><span class="material-symbols-outlined">priority_high</span> Muhim eslatmalar</h3>
                <a href="notes.php" class="btn-sm">Hammasi</a>
            </div>
            <ul class="recent-list">
                <?php if (empty($urgentNotes)): ?>
                    <li class="empty-item">Muhim eslatma yo'q. 
                        <a href="notes.php">Qo'shish</a>
                    </li>
                <?php else: ?>
                    <?php foreach ($urgentNotes as $item): ?>
                        <li>
                            <span class="priority-badge high">Yuqori</span>
                            <a href="notes.php?id=<?= $item['id'] ?>">
                                <?= htmlspecialchars($item['title']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>

    </div>

    <div class="quick-actions">
        <h3><span class="material-symbols-outlined">bolt</span> Tezkor harakatlar</h3>
        <div class="action-buttons">
            <a href="diary.php?action=add" class="btn-action blue">
                <span class="material-symbols-outlined">edit</span> Yangi kundalik yoz
            </a>
            <a href="notes.php?action=add" class="btn-action green">
                <span class="material-symbols-outlined">push_pin</span> Yangi eslatma qo'sh
            </a>
            <?php if ($userInfo['role'] === 'admin'): ?>
            <a href="admin.php" class="btn-action red">
                <span class="material-symbols-outlined">settings</span> Admin panel
            </a>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php require_once 'includes/footer.php'; ?>
