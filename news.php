<?php
session_start();
include 'db.php';

// Получаем все новости из таблицы news
$news = $conn->query("SELECT * FROM news ORDER BY published_at DESC");
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Новости — Language Hub</title>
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

.section{max-width:860px;margin:0 auto;padding:60px 48px 80px}

.news-card{background:white;border-radius:24px;border:1px solid var(--border);padding:36px 40px;margin-bottom:24px;transition:transform .2s,box-shadow .2s;position:relative;overflow:hidden}
.news-card::before{content:'';position:absolute;left:0;top:0;bottom:0;width:4px;background:linear-gradient(180deg,var(--violet),var(--violet-light))}
.news-card:hover{transform:translateY(-4px);box-shadow:0 16px 50px rgba(90,45,142,0.12)}
.news-date{font-size:12px;color:#9a8aaa;font-weight:600;text-transform:uppercase;letter-spacing:1px;margin-bottom:12px;display:flex;align-items:center;gap:6px}
.news-title{font-family:'Playfair Display',serif;font-size:24px;font-weight:700;margin-bottom:14px;color:var(--ink);line-height:1.3}
.news-content{font-size:15px;color:#5a4d6a;line-height:1.8}

.empty{text-align:center;padding:60px;color:#9a8aaa;font-size:16px}

@media(max-width:768px){header{padding:0 20px}.hero{padding:48px 20px 32px}.hero h1{font-size:32px}.section{padding:32px 20px 60px}.news-card{padding:24px 24px 24px 28px}}
</style>
</head>
<body>
<header>
    <a href="index.php" class="logo">Language<span>Hub</span></a>
    <nav>
        <a href="index.php">Главная</a>
        <a href="courses.php">Курсы</a>
        <a href="teachers.php">Преподаватели</a>
        <a href="news.php" class="active">Новости</a>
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
    <h1>Новости <span>центра</span></h1>
    <p>Объявления, акции и обновления Language Hub</p>
</div>

<div class="section">
    <?php if($news->num_rows === 0): ?>
        <div class="empty">Новостей пока нет</div>
    <?php else: ?>
        <?php while($n = $news->fetch_assoc()): ?>
        <div class="news-card">
            <div class="news-date">
                <i class="fas fa-calendar-alt"></i>
                <?=date('d.m.Y', strtotime($n['published_at']))?>
            </div>
            <div class="news-title"><?=htmlspecialchars($n['title'])?></div>
            <div class="news-content"><?=nl2br(htmlspecialchars($n['content']))?></div>
        </div>
        <?php endwhile; ?>
    <?php endif; ?>
</div>
</body>
</html>
