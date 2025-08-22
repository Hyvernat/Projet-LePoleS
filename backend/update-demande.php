<?php

require_once __DIR__ . '/config/db.php';

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

// 1. Récupération de l'ID
$id = $_GET['id'] ?? null;
if (!$id) {
    http_response_code(400);
    echo json_encode(["message" => "ID manquant dans l'URL"]);
    exit;
}

$pdo = getPDO();

try {
    // Récupérer la demande existante
    $stmtOld = $pdo->prepare("SELECT * FROM demandes WHERE id = ?");
    $stmtOld->execute([$id]);
    $oldData = $stmtOld->fetch(PDO::FETCH_ASSOC);

    if (!$oldData) {
        http_response_code(404);
        echo json_encode(["message" => "Demande non trouvée"]);
        exit;
    }

    // 2. Récupérer les champs POST ou garder les valeurs existantes
    // $typeSite = isset($_POST['typeSite']) ? $_POST['typeSite'] : $oldData['type_site'];
    $allowedTypeSites = ['Vitrine', 'site e-commerce', 'site institutionnel', 'autre']; // adapte à tes valeurs exactes

if (isset($_POST['typeSite']) && in_array($_POST['typeSite'], $allowedTypeSites)) {
    $typeSite = $_POST['typeSite'];
} else {
    $typeSite = $oldData['type_site'];
}
    $dateLivraisonInput = $_POST['dateLivraison'] ?? null;
    $contenuTexte = isset($_POST['contenuTexte']) ? $_POST['contenuTexte'] : $oldData['contenu_texte'];
    $contenuMedia = isset($_POST['contenuMedia']) ? $_POST['contenuMedia'] : $oldData['contenu_media'];
    $statut = isset($_POST['statut']) ? $_POST['statut'] : $oldData['statut'];
    $cahierDesCharges = isset($_POST['cahierDesCharges']) ? $_POST['cahierDesCharges'] : $oldData['cahier_des_charges'];
    $presentationEntreprise = isset($_POST['presentationEntreprise']) ? $_POST['presentationEntreprise'] : $oldData['presentation_entreprise'];
    $ciblesPublic = isset($_POST['ciblesPublic']) ? $_POST['ciblesPublic'] : $oldData['cibles_public'];
    $charteGraphique = isset($_POST['charteGraphique']) ? $_POST['charteGraphique'] : $oldData['charte_graphique'];
    $contraintesTechniques = isset($_POST['contraintesTechniques']) ? $_POST['contraintesTechniques'] : $oldData['contraintes_techniques'];

    $nomEcole = $_POST['nomEcole'] ?? null;
    $villeEcole = $_POST['villeEcole'] ?? null;
    $ecolesId = $_POST['ecolesId'] ?? $oldData['ecoles_id'];

    // 3. Gestion de la date
    if (!empty($dateLivraisonInput)) {
        $date = date_create($dateLivraisonInput);
        $dateLivraison = $date ? date_format($date, 'Y-m-d') : null;
        if (!$dateLivraison) {
            http_response_code(400);
            echo json_encode(["message" => "Format de date invalide"]);
            exit;
        }
    } else {
        $dateLivraison = $oldData['date_livraison_souhaitee'];
    }

    // 4. Gestion du logo
    $logoPath = null;
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . "/uploads/";
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $tmpName = $_FILES['logo']['tmp_name'];
        $originalName = basename($_FILES['logo']['name']);
        $logoFileName = time() . "_" . preg_replace("/[^a-zA-Z0-9\._-]/", "_", $originalName);
        $destination = $uploadDir . $logoFileName;
        if (!move_uploaded_file($tmpName, $destination)) {
            echo json_encode(['success' => false, 'message' => "Erreur upload logo"]);
            exit;
        }
        $logoPath = "pole-s-project/backend/uploads/" . $logoFileName;
    } else {
        $logoPath = $oldData['logo'];
    }

    // 5. Gestion de la table école
    if (!empty($nomEcole) && !empty($villeEcole)) {
        if ($ecolesId) {
            // Mise à jour école existante
            $stmtUpdateEcole = $pdo->prepare("UPDATE ecoles SET nom = :nom, ville = :ville WHERE id = :id");
            $stmtUpdateEcole->execute([
                ':nom' => $nomEcole,
                ':ville' => $villeEcole,
                ':id' => $ecolesId
            ]);
        } else {
            // Création nouvelle école
            $stmtInsertEcole = $pdo->prepare("INSERT INTO ecoles (nom, ville) VALUES (:nom, :ville)");
            $stmtInsertEcole->execute([
                ':nom' => $nomEcole,
                ':ville' => $villeEcole
            ]);
            $ecolesId = $pdo->lastInsertId();
        }
    } else if (!$ecolesId) {
        // Récupérer école actuelle si pas d'info nouvelle
        $stmtEc = $pdo->prepare("SELECT ecoles_id FROM demandes WHERE id = ?");
        $stmtEc->execute([$id]);
        $ecoleRow = $stmtEc->fetch(PDO::FETCH_ASSOC);
        $ecolesId = $ecoleRow ? $ecoleRow['ecoles_id'] : null;
    }

    // 6. Mise à jour de la demande
    $sql = "UPDATE demandes SET 
        type_site = :typeSite,
        date_livraison_souhaitee = :dateLivraison,
        contenu_texte = :contenuTexte,
        contenu_media = :contenuMedia,
        statut = :statut,
        cahier_des_charges = :cahierDesCharges,
        presentation_entreprise = :presentationEntreprise,
        cibles_public = :ciblesPublic,
        charte_graphique = :charteGraphique,
        contraintes_techniques = :contraintesTechniques,
        ecoles_id = :ecolesId,
        logo = :logo
        WHERE id = :id";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':typeSite' => $typeSite,
        ':dateLivraison' => $dateLivraison,
        ':contenuTexte' => $contenuTexte,
        ':contenuMedia' => $contenuMedia,
        ':statut' => $statut,
        ':cahierDesCharges' => $cahierDesCharges,
        ':presentationEntreprise' => $presentationEntreprise,
        ':ciblesPublic' => $ciblesPublic,
        ':charteGraphique' => $charteGraphique,
        ':contraintesTechniques' => $contraintesTechniques,
        ':ecolesId' => $ecolesId,
        ':logo' => $logoPath,
        ':id' => $id
    ]);

    echo json_encode(["success" => true, "message" => "Demande mise à jour avec succès"]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["message" => "Erreur base de données : " . $e->getMessage()]);
}
