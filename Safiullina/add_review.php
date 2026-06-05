<?php
// ОБРАБОТЧИК ОТЗЫВОВ
require_once 'config.php';

$response = ['success' => false, 'error' => ''];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // ПРОВЕРКА АВТОРИЗАЦИИ
    if (!isset($_SESSION['user_id'])) {
        $response['error'] = 'Авторизуйтесь';
        echo json_encode($response);
        exit;
    }
    
    $booking_id = intval($_POST['booking_id']);
    $rating = intval($_POST['rating']);
    $comment = trim($_POST['comment']);
    $user_id = $_SESSION['user_id'];
    
    // ПРОВЕРКА: ЗАЯВКА ПРИНАДЛЕЖИТ ПОЛЬЗОВАТЕЛЮ И СТАТУС "ЗАВЕРШЕН"
    $check = $conn->query("SELECT id FROM bookings 
                           WHERE id = $booking_id 
                           AND user_id = $user_id 
                           AND status = 'Банкет завершен'");
    
    if ($check->num_rows == 0) {
        $response['error'] = 'Отзыв только после завершения банкета';
        echo json_encode($response);
        exit;
    }
    
    // ПРОВЕРКА: НЕ БЫЛО ЛИ УЖЕ ОТЗЫВА
    $check_review = $conn->query("SELECT id FROM reviews WHERE booking_id = $booking_id");
    
    if ($check_review->num_rows > 0) {
        $response['error'] = 'Отзыв уже оставлен';
        echo json_encode($response);
        exit;
    }
    
    // СОХРАНЕНИЕ ОТЗЫВА
    $sql = "INSERT INTO reviews (booking_id, rating, comment) 
            VALUES ($booking_id, $rating, '$comment')";
    
    if ($conn->query($sql)) {
        $response['success'] = true;
    } else {
        $response['error'] = 'Ошибка сохранения';
    }
}

echo json_encode($response);
$conn->close();
?>