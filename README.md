# Palworld Map

Palworld Map is an independent plugin for Pelican Panel. It shows connected Palworld players on a live Palpagos Islands map and opens player details from the official Palworld REST API. When PalDefender REST API is configured, the same panel can also show inventory, equipment and Pals with visual cards.

The plugin works only inside Pelican Panel. It is not a standalone web application and does not install in Pterodactyl, AMP, TCAdmin, LinuxGSM or another control panel.

## What is required

The following items are required for the map:

- Pelican Panel with the server panel and plugin importer enabled.
- A Palworld server created in Pelican.
- The official Palworld REST API enabled in the Palworld server.
- `REST_API_PORT` and `ADMIN_PASSWORD` configured as server variables in Pelican.
- The REST API address reachable from the Pelican container or host.
- A valid server allocation IP or alias. If the allocation IP is `0.0.0.0`, configure the real address as the allocation alias.

The plugin does not require Player Counter, RCON, Discord, a database, or PalDefender for the basic map. The normal PHP and Laravel HTTP client support included with Pelican is enough.

## Install through Pelican

The easiest installation uses the latest release package:

```text
https://github.com/Alc2409/palworld-map/releases/latest/download/palworld-map-latest.zip
```

In Pelican:

1. Open the administrator area.
2. Open the plugin management or plugin importer page.
3. Paste the URL above.
4. Import the package.
5. Click **Install** or enable the plugin.
6. Open a Palworld server and look for **Palworld Map** in the server navigation.

The URL always points to the latest GitHub release. A GitHub login is not required to download the package.

## Configure the Palworld REST API

The exact location of the REST API settings depends on the Palworld server build or egg. Enable the official REST API and set an administrative password in the Palworld server configuration.

In Pelican, confirm that the server has these variables:

| Variable | Value |
| --- | --- |
| `REST_API_PORT` | The port configured for the Palworld REST API |
| `ADMIN_PASSWORD` | The password configured for the Palworld REST API |

The API must be reachable from Pelican. Do not expose the API port directly to the public internet when a private Docker or server network can be used instead.

After changing the Palworld REST API settings, restart that Palworld server. Then open **Palworld Map** in Pelican. The page refreshes player data every 10 seconds.

## Optional PalDefender integration

PalDefender is optional. Without it, the plugin continues to show the official REST API data.

To show inventory, weapons, armor, food and Pals:

1. Install PalDefender on the Palworld server.
2. Enable the PalDefender REST API.
3. Keep the PalDefender REST API on a private network whenever possible.
4. Create a read-only token with these permissions:
   - `REST.Players.Read`
   - `REST.Player.Read`
   - `REST.Items.Read`
   - `REST.Pals.Read`
5. Add these two variables to the same Pelican server:

| Variable | Example value | Purpose |
| --- | --- | --- |
| `PALDEFENDER_REST_URL` | `http://paldefender:17993` | Private PalDefender REST API address |
| `PALDEFENDER_REST_TOKEN` | The read-only token | Authentication token |

Use the real private address and token for the server. Do not commit the token to GitHub, put it in the plugin files, or add it to a public README.

Restart the Palworld server after enabling PalDefender. Click a player in the map and wait for the PalDefender section to load. The plugin requests player, inventory and Pal data on demand and keeps the response in a short cache to avoid unnecessary calls.

## Using the map

Click a player marker or a player card below the map to select that player. The selected marker changes color, becomes slightly larger and moves above overlapping names. Click the same player again to deselect it and close the details panel.

Use the map controls or the mouse wheel to zoom. Drag the map to move it. On mobile, swipe the map to move it and swipe the item or Pal rows horizontally to see the remaining cards.

The details panel uses a local ID-to-icon catalog generated from public PalDB metadata. Images are loaded from the PalDB CDN. If a new game item is not in that catalog, the plugin keeps the item text and displays a small fallback marker.

## Operating system support

The plugin does not read game files and does not depend on the Palworld process type. It works with Palworld servers running on Linux, Proton or Windows when the REST API is reachable from Pelican.

The panel itself is provided by Pelican and requires a working Filament server panel. The plugin is independent of Player Counter and other Pelican plugins.

## Troubleshooting

### The Palworld Map menu does not appear

Confirm that the plugin is enabled, that the server panel is active, and that the server uses a Palworld egg. The page hides itself for unsupported games.

### No players appear

Check `REST_API_PORT`, `ADMIN_PASSWORD`, the allocation IP or alias, and network reachability from Pelican. Restart the Palworld server after changing the REST API configuration.

### The page shows REST API data but not PalDefender data

Confirm that `PALDEFENDER_REST_URL` and `PALDEFENDER_REST_TOKEN` were added to the same Pelican server. Check that the token has the four read permissions listed above. The PalDefender port must be reachable from the Pelican network, but it does not need to be published to the public internet.

### Images or the old layout remain after an update

Refresh the page with `Ctrl+F5`. On mobile, close and reopen the browser tab. Browser cache-busting is included in the plugin, but an old service worker or proxy cache can still keep an earlier JavaScript file temporarily.

### The map loads but coordinates look wrong

The plugin uses the `location_x` and `location_y` values returned by the official REST API. Confirm that the server is returning current player locations and that its Palworld build is compatible with the official endpoint.

## Updates

The plugin has no database migrations. Its update manifest is available at:

```text
https://raw.githubusercontent.com/Alc2409/palworld-map/master/update.json
```

Pelican can use the manifest to check for a new version. If updating manually:

1. Back up the current `palworld-live-map` plugin directory.
2. Import the latest release ZIP.
3. Enable the new version.
4. Run `php artisan optimize:clear` if the Pelican installation keeps an old view.
5. Refresh the browser with `Ctrl+F5`.

Updating the plugin does not restart Palworld servers, Wings, Pelican or Proxmox.

## Project files

The release package contains the plugin manifest, PHP page, Blade view, JavaScript renderer, Palpagos map image and the local PalDB icon catalog. No server IP, PalDefender URL, password or token is included.

## Links

- [Latest release package](https://github.com/Alc2409/palworld-map/releases/latest)
- [Direct import URL](https://github.com/Alc2409/palworld-map/releases/latest/download/palworld-map-latest.zip)
- [Automatic update manifest](https://raw.githubusercontent.com/Alc2409/palworld-map/master/update.json)
- [Palworld REST API documentation](https://docs.palworldgame.com/api/rest-api/players/)
- [Pelican Panel](https://pelican.dev/)
- [PalDB icon metadata](https://paldb.cc/id/Items_Table)

## License

The plugin source code is released under the MIT License. Palworld names, artwork and game assets belong to their respective owners. The map image and icon metadata are included or referenced for use by this plugin; review the rights of third-party assets before redistributing the package outside GitHub.
