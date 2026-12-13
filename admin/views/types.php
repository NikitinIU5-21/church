<section class="panel">
  <h2>Виды служб</h2>
  <p class="muted">Эти виды предлагаются при добавлении службы.</p>
  <form method="post" action="./?p=types" class="form add-row">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="do" value="type_add">
    <label for="new-type">Добавить вид службы</label>
    <input id="new-type" name="name" type="text" maxlength="60" placeholder="Например, «Молебен»" required>
    <label for="new-type-time">Время начала по умолчанию <span class="muted">(необязательно)</span></label>
    <input id="new-type-time" name="default_time" type="time">
    <button type="submit" class="btn btn-primary">Добавить</button>
  </form>
</section>

<section class="panel">
  <?php if (!$types): ?>
    <p class="muted">Список пуст. Добавьте хотя бы один вид — без него службу не внести.</p>
  <?php else: ?>
    <ul class="people-list">
      <?php foreach ($types as $t): ?>
        <li>
          <strong><?= h($t['name']) ?></strong>
          <?php if ($t['default_time'] !== ''): ?><span class="muted">· начало в <?= h((int) substr($t['default_time'], 0, 2) . substr($t['default_time'], 2)) ?></span><?php endif; ?>
          <span class="muted">· служб: <?= (int) $t['services_count'] ?></span>
          <details>
            <summary>Изменить</summary>
            <form method="post" action="./?p=types" class="form">
              <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="do" value="type_rename">
              <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
              <label for="type-<?= (int) $t['id'] ?>">Название</label>
              <input id="type-<?= (int) $t['id'] ?>" name="name" type="text" maxlength="60" value="<?= h($t['name']) ?>" required>
              <p class="muted small">Название поменяется и у уже внесённых служб этого вида.</p>
              <button type="submit" class="btn btn-outline btn-small">Переименовать</button>
            </form>
            <form method="post" action="./?p=types" class="form">
              <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="do" value="type_time">
              <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
              <label for="type-time-<?= (int) $t['id'] ?>">Время начала по умолчанию</label>
              <input id="type-time-<?= (int) $t['id'] ?>" name="default_time" type="time" value="<?= h($t['default_time']) ?>">
              <p class="muted small">Подставляется в новую службу этого вида. Оставьте пустым, чтобы не подставлять.</p>
              <button type="submit" class="btn btn-outline btn-small">Сохранить время</button>
            </form>
            <form method="post" action="./?p=types" class="form" onsubmit="return confirm('Убрать «<?= h(addslashes($t['name'])) ?>» из списка? Уже внесённые службы останутся.');">
              <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="do" value="type_delete">
              <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
              <button type="submit" class="btn btn-danger btn-small">Удалить из списка</button>
            </form>
          </details>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
