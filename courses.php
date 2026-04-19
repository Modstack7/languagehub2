<?php
session_start();
include 'db.php';

// Получаем все курсы с языком и преподавателем
$courses = $conn->query("
    SELECT c.*, l.name AS lang_name, l.flag, t.full_name AS teacher_name, t.experience
    FROM courses c
    LEFT JOIN languages l ON c.language_id = l.id
    LEFT JOIN teachers t ON c.teacher_id = t.id
    ORDER BY l.name, c.level
");

// Все языки для фильтра
$langs = $conn->query("SELECT * FROM languages ORDER BY name");

$success = $_GET['enrolled'] ?? '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Курсы — Language Hub</title>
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
.nav-btn-red{background:#e8506a!important}.nav-btn-red:hover{background:#c0334f!important}

.hero{padding:72px 48px 48px;text-align:center;background:linear-gradient(135deg,#f3eeff,var(--cream));border-bottom:1px solid var(--border)}
.hero h1{font-family:'Playfair Display',serif;font-size:48px;font-weight:900;letter-spacing:-1px;margin-bottom:12px}
.hero h1 span{color:var(--violet)}
.hero p{font-size:18px;color:#7a6a8a}

.filters{display:flex;gap:10px;flex-wrap:wrap;justify-content:center;padding:32px 48px 0}
.filter-btn{padding:8px 20px;border:1.5px solid var(--border);border-radius:40px;background:white;color:#5a4d6a;font-size:14px;font-weight:500;cursor:pointer;transition:all .2s}
.filter-btn:hover,.filter-btn.active{background:var(--violet);color:white;border-color:var(--violet)}

.courses-wrap{max-width:1200px;margin:0 auto;padding:40px 48px 80px}
.courses-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:28px}

.course-card{background:white;border-radius:24px;border:1px solid var(--border);overflow:hidden;display:flex;flex-direction:column;transition:transform .25s,box-shadow .25s}
.course-card:hover{transform:translateY(-6px);box-shadow:0 20px 60px rgba(90,45,142,0.14)}
.course-top{height:8px;background:linear-gradient(90deg,var(--violet),var(--violet-light))}
.course-top.en{background:linear-gradient(90deg,#1d4ed8,#60a5fa)}
.course-top.de{background:linear-gradient(90deg,#374151,#9ca3af)}
.course-top.es{background:linear-gradient(90deg,#b91c1c,#f87171)}
.course-top.fr{background:linear-gradient(90deg,#1e40af,#ef4444)}
.course-top.zh{background:linear-gradient(90deg,#dc2626,#fbbf24)}

.course-body{padding:24px;flex:1;display:flex;flex-direction:column}
.course-meta{display:flex;gap:8px;margin-bottom:14px;flex-wrap:wrap}
.badge{padding:4px 12px;border-radius:40px;font-size:12px;font-weight:600}
.badge-lang{background:#ede9fe;color:var(--violet)}
.badge-level{background:#fef3c7;color:#92400e}
.course-title{font-family:'Playfair Display',serif;font-size:20px;font-weight:700;margin-bottom:8px;line-height:1.3}
.course-desc{font-size:14px;color:#7a6a8a;line-height:1.6;margin-bottom:16px;flex:1}
.teacher-row{display:flex;align-items:center;gap:8px;font-size:13px;color:#7a6a8a;margin-bottom:16px}
.teacher-avatar{width:28px;height:28px;border-radius:50%;background:linear-gradient(135deg,var(--violet),var(--violet-light));color:white;font-size:11px;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.course-footer{display:flex;align-items:center;justify-content:space-between;padding-top:16px;border-top:1px solid #f0ebf8}
.course-duration{display:flex;align-items:center;gap:5px;font-size:13px;color:#9a8aaa}
.course-price{font-size:18px;font-weight:700;color:var(--violet)}
.course-price small{font-size:12px;font-weight:400;color:#9a8aaa}
.enroll-btn{width:100%;margin-top:16px;padding:12px;border:none;border-radius:12px;background:var(--violet);color:white;font-family:'DM Sans',sans-serif;font-size:14px;font-weight:600;cursor:pointer;transition:all .2s;display:flex;align-items:center;justify-content:center;gap:7px}
.enroll-btn:hover{background:#4a1e7a;transform:translateY(-2px)}

.success-banner{background:#f0fdf4;border:1px solid #86efac;color:#166534;padding:14px 20px;border-radius:14px;display:flex;align-items:center;gap:10px;margin-bottom:28px;font-size:14px;font-weight:500}

/* MODAL */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(26,16,37,0.6);z-index:200;align-items:center;justify-content:center;backdrop-filter:blur(4px)}
.modal-overlay.open{display:flex}
.modal{background:white;border-radius:24px;padding:40px;width:100%;max-width:440px;box-shadow:0 30px 80px rgba(90,45,142,0.25);animation:popIn .3s cubic-bezier(0.34,1.56,0.64,1) both}
@keyframes popIn{from{opacity:0;transform:scale(0.9)}to{opacity:1;transform:scale(1)}}
.modal h3{font-family:'Playfair Display',serif;font-size:24px;font-weight:700;margin-bottom:8px}
.modal p{color:#7a6a8a;font-size:15px;margin-bottom:24px}
.modal .fg{margin-bottom:16px}
.modal label{display:block;font-size:13px;font-weight:600;margin-bottom:7px}
.modal input,.modal select{width:100%;padding:12px 16px;border:1.5px solid #e0d8ec;border-radius:12px;font-family:'DM Sans',sans-serif;font-size:15px;background:#faf7f2;color:var(--ink);outline:none;transition:border-color .2s}
.modal input:focus{border-color:var(--violet)}
.modal-btns{display:flex;gap:12px;margin-top:24px}
.modal-btns button{flex:1;padding:13px;border:none;border-radius:12px;font-family:'DM Sans',sans-serif;font-size:15px;font-weight:600;cursor:pointer;transition:all .2s}
.btn-cancel{background:#f3eeff;color:var(--violet)}
.btn-submit{background:var(--violet);color:white;box-shadow:0 4px 16px rgba(91,45,142,0.3)}
.btn-submit:hover{background:#4a1e7a}
@media(max-width:768px){header{padding:0 20px}.hero{padding:48px 20px 32px}.hero h1{font-size:32px}.courses-wrap{padding:24px 20px 60px}.filters{padding:24px 20px 0}}
</style>
</head>
<body>
<header>
    <a href="index.php" class="logo">Language<span>Hub</span></a>
    <nav>
        <a href="index.php">Главная</a>
        <a href="courses.php" class="active">Курсы</a>
        <a href="teachers.php">Преподаватели</a>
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
    <h1>Наши <span>курсы</span></h1>
    <p>Выберите язык и уровень — начните учиться уже сегодня</p>
</div>

<div class="filters">
    <button class="filter-btn active" onclick="filterBy('all',this)">Все курсы</button>
    <?php $langs->data_seek(0); while($l=$langs->fetch_assoc()): ?>
    <button class="filter-btn" onclick="filterBy('<?=htmlspecialchars($l['name'])?>',this)"><?=$l['flag']?> <?=htmlspecialchars($l['name'])?></button>
    <?php endwhile; ?>
</div>

<div class="courses-wrap">
    <?php if($success): ?>
    <div class="success-banner"><i class="fas fa-check-circle"></i> Заявка отправлена! Мы свяжемся с вами по email.</div>
    <?php endif; ?>

    <div class="courses-grid">
    <?php
    $cls_map = ['Английский'=>'en','Немецкий'=>'de','Испанский'=>'es','Французский'=>'fr','Китайский'=>'zh'];
    while($c = $courses->fetch_assoc()):
        $cls = $cls_map[$c['lang_name']] ?? '';
        $price_fmt = number_format($c['price'],0,'.',' ');
        $teacher_initial = $c['teacher_name'] ? mb_strtoupper(mb_substr($c['teacher_name'],0,1)) : '?';
    ?>
    <div class="course-card" data-lang="<?=htmlspecialchars($c['lang_name'])?>">
        <div class="course-top <?=$cls?>"></div>
        <div class="course-body">
            <div class="course-meta">
                <span class="badge badge-lang"><?=$c['flag']?> <?=htmlspecialchars($c['lang_name'])?></span>
                <span class="badge badge-level"><?=htmlspecialchars($c['level'])?></span>
            </div>
            <div class="course-title"><?=htmlspecialchars($c['title'])?></div>
            <div class="course-desc"><?=htmlspecialchars($c['description'])?></div>
            <?php if($c['teacher_name']): ?>
            <div class="teacher-row">
                <div class="teacher-avatar"><?=$teacher_initial?></div>
                <?=htmlspecialchars($c['teacher_name'])?> · <?=$c['experience']?> лет опыта
            </div>
            <?php endif; ?>
            <div class="course-footer">
                <span class="course-duration"><i class="fas fa-clock"></i> <?=htmlspecialchars($c['duration'])?></span>
                <span class="course-price"><?=$price_fmt?> ₽ <small>/ курс</small></span>
            </div>
            <button class="enroll-btn" onclick="openModal(<?=$c['id']?>, '<?=addslashes($c['title'])?>')">
                <i class="fas fa-graduation-cap"></i> Записаться на курс
            </button>
        </div>
    </div>
    <?php endwhile; ?>
    </div>
</div>

<!-- Modal -->
<div class="modal-overlay" id="enrollModal">
    <div class="modal">
        <h3>Запись на курс</h3>
        <p id="modal-title">Заполните форму и мы свяжемся с вами</p>
        <form action="submit_course.php" method="POST">
            <input type="hidden" name="course" id="modal-course">
            <div class="fg"><label>Ваше имя</label>
                <input type="text" name="name" placeholder="Иван Иванов" value="<?=htmlspecialchars($_SESSION['username']??'')?>" required>
            </div>
            <div class="fg"><label>Email</label>
                <input type="email" name="email" placeholder="ivan@mail.ru" value="<?=htmlspecialchars($_SESSION['email']??'')?>" required>
            </div>
            <div class="modal-btns">
                <button type="button" class="btn-cancel" onclick="closeModal()">Отмена</button>
                <button type="submit" class="btn-submit"><i class="fas fa-paper-plane"></i> Отправить</button>
            </div>
        </form>
    </div>
</div>
<script>
function openModal(id, title) {
    document.getElementById('modal-title').textContent = 'Курс: ' + title;
    document.getElementById('modal-course').value = title;
    document.getElementById('enrollModal').classList.add('open');
}
function closeModal() { document.getElementById('enrollModal').classList.remove('open'); }
document.getElementById('enrollModal').addEventListener('click', e => { if(e.target===document.getElementById('enrollModal')) closeModal(); });
function filterBy(lang, btn) {
    document.querySelectorAll('.filter-btn').forEach(b=>b.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('.course-card').forEach(card => {
        card.style.display = (lang==='all' || card.dataset.lang===lang) ? '' : 'none';
    });
}
</script>
</body>
</html>
