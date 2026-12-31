<?php
// Serves the same Sentichat.html as the static demo, but only to signed-in users.
declare(strict_types=1);
require __DIR__ . '/connect.php';

$user = json_encode(['id' => require_login()]);
$page = file_get_contents(__DIR__ . '/../Sentichat.html');

// Tells the page whose saved conversations to load.
echo str_replace('<meta charset="UTF-8">', "<meta charset=\"UTF-8\">\n<script>window.SENTICHAT_USER = $user;</script>", $page);
