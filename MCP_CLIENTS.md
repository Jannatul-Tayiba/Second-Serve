# Using the MCP server with real AI apps

The MCP server of Second Serve is at:

```
http://localhost/shareplate/api/mcp.php
```

It has 3 read-only tools: `search_donations`, `get_urgent_donations`, `check_available_quantity`.

## 1. Proof inside the website: the assistant is an MCP client

When you ask the Food Rescue Assistant a question (agentic AI is on), the assistant does not read the database itself.
It connects to `api/mcp.php` as an MCP client, asks for the tool list, and calls the tools through MCP.

How to see it:

1. Open `pages/assistant.php` as a recipient and ask "what should be rescued first?".
2. Under the answer it says **"Tools the assistant used, through MCP:"**.
3. Open `C:\xampp\apache\logs\access.log`. For every question there are several lines like
   `POST /shareplate/api/mcp.php`: `server/discover`, `tools/list` and one line per tool call.

If it says only "Tools the assistant used:" (without "through MCP") the assistant used the tools directly.
Look in `C:\xampp\apache\logs\error.log` for "MCP client failed". Check that `mcp_url` in `config/ai.php`
(or the default `http://localhost/shareplate/api/mcp.php`) matches your folder name.

## 2. VS Code with GitHub Copilot (a real AI app, easiest)

You need VS Code with GitHub Copilot Chat. I could not test this on your computer, so follow the steps and tell me if a step is different.

1. Open the project folder in VS Code.
2. Press `Ctrl + Shift + P`, type `MCP: Add Server` and press Enter.
3. Choose **HTTP**, paste `http://localhost/shareplate/api/mcp.php`, name it `second-serve`.
4. Open Copilot Chat, switch to **Agent** mode, click the tools icon: you see the 3 tools of `second-serve`.
5. Ask: "Which food in Second Serve expires soonest?" and allow the tool when Copilot asks.

Or create the file `.vscode/mcp.json` yourself:

```json
{
  "servers": {
    "second-serve": {
      "type": "http",
      "url": "http://localhost/shareplate/api/mcp.php"
    }
  }
}
```

If the server does not start: `Ctrl + Shift + P`, `MCP: List Servers`, choose `second-serve`, `Show Output`.

## 3. Other real clients

| Client | How |
|---|---|
| Claude Code (terminal) | `claude mcp add --transport http second-serve http://localhost/shareplate/api/mcp.php` |
| MCP Inspector (needs Node.js) | `npx @modelcontextprotocol/inspector`, transport "Streamable HTTP", the URL above |
| Claude Desktop, claude.ai, ChatGPT | They need a public HTTPS address. localhost does not work. Do not publish the endpoint before you add an API key |

## 4. What the server does and does not do

- Read-only. No tool approves, requests or deletes anything.
- It sends only public facts: no email, phone or user id.
- It understands the newest MCP version (`server/discover`) and the older one (`initialize`).
- It has no login. Use it on localhost only.
