<?php

class ImageUpload {

    // Allowed image types and the file ending we use for each
    private static $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    // Biggest file we accept: 2 MB
    private static $maxSize = 2097152;

    // Folder where the photos are saved
    private static function folder() {
        return __DIR__ . '/../uploads/donations/';
    }

    // Did the user choose a file?
    public static function hasFile($file) {

        return is_array($file)
            && isset($file['error'])
            && $file['error'] !== UPLOAD_ERR_NO_FILE;
    }

    // Check the file.
    // Returns an error message, or "" if the file is fine
    // (or if no file was chosen, because the photo is optional)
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

        // Look inside the file: is it really an image?
        $info = @getimagesize($file['tmp_name']);

        if ($info === false || !isset(self::$allowedTypes[$info['mime']])) {
            return "Only JPG, PNG or WebP photos are allowed.";
        }

        return "";
    }

    // Save the file with a random name.
    // Returns the new file name, or false if something went wrong.
    public static function save($file) {

        if (!self::hasFile($file) || self::validate($file) !== "") {
            return false;
        }

        $info = getimagesize($file['tmp_name']);
        $extension = self::$allowedTypes[$info['mime']];

        // Make the folder if it does not exist yet
        if (!is_dir(self::folder()) && !mkdir(self::folder(), 0755, true)) {
            return false;
        }

        // Random name, so nobody can guess it or overwrite another file
        $fileName = bin2hex(random_bytes(16)) . '.' . $extension;

        if (!move_uploaded_file($file['tmp_name'], self::folder() . $fileName)) {
            return false;
        }

        return $fileName;
    }

    // Delete an old photo (only files that we created ourselves)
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