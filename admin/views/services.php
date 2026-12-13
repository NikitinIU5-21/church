<div class="toolbar">
  <h2>Расписание</h2>
  <div class="toolbar-actions">
    <a class="btn btn-primary" href="./?p=service_new">+ Добавить службу</a>
    <a class="btn btn-outline" href="./?p=import">Загрузить из Excel</a>
  </div>
</div>
<nav class="tabs" aria-label="Какие службы показать">
  <a href="./"<?= $past ? '' : ' aria-current="page"' ?>>Предстоящие</a>
  <a href="./?tab=past"<?= $past ? ' aria-current="page"' : '' ?>>Прошедшие</a>
</nav>

<?php if (!$days): ?>
  <p class="empty"><?= $past ? 'Прошедших служб пока нет.' : 'Предстоящих служб нет. Нажмите «+ Добавить службу».' ?></p>
<?php endif; ?>

<?php foreach ($days as $day): ?>
  <section class="day">
    <div class="ornament" aria-hidden="true"><i></i></div>
    <h3 class="day-title">
      <?php if (!$past && $day['relative'] !== ''): ?><span class="day-badge"><?= h($day['relative']) ?></span><?php endif; ?>
      <span class="day-name"><?= h($day['label']) ?></span>
    </h3>
    <?php foreach ($day['services'] as $s): ?>
      <a class="item<?= $s['color'] ? ' has-color' : '' ?>" href="./?p=service&amp;id=<?= (int) $s['id'] ?>"<?php if ($s['color']): ?> style="--c: <?= h($s['color']['color']) ?>; --tint: <?= h($s['color']['tint']) ?>"<?php endif; ?>>
        <span class="svc-head"><span class="time"><?= h($s['time_label']) ?></span><strong class="title"><?= h($s['title']) ?></strong></span>
        <?php if ($s['note'] !== ''): ?><span class="note"><?= h($s['note']) ?></span><?php endif; ?>
        <?php if ($s['color']): ?><span class="color-label"><?= h($s['color']['name']) ?></span><?php endif; ?>
        <?php if ($s['attendees']): ?>
          <span class="who">Придут: <strong class="count"><?= count($s['attendees']) ?></strong> — <?= h(implode(', ', array_column($s['attendees'], 'name'))) ?></span>
        <?php else: ?>
          <span class="who muted">Пока никто не отметился</span>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
    <?php if (!$past): ?>
      <a class="add-day" href="./?p=service_new&amp;date=<?= h($day['day']) ?>">+ Добавить службу в этот день</a>
    <?php endif; ?>
  </section>
<?php endforeach; ?>
