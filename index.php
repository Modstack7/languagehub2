<?php
session_start();
include 'db.php';

$logged_in = isset($_SESSION['user_id']);
$username  = $logged_in ? htmlspecialchars($_SESSION['username']) : '';
$initial   = $logged_in ? mb_strtoupper(mb_substr($_SESSION['username'], 0, 1)) : '';

// Последние новости для главной
$news = $conn->query("SELECT * FROM news ORDER BY published_at DESC LIMIT 3");

// Преподаватели
$teachers = $conn->query("
    SELECT t.*, l.name AS lang_name, l.flag
    FROM teachers t LEFT JOIN languages l ON t.language_id = l.id
    ORDER BY t.id LIMIT 3
");

// Курсы из БД
$courses = $conn->query("
    SELECT c.*, l.name AS lang_name, l.flag
    FROM courses c LEFT JOIN languages l ON c.language_id = l.id
    ORDER BY c.id LIMIT 6
");

$success = $_GET['success'] ?? '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Language Hub — Центр иностранных языков</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
:root{--ink:#1a1025;--cream:#faf7f2;--gold:#c9922a;--gold-light:#f0d080;--violet:#5b2d8e;--violet-light:#8b5cf6;--rose:#e8506a;--surface:#fff;--border:rgba(90,45,142,0.12);--shadow:0 8px 40px rgba(90,45,142,0.13)}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth}
body{font-family:'DM Sans',sans-serif;background:var(--cream);color:var(--ink);overflow-x:hidden}

/* NAV */
header{position:fixed;top:0;left:0;right:0;z-index:100;padding:0 48px;height:72px;display:flex;align-items:center;justify-content:space-between;background:rgba(250,247,242,0.95);backdrop-filter:blur(16px);border-bottom:1px solid var(--border)}
.logo{font-family:'Playfair Display',serif;font-size:22px;font-weight:700;color:var(--violet);text-decoration:none;letter-spacing:-.3px}
.logo span{color:var(--gold)}
nav{display:flex;align-items:center;gap:6px}
nav a{text-decoration:none;color:var(--ink);font-size:14px;font-weight:500;padding:8px 14px;border-radius:40px;transition:background .2s,color .2s}
nav a:hover{background:var(--border);color:var(--violet)}
.nav-btn{background:var(--violet)!important;color:white!important;padding:8px 20px!important}
.nav-btn:hover{background:#4a1e7a!important}
.nav-btn-red{background:#e8506a!important;color:white!important}
.nav-btn-red:hover{background:#c0334f!important}
.nav-user{display:flex;align-items:center;gap:8px;font-size:14px;font-weight:600;color:var(--violet);padding:6px 14px;border-radius:40px;background:rgba(91,45,142,0.07);text-decoration:none}
.nav-avatar{width:28px;height:28px;border-radius:50%;background:linear-gradient(135deg,var(--violet),var(--violet-light));color:white;font-size:11px;font-weight:700;display:flex;align-items:center;justify-content:center}

/* HERO */
.hero{min-height:100vh;display:flex;align-items:center;padding:120px 48px 80px;position:relative;overflow:hidden}
.hero::before{content:'';position:absolute;top:-200px;right:-200px;width:700px;height:700px;background:radial-gradient(circle,rgba(139,92,246,0.15) 0%,transparent 70%);pointer-events:none}
.hero::after{content:'';position:absolute;bottom:-100px;left:-100px;width:500px;height:500px;background:radial-gradient(circle,rgba(201,146,42,0.12) 0%,transparent 70%);pointer-events:none}
.hero-content{max-width:640px;position:relative;z-index:1}
.hero-badge{display:inline-flex;align-items:center;gap:8px;background:rgba(201,146,42,0.12);color:var(--gold);font-size:13px;font-weight:600;padding:6px 16px;border-radius:40px;margin-bottom:24px;border:1px solid rgba(201,146,42,0.25);animation:fadeUp .6s ease both}
.hero h1{font-family:'Playfair Display',serif;font-size:clamp(42px,6vw,72px);font-weight:900;line-height:1.08;letter-spacing:-1.5px;margin-bottom:24px;animation:fadeUp .6s .1s ease both}
.hero h1 em{font-style:normal;background:linear-gradient(135deg,var(--violet),var(--rose));-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text}
.hero p{font-size:18px;font-weight:300;line-height:1.7;color:#5a4d6a;margin-bottom:40px;animation:fadeUp .6s .2s ease both}
.hero-actions{display:flex;gap:16px;flex-wrap:wrap;animation:fadeUp .6s .3s ease both}
.btn-primary{display:inline-flex;align-items:center;gap:10px;background:var(--violet);color:white;text-decoration:none;font-size:15px;font-weight:600;padding:14px 28px;border-radius:50px;border:none;cursor:pointer;transition:transform .2s,box-shadow .2s;box-shadow:0 4px 20px rgba(91,45,142,0.35)}
.btn-primary:hover{transform:translateY(-2px);box-shadow:0 8px 32px rgba(91,45,142,0.4)}
.btn-outline{display:inline-flex;align-items:center;gap:10px;background:transparent;color:var(--violet);text-decoration:none;font-size:15px;font-weight:600;padding:14px 28px;border-radius:50px;border:2px solid var(--violet);cursor:pointer;transition:background .2s,color .2s}
.btn-outline:hover{background:var(--violet);color:white}
.hero-stats{display:flex;gap:40px;margin-top:56px;animation:fadeUp .6s .4s ease both}
.stat-num{font-family:'Playfair Display',serif;font-size:32px;font-weight:700;color:var(--violet)}
.stat-label{font-size:13px;color:#7a6a8a;margin-top:2px}

/* FLOATING CARDS in hero */
.hero-visual{position:absolute;right:6%;top:50%;transform:translateY(-50%);display:flex;flex-direction:column;gap:16px;animation:fadeUp .8s .5s ease both;z-index:1}
.float-card{background:white;border-radius:20px;padding:18px 22px;border:1px solid var(--border);box-shadow:0 12px 40px rgba(90,45,142,0.12);display:flex;align-items:center;gap:14px;min-width:220px}
.float-card-icon{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0}
.float-card-text .fc-label{font-size:12px;color:#9a8aaa;margin-bottom:2px}
.float-card-text .fc-val{font-size:15px;font-weight:700;color:var(--ink)}

/* SECTIONS */
.container{max-width:1100px;margin:0 auto;padding:0 48px}
section{padding:100px 0}
.section-label{display:inline-flex;align-items:center;gap:8px;font-size:12px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--gold);margin-bottom:16px}
.section-label::before{content:'';display:block;width:24px;height:2px;background:var(--gold)}
.section-title{font-family:'Playfair Display',serif;font-size:clamp(28px,4vw,44px);font-weight:700;letter-spacing:-.8px;margin-bottom:16px;line-height:1.15}
.section-sub{font-size:16px;color:#6a5a7a;line-height:1.7;max-width:520px;margin-bottom:56px}

/* STATS STRIP */
.stats-strip{background:var(--violet);padding:48px 0}
.stats-strip-inner{max-width:1100px;margin:0 auto;padding:0 48px;display:grid;grid-template-columns:repeat(4,1fr);gap:32px;text-align:center}
.strip-num{font-family:'Playfair Display',serif;font-size:40px;font-weight:700;color:white;margin-bottom:6px}
.strip-label{font-size:14px;color:rgba(255,255,255,0.65)}

/* ABOUT */
#about{background:var(--cream)}
.about-grid{display:grid;grid-template-columns:1fr 1fr;gap:48px;align-items:start}
.about-text{padding-right:20px}
.about-text p{font-size:16px;color:#6a5a7a;line-height:1.8;margin-bottom:24px}
.about-features{display:flex;flex-direction:column;gap:18px}
.feature-card{background:white;border-radius:20px;padding:22px 24px;border:1px solid var(--border);box-shadow:var(--shadow);display:flex;gap:18px;align-items:flex-start;transition:transform .25s}
.feature-card:hover{transform:translateX(6px)}
.feature-icon{width:48px;height:48px;border-radius:14px;background:linear-gradient(135deg,var(--violet),var(--violet-light));display:flex;align-items:center;justify-content:center;color:white;font-size:18px;flex-shrink:0}
.feature-body h4{font-size:15px;font-weight:600;margin-bottom:4px}
.feature-body p{font-size:14px;color:#7a6a8a;line-height:1.5}

/* HOW IT WORKS */
#how{background:white}
.steps-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:24px;position:relative}
.steps-grid::before{content:'';position:absolute;top:36px;left:10%;right:10%;height:2px;background:linear-gradient(90deg,var(--violet),var(--violet-light));z-index:0}
.step-card{background:var(--cream);border-radius:24px;padding:32px 24px;border:1px solid var(--border);text-align:center;position:relative;z-index:1;transition:transform .25s,box-shadow .25s}
.step-card:hover{transform:translateY(-6px);box-shadow:var(--shadow)}
.step-num{width:56px;height:56px;border-radius:50%;background:linear-gradient(135deg,var(--violet),var(--violet-light));color:white;font-family:'Playfair Display',serif;font-size:22px;font-weight:700;display:flex;align-items:center;justify-content:center;margin:0 auto 20px}
.step-title{font-size:16px;font-weight:700;margin-bottom:8px}
.step-text{font-size:14px;color:#7a6a8a;line-height:1.6}

/* COURSES */
#courses{background:var(--cream)}
.courses-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:24px;margin-bottom:48px}
.course-card{background:white;border-radius:24px;padding:28px;border:1px solid var(--border);transition:transform .25s,box-shadow .25s;position:relative;overflow:hidden}
.course-card::before{content:'';position:absolute;top:0;left:0;right:0;height:4px;background:linear-gradient(90deg,var(--violet),var(--rose));opacity:0;transition:opacity .25s}
.course-card:hover{transform:translateY(-6px);box-shadow:var(--shadow)}
.course-card:hover::before{opacity:1}
.course-flag{font-size:36px;margin-bottom:14px}
.course-name{font-family:'Playfair Display',serif;font-size:20px;font-weight:700;margin-bottom:6px}
.course-desc{font-size:14px;color:#6a5a7a;line-height:1.6;margin-bottom:16px}
.course-footer-row{display:flex;align-items:center;justify-content:space-between;margin-top:auto}
.course-price{font-size:18px;font-weight:700;color:var(--violet)}
.course-price small{font-size:12px;color:#9a8aaa;font-weight:400}
.course-tags{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px}
.course-tag{font-size:12px;font-weight:600;color:var(--violet);background:rgba(91,45,142,0.08);padding:4px 12px;border-radius:20px}
.courses-cta{text-align:center}

/* TEACHERS */
#teachers{background:white}
.teachers-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:28px}
.teacher-card{background:var(--cream);border-radius:24px;padding:36px 28px;text-align:center;border:1px solid var(--border);transition:transform .25s,box-shadow .25s}
.teacher-card:hover{transform:translateY(-6px);box-shadow:var(--shadow)}
.teacher-avatar{width:88px;height:88px;border-radius:50%;background:linear-gradient(135deg,var(--violet),var(--violet-light));color:white;font-size:32px;font-weight:700;display:flex;align-items:center;justify-content:center;margin:0 auto 18px}
.teacher-name{font-family:'Playfair Display',serif;font-size:20px;font-weight:700;margin-bottom:6px}
.teacher-lang-badge{display:inline-flex;align-items:center;gap:6px;background:#ede9fe;color:var(--violet);font-size:13px;font-weight:600;padding:5px 14px;border-radius:40px;margin-bottom:14px}
.teacher-bio{font-size:14px;color:#7a6a8a;line-height:1.7;margin-bottom:18px}
.teacher-exp{display:inline-flex;align-items:center;gap:6px;font-size:13px;font-weight:600;color:#5a4d6a}

/* NEWS */
#news-section{background:var(--cream)}
.news-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:24px}
.news-card{background:white;border-radius:22px;border:1px solid var(--border);overflow:hidden;transition:transform .25s,box-shadow .25s}
.news-card:hover{transform:translateY(-4px);box-shadow:var(--shadow)}
.news-top{height:6px;background:linear-gradient(90deg,var(--violet),var(--rose))}
.news-body{padding:24px}
.news-date{font-size:12px;color:#9a8aaa;font-weight:600;margin-bottom:10px;display:flex;align-items:center;gap:6px}
.news-title{font-family:'Playfair Display',serif;font-size:18px;font-weight:700;margin-bottom:10px;line-height:1.3}
.news-text{font-size:14px;color:#7a6a8a;line-height:1.7}

/* REVIEWS */
#reviews{background:white}
.reviews-wrap{display:grid;grid-template-columns:1fr 1fr;gap:40px;align-items:start}
.reviews-form-side h3{font-family:'Playfair Display',serif;font-size:26px;font-weight:700;margin-bottom:8px}
.reviews-form-side p{font-size:15px;color:#6a5a7a;margin-bottom:28px}
.form-box{background:var(--cream);border-radius:24px;padding:32px;border:1px solid var(--border)}
.form-group{margin-bottom:18px}
.form-group label{display:block;font-size:13px;font-weight:600;color:var(--ink);margin-bottom:8px}
.form-group input,.form-group select,.form-group textarea{width:100%;padding:13px 16px;border:1.5px solid #e0d8ec;border-radius:14px;font-family:'DM Sans',sans-serif;font-size:15px;background:white;color:var(--ink);transition:border-color .2s,box-shadow .2s;outline:none;appearance:none}
.form-group input:focus,.form-group select:focus,.form-group textarea:focus{border-color:var(--violet);box-shadow:0 0 0 3px rgba(91,45,142,0.1)}
.form-group textarea{resize:vertical;min-height:100px}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.reviews-list-box{background:var(--cream);border-radius:24px;border:1px solid var(--border);overflow:hidden}
.reviews-list-header{padding:18px 24px;border-bottom:1px solid var(--border);font-size:14px;font-weight:600;color:#7a6a8a;display:flex;align-items:center;gap:8px}
.reviews-iframe{width:100%;height:420px;border:none;display:block}

/* ENROLL FORM */
#enroll{background:var(--violet)}
.enroll-wrap{display:grid;grid-template-columns:1fr 1fr;gap:64px;align-items:center}
.enroll-left h2{font-family:'Playfair Display',serif;font-size:40px;font-weight:700;color:white;margin-bottom:16px;line-height:1.2}
.enroll-left p{font-size:16px;color:rgba(255,255,255,0.75);line-height:1.7;margin-bottom:28px}
.enroll-perks{display:flex;flex-direction:column;gap:12px}
.perk{display:flex;align-items:center;gap:12px;color:rgba(255,255,255,0.85);font-size:15px}
.perk i{color:var(--gold-light);font-size:16px;width:20px}
.enroll-form-box{background:white;border-radius:28px;padding:40px}
.enroll-form-box h3{font-family:'Playfair Display',serif;font-size:24px;font-weight:700;margin-bottom:6px}
.enroll-form-box p{font-size:14px;color:#7a6a8a;margin-bottom:28px}

/* FOOTER */
footer{background:var(--ink);color:rgba(255,255,255,0.7);padding:60px 48px 40px}
.footer-grid{max-width:1100px;margin:0 auto;display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:48px;margin-bottom:48px}
.footer-brand .logo{color:var(--gold-light)}
.footer-brand p{margin-top:16px;font-size:14px;line-height:1.7}
.footer-col h4{color:white;font-size:14px;font-weight:600;margin-bottom:16px}
.footer-col a{display:block;color:rgba(255,255,255,0.55);text-decoration:none;font-size:14px;margin-bottom:10px;transition:color .2s}
.footer-col a:hover{color:var(--gold-light)}
.footer-bottom{max-width:1100px;margin:0 auto;padding-top:24px;border-top:1px solid rgba(255,255,255,0.1);display:flex;justify-content:space-between;align-items:center;font-size:13px}
.social-links{display:flex;gap:10px;margin-top:20px}
.social-links a{width:36px;height:36px;border-radius:50%;background:rgba(255,255,255,0.08);color:rgba(255,255,255,0.6);display:flex;align-items:center;justify-content:center;text-decoration:none;transition:background .2s,color .2s}
.social-links a:hover{background:var(--gold);color:white}

/* TOAST */
.toast{position:fixed;bottom:32px;right:32px;background:white;border-left:4px solid #22c55e;color:var(--ink);padding:16px 24px;border-radius:14px;box-shadow:0 8px 32px rgba(0,0,0,0.15);font-size:15px;font-weight:500;z-index:9999;transform:translateY(80px);opacity:0;transition:all .4s cubic-bezier(0.34,1.56,0.64,1);display:flex;align-items:center;gap:12px}
.toast.show{transform:translateY(0);opacity:1}
.toast i{color:#22c55e;font-size:18px}

/* ANIMATIONS */
@keyframes fadeUp{from{opacity:0;transform:translateY(24px)}to{opacity:1;transform:translateY(0)}}
.reveal{opacity:0;transform:translateY(28px);transition:opacity .6s ease,transform .6s ease}
.reveal.visible{opacity:1;transform:translateY(0)}

/* RESPONSIVE */
@media(max-width:1024px){.hero-visual{display:none}}
@media(max-width:768px){
    header{padding:0 20px}
    .hero{padding:100px 20px 60px}
    .container{padding:0 20px}
    section{padding:72px 0}
    .about-grid,.reviews-wrap,.enroll-wrap{grid-template-columns:1fr}
    .courses-grid,.teachers-grid,.news-grid{grid-template-columns:1fr}
    .steps-grid{grid-template-columns:1fr 1fr}
    .steps-grid::before{display:none}
    .footer-grid{grid-template-columns:1fr;gap:28px}
    .stats-strip-inner{grid-template-columns:1fr 1fr;gap:24px}
    .form-row{grid-template-columns:1fr}
    .hero-stats{gap:24px}
    .enroll-form-box{padding:24px}
}
</style>
</head>
<body>

<header>
    <a href="index.php" class="logo">Language<span>Hub</span></a>
    <nav>
        <a href="#about">О центре</a>
        <a href="courses.php">Курсы</a>
        <a href="teachers.php">Преподаватели</a>
        <a href="news.php">Новости</a>
        <a href="#reviews">Отзывы</a>
        <?php if($logged_in): ?>
            <a href="dashboard.php" class="nav-user">
                <div class="nav-avatar"><?=$initial?></div>
                <?=$username?>
            </a>
            <a href="logout.php" class="nav-btn-red" style="padding:8px 18px;border-radius:40px;font-size:14px;font-weight:600;text-decoration:none">Выйти</a>
        <?php else: ?>
            <a href="login.php">Войти</a>
            <a href="register.html" class="nav-btn">Регистрация</a>
        <?php endif; ?>
    </nav>
</header>

<!-- HERO -->
<section class="hero">
    <div class="hero-content">
        <div class="hero-badge"><i class="fas fa-star"></i> Рейтинг 4.9 · Более 500 выпускников</div>
        <h1>Говори на любом<br><em>языке мира</em></h1>
        <p>Современный центр иностранных языков с персональным подходом. Английский, немецкий, испанский — выбери свой путь к свободному общению.</p>
        <div class="hero-actions">
            <a href="#enroll" class="btn-primary"><i class="fas fa-graduation-cap"></i> Записаться на курс</a>
            <a href="courses.php" class="btn-outline"><i class="fas fa-book-open"></i> Все курсы</a>
        </div>
        <div class="hero-stats">
            <div class="stat-item"><div class="stat-num">8+</div><div class="stat-label">лет работы</div></div>
            <div class="stat-item"><div class="stat-num">500+</div><div class="stat-label">выпускников</div></div>
            <div class="stat-item"><div class="stat-num">97%</div><div class="stat-label">довольных</div></div>
        </div>
    </div>

    <!-- Floating cards -->
    <div class="hero-visual">
        <div class="float-card">
            <div class="float-card-icon" style="background:#ede9fe">🇬🇧</div>
            <div class="float-card-text">
                <div class="fc-label">Самый популярный</div>
                <div class="fc-val">Английский язык</div>
            </div>
        </div>
        <div class="float-card">
            <div class="float-card-icon" style="background:#fef3c7">⭐</div>
            <div class="float-card-text">
                <div class="fc-label">Рейтинг студентов</div>
                <div class="fc-val">4.9 / 5.0</div>
            </div>
        </div>
        <div class="float-card">
            <div class="float-card-icon" style="background:#dcfce7">🏆</div>
            <div class="float-card-text">
                <div class="fc-label">Успешных выпускников</div>
                <div class="fc-val">500+ человек</div>
            </div>
        </div>
        <div class="float-card">
            <div class="float-card-icon" style="background:#fce7f3">📅</div>
            <div class="float-card-text">
                <div class="fc-label">Ближайший старт</div>
                <div class="fc-val">1 мая 2026</div>
            </div>
        </div>
    </div>
</section>

<!-- STATS STRIP -->
<div class="stats-strip">
    <div class="stats-strip-inner">
        <div><div class="strip-num">6</div><div class="strip-label">языков обучения</div></div>
        <div><div class="strip-num">15</div><div class="strip-label">преподавателей</div></div>
        <div><div class="strip-num">500+</div><div class="strip-label">выпускников</div></div>
        <div><div class="strip-num">8</div><div class="strip-label">лет работы</div></div>
    </div>
</div>

<!-- ABOUT -->
<section id="about">
    <div class="container">
        <div class="about-grid">
            <div class="about-text reveal">
                <div class="section-label">О нас</div>
                <div class="section-title">Место, где рождается<br>уверенность в языке</div>
                <p>Language Hub — это больше чем языковой центр. Мы создаём среду, где каждый студент достигает реального результата через живую практику и грамотную методику.</p>
                <p>С 2018 года мы помогаем людям открыть мир через язык — для карьеры, путешествий, учёбы или просто удовольствия. Малые группы, опытные преподаватели и персональный подход гарантируют результат.</p>
                <a href="courses.php" class="btn-primary" style="margin-top:8px"><i class="fas fa-arrow-right"></i> Смотреть курсы</a>
            </div>
            <div class="about-features reveal">
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-users"></i></div>
                    <div class="feature-body"><h4>Малые группы</h4><p>Максимум 8 человек в группе — каждый получает внимание преподавателя</p></div>
                </div>
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-chart-line"></i></div>
                    <div class="feature-body"><h4>Трекинг прогресса</h4><p>Личный кабинет с XP, статистикой и достижениями по вашему обучению</p></div>
                </div>
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-certificate"></i></div>
                    <div class="feature-body"><h4>Международные сертификаты</h4><p>Подготовка к IELTS, TOEFL, DELE, Goethe-Zertifikat</p></div>
                </div>
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-laptop"></i></div>
                    <div class="feature-body"><h4>Онлайн и офлайн</h4><p>Занятия в удобном формате — в классе или через Zoom</p></div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- HOW IT WORKS -->
<section id="how">
    <div class="container">
        <div class="section-label reveal">Как это работает</div>
        <div class="section-title reveal">4 шага до свободного языка</div>
        <p class="section-sub reveal">Простой и понятный путь от первого урока до уверенного общения</p>
        <div class="steps-grid">
            <div class="step-card reveal">
                <div class="step-num">1</div>
                <div class="step-title">Оставьте заявку</div>
                <div class="step-text">Заполните форму или позвоните нам. Мы свяжемся в течение часа и ответим на все вопросы.</div>
            </div>
            <div class="step-card reveal">
                <div class="step-num">2</div>
                <div class="step-title">Пройдите тест</div>
                <div class="step-text">Бесплатное тестирование определит ваш уровень и поможет выбрать подходящую группу.</div>
            </div>
            <div class="step-card reveal">
                <div class="step-num">3</div>
                <div class="step-title">Начните учиться</div>
                <div class="step-text">Посещайте занятия, выполняйте домашние задания и отслеживайте прогресс в личном кабинете.</div>
            </div>
            <div class="step-card reveal">
                <div class="step-num">4</div>
                <div class="step-title">Получите сертификат</div>
                <div class="step-text">По окончании курса получите сертификат и подготовьтесь к международному экзамену.</div>
            </div>
        </div>
    </div>
</section>

<!-- COURSES (из БД) -->
<section id="courses">
    <div class="container">
        <div class="section-label reveal">Программы</div>
        <div class="section-title reveal">Наши курсы</div>
        <p class="section-sub reveal">Выберите язык и уровень — от начинающего до продвинутого</p>
        <div class="courses-grid">
        <?php while($c = $courses->fetch_assoc()):
            $price_fmt = number_format($c['price'], 0, '.', ' ');
        ?>
        <div class="course-card reveal">
            <div class="course-flag"><?=$c['flag']?></div>
            <div class="course-name"><?=htmlspecialchars($c['title'])?></div>
            <div class="course-tags">
                <span class="course-tag"><?=htmlspecialchars($c['level'])?></span>
                <span class="course-tag"><?=htmlspecialchars($c['duration'])?></span>
            </div>
            <div class="course-desc"><?=htmlspecialchars($c['description'])?></div>
            <div class="course-footer-row">
                <span class="course-price"><?=$price_fmt?> ₽ <small>/ курс</small></span>
                <a href="courses.php" class="btn-primary" style="padding:9px 18px;font-size:13px">Подробнее</a>
            </div>
        </div>
        <?php endwhile; ?>
        </div>
        <div class="courses-cta reveal">
            <a href="courses.php" class="btn-outline"><i class="fas fa-th-large"></i> Все курсы и цены</a>
        </div>
    </div>
</section>

<!-- TEACHERS (из БД) -->
<section id="teachers">
    <div class="container">
        <div class="section-label reveal">Команда</div>
        <div class="section-title reveal">Наши преподаватели</div>
        <p class="section-sub reveal">Опытные специалисты, влюблённые в языки и своё дело</p>
        <div class="teachers-grid">
        <?php while($t = $teachers->fetch_assoc()):
            $initial_t = mb_strtoupper(mb_substr($t['full_name'], 0, 1));
        ?>
        <div class="teacher-card reveal">
            <div class="teacher-avatar"><?=$initial_t?></div>
            <div class="teacher-name"><?=htmlspecialchars($t['full_name'])?></div>
            <div class="teacher-lang-badge"><?=$t['flag']?> <?=htmlspecialchars($t['lang_name'])?></div>
            <div class="teacher-bio"><?=htmlspecialchars($t['bio'])?></div>
            <div class="teacher-exp"><i class="fas fa-briefcase" style="color:var(--gold)"></i> <?=$t['experience']?> лет опыта</div>
        </div>
        <?php endwhile; ?>
        </div>
        <div style="text-align:center;margin-top:40px" class="reveal">
            <a href="teachers.php" class="btn-outline"><i class="fas fa-users"></i> Все преподаватели</a>
        </div>
    </div>
</section>

<!-- NEWS (из БД) -->
<section id="news-section">
    <div class="container">
        <div class="section-label reveal">Новости</div>
        <div class="section-title reveal">Последние новости</div>
        <p class="section-sub reveal">Следите за событиями и акциями нашего центра</p>
        <div class="news-grid">
        <?php while($n = $news->fetch_assoc()): ?>
        <div class="news-card reveal">
            <div class="news-top"></div>
            <div class="news-body">
                <div class="news-date"><i class="fas fa-calendar-alt"></i><?=date('d.m.Y', strtotime($n['published_at']))?></div>
                <div class="news-title"><?=htmlspecialchars($n['title'])?></div>
                <div class="news-text"><?=htmlspecialchars(mb_substr($n['content'], 0, 120))?>...</div>
            </div>
        </div>
        <?php endwhile; ?>
        </div>
        <div style="text-align:center;margin-top:36px" class="reveal">
            <a href="news.php" class="btn-outline"><i class="fas fa-newspaper"></i> Все новости</a>
        </div>
    </div>
</section>

<!-- REVIEWS -->
<section id="reviews">
    <div class="container">
        <div class="section-label reveal">Отзывы</div>
        <div class="section-title reveal">Что говорят студенты</div>
        <div class="reviews-wrap">
            <div class="reviews-form-side reveal">
                <h3>Оставить отзыв</h3>
                <p>Поделитесь своим опытом обучения в Language Hub</p>
                <div class="form-box">
                    <form action="add_review.php" method="POST">
                        <div class="form-group">
                            <label>Ваш отзыв</label>
                            <textarea name="text" placeholder="Расскажите о своём опыте..." required></textarea>
                        </div>
                        <button type="submit" class="btn-primary" style="width:100%;justify-content:center">
                            <i class="fas fa-comment-dots"></i> Опубликовать отзыв
                        </button>
                    </form>
                </div>
            </div>
            <div class="reveal">
                <div class="reviews-list-box">
                    <div class="reviews-list-header"><i class="fas fa-star" style="color:#f59e0b"></i> Последние отзывы</div>
                    <iframe class="reviews-iframe" src="reviews.php"></iframe>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ENROLL FORM -->
<section id="enroll" style="background:var(--violet);padding:100px 0">
    <div class="container">
        <div class="enroll-wrap">
            <div class="enroll-left reveal">
                <h2>Начни учиться<br>уже сегодня</h2>
                <p>Оставь заявку — мы свяжемся с тобой в течение часа, ответим на все вопросы и запишем на пробный урок.</p>
                <div class="enroll-perks">
                    <div class="perk"><i class="fas fa-check-circle"></i> Бесплатный пробный урок</div>
                    <div class="perk"><i class="fas fa-check-circle"></i> Тест на определение уровня</div>
                    <div class="perk"><i class="fas fa-check-circle"></i> Гибкое расписание</div>
                    <div class="perk"><i class="fas fa-check-circle"></i> Онлайн и офлайн форматы</div>
                </div>
            </div>
            <div class="enroll-form-box reveal">
                <h3>Записаться на курс</h3>
                <p>Мы свяжемся с вами в течение часа</p>
                <form action="submit_course.php" method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Ваше имя</label>
                            <input type="text" name="name" placeholder="Иван Иванов" required>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" placeholder="ivan@mail.ru" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Выберите курс</label>
                        <select name="course">
                            <option value="Английский">🇬🇧 Английский язык</option>
                            <option value="Немецкий">🇩🇪 Немецкий язык</option>
                            <option value="Испанский">🇪🇸 Испанский язык</option>
                            <option value="Французский">🇫🇷 Французский язык</option>
                            <option value="Китайский">🇨🇳 Китайский язык</option>
                        </select>
                    </div>
                    <button type="submit" class="btn-primary" style="width:100%;justify-content:center;font-size:16px;padding:16px">
                        <i class="fas fa-paper-plane"></i> Отправить заявку
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>

<!-- FOOTER -->
<footer>
    <div class="footer-grid">
        <div class="footer-brand">
            <a href="index.php" class="logo">Language<span style="color:var(--gold)">Hub</span></a>
            <p>Современный центр иностранных языков.<br>Москва, ул. Пушкина 10, оф. 5</p>
            <div class="social-links">
                <a href="#"><i class="fab fa-vk"></i></a>
                <a href="#"><i class="fab fa-telegram"></i></a>
                <a href="#"><i class="fab fa-whatsapp"></i></a>
            </div>
        </div>
        <div class="footer-col">
            <h4>Навигация</h4>
            <a href="#about">О центре</a>
            <a href="courses.php">Курсы</a>
            <a href="teachers.php">Преподаватели</a>
            <a href="news.php">Новости</a>
            <a href="#reviews">Отзывы</a>
        </div>
        <div class="footer-col">
            <h4>Аккаунт</h4>
            <?php if($logged_in): ?>
            <a href="dashboard.php">Личный кабинет</a>
            <a href="logout.php">Выйти</a>
            <?php else: ?>
            <a href="login.php">Войти</a>
            <a href="register.html">Регистрация</a>
            <?php endif; ?>
        </div>
        <div class="footer-col">
            <h4>Контакты</h4>
            <a href="mailto:info@languagehub.ru">info@languagehub.ru</a>
            <a href="tel:+79991234567">+7 999 123-45-67</a>
            <a href="#">Пн–Пт: 9:00–21:00</a>
            <a href="#">Сб: 10:00–18:00</a>
        </div>
    </div>
    <div class="footer-bottom">
        <span>© 2026 Language Hub. Все права защищены.</span>
        <span>Сделано с ❤️ в Москве</span>
    </div>
</footer>

<div class="toast" id="toast"><i class="fas fa-check-circle"></i> Заявка успешно отправлена!</div>

<script>
// Toast при успешной заявке
if(new URLSearchParams(window.location.search).get('success')){
    const t=document.getElementById('toast');
    t.classList.add('show');
    setTimeout(()=>t.classList.remove('show'),5000);
}
// Scroll reveal
const obs=new IntersectionObserver((entries)=>{
    entries.forEach((e,i)=>{if(e.isIntersecting)setTimeout(()=>e.target.classList.add('visible'),i*80)});
},{threshold:0.1});
document.querySelectorAll('.reveal').forEach(el=>obs.observe(el));
</script>
</body>
</html>
