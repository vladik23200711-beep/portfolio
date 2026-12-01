<?php 
session_start();
require_once 'db.php'; 

// БЛОКИРОВКА: Только админ!
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = $_POST['title'];
    $module = $_POST['module_name'];
    $date = $_POST['project_date'];
    $task = $_POST['task'];
    $work_done = $_POST['work_done'];
    $result_text = $_POST['result'];
    $link = $_POST['link'];

    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] == 0) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }
        $file_name = time() . "_" . basename($_FILES["image_file"]["name"]);
        $target_file = $target_dir . $file_name;
        if (move_uploaded_file($_FILES["image_file"]["tmp_name"], $target_file)) {
            $image_url = $target_file;
        }
    } else {
        $stmt = $conn->prepare("SELECT image_url FROM projects WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $old = $stmt->get_result()->fetch_assoc();
        $image_url = $old['image_url'];
    }

    $stmt = $conn->prepare("UPDATE projects SET title=?, module_name=?, project_date=?, task=?, work_done=?, result=?, image_url=?, link=? WHERE id=?");
    $stmt->bind_param("ssssssssi", $title, $module, $date, $task, $work_done, $result_text, $image_url, $link, $id);
    
    if ($stmt->execute()) {
        header("Location: project.php?id=" . $id);
        exit;
    }
}

$stmt = $conn->prepare("SELECT * FROM projects WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$project = $stmt->get_result()->fetch_assoc();

if (!$project) die("Проект не найден.");
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Редактировать проект</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f7f6; padding: 40px 20px; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 15px; box-shadow: 0 10px 20px rgba(0,0,0,0.05); }
        h2 { text-align: center; margin-bottom: 20px; color: #2c3e50; }
        label { font-weight: bold; color: #555; display: block; margin: 10px 0 5px; }
        input, textarea, select { width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid #ddd; border-radius: 8px; font-family: inherit; box-sizing: border-box;}
        button { width: 100%; padding: 12px; background: #ffc107; color: #333; border: none; border-radius: 8px; cursor: pointer; font-size: 1.1rem; font-weight: 600; margin-top: 10px;}
        .back-link { display: block; text-align: center; margin-top: 20px; color: #667eea; text-decoration: none; font-weight: bold;}
    </style>
</head>
<body>
    <div class="container">
        <h2>Редактировать проект</h2>
        <form method="POST" action="" enctype="multipart/form-data">
            <label>Название проекта:</label>
            <input type="text" name="title" value="<?= htmlspecialchars($project['title']) ?>" required>
            
            <div style="display:flex; gap:20px;">
                <div style="flex:1;">
                    <label>Модуль:</label>
                    <select name="module_name">
                        <option value="МДК 09.01" <?= ($project['module_name'] == 'МДК 09.01') ? 'selected' : '' ?>>МДК 09.01</option>
                        <option value="МДК 09.02" <?= ($project['module_name'] == 'МДК 09.02') ? 'selected' : '' ?>>МДК 09.02</option>
                        <option value="МДК 09.03" <?= ($project['module_name'] == 'МДК 09.03') ? 'selected' : '' ?>>МДК 09.03</option>
                    </select>
                </div>
                <div style="flex:1;">
                    <label>Дата выполнения:</label>
                    <input type="date" name="project_date" value="<?= $project['project_date'] ?>" required>
                </div>
            </div>

            <label>Задача:</label>
            <textarea name="task" rows="3" required><?= htmlspecialchars($project['task'] ?? '') ?></textarea>
            
            <label>Что было сделано (Отчет):</label>
            <textarea name="work_done" rows="4" required><?= htmlspecialchars($project['work_done'] ?? '') ?></textarea>
            
            <label>Результат:</label>
            <textarea name="result" rows="3" required><?= htmlspecialchars($project['result'] ?? '') ?></textarea>
            
            <label>Обновить изображение (если нужно):</label>
            <input type="file" name="image_file" accept="image/*">
            
            <label>Ссылка на проект (если есть):</label>
            <input type="text" name="link" value="<?= htmlspecialchars($project['link']) ?>">
            
            <button type="submit">Сохранить изменения</button>
        </form>
        <a href="project.php?id=<?= $id ?>" class="back-link">← Отмена</a>
    </div>
</body>
</html>