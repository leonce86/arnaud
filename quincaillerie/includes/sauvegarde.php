<?php
/**
 * Génération des sauvegardes : export SQL en pur PHP (sans mysqldump, souvent
 * indisponible en hébergement mutualisé) et rapport PDF via FPDF.
 */

/**
 * Convertit une chaîne UTF-8 vers le Latin-1 attendu par FPDF.
 * Remplace utf8_decode(), déprécié en PHP 8.2 et supprimé en PHP 9.
 */
function versLatin1(?string $texte): string {
    return mb_convert_encoding((string)$texte, 'ISO-8859-1', 'UTF-8');
}

/** Dump SQL complet de la base (structure + données). */
function genererDumpSQL(PDO $pdo): string {
    $sql  = "-- Sauvegarde de la base 'quincaillerie'\n";
    $sql .= "-- Générée le " . date('d/m/Y à H:i:s') . "\n\n";
    $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

    foreach ($tables as $table) {
        // Structure
        $creation = $pdo->query("SHOW CREATE TABLE `$table`")->fetch();
        $sql .= "DROP TABLE IF EXISTS `$table`;\n";
        $sql .= $creation['Create Table'] . ";\n\n";

        // Données, écrites par paquets de 200 lignes : une seule instruction
        // INSERT géante dépassait la limite max_allowed_packet de MySQL à la
        // restauration dès que le catalogue devenait important.
        $requete = $pdo->query("SELECT * FROM `$table`");
        $paquet  = [];
        $entete  = null;

        while ($ligne = $requete->fetch(PDO::FETCH_ASSOC)) {
            $entete ??= "INSERT INTO `$table` (`" . implode('`,`', array_keys($ligne)) . "`) VALUES\n";

            $valeurs = array_map(
                static fn ($v) => $v === null ? 'NULL' : $pdo->quote((string)$v),
                array_values($ligne)
            );
            $paquet[] = '(' . implode(',', $valeurs) . ')';

            if (count($paquet) >= 200) {
                $sql .= $entete . implode(",\n", $paquet) . ";\n\n";
                $paquet = [];
            }
        }
        if ($paquet) {
            $sql .= $entete . implode(",\n", $paquet) . ";\n\n";
        }
    }

    $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
    return $sql;
}

/**
 * Découpe un dump SQL en instructions exécutables.
 *
 * Le découpage précédent (preg_split sur « ; » suivi d'un saut de ligne)
 * coupait au milieu d'une valeur contenant un point-virgule en fin de ligne.
 * On parcourt ici le texte en tenant compte des chaînes et des commentaires.
 *
 * @return string[]
 */
function decouperInstructionsSql(string $sql): array {
    $instructions = [];
    $courante     = '';
    $delimiteur   = null;  // ' ou " quand on est à l'intérieur d'une chaîne
    $longueur     = strlen($sql);

    for ($i = 0; $i < $longueur; $i++) {
        $c = $sql[$i];

        if ($delimiteur !== null) {
            $courante .= $c;
            if ($c === '\\' && $i + 1 < $longueur) {
                $courante .= $sql[++$i];  // caractère échappé
            } elseif ($c === $delimiteur) {
                $delimiteur = null;
            }
            continue;
        }

        // Commentaire « -- » en début de ligne : ignoré jusqu'au saut de ligne
        if ($courante === '' && $c === '-' && substr($sql, $i, 2) === '--') {
            $fin = strpos($sql, "\n", $i);
            if ($fin === false) {
                break;
            }
            $i = $fin;
            continue;
        }

        if ($c === "'" || $c === '"') {
            $delimiteur = $c;
            $courante  .= $c;
            continue;
        }

        if ($c === ';') {
            if (trim($courante) !== '') {
                $instructions[] = trim($courante);
            }
            $courante = '';
            continue;
        }

        $courante .= $c;
    }

    if (trim($courante) !== '') {
        $instructions[] = trim($courante);
    }
    return $instructions;
}

/** Rapport PDF : stock, résumé du mois et dépenses. */
function genererRapportPDF(PDO $pdo, string $cheminSortie): void {
    require_once __DIR__ . '/../vendor/fpdf/fpdf.php';

    $pdf = new FPDF();
    $pdf->AddPage();
    $pdf->SetFont('Helvetica', 'B', 16);
    $pdf->Cell(0, 10, versLatin1('Rapport de sauvegarde - Quincaillerie'), 0, 1, 'C');
    $pdf->SetFont('Helvetica', '', 10);
    $pdf->Cell(0, 8, versLatin1('Généré le ' . date('d/m/Y à H:i')), 0, 1, 'C');
    $pdf->Ln(6);

    // --- Résumé général ---
    $nbProduits      = $pdo->query("SELECT COUNT(*) FROM produits WHERE supprime=0")->fetchColumn();
    $nbCategories    = $pdo->query("SELECT COUNT(*) FROM categories WHERE supprime=0")->fetchColumn();
    $totalVentesMois = $pdo->query("SELECT COALESCE(SUM(total),0) FROM ventes WHERE YEAR(date_vente)=YEAR(CURDATE()) AND MONTH(date_vente)=MONTH(CURDATE())")->fetchColumn();
    $valeurStock     = $pdo->query("SELECT COALESCE(SUM(quantite * prix_vente),0) FROM produits WHERE supprime=0")->fetchColumn();

    $pdf->SetFont('Helvetica', 'B', 12);
    $pdf->Cell(0, 8, versLatin1('Résumé général'), 0, 1);
    $pdf->SetFont('Helvetica', '', 10);
    $pdf->Cell(0, 7, versLatin1("Articles en stock : $nbProduits"), 0, 1);
    $pdf->Cell(0, 7, versLatin1("Catégories : $nbCategories"), 0, 1);
    $pdf->Cell(0, 7, versLatin1('Valeur du stock : ' . number_format((float)$valeurStock, 0, ',', ' ') . ' F CFA'), 0, 1);
    $pdf->Cell(0, 7, versLatin1('Ventes du mois : ' . number_format((float)$totalVentesMois, 0, ',', ' ') . ' F CFA'), 0, 1);
    $pdf->Ln(6);

    // --- Liste du stock ---
    $pdf->SetFont('Helvetica', 'B', 12);
    $pdf->Cell(0, 8, versLatin1('Matériel disponible'), 0, 1);

    $entete = static function (FPDF $pdf): void {
        $pdf->SetFont('Helvetica', 'B', 9);
        $pdf->Cell(90, 7, versLatin1('Article'), 1);
        $pdf->Cell(50, 7, versLatin1('Catégorie'), 1);
        $pdf->Cell(25, 7, versLatin1('Qté'), 1, 0, 'C');
        $pdf->Cell(25, 7, 'Prix', 1, 1, 'C');
        $pdf->SetFont('Helvetica', '', 9);
    };
    $entete($pdf);

    $stmt = $pdo->query(
        "SELECT p.nom, c.nom AS cat, p.quantite, p.prix_vente
           FROM produits p LEFT JOIN categories c ON c.id = p.categorie_id
          WHERE p.supprime = 0 ORDER BY p.nom"
    );
    foreach ($stmt as $row) {
        if ($pdf->GetY() > 265) {
            $pdf->AddPage();
            // L'en-tête du tableau était perdu sur les pages suivantes.
            $entete($pdf);
        }
        $pdf->Cell(90, 6, versLatin1(mb_substr($row['nom'], 0, 40)), 1);
        $pdf->Cell(50, 6, versLatin1(mb_substr($row['cat'] ?? '-', 0, 25)), 1);
        $pdf->Cell(25, 6, (string)$row['quantite'], 1, 0, 'C');
        $pdf->Cell(25, 6, number_format((float)$row['prix_vente'], 0, ',', ' '), 1, 1, 'C');
    }

    $pdf->Output('F', $cheminSortie);
}
