<?php

require_once __DIR__ . '/../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => '不支援的請求方法'], 405);
}

try {
    ensureTmpDir();
    cleanExpiredSessions();

    $webhookId = generateUUID();
    $filePath  = TMP_DIR . DIRECTORY_SEPARATOR . $webhookId . '.json';

    $written = file_put_contents($filePath, json_encode([], JSON_UNESCAPED_UNICODE));
    if ($written === false) {
        jsonResponse(['success' => false, 'error' => '無法建立工作階段，請檢查伺服器寫入權限'], 500);
    }

    $baseUrl    = getBaseUrl();
    $webhookUrl = $baseUrl . '/api/line-webhook.php?id=' . $webhookId;

    jsonResponse([
        'success'     => true,
        'webhook_id'  => $webhookId,
        'webhook_url' => $webhookUrl,
    ]);
} catch (Exception $e) {
    jsonResponse(['success' => false, 'error' => '伺服器內部錯誤'], 500);
}
