<?php
declare(strict_types=1);

/** Styles communs aux pages imprimables (facture et reçu) : 2 documents A5 paysage empilés par feuille A4. */
function printCss(): string {
    return <<<'CSS'
    @page { size: A4 portrait; margin: 10mm; }
    * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    body { margin: 0; background: #e9edf3; font-family: Arial, Helvetica, sans-serif; color: #0b2f7a; }
    .toolbar { padding: 12px 18px; background: #10243e; color: #fff; font-size: 14px; }
    .toolbar button { background: #55c2a4; border: 0; padding: 8px 18px; font-weight: bold; border-radius: 6px; cursor: pointer; margin-right: 12px; }
    .sheet { width: 190mm; height: 275mm; margin: 12px auto; background: #fff; page-break-after: always; overflow: hidden; }
    .slot { width: 190mm; height: 136mm; }
    .sep { height: 0; border-top: 0.3mm dashed #2a58b5; margin: 0 0 1mm; }

    .frame { width: 190mm; height: 134mm; border: 0.9mm solid #0b3fa8; padding: 0.9mm; }
    .doc { position: relative; width: 100%; height: 100%; border: 0.4mm solid #0b3fa8; padding: 3mm 5mm 0 5mm; font-size: 9.4pt; }
    .head { width: 100%; border-collapse: collapse; }
    .head td { vertical-align: middle; padding: 0; }
    .head .logo { width: 34mm; }
    .head .logo img { width: 30mm; display: block; }
    .head .mid { text-align: center; }
    .head .sk { width: 52mm; text-align: right; }
    .head .sk img { width: 48mm; }
    .nom { font-size: 15pt; font-weight: bold; margin-bottom: 1mm; }
    .contact { font-size: 7.4pt; line-height: 1.45; color: #0b2f7a; text-align: left; display: inline-block; }
    .titre { background: #0b3fa8; color: #fff; text-align: center; font-weight: bold; font-size: 11.5pt; padding: 2.2mm 1mm; border-radius: 3mm; margin-top: 2.5mm; }

    .cols { width: 100%; border-collapse: collapse; margin-top: 3.5mm; table-layout: fixed; }
    .cols > tbody > tr > td { vertical-align: top; padding: 0; }
    .cols td.g { width: 88mm; padding-right: 4mm; }
    .champs { width: 100%; border-collapse: collapse; }
    .champs td { padding: 0.9mm 0; font-size: 9.4pt; color: #111; }
    .champs td.k { width: 30mm; color: #0b3fa8; font-weight: bold; font-size: 9.6pt; }
    .champs td.s { width: 3mm; color: #0b3fa8; }
    .montants { width: 100%; border-collapse: collapse; border: 0.5mm solid #0b3fa8; }
    .montants td { border: 0.3mm solid #0b3fa8; padding: 1.7mm 2mm; font-size: 9.6pt; color: #111; }
    .montants td.r { text-align: right; width: 40mm; }
    .montants tr.th td { background: #0b3fa8; color: #fff; font-weight: bold; }
    .montants tr.tot td { background: #cfe0f8; font-weight: bold; font-size: 10.6pt; color: #0b2f7a; }
    .montants small { font-size: 6.5pt; color: #444; }
    .lettres { border: 0.5mm solid #0b3fa8; border-radius: 2mm; margin-top: 3.5mm; overflow: hidden; text-align: center; }
    .lt { background: #0b3fa8; color: #fff; font-weight: bold; font-size: 9.2pt; padding: 1.1mm 0; }
    .lv { background: #eef4fd; font-style: italic; font-size: 10.6pt; padding: 2.4mm 1mm; color: #111; }
    .bas { width: 100%; border-collapse: collapse; margin-top: 3mm; }
    .bas td { vertical-align: top; font-size: 9.2pt; color: #111; padding: 0; line-height: 1.55; }
    .cachet-cell { text-align: right; width: 50mm; }
    .cachet { display: inline-block; border: 0.5mm solid #1f46b8; border-radius: 2mm; color: #1f46b8; text-align: center; font-size: 8.4pt; line-height: 1.2; padding: 1.6mm 2.6mm; transform: rotate(-6deg); }
    .cachet b { font-size: 10.5pt; }
    .pied { position: absolute; left: 3mm; right: 3mm; bottom: 0; background: #0b3fa8; color: #fff; text-align: center; font-style: italic; font-weight: bold; font-size: 10pt; padding: 2.4mm 0; border-radius: 7mm 7mm 0 0; }

    @media print {
      body { background: #fff; }
      .toolbar { display: none; }
      .sheet { margin: 0; }
    }
CSS;
}

/** En-tête commun : logos CRE et SEKO, nom de la société, coordonnées. */
function printHead(): void { ?>
      <table class="head"><tr>
        <td class="logo"><img src="assets/logo-cre.png" alt="CRE"></td>
        <td class="mid"><div class="nom">CRE-SEKO S.A.R.L</div>
          <div class="contact">
            <div>&#9679; Siège social : KAMITUGA, Territoire de Mwenga, Sud-Kivu</div>
            <div>&#9679; Tél. : +243 995 167 222 / +243 814 560 789</div>
            <div>&#9679; E-mail : creseko.kamituga@cd.co</div>
          </div></td>
        <td class="sk"><img src="assets/logo-seko.png" alt="SEKO"></td>
      </tr></table>
<?php }

/** Libellés « Catégorie » et « Usage » d'une ligne (facture ou reçu). */
function categorieEtUsage(array $r): array {
    $type = trim((string)($r['type_categorie'] ?? ''));
    return [
        $type !== '' ? $type : (string)$r['categorie_nom'],
        $type !== '' ? (string)$r['categorie_nom'] : trim((string)($r['cat_description'] ?? '')),
    ];
}

function adresseAbonne(array $r): string {
    $av = trim((string)($r['avenue'] ?? ''));
    return trim((string)($r['quartier'] ?? '')) . ($av !== '' ? ', ' . $av : '');
}
