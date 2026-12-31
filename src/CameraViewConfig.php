<?php

namespace GlpiPlugin\OpsCameraView;

/** Small repository for plugin-only settings and manual camera/channel mappings. */
class CameraViewConfig
{
    public const CONFIG_TABLE = 'glpi_plugin_opscameraview_configs';
    public const MAP_TABLE = 'glpi_plugin_opscameraview_mappings';

    public static function defaults(): array
    {
        return [
            'id'              => 1,
            'asset_system_name' => 'Cameras',
            'nvr_host'        => '',
            'rtsp_port'       => 554,
            'rtsp_subtype'    => 0,
            'gateway_url'     => '',
            'stream_prefix'   => 'camera',
            'is_active'       => 0,
        ];
    }

    public static function install($DB): bool
    {
        $DB->doQuery("CREATE TABLE IF NOT EXISTS `" . self::CONFIG_TABLE . "` (
            `id` int unsigned NOT NULL,
            `asset_system_name` varchar(255) NOT NULL DEFAULT 'Cameras',
            `nvr_host` varchar(255) NOT NULL DEFAULT '',
            `rtsp_port` int unsigned NOT NULL DEFAULT 554,
            `rtsp_subtype` tinyint unsigned NOT NULL DEFAULT 0,
            `gateway_url` varchar(1024) NOT NULL DEFAULT '',
            `stream_prefix` varchar(64) NOT NULL DEFAULT 'camera',
            `is_active` tinyint(1) NOT NULL DEFAULT 0,
            `date_mod` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $DB->doQuery("CREATE TABLE IF NOT EXISTS `" . self::MAP_TABLE . "` (
            `id` int unsigned NOT NULL AUTO_INCREMENT,
            `itemtype` varchar(255) NOT NULL,
            `items_id` int unsigned NOT NULL,
            `camera_name` varchar(255) NOT NULL,
            `channel` int unsigned NOT NULL,
            `stream_path` varchar(128) NOT NULL,
            `is_active` tinyint(1) NOT NULL DEFAULT 1,
            `date_creation` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
            `date_mod` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_asset_mapping` (`itemtype`, `items_id`),
            UNIQUE KEY `uniq_stream_path` (`stream_path`),
            KEY `channel_idx` (`channel`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        if (!$DB->request(['FROM' => self::CONFIG_TABLE, 'WHERE' => ['id' => 1]])->count()) {
            $DB->insert(self::CONFIG_TABLE, self::defaults());
        }
        return true;
    }

    public static function getConfig($DB): array
    {
        $config = self::defaults();
        if (!$DB->tableExists(self::CONFIG_TABLE)) {
            return $config;
        }
        $row = $DB->request(['FROM' => self::CONFIG_TABLE, 'WHERE' => ['id' => 1]])->next();
        if (is_array($row)) {
            $config = array_merge($config, $row);
        }
        return $config;
    }

    public static function saveConfig($DB, array $input): void
    {
        $values = [
            'id'             => 1,
            'asset_system_name' => trim((string) ($input['asset_system_name'] ?? '')),
            'nvr_host'       => trim((string) ($input['nvr_host'] ?? '')),
            'rtsp_port'      => max(1, min(65535, (int) ($input['rtsp_port'] ?? 554))),
            'rtsp_subtype'   => ((int) ($input['rtsp_subtype'] ?? 0) === 1) ? 1 : 0,
            'gateway_url'    => rtrim(trim((string) ($input['gateway_url'] ?? '')), '/'),
            'stream_prefix'  => preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($input['stream_prefix'] ?? 'camera')) ?: 'camera',
            'is_active'      => isset($input['is_active']) ? 1 : 0,
        ];
        if ($values['asset_system_name'] === '' || $values['nvr_host'] === '') {
            throw new \RuntimeException('Kamera varlığının sistem adı ve NVR adresi boş bırakılamaz.');
        }
        if (!filter_var($values['nvr_host'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
            && !preg_match('/^(?=.{1,253}$)[a-zA-Z0-9](?:[a-zA-Z0-9.-]*[a-zA-Z0-9])?$/', $values['nvr_host'])) {
            throw new \RuntimeException('NVR adresi geçerli bir IPv4 adresi veya DNS adı olmalıdır.');
        }
        if ($values['gateway_url'] !== '') {
            $parts = parse_url($values['gateway_url']);
            if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
                || !filter_var($values['gateway_url'], FILTER_VALIDATE_URL) || isset($parts['query']) || isset($parts['fragment'])
                || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
                throw new \RuntimeException('MediaMTX için kullanıcı bilgisi, sorgu veya parça içermeyen bir HTTPS adresi girin.');
            }
        }
        if ($DB->request(['FROM' => self::CONFIG_TABLE, 'WHERE' => ['id' => 1]])->count()) {
            $DB->update(self::CONFIG_TABLE, $values, ['id' => 1]);
        } else {
            $DB->insert(self::CONFIG_TABLE, $values);
        }
    }

    public static function getMappings($DB, ?string $itemtype = null): array
    {
        $where = [];
        if ($itemtype !== null && $itemtype !== '') {
            $where['itemtype'] = $itemtype;
        }
        $rows = [];
        foreach ($DB->request([
            'FROM' => self::MAP_TABLE,
            'WHERE' => $where,
            'ORDER' => ['channel', 'camera_name'],
        ]) as $row) {
            $rows[] = $row;
        }
        return $rows;
    }

    public static function getMappingByAsset($DB, string $itemtype, int $itemsId): ?array
    {
        $row = $DB->request([
            'FROM' => self::MAP_TABLE,
            'WHERE' => ['itemtype' => $itemtype, 'items_id' => $itemsId, 'is_active' => 1],
            'LIMIT' => 1,
        ])->next();
        return is_array($row) ? $row : null;
    }

    public static function saveMapping($DB, array $input, string $itemtype): void
    {
        $itemsId = (int) ($input['items_id'] ?? 0);
        $channel = (int) ($input['channel'] ?? 0);
        $name = trim((string) ($input['camera_name'] ?? ''));
        if ($itemsId < 1 || $channel < 1 || $channel > 128) {
            throw new \RuntimeException('Geçerli bir GLPI kamera kaydı ve 1–128 arasında NVR kanal numarası seçin.');
        }
        if ($name === '') {
            foreach (self::getCameraAssets($DB, $itemtype) as $asset) {
                if ((int) $asset['id'] === $itemsId) {
                    $name = (string) $asset['name'];
                    break;
                }
            }
        }
        if ($name === '') {
            $name = 'Kamera #' . $itemsId;
        }
        $path = trim((string) ($input['stream_path'] ?? ''));
        $path = preg_replace('/[^a-zA-Z0-9_\/-]/', '', $path);
        if ($path === '') {
            $cfg = self::getConfig($DB);
            $prefix = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($cfg['stream_prefix'] ?? 'camera')) ?: 'camera';
            $path = $prefix . '_' . $itemsId;
        }
        $path = trim($path, '/');
        $id = (int) ($input['mapping_id'] ?? 0);
        $values = [
            'itemtype'    => $itemtype,
            'items_id'    => $itemsId,
            'camera_name' => mb_substr($name, 0, 255),
            'channel'     => $channel,
            'stream_path' => mb_substr($path, 0, 128),
            'is_active'   => isset($input['is_active']) ? 1 : 0,
        ];
        if ($id > 0) {
            $DB->update(self::MAP_TABLE, $values, ['id' => $id]);
        } else {
            $DB->insert(self::MAP_TABLE, $values);
        }
    }

    public static function getMappingById($DB, int $id): ?array
    {
        $row = $DB->request(['FROM' => self::MAP_TABLE, 'WHERE' => ['id' => $id], 'LIMIT' => 1])->next();
        return is_array($row) ? $row : null;
    }

    public static function deleteMapping($DB, int $id): void
    {
        $DB->delete(self::MAP_TABLE, ['id' => $id]);
    }

    /** Build the GLPI 12 custom asset itemtype from its immutable definition system name. */
    public static function getItemtype(array $config): string
    {
        $systemName = trim((string) ($config['asset_system_name'] ?? ''));
        if ($systemName === '') {
            return '';
        }

        $suffix = ucfirst($systemName) . 'Asset';
        // Resolve the generated GLPI custom-asset class instead of assuming one
        // namespace spelling. Keep the first candidate as a useful fallback.
        $candidates = [
            'Glpi\\CustomAsset\\' . $suffix,
            'GlpiCustomAsset' . $suffix,
        ];
        foreach ($candidates as $candidate) {
            if (class_exists($candidate)) {
                return $candidate;
            }
        }
        return $candidates[0];
    }

    /** List custom asset definitions to avoid guessing their generated PHP class names. */
    public static function getAssetDefinitions($DB): array
    {
        $table = 'glpi_assets_assetdefinitions';
        if (!$DB->tableExists($table)) {
            return [];
        }
        $items = [];
        foreach ($DB->request([
            'SELECT' => ['system_name', 'label', 'is_active'],
            'FROM' => $table,
            'ORDER' => ['label'],
        ]) as $row) {
            if ((int) ($row['is_active'] ?? 0) === 1) {
                $items[] = $row;
            }
        }
        return $items;
    }

    /** Return camera rows from the configured custom asset itemtype when GLPI can resolve it. */
    public static function getCameraAssets($DB, string $itemtype): array
    {
        if (!class_exists($itemtype) || !is_subclass_of($itemtype, \CommonDBTM::class)) {
            return [];
        }
        try {
            $item = new $itemtype();
            $table = $item->getTable();
            if (!$table || !$DB->tableExists($table)) {
                return [];
            }
            $where = ['is_deleted' => 0];
            // GLPI 12 stores custom asset records in the shared glpi_assets_assets table.
            // Restrict the selector to the selected definition, otherwise cameras,
            // phone systems and other custom assets would be mixed in the dropdown.
            $systemName = (string) (self::getConfig($DB)['asset_system_name'] ?? '');
            if ($DB->tableExists('glpi_assets_assetdefinitions') && $DB->fieldExists($table, 'assets_assetdefinitions_id')) {
                $definition = $DB->request([
                    'SELECT' => ['id'],
                    'FROM' => 'glpi_assets_assetdefinitions',
                    'WHERE' => ['system_name' => $systemName],
                    'LIMIT' => 1,
                ])->next();
                if (is_array($definition)) {
                    $where['assets_assetdefinitions_id'] = (int) $definition['id'];
                } else {
                    return [];
                }
            }
            $rows = [];
            foreach ($DB->request([
                'SELECT' => ['id', 'name'],
                'FROM' => $table,
                'WHERE' => $where,
                'ORDER' => ['name'],
            ]) as $row) {
                $rows[] = $row;
            }
            return $rows;
        } catch (\Throwable $e) {
            return [];
        }
    }
}
