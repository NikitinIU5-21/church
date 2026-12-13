<?php
// Страница алтарников (/altar/): расписание служб и отметки «Приду».
// С главной (страницы прихожан) сюда ссылок нет — только прямой адрес.
require __DIR__ . '/../lib/bootstrap.php';

$church = (string) app_config()['church_name'];
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#6e1f22">
<link rel="icon" href="<?= h(asset_url('assets/icon.svg', '../')) ?>" type="image/svg+xml">
<title>Расписание алтарников — <?= h($church) ?></title>
<link rel="stylesheet" href="<?= h(asset_url('assets/style.css', '../')) ?>">
</head>
<body>
<header class="top">
  <div class="wrap brand">
    <?= cross_svg() ?>
    <div class="brand-text">
      <p class="church"><?= h($church) ?></p>
      <h1>Расписание алтарников</h1>
    </div>
  </div>
  <div class="wrap me-row">
    <button type="button" id="me" class="me" hidden></button>
  </div>
</header>

<main class="wrap">
  <p class="hint">Нажмите «Приду» под службой, на которой сможете помогать в алтаре.</p>
  <p id="net" class="banner" role="status" hidden>Нет связи, пробуем снова…</p>
  <div id="list">
    <p class="empty">Загружаем расписание…</p>
  </div>
  <noscript><p class="empty">Включите JavaScript в браузере, чтобы отмечаться.</p></noscript>
</main>

<footer class="wrap foot">
  <a class="btn btn-outline btn-admin" href="../admin/">Вход в админку</a>
  <p class="muted small">Для настоятеля: расписание, алтарники, виды служб</p>
</footer>

<div id="toast" class="toast" role="alert" hidden></div>
<p id="sr-status" class="sr-only" role="status" aria-live="polite"></p>

<div id="who" class="overlay" hidden>
  <div class="sheet" role="dialog" aria-modal="true" aria-labelledby="who-title">
    <h2 id="who-title" tabindex="-1">Кто вы?</h2>
    <p id="who-sub" class="muted">Нажмите на своё имя</p>
    <ul id="who-list" class="who-list"></ul>
    <p id="who-empty" class="who-empty" hidden>Список алтарников пока пуст. Попросите настоятеля добавить вас.</p>
    <p id="who-missing" class="muted small">Нет вашего имени? Попросите настоятеля добавить вас.</p>
    <button type="button" id="who-cancel" class="btn btn-link">Отмена</button>
  </div>
</div>

<script src="<?= h(asset_url('assets/app.js', '../')) ?>"></script>
</body>
</html>
<?php stats_track_request('altar');
