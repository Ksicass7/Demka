<?php
// ПОДКЛЮЧЕНИЕ
$conn = new mysqli('localhost', 'root', '', 'user18');

if ($conn->connect_error) {
    die(json_encode(['success' => false, 'error' => 'Ошибка БД']));
}

$conn->set_charset("utf8");
session_start();
?>