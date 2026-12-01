<?php 
session_start();
require_once 'db.php'; 

// БЛОКИРОВКА: Если не вошел — на страницу входа
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$is_admin = (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin');
$current_user_id = $_SESSION['user_id'];

$filter_module = isset($_GET['module']) ? $_GET['module'] : '';
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'date_desc';

$sql = "SELECT * FROM projects WHERE 1=1";
$params = [];
$types = "";

if (!$is_admin) {
    $sql .= " AND user_id = ?";
    $params[] = $current_user_id;
    $types .= "i";
}

if ($filter_module) {
    $sql .= " AND module_name = ?";
    $params[] = $filter_module;
    $types .= "s";
}

if ($search_query) {
    $sql .= " AND (title LIKE ? OR task LIKE ?)";
    $search_param = "%" . $search_query . "%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

switch ($sort_by) {
    case 'date_asc': $sql .= " ORDER BY created_at ASC"; break;
    case 'title_asc': $sql .= " ORDER BY title ASC"; break;
    default: $sql .= " ORDER BY created_at DESC"; break;
}

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- SEO ТЕГИ -->
    <title>Портфолио студента | Практические работы по веб-разработке</title>
    <meta name="description" content="Портфолио студента специальности Информационные системы и программирование. Практические работы по веб-разработке, PHP, MySQL, SEO и оптимизации сайтов.">
    <meta name="keywords" content="портфолио студента, веб-разработка, PHP, MySQL, практические работы, лабораторные работы, информационные системы">
    <meta name="author" content="Студент">
    
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f4f7f6; color: #333; line-height: 1.6; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        
        header { text-align: center; padding: 60px 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 0 0 20px 20px; margin-bottom: 30px; position: relative; }
        header h1 { font-size: 2.5rem; margin-bottom: 10px; }
        header p { font-size: 1.2rem; opacity: 0.9; }
        
        .user-info { position: absolute; top: 20px; right: 20px; font-size: 0.9rem; background: rgba(0,0,0,0.2); padding: 8px 15px; border-radius: 20px; }
        .user-info a { color: #ffc107; text-decoration: none; margin-left: 10px; font-weight: bold; }
        
        .toolbar { display: flex; justify-content: space-between; align-items: center; background: white; padding: 15px 20px; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); margin-bottom: 20px; flex-wrap: wrap; gap: 15px; }
        .toolbar form { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; width: 100%; }
        .search-input { flex-grow: 1; padding: 10px 15px; border: 1px solid #ddd; border-radius: 8px; font-family: inherit; min-width: 200px; }
        .sort-select { padding: 10px; border: 1px solid #ddd; border-radius: 8px; font-family: inherit; background: white; }
        .btn-search { padding: 10px 20px; background: #667eea; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: bold; }
        .btn-search:hover { background: #5a6fd6; }

        .filters { display: flex; justify-content: center; gap: 15px; margin-bottom: 30px; flex-wrap: wrap; }
        .filter-btn { padding: 8px 16px; background: white; color: #2c3e50; text-decoration: none; border-radius: 20px; font-weight: 600; box-shadow: 0 2px 4px rgba(0,0,0,0.05); transition: all 0.3s; font-size: 0.9rem;}
        .filter-btn:hover, .filter-btn.active { background: #667eea; color: white; }

        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 30px; }
        
        .card { background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 10px 20px rgba(0,0,0,0.05); transition: transform 0.3s ease; display: flex; flex-direction: column; }
        .card:hover { transform: translateY(-5px); }
        .card-img-wrapper { position: relative; }
        .card-img { width: 100%; height: 200px; object-fit: cover; display: block; }
        
        .admin-actions { position: absolute; top: 10px; right: 10px; display: flex; gap: 5px; opacity: 0; transition: opacity 0.3s ease; }
        .card:hover .admin-actions { opacity: 1; }
        .action-btn { display: inline-flex; align-items: center; justify-content: center; width: 35px; height: 35px; border-radius: 50%; text-decoration: none; color: white; font-size: 1.1rem; box-shadow: 0 2px 5px rgba(0,0,0,0.2); transition: transform 0.2s; }
        .action-btn:hover { transform: scale(1.1); }
        .edit-btn { background: #ffc107; color: #333; }

        .card-content { padding: 20px; flex-grow: 1; display: flex; flex-direction: column; }
        .card-title { font-size: 1.3rem; margin-bottom: 10px; color: #2c3e50; }
        .card-desc { color: #666; font-size: 0.95rem; margin-bottom: 20px; flex-grow: 1; }
        .btn { display: inline-block; padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 8px; text-align: center; transition: background 0.3s; font-weight: 600; }
        .btn:hover { background: #5a6fd6; }
        
        .admin-btn { display: block; width: 250px; margin: 40px auto 10px; text-align: center; background: #2c3e50; color: white; padding: 12px; border-radius: 8px; text-decoration: none; }
        .admin-btn:hover { background: #1a252f; }

        /* Адаптивность для мобильных */
        @media (max-width: 768px) {
            .toolbar form { flex-direction: column; align-items: stretch; }
            .toolbar .search-input, .toolbar .sort-select, .toolbar .btn-search { width: 100%; margin-bottom: 10px; }
            .filters { gap: 10px; }
            .filter-btn { flex-grow: 1; text-align: center; }
            header h1 { font-size: 1.8rem; }
            .user-info { position: static; margin-bottom: 15px; background: none; }
        }
    </style>
</head>
<body>

    <header>
        <div class="user-info">
            Вы вошли как: <b><?= htmlspecialchars($_SESSION['user_login']) ?></b>
            <a href="logout.php">Выйти 🚪</a>
        </div>
        <h1>Портфолио студента</h1>
        <p><?= $is_admin ? 'Все работы (Режим администратора)' : 'Мои выполненные работы' ?></p>
    </header>

    <div class="container">
        <div class="toolbar">
            <form method="GET" action="index.php">
                <input type="hidden" name="module" value="<?= htmlspecialchars($filter_module) ?>">
                <input type="text" name="search" class="search-input" placeholder="🔍 Поиск по названию или задаче..." value="<?= htmlspecialchars($search_query) ?>">
                <select name="sort" class="sort-select">
                    <option value="date_desc" <?= $sort_by == 'date_desc' ? 'selected' : '' ?>>Сначала новые</option>
                    <option value="date_asc" <?= $sort_by == 'date_asc' ? 'selected' : '' ?>>Сначала старые</option>
                    <option value="title_asc" <?= $sort_by == 'title_asc' ? 'selected' : '' ?>>По алфавиту (А-Я)</option>
                </select>
                <button type="submit" class="btn-search">Применить</button>
            </form>
        </div>

        <div class="filters">
            <a href="index.php?sort=<?= $sort_by ?>&search=<?= urlencode($search_query) ?>" class="filter-btn <?= $filter_module == '' ? 'active' : '' ?>">Все работы</a>
            <a href="index.php?module=МДК 09.01&sort=<?= $sort_by ?>&search=<?= urlencode($search_query) ?>" class="filter-btn <?= $filter_module == 'МДК 09.01' ? 'active' : '' ?>">МДК 09.01</a>
            <a href="index.php?module=МДК 09.02&sort=<?= $sort_by ?>&search=<?= urlencode($search_query) ?>" class="filter-btn <?= $filter_module == 'МДК 09.02' ? 'active' : '' ?>">МДК 09.02</a>
            <a href="index.php?module=МДК 09.03&sort=<?= $sort_by ?>&search=<?= urlencode($search_query) ?>" class="filter-btn <?= $filter_module == 'МДК 09.03' ? 'active' : '' ?>">МДК 09.03</a>
        </div>

        <div class="grid">
            <?php
            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    $title = htmlspecialchars($row['title'] ?? '');
                    $desc = htmlspecialchars(mb_substr($row['task'] ?? 'Описание отсутствует', 0, 90)) . '...';
                    $img = htmlspecialchars($row['image_url'] ?? 'https://via.placeholder.com/300x200?text=No+Image');
                    $module = htmlspecialchars($row['module_name'] ?? 'МДК 09.02');
                    $date = date('d.m.Y', strtotime($row['project_date'] ?? $row['created_at']));

                    echo "<div class='card'>";
                    echo "<div class='card-img-wrapper'>";
                    // SEO: атрибут alt теперь содержит название проекта
                    echo "<img src='$img' alt='$title' class='card-img'>";
                    echo "<div class='admin-actions'>";
                    echo "<a href='edit.php?id=" . $row['id'] . "' class='action-btn edit-btn' title='Редактировать'>✏️</a>";
                    echo "</div>";
                    echo "</div>";
                    echo "<div class='card-content'>";
                    echo "<p style='font-size: 0.85rem; color: #888; margin-bottom: 5px;'><b>$module</b> | $date</p>";
                    echo "<h3 class='card-title'>$title</h3>";
                    echo "<p class='card-desc'>$desc</p>";
                    echo "<a href='project.php?id=" . $row['id'] . "' class='btn'>Подробнее</a>";
                    echo "</div>";
                    echo "</div>";
                }
            } else {
                echo "<div style='grid-column: 1/-1; text-align: center; padding: 40px; background: white; border-radius: 15px;'>";
                echo "<h3 style='color: #666;'>У вас пока нет добавленных работ 😔</h3>";
                echo "<p style='margin-top: 10px;'><a href='admin.php' style='color: #667eea;'>Добавить первую работу</a></p>";
                echo "</div>";
            }
            ?>
        </div>
        
        <a href="admin.php" class="admin-btn">⚙️ Панель управления (Добавить проект)</a>
    </div>
<!-- Тестовое изменение -->
</body>
</html>