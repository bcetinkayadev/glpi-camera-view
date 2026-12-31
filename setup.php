<?php
/**
 * Ops Camera View - GLPI 12 plugin bootstrap.
 */

use Glpi\Plugin\Hooks;
use GlpiPlugin\OpsCameraView\PluginMenuEntry;

if (!defined('GLPI_ROOT')) {
    die('Sorry. You cannot access this file directly.');
}

require_once __DIR__ . '/src/CameraViewConfig.php';
require_once __DIR__ . '/src/PluginMenuEntry.php';

const PLUGIN_OPSCAMERAVIEW_VERSION = '0.1.2';
const PLUGIN_OPSCAMERAVIEW_MIN_GLPI = '12.0.0';
const PLUGIN_OPSCAMERAVIEW_MAX_GLPI = '12.1.0';

function plugin_version_opscameraview(): array
{
    return [
        'name'         => 'Ops Kamera Canlı İzleme',
        'version'      => PLUGIN_OPSCAMERAVIEW_VERSION,
        'author'       => 'bcetinkayadev',
        'license'      => 'GPL-3.0-or-later',
        'homepage'     => 'https://github.com/bcetinkayadev/glpi-camera-view',
        'requirements' => [
            'glpi' => [
                'min' => PLUGIN_OPSCAMERAVIEW_MIN_GLPI,
                'max' => PLUGIN_OPSCAMERAVIEW_MAX_GLPI,
            ],
        ],
    ];
}

function plugin_opscameraview_check_prerequisites(): bool
{
    return defined('GLPI_VERSION')
        && version_compare(GLPI_VERSION, PLUGIN_OPSCAMERAVIEW_MIN_GLPI, '>=')
        && version_compare(GLPI_VERSION, PLUGIN_OPSCAMERAVIEW_MAX_GLPI, '<');
}

function plugin_opscameraview_check_config($verbose = false): bool
{
    return true;
}

function plugin_init_opscameraview(): void
{
    global $PLUGIN_HOOKS;

    $PLUGIN_HOOKS['csrf_compliant']['opscameraview'] = true;
    $PLUGIN_HOOKS[Hooks::ADD_CSS]['opscameraview'] = 'css/cameraview.css';
    $PLUGIN_HOOKS[Hooks::ADD_JAVASCRIPT]['opscameraview'] = ['js/cameraview.js'];
    $PLUGIN_HOOKS[Hooks::MENU_TOADD]['opscameraview'] = [
        'plugins' => PluginMenuEntry::class,
    ];
}
