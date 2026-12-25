<p align="center"><img src="docs/images/hero.jpg" alt="ShelfVault sur un ordinateur et deux téléphones : jaquettes et vue étagère"></p>

<h1 align="center">ShelfVault</h1>

<p align="center">
  <b>La maison de vos films, séries, jeux vidéo et jeux de société.</b><br>
  Gratuit, hébergé chez vous, pensé pour le téléphone. En français et en anglais.
</p>

<p align="center">
  <a href="#installer">Installer</a> ·
  <a href="docs/INSTALL.fr.md">Guide complet</a> ·
  <a href="CHANGELOG.md">Nouveautés (en anglais)</a> ·
  <a href="README.md">🇬🇧 Read in English</a>
</p>

---

Est-ce que j'ai déjà ce film ? Qui a emprunté ce jeu ? ShelfVault répond depuis votre poche, au magasin comme dans le canapé. Vos données restent sur votre serveur, et aucun service extérieur n'est obligatoire.

> **Version bêta.** ShelfVault sert déjà tous les jours, mais gardez vos propres sauvegardes jusqu'à la première version stable.

## En images

<table>
  <tr>
    <td width="25%"><img src="docs/images/phone-covers.jpg" alt="Grille de jaquettes sur un téléphone"></td>
    <td width="25%"><img src="docs/images/phone-shelf.jpg" alt="Vue étagère : une jaquette devant, les autres sur les côtés"></td>
    <td width="25%"><img src="docs/images/phone-item.jpg" alt="Fiche d'un film avec sa grande jaquette"></td>
    <td width="25%"><img src="docs/images/phone-scan.jpg" alt="Ajout d'un objet par code-barres"></td>
  </tr>
  <tr align="center">
    <td>Les jaquettes d'abord</td>
    <td>Une étagère à parcourir</td>
    <td>Tous les détails</td>
    <td>Scanner pour ajouter</td>
  </tr>
</table>

![Vue étagère sur un ordinateur](docs/images/desktop-shelf.jpg)

<details>
<summary><b>Plus de captures</b> : tablette, liste de souhaits, paramètres</summary>

![Jaquettes sur une tablette](docs/images/tablet-covers.jpg)
![Liste de souhaits](docs/images/desktop-wishlist.jpg)
![Paramètres](docs/images/desktop-settings.jpg)

</details>

<sub>Les titres et les jaquettes de ces images sont inventés. L'application existe entièrement en français.</sub>

## Ce qu'il fait

| | |
|---|---|
| 🎬 **Quatre collections** | Films, séries, jeux vidéo et jeux de société, avec format, état, emplacement et notes. |
| 📚 **Vue étagère** | Faites défiler vos jaquettes une par une, au doigt, à la souris ou au clavier. Vous pouvez la désactiver. |
| 📷 **Scan de code-barres** | Visez le boîtier avec le téléphone. ShelfVault dit tout de suite si vous l'avez déjà. |
| 🪄 **Fiches automatiques** | Jaquettes et descriptions depuis TMDB, IGDB et BoardGameGeek, si vous le souhaitez. |
| 🤝 **Prêts** | Qui a quoi, depuis quand, et pour quand. |
| 💛 **Liste de souhaits** | Gardez à part ce que vous cherchez, puis ajoutez-le à la collection d'un geste. |
| 👀 **Partage** | Laissez vos amis regarder, ou gardez tout privé. Emprunteurs, notes et emplacements sont masqués aux visiteurs par défaut. |
| 🌗 **Clair ou sombre** | Choisissez le thème dans le menu, ou laissez-le suivre votre appareil. |
| 📱 **Comme une application** | À ajouter à l'écran d'accueil sur iPhone, iPad ou Android. |
| 💾 **Vos données sont à vous** | Import et export CSV, et sauvegardes à restaurer depuis les paramètres. |

## Installer

### Docker ou NAS

Téléchargez [`docker-compose.yml`](docker-compose.yml) dans un dossier vide. À côté, créez un fichier `.env` avec un long mot de passe au hasard :

```ini
DB_PASSWORD=remplacez-moi-par-quelque-chose-de-long
```

Puis lancez :

```bash
docker compose up -d
```

Ouvrez `http://votre-serveur:8080` et suivez les étapes.

### Hébergement web (o2switch, cPanel et autres)

Il faut PHP 8.3 ou plus récent et une base MySQL ou MariaDB vide.

1. Téléchargez le ZIP de la [dernière version](https://github.com/willi4mbe/shelfvault/releases).
2. Extrayez-le sur l'hébergement et faites pointer le domaine vers `ShelfVault/public`.
3. Ouvrez `https://votre-domaine/install.php` et suivez les étapes.

Le [guide d'installation](docs/INSTALL.fr.md) explique le HTTPS, les mises à jour, les sauvegardes et les problèmes courants.

> [!IMPORTANT]
> Les téléphones n'autorisent la caméra que sur les sites en **HTTPS**. Sans lui, vous pouvez toujours taper les codes-barres à la main.

## Services facultatifs

ShelfVault fonctionne entièrement seul. Activez seulement ce qui vous sert dans les **Paramètres**. Les clés enregistrées sont chiffrées.

| Service | Trouve | Prix |
|---|---|---|
| [TMDB](https://www.themoviedb.org/settings/api) | Films et séries | Clé gratuite |
| [IGDB](https://api-docs.igdb.com/#getting-started) | Jeux vidéo | Clé gratuite |
| [BoardGameGeek](https://boardgamegeek.com/using_the_xml_api) | Jeux de société | Jeton gratuit |
| [UPCitemdb](https://www.upcitemdb.com) | Titres par code-barres | Gratuit, limité par jour |
| [EAN-Search](https://www.ean-search.org) | Titres par code-barres, plus d'éditions européennes | Payant, avec votre clé |
| Google Traduction | Descriptions traduites | Votre propre clé |

## Participer

Idées, bugs et traductions sont les bienvenus, en français ou en anglais. Commencez par [CONTRIBUTING.md](CONTRIBUTING.md). Signalez les problèmes de sécurité [en privé](SECURITY.md).

## Licence

[GNU AGPL-3.0](LICENSE). Vous pouvez utiliser, modifier et partager ShelfVault. Si vous le distribuez, ou proposez une version modifiée en ligne, vous devez aussi partager votre code source.

Ce produit utilise l'API TMDB mais n'est ni approuvé ni certifié par TMDB. Les données des jeux de société sont fournies par BoardGameGeek.
