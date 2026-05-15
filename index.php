<?php
session_start();

require_once 'config/db.php';
require_once 'classes/Diary.php';

// Agar login qilgan bo'lsa dashboard ga yo'naltirish
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

require_once 'includes/header.php';
?>

<!-- =============================================
     HERO SECTION
     ============================================= -->
<div class="hero-section">
    <div class="hero-content">
        <h1><span class="material-symbols-outlined">menu_book</span> Shaxsiy Kundalik</h1>
        <p class="hero-subtitle">
            Kundalik hayotingizni yozib boring, eslatmalarni boshqaring 
            va xotiralaringizni saqlang — xavfsiz va qulay tarzda.
        </p>
        <div class="hero-buttons">
            <a href="register.php" class="btn-primary btn-large">
                <span class="material-symbols-outlined">rocket_launch</span> Boshlash — Bepul
            </a>
            <a href="login.php" class="btn-secondary btn-large">
                <span class="material-symbols-outlined">key</span> Kirish
            </a>
        </div>
    </div>
    <div class="hero-image">
        <div class="hero-emoji">
            <span class="material-symbols-outlined" style="font-size:4rem">menu_book</span>
            <span class="material-symbols-outlined" style="font-size:4rem">auto_awesome</span>
        </div>
    </div>
</div>

<!-- =============================================
     XUSUSIYATLAR
     ============================================= -->
<div class="features-section">
    <h2><span class="material-symbols-outlined">lightbulb</span> Nima uchun bizni tanlaysiz?</h2>
    <div class="features-grid">

        <div class="feature-card">
            <div class="feature-icon"><span class="material-symbols-outlined">auto_stories</span></div>
            <h3>Kundalik Yozuvlar</h3>
            <p>
                Har kuni o'z his-tuyg'ularingizni yozib boring. 
                Kayfiyatingizni belgilang va xotiralarni saqlang.
            </p>
        </div>

        <div class="feature-card">
            <div class="feature-icon"><span class="material-symbols-outlined">edit_note</span></div>
            <h3>Eslatmalar</h3>
            <p>
                Muhim ishlarni eslatmalar orqali kuzating. 
                Prioritet belgilang va vaqtida bajaring.
            </p>
        </div>

        <div class="feature-card">
            <div class="feature-icon"><span class="material-symbols-outlined">lock</span></div>
            <h3>Xavfsizlik</h3>
            <p>
                Barcha ma'lumotlaringiz shifrlangan va 
                faqat siz ko'ra olasiz. Maxfiylik kafolatlangan.
            </p>
        </div>

        <div class="feature-card">
            <div class="feature-icon"><span class="material-symbols-outlined">search</span></div>
            <h3>Qidirish</h3>
            <p>
                Yozuvlaringiz orasidan tezda qidiring. 
                Kayfiyat va prioritet bo'yicha filter qiling.
            </p>
        </div>

        <div class="feature-card">
            <div class="feature-icon"><span class="material-symbols-outlined">sentiment_satisfied</span></div>
            <h3>Kayfiyat Kuzatish</h3>
            <p>
                Har kuni kayfiyatingizni belgilang va 
                emotsional holatingizdagi o'zgarishlarni kuzating.
            </p>
        </div>

        <div class="feature-card">
            <div class="feature-icon"><span class="material-symbols-outlined">schedule</span></div>
            <h3>Eslatish Vaqti</h3>
            <p>
                Muhim vazifalar uchun eslatish vaqtini belgilang 
                va hech narsani unutmang.
            </p>
        </div>

    </div>
</div>

<!-- =============================================
     STATISTIKA
     ============================================= -->
<div class="stats-section">
    <div class="stats-container">
        <?php
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
        $totalUsers = $stmt->fetch()['total'];

        $stmt = $pdo->query("SELECT COUNT(*) as total FROM diaries");
        $totalDiaries = $stmt->fetch()['total'];

        $stmt = $pdo->query("SELECT COUNT(*) as total FROM notes");
        $totalNotes = $stmt->fetch()['total'];
        ?>

        <div class="stat-item">
            <h3><?= $totalUsers ?>+</h3>
            <p><span class="material-symbols-outlined">person</span> Foydalanuvchilar</p>
        </div>
        <div class="stat-item">
            <h3><?= $totalDiaries ?>+</h3>
            <p><span class="material-symbols-outlined">auto_stories</span> Kundalik yozuvlar</p>
        </div>
        <div class="stat-item">
            <h3><?= $totalNotes ?>+</h3>
            <p><span class="material-symbols-outlined">edit_note</span> Eslatmalar</p>
        </div>
    </div>
</div>

<!-- =============================================
     CTA SECTION
     ============================================= -->
<div class="cta-section">
    <h2><span class="material-symbols-outlined">rocket_launch</span> Bugundan boshlang!</h2>
    <p>Ro'yxatdan o'ting va kundaligingizni yuritishni boshlang.</p>
    <a href="register.php" class="btn-primary btn-large">
        <span class="material-symbols-outlined">assignment</span> Ro'yxatdan o'tish — Bepul
    </a>
</div>

<?php require_once 'includes/footer.php'; ?>
