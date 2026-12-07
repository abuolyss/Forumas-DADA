<?php
// Nukopijuokite šį failą į config.local.php ir įrašykite savo reikšmes.
// config.local.php NEKELIAMAS į GitHub (.gitignore) – raktas lieka tik jūsų kompiuteryje.

// --- Vietiniai el. laiškų bandymai (Mailpit) ---
define('APP_URL', 'http://localhost/DADA');
define('MAIL_HOST', '127.0.0.1');
define('MAIL_PORT', 1025);
define('MAIL_USERNAME', '');
define('MAIL_PASSWORD', '');
define('MAIL_ENCRYPTION', '');
define('MAIL_FROM_ADDRESS', 'noreply@dada.local');
define('MAIL_FROM_NAME', 'DADA');

// --- OpenRouter (nemokami modeliai, kortelės nereikia) ---
// 1. Prisiregistruokite openrouter.ai → Keys → Create key.
// 2. openrouter.ai/models → filtras „Free“ → nukopijuokite modelio ID (baigiasi „:free“). Sąrašas keičiasi.
define('LLM_API_KEY', 'sk-or-...');
define('LLM_MODEL', 'qwen/qwen3-next-80b-a3b-instruct:free');

// --- Arba Anthropic (Claude) API, mokamas ---
// define('LLM_FORMAT', 'anthropic');
// define('LLM_API_KEY', 'sk-ant-...');
// define('LLM_MODEL', 'claude-haiku-5-5');
