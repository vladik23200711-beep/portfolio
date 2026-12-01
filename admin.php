<?php 
session_start();
require_once 'db.php'; 

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$current_user_id = $_SESSION['user_id']; // Получаем ID того, кто создает проект

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = $_POST['title'];
    $module = $_POST['module_name'];
    $date = $_POST['project_date'];
    $task = $_POST['task'];
    $work_done = $_POST['work_done'];
    $result_text = $_POST['result'];
    $link = $_POST['link'];

    $image_url = "https://via.placeholder.com/800x400?text=No+Image";
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] == 0) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }
        $file_name = time() . "_" . basename($_FILES["image_file"]["name"]);
        $target_file = $target_dir . $file_name;
        if (move_uploaded_file($_FILES["image_file"]["tmp_name"], $target_file)) {
            $image_url = $target_file;
        }
    }

    // Сохраняем user_id вместе с проектом
    $stmt = $conn->prepare("INSERT INTO projects (title, module_name, project_date, task, work_done, result, image_url, link, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssssi", $title, $module, $date, $task, $work_done, $result_text, $image_url, $link, $current_user_id);
    
    if ($stmt->execute()) {
        echo "<script>alert('Проект успешно добавлен!'); window.location.href='index.php';</script>";
    } else {
        echo "<p style='color:red; text-align:center;'>Ошибка: " . $stmt->error . "</p>";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ-панель</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f7f6; padding: 40px 20px; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 15px; box-shadow: 0 10px 20px rgba(0,0,0,0.05); }
        h2 { text-align: center; margin-bottom: 20px; color: #2c3e50; }
        label { font-weight: bold; color: #555; display: block; margin: 10px 0 5px; }
        input, textarea, select { width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid #ddd; border-radius: 8px; font-family: inherit; box-sizing: border-box;}
        button { width: 100%; padding: 12px; background: #28a745; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 1.1rem; font-weight: 600; margin-top: 10px;}
        button:hover { background: #218838; }
        .back-link { display: block; text-align: center; margin-top: 20px; color: #667eea; text-decoration: none; font-weight: bold;}
    </style>
</head>
<body>
    <div class="container">
        <h2>Добавить новый проект</h2>
        <form method="POST" action="" enctype="multipart/form-data">
            <label>Название проекта:</label>
            <input type="text" name="title" placeholder="Практическая работа №..." required>
            
            <div style="display:flex; gap:20px;">
                <div style="flex:1;">
                    <label>Модуль:</label>
                    <select name="module_name">
                        <option value="МДК 09.01">МДК 09.01</option>
                        <option value="МДК 09.02" selected>МДК 09.02</option>
                        <option value="МДК 09.03">МДК 09.03</option>
                    </select>
                </div>
                <div style="flex:1;">
                    <label>Дата выполнения:</label>
                    <input type="date" name="project_date" value="<?= date('Y-m-d') ?>" required>
                </div>
            </div>

            <label>Задача:</label>
            <textarea name="task" placeholder="Цель работы..." rows="3" required></textarea>
            
            <label>Что было сделано (Отчет):</label>
            <textarea name="work_done" placeholder="Описание хода работы..." rows="4" required></textarea>
            
            <label>Результат:</label>
            <textarea name="result" placeholder="Выводы..." rows="3" required></textarea>
            
            <label>Изображение (Загрузить с компьютера):</label>
            <input type="file" name="image_file" accept="image/*">
            
            <label>Ссылка на проект (если есть):</label>
            <input type="text" name="link" placeholder="#" value="#">
            
            <button type="submit">Сохранить проект</button>
        </form>
        <a href="index.php" class="back-link">← Вернуться на главную</a>
    </div>
</body>
</html>