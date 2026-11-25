<?php
/** Facture de consommation : 2 factures (A5 paysage) empilées par feuille A4, sans souche. */
require_once __DIR__ . '/../includes/print_common.php';

$facture = function (array $f): void {
    $forfait = (float)$f['tarif_applique'];
    $dette   = max(0.0, (float)$f['dette_anterieure']);
    $total   = $forfait + $dette;
    [$categorie, $usage] = categorieEtUsage($f);
    ?>
    <div class="frame"><div class="doc">
      <?php printHead(); ?>
      <div class="titre">FACTURE DE CONSOMMATION D’ÉNERGIE ÉLECTRIQUE</div>

      <table class="cols"><tr>
        <td class="g">
          <table class="champs">
            <tr><td class="k">Nom du Client</td><td class="s">:</td><td><?= h(mb_strtoupper($f['nom_complet'], 'UTF-8')) ?></td></tr>
            <tr><td class="k">N° Codification</td><td class="s">:</td><td><?= h($f['code_consommateur']) ?></td></tr>
            <tr><td class="k">Adresse</td><td class="s">:</td><td><?= h(mb_strtoupper(adresseAbonne($f), 'UTF-8')) ?></td></tr>
            <tr><td class="k">Catégorie</td><td class="s">:</td><td><?= h(mb_strtoupper($categorie, 'UTF-8')) ?></td></tr>
            <tr><td class="k">Usage</td><td class="s">:</td><td><?= h(mb_strtoupper($usage, 'UTF-8')) ?></td></tr>
          </table>
        </td>
        <td>
          <table class="montants">
            <tr class="th"><td>Période</td><td class="r"><?= h(periodeEnLettres($f['periode'])) ?></td></tr>
            <tr><td>Forfait Mensuel<?php if ((int)$f['nombre_unites'] > 1): ?> <small>(<?= (int)$f['nombre_unites'] ?> × <?= h(money($forfait / (int)$f['nombre_unites'])) ?>)</small><?php endif; ?></td><td class="r"><?= h(money($forfait)) ?></td></tr>
            <tr><td>Dette Antérieure</td><td class="r"><?= h(money($dette)) ?></td></tr>
            <tr class="tot"><td>Total à Payer</td><td class="r"><?= h(money($total)) ?></td></tr>
          </table>
        </td>
      </tr></table>

      <div class="lettres"><div class="lt">Montant en toutes lettres</div><div class="lv"><?= h(montantEnLettres($total)) ?></div></div>

      <table class="bas"><tr>
        <td>
          <div>Fait à Kamituga, le <b><i><?= h(dateFr($f['date_emission'])) ?></i></b></div>
          <div>Délai de paiement &nbsp;<b><i><?= DELAI_PAIEMENT_JOURS ?> jours</i></b></div>
        </td>
        <td class="cachet-cell"><div class="cachet">CRE-SEKO S.A.R.L<br><b>KAMITUGA</b></div></td>
      </tr></table>
      <div class="pied">Ensemble pour un service de qualité</div>
    </div></div>
    <?php
};
?><!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title>Factures — CRE-SEKO</title>
  <style><?= printCss() ?></style>
</head>
<body>
<div class="toolbar">
  <button onclick="window.print()">Imprimer</button>
  <?= count($invoices) ?> facture(s) · 2 par feuille A4 (l'une sous l'autre, sans souche).
  Dans la fenêtre d'impression : papier A4, portrait, marges « Par défaut », échelle 100 %.
</div>
<?php if (!$invoices): ?>
  <p style="padding:20px">Aucune facture à imprimer.</p>
<?php endif; ?>
<?php foreach (array_chunk($invoices, 2) as $pair): ?>
  <div class="sheet">
    <div class="slot"><?php $facture($pair[0]); ?></div>
    <?php if (isset($pair[1])): ?>
      <div class="sep"></div>
      <div class="slot"><?php $facture($pair[1]); ?></div>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
</body>
</html>
