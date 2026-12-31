<?php
declare(strict_types=1);
require __DIR__ . '/connect.php';

if (isset($_SESSION['user_id'])) redirect('chat.php');

$registering = ($_GET['form'] ?? '') === 'register';
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$title = $registering ? 'Create an account' : 'Sign in';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $title ?> · SentiChat</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<main>
  <p class="brand">Senti<em>Chat</em></p>
  <h1><?= $title ?></h1>

  <?php if ($flash): ?>
  <p class="flash <?= e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($flash['text']) ?></p>
  <?php endif ?>

  <form method="post" action="register.php">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <?php if ($registering): ?>
    <label>First name <input name="firstName" maxlength="50" autocomplete="given-name" required></label>
    <label>Last name <input name="lastName" maxlength="50" autocomplete="family-name" required></label>
    <?php endif ?>
    <label>Email <input type="email" name="email" maxlength="100" autocomplete="email" required></label>
    <?php if ($registering): ?>
    <label>Password <input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required></label>
    <button name="signUp" value="1">Create account</button>
    <?php else: ?>
    <label>Password <input type="password" name="password" maxlength="72" autocomplete="current-password" required></label>
    <button name="signIn" value="1">Sign in</button>
    <?php endif ?>
  </form>

  <?php if ($registering): ?>
  <p class="alt">Already registered? <a href="index.php">Sign in</a></p>
  <?php else: ?>
  <p class="alt">New here? <a href="index.php?form=register">Create an account</a></p>
  <?php endif ?>
</main>
</body>
</html>
