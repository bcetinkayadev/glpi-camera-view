<?php

use GlpiPlugin\OpsCameraView\CameraViewConfig;

if (!defined('GLPI_ROOT')) { http_response_code(404); exit; }

// GLPI 12 executes legacy plugin front controllers through its controller scope.
// Explicitly import the globals required by this standalone endpoint.
global $DB, $CFG_GLPI;
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (!Session::getLoginUserID()) {
    http_response_code(401);
    echo json_encode(['error' => 'authentication_required']);
    exit;
}

$config = CameraViewConfig::getConfig($DB);
if ((int) $config['is_active'] !== 1) {
    echo json_encode(['enabled' => false]);
    exit;
}

$mappings = CameraViewConfig::getMappings($DB, CameraViewConfig::getItemtype($config));
$ids = [];
$itemtype = CameraViewConfig::getItemtype($config);
if (!class_exists($itemtype)) {
    echo json_encode(['enabled' => false]);
    exit;
}
foreach ($mappings as $mapping) {
    if ((int) $mapping['is_active'] === 1 && (int) $mapping['items_id'] > 0
        && (new $itemtype())->can((int) $mapping['items_id'], READ)) {
        $ids[(string) (int) $mapping['items_id']] = [
            'name' => (string) $mapping['camera_name'],
        ];
    }
}

echo json_encode([
    'enabled' => true,
    'itemtype' => CameraViewConfig::getItemtype($config),
    'assetClass' => (string) ($config['asset_system_name'] ?? ''),
    'mapped' => $ids,
    'liveBase' => rtrim((string) ($CFG_GLPI['root_doc'] ?? ''), '/') . '/plugins/opscameraview/front/live.php',
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
