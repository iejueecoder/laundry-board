<?php
// Data masuk: session, POST form data.
// Table terlibat: Tiada.
// Redirect: none; reject invalid CSRF or HTTP methods.
if (session_status() === PHP_SESSION_NONE) { session_start(); }
function form_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function form_escape($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function form_require_post(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST'); http_response_code(405); exit('Method Not Allowed.');
    }
    $token = $_POST['csrf_token'] ?? '';
    $expected = $_SESSION['csrf_token'] ?? '';
    if (!is_string($token) || !is_string($expected) || $expected === '' || !hash_equals($expected, $token)) {
        http_response_code(403); exit('Invalid security token.');
    }
}
function form_positive_id($value) {
    return is_string($value) ? filter_var($value, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) : false;
}
function form_text($value, int $max) {
    if (!is_string($value)) return false;
    $value = trim($value);
    return preg_match('/\A.{1,' . $max . '}\z/us', $value) === 1 ? $value : false;
}
function form_redirect(string $location): void {
    header('Location: ' . $location, true, 303); exit();
}
