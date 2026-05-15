<?php
session_start();

require_once 'config/db.php';
require_once 'classes/Diary.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id  = $_SESSION['user_id'];
$diaryObj = new Diary($pdo, $user_id);

$error   = '';
$success = '';
$action  = $_GET['action'] ?? 'list';
$id      = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Xavfsizlik xatosi!';
    } else {
        $title      = trim($_POST['title'] ?? '');
        $content    = trim($_POST['content'] ?? '');
        $mood       = $_POST['mood'] ?? 'neutral';
        $is_private = isset($_POST['is_private']) ? 1 : 0;
        $post_id    = (int)($_POST['id'] ?? 0);

        if (empty($title) || empty($content)) {
            $error = 'Sarlavha va matn bo\'sh bo\'lmasin!';
        } elseif (strlen($title) < 3) {
            $error = 'Sarlavha kamida 3 ta harfdan iborat bo\'lsin!';
        } elseif (!in_array($mood, ['happy','sad','neutral','angry','excited'])) {
            $error = 'Noto\'g\'ri kayfiyat tanlandi!';
        } else {
            if ($post_id > 0) {
                $result = $diaryObj->update($post_id, $title, $content, $mood, $is_private);
                if ($result) {
                    $success = 'Yozuv muvaffaqiyatli tahrirlandi!';
                    $action  = 'list';
                } else {
                    $error = 'Tahrirlashda xato yuz berdi!';
                }
            } else {
                $result = $diaryObj->save($title, $content, $mood, $is_private);
                if ($result) {
                    $success = 'Yangi yozuv muvaffaqiyatli saqlandi!';
                    $action  = 'list';
                } else {
                    $error = 'Saqlashda xato yuz berdi!';
                }
            }
        }
    }
}

if ($action === 'delete' && $id > 0) {
    if (!isset($_GET['csrf']) || $_GET['csrf'] !== $_SESSION['csrf_token']) {
        $error = 'Xavfsizlik xatosi!';
    } else {
        $result = $diaryObj->delete($id);
        if ($result) {
            $success = 'Yozuv o\'chirildi!';
        } else {
            $error = 'O\'chirishda xato!';
        }
        $action = 'list';
    }
}

$editData = null;
if ($action === 'edit' && $id > 0) {
    $editData = $diaryObj->getOne($id);
    if (!$editData) {
        $error  = 'Yozuv topilmadi!';
        $action = 'list';
    }
}

$page    = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$keyword = trim($_GET['search'] ?? '');
$totalPages = $diaryObj->getTotalPages(6);

if ($keyword !== '') {
    $diaries = $diaryObj->search($keyword);
} else {
    $diaries = $diaryObj->getPaginated($page, 6);
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$moodIcons = [
    'happy'   => '<span class="material-symbols-outlined">sentiment_very_satisfied</span> Xursand',
    'sad'     => '<span class="material-symbols-outlined">sentiment_very_dissatisfied</span> Xafa',
    'neutral' => '<span class="material-symbols-outlined">sentiment_neutral</span> Oddiy',
    'angry'   => '<span class="material-symbols-outlined">mood_bad</span> G\'azablangan',
    'excited' => '<span class="material-symbols-outlined">sentiment_excited</span> Hayajonli',
];

require_once 'includes/header.php';
?>

<div class="page-header">
    <h2><span class="material-symbols-outlined">auto_stories</span> Kundalik Yozuvlar</h2>
    <?php if ($action === 'list'): ?>
    <a href="diary.php?action=add" class="btn-primary"><span class="material-symbols-outlined">edit</span> Yangi yozuv</a>
    <?php endif; ?>
</div>

<?php if ($error): ?>
    <div class="alert alert-error"><span class="material-symbols-outlined">cancel</span> <?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
    <div class="alert alert-success"><span class="material-symbols-outlined">check_circle</span> <?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>

<div class="form-container">
    <h3><span class="material-symbols-outlined">edit</span> <?= $action === 'edit' ? 'Yozuvni tahrirlash' : 'Yangi kundalik yozuv' ?></h3>

    <form method="POST" action="diary.php">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <?php if ($action === 'edit'): ?>
            <input type="hidden" name="id" value="<?= $editData['id'] ?>">
        <?php endif; ?>

        <div class="form-group">
            <label><span class="material-symbols-outlined">push_pin</span> Sarlavha</label>
            <input type="text" name="title"
                   value="<?= htmlspecialchars($editData['title'] ?? $_POST['title'] ?? '') ?>"
                   placeholder="Bugungi kun haqida..." required>
        </div>

        <div class="form-group">
            <label><span class="material-symbols-outlined">edit_note</span> Matn</label>
            <textarea name="content" rows="8"
                      placeholder="Bugun nima bo'ldi?..." required><?= 
                htmlspecialchars($editData['content'] ?? $_POST['content'] ?? '') 
            ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label><span class="material-symbols-outlined">sentiment_satisfied</span> Kayfiyat</label>
                <select name="mood">
                    <?php foreach ($moodIcons as $val => $label): ?>
                        <option value="<?= $val ?>"
                            <?= ($editData['mood'] ?? 'neutral') === $val ? 'selected' : '' ?>>
                            <?= strip_tags($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group checkbox-group">
                <label>
                    <input type="checkbox" name="is_private"
                        <?= ($editData['is_private'] ?? 1) ? 'checked' : '' ?>>
                    <span class="material-symbols-outlined">lock</span> Shaxsiy (faqat men ko'raman)
                </label>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn-primary">
                <span class="material-symbols-outlined"><?= $action === 'edit' ? 'save' : 'edit' ?></span>
                <?= $action === 'edit' ? 'Saqlash' : 'Yozuv qo\'shish' ?>
            </button>
            <a href="diary.php" class="btn-secondary"><span class="material-symbols-outlined">close</span> Bekor qilish</a>
        </div>
    </form>
</div>

<?php else: ?>

<div class="search-box">
    <form method="GET" action="diary.php">
        <input type="text" name="search"
               value="<?= htmlspecialchars($keyword) ?>"
               placeholder="Yozuvlardan qidirish...">
        <button type="submit" class="btn-primary"><span class="material-symbols-outlined">search</span> Qidirish</button>
        <?php if ($keyword): ?>
            <a href="diary.php" class="btn-secondary">Tozalash</a>
        <?php endif; ?>
    </form>
</div>

<?php if (empty($diaries)): ?>
    <div class="empty-state">
        <p><span class="material-symbols-outlined">inbox</span> <?= $keyword ? 'Hech narsa topilmadi.' : 'Hali yozuv yo\'q.' ?></p>
        <?php if (!$keyword): ?>
            <a href="diary.php?action=add" class="btn-primary"><span class="material-symbols-outlined">edit</span> Birinchi yozuvni qo'shing</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <?php if ($keyword): ?>
        <p class="search-result">
            <span class="material-symbols-outlined">search</span> "<strong><?= htmlspecialchars($keyword) ?></strong>" 
            bo'yicha <?= count($diaries) ?> ta natija topildi.
        </p>
    <?php endif; ?>

    <div class="diary-grid">
        <?php foreach ($diaries as $diary): ?>
        <div class="diary-card">
            <div class="diary-card-header">
                <span class="mood-badge">
                    <?= $moodIcons[$diary['mood']] ?? '<span class="material-symbols-outlined">sentiment_neutral</span> Oddiy' ?>
                </span>
                <?php if ($diary['is_private']): ?>
                    <span class="private-badge"><span class="material-symbols-outlined">lock</span></span>
                <?php endif; ?>
            </div>

            <h3 class="diary-title">
                <?= htmlspecialchars($diary['title']) ?>
            </h3>

            <p class="diary-preview">
                <?= htmlspecialchars(
                    strlen($diary['content']) > 150
                    ? substr($diary['content'], 0, 150) . '...'
                    : $diary['content']
                ) ?>
            </p>

            <div class="diary-footer">
                <span class="diary-date">
                    <span class="material-symbols-outlined">calendar_today</span> <?= Diary::formatDate($diary['created_at']) ?>
                </span>
                <div class="diary-actions">
                    <a href="diary.php?action=edit&id=<?= $diary['id'] ?>"
                       class="btn-sm blue"><span class="material-symbols-outlined">edit</span> Tahrirlash</a>
                    <a href="diary.php?action=delete&id=<?= $diary['id'] ?>&csrf=<?= $_SESSION['csrf_token'] ?>"
                       class="btn-sm red"
                       onclick="return confirm('Rostdan ham o\'chirmoqchimisiz?')">
                       <span class="material-symbols-outlined">delete</span> O'chirish
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php endif; ?>

<?php 
    require_once 'includes/pagination.php';
    $baseUrl = 'diary.php';
    if ($keyword !== '') {
        $baseUrl .= '?search=' . urlencode($keyword);
    }
    showPagination($page, $totalPages, $baseUrl);
?>

<?php require_once 'includes/footer.php'; ?>
