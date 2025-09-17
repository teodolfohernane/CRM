<?php
 require_once '../config/db_connect.php';

header('Content-Type: application/json');

$stmt = $conn->query("SELECT quote, author, image FROM tblquote ORDER BY id DESC LIMIT 1");
$row = $stmt->fetch();

if ($row) {
    echo json_encode([
        'status' => 'success',
        'quote' => $row['quote'],
        'author' => $row['author'],
        'bg' => $row['image']
    ]);
} else {
    echo json_encode([
        'status' => 'success',
        'quote' => 'Success is not the key to happiness. Happiness is the key to success.',
        'author' => 'Albert Schweitzer',
        'bg' => ''
    ]);
}