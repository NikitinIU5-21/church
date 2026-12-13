<?php $locked = service_is_locked($service, $now); $finished = service_is_finished($service, $now); ?>
<p><a href="./">← Расписание</a></p>
<section class="panel<?= $service['color'] ? ' has-color' : '' ?>"<?php if ($service['color']): ?> style="--c: <?= h($service['color']['color']) ?>; --tint: <?= h($service['color']['tint']) ?>"<?php endif; ?>>
  <p class="when"><?= h(admin_date_label($service['starts_at'], $now)) ?><?= $finished ? ' · прошла' : ($locked ? ' · идёт' : '') ?></p>
  <h2><?= h($service['title']) ?></h2>
  <?php if ($service['note'] !== ''): ?><p class="note"><?= h($service['note']) ?></p><?php endif; ?>
  <?php if ($service['color']): ?><p class="color-label"><?= h($service['color']['name']) ?></p><?php endif; ?>
  <div class="actions">
    <a class="btn btn-outline btn-small" href="./?p=service_edit&amp;id=<?= (int) $service['id'] ?>">Изменить</a>
  </div>
</section>

<section class="panel">
  <h2>Придут: <?= count($service['attendees']) ?></h2>
  <?php if (!$service['attendees']): ?>
    <p class="muted">Пока никто не отметился.</p>
  <?php else: ?>
    <ul class="people-list">
      <?php foreach ($service['attendees'] as $a): ?>
        <li class="toolbar">
          <span><?= h($a['name']) ?></span>
          <form method="post" class="inline">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="do" value="unmark">
            <input type="hidden" name="service_id" value="<?= (int) $service['id'] ?>">
            <input type="hidden" name="person_id" value="<?= (int) $a['id'] ?>">
            <button type="submit" class="btn btn-danger btn-small">Убрать</button>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <h3>Отметить алтарника</h3>
  <?php if ($others): ?>
    <form method="post" class="form">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="do" value="mark">
      <input type="hidden" name="service_id" value="<?= (int) $service['id'] ?>">
      <label for="person_id" class="sr-only">Алтарник</label>
      <select id="person_id" name="person_id" required>
        <option value="">— выберите —</option>
        <?php foreach ($others as $p): ?><option value="<?= (int) $p['id'] ?>"><?= h($p['name']) ?></option><?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-outline">Отметить</button>
    </form>
  <?php elseif (!$hasPeople): ?>
    <p class="muted">Список алтарников пуст. <a href="./?p=people">Добавьте алтарников</a>.</p>
  <?php else: ?>
    <p class="muted">Все алтарники уже отмечены.</p>
  <?php endif; ?>
</section>

<section class="panel danger-zone">
  <form method="post" onsubmit="return confirm('Удалить службу и все отметки на неё?');">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="do" value="service_delete">
    <input type="hidden" name="id" value="<?= (int) $service['id'] ?>">
    <button type="submit" class="btn btn-danger">Удалить службу</button>
  </form>
</section>
