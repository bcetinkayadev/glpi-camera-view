<?php
declare(strict_types=1);

$root = dirname(__DIR__);
define('GLPI_ROOT', $root);
function check(bool $valid, string $message): void
{
    if (!$valid) {
        throw new LogicException($message);
    }
}

use GlpiPlugin\OpsCameraView\CameraViewConfig;
require $root . '/src/CameraViewConfig.php';
$config = CameraViewConfig::defaults();
check($config['nvr_host'] === '' && $config['gateway_url'] === '', 'Blank endpoints');
check($config['is_active'] === 0, 'Disabled until configured');
$config['nvr_host'] = 'recorder.example.org';
foreach (['http://media.example.org', 'https://name@media.example.org', 'https://media.example.org/?x=y'] as $endpoint) {
    try {
        CameraViewConfig::saveConfig(null, array_replace($config, ['gateway_url' => $endpoint]));
    } catch (RuntimeException $e) {
        check(str_contains($e->getMessage(), 'MediaMTX'), 'Gateway rejected before persistence');
        continue;
    }
    throw new LogicException('Invalid gateway accepted');
}
echo "Checks passed.\n";
