<?php
// ПАНЕЛЬ АДМИНИСТРАТОРА (PHP + HTML ВМЕСТЕ)
require_once 'config.php';

// ПРОВЕРКА ПРАВ АДМИНА
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header('Location: login.html');
    exit;
}
// ВЫХОД
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.html');
    exit;
}

// ОБНОВЛЕНИЕ СТАТУСА ЗАЯВКИ
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $booking_id = intval($_POST['booking_id']);
    $new_status = $_POST['status'];
    $conn->query("UPDATE bookings SET status = '$new_status' WHERE id = $booking_id");
    header('Location: admin.php');
    exit;
}

// ФИЛЬТРЫ И СОРТИРОВКА
$filter = isset($_GET['status']) && $_GET['status'] != '' ? "WHERE b.status = '{$_GET['status']}'" : "";
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'created_at';
$order = isset($_GET['order']) && $_GET['order'] == 'asc' ? 'ASC' : 'DESC';

$allowed = ['created_at', 'banquet_date', 'status', 'full_name'];
if (!in_array($sort, $allowed)) $sort = 'created_at';

// ЗАПРОС СПИСКА ЗАЯВОК
$sql = "SELECT b.*, u.full_name, u.phone, u.email, h.name as hall_name 
        FROM bookings b 
        JOIN users u ON b.user_id = u.id 
        JOIN halls h ON b.hall_id = h.id 
        $filter 
        ORDER BY $sort $order";

$result = $conn->query($sql);

// СТАТИСТИКА
$new = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE status='Новая'")->fetch_assoc()['c'];
$assigned = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE status='Банкет назначен'")->fetch_assoc()['c'];
$completed = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE status='Банкет завершен'")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ панель - Банкетам.Нет</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- ========== ХЕДЕР (ШАПКА) ========== -->
<header>
    <div class="header-container">
        <div class="header-left">
            <div class="logo-header">
                <img src="assets/images/logo.png" alt="Банкетам.Нет">
            </div>
            <nav class="nav-menu">
                <a href="index.html">Главная</a>
                 <a href="admin.php">Админ панель</a>
            </nav>
        </div>
        <div class="header-right">
            <span class="user-greeting">Администратор</span>
                <a href="?logout=1" class="btn-logout">Выйти</a>
        </div>
    </div>
</header>

<!-- ОСНОВНОЙ КОНТЕНТ - ОБЕРТКА ДЛЯ ПРИЖАТИЯ ФУТЕРА -->
<main class="main-content">
    <div class="container">
        <h1 class="animate-fade-in">Панель администратора</h1>

        <!-- СТАТИСТИКА -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card text-center bg-danger text-white">
                    <div class="card-body">
                        <h3><?php echo $new; ?></h3>
                        <p>Новые заявки</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center bg-warning">
                    <div class="card-body">
                        <h3><?php echo $assigned; ?></h3>
                        <p>Банкет назначен</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center bg-success text-white">
                    <div class="card-body">
                        <h3><?php echo $completed; ?></h3>
                        <p>Банкет завершен</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- ФИЛЬТРЫ И СОРТИРОВКА -->
        <div class="filter-bar">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <select name="status" class="form-control">
                        <option value="">Все заявки</option>
                        <option value="Новая" <?php echo isset($_GET['status']) && $_GET['status'] == 'Новая' ? 'selected' : ''; ?>>Новая</option>
                        <option value="Банкет назначен" <?php echo isset($_GET['status']) && $_GET['status'] == 'Банкет назначен' ? 'selected' : ''; ?>>Банкет назначен</option>
                        <option value="Банкет завершен" <?php echo isset($_GET['status']) && $_GET['status'] == 'Банкет завершен' ? 'selected' : ''; ?>>Банкет завершен</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="sort" class="form-control">
                        <option value="created_at" <?php echo $sort == 'created_at' ? 'selected' : ''; ?>>Дата создания</option>
                        <option value="banquet_date" <?php echo $sort == 'banquet_date' ? 'selected' : ''; ?>>Дата банкета</option>
                        <option value="status" <?php echo $sort == 'status' ? 'selected' : ''; ?>>Статус</option>
                        <option value="full_name" <?php echo $sort == 'full_name' ? 'selected' : ''; ?>>ФИО клиента</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="order" class="form-control">
                        <option value="desc" <?php echo $order == 'DESC' ? 'selected' : ''; ?>>По убыванию</option>
                        <option value="asc" <?php echo $order == 'ASC' ? 'selected' : ''; ?>>По возрастанию</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-gold w-100">Применить</button>
                </div>
            </form>
        </div>

        <!-- ТАБЛИЦА ЗАЯВОК -->
        <div class="table-responsive">
            <table class="table table-bordered bg-white">
                <thead class="table-warning">
                    <tr>
                        <th>ID</th>
                        <th>Клиент</th>
                        <th>Телефон</th>
                        <th>Зал</th>
                        <th>Дата</th>
                        <th>Статус</th>
                        <th>Действие</th>
                    </tr>
                </thead>
                <tbody>
                <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td data-label="ID"><?php echo $row['id']; ?></td>
                        <td data-label="Клиент"><?php echo $row['full_name']; ?></td>
                        <td data-label="Телефон"><?php echo $row['phone']; ?></td>
                        <td data-label="Зал"><?php echo $row['hall_name']; ?></td>
                        <td data-label="Дата"><?php echo date('d.m.Y', strtotime($row['banquet_date'])); ?></td>
                        <td data-label="Статус">
                            <span class="status-<?php 
                                echo $row['status'] == 'Новая' ? 'new' : ($row['status'] == 'Банкет назначен' ? 'assigned' : 'completed'); 
                            ?>">
                                <?php echo $row['status']; ?>
                            </span>
                        </td>
                        <td data-label="Действие">
                            <?php if($row['status'] != 'Банкет завершен'): ?>
                            <form method="POST" class="d-flex gap-1">
                                <input type="hidden" name="booking_id" value="<?php echo $row['id']; ?>">
                                <select name="status" class="form-control form-control-sm" style="width:130px">
                                    <option value="Новая">Новая</option>
                                    <option value="Банкет назначен">Назначен</option>
                                    <option value="Банкет завершен">Завершен</option>
                                </select>
                                <button type="submit" name="update_status" class="btn btn-sm btn-gold">Обновить</button>
                            </form>
                            <?php else: ?>
                            <span class="small-text">Завершено</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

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