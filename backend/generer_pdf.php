<?php
require_once("config/db.php");
require_once '../lib/fpdf/fpdf.php';

if (!isset($_GET['id'])) {
    die("ID de projet manquant.");
}

$id = intval($_GET['id']);

try {
    $stmt = $pdo->prepare("
        SELECT 
            c.nom AS client_nom, c.prenom AS client_prenom, c.email AS client_email, c.telephone AS client_telephone,
            e.nom AS entreprise_nom, e.ville AS entreprise_ville, 
            p.objectifs, p.fonctionnalites, p.contraintes_techniques AS contraintesTechniques, p.logo,
            p.ecole_nom AS ecoleNom, p.ecole_ville AS ecoleVille
        FROM projets p
        JOIN clients c ON p.client_id = c.id
        JOIN entreprises e ON p.entreprise_id = e.id
        WHERE p.id = :id
    ");
    $stmt->execute(['id' => $id]);
    $projet = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$projet) {
        die("Projet introuvable.");
    }

    $pdf = new FPDF();
    $pdf->AddPage();
    $pdf->SetFont('Arial','B',16);
    $pdf->Cell(0,10,'Fiche Projet',0,1,'C');
    $pdf->SetFont('Arial','',12);
    $pdf->Ln(5);

    foreach ($projet as $label => $value) {
        if ($label === "logo") continue;
        $label_formate = ucwords(str_replace("_", " ", $label));
        $pdf->MultiCell(0, 10, utf8_decode("$label_formate : $value"));
    }

    if (!empty($projet['logo'])) {
        $logoPath = '../uploads/' . $projet['logo'];
        if (file_exists($logoPath)) {
            $pdf->Ln(10);
            $pdf->Image($logoPath, 10, $pdf->GetY(), 40);
        }
    }

    $pdf->Output('D', 'fiche_projet_' . $id . '.pdf');
} catch (PDOException $e) {
    die("Erreur de base de données : " . $e->getMessage());
}
?>
