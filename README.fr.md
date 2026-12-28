# CreatorFlow

[English](README.md) · [Ouvrir le studio](https://ghaaani.github.io/creatorflow/?lang=fr) · [Installation](#lancer-le-studio)

Une boutique souhaite présenter la même offre en publication carrée et en story. CreatorFlow prépare les deux visuels à partir d’une photo, d’un prix et de quelques mots. Modifiez le texte, comparez les compositions et exportez le résultat sans créer de compte.

![Campagne de parfum dans le studio CreatorFlow](docs/preview.webp)

## Réalisé avec

- **Langages :** JavaScript, HTML et CSS pour le studio, PHP, Blade et Sass pour le prototype
- **Studio :** modules ES, Canvas, IndexedDB, presse-papiers, Web Share et `<dialog>` natif
- **Prototype :** Laravel 13, PHP 8.3, SQLite, Bootstrap 5, Vite 8 et PostCSS
- **Tests et hébergement :** PHPUnit, tests Node et GitHub Pages
- **Compétences :** design visuel, trois langues avec affichage de droite à gauche, rendu d’image, stockage local

## Créer une campagne

1. Sélectionnez **Ambre** ou ajoutez une photo JPEG, PNG ou WebP de 10 Mo maximum. Le navigateur réduit les grandes images à 2 000 pixels sur leur côté le plus long.
2. Renseignez la marque, le titre et l’accroche. Indiquez un prix comme `249,50` ou laissez le champ vide. L’option **Conserver la marque et la couleur** retient aussi la devise et l’appel à l’action lors du changement de produit.
3. Comparez **Maison**, **Affiche** et **Galerie**. Ajustez le cadrage puis choisissez le format portrait, carré ou story, ou **Les trois** pour les voir côte à côte. Les vignettes montrent votre campagne dans chaque format et chaque composition.
4. Dans **Légende**, adaptez le texte et copiez-le. Enregistrez le brouillon puis exportez le PNG, ou **Les 3 formats** en une fois. Si le navigateur sait partager des fichiers, **Partager** envoie l’image et sa légende vers une autre application. Après actualisation, retrouvez la création dans **Brouillons**.

Les exemples sont disponibles en français, en anglais et en arabe avec une interface de droite à gauche. Changer de langue conserve les textes personnalisés. Les trois styles de rédaction reposent sur des modèles locaux. Le studio n’envoie aucune requête à un service d’IA et ne publie rien sur les réseaux sociaux.

## Lancer le studio

Depuis la racine du dépôt, lancez un serveur local avec Python 3.

```sh
python -m http.server 8000 --directory docs
```

Ouvrez [le studio en français](http://localhost:8000/?lang=fr) ou [en arabe](http://localhost:8000/?lang=ar). Les modules JavaScript nécessitent un serveur HTTP. La démo fonctionne sans serveur applicatif, clé API ni dépendances npm. Pour GitHub Pages, publiez uniquement le dossier `docs`.

## Architecture

| Composant | Rôle |
| --- | --- |
| `docs/studio.js` | Édition, langues, import de photos, historique de 32 actions, brouillons IndexedDB et téléchargement |
| `docs/campaign.js` | Huit exemples, trois compositions et moteur de rendu Canvas |
| `docs/brand.js` et `docs/money.js` | Contraste et formatage des montants issus du prototype initial |
| `app/Support/Demo`, `resources` et `routes` | Catalogue, assistant de création, identité visuelle et écrans Laravel |
| `scripts/studio.mjs` | Copie du studio dans le répertoire public de Laravel pendant la compilation |

Les formats d’export sont 1080 × 1080, 1080 × 1350 et 1080 × 1920. L’aperçu et l’export utilisent le même canevas. Les polices sont incluses, le rendu est donc identique sur chaque appareil. Les titres longs passent sur deux lignes. Relisez les titres longs avant diffusion.

## Installer le prototype Laravel

Prévoyez PHP 8.3 ou supérieur, Composer 2, SQLite, Node 22.12 ou supérieur et npm. Les commandes supposent une nouvelle copie du dépôt dans un terminal POSIX. Sous Windows, adaptez les commandes de copie et de création de fichiers à PowerShell. Préservez tout fichier de configuration existant.

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm ci
npm run build
php scripts/doctor.php
php artisan serve
```

Vérifiez que `DB_CONNECTION=sqlite` pointe vers une base locale vide. Sur la page d’accueil, choisissez **Ouvrir le studio**. L’ancien assistant de création conserve ses exemples dans la session. Le studio possède son propre espace de brouillons.

## Vérifications

```sh
npm run test:studio
npm run build
php artisan test
```

Les tests du studio fonctionnent avec Node seul. Les tests PHP nécessitent l’installation complète. Pour contrôler le parcours, modifiez une offre, enregistrez-la, rechargez la page, rouvrez le brouillon, passez en arabe puis exportez les trois formats. Vérifiez le cadrage, la lisibilité et les dimensions. Un prix négatif doit bloquer l’export.

## Choix de conception

La gestion des couleurs reprend le principe de l’identité visuelle d’[Adobe Express](https://www.adobe.com/express/create/brand-kit). Les [modèles de Buffer](https://buffer.com/templates) ont inspiré la rédaction de légendes modifiables. La comparaison des compositions s’inspire de [Canva](https://www.canva.com/magic-design/). Chaque mise en page est calculée localement à partir des mêmes champs.

## Confidentialité et limites

Les photos et brouillons restent sur l’appareil. Toute personne utilisant le même profil de navigateur peut consulter les brouillons. Effacer les données du site les supprime. Si le navigateur refuse le stockage, exportez le PNG avant de fermer la page.

La connexion, les abonnements et les comptes Laravel restent des simulations. N’y saisissez aucun vrai mot de passe ni moyen de paiement. La synchronisation entre appareils et l’authentification en production restent à développer. La version publique exclut les configurations locales, les anciennes captures et les bases de données. [Crédits des photos](docs/images/README.md).
