# Contributing

Thank you for helping! English and French are both welcome.

- **A bug or an idea**: [open an issue](https://github.com/willi4mbe/shelfvault/issues/new/choose).
- **A security problem**: report it [privately](SECURITY.md).
- **Code**: for anything larger than a small fix, open an issue first so we can agree on the approach.

## Run it locally

You need PHP 8.3+, Composer, Node.js 22+ and MySQL or MariaDB.

```bash
composer install && npm ci && npm run build
php artisan serve
```

Then open `http://localhost:8000` and follow the setup. Run `npm run dev` in a second terminal while working on the interface.

## Before a pull request

```bash
composer test
node --test tests/JavaScript/*.mjs
npm run build
```

- Branch from `develop` and keep one subject per pull request.
- Every visible text goes in both `lang/en` and `lang/fr`.
- Check the interface at phone width first.
- The app must keep working without any outside service.
- Never commit `.env`, keys, backups or real covers.

[AGENTS.md](AGENTS.md) lists the project's full rules.

## Where things are

| Path | Contents |
|---|---|
| `app/Services/Metadata` | TMDB, IGDB, BoardGameGeek, barcodes, covers |
| `app/Services/Library` | Settings and CSV |
| `app/Services/Backups`, `Updates` | Backups, restoring, updates |
| `public/install.php` | Setup page, which works before Laravel can start |
| `resources/js` | Scanner, shelf view, item form |

## Publish a version

For maintainers: update `VERSION` and `CHANGELOG.md` on `develop`, merge into `main`, then push a matching tag such as `v0.1.0-beta.8`. GitHub Actions runs the tests, then publishes the ZIP and the Docker image.
