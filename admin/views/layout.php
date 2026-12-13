<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#6e1f22">
<link rel="icon" href="../assets/icon.svg" type="image/svg+xml">
<title>Админка — Расписание алтарников</title>
<link rel="stylesheet" href="../assets/style.css?v=<?= h((string) @filemtime(__DIR__ . '/../../assets/style.css')) ?>">
</head>
<body class="admin">
<header class="top">
  <div class="wrap brand">
    <?= cross_svg() ?>
    <div class="brand-text">
      <p class="church"><?= h((string) app_config()['church_name']) ?></p>
      <h1><a href="./">Расписание алтарников</a> <span class="badge">админка</span></h1>
    </div>
  </div>
  <?php if ($loggedIn): ?>
  <nav class="wrap nav" aria-label="Разделы">
    <a href="./"<?= in_array($view, ['services', 'service', 'service_form', 'import'], true) ? ' aria-current="page"' : '' ?>>Расписание</a>
    <a href="./?p=people"<?= $view === 'people' ? ' aria-current="page"' : '' ?>>Алтарники</a>
    <a href="./?p=types"<?= $view === 'types' ? ' aria-current="page"' : '' ?>>Виды служб</a>
    <a href="./?p=colors"<?= $view === 'colors' ? ' aria-current="page"' : '' ?>>Цвета праздников</a>
    <a href="./?p=announcements"<?= in_array($view, ['announcements', 'announcement_form'], true) ? ' aria-current="page"' : '' ?>>Объявления</a>
    <a href="./?p=stats"<?= $view === 'stats' ? ' aria-current="page"' : '' ?>>Статистика</a>
    <a href="./?p=settings"<?= $view === 'settings' ? ' aria-current="page"' : '' ?>>Настройки</a>
    <a href="../" target="_blank" rel="noopener">Страница прихожан ↗</a>
    <a href="../altar/" target="_blank" rel="noopener">Страница алтарников ↗</a>
    <form method="post" action="./" class="inline">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="do" value="logout">
      <button type="submit" class="nav-btn">Выйти</button>
    </form>
  </nav>
  <?php endif; ?>
</header>
<main class="wrap">
  <?php if ($flash !== null): ?>
  <p class="flash" role="status"><?= h($flash) ?></p>
  <?php endif; ?>
  <?= $content ?>
</main>
</body>
</html>
