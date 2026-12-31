<?php
// Included by every page: starts the session, and holds the shared helpers.
declare(strict_types=1);

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure'   => !empty($_SERVER['HTTPS']),
    'use_strict_mode' => true,
]);

function db(): mysqli
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $db = new mysqli(
            getenv('DB_HOST') ?: '127.0.0.1',
            getenv('DB_USER') ?: 'root',
            getenv('DB_PASS') ?: '',
            getenv('DB_NAME') ?: 'login'
        );
        $db->set_charset('utf8mb4');
        return $db;
    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
        http_response_code(500);
        exit('Could not connect to the database. Check the DB_* settings and that schema.sql has been loaded.');
    }
}

function redirect(string $to): never
{
    header("Location: $to", true, 303);
    exit;
}

/** Store a one-time message, then redirect to a page that shows it. */
function flash(string $type, string $text, string $to): never
{
    $_SESSION['flash'] = ['type' => $type, 'text' => $text];
    redirect($to);
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

/** Reject anything that isn't a POST from one of our own forms. */
function require_form_post(): void
{
    $sent = $_POST['csrf'] ?? '';
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        exit('This form has expired. Go back, reload the page and try again.');
    }
}

function require_login(): int
{
    return $_SESSION['user_id'] ?? redirect('index.php');
}

/** A posted text field, trimmed. Arrays and missing fields become ''. */
function field(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES);
}
