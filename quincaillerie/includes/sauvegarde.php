<?php
/**
 * Génère un dump SQL complet de la base (structure + données) en pur PHP,
 * sans dépendre de la commande mysqldump (utile sur hébergement mutualisé).
 */
function genererDumpSQL(PDO $pdo): string {
    $sql = "-- Sauvegarde automatique de la base 'quincaillerie'\n";
    $sql .= "-- Générée le " . date('d/m/Y à H:i:s') . "\n\n";
    $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

    foreach ($tables as $table) {
        // Structure
        $creation = $pdo->query("SHOW CREATE TABLE `$table`")->fetch();
        $sql .= "DROP TABLE IF EXISTS `$table`;\n";
        $sql .= $creation['Create Table'] . ";\n\n";

        // Données
        $lignes = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
        if ($lignes) {
            $colonnes = array_keys($lignes[0]);
            $sql .= "INSERT INTO `$table` (`" . implode('`,`', $colonnes) . "`) VALUES\n";
            $valeurs = [];
            foreach ($lignes as $ligne) {
                $vals = array_map(function ($v) use ($pdo) {
                    if ($v === null) return 'NULL';
                    return $pdo->quote($v);
                }, array_values($ligne));
                $valeurs[] = "(" . implode(',', $vals) . ")";
            }
            $sql .= implode(",\n", $valeurs) . ";\n\n";
        }
    }

    $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
    return $sql;
}

/**
 * Génère un rapport PDF résumant l'état de la quincaillerie
 * (stock, ventes récentes, dépenses) à l'aide de la librairie FPDF.
 */
function genererRapportPDF(PDO $pdo, string $cheminSortie): void {
    require_once __DIR__ . '/../vendor/fpdf/fpdf.php';

    $pdf = new FPDF();
    $pdf->AddPage();
    $pdf->SetFont('Helvetica', 'B', 16);
    $pdf->Cell(0, 10, utf8_decode('Rapport de sauvegarde - Quincaillerie'), 0, 1, 'C');
    $pdf->SetFont('Helvetica', '', 10);
    $pdf->Cell(0, 8, utf8_decode('Généré le ' . date('d/m/Y à H:i')), 0, 1, 'C');
    $pdf->Ln(6);

    // --- Résumé général ---
    $nbProduits = $pdo->query("SELECT COUNT(*) FROM produits WHERE supprime=0")->fetchColumn();
    $nbCategories = $pdo->query("SELECT COUNT(*) FROM categories WHERE supprime=0")->fetchColumn();
    $totalVentesMois = $pdo->query("SELECT COALESCE(SUM(total),0) FROM ventes WHERE YEAR(date_vente)=YEAR(CURDATE()) AND MONTH(date_vente)=MONTH(CURDATE())")->fetchColumn();

    $pdf->SetFont('Helvetica', 'B', 12);
    $pdf->Cell(0, 8, utf8_decode('Résumé général'), 0, 1);
    $pdf->SetFont('Helvetica', '', 10);
    $pdf->Cell(0, 7, utf8_decode("Articles en stock : $nbProduits"), 0, 1);
    $pdf->Cell(0, 7, utf8_decode("Catégories : $nbCategories"), 0, 1);
    $pdf->Cell(0, 7, utf8_decode("Ventes du mois : " . number_format($totalVentesMois, 0, ',', ' ') . " F CFA"), 0, 1);
    $pdf->Ln(6);

    // --- Liste du stock ---
    $pdf->SetFont('Helvetica', 'B', 12);
    $pdf->Cell(0, 8, utf8_decode('Matériel disponible'), 0, 1);
    $pdf->SetFont('Helvetica', 'B', 9);
    $pdf->Cell(90, 7, utf8_decode('Article'), 1);
    $pdf->Cell(50, 7, utf8_decode('Catégorie'), 1);
    $pdf->Cell(25, 7, 'Qté', 1, 0, 'C');
    $pdf->Cell(25, 7, 'Prix', 1, 1, 'C');

    $pdf->SetFont('Helvetica', '', 9);
    $stmt = $pdo->query("SELECT p.nom, c.nom AS cat, p.quantite, p.prix_vente FROM produits p LEFT JOIN categories c ON c.id=p.categorie_id WHERE p.supprime=0 ORDER BY p.nom");
    foreach ($stmt as $row) {
        if ($pdf->GetY() > 270) { $pdf->AddPage(); }
        $pdf->Cell(90, 6, utf8_decode(mb_substr($row['nom'], 0, 40)), 1);
        $pdf->Cell(50, 6, utf8_decode(mb_substr($row['cat'] ?? '-', 0, 25)), 1);
        $pdf->Cell(25, 6, $row['quantite'], 1, 0, 'C');
        $pdf->Cell(25, 6, number_format($row['prix_vente'], 0, ',', ' '), 1, 1, 'C');
    }

    $pdf->Output('F', $cheminSortie);
}
