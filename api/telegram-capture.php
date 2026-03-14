<?php

require_once __DIR__ . '/../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => '不支援的請求方法'], 405);
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        jsonResponse(['success' => false, 'error' => '無效的請求格式'], 400);
    }

    $token          = $input['token'] ?? '';
    $deleteWebhook  = !empty($input['delete_webhook']);

    if (empty($token)) {
        jsonResponse(['success' => false, 'error' => '請提供 Bot Token'], 400);
    }

    if (!preg_match('/^\d+:[A-Za-z0-9_-]+$/', $token)) {
        jsonResponse(['success' => false, 'error' => 'Bot Token 格式不正確'], 400);
    }

    $apiBase = 'https://api.telegram.org/bot' . $token;

    if ($deleteWebhook) {
        curlGet($apiBase . '/deleteWebhook');
        usleep(300000);
    }

    $response = curlGet($apiBase . '/getUpdates');

    if (!$response['body']) {
        $errorMsg = $response['error'] ?? 'Telegram API 無回應';
        jsonResponse(['success' => false, 'error' => $errorMsg], 502);
    }

    if (isset($response['body']['error_code']) && $response['body']['error_code'] === 409) {
        jsonResponse([
            'success'          => false,
            'error'            => 'Bot 目前已設定 Webhook，無法擷取。請勾選「自動清除 Webhook」後重試。',
            'webhook_conflict' => true,
        ], 409);
    }

    if (empty($response['body']['ok'])) {
        $errorMsg = $response['body']['description'] ?? 'Telegram API 回應錯誤';
        jsonResponse(['success' => false, 'error' => $errorMsg], 502);
    }

    $updates = $response['body']['result'] ?? [];

    if (empty($updates)) {
        jsonResponse([
            'success' => true,
            'data'    => [],
            'message' => '尚未收到任何訊息，請先對 Bot 發送訊息後再擷取',
        ]);
    }

    $chats = [];
    $seen  = [];

    foreach ($updates as $update) {
        $message = $update['message']
            ?? $update['edited_message']
            ?? $update['channel_post']
            ?? $update['edited_channel_post']
            ?? $update['my_chat_member']['chat']
            ?? null;

        if (!$message) continue;

        $chat = $message['chat'] ?? $message;
        if (!isset($chat['id'])) continue;

        $chatId = (string) $chat['id'];
        if (isset($seen[$chatId])) continue;
        $seen[$chatId] = true;

        $type = $chat['type'] ?? 'unknown';
        $name = '';

        switch ($type) {
            case 'private':
                $parts = [];
                if (!empty($chat['first_name'])) $parts[] = $chat['first_name'];
                if (!empty($chat['last_name']))  $parts[] = $chat['last_name'];
                $name = implode(' ', $parts);
                if (empty($name) && !empty($chat['username'])) {
                    $name = '@' . $chat['username'];
                }
                break;
            case 'group':
            case 'supergroup':
            case 'channel':
                $name = $chat['title'] ?? '';
                break;
        }

        $chats[] = [
            'type'     => $type,
            'id'       => $chatId,
            'name'     => $name,
            'username' => $chat['username'] ?? '',
        ];
    }

    jsonResponse(['success' => true, 'data' => $chats]);

} catch (Exception $e) {
    jsonResponse(['success' => false, 'error' => '伺服器內部錯誤'], 500);
}
