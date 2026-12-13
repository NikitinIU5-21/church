<section class="panel narrow">
  <h2>Вход</h2>
  <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
  <form method="post" class="form">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="do" value="login">
    <label for="password">Пароль</label>
    <input id="password" name="password" type="password" autocomplete="current-password" required autofocus>
    <button type="submit" class="btn btn-primary">Войти</button>
  </form>
  <p class="back-home"><a class="btn btn-outline" href="../">← На главную страницу</a></p>
</section>
