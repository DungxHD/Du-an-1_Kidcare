<?php
/**
 * Mẫu cấu hình biến môi trường cục bộ cho KiddieCare.
 * Sao chép file này thành env.local.php và điền API Key của bạn (file env.local.php được .gitignore bảo vệ).
 */

define('OPENAI_API_KEY', 'YOUR_OPENAI_API_KEY_HERE');
define('OPENAI_MODEL', 'gpt-4o-mini');
define('OPENAI_API_URL', 'https://api.openai.com/v1/chat/completions');
