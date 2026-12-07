<?php
// Asmeniniai nustatymai (pvz. LLM API raktas) rašomi į config.local.php – jis nekeliamas į GitHub (.gitignore).
// Pavyzdys: config.local.example.php
if (is_file(__DIR__ . '/config.local.php')) require __DIR__ . '/config.local.php';

// Duomenų bazės nustatymai (XAMPP numatytieji: root be slaptažodžio)
defined('DB_HOST') || define('DB_HOST', '127.0.0.1');
defined('DB_NAME') || define('DB_NAME', 'dada');
defined('DB_USER') || define('DB_USER', 'root');
defined('DB_PASS') || define('DB_PASS', '');

// LLM sąsaja (cenzūros filtrui – žodžių šaknų nustatymui). Raktas ir modelis nustatomi config.local.php.
// Be rakto naudojamas vietinis lietuviškų galūnių atmetimas.
defined('LLM_API_KEY') || define('LLM_API_KEY', '');
defined('LLM_FORMAT')  || define('LLM_FORMAT', 'openai');   // 'openai' (OpenRouter, Groq, Gemini...) arba 'anthropic'
defined('LLM_API_URL') || define('LLM_API_URL', '');        // tuščia – OpenRouter (openai) / Anthropic (anthropic)
defined('LLM_MODEL')   || define('LLM_MODEL', '');
defined('LLM_TIMEOUT') || define('LLM_TIMEOUT', 15);        // sekundės
