<?php
require_once __DIR__ . '/config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

if (!check_csrf()) {
    header('Location: index.php#tributes');
    exit;
}

$name     = trim($_POST['name'] ?? '');
$relation = trim($_POST['relation'] ?? '');
$message  = trim($_POST['message'] ?? '');

if ($name !== '' && $message !== '') {
    $stmt = $pdo->prepare(
        'INSERT INTO tributes (name, relation, message, approved) VALUES (?, ?, ?, 0)'
    );
    $stmt->execute([
        mb_substr($name, 0, 150),
        mb_substr($relation, 0, 150),
        mb_substr($message, 0, 60000),
    ]);
}

header('Location: index.php?tribute=ok#leave-tribute');
exit;
