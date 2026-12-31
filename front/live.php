<?php

use GlpiPlugin\OpsCameraView\CameraViewConfig;

if (!defined('GLPI_ROOT')) { http_response_code(404); exit; }

// GLPI 12 executes legacy plugin front controllers through its controller scope.
// Explicitly import the globals required by this standalone endpoint.
global $DB, $CFG_GLPI;

header('Cache-Control: private, no-store');
if (!Session::getLoginUserID()) {
    http_response_code(401);
    die('GLPI oturumu gerekli.');
}

$id = (int) ($_GET['id'] ?? 0);
$config = CameraViewConfig::getConfig($DB);
$mapping = CameraViewConfig::getMappingByAsset($DB, CameraViewConfig::getItemtype($config), $id);
if ($id < 1 || !$mapping || (int) $config['is_active'] !== 1) {
    http_response_code(404);
    die('Kamera eşleştirmesi bulunamadı veya canlı izleme kapalı.');
}

$itemtype = CameraViewConfig::getItemtype($config);
if (!class_exists($itemtype) || !(new $itemtype())->can($id, READ)) {
    http_response_code(403);
    die('Bu kamerayı görüntüleme yetkiniz yok.');
}
$item = new $itemtype();
if (!$item->getFromDB($id)) {
    http_response_code(404);
    die('GLPI kamera kaydı bulunamadı.');
}

$cameraName = (string) ($mapping['camera_name'] ?: ($item->fields['name'] ?? ('Kamera #' . $id)));
$gateway = rtrim((string) $config['gateway_url'], '/');
$streamPath = trim((string) $mapping['stream_path'], '/');
$playerUrl = $gateway . '/' . implode('/', array_map('rawurlencode', explode('/', $streamPath))) . '?controls=true&muted=true';
$isPopup = isset($_GET['popup']) && $_GET['popup'] === '1';

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlescape($cameraName) ?> - Canlı İzleme</title>
<style>
:root{color-scheme:dark;font-family:Arial,Helvetica,sans-serif}*{box-sizing:border-box}body{margin:0;background:#10151d;color:#eef2f7}.top{height:54px;padding:0 16px;display:flex;align-items:center;justify-content:space-between;background:#1c2531;border-bottom:1px solid #364152}.name{font-weight:600}.meta{font-size:12px;color:#aab7c7;margin-top:3px}.screen{width:100%;height:calc(100vh - 54px);display:flex;align-items:center;justify-content:center;background:#000}.screen iframe{border:0;width:100%;height:100%;background:#000}.empty{padding:24px;text-align:center;color:#d7e0ea}.empty a{color:#8fc4ff}.popup .top{height:42px}.popup .screen{height:calc(100vh - 42px)}.popup .meta{display:none}</style>
</head>
<body class="<?= $isPopup ? 'popup' : '' ?>">
<div class="top"><div><div class="name">● <?= htmlescape($cameraName) ?></div><div class="meta">NVR <?= htmlescape((string) $config['nvr_host']) ?> · Kanal <?= (int) $mapping['channel'] ?></div></div><div class="meta">Canlı yayın</div></div>
<div class="screen">
<?php if ($gateway === ''): ?>
<div class="empty">MediaMTX WebRTC adresi yapılandırılmamış. Eklenti ayarlarından yayın geçidini tanımlayın.</div>
<?php else: ?>
<iframe src="<?= htmlescape($playerUrl) ?>" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen referrerpolicy="same-origin" title="<?= htmlescape($cameraName) ?> canlı görüntü"></iframe>
<?php endif; ?>
</div>
</body>
</html>
