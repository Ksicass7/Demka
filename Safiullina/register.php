<?php
// ОБРАБОТЧИК РЕГИСТРАЦИИ
require_once 'config.php';

$response = ['success' => false, 'error' => ''];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $login = trim($_POST['login']);
    $password = $_POST['password'];
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    
    // ВАЛИДАЦИЯ ЛОГИНА
    if (!preg_match('/^[a-zA-Z0-9]{6,}$/', $login)) {
        $response['error'] = ' Логин: латиница+цифры, мин 6';
    }
    // ВАЛИДАЦИЯ ПАРОЛЯ
    elseif (strlen($password) < 8) {
        $response['error'] = ' Пароль мин 8 символов';
    }
    else {
        // ПРОВЕРКА УНИКАЛЬНОСТИ ЛОГИНА
        $check = $conn->query("SELECT id FROM users WHERE login = '$login'");
        
        if ($check->num_rows > 0) {
            $response['error'] = ' Логин занят';
        } else {
            // СОХРАНЕНИЕ ПОЛЬЗОВАТЕЛЯ
            $sql = "INSERT INTO users (login, password, full_name, phone, email) 
                    VALUES ('$login', '$password', '$full_name', '$phone', '$email')";
            
            if ($conn->query($sql)) {
                $response['success'] = true;
            } else {
                $response['error'] = ' Ошибка БД';
            }
        }
    }
}

echo json_encode($response);
$conn->close();
?>