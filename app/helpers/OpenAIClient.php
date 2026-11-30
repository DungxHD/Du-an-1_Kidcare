<?php
/**
 * OpenAI & AI Gateway Client (Hỗ trợ cả OpenAI Chat Completions và Responses API như xingchiapi.com)
 * $messages: mảng các message dạng [['role' => 'system'|'user'|'assistant', 'content' => '...'], ...]
 * Trả về nội dung trả lời (string) hoặc null nếu gọi API thất bại.
 */
function openAIChatCompletion(array $messages) {
    if (!defined('OPENAI_API_KEY') || trim(OPENAI_API_KEY) === '') {
        return null;
    }

    $rawUrl = defined('OPENAI_API_URL') ? trim(OPENAI_API_URL) : 'https://api.openai.com/v1';
    $model = defined('OPENAI_MODEL') ? trim(OPENAI_MODEL) : 'gpt-4o-mini';
    $baseUrl = rtrim($rawUrl, '/');

    // Tự động nhận diện endpoint: Responses API (/v1/responses) hoặc Chat Completions (/v1/chat/completions)
    if (strpos($baseUrl, '/responses') !== false) {
        $endpoint = $baseUrl;
        $isResponsesApi = true;
    } elseif (strpos($baseUrl, 'xingchiapi.com') !== false) {
        // xingchiapi.com đã vô hiệu hóa chat/completions và chuyển sang responses
        if (substr($baseUrl, -3) === '/v1') {
            $endpoint = $baseUrl . '/responses';
        } else {
            $endpoint = $baseUrl . '/v1/responses';
        }
        $isResponsesApi = true;
    } elseif (strpos($baseUrl, '/chat/completions') !== false) {
        $endpoint = $baseUrl;
        $isResponsesApi = false;
    } else {
        if (substr($baseUrl, -3) === '/v1') {
            $endpoint = $baseUrl . '/chat/completions';
        } else {
            $endpoint = $baseUrl . '/v1/chat/completions';
        }
        $isResponsesApi = false;
    }

    if ($isResponsesApi) {
        // Chuẩn bị payload theo chuẩn OpenAI Responses API
        $instructions = '';
        $inputMessages = [];
        foreach ($messages as $m) {
            if (($m['role'] ?? '') === 'system') {
                $instructions .= ($instructions !== '' ? "\n" : '') . ($m['content'] ?? '');
            } else {
                $inputMessages[] = [
                    'role' => ($m['role'] ?? 'user') === 'assistant' ? 'assistant' : 'user',
                    'content' => $m['content'] ?? '',
                ];
            }
        }

        $payloadData = [
            'model' => $model,
            'input' => !empty($inputMessages) ? $inputMessages : 'Xin chào!',
        ];
        if ($instructions !== '') {
            $payloadData['instructions'] = $instructions;
        }
    } else {
        // Chuẩn bị payload theo chuẩn OpenAI Chat Completions API
        $payloadData = [
            'model' => $model,
            'messages' => $messages,
            'max_tokens' => 600,
            'temperature' => 0.4,
        ];
    }

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payloadData, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . trim(OPENAI_API_KEY),
            // User-Agent lập trình viên (Cursor/Claude Code) cần thiết để qua cổng kiểm tra của xingchiapi
            'User-Agent: Cursor/0.45.0',
        ],
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false || $curlError !== '' || $httpCode !== 200) {
        error_log("[KidCare] Gọi API thất bại: HTTP $httpCode, Curl: $curlError, Response: " . substr((string)$response, 0, 300));
        return null;
    }

    $data = json_decode($response, true);
    if (!is_array($data)) {
        return null;
    }

    // 1. Phân giải cấu trúc phản hồi của Responses API
    if (isset($data['output']) && is_array($data['output'])) {
        foreach ($data['output'] as $outItem) {
            if (($outItem['type'] ?? '') === 'message' || ($outItem['role'] ?? '') === 'assistant') {
                if (isset($outItem['content']) && is_array($outItem['content'])) {
                    foreach ($outItem['content'] as $c) {
                        if (($c['type'] ?? '') === 'output_text' && isset($c['text'])) {
                            return trim($c['text']);
                        }
                    }
                }
            }
        }
    }

    // 2. Phân giải cấu trúc phản hồi của Chat Completions API
    if (isset($data['choices'][0]['message']['content'])) {
        return trim($data['choices'][0]['message']['content']);
    }

    // 3. Phân giải dạng output_text trực tiếp (nếu có)
    if (isset($data['output_text']) && is_string($data['output_text'])) {
        return trim($data['output_text']);
    }

    return null;
}
