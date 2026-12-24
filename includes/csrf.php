<?php
/*
 * CSRF protection: every POST must carry the session's token, either in the
 * _csrf form field or in the X-CSRF-Token header (fetch requests).
 */

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(?string $sent, ?string $expected): bool
{
    return is_string($sent) && is_string($expected) && $expected !== '' && hash_equals($expected, $sent);
}

function csrf_verify_request(): void
{
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if (!csrf_valid($sent, $_SESSION['_csrf'] ?? null)) {
        try {
            if (db_current()) {
                audit('csrf_rejected', ['path' => $_SERVER['REQUEST_URI'] ?? ''], ['flagged' => true]);
            }
        } catch (Throwable $e) {
            error_log('[CES] audit failed: ' . $e->getMessage());
        }
        abort(419, 'Your session expired or the form is no longer valid. Go back, reload the page and try again.');
    }
}
