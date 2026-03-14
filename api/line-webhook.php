<?php

require_once __DIR__ . '/../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(200);
    echo '{}';
    exit;
}

$webhookId = $_GET['id'] ?? '';
if (!isValidUUID($webhookId)) {
    http_response_code(200);
    echo '{}';
    exit;
}

$filePath = TMP_DIR . DIRECTORY_SEPARATOR . $webhookId . '.json';
if (!file_exists($filePath)) {
    http_response_code(200);
    echo '{}';
    exit;
}

$body = file_get_contents('php://input');
$data = json_decode($body, true);

if (!$data || !isset($data['events']) || !is_array($data['events']) || empty($data['events'])) {
    http_response_code(200);
    echo json_encode(['success' => true]);
    exit;
}

$newEntries = [];

foreach ($data['events'] as $event) {
    if (!isset($event['source'])) continue;

    $source = $event['source'];
    $type   = $source['type'] ?? '';

    switch ($type) {
        case 'user':
            if (!empty($source['userId'])) {
                $newEntries[] = ['type' => 'user', 'id' => $source['userId']];
            }
            break;

        case 'group':
            if (!empty($source['groupId'])) {
                $newEntries[] = ['type' => 'group', 'id' => $source['groupId']];
            }
            if (!empty($source['userId'])) {
                $newEntries[] = ['type' => 'user', 'id' => $source['userId']];
            }
            break;

        case 'room':
            if (!empty($source['roomId'])) {
                $newEntries[] = ['type' => 'room', 'id' => $source['roomId']];
            }
            if (!empty($source['userId'])) {
                $newEntries[] = ['type' => 'user', 'id' => $source['userId']];
            }
            break;
    }
}

if (!empty($newEntries)) {
    $fp = fopen($filePath, 'c+');
    if ($fp && flock($fp, LOCK_EX)) {
        $content  = stream_get_contents($fp);
        $existing = json_decode($content, true) ?: [];

        foreach ($newEntries as $entry) {
            $dup = false;
            foreach ($existing as $e) {
                if ($e['type'] === $entry['type'] && $e['id'] === $entry['id']) {
                    $dup = true;
                    break;
                }
            }
            if (!$dup) {
                $existing[] = $entry;
            }
        }

        fseek($fp, 0);
        ftruncate($fp, 0);
        fwrite($fp, json_encode($existing, JSON_UNESCAPED_UNICODE));
        flock($fp, LOCK_UN);
    }
    if ($fp) fclose($fp);
}

http_response_code(200);
echo json_encode(['success' => true]);
