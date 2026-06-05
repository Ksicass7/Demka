<?php
// ОБРАБОТЧИК БРОНИРОВАНИЯ
require_once 'config.php';

// ЗАГРУЗКА СПИСКА ЗАЛОВ (ДЛЯ SELECT)
if (isset($_GET['action']) && $_GET['action'] == 'get_halls') {
    $result = $conn->query("SELECT id, name, type FROM halls");
    $halls = [];
    while ($row = $result->fetch_assoc()) {
        $halls[] = $row;
    }
    echo json_encode(['success' => true, 'halls' => $halls]);
    $conn->close();
    exit;
}

// СОЗДАНИЕ ЗАЯВКИ
$response = ['success' => false, 'error' => ''];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // ПРОВЕРКА АВТОРИЗАЦИИ
    if (!isset($_SESSION['user_id'])) {
        $response['error'] = 'Авторизуйтесь';
        echo json_encode($response);
        exit;
    }
    
    $user_id = $_SESSION['user_id'];
    $hall_id = intval($_POST['hall_id']);
    $banquet_date = $_POST['banquet_date'];
    $payment_method = $_POST['payment_method'];
    
    // КОНВЕРТАЦИЯ ДАТЫ ДД.ММ.ГГГГ -> ГГГГ-ММ-ДД
    if (preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/', $banquet_date, $m)) {
        $banquet_date = $m[3] . '-' . $m[2] . '-' . $m[1];
    }
    
    // СОХРАНЕНИЕ ЗАЯВКИ
    $sql = "INSERT INTO bookings (user_id, hall_id, banquet_date, payment_method) 
            VALUES ($user_id, $hall_id, '$banquet_date', '$payment_method')";
    
    if ($conn->query($sql)) {
        $response['success'] = true;
    } else {
        $response['error'] = 'Ошибка создания';
    }
}

echo json_encode($response);
$conn->close();
?>