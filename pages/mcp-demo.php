<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>MCP Demo | Second Serve</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">


    <!-- Second Serve design system -->
    <meta name="theme-color" content="#0f7a52">
    <link rel="icon" href="../assets/images/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body class="bg-light">

    <nav class="navbar navbar-dark" style="background:#167d55;">
        <div class="container">
            <a class="navbar-brand fw-bold" href="../index.php">Second Serve</a>
            <span class="text-white-50 small">MCP server demo</span>
        </div>
    </nav>

    <div class="container py-4">

        <h2 class="mb-1">MCP Server Demo</h2>

        <p class="text-secondary">
            Send MCP messages to <code>api/mcp.php</code> and see the answers.
            All tools only read data.
        </p>

        <div class="row g-4">

            <!-- Buttons -->
            <div class="col-lg-5">

                <div class="card shadow-sm border-0 mb-3">
                    <div class="card-body">

                        <h5>1. Connect</h5>

                        <div class="d-flex flex-wrap gap-2">

                            <button class="btn btn-outline-success btn-sm"
                                    onclick="sendMessage('server/discover', { _meta: newMeta })">
                                server/discover (newest)
                            </button>

                            <button class="btn btn-outline-success btn-sm"
                                    onclick="sendMessage('initialize', { protocolVersion: '2025-11-25', capabilities: {}, clientInfo: { name: 'demo', version: '1.0.0' } })">
                                initialize (older)
                            </button>

                            <button class="btn btn-outline-success btn-sm"
                                    onclick="sendMessage('tools/list')">
                                tools/list
                            </button>

                        </div>

                    </div>
                </div>

                <div class="card shadow-sm border-0 mb-3">
                    <div class="card-body">

                        <h5>2. Use the tools</h5>

                        <label class="form-label small mb-1">search_donations: words</label>
                        <div class="input-group mb-3">
                            <input type="text" id="queryInput" class="form-control"
                                   placeholder="biryani, Sylhet, ...">
                            <button class="btn btn-success" onclick="runSearch()">Search</button>
                        </div>

                        <label class="form-label small mb-1">get_urgent_donations: hours</label>
                        <div class="input-group mb-3">
                            <input type="number" id="hoursInput" class="form-control" value="6" min="1" max="72">
                            <button class="btn btn-success" onclick="runUrgent()">Find urgent food</button>
                        </div>

                        <label class="form-label small mb-1">check_available_quantity: donation id</label>
                        <div class="input-group">
                            <input type="number" id="idInput" class="form-control" value="1" min="1">
                            <button class="btn btn-success" onclick="runQuantity()">Check</button>
                        </div>

                    </div>
                </div>

                <div class="card shadow-sm border-0">
                    <div class="card-body">

                        <h5>3. Error tests</h5>

                        <div class="d-flex flex-wrap gap-2">

                            <button class="btn btn-outline-danger btn-sm"
                                    onclick="callTool('delete_everything', {})">
                                Unknown tool
                            </button>

                            <button class="btn btn-outline-danger btn-sm"
                                    onclick="callTool('search_donations', { category: 'Pizza' })">
                                Unknown category
                            </button>

                            <button class="btn btn-outline-danger btn-sm"
                                    onclick="sendMessage('tools/list', { _meta: { 'io.modelcontextprotocol/protocolVersion': '2020-01-01' } })">
                                Wrong version
                            </button>

                        </div>

                    </div>
                </div>

            </div>

            <!-- Messages -->
            <div class="col-lg-7">

                <div class="card shadow-sm border-0 mb-3">
                    <div class="card-body">
                        <h6>Request (sent)</h6>
                        <pre id="requestBox" class="mb-0 small">Click a button.</pre>
                    </div>
                </div>

                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <h6>Response</h6>
                        <pre id="responseBox" class="mb-0 small"
                             style="max-height: 480px; overflow: auto;">-</pre>
                    </div>
                </div>

            </div>

        </div>

    </div>


    <script>
        const endpoint = "../api/mcp.php";
        let counter = 1;

        const requestBox = document.getElementById("requestBox");
        const responseBox = document.getElementById("responseBox");

        // The newest MCP version sends its version and client details in _meta
        const newMeta = {
            "io.modelcontextprotocol/protocolVersion": "2026-07-28",
            "io.modelcontextprotocol/clientInfo": { name: "second-serve-demo", version: "1.0.0" },
            "io.modelcontextprotocol/clientCapabilities": {}
        };

        // Send one MCP (JSON-RPC) message and show both sides
        async function sendMessage(method, params) {

            const body = { jsonrpc: "2.0", id: counter++, method: method };

            if (params) {
                body.params = params;
            }

            requestBox.textContent = JSON.stringify(body, null, 2);
            responseBox.textContent = "Waiting...";

            try {

                const response = await fetch(endpoint, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json, text/event-stream"
                    },
                    body: JSON.stringify(body)
                });

                const text = await response.text();

                let shown = text;

                try {
                    shown = JSON.stringify(JSON.parse(text), null, 2);
                } catch (error) {
                    // not JSON, show the text as it is
                }

                responseBox.textContent =
                    "HTTP " + response.status + "\n\n" + (shown || "(empty body)");

            } catch (error) {

                responseBox.textContent = "Could not reach the server: " + error.message;
            }
        }

        // Call one tool
        function callTool(name, args) {
            sendMessage("tools/call", { name: name, arguments: args });
        }

        function runSearch() {
            callTool("search_donations", { query: document.getElementById("queryInput").value });
        }

        function runUrgent() {
            callTool("get_urgent_donations", { hours: parseInt(document.getElementById("hoursInput").value, 10) });
        }

        function runQuantity() {
            callTool("check_available_quantity", { donation_id: parseInt(document.getElementById("idInput").value, 10) });
        }
    </script>

    <script src="../assets/js/script.js"></script>

</body>
</html>
