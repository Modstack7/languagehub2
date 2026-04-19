<?php
session_start();
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = trim($_POST['password'] ?? '');

    if (empty($email) || empty($pass)) {
        $error = "Пожалуйста, заполните все поля.";
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res  = $stmt->get_result();
        $user = $res->fetch_assoc();

        if ($user && password_verify($pass, $user['password'])) {
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email']    = $user['email'];
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Неверный email или пароль. Проверьте данные и попробуйте снова.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Вход — Language Hub</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
:root {
    --ink: #1a1025; --cream: #faf7f2; --gold: #c9922a;
    --violet: #5b2d8e; --border: rgba(90,45,142,0.15);
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body {
    font-family: 'DM Sans', sans-serif; background: var(--cream);
    min-height: 100vh; display: flex; align-items: center; justify-content: center;
    position: relative; overflow: hidden;
}
body::before {
    content: ''; position: fixed; top: -200px; right: -200px;
    width: 600px; height: 600px;
    background: radial-gradient(circle, rgba(139,92,246,0.18) 0%, transparent 70%);
    pointer-events: none;
}
body::after {
    content: ''; position: fixed; bottom: -150px; left: -150px;
    width: 500px; height: 500px;
    background: radial-gradient(circle, rgba(201,146,42,0.13) 0%, transparent 70%);
    pointer-events: none;
}
.back-link {
    position: fixed; top: 28px; left: 36px;
    display: flex; align-items: center; gap: 8px;
    text-decoration: none; color: #7a6a8a; font-size: 14px; font-weight: 500;
    transition: color 0.2s; z-index: 10;
}
.back-link:hover { color: var(--violet); }
.card {
    background: white; border-radius: 28px; padding: 52px 48px;
    width: 100%; max-width: 440px; border: 1px solid var(--border);
    box-shadow: 0 20px 60px rgba(90,45,142,0.12);
    position: relative; z-index: 1;
    animation: slideUp 0.5s cubic-bezier(0.34,1.56,0.64,1) both;
}
@keyframes slideUp {
    from { opacity:0; transform: translateY(40px) scale(0.97); }
    to   { opacity:1; transform: translateY(0) scale(1); }
}
.logo { font-family: 'Playfair Display', serif; font-size: 22px; font-weight: 700; color: var(--violet); text-decoration: none; display: block; margin-bottom: 36px; }
.logo span { color: var(--gold); }
.card h2 { font-family: 'Playfair Display', serif; font-size: 32px; font-weight: 900; letter-spacing: -0.8px; margin-bottom: 8px; color: var(--ink); }
.card .subtitle { font-size: 15px; color: #7a6a8a; margin-bottom: 36px; }
.form-group { margin-bottom: 20px; }
.form-group label { display: block; font-size: 13px; font-weight: 600; color: var(--ink); margin-bottom: 8px; }
.input-wrap { position: relative; }
.input-wrap i { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #b0a0c0; font-size: 15px; pointer-events: none; }
.input-wrap input {
    width: 100%; padding: 13px 16px 13px 44px; border: 1.5px solid #e0d8ec; border-radius: 14px;
    font-family: 'DM Sans', sans-serif; font-size: 15px; background: #faf7f2; color: var(--ink);
    outline: none; transition: border-color 0.2s, box-shadow 0.2s;
}
.input-wrap input:focus { border-color: var(--violet); box-shadow: 0 0 0 3px rgba(91,45,142,0.1); background: white; }
.btn {
    width: 100%; padding: 15px; border: none; border-radius: 14px; background: var(--violet);
    color: white; font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 600;
    cursor: pointer; transition: transform 0.2s, box-shadow 0.2s, background 0.2s;
    box-shadow: 0 4px 20px rgba(91,45,142,0.35); margin-top: 8px;
    display: flex; align-items: center; justify-content: center; gap: 8px;
}
.btn:hover { transform: translateY(-2px); box-shadow: 0 8px 32px rgba(91,45,142,0.4); background: #4a1e7a; }
.error-msg {
    background: #fef2f2; border: 1px solid #fecaca; color: #dc2626;
    padding: 12px 16px; border-radius: 12px; font-size: 14px; margin-bottom: 20px;
    display: flex; align-items: center; gap: 10px;
}
.divider { text-align: center; font-size: 13px; color: #b0a0c0; margin: 24px 0; position: relative; }
.divider::before, .divider::after { content: ''; position: absolute; top: 50%; width: 42%; height: 1px; background: #e8e0f0; }
.divider::before { left: 0; } .divider::after { right: 0; }
.register-link { text-align: center; font-size: 14px; color: #7a6a8a; }
.register-link a { color: var(--violet); font-weight: 600; text-decoration: none; }
.register-link a:hover { text-decoration: underline; }
</style>
</head>
<body>
<a href="index.php" class="back-link"><i class="fas fa-arrow-left"></i> Назад</a>
<div class="card">
    <a href="index.php" class="logo">Language<span>Hub</span></a>
    <h2>Добро пожаловать</h2>
    <p class="subtitle">Войдите в свой аккаунт</p>

    <?php if (isset($_GET['registered'])): ?>
    <div style="background:#f0fdf4;border:1px solid #86efac;color:#166534;padding:12px 16px;border-radius:12px;font-size:14px;margin-bottom:20px;display:flex;align-items:center;gap:10px;">
        <i class="fas fa-check-circle"></i> Регистрация прошла успешно! Войдите в аккаунт.
    </div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
    <div class="error-msg">
        <i class="fas fa-exclamation-circle"></i>
        <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form action="login.php" method="POST">
        <div class="form-group">
            <label>Email</label>
            <div class="input-wrap">
                <i class="fas fa-envelope"></i>
                <input type="email" name="email" placeholder="ivan@mail.ru" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>
        </div>
        <div class="form-group">
            <label>Пароль</label>
            <div class="input-wrap">
                <i class="fas fa-lock"></i>
                <input type="password" name="password" placeholder="Введите пароль" required>
            </div>
        </div>
        <button type="submit" class="btn">
            <i class="fas fa-sign-in-alt"></i>
            Войти
        </button>
    </form>
    <div class="divider">или</div>
    <div class="register-link">Нет аккаунта? <a href="register.html">Зарегистрироваться</a></div>
</div>
</body>
</html>
