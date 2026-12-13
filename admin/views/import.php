<?php
$dateLabel = function (string $ymd): string {
    return $ymd === '' ? '' : substr($ymd, 8, 2) . '.' . substr($ymd, 5, 2) . '.' . substr($ymd, 0, 4);
};
$timeLabel = function (string $hm): string {
    return $hm === '' ? '' : (int) substr($hm, 0, 2) . substr($hm, 2);
};
?>
<?php if ($pending === null): ?>
<section class="panel">
  <h2>Загрузка служб из Excel</h2>
  <?php if ($error !== null): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?>
  <p>Одна строка — одна служба. Колонки: <strong>Дата</strong>, <strong>Время</strong>, <strong>Служба</strong>, <strong>Комментарий</strong>, <strong>Цвет</strong>.</p>
  <ul class="hints">
    <li>Если время не указано — подставится обычное время вида службы.</li>
    <li>Если дата не указана — возьмётся из строки выше.</li>
    <li>Цвет — название из раздела «Цвета праздников»; можно не заполнять.</li>
    <li>Службы, которые уже есть на сайте, пропускаются — файл можно загружать повторно.</li>
    <li>Перед добавлением вы увидите проверку: что добавится и где ошибки.</li>
  </ul>
  <p><a class="btn btn-outline" href="./?p=import&amp;do=template">Скачать образец</a></p>

  <form method="post" action="./?p=import" enctype="multipart/form-data" class="form">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="do" value="import_check">
    <label for="file">Файл с расписанием <span class="muted">(.xlsx или .csv, до 2 МБ)</span></label>
    <input id="file" name="file" type="file" accept=".xlsx,.csv" required>
    <button type="submit" class="btn btn-primary">Проверить файл</button>
  </form>
  <?php if (!$hasZip): ?>
    <p class="muted small">На хостинге нет модуля zip: файлы .xlsx не читаются, сохраняйте таблицу как CSV.</p>
  <?php endif; ?>
</section>

<section class="panel">
  <h3>Виды служб для колонки «Служба»</h3>
  <?php if (!$types): ?>
    <p class="muted">Список пуст. Сначала добавьте виды в разделе <a href="./?p=types">«Виды служб»</a>.</p>
  <?php else: ?>
    <ul class="hints">
      <?php foreach ($types as $t): ?>
        <li><?= h($t['name']) ?><?php if ($t['default_time'] !== ''): ?> <span class="muted">· обычно в <?= h($timeLabel($t['default_time'])) ?></span><?php endif; ?></li>
      <?php endforeach; ?>
    </ul>
    <p class="small"><a href="./?p=types">Нужен другой вид? Добавьте его в разделе «Виды служб»</a></p>
  <?php endif; ?>
  <h3>Цвета для колонки «Цвет»</h3>
  <?php if (!$colors): ?>
    <p class="muted">Палитра пуста — колонку «Цвет» оставьте пустой или добавьте цвета в разделе <a href="./?p=colors">«Цвета праздников»</a>.</p>
  <?php else: ?>
    <ul class="hints">
      <?php foreach ($colors as $c): ?>
        <li><span class="swatch" style="--c: <?= h($c['color']) ?>"></span> <?= h($c['name']) ?></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<?php else: ?>
<?php $result = $pending['result']; ?>
<section class="panel">
  <h2>Проверка файла «<?= h($pending['file']) ?>»</h2>
  <?php if ($error !== null): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?>
  <p class="import-summary" role="status">
    Добавится: <strong><?= (int) $result['add'] ?></strong>
    · пропущу: <strong><?= (int) $result['skip'] ?></strong>
    · с ошибками: <strong<?= $result['errors'] ? ' class="error"' : '' ?>><?= (int) $result['errors'] ?></strong>
  </p>
  <?php if (!empty($result['warnings'])): ?>
    <ul class="warnings" role="alert">
      <?php foreach ($result['warnings'] as $w): ?><li><?= h($w) ?></li><?php endforeach; ?>
    </ul>
  <?php endif; ?>
  <?php if ($result['errors']): ?>
    <p class="muted">Строки с ошибками не добавятся. Исправьте их в файле и загрузите его снова — уже добавленные службы повторно не появятся.</p>
  <?php endif; ?>

  <div class="table-scroll">
    <table class="import-table">
      <thead>
        <tr><th scope="col">Строка</th><th scope="col">Дата</th><th scope="col">Время</th><th scope="col">Служба</th><th scope="col">Комментарий</th><th scope="col">Цвет</th><th scope="col">Что будет</th></tr>
      </thead>
      <tbody>
        <?php foreach ($result['rows'] as $r): ?>
          <tr class="is-<?= h($r['status']) ?>">
            <td><?= (int) $r['row'] ?></td>
            <td><?= h($dateLabel($r['date'])) ?></td>
            <td><?= h($timeLabel($r['time'])) ?></td>
            <td><?= h($r['title']) ?></td>
            <td><?= h($r['note']) ?></td>
            <td><?php $colorName = isset($r['color_name']) ? $r['color_name'] : ''; $colorId = isset($r['color_id']) ? $r['color_id'] : null; ?><?php if ($colorId !== null && isset($colorHex[$colorId])): ?><span class="swatch" style="--c: <?= h($colorHex[$colorId]) ?>"></span> <?php endif; ?><?= h($colorName) ?></td>
            <td class="status">
              <?php if ($r['status'] === 'add'): ?>Добавится
              <?php elseif ($r['status'] === 'skip'): ?>Пропущу: <?= h($r['message']) ?>
              <?php else: ?>Ошибка: <?= h($r['message']) ?>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="actions">
    <?php if ($result['add'] > 0): ?>
      <form method="post" action="./?p=import" class="inline" onsubmit="this.querySelector('button').disabled = true;">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="do" value="import_apply">
        <input type="hidden" name="check_id" value="<?= h($pending['id']) ?>">
        <button type="submit" class="btn btn-primary">Добавить <?= h(import_services_word((int) $result['add'])) ?></button>
      </form>
    <?php endif; ?>
    <form method="post" action="./?p=import" class="inline">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="do" value="import_cancel">
      <button type="submit" class="btn btn-outline">Загрузить другой файл</button>
    </form>
  </div>
</section>
<?php endif; ?>
