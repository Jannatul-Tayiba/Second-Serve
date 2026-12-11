<?php

class Csrf {

    // The secret token of this login session (made once, then reused)
    public static function token() {

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    // A hidden input to put inside a form
    public static function field() {

        return '<input type="hidden" name="csrf_token" value="' .
               htmlspecialchars(self::token()) . '">';
    }

    // A meta tag for pages that send Fetch requests
    public static function meta() {

        return '<meta name="csrf-token" content="' .
               htmlspecialchars(self::token()) . '">';
    }

    // Is the token sent by the browser the same as ours?
    public static function isValid($sent) {

        return !empty($_SESSION['csrf_token'])
            && is_string($sent)
            && $sent !== ''
            && hash_equals($_SESSION['csrf_token'], $sent);
    }

    // Stop the request if it is a POST without a correct token
    public static function requireValid() {

        // Only POST requests (the ones that change data) are checked
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            return;
        }

        if (!self::isValid($_POST['csrf_token'] ?? '')) {

            showFriendlyError(
                "Your session expired or the request was not safe. Please go back, refresh the page and try again.",
                403
            );
        }
    }

}