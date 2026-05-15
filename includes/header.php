<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$base = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http')
        . '://' . $_SERVER['HTTP_HOST'] . '/diary_app';

if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['last_activity']) &&
        (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
        session_unset();
        session_destroy();
        header('Location: ' . $base . '/login.php?timeout=1');
        exit;
    }
    $_SESSION['last_activity'] = time();
}

if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_token'])) {
    require_once __DIR__ . '/../config/db.php';
    require_once __DIR__ . '/../classes/User.php';
    $userObj = new User($pdo);
    $userObj->loginByToken($_COOKIE['remember_token']);
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="uz" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shaxsiy Kundalik</title>
    <link rel="icon" type="image/svg+xml" href="<?= $base ?>/favicon.svg">
    <link rel="stylesheet" href="<?= $base ?>/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" rel="stylesheet">
    <style>
        .material-symbols-outlined {
            font-family: 'Material Symbols Outlined';
            font-weight: normal;
            font-style: normal;
            font-size: 1.1em;
            line-height: 1;
            letter-spacing: normal;
            text-transform: none;
            display: inline-block;
            white-space: nowrap;
            word-wrap: normal;
            direction: ltr;
            -webkit-font-feature-settings: 'liga';
            font-feature-settings: 'liga';
            -webkit-font-smoothing: antialiased;
            vertical-align: middle;
        }
    </style>
</head>
<body>

<header class="main-header">
    <div class="container">
        <div class="logo">
            <a href="<?= $base ?>/index.php"><span class="material-symbols-outlined">menu_book</span> Kundalik</a>
        </div>

        <nav class="main-nav">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="<?= $base ?>/dashboard.php"
                   class="<?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
                   <span class="material-symbols-outlined">home</span> Kabinet
                </a>
                <a href="<?= $base ?>/diary.php"
                   class="<?= $current_page === 'diary.php' ? 'active' : '' ?>">
                   <span class="material-symbols-outlined">auto_stories</span> Kundalik
                </a>
                <a href="<?= $base ?>/notes.php"
                   class="<?= $current_page === 'notes.php' ? 'active' : '' ?>">
                   <span class="material-symbols-outlined">edit_note</span> Eslatmalar
                </a>
                <a href="<?= $base ?>/profile.php"
                   class="<?= $current_page === 'profile.php' ? 'active' : '' ?>">
                   <span class="material-symbols-outlined">settings</span> Profil
                </a>
                <a href="<?= $base ?>/logout.php" class="btn-logout"><span class="material-symbols-outlined">logout</span> Chiqish</a>
            <?php else: ?>
                <a href="<?= $base ?>/index.php"
                   class="<?= $current_page === 'index.php' ? 'active' : '' ?>">
                   <span class="material-symbols-outlined">home</span> Bosh sahifa
                </a>
                <a href="<?= $base ?>/login.php"
                   class="<?= $current_page === 'login.php' ? 'active' : '' ?>">
                   <span class="material-symbols-outlined">key</span> Kirish
                </a>
                <a href="<?= $base ?>/register.php"
                   class="<?= $current_page === 'register.php' ? 'active' : '' ?>">
                   <span class="material-symbols-outlined">assignment</span> Ro'yxatdan o'tish
                </a>
            <?php endif; ?>

            <button id="theme-toggle" class="theme-btn" onclick="toggleTheme()" title="Dark/Light rejim">
                <span id="theme-icon" class="material-symbols-outlined">dark_mode</span>
            </button>
        </nav>
    </div>
</header>

<main class="main-content">
    <div class="container">

<script>
    (function() {
        const saved = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-theme', saved);
        document.addEventListener('DOMContentLoaded', function() {
            const icon = document.getElementById('theme-icon');
            if (icon) icon.textContent = saved === 'dark' ? 'light_mode' : 'dark_mode';
        });
    })();

    function toggleTheme() {
        const html    = document.documentElement;
        const current = html.getAttribute('data-theme');
        const next    = current === 'dark' ? 'light' : 'dark';
        const icon    = document.getElementById('theme-icon');
        html.setAttribute('data-theme', next);
        localStorage.setItem('theme', next);
        icon.textContent = next === 'dark' ? 'light_mode' : 'dark_mode';
    }
</script>
