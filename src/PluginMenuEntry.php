<?php

namespace GlpiPlugin\OpsCameraView;

use CommonDBTM;
use Config;
use Session;

class PluginMenuEntry extends CommonDBTM
{
    protected static bool $notable = true;

    public static function getTypeName($nb = 0): string
    {
        return 'Kamera Canlı İzleme';
    }

    public static function getMenuName($nb = 0): string
    {
        return self::getTypeName();
    }

    public static function getIcon(): string
    {
        return 'ti ti-camera';
    }

    public static function getMenuContent(): array|false
    {
        if (!Session::haveRight(Config::$rightname, READ)) {
            return false;
        }

        $page = '/plugins/opscameraview/front/settings.php';
        return [
            'title' => self::getMenuName(),
            'page'  => $page,
            'icon'  => self::getIcon(),
            'options' => [
                'settings' => [
                    'title' => 'NVR ve Kamera Eşleştirme',
                    'page'  => $page,
                    'links' => ['settings' => $page],
                ],
            ],
        ];
    }
}
