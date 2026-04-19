<?php
include 'db.php';

$res = $conn->query("SELECT * FROM reviews ORDER BY id DESC LIMIT 20");
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body {
    font-family: 'DM Sans', 'Segoe UI', sans-serif;
    background: transparent;
    padding: 16px;
}
.review {
    background: #faf7f2;
    border: 1px solid rgba(90,45,142,0.1);
    border-radius: 16px;
    padding: 16px 18px;
    margin-bottom: 12px;
    transition: transform 0.2s;
}
.review:hover { transform: translateX(4px); }
.review-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 8px;
}
.review-avatar {
    width: 32px; height: 32px;
    border-radius: 50%;
    background: linear-gradient(135deg, #5b2d8e, #8b5cf6);
    color: white;
    font-size: 13px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.review-name {
    font-size: 14px;
    font-weight: 700;
    color: #1a1025;
}
.review-stars {
    margin-left: auto;
    color: #f59e0b;
    font-size: 12px;
}
.review-text {
    font-size: 14px;
    color: #5a4d6a;
    line-height: 1.6;
}
.empty {
    text-align: center;
    padding: 40px;
    color: #b0a0c0;
    font-size: 15px;
}
</style>
</head>
<body>
<?php if ($res && $res->num_rows > 0): ?>
    <?php while ($row = $res->fetch_assoc()): 
        $initial = mb_strtoupper(mb_substr($row['username'], 0, 1));
    ?>
    <div class="review">
        <div class="review-header">
            <div class="review-avatar"><?= htmlspecialchars($initial) ?></div>
            <span class="review-name"><?= htmlspecialchars($row['username']) ?></span>
            <span class="review-stars">★★★★★</span>
        </div>
        <div class="review-text"><?= nl2br(htmlspecialchars($row['text'])) ?></div>
    </div>
    <?php endwhile; ?>
<?php else: ?>
    <div class="empty">Отзывов пока нет. Будьте первым! 💬</div>
<?php endif; ?>
</body>
</html>
