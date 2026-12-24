# Palworld Map

A standalone Pelican plugin that displays connected Palworld players on a live Palpagos Islands map using the Palworld REST API.

## Requirements

- Pelican with the `server` panel and plugin discovery enabled.
- A Palworld server egg. The navigation item is hidden automatically for Conan Exiles and other games.
- Palworld REST API enabled in the server egg.
- The server variables `REST_API_PORT` and `ADMIN_PASSWORD` configured in the Palworld server.
- The Pelican server allocation must have a reachable IP or alias. If the allocation IP is `0.0.0.0`, configure the public address as the allocation alias.
- PHP/Laravel HTTP client support, already included in a normal Pelican installation.

The plugin does not require PalDefender, RCON, Discord, or an external database. 
## Features

- Separate **Palworld Map** navigation page in the server panel.
- REST API polling every 10 seconds from the Pelican backend.
- Player name, level, ping, and X/Y coordinates.
- Real Palpagos Islands map background.
- Zoom up to 1200%, mouse-wheel zoom, drag navigation, and reset control.
- Player markers become smaller relative to the map while zooming.
- Clicking a marker or a player card highlights it, changes its color, slightly enlarges it, and moves it above overlapping names.
- Player cards below the map make players at the same location easy to identify.
- The REST API password is never sent to the browser.

## Direct import in Pelican

Use the Pelican panel plugin importer and paste this direct package URL:

`https://github.com/Alc2409/palworld-map/releases/latest/download/palworld-map-latest.zip`

After importing, click **Install** in the plugin list. The import URL points to a complete plugin package and does not require a GitHub login.

## Manual installation

1. Download the latest ZIP from the direct link below.
2. Extract the archive and copy the plugin folder to:

   `/var/www/pelican/plugins/palworld-live-map`

3. Copy the public assets into Pelican's public directory:

   ```bash
   mkdir -p /var/www/pelican/public/plugins/palworld-live-map
   cp /var/www/pelican/plugins/palworld-live-map/public/map.js /var/www/pelican/public/plugins/palworld-live-map/map.js
   cp /var/www/pelican/plugins/palworld-live-map/public/palpagos-map.jpg /var/www/pelican/public/plugins/palworld-live-map/palpagos-map.jpg
   ```

4. Clear the Pelican caches:

   ```bash
   cd /var/www/pelican
   php artisan optimize:clear
   ```

5. Open a Palworld server in the Pelican panel and select **Palworld Map**.

The plugin is discovered automatically from `plugin.json`; no host or container reboot is required.

## Palworld variables

The Palworld server must expose these variables in its egg configuration:

| Variable | Purpose |
| --- | --- |
| `REST_API_PORT` | Port used by `/v1/api/players` |
| `ADMIN_PASSWORD` | Basic Auth password for the Palworld REST API |

The plugin uses the allocation alias when configured, which is useful when Wings stores the allocation IP as `0.0.0.0`.

## Updating

The plugin has no database migrations. The manifest includes an `update_url`, so Pelican can check for new versions and show the **Update** button in the plugin list. To update it manually:

1. Back up the current `palworld-live-map` directory.
2. Download the newest release ZIP.
3. Replace the plugin directory.
4. Copy `public/map.js` and `public/palpagos-map.jpg` again.
5. Run `php artisan optimize:clear`.
6. Refresh the browser with `Ctrl+F5` or reopen the page on mobile.

Updating the plugin does not restart Palworld containers, Wings, the Pelican container, or the Proxmox host.

## Download

- Direct import/download package: [Latest Palworld Map release](https://github.com/Alc2409/palworld-map/releases/latest/download/palworld-map-latest.zip)
- Releases: [GitHub Releases](https://github.com/Alc2409/palworld-map/releases)
- Automatic update manifest: [update.json](https://raw.githubusercontent.com/Alc2409/palworld-map/master/update.json)

## API and future extensions

The first version uses the official Palworld REST API player endpoint. PalDefender data, guilds, bases, and richer map layers can be added later as optional integrations.

- [Palworld REST API documentation](https://docs.palworldgame.com/api/rest-api/players/)
- [Pelican](https://pelican.dev/)

## License

The plugin source code is released under the MIT License. Palworld names, artwork, and game assets belong to their respective owners. Review the rights for the bundled map image before redistributing it outside your own installation.
