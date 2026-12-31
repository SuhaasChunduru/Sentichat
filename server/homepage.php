<?php
declare(strict_types=1);
require __DIR__ . '/connect.php';

$user = db()->execute_query('SELECT firstName, lastName, email FROM users WHERE id = ?', [require_login()])->fetch_assoc();
if (!$user) {                       // account removed while signed in
    unset($_SESSION['user_id']);
    redirect('index.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Your account · SentiChat</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<main>
  <p class="brand">Senti<em>Chat</em></p>
  <h1>Hello, <?= e($user['firstName'] . ' ' . $user['lastName']) ?></h1>
  <p class="alt">Signed in as <?= e($user['email']) ?></p>
  <a class="button" href="chat.php">Open chat</a>
  <form method="post" action="logout.php">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <button class="quiet">Sign out</button>
  </form>
</main>
</body>
</html>
