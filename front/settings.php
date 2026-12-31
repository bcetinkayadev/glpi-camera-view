<?php

use GlpiPlugin\OpsCameraView\CameraViewConfig;
use GlpiPlugin\OpsCameraView\PluginMenuEntry;

include('../../../inc/includes.php');

// GLPI 12 executes legacy plugin front controllers through its controller scope.
// Explicitly import the globals required by this standalone endpoint.
global $DB, $CFG_GLPI;

if (!Session::haveRight(Config::$rightname, UPDATE)) {
    Html::displayRightError();
}

$config = CameraViewConfig::getConfig($DB);
$itemtype = CameraViewConfig::getItemtype($config);
$definitions = CameraViewConfig::getAssetDefinitions($DB);
$message = null;
$messageType = 'success';
$editMapping = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Session::checkCSRFToken();
    try {
        if (isset($_POST['save_settings'])) {
            CameraViewConfig::saveConfig($DB, $_POST);
            $config = CameraViewConfig::getConfig($DB);
            $message = 'NVR ve canlı yayın ayarları kaydedildi.';
        } elseif (isset($_POST['save_mapping'])) {
            CameraViewConfig::saveMapping($DB, $_POST, $itemtype);
            $message = 'Kamera / NVR kanal eşleştirmesi kaydedildi.';
        } elseif (isset($_POST['delete_mapping'])) {
            CameraViewConfig::deleteMapping($DB, (int) $_POST['mapping_id']);
            $message = 'Kamera eşleştirmesi silindi.';
        }
    } catch (Throwable $e) {
        $message = $e->getMessage();
        $messageType = 'danger';
    }
}

if (isset($_GET['edit'])) {
    $editMapping = CameraViewConfig::getMappingById($DB, (int) $_GET['edit']);
}

$config = CameraViewConfig::getConfig($DB);
$itemtype = CameraViewConfig::getItemtype($config);
$definitions = CameraViewConfig::getAssetDefinitions($DB);
$cameraAssets = CameraViewConfig::getCameraAssets($DB, $itemtype);
$mappings = CameraViewConfig::getMappings($DB, $itemtype);
$assetMap = [];
foreach ($cameraAssets as $asset) {
    $assetMap[(int) $asset['id']] = (string) $asset['name'];
}

Html::header('Ops Kamera Canlı İzleme', $_SERVER['PHP_SELF'], 'plugins', PluginMenuEntry::class);

echo '<div class="container-fluid">';
echo '<div class="card mb-3"><div class="card-header d-flex align-items-center gap-3">';
echo '<i class="ti ti-camera fs-1"></i><div><h2 class="mb-0">Kamera Canlı İzleme Yapılandırması</h2><div class="text-muted">Mevcut GLPI Kamera varlıkları korunur; yalnızca NVR kanal eşleştirmeleri bu eklentide tutulur.</div></div>';
echo '</div><div class="card-body">';
if ($message !== null) {
    echo '<div class="alert alert-' . htmlescape($messageType) . '">' . htmlescape($message) . '</div>';
}
echo '<div class="alert alert-info">Bu eklenti kamera veya NVR ayarlarını değiştirmez. Kamera kayıtlarını silmez, taşımaz veya yeniden oluşturmaz. Geçmiş kayıt oynatma özelliği içermez; yalnızca canlı görüntü içindir.</div>';
$action = rtrim((string) ($CFG_GLPI['root_doc'] ?? ''), '/') . '/plugins/opscameraview/front/settings.php';
echo '<form method="post" action="' . htmlescape($action) . '" class="row g-3">';
echo '<input type="hidden" name="_glpi_csrf_token" value="' . htmlescape(Session::getNewCSRFToken()) . '">';
echo '<div class="col-md-6"><label class="form-label">GLPI Kamera varlık tanımı (Sistem adı)</label><select class="form-select" name="asset_system_name" required><option value="">Varlık tanımını seçin</option>';
foreach ($definitions as $definition) {
    $systemName = (string) $definition['system_name'];
    $selected = $systemName === (string) $config['asset_system_name'] ? ' selected' : '';
    echo '<option value="' . htmlescape($systemName) . '"' . $selected . '>' . htmlescape((string) $definition['label']) . ' — ' . htmlescape($systemName) . '</option>';
}
echo '</select><div class="form-text">GLPI özel varlık tanımındaki değiştirilemeyen Sistem adı kullanılır. Eklenti bunun için Glpi\CustomAsset\{SistemAdi}Asset sınıfını otomatik belirler.</div></div>';
echo '<div class="col-md-3"><label class="form-label">Dahua NVR IP / DNS</label><input class="form-control" name="nvr_host" required value="' . htmlescape((string) $config['nvr_host']) . '"></div>';
echo '<div class="col-md-3"><label class="form-label">RTSP portu</label><input class="form-control" type="number" min="1" max="65535" name="rtsp_port" required value="' . (int) $config['rtsp_port'] . '"></div>';
echo '<div class="col-md-3"><label class="form-label">Akış türü</label><select class="form-select" name="rtsp_subtype"><option value="0"' . ((int) $config['rtsp_subtype'] === 0 ? ' selected' : '') . '>Ana akış (subtype 0)</option><option value="1"' . ((int) $config['rtsp_subtype'] === 1 ? ' selected' : '') . '>Alt akış (subtype 1)</option></select></div>';
echo '<div class="col-md-6"><label class="form-label">MediaMTX WebRTC adresi</label><input class="form-control" name="gateway_url" placeholder="https://media.example.org:8889" value="' . htmlescape((string) $config['gateway_url']) . '"><div class="form-text">GLPI tarayıcılarında açılacak HTTPS adresi. MediaMTX sunucusu ayrıca kurulup yapılandırılmalıdır.</div></div>';
echo '<div class="col-md-3"><label class="form-label">Yayın yolu öneki</label><input class="form-control" name="stream_prefix" value="' . htmlescape((string) $config['stream_prefix']) . '"><div class="form-text">Varsayılan: camera</div></div>';
echo '<div class="col-md-3 d-flex align-items-end"><div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="is_active" id="cv_active" value="1"' . ((int) $config['is_active'] === 1 ? ' checked' : '') . '><label class="form-check-label" for="cv_active">Canlı izleme entegrasyonu etkin</label></div></div>';
echo '<div class="col-12"><button class="btn btn-primary" type="submit" name="save_settings" value="1"><i class="ti ti-device-floppy me-1"></i> Genel ayarları kaydet</button> <a class="btn btn-outline-secondary" href="' . htmlescape(rtrim((string) ($CFG_GLPI['root_doc'] ?? ''), '/') . '/plugins/opscameraview/front/download-config.php') . '"><i class="ti ti-download me-1"></i> MediaMTX yapılandırmasını indir</a></div>';
echo '</form></div></div>';

echo '<div class="card mb-3"><div class="card-header"><h3 class="mb-0">Kamera – NVR Kanal Eşleştirme</h3></div><div class="card-body">';
echo '<p class="text-muted">Her GLPI kamera kaydına NVR kanal numarasını siz atarsınız. Kamera eklediğinizde bu ekrana dönüp yeni eşleştirme eklemeniz yeterlidir. NVR kanal adı ile GLPI kamera adı aynı olmak zorunda değildir.</p>';
if (!$cameraAssets) {
    echo '<div class="alert alert-warning">Tanımlı itemtype üzerinden kamera kayıtları otomatik listelenemedi. Sistem adı / itemtype değerini doğrulayın. Aşağıdaki formda GLPI kayıt ID değerini elle girebilirsiniz.</div>';
}
$mappingAction = $action;
$edit = $editMapping ?? [];
echo '<form method="post" action="' . htmlescape($mappingAction) . '" class="row g-3 mb-4">';
echo '<input type="hidden" name="_glpi_csrf_token" value="' . htmlescape(Session::getNewCSRFToken()) . '">';
echo '<input type="hidden" name="mapping_id" value="' . (int) ($edit['id'] ?? 0) . '">';
if ($cameraAssets) {
    echo '<div class="col-md-5"><label class="form-label">GLPI kamera kaydı</label><select class="form-select" name="items_id" required><option value="">Kamera seçin</option>';
    foreach ($cameraAssets as $asset) {
        $id = (int) $asset['id'];
        $selected = $id === (int) ($edit['items_id'] ?? 0) ? ' selected' : '';
        echo '<option value="' . $id . '"' . $selected . '>' . htmlescape((string) $asset['name']) . ' (ID: ' . $id . ')</option>';
    }
    echo '</select></div>';
    echo '<input type="hidden" name="camera_name" value="' . htmlescape((string) ($edit['camera_name'] ?? '')) . '">';
} else {
    echo '<div class="col-md-5"><label class="form-label">GLPI kamera kayıt ID</label><input class="form-control" type="number" min="1" name="items_id" required value="' . (int) ($edit['items_id'] ?? 0) . '"></div>';
    echo '<div class="col-md-5"><label class="form-label">Kamera görünen adı</label><input class="form-control" name="camera_name" value="' . htmlescape((string) ($edit['camera_name'] ?? '')) . '"></div>';
}
echo '<div class="col-md-2"><label class="form-label">NVR kanal no</label><input class="form-control" type="number" min="1" max="128" name="channel" required value="' . (int) ($edit['channel'] ?? 1) . '"></div>';
echo '<div class="col-md-4"><label class="form-label">Yayın yolu (MediaMTX)</label><input class="form-control" name="stream_path" value="' . htmlescape((string) ($edit['stream_path'] ?? '')) . '" placeholder="Boş bırakılırsa camera_ID atanır"><div class="form-text">Her kamera için benzersiz olmalı.</div></div>';
echo '<div class="col-md-2 d-flex align-items-end"><div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="is_active" id="map_active" value="1"' . (!isset($edit['is_active']) || (int) $edit['is_active'] === 1 ? ' checked' : '') . '><label class="form-check-label" for="map_active">Etkin</label></div></div>';
echo '<div class="col-md-6 d-flex align-items-end gap-2"><button class="btn btn-primary" type="submit" name="save_mapping" value="1"><i class="ti ti-device-floppy me-1"></i> Eşleştirmeyi kaydet</button>';
if ($editMapping) {
    echo '<a class="btn btn-outline-secondary" href="' . htmlescape($action) . '">Düzenlemeyi iptal et</a>';
}
echo '</div></form>';

echo '<div class="table-responsive"><table class="table table-striped table-hover"><thead><tr><th>Kamera</th><th>GLPI ID</th><th>NVR Kanalı</th><th>Yayın yolu</th><th>Durum</th><th>İşlem</th></tr></thead><tbody>';
if (!$mappings) {
    echo '<tr><td colspan="6" class="text-muted">Henüz kamera eşleştirmesi eklenmedi.</td></tr>';
} else {
    foreach ($mappings as $mapping) {
        $mappingId = (int) $mapping['id'];
        $name = $assetMap[(int) $mapping['items_id']] ?? (string) $mapping['camera_name'];
        echo '<tr><td>' . htmlescape($name) . '</td><td>' . (int) $mapping['items_id'] . '</td><td>' . (int) $mapping['channel'] . '</td><td><code>' . htmlescape((string) $mapping['stream_path']) . '</code></td><td>' . ((int) $mapping['is_active'] === 1 ? '<span class="badge bg-success">Etkin</span>' : '<span class="badge bg-secondary">Pasif</span>') . '</td><td class="text-nowrap">';
        echo '<a class="btn btn-sm btn-outline-primary" href="' . htmlescape($action . '?edit=' . $mappingId) . '"><i class="ti ti-edit"></i> Düzenle</a> ';
        echo '<form method="post" action="' . htmlescape($action) . '" class="d-inline" onsubmit="return confirm(\'Bu kamera eşleştirmesi silinsin mi? GLPI kamera kaydı silinmez.\')"><input type="hidden" name="_glpi_csrf_token" value="' . htmlescape(Session::getNewCSRFToken()) . '"><input type="hidden" name="mapping_id" value="' . $mappingId . '"><button class="btn btn-sm btn-outline-danger" type="submit" name="delete_mapping" value="1"><i class="ti ti-trash"></i> Sil</button></form>';
        echo '</td></tr>';
    }
}
echo '</tbody></table></div>';
echo '</div></div>';

echo '<div class="alert alert-warning"><strong>Önemli kurulum notu:</strong> Bu eklenti tek başına RTSP akışını tarayıcıda oynatmaz. Ayrı bir MediaMTX sunucusu NVR RTSP akışlarını alıp WebRTC olarak yayınlamalıdır. İndirilen yapılandırma dosyasında kullanıcı adı ve parola yer tutucuları bulunur; bunları yalnızca MediaMTX sunucusunda, salt canlı izleme yetkili bir NVR hesabıyla değiştirin. Kamera/NVR video ayarları değiştirilmeyecektir.</div>';
echo '</div>';
Html::footer();
