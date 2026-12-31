# Camera View for GLPI

**English** · [Türkçe](README.tr.md)

Open an authorized MediaMTX live view from a custom camera asset in GLPI.

[Download ZIP](https://github.com/bcetinkayadev/glpi-camera-view/releases/download/v0.1.2/glpi-camera-view-0.1.2.zip) · [SHA-256](https://github.com/bcetinkayadev/glpi-camera-view/releases/download/v0.1.2/glpi-camera-view-0.1.2.zip.sha256) · [Release history](CHANGELOG.md)

| Release | Plugin directory | Integration environment |
| --- | --- | --- |
| `0.1.2` · Preview | `opscameraview` | GLPI 12.0.2 · PHP 8.4 · MariaDB 11.8 |

## In GLPI

![Camera and gateway settings](docs/images/settings.png)

Choose the camera asset type, recorder and MediaMTX gateway. Live streaming is disabled in this example.

<details>
<summary>Camera channel mappings</summary>

![Camera channel mappings](docs/images/channels.png)

Each example camera has its own recorder channel and stream path.

</details>

*GLPI 12.0.2 · Turkish interface · Demo data*

## First run

Choose your camera definition, enter the recorder host and HTTPS gateway, then map a single test asset to a channel. Configure a dedicated read-only account on the gateway. Enable viewing after checking that an authorized profile can see the asset. Check a second profile without access to that asset.

## Installation

Custom camera definition, HTTPS MediaMTX gateway and a compatible NVR. The export uses the Dahua channel URL format.

1. Back up the GLPI database and files. Start with a staging instance.
2. Download `glpi-camera-view-0.1.2.zip` from the release assets and check its SHA-256 digest against the accompanying file.
3. Extract into GLPI’s `plugins/` directory. Check for `plugins/opscameraview/setup.php` with a single enclosing folder.
4. Install and activate the plugin in GLPI. The current interface is in Turkish.

## Operational notes

The gateway must enforce its own access policy. GLPI permissions only control the plugin. Keep the generated MediaMTX configuration and credentials on the media server. Configuration and channel mappings survive uninstall.

## Upgrade and rollback

Disable the plugin and keep a copy of its directory. Extract a clean package under the same key. Run the GLPI update action when prompted and reactivate. To roll back, restore the matching database snapshot and files together.

A previous installation under a different plugin key requires a separate migration. Check table names and configuration on a copy before removing the original plugin. The `archive/` tags are historical comparisons.

## Verification

Installation and activation were checked in an isolated GLPI environment with empty inventory. Check any device, directory, session or mail integration in a controlled deployment. To run the focused checks and build the installable ZIP from this checkout, use the following commands.

```sh
php tests/run.php
python3 scripts/build.py
```

[Change history](CHANGELOG.md) · [Security](SECURITY.md) · [Contributing](https://github.com/bcetinkayadev/glpi-camera-view/blob/main/CONTRIBUTING.md) · [GPL-3.0-or-later](LICENSE)
