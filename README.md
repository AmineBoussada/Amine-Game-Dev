# Dz Build — site web (WordPress)

Thème WordPress bilingue **français / arabe (RTL)** pour l'entreprise de construction Dz Build.

- Palette : Noir `#111111` · Gris acier `#8A939B` · Jaune `#FFC300`
- Sliders : Swiper (hero, chantiers, témoignages, galerie) · Animations : GSAP + ScrollTrigger (respecte `prefers-reduced-motion`)
- Administration 100 % WordPress : Slides, Services, Chantiers, Témoignages, Demandes de devis
- Bilinguisme : plugin **Polylang** (FR par défaut, AR sous `/ar/`)

## Installation
1. Installer WordPress 6.x (PHP 8+), puis copier `wp-content/themes/dzbuild` dans `wp-content/themes/`.
2. Installer et activer **Polylang**, puis activer le thème **Dz Build**.
3. Outils → *Dz Build : démo* → importer le contenu de démonstration (crée les langues FR/AR et du contenu exemple).
4. Apparence → Personnaliser → *Dz Build — Entreprise* : téléphone, WhatsApp, e-mail, adresse, chiffres clés.
5. Réglages → Permaliens : « Titre de l'article ».

## Gérer le contenu
- **Slides d'accueil** : titre + extrait + image mise en avant.
- **Chantiers** : image, galerie, lieu/année/surface, type. Créer la traduction arabe via Polylang.
- **Demandes de devis** : reçues depuis le formulaire (aussi envoyées par e-mail).

Le logo actuel (`assets/img/logo-mark.png`) est provisoire, recoloré aux couleurs de la marque.

## Référencement (SEO)
- Meta description, Open Graph / Twitter et données structurées `GeneralContractor` générées par le thème (désactivées si Yoast, Rank Math, SEOPress ou AIOSEO est actif).
- Texte de description : **Dz Build → Textes du site → Référencement**. Image de partage par défaut : `assets/img/og-default.jpg` ou une URL dans « Entreprise et chiffres ».
- Plan du site : `/wp-sitemap.xml` (FR + AR). **Réglages → Lecture : décocher « Demander aux moteurs de recherche de ne pas indexer ce site »** à la mise en ligne.

## Performance en production
Le thème charge les scripts en `defer`, précharge l'image principale, génère les tailles d'images en WebP et ne charge la feuille de style des blocs que si nécessaire.
Côté hébergement, activer la **compression** et le **cache navigateur** (mesuré en local : score mobile Lighthouse ≈ 80 sans, 92–99 avec). Exemple Apache (`.htaccess`) :

```apache
<IfModule mod_deflate.c>
  AddOutputFilterByType DEFLATE text/html text/css application/javascript application/json image/svg+xml text/xml
</IfModule>
<IfModule mod_expires.c>
  ExpiresActive On
  ExpiresByType image/webp "access plus 1 year"
  ExpiresByType image/jpeg "access plus 1 year"
  ExpiresByType image/png "access plus 1 year"
  ExpiresByType text/css "access plus 1 year"
  ExpiresByType application/javascript "access plus 1 year"
</IfModule>
```
Les images déjà importées avant l'activation du thème peuvent être converties avec une extension comme « Regenerate Thumbnails ».
