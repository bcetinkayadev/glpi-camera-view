<?php

use GlpiPlugin\OpsCameraView\CameraViewConfig;

if (!defined('GLPI_ROOT')) { http_response_code(404); exit; }

// GLPI 12 executes legacy plugin front controllers through its controller scope.
// Explicitly import the globals required by this standalone endpoint.
global $DB, $CFG_GLPI;
if (!Session::haveRight(Config::$rightname, UPDATE)) {
    throw new \Glpi\Exception\Http\AccessDeniedHttpException();
}

$config = CameraViewConfig::getConfig($DB);
header('Cache-Control: no-store, private');
if (empty($config['nvr_host'])) {
    http_response_code(409);
    exit('Önce NVR adresini ayarlayın.');
}
$mappings = CameraViewConfig::getMappings($DB, CameraViewConfig::getItemtype($config));
$lines = [];
$lines[] = '# IT Operations - MediaMTX path configuration';
$lines[] = '# Replace NVR_USERNAME and NVR_PASSWORD with a dedicated read-only/live-view account.';
$lines[] = '# Keep this file on the MediaMTX server; do not upload it to public web locations.';
$lines[] = 'webrtcAddress: :8889';
$lines[] = 'webrtcLocalUDPAddress: :8189';
$lines[] = 'paths:';
$activeCount = 0;
foreach ($mappings as $mapping) {
    if ((int) $mapping['is_active'] !== 1) {
        continue;
    }
    $activeCount++;
    $path = (string) $mapping['stream_path'];
    $path = trim($path, '/');
    if (!preg_match('/^[a-zA-Z0-9_\/-]+$/', $path)) {
        continue;
    }
    $source = sprintf(
        'rtsp://NVR_USERNAME:NVR_PASSWORD@%s:%d/cam/realmonitor?channel=%d&subtype=%d',
        (string) $config['nvr_host'],
        (int) $config['rtsp_port'],
        (int) $mapping['channel'],
        (int) $config['rtsp_subtype']
    );
    $lines[] = '  ' . $path . ':';
    $lines[] = '    source: "' . $source . '"';
    $lines[] = '    rtspTransport: tcp';
}
if ($activeCount === 0) {
    $lines[] = '  # No active camera mappings yet. Add cameras in GLPI plugin settings.';
    $lines[] = '  all_others:';
    $lines[] = '    source: publisher';
}
$lines[] = '';
$yaml = implode("\n", $lines);
header('Content-Type: application/x-yaml; charset=utf-8');
header('Content-Disposition: attachment; filename="ops-mediamtx-paths.yml"');
header('Content-Length: ' . strlen($yaml));
echo $yaml;
