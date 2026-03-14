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

    $webhookId = $input['webhook_id'] ?? '';
    $token     = $input['token'] ?? '';

    if (!isValidUUID($webhookId)) {
        jsonResponse(['success' => false, 'error' => '無效的 Webhook ID'], 400);
    }

    if (empty($token) || strlen($token) > 500) {
        jsonResponse(['success' => false, 'error' => '請提供有效的 Channel Access Token'], 400);
    }

    $filePath = TMP_DIR . DIRECTORY_SEPARATOR . $webhookId . '.json';

    if (!file_exists($filePath)) {
        jsonResponse(['success' => false, 'error' => 'Webhook 工作階段已過期或不存在'], 404);
    }

    if (time() - filemtime($filePath) > SESSION_EXPIRY) {
        @unlink($filePath);
        jsonResponse(['success' => false, 'error' => 'Webhook 工作階段已過期，請重新產生'], 410);
    }

    $entries = json_decode(file_get_contents($filePath), true) ?: [];

    if (empty($entries)) {
        jsonResponse([
            'success' => true,
            'data'    => [],
            'message' => '尚未收到任何訊息，請先對 Bot 發送訊息後再擷取',
        ]);
    }

    $authHeader = 'Authorization: Bearer ' . $token;
    $results    = [];

    foreach ($entries as $entry) {
        $result = [
            'type' => $entry['type'],
            'id'   => $entry['id'],
            'name' => '',
        ];

        switch ($entry['type']) {
            case 'user':
                $resp = curlGet(
                    'https://api.line.me/v2/bot/profile/' . $entry['id'],
                    [$authHeader]
                );
                if ($resp['http_code'] === 200 && isset($resp['body']['displayName'])) {
                    $result['name'] = $resp['body']['displayName'];
                }
                break;

            case 'group':
                $resp = curlGet(
                    'https://api.line.me/v2/bot/group/' . $entry['id'] . '/summary',
                    [$authHeader]
                );
                if ($resp['http_code'] === 200 && isset($resp['body']['groupName'])) {
                    $result['name'] = $resp['body']['groupName'];
                }
                break;

            case 'room':
                $result['name'] = '聊天室';
                break;
        }

        $results[] = $result;
    }

    jsonResponse(['success' => true, 'data' => $results]);

} catch (Exception $e) {
    jsonResponse(['success' => false, 'error' => '伺服器內部錯誤'], 500);
}
