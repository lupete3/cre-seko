<?php
declare(strict_types=1);

/** Échappe une valeur pour l'affichage HTML. */
function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

/** Formate un montant en franc congolais. */
function money($n): string { return number_format((float)$n, 0, ',', ' ') . ' FC'; }

/** Inclut un fichier de vue avec ses variables. */
function render(string $file, array $vars = []): void {
    extract($vars, EXTR_SKIP);
    require __DIR__ . '/../views/' . $file . '.php';
}

function redirect(string $url): void { header('Location: ' . $url); exit; }

/** Numéro de page demandé (≥ 1). */
function pageParam(): int { return max(1, (int)($_GET['page'] ?? 1)); }

/** Requête paginée : retourne [lignes, total, nb de pages, page courante]. */
function pagedQuery(PDO $pdo, string $select, string $fromWhere, array $args, string $order, int $page, int $per = 50): array {
    $c = $pdo->prepare("SELECT COUNT(*) FROM $fromWhere");
    $c->execute($args);
    $total = (int)$c->fetchColumn();
    $pages = max(1, (int)ceil($total / $per));
    $page  = min($page, $pages);
    $off   = ($page - 1) * $per;
    $s = $pdo->prepare("SELECT $select FROM $fromWhere ORDER BY $order LIMIT $per OFFSET $off");
    $s->execute($args);
    return [$s->fetchAll(), $total, $pages, $page];
}

/** Barre de pagination (précédent / suivant) qui conserve les filtres. */
function renderPager(string $view, int $page, int $pages, int $total, array $params = []): void {
    $params = array_filter($params, fn($v) => $v !== '' && $v !== null);
    $link = fn(int $p) => '?' . http_build_query(array_merge(['view' => $view], $params, ['page' => $p]));
    $btn = function (string $label, int $target, bool $enabled) use ($link): string {
        return $enabled
            ? '<a class="btn btn-sm btn-outline-secondary" href="' . h($link($target)) . '">' . $label . '</a>'
            : '<span class="btn btn-sm btn-outline-secondary disabled">' . $label . '</span>';
    };
    echo '<div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">'
       . '<small class="text-secondary">' . number_format($total, 0, ',', ' ') . ' résultat(s) · page ' . $page . ' / ' . $pages . '</small>'
       . '<div class="btn-group">'
       . $btn('« Première', 1, $page > 1) . $btn('‹ Précédente', $page - 1, $page > 1)
       . $btn('Suivante ›', $page + 1, $page < $pages) . $btn('Dernière »', $pages, $page < $pages)
       . '</div></div>';
}

/** Code de base d'un code consommateur : A/a1/0001B devient A/a1/0001. */
function baseCode(string $code): string {
    return preg_match('~^(.+/\d+)[A-Za-z]$~u', $code, $m) ? $m[1] : $code;
}

/** Prochain code d'usage libre pour un abonné : A/a1/0001A, puis 0001B, 0001C... */
function nextUsageCode(PDO $pdo, string $code): string {
    $base = baseCode($code);
    $s = $pdo->prepare("SELECT code_consommateur FROM abonnes WHERE code_consommateur LIKE ?");
    $s->execute([addcslashes($base, '%_\\') . '%']);
    $used = [];
    foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $c) {
        if (strcasecmp(baseCode($c), $base) !== 0) continue;
        $used[baseCode($c) === $c ? 'A' : strtoupper(substr($c, -1))] = true;   // un code sans lettre compte comme « A »
    }
    foreach (range('A', 'Z') as $letter) {
        if (!isset($used[$letter])) return $base . $letter;
    }
    throw new RuntimeException('Plus de lettre disponible pour ce code de base.');
}

/* ===== Facture imprimable (original + souche) ===== */

const DELAI_PAIEMENT_JOURS = 7;

/** Nombre entier (0 à 999 999 999 999) écrit en lettres françaises. */
function nombreEnLettres(int $n): string {
    if ($n === 0) return 'zéro';
    $u = ['', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf', 'dix', 'onze', 'douze',
          'treize', 'quatorze', 'quinze', 'seize', 'dix-sept', 'dix-huit', 'dix-neuf'];
    $d = [2 => 'vingt', 3 => 'trente', 4 => 'quarante', 5 => 'cinquante', 6 => 'soixante'];

    // 0 à 99 ; $fin = true si ce groupe termine le nombre (accord de « quatre-vingts »)
    $deuxChiffres = function (int $x, bool $fin) use ($u, $d): string {
        if ($x < 20) return $u[$x];
        $diz = intdiv($x, 10); $uni = $x % 10;
        if ($diz <= 6) {
            if ($uni === 0) return $d[$diz];
            return $d[$diz] . ($uni === 1 ? ' et un' : '-' . $u[$uni]);
        }
        if ($diz === 7) return 'soixante' . ($uni === 1 ? ' et ' : '-') . $u[10 + $uni];
        if ($diz === 8) return $uni === 0 ? 'quatre-vingt' . ($fin ? 's' : '') : 'quatre-vingt-' . $u[$uni];
        return 'quatre-vingt-' . $u[10 + $uni];
    };
    // 0 à 999
    $troisChiffres = function (int $x, bool $fin) use ($u, $deuxChiffres): string {
        $c = intdiv($x, 100); $r = $x % 100;
        $t = '';
        if ($c > 0) {
            $t = ($c === 1 ? '' : $u[$c] . ' ') . 'cent' . (($c > 1 && $r === 0 && $fin) ? 's' : '');
        }
        if ($r > 0) $t .= ($t !== '' ? ' ' : '') . $deuxChiffres($r, $fin);
        return $t;
    };

    $parts = [];
    $milliards = intdiv($n, 1000000000);
    $millions  = intdiv($n % 1000000000, 1000000);
    $milliers  = intdiv($n % 1000000, 1000);
    $reste     = $n % 1000;

    if ($milliards) $parts[] = $troisChiffres($milliards, false) . ' milliard' . ($milliards > 1 ? 's' : '');
    if ($millions)  $parts[] = $troisChiffres($millions, false) . ' million' . ($millions > 1 ? 's' : '');
    if ($milliers)  $parts[] = ($milliers === 1 ? '' : $troisChiffres($milliers, false) . ' ') . 'mille';
    if ($reste)     $parts[] = $troisChiffres($reste, true);
    return implode(' ', $parts);
}

/** Montant en toutes lettres, ex. « Un Million de Francs Congolais ». */
function montantEnLettres($amount): string {
    $n = (int)round((float)$amount);
    $txt = nombreEnLettres($n);
    // « de » devant Francs si le nombre se termine par million(s) ou milliard(s)
    $de = ($n > 0 && $n % 1000000 === 0) ? ' de' : '';
    $full = $txt . $de . ' ' . ($n > 1 ? 'francs' : 'franc') . ' congolais';
    // Majuscule à chaque mot, sauf « de » (comme sur le modèle)
    return implode(' ', array_map(fn($w) => $w === 'de' ? $w : implode('-', array_map(fn($p) => mb_convert_case($p, MB_CASE_TITLE, 'UTF-8'), explode('-', $w))), explode(' ', $full)));
}

/** Date AAAA-MM-JJ → JJ/MM/AAAA. */
function dateFr(?string $d): string { return $d ? date('d/m/Y', strtotime($d)) : ''; }

/** Période AAAA-MM → « NOVEMBRE 2026 ». */
function periodeEnLettres(string $p): string {
    if ($p === PERIODE_REPORT) return 'DETTE ANTÉRIEURE';
    $mois = ['01' => 'JANVIER', '02' => 'FÉVRIER', '03' => 'MARS', '04' => 'AVRIL', '05' => 'MAI', '06' => 'JUIN',
             '07' => 'JUILLET', '08' => 'AOÛT', '09' => 'SEPTEMBRE', '10' => 'OCTOBRE', '11' => 'NOVEMBRE', '12' => 'DÉCEMBRE'];
    return ($mois[substr($p, 5, 2)] ?? $p) . ' ' . substr($p, 0, 4);
}

/** Montant en lettres en phrase : « Vingt-cinq mille francs congolais ». */
function montantEnLettresPhrase($amount): string {
    $n = (int)round((float)$amount);
    $de = ($n > 0 && $n % 1000000 === 0) ? ' de' : '';
    $t = nombreEnLettres($n) . $de . ' ' . ($n > 1 ? 'francs' : 'franc') . ' congolais';
    return mb_strtoupper(mb_substr($t, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($t, 1, null, 'UTF-8');
}

/** Montant avec point comme séparateur de milliers : « 25.000 FC ». */
function moneyPoints($n): string { return number_format((float)$n, 0, ',', '.') . ' FC'; }

/** Période réservée à la « facture de report » : la dette antérieure reprise à l'ouverture de l'application. */
const PERIODE_REPORT = '0000-00';

/** Libellé d'une période pour l'écran (la facture de report s'affiche « Dette antérieure »). */
function periodeLibelle(string $p): string { return $p === PERIODE_REPORT ? 'Dette antérieure' : $p; }

/** Lit un montant en FC saisi à la main ou venant d'Excel (« 25000 », « 25 000 », « 25.000 », « 25 000 FC »). null si illisible. */
function parseMontantFc(string $raw): ?int {
    $t = preg_replace('/(FC|CDF)$/iu', '', str_replace(["\xC2\xA0", ' '], '', trim($raw)));
    if ($t === '') return 0;
    if (preg_match('~^\d+([.,]0{1,2})?$~', $t)) return (int)preg_replace('~[.,].*$~', '', $t);
    if (preg_match('~^\d{1,3}([.,]\d{3})+$~', $t)) return (int)str_replace(['.', ','], '', $t);
    return null;
}
