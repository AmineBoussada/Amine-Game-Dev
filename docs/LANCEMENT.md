# Guide de mise en ligne — Déco Store

Ce guide est pour le propriétaire de la boutique. Il se suit dans l'ordre : **préproduction**, puis **recette**, puis **mise en ligne**. Les détails techniques sont dans `docs/PLUGIN_PHASE9.md`.

---

## 1. Ce que je dois encore fournir
Sans ces informations, la boutique ne peut pas vendre correctement. Rien n'a été inventé à leur place.

- [ ] **Hébergement** : nom de l'hébergeur, versions PHP et MySQL/MariaDB, accès à une **préproduction** (copie du site pour tester).
- [ ] **Wilayas et communes** : la liste officielle à utiliser (fichier CSV), et les communes desservies.
- [ ] **Livraison** : transporteurs, tarifs par wilaya (domicile / bureau), bureaux de retrait, seuil de livraison gratuite éventuel.
- [ ] **Téléphone** : la règle à appliquer (mobile algérien seulement, ou format général).
- [ ] **Offres** : peut-on cumuler plusieurs offres ? Offres « au choix du client » (cartes) ou automatiques ?
- [ ] **Anti-spam** : faut-il un CAPTCHA ? Lequel ?
- [ ] **Coûts** : qui voit les coûts et les fournisseurs (aujourd'hui l'administrateur seul) ? Méthode de coût (manuel par défaut) ?
- [ ] **Commandes** : faut-il exclure les commandes « en attente » (à confirmer par téléphone) des chiffres de vente ? Faut-il un statut « refusée à la livraison » ?
- [ ] **Marque** : logo, polices définitives, textes arabes des pages (accueil, à propos, conditions, confidentialité, livraison et retours).

---

## 2. Préproduction (avant toute vente)
1. Créer la préproduction chez l'hébergeur : une copie du site, protégée par un mot de passe et non indexée par Google.
2. Installer WordPress (langue **العربية**), WooCommerce, Elementor (gratuit), le thème **Hello Elementor**, puis les deux ZIP du dossier `dist/` :
   - `deco-store-child.zip` (Apparence → Thèmes → Ajouter → Téléverser), puis l'activer ;
   - `deco-store-core.zip` (Extensions → Ajouter → Téléverser), puis l'activer.
3. **Réglages → Permaliens** : « Titre de la publication ».
4. **WooCommerce → Réglages** :
   - pays **Algérie**, devise **DZD** ;
   - **Paiement à la livraison** activé ;
   - gestion du stock activée si vous suivez les quantités.
5. **Déco Store → Livraison** : importer les wilayas et communes, saisir les tarifs, puis cliquer sur « Créer la zone d'expédition ».
6. **Déco Store → Tableau de bord** : toutes les lignes de « État du système » doivent être ✓.
7. Admin en français (facultatif) : suivre `docs/I18N.md`.

### Cache (important)
Si l'hébergeur ou une extension (LiteSpeed Cache, WP Rocket, W3 Total Cache, Cloudflare…) met les pages en cache, **ne jamais mettre en cache** :
- `/wp-json/ds-core/` (formulaire de commande, prix, jeton de sécurité) ;
- les adresses contenant `?ds_order=` (page de confirmation) ;
- les adresses contenant `?ds_lp_preview=` (aperçu des pages de vente).

Les pages de vente elles-mêmes **peuvent** être mises en cache. Videz le cache après une modification de prix ou d'offre ; de toute façon, le total est toujours recalculé à l'envoi de la commande.

**Si le site est derrière Cloudflare** (ou un proxy de l'hébergeur) : dans **Déco Store → Réglages → Commandes → Source de l'adresse du client**, choisissez « Cloudflare ». Sinon, tous les clients sont vus comme une seule personne et la protection anti-abus peut bloquer des commandes. Ne changez pas ce réglage s'il n'y a pas de proxy.

### Sécurité côté hébergeur (à demander)
- HTTPS partout (certificat), puis redirection http → https.
- En-têtes recommandés : `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `X-Frame-Options: SAMEORIGIN`, puis HSTS une fois le HTTPS stable.
- Un pare-feu ou une extension de sécurité **ne doit pas bloquer** `/wp-json/ds-core/v1/`.
- Mots de passe forts pour les comptes administrateur ; un compte « Gérant de boutique » pour le personnel qui n'a pas besoin des coûts.

---

## 3. Recette (à faire sur la préproduction, sur un vrai téléphone)
Cochez chaque ligne. En cas de problème, notez ce que vous avez fait et faites une capture d'écran.

| # | Test | OK | Problème |
|---|---|---|---|
| 1 | Créer un vrai produit (prix, image, description). Sa page de vente s'affiche correctement sur téléphone. | ☐ | |
| 2 | Passer une commande depuis le téléphone (wilaya, commune, domicile). La page de confirmation s'affiche et la commande apparaît dans WooCommerce avec le bon total. | ☐ | |
| 3 | Même chose avec **retrait au bureau**. | ☐ | |
| 4 | Recharger la page de confirmation et appuyer deux fois sur « Confirmer » : **une seule** commande est créée. | ☐ | |
| 5 | Créer une offre de quantité (ex. –10 % dès 2) : la carte d'offre s'affiche et le total est juste. | ☐ | |
| 6 | Wilaya non desservie : la commande est refusée avec un message clair. | ☐ | |
| 7 | Produit « commandé chez le fournisseur » sans stock : la commande passe et apparaît dans **Stock → En attente d'achat**. | ☐ | |
| 8 | Créer un fournisseur, un achat, et le réceptionner : le stock et le coût se mettent à jour. | ☐ | |
| 9 | Produit « indisponible » : impossible de commander. | ☐ | |
| 10 | **Rapports** : les chiffres du jour correspondent aux commandes passées. Export CSV OK. | ☐ | |
| 11 | Se connecter en **gérant** : pas de coûts, pas de fournisseurs, pas d'onglet Marge. | ☐ | |
| 12 | Annuler une commande : le stock revient et elle compte dans le taux d'annulation. | ☐ | |
| 13 | E-mails : l'administrateur reçoit bien l'e-mail de nouvelle commande (configurer un SMTP si besoin). | ☐ | |
| 14 | Admin en français (si souhaité) : les écrans Déco Store sont en français et la boutique reste en arabe. | ☐ | |
| 15 | Vitesse : la page de vente s'ouvre rapidement en 4G (et en 3G si possible). | ☐ | |

**Validation de la recette** : date ______ , nom ______ . Une fois validée, passer à la mise en ligne.

---

## 4. Liste de mise en ligne (le jour J)
- [ ] **Sauvegarde complète** de la préproduction (fichiers + base) et du site actuel s'il existe.
- [ ] Copier la préproduction vers le site réel (outil de l'hébergeur ou extension de migration).
- [ ] Vérifier l'adresse du site (Réglages → Général) et le HTTPS.
- [ ] Permaliens : enregistrer une fois (Réglages → Permaliens → Enregistrer).
- [ ] Supprimer les produits, commandes et clients de test.
- [ ] Laisser les moteurs de recherche indexer le site (Réglages → Lecture : décocher « Demander aux moteurs de recherche de ne pas indexer »).
- [ ] Pages légales publiées (conditions, confidentialité, livraison et retours) ; le texte suggéré par Déco Store est dans Réglages → Confidentialité.
- [ ] Tableau de bord Déco Store : tout est ✓.
- [ ] Passer **une vraie commande test**, puis l'annuler.
- [ ] Cache : exclusions du §2 en place ; vider le cache.
- [ ] Prévenir l'équipe (comptes gérant créés, procédure de confirmation par téléphone).

---

## 5. Sauvegarde et retour arrière
**Avant chaque mise à jour** (WordPress, WooCommerce, thème ou extension Déco Store) :
1. Sauvegarde **fichiers + base de données** (outil de l'hébergeur, ou extension comme UpdraftPlus).
2. Faire la mise à jour d'abord sur la préproduction, puis refaire les lignes 2, 5 et 10 de la recette.

**Si une mise à jour Déco Store pose problème** :
1. Désactiver l'extension Déco Store : **aucune donnée n'est supprimée** (les commandes restent dans WooCommerce).
2. Réinstaller le ZIP de la version précédente (gardez toujours les anciens ZIP du dossier `dist/`).
3. Réactiver. Les mises à jour de la base sont conçues pour être rejouées sans dommage.
4. Si le problème continue : restaurer la sauvegarde de la base faite juste avant.

**Ne jamais** cocher « Supprimer les données à la désinstallation » (Déco Store → Réglages → Général) sur le site réel, sauf pour abandonner définitivement l'extension : cela efface offres, formulaires, fournisseurs, achats et journaux. Les commandes WooCommerce, elles, ne sont jamais supprimées.

**Sauvegardes régulières** : au moins une par jour pour la base (les commandes) et une par semaine pour les fichiers, conservées au moins 30 jours, dont une copie hors de l'hébergement.
