<?php 
session_start();
require_once 'db.php'; 

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$is_admin = (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin');
$current_user_id = $_SESSION['user_id'];

// Удаление (только для админа)
if (isset($_GET['delete_id'])) {
    if (!$is_admin) {
        die("<h3 style='text-align:center; margin-top:50px; color:red;'>У вас нет прав на удаление. <a href='index.php'>Вернуться</a></h3>");
    }
    $del_id = (int)$_GET['delete_id'];
    $stmt = $conn->prepare("DELETE FROM projects WHERE id = ?");
    $stmt->bind_param("i", $del_id);
    $stmt->execute();
    header("Location: index.php");
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $conn->prepare("SELECT * FROM projects WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$project = $result->fetch_assoc();

if (!$project) {
    die("<h2 style='text-align:center; margin-top:50px;'>Проект не найден. <a href='index.php'>Вернуться на главную</a></h2>");
}

// ЗАЩИТА: Если ты не админ и это не твой проект - не пускаем
if (!$is_admin && $project['user_id'] != $current_user_id) {
    die("<h2 style='text-align:center; margin-top:50px; color:#dc3545;'>У вас нет доступа к этой работе. <a href='index.php'>Вернуться на главную</a></h2>");
}

$img_src = $project['image_url'];
if ($img_src == '' || $img_src === null) {
    $img_src = "https://via.placeholder.com/800x400?text=No+Image";
}

// SEO: Динамическое формирование Title и Description для каждой страницы
$page_title = htmlspecialchars($project['title'] ?? 'Проект') . " | Портфолио студента";
$page_desc = htmlspecialchars(mb_substr($project['task'] ?? 'Описание проекта', 0, 160));
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- SEO ТЕГИ (Динамические) -->
    <title><?= $page_title ?></title>
    <meta name="description" content="<?= $page_desc ?>">
    <meta name="keywords" content="<?= htmlspecialchars($project['title']) ?>, веб-разработка, практическая работа">
    
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', sans-serif; background: #f4f7f6; color: #333; line-height: 1.6; padding: 40px 20px; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 40px; border-radius: 15px; box-shadow: 0 10px 20px rgba(0,0,0,0.05); }
        .project-img { width: 100%; max-height: 500px; object-fit: cover; border-radius: 10px; margin-bottom: 30px; }
        .meta-info { display:flex; justify-content: space-between; color: #888; margin-bottom: 20px; border-bottom: 1px solid #eee; padding-bottom: 10px; }
        h1 { color: #2c3e50; margin-bottom: 10px; font-size: 2rem; }
        
        .section { margin-bottom: 25px; padding: 20px; border-radius: 10px; background: #f8faff; border-left: 5px solid #667eea; }
        .section h3 { color: #2c3e50; margin-bottom: 10px; font-size: 1.2rem; }
        .section p { white-space: pre-line; font-size: 1.05rem; }
        
        .actions { display: flex; gap: 15px; margin-top: 30px; flex-wrap: wrap;}
        .btn { padding: 12px 25px; text-decoration: none; border-radius: 8px; font-weight: bold; color: white; display:inline-block; }
        .btn-back { background: #667eea; }
        .btn-edit { background: #ffc107; color: #333; }
        .btn-del { background: #dc3545; }
    </style>
</head>
<body>
    <div class="container">
        <h1><?= htmlspecialchars($project['title'] ?? '') ?></h1>
        
        <div class="meta-info">
            <span><strong>Модуль:</strong> <?= htmlspecialchars($project['module_name'] ?? 'МДК 09.02') ?></span>
            <span><strong>Дата:</strong> <?= $project['project_date'] ? date('d.m.Y', strtotime($project['project_date'])) : date('d.m.Y', strtotime($project['created_at'])) ?></span>
        </div>
        
        <!-- SEO: Атрибут alt для главной картинки проекта -->
        <img src="<?= htmlspecialchars($img_src) ?>" alt="<?= htmlspecialchars($project['title']) ?>" class="project-img">
        
        <div class="section">
            <h3>🎯 Поставленная задача:</h3>
            <p><?= htmlspecialchars($project['task'] ?? 'Описание задачи пока не добавлено.') ?></p>
        </div>

        <div class="section" style="border-left-color: #28a745;">
            <h3>🛠 Что было сделано (Отчет):</h3>
            <p><?= htmlspecialchars($project['work_done'] ?? 'Отчет пока не добавлен.') ?></p>
        </div>

        <div class="section" style="border-left-color: #ffc107;">
            <h3>🏆 Результат:</h3>
            <p><?= htmlspecialchars($project['result'] ?? 'Результат пока не добавлен.') ?></p>
        </div>
        
        <div class="actions">
            <a href="index.php" class="btn btn-back">← Назад к портфолио</a>
            
            <a href="edit.php?id=<?= $project['id'] ?>" class="btn btn-edit">✏️ Редактировать</a>
            
            <?php if ($is_admin): ?>
                <a href="project.php?delete_id=<?= $project['id'] ?>" class="btn btn-del" onclick="return confirm('Вы уверены, что хотите удалить этот проект?');">🗑 Удалить</a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>