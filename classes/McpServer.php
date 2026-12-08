<?php

// A small MCP (Model Context Protocol) server.
// MCP messages are JSON-RPC 2.0: { "jsonrpc": "2.0", "id": 1, "method": "...", "params": {...} }
// It understands the newest version (2026-07-28, "server/discover")
// and the older versions (they start with "initialize").

class McpServer {

    const NEW_VERSION = '2026-07-28';

    const LEGACY_VERSIONS = ['2025-11-25', '2025-06-18', '2025-03-26', '2024-11-05'];

    private $tools;

    public function __construct($tools) {
        $this->tools = $tools;
    }

    public function handle($message, $headerVersion = '') {

        if (!is_array($message) ||
            ($message['jsonrpc'] ?? '') !== '2.0' ||
            !isset($message['method']) ||
            !is_string($message['method'])) {

            return [400, $this->error(null, -32600, "Invalid Request")];
        }

        $method = $message['method'];
        $params = $message['params'] ?? [];

        if (!is_array($params)) {
            $params = [];
        }

        if (!array_key_exists('id', $message)) {
            return [202, null];
        }

        $id = $message['id'];

        if (!is_string($id) && !is_int($id) && !is_float($id)) {
            return [400, $this->error(null, -32600, "Invalid Request")];
        }

        $metaVersion = $params['_meta']['io.modelcontextprotocol/protocolVersion'] ?? null;

        $isNew = $method === 'server/discover'
              || $metaVersion === self::NEW_VERSION
              || $headerVersion === self::NEW_VERSION;

        if ($metaVersion !== null && $metaVersion !== self::NEW_VERSION) {
            return [400, $this->error(
                $id,
                -32022,
                "Unsupported protocol version",
                ['supported' => [self::NEW_VERSION]]
            )];
        }

        if ($metaVersion !== null && $headerVersion !== '' && $headerVersion !== $metaVersion) {
            return [400, $this->error(
                $id,
                -32020,
                "The MCP-Protocol-Version header does not match the request body"
            )];
        }

        try {

            switch ($method) {

                case 'initialize':
                    $result = $this->initialize($params);
                    break;

                case 'server/discover':
                    $result = $this->discover();
                    break;

                case 'ping':
                    $result = [];
                    break;

                case 'tools/list':
                    $result = $this->toolsList($isNew);
                    break;

                case 'tools/call':
                    $result = $this->toolsCall($params);
                    break;

                default:
                    return [
                        $isNew ? 404 : 200,
                        $this->error($id, -32601, "Method not found: " . $method)
                    ];
            }

        } catch (InvalidArgumentException $e) {

            return [200, $this->error($id, -32602, $e->getMessage())];
        }

        return [200, $this->success($id, $result, $isNew)];
    }



    private function initialize($params) {

        $requested = $params['protocolVersion'] ?? '';

        $version = in_array($requested, self::LEGACY_VERSIONS, true)
            ? $requested
            : self::LEGACY_VERSIONS[0];

        return [
            'protocolVersion' => $version,
            'capabilities' => [
                'tools' => ['listChanged' => false]
            ],
            'serverInfo' => $this->serverInfo(),
            'instructions' => $this->instructions()
        ];
    }

    private function discover() {

        return [
            'supportedVersions' => [self::NEW_VERSION],
            'capabilities' => ['tools' => new stdClass()],
            'instructions' => $this->instructions(),
            'ttlMs' => 3600000,
            'cacheScope' => 'public'
        ];
    }

    private function toolsList($isNew) {

        $result = ['tools' => $this->tools->definitions()];

        if ($isNew) {
            $result['ttlMs'] = 3600000;
            $result['cacheScope'] = 'public';
        }

        return $result;
    }

    private function toolsCall($params) {

        $name = $params['name'] ?? '';
        $arguments = $params['arguments'] ?? [];

        if (!is_string($name) || !$this->tools->has($name)) {
            throw new InvalidArgumentException(
                "Unknown tool: " . (is_string($name) ? $name : '')
            );
        }

        if (!is_array($arguments)) {
            $arguments = [];
        }

        try {

            $data = $this->tools->run($name, $arguments);

            return $this->toolResult($data, false);

        } catch (InvalidArgumentException $e) {

            return $this->toolResult($e->getMessage(), true);

        } catch (PDOException $e) {

            error_log("MCP tool error: " . $e->getMessage());

            return $this->toolResult("Could not read the data. Please try again.", true);
        }
    }



    private function toolResult($data, $isError) {

        $text = is_string($data)
            ? $data
            : json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $result = [
            'content' => [
                ['type' => 'text', 'text' => $text]
            ],
            'isError' => $isError
        ];

        if (!$isError) {
            $result['structuredContent'] = $data;
        }

        return $result;
    }

    private function serverInfo() {

        return [
            'name' => 'second-serve',
            'title' => 'Second Serve Food Rescue',
            'version' => '1.0.0'
        ];
    }

    private function instructions() {

        return 'Second Serve connects people who have extra food with people who need it. '
             . 'These tools only look up information: you can find available food, see which food '
             . 'expires soon and check the portions left. You cannot request, approve or change anything. '
             . 'All times are Bangladesh time (UTC+6).';
    }

    private function success($id, $result, $isNew) {

        $result = (array) $result;

        if ($isNew) {
            $result['resultType'] = 'complete';
            $result['_meta'] = [
                'io.modelcontextprotocol/serverInfo' => $this->serverInfo()
            ];
        }

        if (empty($result)) {
            $result = new stdClass();
        }

        return [
            'jsonrpc' => '2.0',
            'id' => $id,
            'result' => $result
        ];
    }

    private function error($id, $code, $message, $data = null) {

        $error = [
            'code' => $code,
            'message' => $message
        ];

        if ($data !== null) {
            $error['data'] = $data;
        }

        return [
            'jsonrpc' => '2.0',
            'id' => $id,
            'error' => $error
        ];
    }

}
