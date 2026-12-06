<?php

// A small MCP client: it talks to an MCP server over HTTP (JSON-RPC 2.0).
// The Food Rescue Assistant uses it to reach its tools THROUGH MCP,
// exactly like any other AI app would.

class McpClient {

    const NEW_VERSION = '2026-07-28';
    const LEGACY_VERSION = '2025-11-25';

    private $url;
    private $timeout;
    private $nextId = 1;

    // 'new' (server/discover) or 'legacy' (initialize)
    private $mode = '';

    // Sent in the MCP-Protocol-Version header
    private $headerVersion = '';

    public function __construct($url, $timeout = 10) {
        $this->url = $url;
        $this->timeout = (int) $timeout;
    }

    // Say hello to the server. Tries the newest way first, then the older way.
    // Returns 'new' or 'legacy'.
    public function connect() {

        try {

            $this->mode = 'new';
            $this->headerVersion = self::NEW_VERSION;

            $this->send('server/discover', []);

            return 'new';

        } catch (RuntimeException $e) {
            // The server may only know the older way
        }

        $this->mode = 'legacy';
        $this->headerVersion = '';

        $result = $this->send('initialize', [
            'protocolVersion' => self::LEGACY_VERSION,
            'capabilities' => new stdClass(),
            'clientInfo' => ['name' => 'second-serve-assistant', 'version' => '1.0.0']
        ]);

        $this->headerVersion = $result['protocolVersion'] ?? self::LEGACY_VERSION;

        // Tell the server we are ready (a notification has no id and gets no answer)
        $this->post(['jsonrpc' => '2.0', 'method' => 'notifications/initialized']);

        return 'legacy';
    }

    // The tools of the server: name, description and inputSchema of each
    public function listTools() {

        $result = $this->send('tools/list', []);

        return $result['tools'] ?? [];
    }

    // Call one tool and return its answer as text.
    // A tool error also comes back as text, so the AI can read it.
    public function callTool($name, $arguments) {

        $result = $this->send('tools/call', [
            'name' => $name,
            // (object) makes an empty list become {} and not []
            'arguments' => (object) $arguments
        ]);

        $parts = [];

        foreach (($result['content'] ?? []) as $item) {

            if (($item['type'] ?? '') === 'text') {
                $parts[] = $item['text'] ?? '';
            }
        }

        $text = implode("\n", $parts);

        if (!empty($result['isError'])) {
            return json_encode(['error' => $text]);
        }

        return $text;
    }


    // ---------- Sending messages ----------

    // Send one request and return its "result". An MCP error becomes an exception.
    private function send($method, $params) {

        // The newest version writes its version and client details inside _meta
        if ($this->mode === 'new') {

            $params['_meta'] = [
                'io.modelcontextprotocol/protocolVersion' => self::NEW_VERSION,
                'io.modelcontextprotocol/clientInfo' => [
                    'name' => 'second-serve-assistant',
                    'version' => '1.0.0'
                ],
                'io.modelcontextprotocol/clientCapabilities' => new stdClass()
            ];
        }

        $message = [
            'jsonrpc' => '2.0',
            'id' => $this->nextId++,
            'method' => $method
        ];

        if (!empty($params)) {
            $message['params'] = $params;
        }

        list($status, $body) = $this->post($message);

        $data = $this->readBody($body);

        if (!is_array($data)) {
            throw new RuntimeException("Bad answer from the MCP server (HTTP " . $status . ")");
        }

        if (isset($data['error'])) {

            throw new RuntimeException(
                "MCP error " . ($data['error']['code'] ?? '?') . ": " . ($data['error']['message'] ?? '')
            );
        }

        return $data['result'] ?? [];
    }

    // One HTTP POST. Returns [status code, body text].
    private function post($message) {

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json, text/event-stream'
        ];

        if ($this->headerVersion !== '') {
            $headers[] = 'MCP-Protocol-Version: ' . $this->headerVersion;
        }

        $curl = curl_init($this->url);

        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => json_encode($message, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        ]);

        $body = curl_exec($curl);
        $error = curl_error($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);

        curl_close($curl);

        if ($body === false) {
            throw new RuntimeException("Could not reach the MCP server: " . $error);
        }

        return [$status, (string) $body];
    }

    // The answer is JSON, or (from some servers) a Server-Sent Events text with "data:" lines
    private function readBody($body) {

        $body = trim($body);

        if ($body === '') {
            return null;
        }

        if ($body[0] === '{') {
            return json_decode($body, true);
        }

        $last = null;

        foreach (preg_split('/\r?\n/', $body) as $line) {

            if (strpos($line, 'data:') === 0) {

                $decoded = json_decode(trim(substr($line, 5)), true);

                if (is_array($decoded)) {
                    $last = $decoded;
                }
            }
        }

        return $last;
    }

}
