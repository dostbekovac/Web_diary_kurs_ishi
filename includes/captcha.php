<?php

function generateCaptcha() {
    $num1 = rand(1, 10);
    $num2 = rand(1, 10);
    $operators = ['+', '-', '*'];
    $operator  = $operators[array_rand($operators)];

    switch ($operator) {
        case '+': $answer = $num1 + $num2; break;
        case '-': $answer = $num1 - $num2; break;
        case '*': $answer = $num1 * $num2; break;
    }

    $_SESSION['captcha_answer']   = $answer;
    $_SESSION['captcha_question'] = "$num1 $operator $num2 = ?";

    if (!isset($_SESSION['captcha_attempts'])) {
        $_SESSION['captcha_attempts'] = 0;
    }
}

function checkCaptcha($user_answer) {
    if (isCaptchaBlocked()) {
        $remaining = getRemainingBlockTime();
        return ['success' => false, 'message' => "Forma {$remaining} soniya blokda. Kuting!"];
    }

    if (!isset($_SESSION['captcha_answer'])) {
        return ['success' => false, 'message' => 'Captcha topilmadi. Yangilang!'];
    }

    if ((int)$user_answer === (int)$_SESSION['captcha_answer']) {
        $_SESSION['captcha_attempts'] = 0;
        unset($_SESSION['captcha_answer']);
        unset($_SESSION['captcha_question']);
        return ['success' => true, 'message' => ''];
    } else {
        $_SESSION['captcha_attempts']++;
        if ($_SESSION['captcha_attempts'] >= 3) {
            $_SESSION['captcha_block_time'] = time();
            $_SESSION['captcha_attempts']   = 0;
            return ['success' => false, 'message' => 'Juda ko\'p urinish! Forma 1 daqiqa blokda.'];
        }
        $left = 3 - $_SESSION['captcha_attempts'];
        return ['success' => false, 'message' => "Captcha noto'g'ri! Qolgan urinish: {$left}"];
    }
}

function isCaptchaBlocked() {
    if (!isset($_SESSION['captcha_block_time'])) return false;
    return (time() - $_SESSION['captcha_block_time']) < 60;
}

function getRemainingBlockTime() {
    if (!isset($_SESSION['captcha_block_time'])) return 0;
    return max(0, 60 - (time() - $_SESSION['captcha_block_time']));
}

function showCaptcha() {
    if (!isset($_SESSION['captcha_question'])) {
        generateCaptcha();
    }

    $blocked   = isCaptchaBlocked();
    $remaining = $blocked ? getRemainingBlockTime() : 0;
    $question  = htmlspecialchars($_SESSION['captcha_question']);

    $html = '<div class="captcha-box" id="captcha-box">';

    if ($blocked) {
        $html .= '<p class="captcha-blocked">⛔ Forma blokda. <span id="countdown">' . $remaining . '</span> soniya qoldi.</p>';
        $html .= '<script>
            let sec = ' . $remaining . ';
            const el = document.getElementById("countdown");
            const timer = setInterval(() => {
                sec--;
                if (el) el.textContent = sec;
                if (sec <= 0) { clearInterval(timer); refreshCaptcha(); }
            }, 1000);
        </script>';
    } else {
        $html .= '<label>Captcha: <strong id="captcha-question">' . $question . '</strong></label>';
        $html .= '<input type="number" name="captcha" id="captcha-input" placeholder="Javobni kiriting" required>';
        $html .= '<button type="button" onclick="refreshCaptcha()" class="captcha-refresh">🔄 Yangilash</button>';
    }

    $html .= '</div>';

    // AJAX orqali faqat captchani yangilash
    $html .= '
    <script>
    function refreshCaptcha() {
        fetch("/diary_app/includes/captcha_refresh.php")
            .then(r => r.json())
            .then(data => {
                if (data.blocked) {
                    document.getElementById("captcha-box").innerHTML = 
                        "<p class=\'captcha-blocked\'>⛔ Forma blokda. " + data.remaining + " soniya qoldi.</p>";
                } else {
                    document.getElementById("captcha-question").textContent = data.question;
                    const input = document.getElementById("captcha-input");
                    if (input) { input.value = ""; input.focus(); }
                }
            });
    }
    </script>';

    return $html;
}