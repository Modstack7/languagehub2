<?php
session_start();
include 'db.php';

// Получаем всех преподавателей с языком и их курсами
$teachers = $conn->query("
    SELECT t.*, l.name AS lang_name, l.flag,
           COUNT(c.id) AS course_count
    FROM teachers t
    LEFT JOIN languages l ON t.language_id = l.id
    LEFT JOIN courses c ON c.teacher_id = t.id
    GROUP BY t.id
    ORDER BY t.full_name
");
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Преподаватели — Language Hub</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
:root{--ink:#1a1025;--cream:#faf7f2;--gold:#c9922a;--violet:#5b2d8e;--violet-light:#8b5cf6;--border:rgba(90,45,142,0.13)}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'DM Sans',sans-serif;background:var(--cream);color:var(--ink)}
header{position:sticky;top:0;z-index:100;padding:0 48px;height:72px;display:flex;align-items:center;justify-content:space-between;background:rgba(250,247,242,0.97);backdrop-filter:blur(16px);border-bottom:1px solid var(--border)}
.logo{font-family:'Playfair Display',serif;font-size:22px;font-weight:700;color:var(--violet);text-decoration:none}
.logo span{color:var(--gold)}
nav{display:flex;align-items:center;gap:24px}
nav a{color:#5a4d6a;text-decoration:none;font-size:14px;font-weight:500;transition:color .2s}
nav a:hover,nav a.active{color:var(--violet)}
.nav-btn{padding:9px 22px;background:var(--violet);color:white!important;border-radius:40px;font-size:14px;font-weight:600;transition:background .2s}
.nav-btn:hover{background:#4a1e7a}
.nav-btn-red{background:#e8506a!important}

.hero{padding:72px 48px 48px;text-align:center;background:linear-gradient(135deg,#f3eeff,var(--cream));border-bottom:1px solid var(--border)}
.hero h1{font-family:'Playfair Display',serif;font-size:48px;font-weight:900;letter-spacing:-1px;margin-bottom:12px}
.hero h1 span{color:var(--violet)}
.hero p{font-size:18px;color:#7a6a8a}

.section{max-width:1100px;margin:0 auto;padding:60px 48px 80px}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:28px}

.teacher-card{background:white;border-radius:24px;border:1px solid var(--border);padding:36px 32px;text-align:center;transition:transform .25s,box-shadow .25s}
.teacher-card:hover{transform:translateY(-6px);box-shadow:0 20px 60px rgba(90,45,142,0.14)}

.avatar{width:90px;height:90px;border-radius:50%;background:linear-gradient(135deg,var(--violet),var(--violet-light));color:white;font-size:32px;font-weight:700;display:flex;align-items:center;justify-content:center;margin:0 auto 20px}
.teacher-name{font-family:'Playfair Display',serif;font-size:22px;font-weight:700;margin-bottom:6px}
.teacher-lang{display:inline-flex;align-items:center;gap:6px;background:#ede9fe;color:var(--violet);font-size:13px;font-weight:600;padding:5px 14px;border-radius:40px;margin-bottom:16px}
.teacher-bio{font-size:14px;color:#7a6a8a;line-height:1.7;margin-bottom:20px}
.teacher-stats{display:flex;justify-content:center;gap:28px;padding-top:20px;border-top:1px solid #f0ebf8}
.stat{text-align:center}
.stat-num{font-size:22px;font-weight:700;color:var(--violet)}
.stat-lbl{font-size:12px;color:#9a8aaa;margin-top:2px}

@media(max-width:768px){header{padding:0 20px}.hero{padding:48px 20px 32px}.hero h1{font-size:32px}.section{padding:32px 20px 60px}}
</style>
</head>
<body>
<header>
    <a href="index.php" class="logo">Language<span>Hub</span></a>
    <nav>
        <a href="index.php">Главная</a>
        <a href="courses.php">Курсы</a>
        <a href="teachers.php" class="active">Преподаватели</a>
        <a href="news.php">Новости</a>
        <?php if(isset($_SESSION['user_id'])): ?>
            <a href="dashboard.php"><i class="fas fa-user"></i> <?=htmlspecialchars($_SESSION['username'])?></a>
            <a href="logout.php" class="nav-btn nav-btn-red">Выйти</a>
        <?php else: ?>
            <a href="login.php">Войти</a>
            <a href="register.html" class="nav-btn">Регистрация</a>
        <?php endif; ?>
    </nav>
</header>

<div class="hero">
    <h1>Наши <span>преподаватели</span></h1>
    <p>Опытные специалисты, влюблённые в языки и своё дело</p>
</div>

<div class="section">
    <div class="grid">
    <?php while($t = $teachers->fetch_assoc()):
        $initial = mb_strtoupper(mb_substr($t['full_name'], 0, 1));
    ?>
    <div class="teacher-card">
        <div class="avatar"><?=$initial?></div>
        <div class="teacher-name"><?=htmlspecialchars($t['full_name'])?></div>
        <div class="teacher-lang"><?=$t['flag']?> <?=htmlspecialchars($t['lang_name'])?></div>
        <div class="teacher-bio"><?=htmlspecialchars($t['bio'])?></div>
        <div class="teacher-stats">
            <div class="stat">
                <div class="stat-num"><?=$t['experience']?></div>
                <div class="stat-lbl">лет опыта</div>
            </div>
            <div class="stat">
                <div class="stat-num"><?=$t['course_count']?></div>
                <div class="stat-lbl">курсов</div>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
    </div>
</div>
</body>
</html>
