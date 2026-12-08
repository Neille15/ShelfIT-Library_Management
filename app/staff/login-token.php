<?php
declare(strict_types=1);

/**
 * The staff sign-in form can be rendered from the public sign-in page, where
 * the staff session cookie is not available yet. A short-lived, HttpOnly
 * double-submit cookie lets the staff processor verify that the form came
 * from a page we rendered without opening (and overwriting) the staff session.
 */
const SHELFIT_STAFF_LOGIN_COOKIE = 'shelfit_staff_login';
const SHELFIT_STAFF_LOGIN_LIFETIME = 1800;

function staffSignInCookiePath(): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
    $directory = rtrim(dirname($script), '/');
    // The unified public login posts back to /account.php, so its token must
    // be sent to the site root. The standalone staff pages keep /staff/ scope.
    if ($directory === '') {
        return '/';
    }
    if (!str_ends_with($directory, '/staff')) {
        $directory .= '/staff';
    }
    return rtrim($directory, '/') . '/';
}

function staffLoginToken(): string
{
    $token = bin2hex(random_bytes(32));
    setcookie(SHELFIT_STAFF_LOGIN_COOKIE, $token, [
        'expires' => time() + SHELFIT_STAFF_LOGIN_LIFETIME,
        'path' => staffSignInCookiePath(),
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    return $token;
}

function validStaffLoginToken(): bool
{
    $expected = $_COOKIE[SHELFIT_STAFF_LOGIN_COOKIE] ?? '';
    $posted = input($_POST, 'csrf');
    $valid = is_string($expected) && $expected !== '' && $posted !== '' && hash_equals($expected, $posted);

    // The token is single-use, whether or not it matched.
    setcookie(SHELFIT_STAFF_LOGIN_COOKIE, '', [
        'expires' => time() - 3600,
        'path' => staffSignInCookiePath(),
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);

    return $valid;
}
