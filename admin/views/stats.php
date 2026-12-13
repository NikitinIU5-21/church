<?php
$s = $stats;
$fromLabel = format_day_month($s['from']);
$toLabel = format_day_month($s['to']);
if (substr($s['from'], 0, 4) !== substr($s['to'], 0, 4)) {
    $fromLabel .= ' ' . substr($s['from'], 0, 4);
    $toLabel .= ' ' . substr($s['to'], 0, 4);
}
$empty = $s['visitors'] === 0 && $s['pages']['calendar']['views'] === 0;

$top = stats_axis_top($s['series'] ? max(array_column($s['series'], 'visitors')) : 0);
$n = count($s['series']);
$labelStep = max(1, (int) ceil($n / 7));
$unit = $s['days'] <= 31 ? 'по дням' : ($s['days'] <= 120 ? 'по неделям' : 'по месяцам');
?>
<section class="panel">
  <h2>Статистика посещений</h2>
  <nav class="tabs stats-tabs" aria-label="Период">
    <?php foreach (STATS_PERIODS as $days => $label): ?>
      <a href="./?p=stats&amp;period=<?= (int) $days ?>"<?= $days === $s['days'] ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <p class="muted">С <?= h($fromLabel) ?> по <?= h($toLabel) ?> (сегодня включительно).</p>

  <?php if ($empty): ?>
    <p class="empty">За этот период заходов нет. Цифры появятся, когда люди откроют сайт.</p>
  <?php else: ?>
    <div class="stat-tiles">
      <p class="stat"><span class="stat-value"><?= (int) $s['visitors'] ?></span>
        <span class="stat-label">Посетители</span></p>
      <p class="stat"><span class="stat-value"><?= (int) $s['views'] ?></span>
        <span class="stat-label">Просмотры страниц</span></p>
    </div>

    <figure class="chart">
      <figcaption>Посетители <?= h($unit) ?></figcaption>
      <div class="chart-plot">
        <span class="chart-grid" style="bottom: 100%"><span><?= (int) $top ?></span></span>
        <?php if ($top % 2 === 0): ?>
          <span class="chart-grid" style="bottom: 50%"><span><?= (int) ($top / 2) ?></span></span>
        <?php endif; ?>
        <div class="chart-bars">
          <?php foreach ($s['series'] as $i => $b): ?>
            <?php $side = $i < $n / 3 ? ' tip-start' : ($i >= $n * 2 / 3 ? ' tip-end' : ''); ?>
            <div class="chart-col<?= $side ?>" tabindex="0" style="--h: <?= round($b['visitors'] / $top * 100, 2) ?>%">
              <?php if ($b['visitors'] > 0): ?>
                <span class="chart-bar"></span>
              <?php endif; ?>
              <span class="sr-only"><?= h($b['title']) ?>: посетителей <?= (int) $b['visitors'] ?>, просмотров <?= (int) $b['views'] ?></span>
              <span class="chart-tip" aria-hidden="true"><?= h($b['title']) ?><br>
                Посетителей: <b><?= (int) $b['visitors'] ?></b><br>Просмотров: <?= (int) $b['views'] ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="chart-x" aria-hidden="true">
        <?php foreach ($s['series'] as $i => $b): ?>
          <span><?php if (($n - 1 - $i) % $labelStep === 0): ?><?= h($b['label']) ?><?php if ($b['sub'] !== ''): ?><br><?= h($b['sub']) ?><?php endif; ?><?php endif; ?></span>
        <?php endforeach; ?>
      </div>
    </figure>

    <details class="stats-details">
      <summary>Показать таблицей</summary>
      <div class="table-scroll">
        <table class="stats-table stats-days">
          <tr><th scope="col"><?= $s['days'] <= 31 ? 'День' : ($s['days'] <= 120 ? 'Неделя' : 'Месяц') ?></th><th scope="col">Посетители</th><th scope="col">Просмотры</th></tr>
          <?php foreach (array_reverse($s['series']) as $b): ?>
            <tr><td><?= h($b['title']) ?></td><td><?= (int) $b['visitors'] ?></td><td><?= (int) $b['views'] ?></td></tr>
          <?php endforeach; ?>
        </table>
      </div>
    </details>
  <?php endif; ?>
</section>

<?php if (!$empty): ?>
<section class="panel">
  <h2>По страницам</h2>
  <div class="table-scroll">
    <table class="stats-table">
      <tr><th scope="col">Страница</th><th scope="col">Посетители</th><th scope="col">Просмотры</th></tr>
      <?php foreach (['schedule', 'announcements', 'altar'] as $key): ?>
        <tr><td><?= h(STATS_PAGES[$key]) ?></td><td><?= (int) $s['pages'][$key]['visitors'] ?></td><td><?= (int) $s['pages'][$key]['views'] ?></td></tr>
      <?php endforeach; ?>
    </table>
  </div>
  <p class="muted">Скачали расписание в календарь: <?= (int) $s['pages']['calendar']['views'] ?> раз
    (людей: <?= (int) $s['pages']['calendar']['visitors'] ?>).</p>
</section>

<?php
$meters = [
    ['Откуда пришли', $s['sources'], '«Напрямую» — набрали адрес, открыли закладку или ссылку из мессенджера: WhatsApp и Telegram часто не сообщают сайту, откуда пришёл человек.'],
    ['С каких устройств', $s['devices'], ''],
];
?>
<?php foreach ($meters as $m): list($title, $rows, $note) = $m; ?>
<section class="panel">
  <h2><?= h($title) ?></h2>
  <?php if (!$rows): ?>
    <p class="muted">Нет данных.</p>
  <?php else: ?>
    <?php $sum = array_sum(array_column($rows, 'visitors')); $max = max(array_column($rows, 'visitors')); ?>
    <ul class="meters">
      <?php foreach ($rows as $r): ?>
        <li>
          <span class="meter-label"><?= h($r['label']) ?></span>
          <span class="meter-value"><?= (int) $r['visitors'] ?> · <?= (int) round($r['visitors'] / $sum * 100) ?>%</span>
          <span class="meter-track" aria-hidden="true"><span class="meter-fill" style="width: <?= round($r['visitors'] / $max * 100, 2) ?>%"></span></span>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php if ($note !== ''): ?><p class="muted small"><?= h($note) ?></p><?php endif; ?>
  <?php endif; ?>
</section>
<?php endforeach; ?>
<?php endif; ?>

<section class="panel">
  <h2>Как считается</h2>
  <ul class="hints">
    <li><b>Посетитель</b> — один человек за один день. Кто заходил три дня, посчитан трижды.</li>
    <li><b>Просмотр</b> — каждое открытие страницы, в том числе повторное.</li>
    <li>Не считаются роботы поисковиков, превью ссылок в мессенджерах и ваши собственные заходы с устройств, где вы входили в админку.</li>
    <li>Счётчик не ставит посетителям cookie и не хранит их IP-адреса — только день, страницу, откуда пришли и тип устройства. Записи хранятся чуть больше года.</li>
  </ul>
</section>
