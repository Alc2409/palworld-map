# Palworld Map

A standalone Pelican plugin that displays connected Palworld players on a live Palpagos Islands map using the Palworld REST API. It is designed exclusively for Pelican Panel and does not work as a standalone plugin in other control panels.

## Requirements

- Pelican with the `server` panel and plugin discovery enabled.
- A Palworld server egg. The navigation item is hidden automatically for Conan Exiles and other games.
- Palworld REST API enabled in the server egg.
- The server variables `REST_API_PORT` and `ADMIN_PASSWORD` configured in the Palworld server.
- The Pelican server allocation must have a reachable IP or alias. If the allocation IP is `0.0.0.0`, configure the public address as the allocation alias.
- PHP/Laravel HTTP client support, already included in a normal Pelican installation.

The plugin does not require PalDefender, RCON, Discord, or an external database. 
## Pelican-only compatibility

This plugin works exclusively inside Pelican Panel. It requires the Pelican plugin system, Filament server panel, and Pelican server allocations. It cannot be installed directly into Pterodactyl, AMP, TCAdmin, LinuxGSM, or another control panel.

## Operating system compatibility

The plugin is independent of the operating system used by the Palworld server. It works with Palworld servers running on Linux, Proton, or Windows, as long as the Palworld REST API is reachable from Pelican. The plugin communicates through `/v1/api/players` and does not read game files or depend on the Palworld process type.

The required conditions are:

- `REST_API_PORT` and `ADMIN_PASSWORD` configured in the server variables;
- Palworld REST API enabled;
- REST API port reachable from Pelican;
- a valid allocation IP or alias;
- `location_x` and `location_y` returned by the players endpoint.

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
