<?php
class Note {
    private $pdo;
    private $user_id;

    public function __construct($pdo, $user_id) {
        $this->pdo     = $pdo;
        $this->user_id = $user_id;
    }

    // --- SAQLASH (CREATE) ---
    public function save($title, $content, $priority, $remind_at = null) {
        $title   = ucfirst(strtolower(trim($title)));
        $content = strlen($content) > 500 ? substr($content, 0, 500) : $content;

        $stmt = $this->pdo->prepare(
            "INSERT INTO notes (user_id, title, content, priority, remind_at) 
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([$this->user_id, $title, $content, $priority, $remind_at]);
        return $stmt->rowCount() > 0;
    }

    // --- TAHRIRLASH (UPDATE) ---
    public function update($note_id, $title, $content, $priority, $remind_at = null) {
        $title   = ucfirst(strtolower(trim($title)));
        $content = strlen($content) > 500 ? substr($content, 0, 500) : $content;

        $stmt = $this->pdo->prepare(
            "UPDATE notes 
             SET title = ?, content = ?, priority = ?, remind_at = ?
             WHERE id = ? AND user_id = ?"
        );
        $stmt->execute([$title, $content, $priority, $remind_at, $note_id, $this->user_id]);
        return $stmt->rowCount() > 0;
    }

    // --- O'CHIRISH (DELETE) ---
    public function delete($note_id) {
        $stmt = $this->pdo->prepare(
            "DELETE FROM notes WHERE id = ? AND user_id = ?"
        );
        $stmt->execute([$note_id, $this->user_id]);
        return $stmt->rowCount() > 0;
    }

    // --- BAJARILDI BELGILASH ---
    public function markDone($note_id) {
        $stmt = $this->pdo->prepare(
            "UPDATE notes SET is_done = 1 WHERE id = ? AND user_id = ?"
        );
        $stmt->execute([$note_id, $this->user_id]);
        return $stmt->rowCount() > 0;
    }

    // --- BARCHASINI OLISH (READ ALL) ---
    public function getAll() {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM notes WHERE user_id = ? ORDER BY created_at DESC"
        );
        $stmt->execute([$this->user_id]);
        $notes = $stmt->fetchAll();

        // usort() bilan prioritet bo'yicha tartiblash
        $order = ['high' => 1, 'medium' => 2, 'low' => 3];
        usort($notes, function($a, $b) use ($order) {
            return $order[$a['priority']] - $order[$b['priority']];
        });

        return $notes;
    }

    // --- BITTA ESLATMANI OLISH ---
    public function getOne($note_id) {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM notes WHERE id = ? AND user_id = ?"
        );
        $stmt->execute([$note_id, $this->user_id]);
        return $stmt->fetch();
    }

    // --- QIDIRISH ---
    public function search($keyword) {
        $keyword = '%' . $keyword . '%';
        $stmt = $this->pdo->prepare(
            "SELECT * FROM notes 
             WHERE user_id = ? AND (title LIKE ? OR content LIKE ?)
             ORDER BY created_at DESC"
        );
        $stmt->execute([$this->user_id, $keyword, $keyword]);
        return $stmt->fetchAll();
    }

    // --- JAMI ESLATMALAR SONI ---
    public function countAll() {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) as total FROM notes WHERE user_id = ?"
        );
        $stmt->execute([$this->user_id]);
        return $stmt->fetch()['total'];
    }

    // --- BAJARILMAGAN ESLATMALAR SONI ---
    public function countPending() {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) as total FROM notes 
             WHERE user_id = ? AND is_done = 0"
        );
        $stmt->execute([$this->user_id]);
        return $stmt->fetch()['total'];
    }

    // --- PRIORITY BO'YICHA FILTER ---
    public function filterByPriority($priority) {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM notes 
             WHERE user_id = ? AND priority = ?
             ORDER BY created_at DESC"
        );
        $stmt->execute([$this->user_id, $priority]);
        return $stmt->fetchAll();
    }

    // --- MASSIV BILAN ISHLASH ---
    public function getHighPriorityTitles() {
        $notes = $this->getAll();

        // Faqat yuqori prioritetli va bajarilmaganlarni filter qilish
        $filtered = array_filter($notes, function($n) {
            return $n['priority'] === 'high' && $n['is_done'] == 0;
        });

        // Sarlavhalarni formatlash
        $titles = array_map(function($n) {
            return [
                'id'       => $n['id'],
                'title'    => strlen($n['title']) > 30
                              ? substr($n['title'], 0, 30) . '...'
                              : $n['title'],
                'priority' => $n['priority']
            ];
        }, $filtered);

        return array_values($titles);
    }

    public function getPaginated($page = 1, $perPage = 6) {
        $offset = ($page - 1) * $perPage;
        $stmt   = $this->pdo->prepare(
            "SELECT * FROM notes 
            WHERE user_id = ? 
            ORDER BY 
                FIELD(priority, 'high', 'medium', 'low'),
                created_at DESC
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