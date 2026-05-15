<?php
session_start();

// Yangi captcha generatsiya qilish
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
$_SESSION['captcha_attempts'] = 0;

header('Content-Type: application/json');

if (isset($_SESSION['captcha_block_time']) && (time() - $_SESSION['captcha_block_time']) < 60) {
    echo json_encode([
        'blocked'   => true,
        'remaining' => max(0, 60 - (time() - $_SESSION['captcha_block_time']))
    ]);
} else {
    echo json_encode([
        'blocked'  => false,
        'question' => "$num1 $operator $num2 = ?"
    ]);
}