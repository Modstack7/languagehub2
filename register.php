<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: register.html");
    exit;
}

$name  = trim($_POST['username'] ?? '');
$email = trim($_POST['email']    ?? '');
$pass  = trim($_POST['password'] ?? '');

$errors = [];
if (empty($name))            $errors[] = "Введите имя.";
if (empty($email))           $errors[] = "Введите email.";
if (strlen($pass) < 6)       $errors[] = "Пароль должен содержать минимум 6 символов.";
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Некорректный формат email.";

if (empty($errors)) {
    // Check if email already exists
    $chk = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $chk->bind_param("s", $email);
    $chk->execute();
    $chk->store_result();
    if ($chk->num_rows > 0) {
        $errors[] = "Пользователь с таким email уже зарегистрирован.";
    }
}

if (empty($errors)) {
    $hash = password_hash($pass, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $name, $email, $hash);
    $stmt->execute();
    header("Location: login.php?registered=1");
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Регистрация — Language Hub</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
:root { --ink:#1a1025; --cream:#faf7f2; --gold:#c9922a; --violet:#5b2d8e; --border:rgba(90,45,142,0.15); }
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'DM Sans',sans-serif;background:var(--cream);min-height:100vh;display:flex;align-items:center;justify-content:center;position:relative;overflow:hidden}
body::before{content:'';position:fixed;top:-200px;right:-200px;width:600px;height:600px;background:radial-gradient(circle,rgba(139,92,246,0.18) 0%,transparent 70%);pointer-events:none}
body::after{content:'';position:fixed;bottom:-150px;left:-150px;width:500px;height:500px;background:radial-gradient(circle,rgba(201,146,42,0.13) 0%,transparent 70%);pointer-events:none}
.back-link{position:fixed;top:28px;left:36px;display:flex;align-items:center;gap:8px;text-decoration:none;color:#7a6a8a;font-size:14px;font-weight:500;transition:color .2s;z-index:10}
.back-link:hover{color:var(--violet)}
.card{background:white;border-radius:28px;padding:52px 48px;width:100%;max-width:460px;border:1px solid var(--border);box-shadow:0 20px 60px rgba(90,45,142,0.12);position:relative;z-index:1;animation:slideUp .5s cubic-bezier(0.34,1.56,0.64,1) both}
@keyframes slideUp{from{opacity:0;transform:translateY(40px) scale(0.97)}to{opacity:1;transform:translateY(0) scale(1)}}
.logo{font-family:'Playfair Display',serif;font-size:22px;font-weight:700;color:var(--violet);text-decoration:none;display:block;margin-bottom:36px}
.logo span{color:var(--gold)}
.card h2{font-family:'Playfair Display',serif;font-size:32px;font-weight:900;letter-spacing:-0.8px;margin-bottom:8px;color:var(--ink)}
.subtitle{font-size:15px;color:#7a6a8a;margin-bottom:36px}
.form-group{margin-bottom:20px}
.form-group label{display:block;font-size:13px;font-weight:600;color:var(--ink);margin-bottom:8px}
.input-wrap{position:relative}
.input-wrap i{position:absolute;left:16px;top:50%;transform:translateY(-50%);color:#b0a0c0;font-size:15px;pointer-events:none}
.input-wrap input{width:100%;padding:13px 16px 13px 44px;border:1.5px solid #e0d8ec;border-radius:14px;font-family:'DM Sans',sans-serif;font-size:15px;background:#faf7f2;color:var(--ink);outline:none;transition:border-color .2s,box-shadow .2s}
.input-wrap input:focus{border-color:var(--violet);box-shadow:0 0 0 3px rgba(91,45,142,0.1);background:white}
.password-strength{height:4px;border-radius:2px;background:#e8e0f0;margin-top:8px;overflow:hidden}
.password-strength-bar{height:100%;width:0%;transition:width .3s,background .3s;border-radius:2px}
.btn{width:100%;padding:15px;border:none;border-radius:14px;background:var(--violet);color:white;font-family:'DM Sans',sans-serif;font-size:16px;font-weight:600;cursor:pointer;transition:transform .2s,box-shadow .2s,background .2s;box-shadow:0 4px 20px rgba(91,45,142,0.35);margin-top:8px;display:flex;align-items:center;justify-content:center;gap:8px}
.btn:hover{transform:translateY(-2px);box-shadow:0 8px 32px rgba(91,45,142,0.4);background:#4a1e7a}
.error-msg{background:#fef2f2;border:1px solid #fecaca;color:#dc2626;padding:12px 16px;border-radius:12px;font-size:14px;margin-bottom:20px}
.error-msg li{margin-left:16px;margin-top:4px}
.divider{text-align:center;font-size:13px;color:#b0a0c0;margin:24px 0;position:relative}
.divider::before,.divider::after{content:'';position:absolute;top:50%;width:42%;height:1px;background:#e8e0f0}
.divider::before{left:0}.divider::after{right:0}
.login-link{text-align:center;font-size:14px;color:#7a6a8a}
.login-link a{color:var(--violet);font-weight:600;text-decoration:none}
.login-link a:hover{text-decoration:underline}
</style>
</head>
<body>
<a href="index.php" class="back-link"><i class="fas fa-arrow-left"></i> Назад</a>
<div class="card">
    <a href="index.php" class="logo">Language<span>Hub</span></a>
    <h2>Создать аккаунт</h2>
    <p class="subtitle">Присоединитесь к Language Hub сегодня</p>

    <?php if (!empty($errors)): ?>
    <div class="error-msg">
        <i class="fas fa-exclamation-circle"></i> <strong>Исправьте ошибки:</strong>
        <ul><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <form action="register.php" method="POST">
        <div class="form-group">
            <label>Ваше имя</label>
            <div class="input-wrap">
                <i class="fas fa-user"></i>
                <input type="text" name="username" placeholder="Иван Иванов" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
            </div>
        </div>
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
                <input type="password" name="password" id="password" placeholder="Минимум 6 символов" required>
            </div>
            <div class="password-strength"><div class="password-strength-bar" id="strengthBar"></div></div>
        </div>
        <button type="submit" class="btn">
            <i class="fas fa-user-plus"></i>
            Зарегистрироваться
        </button>
    </form>
    <div class="divider">уже есть аккаунт?</div>
    <div class="login-link"><a href="login.php">Войти в существующий аккаунт</a></div>
</div>
<script>
const pw = document.getElementById('password');
const bar = document.getElementById('strengthBar');
pw.addEventListener('input', () => {
    const v = pw.value; let score = 0;
    if (v.length >= 6) score++;
    if (v.length >= 10) score++;
    if (/[A-Z]/.test(v)) score++;
    if (/[0-9]/.test(v)) score++;
    if (/[^A-Za-z0-9]/.test(v)) score++;
    const colors = ['','#ef4444','#f97316','#eab308','#22c55e','#16a34a'];
    bar.style.width = (score * 20) + '%';
    bar.style.background = colors[score] || '';
});
</script>
</body>
</html>
