<?php
// Выбор цвета: готовый набор (радио-кнопки) или свой цвет. $current — '#rrggbb' или ''.
$colorPicker = function (string $idPrefix, string $current) use ($presets) {
    $isPreset = $current !== '' && isset($presets[$current]);
    $custom = $current !== '' && !$isPreset ? $current : '#8a1c1c';
    ob_start(); ?>
    <fieldset class="palette">
      <legend>Цвет</legend>
      <?php foreach ($presets as $hex => $label): ?>
        <label class="palette-option" title="<?= h($label) ?>">
          <input type="radio" name="preset" value="<?= h($hex) ?>"<?= ($isPreset && $current === $hex) || ($current === '' && $hex === array_key_first($presets)) ? ' checked' : '' ?> required>
          <span class="swatch" style="--c: <?= h($hex) ?>"></span><span class="palette-name"><?= h($label) ?></span>
        </label>
      <?php endforeach; ?>
      <span class="palette-custom">
        <label class="palette-option">
          <input type="radio" name="preset" value="custom"<?= $current !== '' && !$isPreset ? ' checked' : '' ?>>
          <span class="palette-name">Свой цвет:</span>
        </label>
        <?php // Поле цвета — вне label: клик по нему не отмечает радиокнопку сам, поэтому отмечаем её при выборе цвета. ?>
        <input type="color" name="custom" value="<?= h($custom) ?>" aria-label="Свой цвет" id="<?= h($idPrefix) ?>-custom" oninput="this.form.querySelector('input[name=preset][value=custom]').checked = true" onchange="this.form.querySelector('input[name=preset][value=custom]').checked = true">
      </span>
    </fieldset>
    <?php return ob_get_clean();
};
?>
<section class="panel">
  <h2>Цвета праздников</h2>
  <p class="muted">Цветом подсвечиваются праздничные службы. Название цвета видят прихожане под расписанием, например «Большой праздник» — красный.</p>
  <form method="post" action="./?p=colors" class="form">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="do" value="color_add">
    <label for="new-color">Добавить цвет — название</label>
    <input id="new-color" name="name" type="text" maxlength="40" placeholder="Например, «Великий пост»" required>
    <?= $colorPicker('new', '') ?>
    <button type="submit" class="btn btn-primary">Добавить</button>
  </form>
</section>

<section class="panel">
  <?php if (!$colors): ?>
    <p class="muted">Палитра пуста. Добавьте цвет — тогда его можно будет выбрать у службы.</p>
  <?php else: ?>
    <ul class="people-list">
      <?php foreach ($colors as $c): ?>
        <li>
          <span class="swatch" style="--c: <?= h($c['color']) ?>"></span>
          <strong><?= h($c['name']) ?></strong>
          <span class="muted">· служб: <?= (int) $c['services_count'] ?></span>
          <details>
            <summary>Изменить</summary>
            <form method="post" action="./?p=colors" class="form">
              <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="do" value="color_update">
              <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
              <label for="color-<?= (int) $c['id'] ?>">Название</label>
              <input id="color-<?= (int) $c['id'] ?>" name="name" type="text" maxlength="40" value="<?= h($c['name']) ?>" required>
              <?= $colorPicker('color-' . (int) $c['id'], $c['color']) ?>
              <button type="submit" class="btn btn-outline btn-small">Сохранить</button>
            </form>
            <form method="post" action="./?p=colors" class="form" onsubmit="return confirm(<?= h(json_encode('Удалить «' . $c['name'] . '»?' . ($c['services_count'] ? ' У служб (' . $c['services_count'] . ') пропадёт подсветка.' : ''), JSON_UNESCAPED_UNICODE)) ?>);">
              <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="do" value="color_delete">
              <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
              <button type="submit" class="btn btn-danger btn-small">Удалить</button>
            </form>
          </details>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
