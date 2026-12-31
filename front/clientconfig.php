<?php

use GlpiPlugin\OpsCameraView\CameraViewConfig;

include('../../../inc/includes.php');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (!Session::getLoginUserID()) {
    http_response_code(401);
    echo json_encode(['error' => 'authentication_required']);
    exit;
}

$config = CameraViewConfig::getConfig($DB);
if ((int) $config['is_active'] !== 1 || trim((string) $config['gateway_url']) === '') {
    echo json_encode(['enabled' => false]);
    exit;
}

$mappings = CameraViewConfig::getMappings($DB, CameraViewConfig::getItemtype($config));
$ids = [];
foreach ($mappings as $mapping) {
    if ((int) $mapping['is_active'] === 1) {
        $ids[(string) (int) $mapping['items_id']] = [
            'name' => (string) $mapping['camera_name'],
        ];
    }
}

echo json_encode([
    'enabled' => true,
    'itemtype' => CameraViewConfig::getItemtype($config),
    'mapped' => $ids,
    'liveBase' => rtrim((string) ($CFG_GLPI['root_doc'] ?? ''), '/') . '/plugins/opscameraview/front/live.php',
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
