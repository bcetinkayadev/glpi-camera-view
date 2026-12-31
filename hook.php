<?php
/** GLPI lifecycle hooks. */

use GlpiPlugin\OpsCameraView\CameraViewConfig;

if (!defined('GLPI_ROOT')) {
    die('Sorry. You cannot access this file directly.');
}

function plugin_opscameraview_install(): bool
{
    global $DB;
    return CameraViewConfig::install($DB);
}

/**
 * Keep configuration and camera mappings on uninstall. This is intentional:
 * uninstalling a UI plugin must not silently discard its manual mappings.
 */
function plugin_opscameraview_uninstall(): bool
{
    return true;
}
