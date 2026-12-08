<?php

class Csrf {

    public static function token() {

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public static function field() {

        return '<input type="hidden" name="csrf_token" value="' .
               htmlspecialchars(self::token()) . '">';
    }

    public static function meta() {

        return '<meta name="csrf-token" content="' .
               htmlspecialchars(self::token()) . '">';
    }

    public static function isValid($sent) {

        return !empty($_SESSION['csrf_token'])
            && is_string($sent)
            && $sent !== ''
            && hash_equals($_SESSION['csrf_token'], $sent);
    }

    public static function requireValid() {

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