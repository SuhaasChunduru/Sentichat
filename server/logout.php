<?php
declare(strict_types=1);
require __DIR__ . '/connect.php';
require_form_post();

$_SESSION = [];
session_regenerate_id(true);
redirect('index.php');
