# Palworld Map

Palworld Map is an independent plugin for Pelican Panel. It shows connected Palworld players on a live Palpagos Islands map and opens player details from the official Palworld REST API. When PalDefender REST API is configured, the same panel can also show inventory, equipment and Pals with visual cards.

The plugin works only inside Pelican Panel. It is not a standalone web application and does not install in Pterodactyl, AMP, TCAdmin, LinuxGSM or another control panel.

## What is required

There are two levels of operation. The basic map needs only the official Palworld REST API. The PalDefender integration is optional and adds inventory, equipment and Pal data.

### Requirements for the basic map

The following items are required:

- Pelican Panel with the server panel and plugin importer enabled.
- A Palworld server created in Pelican.
- A Palworld egg that exposes the official REST API settings.
- The official Palworld REST API enabled in the Palworld server.
- A REST API port and administrator password configured in the Palworld server.
- Pelican server variables named exactly `REST_API_PORT` and `ADMIN_PASSWORD`; `REST_API_HOST` is optional.
- Network access from the Pelican container or host to the Palworld REST API address and port.
- A valid Pelican allocation IP or alias. If the allocation IP is `0.0.0.0`, configure the real server address as the allocation alias.

The REST API password is read by the Pelican backend. It is never sent to the browser. The browser receives only the player fields needed by the map.

The plugin does not require Player Counter, RCON, Discord, a database or PalDefender for the basic map. It uses the PHP and Laravel HTTP client support already provided by a normal Pelican installation.

### Additional requirements for PalDefender

PalDefender is needed only for the extra cards. The PalDefender plugin must be installed on the same Palworld server whose players are being viewed. Its REST API must be enabled and reachable from Pelican through a private network address.

You also need a PalDefender read-only token with these permissions:

- `REST.Players.Read`
- `REST.Player.Read`
- `REST.Items.Read`
- `REST.Pals.Read`

The token is stored only as a Pelican server variable. It must not be placed in the plugin source, the browser, GitHub or a public README.

## Install through Pelican

The easiest installation uses the latest release package:

```text
https://github.com/Alc2409/palworld-map/releases/download/v1.3.2/palworld-map-latest.zip
```

In Pelican:

1. Open the administrator area.
2. Open the plugin management or plugin importer page.
3. Paste the URL above.
4. Import the package.
5. Click **Install** or enable the plugin.
6. Open a Palworld server and look for **Palworld Map** in the server navigation.

The URL points to the `v1.3.2` package. A GitHub login is not required to download the package.

## Configure the official Palworld REST API

The plugin cannot discover or enable the Palworld REST API by itself. The API must be enabled in the Palworld server before the plugin can read players.

### Step 1: enable the API in the Palworld server

Open the configuration provided by the Palworld egg or by the server installation. Enable the official REST API and define an administrator password. The setting names can vary between Palworld server builds, but the resulting API must expose the official players endpoint.

The endpoint has this form:

`http://SERVER_ADDRESS:REST_API_PORT/v1/api/players`

The endpoint requires the Palworld REST API administrator credentials. Do not paste the password into the browser or into the plugin files.

### Step 2: create the Pelican variables

In the Pelican server configuration, create or edit these variables. The environment variable names must match exactly:

| Variable | Value | Example |
| --- | --- | --- |
| `REST_API_PORT` | The port configured for the official REST API | `8212` |
| `REST_API_HOST` | Optional hostname or IP reachable from Pelican; when set, overrides the allocation alias/IP | Private IP or Docker DNS name |
| `ADMIN_PASSWORD` | The same administrator password configured in Palworld | Your private password |

Use the server allocation port only if that is also the REST API port. If the REST API uses another port, `REST_API_PORT` must contain the REST API port instead.

### Step 3: configure the address

If `REST_API_HOST` is set for the Pelican server, the plugin uses that host. Otherwise, it uses the allocation alias when configured, then the allocation IP. If the allocation IP is `0.0.0.0`, set a real reachable address as `REST_API_HOST` or the allocation alias.

The Pelican container must be able to connect to the address and port. A public browser connection is not required. A private Docker network, private LAN address or internal DNS name is preferred.

### Step 4: restart and test

Restart the Palworld server after changing its API settings or password. Then open **Palworld Map** in Pelican. The map and the FPS indicator refresh every 5 seconds. If no players are connected, the map shows an empty result even when the API is working.

## Configure PalDefender step by step

PalDefender is optional. Without it, the plugin continues to show the official Palworld REST API data. PalDefender adds the visual inventory and Pal cards.

### Step 1: install PalDefender

Install PalDefender on the same Palworld server whose players will be displayed. Follow the PalDefender installation instructions for the server platform. The plugin does not install PalDefender, modify its files or manage its tokens.

PalDefender must be active inside the Palworld server environment. Installing it on another machine does not work unless that machine can access the PalDefender REST API and the Pelican server can reach it too.

### Step 2: enable the PalDefender REST API

Open PalDefender's REST API configuration file. In a standard Windows-style PalDefender installation, it is located under:

`Win64/PalDefender/RESTAPI/RESTConfig.json`

Set the REST API to enabled and keep the configured port. The usual private port is `17993`:

```json
{
  "Enabled": true,
  "Port": 17993
}
```

Keep the other existing settings from the file. Do not replace the entire file if your PalDefender version contains additional options.

Restart the Palworld server after changing `RESTConfig.json`. The REST API routes use the `/v1/pdapi/` prefix.

### Step 3: create a read-only token

PalDefender stores REST API tokens in its `RESTAPI/Tokens/` directory. Create a token through the PalDefender token or REST API management method documented by the installed version. Give the token only these permissions:

| Permission | Used for |
| --- | --- |
| `REST.Players.Read` | Finding the PalDefender player record |
| `REST.Player.Read` | Reading player details |
| `REST.Items.Read` | Reading inventory, weapons, armor and food |
| `REST.Pals.Read` | Reading Team, Palbox and base Pals |

Do not give the plugin write, command, administration or destructive permissions. Copy the generated token once and store it in a password manager or directly in the Pelican variable described below.

### Step 4: configure the Pelican variables

Open the variables of the same Pelican Palworld server and create these two variables exactly as written:

| Variable | Value | Example |
| --- | --- | --- |
| `PALDEFENDER_REST_URL` | The private URL reachable from Pelican | `http://paldefender:17993` |
| `PALDEFENDER_REST_TOKEN` | The read-only PalDefender token | Your private token |

Use `http://127.0.0.1:17993` only when Pelican and PalDefender run in the same network namespace. If Palworld runs in a Docker container, `127.0.0.1` normally points to the wrong container. In that case use the PalDefender container name, private container IP or private LAN address.

The PalDefender port does not need to be published on the public router. The only requirement is that the Pelican backend can reach it. This is safer than exposing port `17993` to the internet.

### Step 5: restart and test PalDefender

Restart the Palworld server after enabling the REST API or changing the token. Confirm that the PalDefender REST API responds inside the private network. The relevant routes are:

```text
GET /v1/pdapi/players
GET /v1/pdapi/player/PLAYER_ID
GET /v1/pdapi/items/PLAYER_ID
GET /v1/pdapi/pals/PLAYER_ID
```

Open **Palworld Map** in Pelican and click a connected player. The plugin first resolves the player and then requests player, items and Pals in parallel. The result is cached for 10 seconds. The browser receives sanitized data; IP fields and tokens are removed before the response reaches the page.

If the map works but PalDefender says it is unavailable, the official REST API is working and only the PalDefender URL, token, permissions or network path needs checking.

## Using the map

Click a player marker or a player card below the map to select that player. The selected marker changes color, becomes slightly larger and moves above overlapping names. Click the same player again to deselect it and close the details panel.

Use the map controls or the mouse wheel to zoom. Drag the map to move it. On mobile, swipe the map to move it and swipe the item or Pal rows horizontally to see the remaining cards.

The FPS badge beside **Player Map** comes from the official `/v1/api/metrics` endpoint and displays the `serverfps` value. It is not an estimate made by the plugin. If the metrics endpoint is unavailable, the badge displays `—` while the player map continues working.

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

Check the problem in this order:

1. Confirm that PalDefender is installed on the same Palworld server or on a reachable private host.
2. Confirm that `Enabled` is `true` in `RESTConfig.json`.
3. Confirm that PalDefender was restarted after editing the configuration.
4. Confirm that `PALDEFENDER_REST_URL` and `PALDEFENDER_REST_TOKEN` were added to the same Pelican server.
5. Confirm that the URL includes the correct port and does not contain a duplicated `/v1/pdapi` path.
6. Confirm that the token has all four read permissions and has not expired or been revoked.
7. Confirm that Pelican can reach the private address and port. A port published to the public internet is not required.
8. Click a player who is currently online. The plugin cannot show live inventory for a player that PalDefender cannot identify.

The standard PalDefender API address is `http://127.0.0.1:17993` from the PalDefender host. That address is not automatically correct for Pelican when Pelican and Palworld run in different containers. Use the container name, private container IP or private LAN address that Pelican can resolve.

If only some cards are empty, the PalDefender response may contain an ID that is not present in the current public icon catalog. The plugin still shows the ID and count and uses a fallback visual marker.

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
- [Direct import URL](https://github.com/Alc2409/palworld-map/releases/download/v1.3.2/palworld-map-latest.zip)
- [Automatic update manifest](https://raw.githubusercontent.com/Alc2409/palworld-map/master/update.json)
- [Palworld REST API documentation](https://docs.palworldgame.com/api/rest-api/players/)
- [Pelican Panel](https://pelican.dev/)
- [PalDB icon metadata](https://paldb.cc/id/Items_Table)

## License

The plugin source code is released under the MIT License. Palworld names, artwork and game assets belong to their respective owners. The map image and icon metadata are included or referenced for use by this plugin; review the rights of third-party assets before redistributing the package outside GitHub.
