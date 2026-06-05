<?php
// ОБРАБОТЧИК ВХОДА
require_once 'config.php';

$response = ['success' => false, 'error' => ''];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $login = trim($_POST['login']);
    $password = $_POST['password'];
    
    // ПОИСК ПОЛЬЗОВАТЕЛЯ
    $result = $conn->query("SELECT id, login, password, full_name, role FROM users WHERE login = '$login'");
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        
        // ПРОВЕРКА ПАРОЛЯ (БЕЗ ХЭШИРОВАНИЯ)
        if ($password == $user['password']) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_role'] = $user['role'];
            $response['success'] = true;
            $response['role'] = $user['role'];
        } else {
            $response['error'] = ' Неверный пароль';
        }
    } else {
        $response['error'] = ' Пользователь не найден';
    }
}

echo json_encode($response);
$conn->close();
?>