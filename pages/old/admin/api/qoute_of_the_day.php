<?php
require_once '../config/db_connect.php';

header('Content-Type: application/json');

$stmt = $conn->query("SELECT id, quote, author, image FROM tblquote ORDER BY id DESC LIMIT 1");
$row = $stmt->fetch();

if ($row) {
    echo json_encode([
        'status' => 'success',
        'id' => $row['id'],
        'quote' => $row['quote'],
        'author' => $row['author'],
        'image' => $row['image'], // use 'image' key
        'bg' => $row['image']     // for backward compatibility
    ]);
} else {
    echo json_encode([
        'status' => 'success',
        'quote' => 'Success is not the key to happiness. Happiness is the key to success.',
        'author' => 'Albert Schweitzer',
        'image' => '',
        'bg' => ''
    ]);
}