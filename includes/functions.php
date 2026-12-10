
<?php

// Start session if not already started.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect to another page.
function redirect($url)
{
    header("Location: " . $url);
    exit;
}

// Escape output to prevent XSS.
function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Store a flash message.
function set_flash_message($type, $message)
{
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
}

// Display and clear a flash message.
function display_flash_message()
{
    if (!empty($_SESSION['flash_message'])) {
        $flash = $_SESSION['flash_message'];

        $type = $flash['type'] === 'success'
            ? 'success'
            : 'error';

        $message = e($flash['message']);

        unset($_SESSION['flash_message']);

        echo '<div class="flash-message flash-' . $type . '">';
        echo $message;
        echo '</div>';
    }
}

// Check whether a user is logged in.
function is_logged_in()
{
    return !empty($_SESSION['user_id']);
}

// Require authentication.
function require_login()
{
    if (!is_logged_in()) {
        redirect('/collabtower-app/auth/login.php');
    }
}

// Format currency.
function format_currency($amount)
{
    return '$' . number_format((float) $amount, 2);
}
