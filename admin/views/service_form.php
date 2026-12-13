<?php $isNew = !$form['id']; ?>
<section class="panel">
  <h2><?= $isNew ? 'Новая служба' : 'Изменить службу' ?></h2>
  <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
  <form method="post" action="./?p=<?= $isNew ? 'service_new' : 'service_edit&amp;id=' . (int) $form['id'] ?>" class="form">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="do" value="service_save">
    <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">

    <fieldset class="types">
      <legend>Вид службы</legend>
      <?php if (!$types): ?>
        <p class="error">Список видов служб пуст. Сначала добавьте вид в разделе <a href="./?p=types">«Виды служб»</a>.</p>
      <?php endif; ?>
      <?php foreach ($types as $t): ?>
        <label class="type-option">
          <input type="radio" name="title" value="<?= h($t) ?>" data-time="<?= h($typeTimes[$t]) ?>"<?= $form['title'] === $t ? ' checked' : '' ?> required>
          <span><?= h($t) ?><?php if ($typeTimes[$t] !== ''): ?> <span class="muted type-time">· обычно в <?= h((int) substr($typeTimes[$t], 0, 2) . substr($typeTimes[$t], 2)) ?></span><?php endif; ?></span>
        </label>
      <?php endforeach; ?>
      <?php if ($form['title'] !== '' && !in_array($form['title'], $types, true)): ?>
        <p class="muted small">Сейчас у службы указано «<?= h($form['title']) ?>» — такого вида больше нет в списке. Выберите вид.</p>
      <?php endif; ?>
      <p class="small"><a href="./?p=types">Нужен другой вид? Добавьте его в разделе «Виды служб»</a></p>
    </fieldset>

    <fieldset class="types">
      <legend>Цвет праздника <span class="muted">(необязательно)</span></legend>
      <label class="type-option">
        <input type="radio" name="color_id" value=""<?= (string) $form['color_id'] === '' ? ' checked' : '' ?>>
        <span>Без цвета</span>
      </label>
      <?php foreach ($colors as $c): ?>
        <label class="type-option">
          <input type="radio" name="color_id" value="<?= (int) $c['id'] ?>"<?= (string) $form['color_id'] === (string) $c['id'] ? ' checked' : '' ?>>
          <span class="swatch" style="--c: <?= h($c['color']) ?>"></span><span><?= h($c['name']) ?></span>
        </label>
      <?php endforeach; ?>
      <p class="small"><a href="./?p=colors">Нужен другой цвет? Добавьте его в разделе «Цвета праздников»</a></p>
    </fieldset>

    <div class="row">
      <div>
        <label for="date">Дата</label>
        <input id="date" name="date" type="date" value="<?= h($form['date']) ?>" required>
      </div>
      <div>
        <label for="time">Время</label>
        <input id="time" name="time" type="time" value="<?= h($form['time']) ?>" required>
      </div>
    </div>

    <label for="note">Комментарий <span class="muted">(необязательно, например «Акафист вмц. Екатерине»)</span></label>
    <textarea id="note" name="note" maxlength="500"><?= h($form['note']) ?></textarea>

    <?php if ($isNew): ?>
      <label for="repeat">Повторять каждую неделю</label>
      <select id="repeat" name="repeat">
        <?php for ($i = 1; $i <= 12; $i++): ?>
          <option value="<?= $i ?>"<?= (int) $form['repeat'] === $i ? ' selected' : '' ?>><?= $i === 1 ? 'Не повторять (одна служба)' : $i . ($i <= 4 ? ' недели' : ' недель') . ' подряд' ?></option>
        <?php endfor; ?>
      </select>
    <?php endif; ?>

    <div class="actions">
      <button type="submit" class="btn btn-primary"><?= $isNew ? 'Добавить' : 'Сохранить' ?></button>
      <a class="btn btn-link" href="<?= $isNew ? './' : './?p=service&amp;id=' . (int) $form['id'] ?>">Отмена</a>
    </div>
  </form>
</section>
<?php if ($isNew): ?>
<script>
// При выборе вида службы подставляем её обычное время начала,
// если время ещё не вводили вручную.
(function () {
  var time = document.getElementById('time');
  var auto = time.value === ''; // время ещё не вводили руками
  time.addEventListener('input', function () { auto = time.value === ''; });
  Array.prototype.forEach.call(document.querySelectorAll('input[name="title"]'), function (radio) {
    radio.addEventListener('change', function () {
      if (!radio.checked || !auto) return;
      // У вида есть обычное время — подставляем; нет — убираем подставленное от прошлого вида.
      time.value = radio.getAttribute('data-time') || '';
    });
  });
})();
</script>
<?php endif; ?>
