# Guide d'installation

[🇬🇧 English version](INSTALL.md)

[Docker ou NAS](#docker-ou-nas) · [Hébergement web](#hébergement-web) · [HTTPS](#https-et-caméra) · [Premiers pas](#premiers-pas) · [Mettre à jour](#mettre-à-jour) · [Sauvegardes](#sauvegardes) · [Problèmes](#problèmes-courants)

## Docker ou NAS

Il faut Docker avec Compose. Sur un NAS, il s'appelle souvent Container Manager ou Container Station.

1. Mettez [`docker-compose.yml`](../docker-compose.yml) dans un dossier vide.
2. À côté, créez un fichier `.env`. Seule la première ligne est obligatoire :

   ```ini
   DB_PASSWORD=remplacez-moi-par-quelque-chose-de-long
   SHELFVAULT_PORT=8080
   ```

3. Lancez `docker compose up -d`.
4. Ouvrez `http://votre-serveur:8080`. À l'étape de la base de données, tout est rempli : laissez le mot de passe vide.

Deux volumes contiennent tout : `storage` (configuration, jaquettes, sauvegardes) et `database`. **`docker compose down -v` supprime les deux.**

## Hébergement web

Il faut :

- PHP 8.3 ou plus récent, avec les extensions `curl`, `dom`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, `xml` et `zip`. L'installateur les vérifie pour vous.
- Une base MySQL ou MariaDB vide, avec son utilisateur et son mot de passe.

Les étapes :

1. Téléchargez `ShelfVault-….zip` sur la [page des versions](https://github.com/willi4mbe/shelfvault/releases). Ne prenez pas « Source code » : il n'est pas prêt à installer.
2. Extrayez-le dans votre dossier personnel. Il crée un dossier `ShelfVault`.
3. Faites pointer votre domaine ou sous-domaine vers `~/ShelfVault/public`.
4. Activez le HTTPS pour ce domaine. Dans cPanel, utilisez Let's Encrypt ou AutoSSL.
5. Ouvrez `https://votre-domaine/install.php` et suivez les étapes.

Si l'hébergeur impose `public_html`, déplacez-y tout le contenu du dossier `ShelfVault`, fichiers cachés compris. Le fichier `.htaccess` bloque alors les dossiers privés. Il faut pour cela Apache ou LiteSpeed ; avec Nginx, faites toujours pointer le site vers `public`.

L'installateur se verrouille tout seul à la fin.

## HTTPS et caméra

Les navigateurs n'ouvrent la caméra que sur les pages en HTTPS, qui protège aussi votre mot de passe.

Avec Docker, placez devant ShelfVault un proxy inverse comme Caddy, Traefik, Nginx Proxy Manager ou celui de votre NAS. Indiquez ensuite à ShelfVault de lui faire confiance, pour qu'il crée des liens en `https://` :

- Docker : ajoutez `TRUSTED_PROXIES=*` au fichier `.env` placé à côté de `docker-compose.yml`, puis lancez `docker compose up -d`.
- Hébergement web : renseignez `TRUSTED_PROXIES` dans le `.env` de ShelfVault, seulement si votre hébergeur utilise un proxy.

N'utilisez `*` que si personne ne peut joindre ShelfVault sans passer par le proxy. Sinon, écrivez l'adresse du proxy.

## Premiers pas

- **Sur le téléphone** : ouvrez votre adresse, puis choisissez « Sur l'écran d'accueil » dans le menu du navigateur.
- **Qui peut voir** : dans les `Paramètres`, la bibliothèque est publique (toute personne ayant l'adresse) ou privée (vous seul). Emprunteurs, notes, emplacements et liste de souhaits restent cachés aux visiteurs, sauf si vous les partagez.
- **Fiches automatiques** : ajoutez vos clés TMDB, IGDB ou BoardGameGeek dans les `Paramètres`.
- **Codes-barres** : le scan reconnaît tout de suite ce que vous avez déjà. Pour trouver de nouveaux titres en ligne, activez UPCitemdb (gratuit) ou EAN-Search (payant) dans les `Paramètres`. Les codes scannés sont alors envoyés à ce service.
- **Beaucoup d'objets d'un coup** : dans les `Paramètres`, exportez le fichier CSV pour voir les colonnes, remplissez-le avec un tableur, puis importez-le. Gardez la colonne des codes-barres au format texte.

## Mettre à jour

Lisez d'abord [ce qui a changé](../CHANGELOG.md) (en anglais).

**Docker** : les changements de la base se font au démarrage du conteneur.

```bash
docker compose pull && docker compose up -d
```

**Hébergement web, à partir de la beta.8** : ouvrez `Paramètres` > `Mises à jour`, vérifiez, puis installez. ShelfVault fait une sauvegarde, contrôle le téléchargement et remet les anciens fichiers en cas d'échec.

**Hébergement web, depuis la beta.7 ou plus ancien** : faites cette mise à jour à la main, une seule fois. L'ancien outil pouvait supprimer des fichiers étrangers à ShelfVault.

1. Exportez la base avec phpMyAdmin et copiez tout le dossier.
2. Extrayez le nouveau ZIP ailleurs, puis copiez tout le contenu de son dossier `ShelfVault` par-dessus les fichiers, fichiers cachés compris. Il ne contient ni votre `.env`, ni vos jaquettes.
3. Supprimez les fichiers `.php` de `bootstrap/cache` et de `storage/framework/views`.
4. Vérifiez que le site utilise toujours PHP 8.3 ou plus récent : remplacer `.htaccess` peut effacer ce réglage.

Les mises à jour remplacent les fichiers `.htaccess`. Pour garder vos propres règles, placez-les entre ces deux lignes :

```apache
# BEGIN Custom
# END Custom
```

## Sauvegardes

Dans les `Paramètres`, `Sauvegarder maintenant` crée un ZIP avec la collection, les prêts, les réglages et les jaquettes. **Téléchargez-le et gardez une copie ailleurs.** Il contient aussi votre configuration et ses clés : ne le partagez jamais.

Pour restaurer, choisissez une sauvegarde dans la liste ou envoyez un fichier. ShelfVault sauvegarde d'abord l'état actuel. Votre compte et votre mot de passe ne changent pas. Si vous changez de serveur, il faudra saisir à nouveau les clés API, sauf si les deux utilisent la même `APP_KEY`.

Si le fichier est trop gros pour l'hébergeur, copiez-le par FTP dans `storage/app/shelfvault/backups` : il apparaîtra dans la liste.

### Sauvegardes d'avant la beta.8

Elles ne peuvent pas être restaurées depuis les paramètres.

1. Extrayez le ZIP sur votre ordinateur.
2. Dans phpMyAdmin, ouvrez la base ShelfVault et importez `database/database.sql`. **Cela remplace le contenu actuel.**
3. Copiez `storage/app/public` depuis le ZIP vers le même dossier du serveur.

Celles de la beta.6 ou plus anciennes ne contiennent pas la structure des tables. Installez d'abord la beta.6, videz ses tables, puis importez.

## Problèmes courants

| Problème | À essayer |
|---|---|
| La caméra ne s'ouvre pas | Utilisez une adresse en `https://` et autorisez la caméra dans les réglages du navigateur. |
| Le code-barres n'est pas trouvé | Aucun service ne connaît toutes les éditions. Cherchez plutôt par titre. |
| Les liens commencent par `http://` derrière un proxy | Renseignez `TRUSTED_PROXIES`, voir [HTTPS](#https-et-caméra). |
| Mot de passe oublié | Lancez `php artisan shelfvault:reset-password`. Avec Docker : `docker compose exec -u www-data app php artisan shelfvault:reset-password`. |
| L'installateur dit que ShelfVault est déjà configuré | C'est une protection de vos données. Pour vraiment recommencer, créez un fichier vide `storage/app/shelfvault/allow-install`. |
| « Un problème est survenu » | Regardez la fin du fichier le plus récent dans `storage/logs`. |

Toujours bloqué ? [Ouvrez un ticket](https://github.com/willi4mbe/shelfvault/issues/new/choose), sans mot de passe ni clé.
