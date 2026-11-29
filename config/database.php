<?php

// Set to true only while you are building and testing.
// Keep it false when you show the project to your teacher.
define('APP_DEBUG', false);

// PHP will use Bangladesh time
date_default_timezone_set('Asia/Dhaka');

// Visitors must not see PHP error text, but we still write it to the error log
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

// Is the current file inside the api folder? (then we answer with JSON)
function isApiRequest() {
    return strpos($_SERVER['SCRIPT_NAME'] ?? '', '/api/') !== false;
}

// Show a friendly error and stop. $detail is shown only when APP_DEBUG is true.
function showFriendlyError(
    $message = "Something went wrong. Please try again.",
    $status = 500,
    $detail = ""
) {

    if (!headers_sent()) {
        http_response_code($status);
    }

    // API files answer with JSON
    if (isApiRequest()) {

        if (!headers_sent()) {
            header("Content-Type: application/json");
        }

        echo json_encode([
            "success" => false,
            "message" => $message
        ]);

        exit;
    }

    // Normal pages show a small page
    echo '<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Something went wrong | Second Serve</title>
<style>
body { font-family: Arial, sans-serif; background: #f4f7fb; margin: 0; display: flex; min-height: 100vh; align-items: center; justify-content: center; }
.box { background: #fff; padding: 40px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); max-width: 460px; margin: 20px; text-align: center; }
h1 { color: #167d55; margin-top: 0; }
p { color: #555; }
button { background: #167d55; color: #fff; border: 0; padding: 10px 20px; border-radius: 8px; cursor: pointer; margin: 4px; }
button.light { background: #fff; color: #167d55; border: 1px solid #167d55; }
pre { text-align: left; background: #f1f1f1; padding: 10px; font-size: 12px; white-space: pre-wrap; }
</style>
</head>
<body>
<div class="box">
<h1>Oops!</h1>
<p>' . htmlspecialchars($message) . '</p>
<button onclick="location.reload()">Try again</button>
<button class="light" onclick="history.back()">Go back</button>';

    if (APP_DEBUG && $detail !== "") {
        echo '<pre>' . htmlspecialchars($detail) . '</pre>';
    }

    echo '
</div>
</body>
</html>';

    exit;
}

// Any error that nobody caught ends here
set_exception_handler(function ($e) {

    error_log(
        "Uncaught error: " . $e->getMessage() .
        " in " . $e->getFile() . ":" . $e->getLine()
    );

    showFriendlyError(
        "Something went wrong. Please try again.",
        500,
        $e->getMessage()
    );
});


class Database {

    private $host = "localhost";
    private $db_name = "second_serve";
    private $username = "root";
    private $password = "";

    public function connect() {

        try {

            $conn = new PDO(
                "mysql:host=" . $this->host .
                ";dbname=" . $this->db_name .
                ";charset=utf8mb4",
                $this->username,
                $this->password
            );

            $conn->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );

            // MySQL will also use Bangladesh time (UTC+6), so NOW() matches PHP
            $conn->exec("SET time_zone = '+06:00'");

            return $conn;

        } catch (PDOException $e) {

            // The real error goes to the log, the user sees a friendly message
            error_log("Database connection failed: " . $e->getMessage());

            showFriendlyError(
                "We could not reach the database. Please try again in a moment.",
                500,
                $e->getMessage()
            );
        }
    }
}