<?php
session_start();
require_once 'includes/header.php';
?>

<div class="error-page">
    <div class="error-content">
        <div class="error-emoji"><span class="material-symbols-outlined" style="font-size:5rem">search</span></div>
        <h1>404</h1>
        <h2>Sahifa topilmadi!</h2>
        <p>Siz qidirayotgan sahifa mavjud emas yoki o'chirilgan.</p>
        <div class="error-actions">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="<?= $base ?>/dashboard.php" class="btn-primary"><span class="material-symbols-outlined">home</span> Kabinetga qaytish</a>
            <?php else: ?>
                <a href="<?= $base ?>/index.php" class="btn-primary"><span class="material-symbols-outlined">home</span> Bosh sahifaga qaytish</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
