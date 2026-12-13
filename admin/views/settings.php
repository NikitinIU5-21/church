<section class="panel narrow">
  <h2>Сменить пароль</h2>
  <form method="post" action="./?p=settings" class="form">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="do" value="password">
    <label for="old">Текущий пароль</label>
    <input id="old" name="old" type="password" autocomplete="current-password" required>
    <label for="new">Новый пароль (не короче 6 символов)</label>
    <input id="new" name="new" type="password" minlength="6" autocomplete="new-password" required>
    <label for="new2">Повторите новый пароль</label>
    <input id="new2" name="new2" type="password" minlength="6" autocomplete="new-password" required>
    <button type="submit" class="btn btn-primary">Сменить пароль</button>
  </form>
</section>

<section class="panel narrow">
  <h2>Резервная копия</h2>
  <p class="muted">Скачайте файл с базой: все службы, люди и отметки. Храните его у себя — из него всё можно восстановить.</p>
  <form method="post" action="./?p=settings">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="do" value="backup">
    <button type="submit" class="btn btn-outline">Скачать резервную копию</button>
  </form>
</section>
