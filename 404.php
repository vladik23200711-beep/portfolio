<?php
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>404 - Страница не найдена</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f7f6; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; text-align: center; }
        .container { background: white; padding: 50px; border-radius: 15px; box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        h1 { font-size: 6rem; color: #667eea; margin: 0; line-height: 1; }
        h2 { color: #2c3e50; margin-bottom: 20px; }
        p { color: #666; margin-bottom: 30px; }
        .btn { padding: 12px 25px; background: #667eea; color: white; text-decoration: none; border-radius: 8px; font-weight: bold; transition: background 0.3s; }
        .btn:hover { background: #5a6fd6; }
    </style>
</head>
<body>
    <div class="container">
        <h1>404</h1>
        <h2>Упс! Страница не найдена</h2>
        <p>Возможно, она была удалена или вы ввели неверный адрес.</p>
        <a href="index.php" class="btn">Вернуться на главную</a>
    </div>
</body>
</html>