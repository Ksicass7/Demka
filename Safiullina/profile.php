<?php

require_once 'config.php';

// ПРОВЕРКА АВТОРИЗАЦИИ
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}
// ВЫХОД
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.html');
    exit;
}

$user_name = $_SESSION['user_name'];
$user_id = $_SESSION['user_id'];

// ЗАГРУЗКА ЗАЯВОК
$bookings = $conn->query("
    SELECT b.*, h.name as hall_name, h.type as hall_type,
           (SELECT COUNT(*) FROM reviews WHERE booking_id = b.id) as has_review
    FROM bookings b 
    JOIN halls h ON b.hall_id = h.id 
    WHERE b.user_id = $user_id 
    ORDER BY b.created_at DESC
");

// ЗАГРУЗКА ОТЗЫВОВ
$reviews = $conn->query("
    SELECT r.*, h.name as hall_name
    FROM reviews r
    JOIN bookings b ON r.booking_id = b.id
    JOIN halls h ON b.hall_id = h.id
    WHERE b.user_id = $user_id 
    ORDER BY r.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет - Банкетам.Нет</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<header>
    <div class="header-container">
        <div class="header-left">
            <div class="logo-header">
                <img src="assets/images/logo.png" alt="Банкетам.Нет">
            </div>
            <nav class="nav-menu">
                <a href="profile.php">Личный кабинет</a>
                <a href="booking.html">Новая заявка</a>
                <a href="index.html">Главная</a>
            </nav>
        </div>
        <div class="header-right">
            <span class="user-greeting">Здравствуйте, <?= $user_name ?></span>
            <a href="?logout=1" class="btn-logout">Выйти</a>
        </div>
    </div>
</header>

<div class="container">
    <h1 class="animate-fade-in">Личный кабинет</h1>

    <!-- СЛАЙДЕР -->
    <div id="slider" class="carousel slide mb-4" data-bs-ride="carousel" data-bs-interval="3000">
        <div class="carousel-inner">
            <div class="carousel-item active"><img src="assets/images/slide1.jpg" class="d-block w-100"></div>
            <div class="carousel-item"><img src="assets/images/slide2.jpg" class="d-block w-100"></div>
            <div class="carousel-item"><img src="assets/images/slide3.jpg" class="d-block w-100"></div>
            <div class="carousel-item"><img src="assets/images/slide4.jpg" class="d-block w-100"></div>
        </div>
        <button class="carousel-control-prev" data-bs-target="#slider" data-bs-slide="prev">❮</button>
        <button class="carousel-control-next" data-bs-target="#slider" data-bs-slide="next">❯</button>
    </div>

    <!-- ЗАЯВКИ -->
    <div class="d-flex justify-content-between align-items-center">
        <h2>Мои заявки</h2>
        <a href="booking.html" class="btn btn-gold">+ Новая</a>
    </div>

    <?php if ($bookings->num_rows == 0): ?>
        <div class="alert alert-info">Нет заявок</div>
    <?php else: ?>
        <?php while($b = $bookings->fetch_assoc()): ?>
        <div class="booking-card">
            <div class="row">
                <div class="col-md-4">
                    <strong><?php echo $b['hall_name']; ?></strong><br>
                    <small><?php echo $b['hall_type']; ?></small>
                </div>
                <div class="col-md-3">
                    <?php echo date('d.m.Y', strtotime($b['banquet_date'])); ?>
                </div>
                <div class="col-md-3">
                    <?php echo $b['payment_method']; ?>
                </div>
                <div class="col-md-2">
                    <span class="status-<?php 
                        echo $b['status'] == 'Новая' ? 'new' : ($b['status'] == 'Банкет назначен' ? 'assigned' : 'completed'); 
                    ?>">
                        <?php echo $b['status']; ?>
                    </span>
                </div>
            </div>
            
            <?php if ($b['status'] == 'Банкет завершен' && $b['has_review'] == 0): ?>
            <button class="btn btn-sm btn-outline-gold mt-2 review-btn" 
                    data-id="<?php echo $b['id']; ?>" 
                    data-hall="<?php echo $b['hall_name']; ?>">
                Оставить отзыв
            </button>
            <?php endif; ?>
        </div>
        <?php endwhile; ?>
    <?php endif; ?>

    <!-- ОТЗЫВЫ -->
    <h2 class="mt-4">Мои отзывы</h2>
    
    <?php if ($reviews->num_rows == 0): ?>
        <div class="alert alert-info">Нет отзывов</div>
    <?php else: ?>
        <?php while($r = $reviews->fetch_assoc()): ?>
        <div class="booking-card">
            <div class="d-flex justify-content-between">
                <strong><?php echo $r['hall_name']; ?></strong>
                <span><?php echo str_repeat('★', $r['rating']) . str_repeat('☆', 5 - $r['rating']); ?></span>
            </div>
            <p class="mt-2"><?php echo htmlspecialchars($r['comment']); ?></p>
            <small class="small-text"><?php echo date('d.m.Y H:i', strtotime($r['created_at'])); ?></small>
        </div>
        <?php endwhile; ?>
    <?php endif; ?>
</div>

<!-- МОДАЛЬНОЕ ОКНО ДЛЯ ОТЗЫВА -->
<div class="modal fade" id="reviewModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Оставить отзыв</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="reviewId">
                <p>Отзыв для: <strong id="reviewHall"></strong></p>
                
                <select id="reviewRating" class="form-control mb-2">
                    <option value="5">★★★★★</option>
                    <option value="4">★★★★☆</option>
                    <option value="3">★★★☆☆</option>
                    <option value="2">★★☆☆☆</option>
                    <option value="1">★☆☆☆☆</option>
                </select>
                
                <textarea id="reviewComment" class="form-control" rows="3" placeholder="Ваш отзыв"></textarea>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                <button class="btn btn-gold" id="submitReview">Отправить</button>
            </div>
        </div>
    </div>
</div>

<!-- ========== ФУТЕР (ПОДВАЛ) ========== -->
<footer>
    <div class="footer-container">
        <div class="footer-section">
            <h4>Банкетам.Нет</h4>
            <p>Бронирование банкетных залов</p>
        </div>
        <div class="footer-section">
            <h4>Контакты</h4>
            <p>г. Москва, ул. Большая Ордынка, д. 15</p>
            <p>+7 (495) 123-45-67</p>
        </div>
        <div class="footer-section">
            <h4>Мы в соцсетях</h4>
            <div class="social-icons">
                <a href="#"><img src="assets/images/SVG/vk.svg" alt="ВКонтакте"></a>
                <a href="#"><img src="assets/images/SVG/ok.svg" alt="Одноклассники"></a>
            </div>
        </div>
    </div>
    <div class="copyright">
        <p>© 2026 Банкетам.Нет</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/script.js"></script>
</body>
</html>