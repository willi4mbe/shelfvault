<p align="center"><img src="docs/images/hero.jpg" alt="ShelfVault on a computer and on two phones: covers and shelf view"></p>

<h1 align="center">ShelfVault</h1>

<p align="center">
  <b>The home for your physical films, series, video games and board games.</b><br>
  Free, self-hosted, made for your phone. In English and French.
</p>

<p align="center">
  <a href="https://github.com/willi4mbe/shelfvault/actions/workflows/tests.yml"><img src="https://github.com/willi4mbe/shelfvault/actions/workflows/tests.yml/badge.svg?branch=develop" alt="Tests"></a>
  <a href="https://github.com/willi4mbe/shelfvault/releases"><img src="https://img.shields.io/github/v/release/willi4mbe/shelfvault?include_prereleases&color=f97316&label=release" alt="Latest release"></a>
  <img src="https://img.shields.io/badge/PHP-8.3%2B-777bb4" alt="PHP 8.3 or newer">
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-AGPL--3.0-0ea5e9" alt="AGPL-3.0 license"></a>
</p>

<p align="center">
  <a href="#install">Install</a> ·
  <a href="docs/INSTALL.md">Full guide</a> ·
  <a href="CHANGELOG.md">What's new</a> ·
  <a href="README.fr.md">🇫🇷 Lire en français</a>
</p>

---

Do I already own this film? Who borrowed that game? ShelfVault answers from your pocket, in the shop or on the sofa. Your data stays on your own server, and no outside service is required.

> **Beta.** ShelfVault is used daily, but keep your own backups until the first stable release.

## Take a look

<table>
  <tr>
    <td width="25%"><img src="docs/images/phone-covers.jpg" alt="Grid of film covers on a phone"></td>
    <td width="25%"><img src="docs/images/phone-shelf.jpg" alt="Shelf view: one cover in front, the others at its sides"></td>
    <td width="25%"><img src="docs/images/phone-item.jpg" alt="Film page with a large cover"></td>
    <td width="25%"><img src="docs/images/phone-scan.jpg" alt="Add an item by scanning its barcode"></td>
  </tr>
  <tr align="center">
    <td>Covers first</td>
    <td>Slide through your shelf</td>
    <td>Every detail</td>
    <td>Scan to add</td>
  </tr>
</table>

![Shelf view on a computer](docs/images/desktop-shelf.jpg)

<details>
<summary><b>More screenshots</b>: tablet, wishlist, settings</summary>

![Covers on a tablet](docs/images/tablet-covers.jpg)
![Wishlist](docs/images/desktop-wishlist.jpg)
![Settings](docs/images/desktop-settings.jpg)

</details>

<sub>The titles and covers shown here are invented for the demo.</sub>

## What it does

| | |
|---|---|
| 🎬 **Four collections** | Films, TV series, video games and board games, with format, condition, location and notes. |
| 📚 **Shelf view** | Slide through your covers one by one, with a finger, a mouse or the arrow keys. You can turn it off. |
| 📷 **Barcode scanning** | Point your phone at the case. ShelfVault tells you at once if you already own it. |
| 🪄 **Automatic details** | Covers and descriptions from TMDB, IGDB and BoardGameGeek, if you want them. |
| 🤝 **Loans** | Who has what, since when, and when it should come back. |
| 💛 **Wishlist** | Keep what you are looking for apart, then move it to the collection in one tap. |
| 👀 **Sharing** | Let friends browse, or keep everything private. Borrowers, notes and locations stay hidden from visitors by default. |
| 🌗 **Light or dark** | Pick a theme from the menu, or let it follow your device. |
| 📱 **Feels like an app** | Add it to your home screen on iPhone, iPad or Android. |
| 💾 **Your data is yours** | CSV import and export, plus backups you can restore from the settings. |

## Install

### Docker or NAS

Download [`docker-compose.yml`](docker-compose.yml) into an empty folder. Next to it, create a file named `.env` with a long random password:

```ini
DB_PASSWORD=change-me-to-something-long
```

Then start it:

```bash
docker compose up -d
```

Open `http://your-server:8080` and follow the setup.

### Web hosting (cPanel and similar)

You need PHP 8.3 or newer and an empty MySQL or MariaDB database.

1. Download the ZIP from the [latest release](https://github.com/willi4mbe/shelfvault/releases).
2. Extract it on your hosting and point your domain at `ShelfVault/public`.
3. Open `https://your-domain/install.php` and follow the setup.

The [installation guide](docs/INSTALL.md) covers HTTPS, updates, backups and common problems.

> [!IMPORTANT]
> Phones only allow the camera on **HTTPS** sites. Without it, you can still type barcodes by hand.

## Optional services

ShelfVault works fully on its own. Turn on only what you need in **Settings**. Saved keys are encrypted.

| Service | Finds | Cost |
|---|---|---|
| [TMDB](https://www.themoviedb.org/settings/api) | Films and series | Free key |
| [IGDB](https://api-docs.igdb.com/#getting-started) | Video games | Free key |
| [BoardGameGeek](https://boardgamegeek.com/using_the_xml_api) | Board games | Free token |
| [UPCitemdb](https://www.upcitemdb.com) | Titles from barcodes | Free, limited per day |
| [EAN-Search](https://www.ean-search.org) | Titles from barcodes, more European editions | Paid, your own key |
| Google Translate | Translated descriptions | Your own key |

## Contributing

Ideas, bug reports and translations are welcome, in English or French. Start with [CONTRIBUTING.md](CONTRIBUTING.md). Please report security problems [privately](SECURITY.md).

ShelfVault is built with [Laravel](https://laravel.com), [Alpine.js](https://alpinejs.dev), [Tailwind CSS](https://tailwindcss.com) and [ZXing-C++](https://github.com/zxing-cpp/zxing-cpp).

## License

[GNU AGPL-3.0](LICENSE). You may use, change and share ShelfVault. If you distribute it, or offer a modified version online, you must share your source code too.

This product uses the TMDB API but is not endorsed or certified by TMDB. Board game data is powered by BoardGameGeek.
