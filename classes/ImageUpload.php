<?php

class ImageUpload {

    private static $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    private static $maxSize = 2097152;

    private static function folder() {
        return __DIR__ . '/../uploads/donations/';
    }


    public static function hasFile($file) {

        return is_array($file)
            && isset($file['error'])
            && $file['error'] !== UPLOAD_ERR_NO_FILE;
    }

    public static function validate($file) {

        if (!self::hasFile($file)) {
            return "";
        }

        if ($file['error'] === UPLOAD_ERR_INI_SIZE ||
            $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            return "The photo is too big. Please choose a photo up to 2 MB.";
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return "The photo could not be uploaded. Please try again.";
        }

        if ($file['size'] > self::$maxSize) {
            return "The photo is too big. Please choose a photo up to 2 MB.";
        }

        $info = @getimagesize($file['tmp_name']);

        if ($info === false || !isset(self::$allowedTypes[$info['mime']])) {
            return "Only JPG, PNG or WebP photos are allowed.";
        }

        return "";
    }

    public static function save($file) {

        if (!self::hasFile($file) || self::validate($file) !== "") {
            return false;
        }

        $info = getimagesize($file['tmp_name']);
        $extension = self::$allowedTypes[$info['mime']];

        if (!is_dir(self::folder()) && !mkdir(self::folder(), 0755, true)) {
            return false;
        }

        $fileName = bin2hex(random_bytes(16)) . '.' . $extension;

        if (!move_uploaded_file($file['tmp_name'], self::folder() . $fileName)) {
            return false;
        }

        return $fileName;
    }

    public static function delete($fileName) {

        if (!is_string($fileName) ||
            !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $fileName)) {
            return;
        }

        $path = self::folder() . $fileName;

        if (is_file($path)) {
            unlink($path);
        }
    }

}