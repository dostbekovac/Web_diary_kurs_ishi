<?php
class Diary {
    private $pdo;
    private $user_id;

    public function __construct($pdo, $user_id) {
        $this->pdo     = $pdo;
        $this->user_id = $user_id;
    }

    // --- SAQLASH (CREATE) ---
    public function save($title, $content, $mood, $is_private) {
        // Sarlavhani formatlash
        $title   = ucfirst(strtolower(trim($title)));
        // Tavsifni 500 belgiga qisqartirish
        $content = strlen($content) > 500 ? substr($content, 0, 500) : $content;

        $stmt = $this->pdo->prepare(
            "INSERT INTO diaries (user_id, title, content, mood, is_private) 
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([$this->user_id, $title, $content, $mood, $is_private]);
        return $stmt->rowCount() > 0;
    }

    // --- TAHRIRLASH (UPDATE) ---
    public function update($diary_id, $title, $content, $mood, $is_private) {
        $title   = ucfirst(strtolower(trim($title)));
        $content = strlen($content) > 500 ? substr($content, 0, 500) : $content;

        $stmt = $this->pdo->prepare(
            "UPDATE diaries 
             SET title = ?, content = ?, mood = ?, is_private = ?
             WHERE id = ? AND user_id = ?"
        );
        $stmt->execute([$title, $content, $mood, $is_private, $diary_id, $this->user_id]);
        return $stmt->rowCount() > 0;
    }

    // --- O'CHIRISH (DELETE) ---
    public function delete($diary_id) {
        $stmt = $this->pdo->prepare(
            "DELETE FROM diaries WHERE id = ? AND user_id = ?"
        );
        $stmt->execute([$diary_id, $this->user_id]);
        return $stmt->rowCount() > 0;
    }

    // --- BARCHASINI OLISH (READ ALL) ---
    public function getAll() {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM diaries 
             WHERE user_id = ? 
             ORDER BY created_at DESC"
        );
        $stmt->execute([$this->user_id]);
        return $stmt->fetchAll();
    }

    // --- BITTA YOZUVNI OLISH (READ ONE) ---
    public function getOne($diary_id) {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM diaries WHERE id = ? AND user_id = ?"
        );
        $stmt->execute([$diary_id, $this->user_id]);
        return $stmt->fetch();
    }

    // --- QIDIRISH (SEARCH) ---
    public function search($keyword) {
        $keyword = '%' . $keyword . '%';
        $stmt = $this->pdo->prepare(
            "SELECT * FROM diaries 
             WHERE user_id = ? AND (title LIKE ? OR content LIKE ?)
             ORDER BY created_at DESC"
        );
        $stmt->execute([$this->user_id, $keyword, $keyword]);
        return $stmt->fetchAll();
    }

    // --- JAMI YOZUVLAR SONI ---
    public function countAll() {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) as total FROM diaries WHERE user_id = ?"
        );
        $stmt->execute([$this->user_id]);
        return $stmt->fetch()['total'];
    }

    // --- KAYFIYAT BO'YICHA FILTER ---
    public function filterByMood($mood) {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM diaries 
             WHERE user_id = ? AND mood = ?
             ORDER BY created_at DESC"
        );
        $stmt->execute([$this->user_id, $mood]);
        return $stmt->fetchAll();
    }

    // --- MASSIV BILAN ISHLASH ---
    public function getRecentTitles() {
        $diaries = $this->getAll();

        // So'nggi 5 ta yozuv sarlavhalarini olish
        $recent = array_slice($diaries, 0, 5);

        // Sarlavhalarni formatlash
        $titles = array_map(function($d) {
            return [
                'id'    => $d['id'],
                'title' => strlen($d['title']) > 30 
                           ? substr($d['title'], 0, 30) . '...' 
                           : $d['title'],
                'mood'  => $d['mood']
            ];
        }, $recent);

        return $titles;
    }

    // --- FORMATDATE yordamchi funksiya ---
    public static function formatDate($datetime) {
        $months = [
            1=>'Yanvar', 2=>'Fevral', 3=>'Mart', 4=>'Aprel',
            5=>'May', 6=>'Iyun', 7=>'Iyul', 8=>'Avgust',
            9=>'Sentabr', 10=>'Oktabr', 11=>'Noyabr', 12=>'Dekabr'
        ];
        $d = new DateTime($datetime);
        return $d->format('d') . ' ' . $months[(int)$d->format('m')] . ' ' . $d->format('Y');
    }


    public function getPaginated($page = 1, $perPage = 6) {
        $offset = ($page - 1) * $perPage;
        $stmt   = $this->pdo->prepare(
            "SELECT * FROM diaries 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT ? OFFSET ?"
        );
        $stmt->execute([$this->user_id, $perPage, $offset]);
        return $stmt->fetchAll();
    }

    public function getTotalPages($perPage = 6) {
        $total = $this->countAll();
        return max(1, ceil($total / $perPage));
    }
}