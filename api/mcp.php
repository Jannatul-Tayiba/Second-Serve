<?php

// MCP endpoint: read-only tools that an AI app can call.
// It uses no login and no cookies, and it never changes any data.

require_once "../config/database.php";
require_once "../classes/Donation.php";
require_once "../classes/FoodTools.php";
require_once "../classes/McpServer.php";

// Send a JSON-RPC error and stop
function mcpError($status, $code, $message) {

    http_response_code($status);
    header("Content-Type: application/json");

    echo json_encode([
        "jsonrpc" => "2.0",
        "id" => null,
        "error" => [
            "code" => $code,
            "message" => $message
        ]
    ]);

    exit;
}

// Only POST is used. We do not open streams, so GET is not allowed.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Allow: POST");
    http_response_code(405);
    exit;
}

// Protection against DNS rebinding: a browser page from another
// website is not allowed to call this endpoint
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if ($origin !== '') {

    $originHost = parse_url($origin, PHP_URL_HOST);

    if (!in_array($originHost, ['localhost', '127.0.0.1', '[::1]'], true)) {
        mcpError(403, -32600, "Origin not allowed");
    }
}

// Read the message the client sent
$raw = file_get_contents("php://input");

if (strlen($raw) > 65536) {
    mcpError(413, -32600, "Request too large");
}

$message = json_decode($raw, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    mcpError(400, -32700, "Parse error");
}

// One JSON object is expected (not a list)
if (!is_array($message) || array_is_list($message)) {
    mcpError(400, -32600, "Invalid Request: send one JSON object");
}

try {

    $database = new Database();
    $conn = $database->connect();

    $server = new McpServer(new FoodTools($conn));

    // Newer clients also send the version in a header
    $headerVersion = $_SERVER['HTTP_MCP_PROTOCOL_VERSION'] ?? '';

    list($status, $response) = $server->handle($message, $headerVersion);

    http_response_code($status);

    // A notification gets status 202 and no body
    if ($response !== null) {

        header("Content-Type: application/json");

        echo json_encode(
            $response,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
    }

} catch (Throwable $e) {

    error_log("MCP error: " . $e->getMessage());

    mcpError(500, -32603, "Internal error");
}
