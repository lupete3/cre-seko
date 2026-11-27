<?php
/** Reçu de paiement (modèle CRE-SEKO, format 2:1). Imprimé en haut de la feuille A4. */
require_once __DIR__ . '/../includes/print_common.php';
?><!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title>Reçu — CRE-SEKO</title>
  <style>
<?= printCss() ?>
    .recu { width: 190mm; height: 92mm; border: 0.3mm solid #c3d1ee; padding: 2mm 5mm 0; color: #111; position: relative; }
    .recu table { border-collapse: collapse; }
    .rh { width: 100%; }
    .rh td { vertical-align: middle; padding: 0; }
    .rh .lg { width: 40mm; border-right: 0.3mm solid #0b3fa8; padding-right: 3mm; }
    .rh .lg img { width: 33mm; display: block; }
    .rh .ct { text-align: center; color: #0b3fa8; }
    .rh .ct .n { font-size: 27pt; font-weight: bold; line-height: 1; }
    .rh .ct .s { font-size: 9.4pt; margin-top: 1.5mm; }
    .rh .kt { width: 36mm; text-align: right; vertical-align: top; }
    .kt span { display: inline-block; border: 0.35mm solid #0b3fa8; border-radius: 2mm; color: #0b3fa8; font-size: 12pt; padding: 1.2mm 5mm; }
    .ligne { border-top: 0.45mm solid #0b3fa8; margin: 1.5mm 0 2.5mm; }
    .rn { width: 100%; }
    .rn td { vertical-align: middle; padding: 0; }
    .pill { display: inline-block; background: #0b3fa8; color: #fff; font-weight: bold; border-radius: 2.4mm; }
    .rn .p1 { font-size: 15pt; padding: 1.3mm 5mm; }
    .rn .num { font-size: 21pt; font-weight: bold; padding-left: 5mm; }
    .rn .dt { text-align: right; font-size: 11.5pt; }
    .champ { width: 100%; margin-top: 1.5mm; }
    .champ td { vertical-align: bottom; padding: 0; font-size: 11.5pt; }
    .champ td.k { white-space: nowrap; width: 1%; padding-right: 1mm; }
    .champ td.v { border-bottom: 0.35mm dotted #111; padding-left: 2mm; }
    .tirets { border-top: 0.4mm dashed #0b3fa8; margin: 2.5mm 0 1.5mm; }
    .rb { width: 100%; }
    .rb td { vertical-align: top; padding: 0; }
    .rb .cach { width: 31mm; }
    .rb .cach img { width: 27mm; display: block; }
    .rb .mil { padding-left: 2mm; }
    .rb .p2 { font-size: 14pt; padding: 1.4mm 5mm; }
    .rb .mt { font-size: 19pt; font-weight: bold; padding-left: 5mm; white-space: nowrap; }
    .merci { font-style: italic; font-size: 11.5pt; margin-top: 3mm; padding-bottom: 1.6mm; border-bottom: 0.5mm solid #0b3fa8; border-radius: 0 0 60% 0; display: inline-block; padding-right: 16mm; }
    .rb .cais { width: 52mm; text-align: center; font-size: 11.5pt; padding-top: 4mm; }
    .rb .cais .tr { border-top: 0.35mm solid #111; margin-top: 9mm; font-size: 9pt; padding-top: 0.6mm; }
  </style>
</head>
<body>
<div class="toolbar">
  <button onclick="window.print()">Imprimer</button>
  Reçu de paiement · papier A4, portrait, marges « Par défaut », échelle 100 %. Le reçu occupe un tiers de la feuille, en haut, dans les marges.
</div>
<?php if (!$r): ?>
  <p style="padding:20px">Reçu introuvable.</p>
<?php else:
    $montant = (float)$r['montant'];
    $quand   = strtotime((string)$r['date_paiement']);
    $numero  = (int)$r['id'] . '/' . date('Y', $quand);
    $solde   = max(0.0, (float)$r['tarif_applique'] - (float)$r['cumul']);
    $motif   = ($r['periode'] === PERIODE_REPORT ? 'Paiement dette antérieure' : 'Paiement facture électricité ' . periodeEnLettres($r['periode'])) . ' (' . $r['code_consommateur'] . ')'
             . ($solde > 0 ? ' — solde restant ' . moneyPoints($solde) : '');
?>
<div class="sheet">
  <div class="recu">
    <table class="rh"><tr>
      <td class="lg"><img src="assets/logo-recu.png" alt="CRE-SEKO"></td>
      <td class="ct"><div class="n">CRE-SEKO</div><div class="s">Siège : concession des Ateliers ex-Sonink à Kamituga</div></td>
      <td class="kt"><span>Kamituga</span></td>
    </tr></table>
    <div class="ligne"></div>

    <table class="rn"><tr>
      <td style="width:1%;white-space:nowrap"><span class="pill p1">Reçu N° :</span></td>
      <td class="num"><?= h($numero) ?></td>
      <td class="dt">Date : <?= h(date('d/m/Y', $quand)) ?></td>
    </tr></table>

    <table class="champ"><tr><td class="k">Reçu de :</td><td class="v"><?= h(mb_strtoupper($r['nom_complet'], 'UTF-8')) ?></td></tr></table>
    <table class="champ"><tr><td class="k">Montant (en lettres) :</td><td class="v"><?= h(montantEnLettresPhrase($montant)) ?></td></tr></table>
    <table class="champ"><tr><td class="k">Motif :</td><td class="v"><?= h($motif) ?></td></tr></table>

    <div class="tirets"></div>

    <table class="rb"><tr>
      <td class="cach"><img src="assets/cachet-cre-seko.png" alt="Cachet CRE-SEKO KAMITUGA"></td>
      <td class="mil">
        <table><tr><td style="white-space:nowrap"><span class="pill p2">Montant perçu :</span></td><td class="mt"><?= h(moneyPoints($montant)) ?></td></tr></table>
        <div class="merci">Merci pour votre confiance !</div>
      </td>
      <td class="cais">Le Caissier,<div class="tr"><?= h($r['caissier'] ?? '') ?></div></td>
    </tr></table>
  </div>
</div>
<?php endif; ?>
</body>
</html>
