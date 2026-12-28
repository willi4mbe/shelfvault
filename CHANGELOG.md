# What's new

## 0.1.0-beta.10

### New

- **Light, dark or automatic theme**: use the sun and moon button in the menu. Automatic follows your phone or computer, and is the default.

### Security

- Two bundled components (`league/commonmark` and `nesbot/carbon`) are updated to versions that fix recently published advisories.

### Under the hood

- There are no database changes.

## 0.1.0-beta.9

### New

- **Shelf view redesigned**: the furniture is gone. One cover faces you, the others stand at its sides, and you slide through them.
- The shelf view can be turned off in `Settings` > `Features`.
- Cover size now lives in a small button next to the sort menu.

### Fixed

- The search bar and buttons no longer move when you switch between covers and shelf.
- Board game boxes are shown whole instead of being cropped to a film cover, and the board game page uses square frames.
- **Updating from the settings works again.** The beta.8 updater stopped halfway and put the old files back.

### Under the hood

- The ZIP now holds a single `ShelfVault` folder. When installing by hand, use what is inside it.
- Every release is now tested with a real update before it is published.
- Updated PHP and interface components. The Docker image is now built with Node 26.
- There are no database changes.

## 0.1.0-beta.8

### New

- **Shelf view**: see your cases side by side, slide along the plank and take one out.
- **Phone and tablet display** rebuilt around the covers, with a tab bar and an installable app.
- **Wishlist**, private by default, with one tap to move an item into the collection.
- **CSV import and export**, and **backups you can restore** from the settings.
- **Barcode scanning** rebuilt: faster reading, light button, clear messages, and an instant answer when you already own the item. EAN-Search is available as an optional paid lookup.
- Saved API keys are masked, with an eye button that asks for your password.
- Visitors can switch between English and French. You can change your password and stay signed in.
- Ready-to-use Docker image that keeps its configuration and updates its database by itself.

### Fixed

- Safer updates, cover downloads, setup page and private pages.
- Pages no longer depend on the PHP `intl` extension.
- Clear error pages in both languages.

### Before you update

- From beta.7 or older on web hosting, [update by hand](docs/INSTALL.md#update) this once: the old updater could delete files that are not part of ShelfVault.
- Docker: the setup is new. Make a backup, then follow the [guide](docs/INSTALL.md#docker-or-nas).
- There are no database changes.

## 0.1.0-beta.7

- Visitors no longer see borrowers, notes or locations by default.
- Failed sign-ins are limited.
- MySQL backups include the table structure.
- First version of camera scanning, with UPCitemdb.
- Updated Laravel and other dependencies to fix known vulnerabilities.

## 0.1.0-beta.6

- Dark interface across the library, admin area and setup.
- Board game details from BoardGameGeek.
- Public or private library.

## 0.1.0-beta.5

- Test of the update package.

## 0.1.0-beta.4

- First version for web hosting, with its setup page in English and French.
