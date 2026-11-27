<style>
  .doc-section { background:#fff; border-radius:14px; box-shadow:0 3px 15px #142c460c; margin-bottom:12px; }
  .doc-section summary { cursor:pointer; padding:15px 20px; font-weight:700; font-size:17px; }
  .doc-section .doc-body { padding:0 24px 18px; line-height:1.6; }
  .doc-body h6 { margin-top:16px; font-weight:700; color:#145b91; }
  .doc-body table { font-size:14px; }
  @media print { .sidebar, .topbar, .no-print, footer { display:none !important; } .doc-section { box-shadow:none; } .doc-section .doc-body { display:block; } }
</style>

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
  <div class="text-secondary">Guide d'utilisation de CRE-SEKO GESTION. Cliquez sur une rubrique pour la déplier.</div>
  <div class="d-flex gap-2">
    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="document.querySelectorAll('.doc-section').forEach(d=>d.open=true)">Tout déplier</button>
    <button type="button" class="btn btn-outline-primary btn-sm" onclick="document.querySelectorAll('.doc-section').forEach(d=>d.open=true);window.print()">Imprimer / PDF</button>
  </div>
</div>

<details class="doc-section" id="demarrage" open>
  <summary>1. Pour commencer : l'ordre à suivre</summary>
  <div class="doc-body">
    <ol>
      <li><strong>Grille tarifaire</strong> : créez les catégories (Domestique, Commercial, Nganda…) avec leur tarif mensuel. Le champ « Catégorie sur la facture » (ex. COMMERCIAL) sert à la ligne « Catégorie » imprimée ; le nom de la grille (ex. NGANDA 100) sert alors de « Usage ».</li>
      <li><strong>Abonnés</strong> : enregistrez les abonnés (ou importez-les en masse). Le code consommateur est saisi à la main, au format CABINE/AXE/ABONNÉ, par exemple <code>A/a1/0001</code>.</li>
      <li><strong>Facturation</strong> : chaque mois, « Générer toutes les factures ». Le montant vient de la catégorie de l'abonné.</li>
      <li><strong>Paiements</strong> : cherchez le code de l'abonné, saisissez le montant reçu, puis imprimez le reçu.</li>
      <li><strong>Coupures &amp; remises</strong> : pour les abonnés qui ne paient pas, puis pour rétablir le courant après paiement.</li>
    </ol>
    <p class="mb-0">Tous les montants sont en franc congolais (FC). Une seule facture par abonné et par mois.</p>
  </div>
</details>

<details class="doc-section" id="abonnes">
  <summary>2. Abonnés, codes et usages</summary>
  <div class="doc-body">
    <h6>Modifier, résilier, supprimer</h6>
    <p>« Modifier » change le nom, le téléphone, l'adresse, la catégorie ou la date (le code ne change pas). « Résilier » conserve tout l'historique. « Supprimer » est définitif et n'est possible que si l'abonné n'a aucune facture ni intervention. Résilier et supprimer sont réservés à l'administrateur.</p>
    <h6>Un abonné avec plusieurs usages</h6>
    <p>On utilise un code par usage, avec une lettre à la fin : <code>A/a1/0001A</code> (domestique), <code>A/a1/0001B</code> (kiosque), <code>A/a1/0001C</code> (poste à souder). Le bouton « + Usage » prépare le formulaire avec la prochaine lettre libre. Chaque code a sa facture, ses paiements et sa coupure.</p>
    <h6>Plusieurs maisons, même catégorie</h6>
    <p><strong>Factures séparées</strong> : un code par maison, « Maisons » = 1. <strong>Facture partagée</strong> : un seul code et le nombre de maisons ; la facture vaut alors « nombre × tarif ».</p>
    <h6>Dettes antérieures (reprise des anciens impayés)</h6>
    <p>Quand vous démarrez l'application, certains abonnés ont déjà une dette. On la reprend une seule fois, sous forme d'un montant global par abonné (la « facture de report ») :</p>
    <ul>
      <li><strong>Dans l'importation des abonnés</strong> : 9<sup>e</sup> colonne « dette_anterieure » (en FC, vide ou 0 s'il n'y a pas de dette).</li>
      <li><strong>Pour des abonnés déjà enregistrés</strong> : menu Abonnés → « Importer des dettes antérieures » (fichier à 2 colonnes : code ; montant).</li>
      <li><strong>Un seul abonné</strong> : bouton « Modifier » de l'abonné → « Dette antérieure ».</li>
    </ul>
    <p>La dette s'affiche « Dette antérieure » dans les listes, s'encaisse dans le menu Paiements (total ou en plusieurs fois, avec reçu) et s'ajoute à la ligne « Dette antérieure » des factures suivantes. Tant qu'aucun paiement n'a été fait dessus, le montant peut être corrigé ; 0 retire la dette. Elle compte comme une facture ouverte dans la liste des abonnés en retard.</p>
    <h6>Importation en masse</h6>
    <p>Menu Abonnés → « Importer des abonnés » : fichier CSV (modèle téléchargeable, avec la colonne facultative des dettes). Créez d'abord les catégories ; les codes déjà existants sont ignorés et les lignes invalides sont signalées.</p>
  </div>
</details>

<details class="doc-section" id="facturation">
  <summary>3. Facturation et impression des factures</summary>
  <div class="doc-body">
    <p>« Générer toutes les factures » traite tous les abonnés en une opération. Elle ignore les abonnés déjà facturés ce mois, les résiliés (et les coupés, sauf case cochée). Un changement de tarif ne touche que les <em>prochaines</em> factures.</p>
    <h6>Imprimer</h6>
    <ul>
      <li>Bouton <strong>Imprimer</strong> sur une ligne : une facture. Bouton <strong>Imprimer les factures de cette page</strong> : jusqu'à 50 factures du filtre en cours (mois, statut, recherche).</li>
      <li>Les factures s'impriment <strong>deux par feuille A4</strong>, l'une sous l'autre, dans les marges de la page (10 mm).</li>
      <li>Dans la fenêtre d'impression du navigateur : papier <strong>A4</strong>, orientation <strong>Portrait</strong>, marges <strong>Par défaut</strong>, échelle <strong>100 %</strong>, et cochez « Graphiques d'arrière-plan » pour voir les bandes bleues.</li>
    </ul>
    <p class="mb-0">La « dette antérieure » de la facture est la somme des soldes des mois précédents restés impayés ; le « total à payer » = forfait du mois + dette antérieure.</p>
  </div>
</details>

<details class="doc-section" id="paiements">
  <summary>4. Paiements et reçus</summary>
  <div class="doc-body">
    <p>Menu Paiements : saisissez le code consommateur, l'application affiche les factures ouvertes ; saisissez le montant à encaisser (total ou partiel, jamais plus que le solde). Si l'abonné a plusieurs usages, ses autres codes sont proposés avec leur solde.</p>
    <h6>Le reçu</h6>
    <ul>
      <li>Après chaque paiement, le bouton <strong>Imprimer le reçu</strong> apparaît en haut de la page. Le bouton <strong>Reçu</strong> de « Derniers paiements » permet de le réimprimer.</li>
      <li>Le reçu occupe <strong>un tiers de feuille A4</strong>, en haut de la page, dans les marges. Il porte le N° (numéro/année), la date, le nom, le montant en lettres, le motif, le montant perçu et le nom du caissier.</li>
      <li>On peut imprimer le même reçu en duplicata autant de fois que nécessaire.</li>
    </ul>
  </div>
</details>

<details class="doc-section" id="coupures">
  <summary>5. Coupures et remises du courant — le bouton « Créer l'ordre »</summary>
  <div class="doc-body">
    <p>Couper ou rétablir le courant se fait en <strong>trois étapes</strong>. Le bouton « Créer l'ordre » ne fait que la première.</p>
    <table class="table table-bordered">
      <thead><tr><th>Étape</th><th>Qui ?</th><th>Ce qui se passe</th><th>Statut de l'abonné</th></tr></thead>
      <tbody>
        <tr><td>1. <strong>Créer l'ordre</strong></td><td>Administrateur, superviseur, facturier</td><td>Décision écrite : type (coupure ou remise), code, technicien désigné, motif, date.</td><td>Ne change pas</td></tr>
        <tr><td>2. Exécution terrain</td><td>Technicien</td><td>Il coupe ou rétablit réellement le courant (en dehors de l'application).</td><td>Ne change pas</td></tr>
        <tr><td>3. <strong>Confirmer</strong></td><td>Administrateur, superviseur, technicien</td><td>L'ordre passe à « Exécuté », avec la date et la note du terrain.</td><td><strong>Coupure → Coupé · Remise → Actif</strong></td></tr>
      </tbody>
    </table>
    <h6>Règles de sécurité</h6>
    <ul>
      <li>Coupure : seulement pour un abonné <em>Actif</em>. Remise : seulement pour un abonné <em>Coupé</em>. Les abonnés résiliés sont exclus.</li>
      <li>Un seul ordre en attente à la fois par abonné.</li>
      <li>« Annuler l'ordre » est possible tant que l'ordre n'est pas confirmé (erreur de saisie, abonné qui a payé entre-temps). Un ordre confirmé ne s'annule pas : on crée l'ordre inverse.</li>
    </ul>
    <h6>Aides à la décision (page Coupures &amp; remises)</h6>
    <ul>
      <li><strong>Abonnés en retard de paiement</strong> : abonnés actifs ayant au moins N factures ouvertes (N au choix). « Préparer la coupure » remplit le formulaire.</li>
      <li><strong>Abonnés coupés qui ont soldé</strong> : abonnés coupés sans facture ouverte. « Préparer la remise » remplit le formulaire.</li>
    </ul>
    <p class="mb-0">Les statuts Actif/Coupé se voient dans la liste des abonnés et sur le tableau de bord. La facturation en lot ignore les abonnés coupés (sauf case cochée).</p>
  </div>
</details>

<details class="doc-section" id="roles">
  <summary>6. Utilisateurs et rôles</summary>
  <div class="doc-body">
    <p>L'administrateur crée les comptes dans le menu <strong>Utilisateurs</strong> : nom, identifiant, rôle et mot de passe (8 caractères minimum). Chacun change son mot de passe dans <strong>Mon compte</strong>. Un utilisateur désactivé ne peut plus se connecter mais son historique reste.</p>
    <div class="table-responsive"><table class="table table-bordered">
      <thead><tr><th>Rôle</th><th>Peut faire</th></tr></thead>
      <tbody>
        <tr><td>Administrateur</td><td>Tout, y compris la gestion des utilisateurs, la résiliation et la suppression d'abonnés.</td></tr>
        <tr><td>Superviseur</td><td>Voir abonnés, factures, paiements, grille ; imprimer factures et reçus ; créer, confirmer et annuler les ordres de coupure/remise.</td></tr>
        <tr><td>Facturier</td><td>Grille tarifaire, abonnés, importation, facturation, impression des factures ; créer et annuler des ordres.</td></tr>
        <tr><td>Caissier</td><td>Encaisser les paiements, imprimer les reçus ; consulter abonnés et factures.</td></tr>
        <tr><td>Technicien</td><td>Voir et confirmer les ordres de coupure/remise sur le terrain.</td></tr>
      </tbody>
    </table></div>
    <p class="mb-0"><strong>Première connexion</strong> : utilisateur <code>admin</code>, mot de passe <code>ChangeMe123!</code> — à changer immédiatement dans « Mon compte ». Le journal d'activités (menu Utilisateurs) garde la trace de qui a fait quoi.</p>
  </div>
</details>

<details class="doc-section" id="maintenance">
  <summary>7. Sauvegarde, mise à jour et dépannage</summary>
  <div class="doc-body">
    <h6>Sauvegarde (à faire régulièrement)</h6>
    <p>Ouvrez <code>http://localhost/phpmyadmin</code> → base <code>cre_seko_db</code> → Exporter → Exécuter. Conservez le fichier .sql sur une clé USB.</p>
    <h6>Mettre à jour l'application</h6>
    <p>Faites d'abord une sauvegarde, puis copiez le dossier <code>cre-seko</code> par-dessus <code>C:\xampp\htdocs\cre-seko</code> (remplacer). Vos données sont dans MySQL : elles ne sont pas effacées. Si vous avez modifié <code>config/database.php</code>, gardez votre ancien fichier.</p>
    <h6>Maintenance : sauvegarde et effacement des données (administrateur)</h6>
    <p>Le menu <strong>Maintenance</strong> permet de télécharger une sauvegarde complète (.sql) et d'<strong>effacer définitivement</strong> les données (« data reset ») : soit les opérations seulement (factures, paiements, coupures), soit aussi les abonnés, soit tout y compris la grille tarifaire. Les utilisateurs et le journal sont toujours conservés. L'effacement demande une sauvegarde cochée, le mot EFFACER et votre mot de passe. Pour restaurer une sauvegarde : phpMyAdmin → base <code>cre_seko_db</code> → Importer.</p>
    <h6>Si ça ne marche pas</h6>
    <ul>
      <li>« Connexion MySQL impossible » : démarrez MySQL dans XAMPP.</li>
      <li>Page introuvable : le dossier doit être exactement <code>C:\xampp\htdocs\cre-seko\</code>.</li>
      <li>Apache ne démarre pas : le port 80 est pris (Skype, IIS) ; changez le port dans XAMPP.</li>
      <li>Page sans mise en forme : pas d'Internet (la mise en forme est chargée en ligne), mais l'application fonctionne.</li>
      <li>Mot de passe oublié : un autre administrateur le réinitialise dans le menu Utilisateurs. S'il n'y en a pas, ouvrez phpMyAdmin → base <code>cre_seko_db</code> → onglet SQL et exécutez <code>UPDATE utilisateurs SET password_hash='' WHERE username='admin';</code> puis rechargez l'application : le mot de passe redevient <code>ChangeMe123!</code> (changez-le aussitôt).</li>
      <li>Facture ou reçu coupé à l'impression : vérifiez A4, Portrait, marges « Par défaut », échelle 100 %.</li>
    </ul>
    <p class="mb-0">Ne pas exposer l'application sur Internet.</p>
  </div>
</details>

<details class="doc-section" id="telephone">
  <summary>8. Installer l'application sur le téléphone</summary>
  <div class="doc-body">
    <p>Le téléphone et l'ordinateur (où tourne XAMPP) doivent être sur le <strong>même Wi-Fi</strong>. Trouvez l'adresse IP du PC (commande <code>ipconfig</code>, ligne « Adresse IPv4 », par exemple 192.168.1.10).</p>
    <p>Sur le téléphone, ouvrez Chrome et allez à <code>http://192.168.1.10/cre-seko</code>, puis menu ⋮ → <strong>Ajouter à l'écran d'accueil</strong>. L'icône CRE-SEKO apparaît et l'application s'ouvre en plein écran.</p>
    <p>Si la page ne s'ouvre pas : autorisez Apache dans le pare-feu Windows (réseau privé). Une fois l'application en ligne avec HTTPS, Chrome proposera le bouton « Installer l'application » complet.</p>
    <p>Les données restent sur le serveur : sans connexion au serveur, un message « Connexion impossible » s'affiche.</p>
  </div>
</details>

<script>
  (function () {
    function openHash() { var d = location.hash ? document.querySelector(location.hash) : null; if (d && d.tagName === 'DETAILS') { d.open = true; d.scrollIntoView(); } }
    openHash(); window.addEventListener('hashchange', openHash);
  })();
</script>
