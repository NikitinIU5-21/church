<p><a href="./?p=announcements">← Объявления</a></p>
<section class="panel">
  <h2>Изменить объявление</h2>
  <?php if ($error): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?>
  <form method="post" action="./?p=announcement_edit&amp;id=<?= (int) $form['id'] ?>" class="form">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="do" value="announcement_save">
    <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
    <label for="ann-title">Заголовок</label>
    <input id="ann-title" name="title" type="text" maxlength="100" value="<?= h($form['title']) ?>" required>
    <label for="ann-body">Текст</label>
    <textarea id="ann-body" name="body" maxlength="5000" rows="8" required><?= h($form['body']) ?></textarea>
    <p class="muted small">Абзацы разделяйте пустой строкой. Ссылки вида https://… станут кликабельными.</p>
    <label for="ann-until">Показывать до <span class="muted">(необязательно)</span></label>
    <input id="ann-until" name="show_until" type="date" value="<?= h($form['show_until']) ?>">
    <div class="actions">
      <button type="submit" class="btn btn-primary">Сохранить</button>
      <a class="btn btn-link" href="./?p=announcements">Отмена</a>
    </div>
  </form>
</section>

<section class="panel danger-zone">
  <form method="post" action="./?p=announcements" onsubmit="return confirm(<?= h(json_encode('Удалить объявление «' . $form['title'] . '»? Его нельзя будет вернуть.', JSON_UNESCAPED_UNICODE)) ?>);">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="do" value="announcement_delete">
    <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
    <button type="submit" class="btn btn-danger btn-small">Удалить объявление</button>
  </form>
</section>
