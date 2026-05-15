<?php
session_start();

require_once 'config/db.php';
require_once 'classes/Note.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$noteObj = new Note($pdo, $user_id);

$error   = '';
$success = '';
$action  = $_GET['action'] ?? 'list';
$id      = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Xavfsizlik xatosi!';
    } else {
        $post_action = $_POST['form_action'] ?? 'save';

        if ($post_action === 'markdone') {
            $note_id = (int)($_POST['note_id'] ?? 0);
            if ($noteObj->markDone($note_id)) {
                $success = 'Eslatma bajarildi deb belgilandi!';
            } else {
                $error = 'Xato yuz berdi!';
            }
        } else {
            $title     = trim($_POST['title'] ?? '');
            $content   = trim($_POST['content'] ?? '');
            $priority  = $_POST['priority'] ?? 'medium';
            $remind_at = !empty($_POST['remind_at']) ? $_POST['remind_at'] : null;
            $post_id   = (int)($_POST['id'] ?? 0);

            if ($remind_at && strtotime($remind_at) <= time()) {
                $error = 'Eslatish vaqti kelajakdagi vaqt bo\'lishi kerak!';
            } elseif (empty($title) || empty($content)) {
                $error = 'Sarlavha va matn bo\'sh bo\'lmasin!';
            } elseif (strlen($title) < 3) {
                $error = 'Sarlavha kamida 3 ta harfdan iborat bo\'lsin!';
            } elseif (!in_array($priority, ['low', 'medium', 'high'])) {
                $error = 'Noto\'g\'ri prioritet!';
            } else {
                if ($post_id > 0) {
                    $result = $noteObj->update($post_id, $title, $content, $priority, $remind_at);
                    $success = $result ? 'Eslatma tahrirlandi!' : '';
                    $error   = $result ? '' : 'Tahrirlashda xato!';
                    if ($result) $action = 'list';
                } else {
                    $result = $noteObj->save($title, $content, $priority, $remind_at);
                    $success = $result ? 'Yangi eslatma saqlandi!' : '';
                    $error   = $result ? '' : 'Saqlashda xato!';
                    if ($result) $action = 'list';
                }
            }
        }
    }
}

if ($action === 'delete' && $id > 0) {
    if (!isset($_GET['csrf']) || $_GET['csrf'] !== $_SESSION['csrf_token']) {
        $error = 'Xavfsizlik xatosi!';
    } else {
        $result  = $noteObj->delete($id);
        $success = $result ? 'Eslatma o\'chirildi!' : '';
        $error   = $result ? '' : 'O\'chirishda xato!';
        $action  = 'list';
    }
}

$editData = null;
if ($action === 'edit' && $id > 0) {
    $editData = $noteObj->getOne($id);
    if (!$editData) { $error = 'Eslatma topilmadi!'; $action = 'list'; }
}

$page     = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$keyword  = trim($_GET['search'] ?? '');
$priority = trim($_GET['priority'] ?? '');

$totalPages = $noteObj->getTotalPages(6);

if ($keyword !== '') {
    $notes = $noteObj->search($keyword);
} elseif ($priority !== '') {
    $notes = $noteObj->filterByPriority($priority);
} else {
    $notes = $noteObj->getPaginated($page, 6);
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$priorityLabels = [
    'high'   => ['label' => '<span class="material-symbols-outlined">circle</span> Yuqori',  'class' => 'high'],
    'medium' => ['label' => '<span class="material-symbols-outlined">circle</span> O\'rta',  'class' => 'medium'],
    'low'    => ['label' => '<span class="material-symbols-outlined">circle</span> Past',    'class' => 'low'],
];

$now = date('Y-m-d\TH:i');

require_once 'includes/header.php';
?>

<div class="page-header">
    <h2><span class="material-symbols-outlined">edit_note</span> Eslatmalar</h2>
    <?php if ($action === 'list'): ?>
        <a href="notes.php?action=add" class="btn-primary"><span class="material-symbols-outlined">push_pin</span> Yangi eslatma</a>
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
    <h3><span class="material-symbols-outlined"><?= $action === 'edit' ? 'edit' : 'push_pin' ?></span> <?= $action === 'edit' ? 'Eslatmani tahrirlash' : 'Yangi eslatma' ?></h3>

    <form method="POST" action="notes.php">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <input type="hidden" name="form_action" value="save">
        <?php if ($action === 'edit'): ?>
            <input type="hidden" name="id" value="<?= $editData['id'] ?>">
        <?php endif; ?>

        <div class="form-group">
            <label><span class="material-symbols-outlined">push_pin</span> Sarlavha</label>
            <input type="text" name="title"
                   value="<?= htmlspecialchars($editData['title'] ?? $_POST['title'] ?? '') ?>"
                   placeholder="Eslatma sarlavhasi..." required>
        </div>

        <div class="form-group">
            <label><span class="material-symbols-outlined">edit_note</span> Matn</label>
            <textarea name="content" rows="5"
                      placeholder="Eslatma tafsilotlari..." required><?=
                htmlspecialchars($editData['content'] ?? $_POST['content'] ?? '')
            ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label><span class="material-symbols-outlined">bolt</span> Prioritet</label>
                <select name="priority">
                    <?php foreach ($priorityLabels as $val => $info): ?>
                        <option value="<?= $val ?>"
                            <?= ($editData['priority'] ?? 'medium') === $val ? 'selected' : '' ?>>
                            <?= strip_tags($info['label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label><span class="material-symbols-outlined">schedule</span> Eslatish vaqti</label>
                <input type="datetime-local"
                       name="remind_at"
                       id="remind_at"
                       min="<?= $now ?>"
                       value="<?= htmlspecialchars(
                           isset($editData['remind_at']) && $editData['remind_at']
                           ? str_replace(' ', 'T', $editData['remind_at'])
                           : ''
                       ) ?>">
                <small style="color:var(--text-light)">
                    <span class="material-symbols-outlined" style="font-size:0.9em">warning</span> Faqat kelajakdagi vaqt tanlanishi mumkin
                </small>
            </div>
            <div class="form-group">
            <label><span class="material-symbols-outlined">push_pin</span> Hujjat uchun</label>
            <input type="file" name="title"
                   value="<?= htmlspecialchars($editData['title'] ?? $_POST['title'] ?? '') ?>" required>
        </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn-primary">
                <span class="material-symbols-outlined"><?= $action === 'edit' ? 'save' : 'push_pin' ?></span>
                <?= $action === 'edit' ? 'Saqlash' : 'Eslatma qo\'shish' ?>
            </button>
            <a href="notes.php" class="btn-secondary"><span class="material-symbols-outlined">close</span> Bekor qilish</a>
        </div>
    </form>
</div>

<script>
    setInterval(() => {
        const input = document.getElementById('remind_at');
        if (input) {
            const now = new Date();
            now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
            input.min = now.toISOString().slice(0, 16);
        }
    }, 1000);
</script>

<?php else: ?>

<div class="search-box">
    <form method="GET" action="notes.php">
        <input type="text" name="search"
               value="<?= htmlspecialchars($keyword) ?>"
               placeholder="Eslatmalardan qidirish...">
        <select name="priority">
            <option value="">Barcha prioritet</option>
            <?php foreach ($priorityLabels as $val => $info): ?>
                <option value="<?= $val ?>" <?= $priority === $val ? 'selected' : '' ?>>
                    <?= strip_tags($info['label']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn-primary"><span class="material-symbols-outlined">search</span> Qidirish</button>
        <?php if ($keyword || $priority): ?>
            <a href="notes.php" class="btn-secondary">Tozalash</a>
        <?php endif; ?>
    </form>
</div>

<?php if (empty($notes)): ?>
    <div class="empty-state">
        <p><span class="material-symbols-outlined">inbox</span> <?= $keyword ? 'Hech narsa topilmadi.' : 'Hali eslatma yo\'q.' ?></p>
        <?php if (!$keyword): ?>
            <a href="notes.php?action=add" class="btn-primary"><span class="material-symbols-outlined">push_pin</span> Birinchi eslatmani qo'shing</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <?php if ($keyword): ?>
        <p class="search-result">
            <span class="material-symbols-outlined">search</span> "<strong><?= htmlspecialchars($keyword) ?></strong>"
            bo'yicha <?= count($notes) ?> ta natija topildi.
        </p>
    <?php endif; ?>

    <div class="notes-grid">
        <?php foreach ($notes as $note): ?>
        <div class="note-card <?= $note['is_done'] ? 'done' : '' ?>">
            <div class="note-card-header">
                <span class="priority-badge <?= $priorityLabels[$note['priority']]['class'] ?>">
                    <?= $priorityLabels[$note['priority']]['label'] ?>
                </span>
                <?php if ($note['is_done']): ?>
                    <span class="done-badge"><span class="material-symbols-outlined">task_alt</span> Bajarildi</span>
                <?php endif; ?>
            </div>

            <h3 class="note-title <?= $note['is_done'] ? 'strikethrough' : '' ?>">
                <?= htmlspecialchars($note['title']) ?>
            </h3>

            <p class="note-preview">
                <?= htmlspecialchars(
                    strlen($note['content']) > 120
                    ? substr($note['content'], 0, 120) . '...'
                    : $note['content']
                ) ?>
            </p>

            <?php if ($note['remind_at']): ?>
                <p class="remind-time">
                    <span class="material-symbols-outlined">schedule</span> <?= htmlspecialchars(
                        date('d.m.Y H:i', strtotime($note['remind_at']))
                    ) ?>
                </p>
            <?php endif; ?>

            <div class="note-footer">
                <span class="note-date">
                    <span class="material-symbols-outlined">calendar_today</span> <?= date('d.m.Y', strtotime($note['created_at'])) ?>
                </span>
                <div class="note-actions">
                    <?php if (!$note['is_done']): ?>
                    <form method="POST" action="notes.php" style="display:inline">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <input type="hidden" name="form_action" value="markdone">
                        <input type="hidden" name="note_id" value="<?= $note['id'] ?>">
                        <button type="submit" class="btn-sm green"><span class="material-symbols-outlined">task_alt</span> Bajarildi</button>
                    </form>
                    <?php endif; ?>
                    <a href="notes.php?action=edit&id=<?= $note['id'] ?>"
                       class="btn-sm blue"><span class="material-symbols-outlined">edit</span> Tahrirlash</a>
                    <a href="notes.php?action=delete&id=<?= $note['id'] ?>&csrf=<?= $_SESSION['csrf_token'] ?>"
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
    $baseUrl = 'notes.php';
    $params = [];
    if ($keyword !== '') $params[] = 'search=' . urlencode($keyword);
    if ($priority !== '') $params[] = 'priority=' . urlencode($priority);
    if (!empty($params)) $baseUrl .= '?' . implode('&', $params);
    showPagination($page, $totalPages, $baseUrl);
?>

<?php require_once 'includes/footer.php'; ?>
