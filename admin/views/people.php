<section class="panel">
  <h2>Алтарники</h2>
  <p class="muted">Алтарники выбирают себя из этого списка на общей странице. Сначала внесите всех, потом раздайте ссылку.</p>
  <form method="post" action="./?p=people" class="form add-row">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="do" value="person_add">
    <label for="new-person">Добавить алтарника</label>
    <input id="new-person" name="name" type="text" maxlength="40" autocapitalize="words" placeholder="Имя, например «Пётр»" required>
    <button type="submit" class="btn btn-primary">Добавить</button>
  </form>
</section>

<section class="panel">
  <?php if (!$people): ?>
    <p class="muted">Пока в списке никого нет.</p>
  <?php else: ?>
    <ul class="people-list">
      <?php foreach ($people as $p): ?>
        <li>
          <strong><?= h($p['name']) ?></strong>
          <span class="muted">· отметок: <?= (int) $p['attendance_count'] ?></span>
          <details>
            <summary>Изменить</summary>
            <form method="post" action="./?p=people" class="form">
              <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="do" value="person_rename">
              <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
              <label for="name-<?= (int) $p['id'] ?>">Имя</label>
              <input id="name-<?= (int) $p['id'] ?>" name="name" type="text" maxlength="40" value="<?= h($p['name']) ?>" required>
              <button type="submit" class="btn btn-outline btn-small">Переименовать</button>
            </form>
            <?php if (count($people) > 1): ?>
            <form method="post" action="./?p=people" class="form" onsubmit="return confirm('Перенести все отметки и удалить «<?= h(addslashes($p['name'])) ?>»?');">
              <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="do" value="person_merge">
              <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
              <label for="into-<?= (int) $p['id'] ?>">Это тот же человек, что и…</label>
              <select id="into-<?= (int) $p['id'] ?>" name="into_id" required>
                <option value="">— выберите —</option>
                <?php foreach ($people as $o): if ($o['id'] === $p['id']) continue; ?>
                  <option value="<?= (int) $o['id'] ?>"><?= h($o['name']) ?></option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="btn btn-outline btn-small">Объединить</button>
            </form>
            <?php endif; ?>
            <form method="post" action="./?p=people" class="form" onsubmit="return confirm('Удалить «<?= h(addslashes($p['name'])) ?>» из списка вместе со всеми его отметками?');">
              <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="do" value="person_delete">
              <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
              <button type="submit" class="btn btn-danger btn-small">Удалить</button>
            </form>
          </details>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
