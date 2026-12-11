<?php

// Loads the settings of the AI assistant from config/ai.php.
// If the file is missing or switched off, load() returns null
// and the rule-based assistant is used.

class AiConfig {

    public static function load() {

        $file = __DIR__ . '/../config/ai.php';

        if (!is_file($file)) {
            return null;
        }

        $config = include $file;

        if (!is_array($config) || empty($config['enabled'])) {
            return null;
        }

        $key = $config['api_key'] ?? '';

        // The example key means "not set up yet"
        if (!is_string($key) || $key === '' || strpos($key, 'PASTE') !== false) {
            return null;
        }

        // Values that are missing get a safe default
        return $config + [
            'model' => 'openai/gpt-4o-mini',
            'timeout' => 25,
            'max_steps' => 4,
            'site_url' => '',
            'site_name' => 'Second Serve',
            'use_mcp' => true,
            'mcp_url' => 'http://localhost/shareplate/api/mcp.php'
        ];
    }
}
