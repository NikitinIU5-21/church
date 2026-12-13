<section class="panel narrow">
  <h2>Задайте пароль администратора</h2>
  <p class="muted">Это первый вход. Пароль нужен, чтобы вносить службы. Его можно будет сменить в настройках.</p>
  <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
  <form method="post" class="form">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="do" value="setup">
    <label for="password">Пароль (не короче 6 символов)</label>
    <input id="password" name="password" type="password" minlength="6" autocomplete="new-password" required>
    <label for="password2">Повторите пароль</label>
    <input id="password2" name="password2" type="password" minlength="6" autocomplete="new-password" required>
    <button type="submit" class="btn btn-primary">Сохранить и войти</button>
  </form>
  <p class="back-home"><a class="btn btn-outline" href="../">← На главную страницу</a></p>
</section>
