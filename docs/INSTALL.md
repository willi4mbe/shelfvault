# Installation guide

[🇫🇷 Version française](INSTALL.fr.md)

[Docker or NAS](#docker-or-nas) · [Web hosting](#web-hosting) · [HTTPS](#https-and-the-camera) · [First steps](#first-steps) · [Update](#update) · [Backups](#backups) · [Problems](#common-problems)

## Docker or NAS

You need Docker with Compose. On a NAS, it is often called Container Manager or Container Station.

1. Put [`docker-compose.yml`](../docker-compose.yml) in an empty folder.
2. Next to it, create a `.env` file. Only the first line is required:

   ```ini
   DB_PASSWORD=change-me-to-something-long
   SHELFVAULT_PORT=8080
   ```

3. Run `docker compose up -d`.
4. Open `http://your-server:8080`. At the database step, everything is filled in: leave the password empty.

Two volumes hold everything: `storage` (configuration, covers, backups) and `database`. **`docker compose down -v` deletes both.**

## Web hosting

You need:

- PHP 8.3 or newer, with the `curl`, `dom`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, `xml` and `zip` extensions. The setup checks them for you.
- An empty MySQL or MariaDB database, with its user and password.

Steps:

1. Download `ShelfVault-….zip` from the [releases page](https://github.com/willi4mbe/shelfvault/releases). Do not use “Source code”: it is not ready to install.
2. Extract it in your home folder. It creates a `ShelfVault` folder.
3. Point your domain or subdomain at `~/ShelfVault/public`.
4. Turn on HTTPS for that domain. In cPanel, use Let's Encrypt or AutoSSL.
5. Open `https://your-domain/install.php` and follow the steps.

If your host forces you to use `public_html`, move everything inside the `ShelfVault` folder there, hidden files included. The `.htaccess` file then blocks the private folders. This needs Apache or LiteSpeed; with Nginx, always point the site at `public`.

The setup page locks itself when it is done.

## HTTPS and the camera

Browsers only open the camera on HTTPS pages, and HTTPS also protects your password.

With Docker, put a reverse proxy such as Caddy, Traefik, Nginx Proxy Manager or your NAS's own in front of ShelfVault. Then tell ShelfVault to trust it, so that it creates `https://` links:

- Docker: add `TRUSTED_PROXIES=*` to the `.env` file next to `docker-compose.yml`, then run `docker compose up -d`.
- Web hosting: set `TRUSTED_PROXIES` in ShelfVault's own `.env`, only if your host uses a proxy.

Use `*` only when nobody can reach ShelfVault without going through the proxy. Otherwise, write the proxy's address.

## First steps

- **On your phone**: open your address, then choose “Add to Home Screen” in the browser menu.
- **Who can see it**: in `Settings`, the library is public (anyone with the address) or private (only you). Borrowers, notes, locations and the wishlist stay hidden from visitors unless you share them.
- **Automatic details**: add your TMDB, IGDB or BoardGameGeek keys in `Settings`.
- **Barcodes**: scanning works at once for what you already own. To find new titles online, turn on UPCitemdb (free) or EAN-Search (paid) in `Settings`. The scanned codes are then sent to that service.
- **Many items at once**: in `Settings`, export the CSV file to see the columns, fill it in with a spreadsheet, then import it. Keep the barcode column as text.

## Update

Read [what changed](../CHANGELOG.md) first.

**Docker**: database changes are applied when the container starts.

```bash
docker compose pull && docker compose up -d
```

**Web hosting, from beta.8 on**: open `Settings` > `Updates`, check, then install. ShelfVault makes a backup, checks the download, and puts the old files back if something fails.

**Web hosting, from beta.7 or older**: update by hand this once. The old updater could delete files that are not part of ShelfVault.

1. Export the database with phpMyAdmin and copy the whole folder.
2. Extract the new ZIP elsewhere, then copy everything inside its `ShelfVault` folder over the existing files, hidden files included. It contains neither your `.env` nor your covers.
3. Delete the `.php` files in `bootstrap/cache` and `storage/framework/views`.
4. Check that the site still uses PHP 8.3 or newer: replacing `.htaccess` can reset it.

Updates replace the `.htaccess` files. To keep your own rules, put them between these two lines:

```apache
# BEGIN Custom
# END Custom
```

## Backups

In `Settings`, `Back up now` creates a ZIP with your collection, loans, settings and covers. **Download it and keep a copy elsewhere.** It also contains your configuration and its keys, so never share it.

To restore, choose a backup in the list or send a file. ShelfVault first saves the current state. Your account and password do not change. When you move to another server, saved API keys must be typed again unless both use the same `APP_KEY`.

If the file is too big for your host, copy it with FTP into `storage/app/shelfvault/backups`: it will appear in the list.

### Backups made before beta.8

They cannot be restored from the settings.

1. Extract the ZIP on your computer.
2. In phpMyAdmin, open the ShelfVault database and import `database/database.sql`. **This replaces the current content.**
3. Copy `storage/app/public` from the ZIP over the same folder on the server.

Backups made by beta.6 or older do not contain the table structure. Install beta.6 first, empty its tables, then import.

## Common problems

| Problem | Try this |
|---|---|
| The camera does not open | Use an `https://` address, and allow the camera in the browser settings. |
| The barcode is not found | No service knows every edition. Search by title instead. |
| Links start with `http://` behind a proxy | Set `TRUSTED_PROXIES`, see [HTTPS](#https-and-the-camera). |
| Forgotten password | Run `php artisan shelfvault:reset-password`. With Docker: `docker compose exec -u www-data app php artisan shelfvault:reset-password`. |
| The setup says ShelfVault is already configured | This protects your data. To really start again, create an empty `storage/app/shelfvault/allow-install` file. |
| “Something went wrong” | Look at the end of the newest file in `storage/logs`. |

Still stuck? [Open an issue](https://github.com/willi4mbe/shelfvault/issues/new/choose), without passwords or keys.
