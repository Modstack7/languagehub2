<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$uid = $_SESSION['user_id'];

// Таблица users — данные пользователя
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Таблица enrollments + courses + languages — записи пользователя на курсы
$enr = $conn->prepare("
    SELECT e.*, c.title, c.level, c.duration, l.name AS lang_name, l.flag
    FROM enrollments e
    JOIN courses c ON e.course_id = c.id
    JOIN languages l ON c.language_id = l.id
    WHERE e.user_id = ?
    ORDER BY e.enrolled_at DESC
");
$enr->bind_param("i", $uid);
$enr->execute();
$enrollments = $enr->get_result();
$enr_count = $enrollments->num_rows;

// Таблица progress — пройденные уроки
$prog = $conn->prepare("SELECT COUNT(*) as done FROM progress WHERE user_id = ? AND completed = 1");
$prog->bind_param("i", $uid);
$prog->execute();
$lessons_done = $prog->get_result()->fetch_assoc()['done'] ?? 0;

// Таблица reviews — отзывы пользователя
$rev = $conn->prepare("SELECT COUNT(*) as cnt FROM reviews WHERE user_id = ?");
$rev->bind_param("i", $uid);
$rev->execute();
$rev_count = $rev->get_result()->fetch_assoc()['cnt'] ?? 0;

// Таблица requests — заявки пользователя
$req = $conn->prepare("SELECT * FROM requests WHERE email = ? ORDER BY id DESC LIMIT 3");
$req->bind_param("s", $user['email']);
$req->execute();
$requests = $req->get_result();
$req_count = $requests->num_rows;

// Таблица news — последние новости
$news = $conn->query("SELECT * FROM news ORDER BY published_at DESC LIMIT 3");

// XP и уровень
$xp = $lessons_done * 15 + $rev_count * 50 + $enr_count * 30;
$level = max(1, floor($xp / 200) + 1);
$xp_for_next = $level * 200;
$xp_progress = min(100, round(($xp % 200) / 200 * 100));

// Достижения
$all_achievements = [
    ['icon'=>'🎓','name'=>'Первая запись','desc'=>'Записался на курс'],
    ['icon'=>'🎯','name'=>'Первый урок','desc'=>'Начало пути'],
    ['icon'=>'💬','name'=>'Первый отзыв','desc'=>'Активный участник'],
    ['icon'=>'🌍','name'=>'Полиглот','desc'=>'2+ курса'],
    ['icon'=>'🏆','name'=>'Уровень 3','desc'=>'Опытный студент'],
    ['icon'=>'🔥','name'=>'10 уроков','desc'=>'Горячий старт'],
];
$earned = [];
if ($enr_count >= 1)    $earned[] = 'Первая запись';
if ($lessons_done >= 1) $earned[] = 'Первый урок';
if ($rev_count >= 1)    $earned[] = 'Первый отзыв';
if ($enr_count >= 2)    $earned[] = 'Полиглот';
if ($level >= 3)        $earned[] = 'Уровень 3';
if ($lessons_done >= 10)$earned[] = '10 уроков';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Личный кабинет — Language Hub</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
:root{--ink:#1a1025;--cream:#faf7f2;--gold:#c9922a;--violet:#5b2d8e;--violet-light:#8b5cf6;--rose:#e8506a;--border:rgba(90,45,142,0.12);--shadow:0 8px 40px rgba(90,45,142,0.13)}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'DM Sans',sans-serif;background:var(--cream);color:var(--ink);min-height:100vh}
header{position:fixed;top:0;left:0;right:0;z-index:100;padding:0 48px;height:72px;display:flex;align-items:center;justify-content:space-between;background:rgba(250,247,242,0.95);backdrop-filter:blur(16px);border-bottom:1px solid var(--border)}
.logo{font-family:'Playfair Display',serif;font-size:22px;font-weight:700;color:var(--violet);text-decoration:none}
.logo span{color:var(--gold)}
.header-right{display:flex;align-items:center;gap:16px}
nav{display:flex;gap:20px}
nav a{color:#5a4d6a;text-decoration:none;font-size:14px;font-weight:500;transition:color .2s}
nav a:hover{color:var(--violet)}
.header-avatar{width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,var(--violet),var(--violet-light));color:white;font-size:15px;font-weight:700;display:flex;align-items:center;justify-content:center}
.header-logout{display:flex;align-items:center;gap:6px;color:#7a6a8a;font-size:13px;font-weight:500;text-decoration:none;padding:8px 16px;border-radius:40px;transition:background .2s,color .2s}
.header-logout:hover{background:rgba(232,80,106,0.1);color:var(--rose)}
.layout{max-width:1100px;margin:0 auto;padding:100px 48px 60px;display:grid;grid-template-columns:280px 1fr;gap:28px;align-items:start}
.sidebar{display:flex;flex-direction:column;gap:20px}
.profile-card{background:white;border-radius:24px;padding:32px 24px;border:1px solid var(--border);box-shadow:var(--shadow);text-align:center}
.profile-avatar{width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,var(--violet),var(--violet-light));color:white;font-size:30px;font-weight:700;display:flex;align-items:center;justify-content:center;margin:0 auto 16px}
.profile-name{font-family:'Playfair Display',serif;font-size:20px;font-weight:700;margin-bottom:4px}
.profile-email{font-size:13px;color:#7a6a8a;margin-bottom:20px}
.level-badge{display:inline-flex;align-items:center;gap:6px;background:rgba(201,146,42,0.12);color:var(--gold);font-size:13px;font-weight:700;padding:6px 16px;border-radius:40px;border:1px solid rgba(201,146,42,0.25);margin-bottom:20px}
.xp-label{display:flex;justify-content:space-between;font-size:12px;color:#7a6a8a;margin-bottom:6px}
.xp-bar{height:8px;background:#e8e0f0;border-radius:4px;overflow:hidden}
.xp-fill{height:100%;border-radius:4px;background:linear-gradient(90deg,var(--violet),var(--violet-light))}
.profile-joined{font-size:12px;color:#b0a0c0;margin-top:16px}
.sidebar-stats{background:white;border-radius:24px;padding:24px;border:1px solid var(--border);box-shadow:var(--shadow)}
.sidebar-stats h4{font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#7a6a8a;margin-bottom:16px}
.stat-row{display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid #f0ecf8}
.stat-row:last-child{border-bottom:none}
.sr-label{font-size:14px;color:#5a4d6a;display:flex;align-items:center;gap:8px}
.sr-val{font-size:14px;font-weight:700;color:var(--violet)}
.main-area{display:flex;flex-direction:column;gap:24px}
.section-heading{font-family:'Playfair Display',serif;font-size:20px;font-weight:700;margin-bottom:18px}
.welcome-banner{background:linear-gradient(135deg,var(--violet),#7c3aed);color:white;border-radius:24px;padding:32px 36px;position:relative;overflow:hidden}
.welcome-banner::before{content:'';position:absolute;top:-60px;right:-60px;width:220px;height:220px;background:rgba(255,255,255,0.07);border-radius:50%}
.welcome-banner h2{font-family:'Playfair Display',serif;font-size:26px;font-weight:700;margin-bottom:8px}
.welcome-banner p{font-size:15px;opacity:.8;line-height:1.6}
.banner-chips{display:flex;gap:10px;margin-top:16px;flex-wrap:wrap}
.chip{display:inline-flex;align-items:center;gap:6px;background:rgba(255,255,255,0.15);color:white;font-size:13px;font-weight:600;padding:6px 14px;border-radius:40px}
.enr-list{display:flex;flex-direction:column;gap:14px}
.enr-card{background:white;border-radius:18px;border:1px solid var(--border);padding:20px 24px;display:flex;align-items:center;gap:16px;transition:transform .2s}
.enr-card:hover{transform:translateX(4px)}
.enr-flag{font-size:28px}
.enr-info{flex:1}
.enr-title{font-size:16px;font-weight:700;margin-bottom:4px}
.enr-meta{font-size:13px;color:#7a6a8a}
.enr-status{padding:5px 14px;border-radius:40px;font-size:12px;font-weight:600}
.status-active{background:#ede9fe;color:var(--violet)}
.status-completed{background:#dcfce7;color:#166534}
.empty-enr{background:white;border-radius:18px;border:2px dashed #e0d8ec;padding:36px;text-align:center;color:#9a8aaa}
.empty-enr a{color:var(--violet);font-weight:600;text-decoration:none}
.req-list{display:flex;flex-direction:column;gap:12px}
.req-card{background:white;border-radius:16px;border:1px solid var(--border);padding:18px 22px;display:flex;align-items:center;justify-content:space-between}
.req-course{font-size:15px;font-weight:600}
.news-list{display:flex;flex-direction:column;gap:14px}
.news-card{background:white;border-radius:18px;border:1px solid var(--border);padding:22px 26px;border-left:4px solid var(--violet);transition:transform .2s}
.news-card:hover{transform:translateX(4px)}
.news-date{font-size:12px;color:#9a8aaa;margin-bottom:8px}
.news-title{font-size:16px;font-weight:700;margin-bottom:6px}
.news-text{font-size:14px;color:#7a6a8a;line-height:1.6}
.ach-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:14px}
.ach-card{background:white;border-radius:18px;padding:18px 14px;text-align:center;border:1px solid var(--border);transition:transform .2s}
.ach-card:hover{transform:translateY(-4px)}
.ach-card.locked{opacity:.4;filter:grayscale(1)}
.ach-emoji{font-size:34px;margin-bottom:8px}
.ach-name{font-size:13px;font-weight:700;margin-bottom:3px}
.ach-desc{font-size:12px;color:#7a6a8a}
@media(max-width:860px){.layout{grid-template-columns:1fr;padding:90px 20px 40px}header{padding:0 20px}nav{display:none}}
</style>
</head>
<body>
<header>
    <a href="index.php" class="logo">Language<span>Hub</span></a>
    <div class="header-right">
        <nav>
            <a href="courses.php">Курсы</a>
            <a href="teachers.php">Преподаватели</a>
            <a href="news.php">Новости</a>
        </nav>
        <div class="header-avatar"><?=mb_strtoupper(mb_substr($user['username'],0,1))?></div>
        <a href="logout.php" class="header-logout"><i class="fas fa-sign-out-alt"></i> Выйти</a>
    </div>
</header>

<div class="layout">
    <aside class="sidebar">
        <div class="profile-card">
            <div class="profile-avatar"><?=mb_strtoupper(mb_substr($user['username'],0,1))?></div>
            <div class="profile-name"><?=htmlspecialchars($user['username'])?></div>
            <div class="profile-email"><?=htmlspecialchars($user['email'])?></div>
            <div class="level-badge"><i class="fas fa-star"></i> Уровень <?=$level?></div>
            <div class="xp-label"><span>Опыт</span><span><?=$xp?> / <?=$xp_for_next?> XP</span></div>
            <div class="xp-bar"><div class="xp-fill" style="width:<?=$xp_progress?>%"></div></div>
            <div class="profile-joined">В центре с <?=date('d.m.Y', strtotime($user['created_at']))?></div>
        </div>
        <div class="sidebar-stats">
            <h4>Статистика</h4>
            <div class="stat-row">
                <span class="sr-label"><i class="fas fa-graduation-cap" style="color:var(--violet)"></i> Активных курсов</span>
                <span class="sr-val"><?=$enr_count?></span>
            </div>
            <div class="stat-row">
                <span class="sr-label"><i class="fas fa-book" style="color:#60a5fa"></i> Уроков пройдено</span>
                <span class="sr-val"><?=$lessons_done?></span>
            </div>
            <div class="stat-row">
                <span class="sr-label"><i class="fas fa-comment" style="color:var(--gold)"></i> Отзывов</span>
                <span class="sr-val"><?=$rev_count?></span>
            </div>
            <div class="stat-row">
                <span class="sr-label"><i class="fas fa-envelope" style="color:#f97316"></i> Заявок</span>
                <span class="sr-val"><?=$req_count?></span>
            </div>
            <div class="stat-row">
                <span class="sr-label"><i class="fas fa-trophy" style="color:#eab308"></i> Достижений</span>
                <span class="sr-val"><?=count($earned)?></span>
            </div>
        </div>
    </aside>

    <main class="main-area">
        <div class="welcome-banner">
            <h2>Привет, <?=htmlspecialchars($user['username'])?>! 👋</h2>
            <p>Вы на уровне <?=$level?>. До следующего уровня осталось <?=$xp_for_next - $xp?> XP.</p>
            <div class="banner-chips">
                <span class="chip">⭐ <?=$xp?> XP</span>
                <?php if($enr_count>0): ?><span class="chip">📚 <?=$enr_count?> курс(а)</span><?php endif; ?>
                <?php if($lessons_done>0): ?><span class="chip">✅ <?=$lessons_done?> уроков</span><?php endif; ?>
            </div>
        </div>

        <!-- Мои курсы — из таблицы enrollments -->
        <div>
            <div class="section-heading">Мои курсы</div>
            <?php if($enr_count===0): ?>
            <div class="empty-enr">
                <div style="font-size:40px;margin-bottom:12px">📚</div>
                Вы ещё не записаны ни на один курс.<br><br>
                <a href="courses.php">Посмотреть все курсы →</a>
            </div>
            <?php else: ?>
            <div class="enr-list">
                <?php $enrollments->data_seek(0); while($e=$enrollments->fetch_assoc()): ?>
                <div class="enr-card">
                    <div class="enr-flag"><?=$e['flag']?></div>
                    <div class="enr-info">
                        <div class="enr-title"><?=htmlspecialchars($e['title'])?></div>
                        <div class="enr-meta"><?=htmlspecialchars($e['lang_name'])?> · <?=htmlspecialchars($e['level'])?> · <?=htmlspecialchars($e['duration'])?></div>
                    </div>
                    <span class="enr-status <?=$e['status']==='completed'?'status-completed':'status-active'?>">
                        <?=$e['status']==='completed'?'Завершён':'Активен'?>
                    </span>
                </div>
                <?php endwhile; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Заявки — из таблицы requests -->
        <?php if($req_count>0): ?>
        <div>
            <div class="section-heading">Мои заявки</div>
            <div class="req-list">
                <?php $requests->data_seek(0); while($r=$requests->fetch_assoc()): ?>
                <div class="req-card">
                    <div>
                        <div class="req-course"><?=htmlspecialchars($r['course'])?></div>
                        <div style="font-size:13px;color:#9a8aaa"><?=htmlspecialchars($r['name'])?></div>
                    </div>
                    <div style="font-size:13px;color:#9a8aaa"><?=date('d.m.Y', strtotime($r['created_at']))?></div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Новости — из таблицы news -->
        <div>
            <div class="section-heading">Последние новости</div>
            <?php if($news->num_rows===0): ?>
            <div style="color:#9a8aaa">Новостей пока нет</div>
            <?php else: ?>
            <div class="news-list">
                <?php while($n=$news->fetch_assoc()): ?>
                <div class="news-card">
                    <div class="news-date"><i class="fas fa-calendar-alt"></i> <?=date('d.m.Y', strtotime($n['published_at']))?></div>
                    <div class="news-title"><?=htmlspecialchars($n['title'])?></div>
                    <div class="news-text"><?=htmlspecialchars(mb_substr($n['content'],0,150))?>...</div>
                </div>
                <?php endwhile; ?>
                <a href="news.php" style="color:var(--violet);font-weight:600;text-decoration:none;font-size:14px">Все новости →</a>
            </div>
            <?php endif; ?>
        </div>

        <!-- Достижения -->
        <div>
            <div class="section-heading">Достижения</div>
            <div class="ach-grid">
                <?php foreach($all_achievements as $a): $locked=!in_array($a['name'],$earned); ?>
                <div class="ach-card <?=$locked?'locked':''?>">
                    <div class="ach-emoji"><?=$locked?'🔒':$a['icon']?></div>
                    <div class="ach-name"><?=$a['name']?></div>
                    <div class="ach-desc"><?=$a['desc']?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>
</div>
</body>
</html>
