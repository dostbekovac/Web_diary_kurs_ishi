<?php
require_once 'User.php';

class AdminUser extends User {
    private $pdo;

    public function __construct($pdo) {
        parent::__construct($pdo);
        $this->pdo = $pdo;
    }

    // --- ISTALGAN FOYDALANUVCHI YOZUVINI O'CHIRISH ---
    public function deleteAnyDiary($diary_id) {
        $stmt = $this->pdo->prepare("DELETE FROM diaries WHERE id = ?");
        $stmt->execute([$diary_id]);
        return $stmt->rowCount() > 0;
    }

    // --- ISTALGAN FOYDALANUVCHI ESLATMASINI O'CHIRISH ---
    public function deleteAnyNote($note_id) {
        $stmt = $this->pdo->prepare("DELETE FROM notes WHERE id = ?");
        $stmt->execute([$note_id]);
        return $stmt->rowCount() > 0;
    }

    // --- BARCHA FOYDALANUVCHILARNI KO'RISH ---
    public function getAllUsers() {
        $stmt = $this->pdo->prepare(
            "SELECT id, fullname, email, role, created_at 
             FROM users 
             ORDER BY created_at DESC"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // --- FOYDALANUVCHINI O'CHIRISH ---
    public function deleteUser($user_id) {
        $stmt = $this->pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
        $stmt->execute([$user_id]);
        return $stmt->rowCount() > 0;
    }

    // --- UMUMIY STATISTIKA ---
    public function getStats() {
        $stats = [];

        $stmt = $this->pdo->prepare("SELECT COUNT(*) as total FROM users");
        $stmt->execute();
        $stats['total_users'] = $stmt->fetch()['total'];

        $stmt = $this->pdo->prepare("SELECT COUNT(*) as total FROM diaries");
        $stmt->execute();
        $stats['total_diaries'] = $stmt->fetch()['total'];

        $stmt = $this->pdo->prepare("SELECT COUNT(*) as total FROM notes");
        $stmt->execute();
        $stats['total_notes'] = $stmt->fetch()['total'];

        return $stats;
    }

    // --- ADMIN EKANLIGINI TEKSHIRISH ---
    public function isAdmin() {
        return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    }
}