<?php
// 🌐 GESTION CORS
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET");
header("Content-Type: application/json");

require_once(__DIR__ . "/config/db.php");

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(["success" => false, "message" => "ID manquant ou invalide."]);
    exit;
}

try {
    $pdo = getPDO();

    $stmt = $pdo->prepare("
        SELECT 
            d.*,
            c.nom AS nom_client,
            c.prenom AS prenom_client,
            c.entreprise_nom,
            c.fonction,
            c.email,
            c.telephone,
            c.adresse,
            c.code_postal, 
            c.ville,
            e.nom AS nom_ecole,
            e.ville AS ville_ecole,
            ent.logo_url AS logo_entreprise
        FROM demandes d
        LEFT JOIN clients c ON d.client_id = c.id
        LEFT JOIN ecoles e ON d.ecoles_id = e.id
        LEFT JOIN entreprises ent ON d.entreprise_id = ent.id
        WHERE d.id = ?
    ");
    
    $stmt->execute([$id]);
    $projet = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($projet) {
        // Décodage JSON des champs
        $projet['cahier_des_charges'] = json_decode($projet['cahier_des_charges'] ?? '{}', true);
        $projet['charte_graphique'] = json_decode($projet['charte_graphique'] ?? '{}', true);

        // Cohérence : logo
        $projet['logo'] = $projet['logo_entreprise'] ?? $projet['logo'] ?? null;
        // 🔹 Ajout : Logo en base64 pour éviter les problèmes CORS
if (!empty($projet['logo'])) {
    $logoPath = __DIR__ . '/uploads/' . basename($projet['logo']);
    if (file_exists($logoPath)) {
        $mimeType = mime_content_type($logoPath);
        $imageData = base64_encode(file_get_contents($logoPath));
        $projet['logo_base64'] = "data:$mimeType;base64,$imageData";
    } else {
        $projet['logo_base64'] = null;
    }
} else {
    $projet['logo_base64'] = null;
}

        // Cohérence : nom entreprise
        $projet['nom_entreprise'] = $projet['entreprise_nom'] ?? $projet['nom_entreprise'] ?? null;

        // Champs simples avec fallback
        $projet['contenu_texte'] = $projet['contenu_texte'] ?? null;
        $projet['contenu_media'] = $projet['contenu_media'] ?? null;
        $projet['presentation_entreprise'] = $projet['presentation_entreprise'] ?? null;
        $projet['cibles_public'] = $projet['cibles_public'] ?? null;
        $projet['contraintes_techniques'] = $projet['contraintes_techniques'] ?? null;

        echo json_encode([
            "success" => true,
            "projet" => $projet
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Projet non trouvé."
        ]);
    }
} catch (Exception $e) {
    error_log($e->getMessage()); // Log interne
    echo json_encode([
        "success" => false,
        "message" => "Erreur serveur."
    ]);
}
