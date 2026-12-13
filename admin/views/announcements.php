<section class="panel">
  <h2>Новое объявление</h2>
  <p class="muted">Объявления видят прихожане на главной странице, на вкладке «Объявления».</p>
  <?php if ($error): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?>
  <form method="post" action="./?p=announcements" class="form">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="do" value="announcement_save">
    <input type="hidden" name="id" value="0">
    <label for="ann-title">Заголовок</label>
    <input id="ann-title" name="title" type="text" maxlength="100" value="<?= h($form['title']) ?>" placeholder="Например, «Престольный праздник»" required>
    <label for="ann-body">Текст</label>
    <textarea id="ann-body" name="body" maxlength="5000" rows="6" required><?= h($form['body']) ?></textarea>
    <p class="muted small">Абзацы разделяйте пустой строкой. Ссылки вида https://… станут кликабельными.</p>
    <label for="ann-until">Показывать до <span class="muted">(необязательно — после этого дня объявление скроется само)</span></label>
    <input id="ann-until" name="show_until" type="date" value="<?= h($form['show_until']) ?>">
    <button type="submit" class="btn btn-primary">Опубликовать</button>
  </form>
</section>

<section class="panel">
  <h2>Объявления</h2>
  <?php if (!$items): ?>
    <p class="muted">Объявлений пока нет.</p>
  <?php else: ?>
    <ul class="people-list">
      <?php foreach ($items as $a): ?>
        <li class="<?= $a['active'] ? '' : 'is-hidden' ?>">
          <strong><?= h($a['title']) ?></strong>
          <span class="muted">· <?= h(format_day_month($a['created_at'])) ?>
            <?php if (!$a['active']): ?>· скрыто: срок вышел <?= h(format_day_month($a['show_until'])) ?>
            <?php elseif ($a['show_until'] !== ''): ?>· до <?= h(format_day_month($a['show_until'])) ?><?php endif; ?>
          </span>
          <a class="btn btn-link btn-small" href="./?p=announcement_edit&amp;id=<?= (int) $a['id'] ?>">Изменить</a>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
