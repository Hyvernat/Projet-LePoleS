<?php
// 🌐 GESTION CORS
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/config/db.php';
ini_set('display_errors', 1);
error_reporting(E_ALL);

try {
    $pdo = getPDO();

    // 🔽 Lecture des données textuelles transmises avec FormData (elles sont dans $_POST)
    $data = $_POST;

    if (empty($data)) {
        http_response_code(400);
        echo json_encode(["error" => "Aucune donnée reçue."]);
        exit();
    }

    // 🔽 Upload du logo si présent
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
    }

    // 🔽 Champs client
    $nomClient = $data['nom'] ?? null;
    $prenomClient = $data['prenom'] ?? null;
    $entrepriseNom = $data['entrepriseNom'] ?? null;
    $fonction = $data['fonction'] ?? null;
    $email = $data['email'] ?? null;
    $telephone = $data['telephone'] ?? null;
    $adresse = $data['adresse'] ?? null;
    $codePostal = $data['codePostal'] ?? null;
    $ville = $data['ville'] ?? null;

    $stmtClient = $pdo->prepare("
        INSERT INTO clients (nom, prenom, entreprise_nom, fonction, email, telephone, adresse, code_postal, ville)
        VALUES (:nom, :prenom, :entreprise_nom, :fonction, :email, :telephone, :adresse, :code_postal, :ville)
    ");
    $stmtClient->execute([
        ':nom' => $nomClient,
        ':prenom' => $prenomClient,
        ':entreprise_nom' => $entrepriseNom,
        ':fonction' => $fonction,
        ':email' => $email,
        ':telephone' => $telephone,
        ':adresse' => $adresse,
        ':code_postal' => $codePostal,
        ':ville' => $ville
    ]);
    $clientId = $pdo->lastInsertId();

    // 🔽 École
    $nomEcole = $data['nomEcole'] ?? null;
    $villeEcole = $data['villeEcole'] ?? null;
    $ecolesId = null;

    if (!empty($nomEcole) && !empty($villeEcole)) {
        $stmtEcole = $pdo->prepare("INSERT INTO ecoles (nom, ville) VALUES (:nom, :ville)");
        $stmtEcole->execute([
            ':nom' => $nomEcole,
            ':ville' => $villeEcole,
        ]);
        $ecolesId = $pdo->lastInsertId();
    } else {
        $ecolesId = $data['ecolesId'] ?? null;
    }

    // 🔽 Cahier des charges
    $cahierDesCharges = json_encode([
        "dateCreationEntreprise" => $data['dateCreationEntreprise'] ?? null,
        "activitePrincipale" => $data['activitePrincipale'] ?? null,
        "servicesProduits" => $data['servicesProduits'] ?? null,
        "nombreEmployes" => $data['nombreEmployes'] ?? null,
        "chiffreAffaires" => $data['chiffreAffaires'] ?? null,
        "axesDeveloppement" => $data['axesDeveloppement'] ?? null,
        "concurrents" => $data['concurrents'] ?? null,
        "sitesReferents" => $data['sitesReferents'] ?? null,
        "objectifsQualitatifs" => $data['objectifsQualitatifs'] ?? null,
        "objectifsQuantitatifs" => $data['objectifsQuantitatifs'] ?? null,
    ]);

    $charteGraphique = json_encode([
        "couleursSite" => $data['couleursSite'] ?? null,
        "policesSite" => $data['policesSite'] ?? null,
        "exemplesSites" => $data['exemplesSites'] ?? null
    ]);

    // 🔽 Demande
    $stmtDemande = $pdo->prepare("
        INSERT INTO demandes (
            entreprise_id, utilisateur_id, type_site, date_livraison_souhaitee,
            logo, contenu_texte, contenu_media, statut, cahier_des_charges,
            client_id, ecoles_id, presentation_entreprise, cibles_public,
            charte_graphique, contraintes_techniques
        ) VALUES (
            :entreprise_id, :utilisateur_id, :type_site, :date_livraison_souhaitee,
            :logo, :contenu_texte, :contenu_media, :statut, :cahier_des_charges,
            :client_id, :ecoles_id, :presentation_entreprise, :cibles_public,
            :charte_graphique, :contraintes_techniques
        )
    ");

    $stmtDemande->execute([
        ':entreprise_id' => $data['entrepriseId'] ?? null,
        ':utilisateur_id' => $data['utilisateurId'] ?? null,
        ':type_site' => $data['typeSite'] ?? null,
        ':date_livraison_souhaitee' => $data['dateLivraison'] ?? null,
        ':logo' => $logoPath,
        ':contenu_texte' => $data['descriptionProjet'] ?? null,
        ':contenu_media' => null,
        ':statut' => 'En attente',
        ':cahier_des_charges' => $cahierDesCharges,
        ':client_id' => $clientId,
        ':ecoles_id' => $ecolesId,
        ':presentation_entreprise' => $entrepriseNom,
        ':cibles_public' => $data['ciblesPublic'] ?? null,
        ':charte_graphique' => $charteGraphique,
        ':contraintes_techniques' => $data['contraintesTechniques'] ?? null
    ]);

    echo json_encode([
        "success" => true,
        "message" => "Projet client soumis avec succès.",
        "clientId" => $clientId,
        "ecolesId" => $ecolesId
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => "Erreur serveur : " . $e->getMessage()]);
}
