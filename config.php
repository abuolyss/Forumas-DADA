<?php
// Asmeniniai nustatymai (pvz. LLM API raktas) rašomi į config.local.php – jis nekeliamas į GitHub (.gitignore).
// Pavyzdys: config.local.example.php
if (is_file(__DIR__ . '/config.local.php')) require __DIR__ . '/config.local.php';

// Duomenų bazės nustatymai (XAMPP numatytieji: root be slaptažodžio)
defined('DB_HOST') || define('DB_HOST', '127.0.0.1');
defined('DB_NAME') || define('DB_NAME', 'dada');
defined('DB_USER') || define('DB_USER', 'root');
defined('DB_PASS') || define('DB_PASS', '');

// Vietinis Mailpit SMTP ir nuorodos laiškuose.
defined('APP_URL') || define('APP_URL', 'http://localhost/Forumas-DADA');
defined('MAIL_HOST') || define('MAIL_HOST', '127.0.0.1');
defined('MAIL_PORT') || define('MAIL_PORT', 1025);
defined('MAIL_USERNAME') || define('MAIL_USERNAME', '');
defined('MAIL_PASSWORD') || define('MAIL_PASSWORD', '');
defined('MAIL_ENCRYPTION') || define('MAIL_ENCRYPTION', '');
defined('MAIL_FROM_ADDRESS') || define('MAIL_FROM_ADDRESS', 'noreply@dada.local');
defined('MAIL_FROM_NAME') || define('MAIL_FROM_NAME', 'DADA');

// LLM sąsaja (cenzūros filtrui – žodžių šaknų nustatymui). Raktas ir modelis nustatomi config.local.php.
// Be rakto naudojamas vietinis lietuviškų galūnių atmetimas.
defined('LLM_API_KEY') || define('LLM_API_KEY', ''); // OpenRouter
defined('LLM_FORMAT')  || define('LLM_FORMAT', 'openai');   // 'openai' (OpenRouter, Groq, Gemini...) arba 'anthropic'
defined('LLM_API_URL') || define('LLM_API_URL', '');        // tuščia – OpenRouter (openai) / Anthropic (anthropic)
defined('LLM_MODEL')   || define('LLM_MODEL', 'openrouter/free');  // OpenRouter pats parenka nemokamą modelį
defined('LLM_TIMEOUT') || define('LLM_TIMEOUT', 20);        // sekundės
