<?php
class User {
    private $pdo;
    private $id;
    private $fullname;
    private $email;
    private $role;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // --- GETTER / SETTER ---
    public function getId() { return $this->id; }
    public function getFullname() { return $this->fullname; }
    public function getEmail() { return $this->email; }
    public function getRole() { return $this->role; }

    public function setFullname($fullname) { $this->fullname = $fullname; }
    public function setEmail($email) { $this->email = $email; }

    // --- REGISTER ---
    public function register($fullname, $email, $password) {
        // Email mavjudligini tekshirish
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Bu email allaqachon ro\'yxatdan o\'tgan!'];
        }

        // Parolni hash qilish
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

        // Foydalanuvchini saqlash
        $stmt = $this->pdo->prepare(
            "INSERT INTO users (fullname, email, password) VALUES (?, ?, ?)"
        );
        $stmt->execute([$fullname, $email, $hashedPassword]);

        return ['success' => true, 'message' => 'Ro\'yxatdan muvaffaqiyatli o\'tdingiz!'];
    }

    // --- LOGIN ---
    public function login($email, $password, $remember = false) {
        // Rate limiting — IP bo'yicha
        $ip       = $_SERVER['REMOTE_ADDR'];
        $cacheKey = 'login_attempts_' . md5($ip);

        if (!isset($_SESSION[$cacheKey])) {
            $_SESSION[$cacheKey] = ['count' => 0, 'time' => time()];
        }

        // 15 daqiqada 5 ta urinish
        if ((time() - $_SESSION[$cacheKey]['time']) > 900) {
            $_SESSION[$cacheKey] = ['count' => 0, 'time' => time()];
        }

        if ($_SESSION[$cacheKey]['count'] >= 5) {
            $remaining = ceil((900 - (time() - $_SESSION[$cacheKey]['time'])) / 60);
            return [
                'success' => false,
                'message' => "Juda ko'p urinish! {$remaining} daqiqadan keyin urinib ko'ring."
            ];
        }

        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $_SESSION[$cacheKey]['count']++;
            $left = 5 - $_SESSION[$cacheKey]['count'];
            return [
                'success' => false,
                'message' => "Email yoki parol noto'g'ri! Qolgan urinish: {$left}"
            ];
        }

        // Muvaffaqiyatli login — urinishlarni tiklash
        $_SESSION[$cacheKey] = ['count' => 0, 'time' => time()];

        $_SESSION['user_id']       = $user['id'];
        $_SESSION['fullname']      = $user['fullname'];
        $_SESSION['email']         = $user['email'];
        $_SESSION['role']          = $user['role'];
        $_SESSION['last_activity'] = time();

        if ($remember) {
            $token = bin2hex(random_bytes(32));
            setcookie('remember_token', $token, time() + (7 * 24 * 60 * 60), '/');
            $stmt = $this->pdo->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
            $stmt->execute([$token, $user['id']]);
        }

        return ['success' => true, 'message' => 'Xush kelibsiz, ' . $user['fullname'] . '!'];
    }

    // --- GETINFO ---
   public function getInfo($user_id) {
        $stmt = $this->pdo->prepare("
            SELECT id, fullname, email, password, role, created_at
            FROM users
            WHERE id = ?
        ");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return null;
        }

        $this->id       = $user['id'];
        $this->fullname = $user['fullname'];
        $this->email    = $user['email'];
        $this->role     = $user['role'];

        return $user;
    }

    // --- LOGOUT ---
    public function logout() {
        session_destroy();
        if (isset($_COOKIE['remember_token'])) {
            setcookie('remember_token', '', time() - 3600, '/');
        }
    }

    // --- Cookie orqali avtomatik login ---
    public function loginByToken($token) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE remember_token = ?");
        $stmt->execute([$token]);
        $user = $stmt->fetch();

        if ($user) {
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['email']    = $user['email'];
            $_SESSION['role']     = $user['role'];
            return true;
        }
        return false;
    }
}