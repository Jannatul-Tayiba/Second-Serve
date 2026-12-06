<?php

// Settings of the agentic AI assistant.
//
// 1. Copy this file and name the copy  ai.php  (same folder).
// 2. Put your OpenRouter API key in the copy.
// 3. Never upload ai.php to GitHub. It is already listed in .gitignore.
//
// Without ai.php the assistant still works: it uses the rule-based version.

return [

    // Set to false to switch the AI off (the rule-based version answers instead)
    'enabled' => true,

    // Get a key at https://openrouter.ai/keys
    'api_key' => 'PASTE-YOUR-OPENROUTER-KEY-HERE',

    // Any model that supports tool calling. See https://openrouter.ai/models?supported_parameters=tools
    'model' => 'openai/gpt-4o-mini',

    // Seconds to wait for the AI service
    'timeout' => 25,

    // How many times the assistant may use its tools before it must answer
    'max_steps' => 4,

    // The assistant reaches its tools THROUGH the MCP server of this project.
    // Set 'use_mcp' to false to call the tools directly instead.
    // If your folder is not called shareplate, change the address.
    'use_mcp' => true,
    'mcp_url' => 'http://localhost/shareplate/api/mcp.php',

    // Optional: OpenRouter shows these names on its dashboard
    'site_url' => 'http://localhost/shareplate/',
    'site_name' => 'Second Serve'
];
