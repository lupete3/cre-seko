CRE-SEKO GESTION — VERSION 3.2 (MySQL / XAMPP)
==============================================

INSTALLATION (une seule fois)
1. Installez XAMPP (apachefriends.org), gratuit.
2. Décompressez le dossier cre-seko dans C:\xampp\htdocs\
   Résultat : C:\xampp\htdocs\cre-seko\index.php
3. Ouvrez XAMPP Control Panel et cliquez sur Start pour Apache ET MySQL.
4. Ouvrez http://localhost/cre-seko/
   La base de données « cre_seko_db » et ses tables sont créées AUTOMATIQUEMENT
   au premier affichage. Rien à importer.

PREMIÈRE CONNEXION
Utilisateur : admin
Mot de passe : ChangeMe123!

UTILISATION AU QUOTIDIEN
À chaque fois : démarrer Apache et MySQL dans XAMPP, puis ouvrir http://localhost/cre-seko/

ORDRE CONSEILLÉ POUR COMMENCER
1. Menu « Grille tarifaire » : créez vos catégories avec leur tarif mensuel.
2. Menu « Abonnés » : enregistrez les abonnés. Le code consommateur est SAISI PAR VOUS
   (format CABINE/AXE/ABONNÉ, exemple A/a1/0001). Il n'y a aucun numéro automatique.
3. Menu « Facturation » : générez la facture du mois. Le montant vient de la catégorie de l'abonné.
4. Menu « Paiements » : encaissez (total ou partiel).
5. Menu « Coupures & remises » : ordre d'intervention, puis confirmation du terrain.

GÉRER UN ABONNÉ (menu Abonnés)
- Modifier : bouton « Modifier » (nom, téléphone, quartier, avenue, catégorie, date). Le code ne change pas.
  Si le code est faux et que l'abonné n'a encore ni facture ni intervention : supprimez-le puis recréez-le.
- Résilier / Réactiver : conserve tout l'historique (recommandé quand l'abonné a déjà des factures).
- Supprimer : définitif, possible seulement si l'abonné n'a AUCUNE facture ni intervention.
- Résilier et supprimer sont réservés à l'administrateur.

METTRE À JOUR L'APPLICATION (nouvelle version)
Vos données sont dans MySQL, pas dans les fichiers : une mise à jour ne les efface pas.
1. Fermez le navigateur sur l'application. Faites une sauvegarde de la base (phpMyAdmin > cre_seko_db > Exporter).
2. Décompressez la nouvelle version et copiez le dossier cre-seko par-dessus C:\xampp\htdocs\cre-seko (Remplacer les fichiers).
   Si vous avez modifié config/database.php (mot de passe MySQL), gardez votre ancien fichier.
3. Rechargez http://localhost/cre-seko/ (Ctrl+F5).

ABONNÉ AVEC PLUSIEURS USAGES (ex. domestique + kiosque + poste à souder)
- On utilise un code par usage, avec une lettre à la fin du code de base :
  A/a1/0001A (Domestique), A/a1/0001B (Kiosque), A/a1/0001C (Poste à souder).
- Dans la liste des abonnés, le bouton « + Usage » ouvre le formulaire déjà rempli (nom, téléphone, quartier, avenue)
  avec la prochaine lettre libre : il ne reste qu'à choisir la catégorie.
- Chaque code a sa facture, ses paiements et sa coupure/remise propres (catégorie = tarif de l'usage).
- Au paiement, après la recherche d'un code, l'application affiche les autres codes du même code de base
  avec leur solde, pour les encaisser d'un clic.
- Pour retrouver tous les usages : recherchez le code de base (ex. A/a1/0001) dans le menu Abonnés.

DEUX MAISONS (OU PLUS) POUR UNE MÊME CATÉGORIE : DEUX CAS POSSIBLES
Cas 1 — Factures séparées (un raccordement par maison) : un code par maison.
  Ex. A/a1/0001A et A/a1/0001B, chacun en catégorie Domestique, avec « Maisons » = 1.
  Chaque maison a sa facture, ses paiements et sa coupure.
Cas 2 — Facture partagée (un seul raccordement) : un seul code, et on indique « Maisons sur la même facture ».
  Ex. A/a1/0002 en Domestique avec 2 maisons : facture = 2 × tarif Domestique (le détail « 2 × tarif » est affiché).
  La coupure concerne alors l'ensemble.
Le nombre de maisons peut être modifié à tout moment (bouton Modifier) ; le changement s'applique aux prochaines factures.
Dans l'importation CSV, la 8e colonne « nombre_maisons » est facultative (1 par défaut).

GROS VOLUMES (15 000 abonnés et plus)
- Listes paginées par 50 avec recherche (code, nom, téléphone) : abonnés et factures.
- Importation en masse : menu Abonnés > « Importer des abonnés ». Préparez un fichier Excel avec les colonnes
  code ; nom ; téléphone ; quartier ; avenue ; catégorie ; date d'abonnement (un modèle est téléchargeable),
  enregistrez-le au format CSV, puis importez. Créez d'abord les catégories dans la grille tarifaire :
  le nom de catégorie du fichier doit être identique. Les codes déjà existants sont ignorés ; les lignes
  invalides sont signalées (numéro de ligne et raison) sans bloquer les autres.
- Facturation en lot : une seule opération, quelques secondes pour 15 000 abonnés.
- Paiement : saisissez le code consommateur, l'application affiche ses factures impayées à encaisser.

RÈGLES IMPORTANTES
- La catégorie de l'abonné définit le montant de sa facture (grille tarifaire).
- Un changement de tarif s'applique aux prochaines factures ; les factures déjà émises gardent leur montant.
- Chaque changement de tarif est conservé dans l'historique des tarifs.
- Une seule facture par abonné et par mois.
- Facturation en lot : menu Facturation > « Générer toutes les factures ». Elle ignore les abonnés déjà facturés
  ce mois, résiliés (et coupés, sauf case cochée) ou abonnés après la fin du mois, et affiche un résumé.
  La facture individuelle reste disponible pour un abonné précis.
- Un paiement ne peut pas dépasser le solde de la facture.
- Tous les montants sont en franc congolais (FC).

SAUVEGARDE
Dans http://localhost/phpmyadmin : base cre_seko_db > Exporter > Exécuter. Conservez le fichier .sql sur une clé USB.

SI ÇA NE MARCHE PAS
- « Connexion MySQL impossible » : MySQL n'est pas démarré dans XAMPP, ou un mot de passe root a été défini (modifiez config/database.php).
- Page introuvable : le dossier n'est pas exactement dans C:\xampp\htdocs\cre-seko\
- Apache ne démarre pas : port 80 occupé (Skype, IIS...). Config > Service and Port Settings pour changer le port.
- Sans Internet, la page s'affiche sans mise en forme (Bootstrap est chargé en ligne) mais fonctionne.

STRUCTURE DU PROJET
index.php (point d'entrée) · config/ (connexion) · includes/ (outils, authentification, requêtes)
actions/ (logique métier) · views/ (pages) · assets/ (style) · database.sql (schéma de la base)

NOUVEAUTÉS DE LA VERSION 3.0
- Menu « Documentation » : le guide d'utilisation complet est dans l'application (imprimable).
- Menu « Utilisateurs » (administrateur) : création des comptes, rôles (Administrateur, Superviseur, Facturier,
  Caissier, Technicien), activation/désactivation, réinitialisation de mot de passe, journal d'activités.
  Menu « Mon compte » : chacun change son mot de passe. Pensez à changer le mot de passe de « admin ».
- Reçu de paiement : un tiers de feuille A4, dans les marges (bouton après chaque paiement, et « Reçu » dans la liste).
- Factures : deux par feuille A4, l'une sous l'autre, dans les marges (10 mm).
  Impression : A4, Portrait, marges « Par défaut », échelle 100 %.
- Coupures & remises : explications à l'écran, ordre en 3 étapes (créer l'ordre → exécution terrain → confirmer),
  listes d'aide (abonnés en retard, abonnés coupés qui ont soldé), contrôles (pas de coupure d'un abonné déjà coupé...),
  annulation d'un ordre en attente.

DETTES ANTÉRIEURES (reprise des anciens impayés) — version 3.1
- Une dette globale par abonné, enregistrée comme une « facture de report » (affichée « Dette antérieure »).
- 3 façons de la saisir : 9e colonne « dette_anterieure » de l'importation des abonnés ; menu Abonnés > « Importer des
  dettes antérieures » (fichier code ; montant) pour des abonnés déjà enregistrés ; bouton « Modifier » d'un abonné > « Dette antérieure ».
- Elle s'encaisse dans le menu Paiements (total ou partiel, avec reçu) et s'ajoute à la ligne « Dette antérieure » des factures suivantes.
- Modifiable (ou 0 pour retirer) tant qu'aucun paiement n'a été fait dessus.

MAINTENANCE (administrateur) — version 3.2
- Menu « Maintenance » : sauvegarde complète en .sql, et « data reset » (effacement définitif des opérations, ou des opérations
  et abonnés, ou de tout y compris la grille tarifaire). Les utilisateurs et le journal sont toujours conservés.
  Garde-fous : sauvegarde cochée, mot EFFACER à taper, mot de passe de l'administrateur, double confirmation.

LIMITES DE CETTE VERSION
Pas encore : reçus PDF, rapports, annulation de paiement.
Ne pas exposer l'application sur Internet.


INSTALLATION SUR TELEPHONE (PWA)
Même Wi-Fi que le PC : ouvrir http://IP-DU-PC/cre-seko dans Chrome, menu ⋮ > Ajouter à l'écran d'accueil. L'installation complète (bouton Installer) nécessite HTTPS une fois l'application en ligne.
