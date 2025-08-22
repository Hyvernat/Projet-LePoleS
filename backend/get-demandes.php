<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once __DIR__.'/config/db.php';

try {
    $pdo = getPDO();
    
    // Requête optimisée avec jointures
    $query = "SELECT 
                d.id,
                d.type_site AS type,
                d.date_livraison_souhaitee AS date_livraison,
                d.statut,
                d.date_creation,
                d.logo,
                d.contenu_texte,
                c.nom AS client_nom,
                c.prenom AS client_prenom,
                c.email AS client_email,
                c.telephone AS client_telephone,
                c.entreprise_nom AS client_entreprise,
                e.nom_client AS entreprise_nom,
                u.nom AS utilisateur_nom,
                u.prenom AS utilisateur_prenom,
                u.avatar AS utilisateur_avatar,
                ec.nom AS ecole_nom,
                ec.ville AS ecole_ville
              FROM demandes d
              LEFT JOIN clients c ON d.client_id = c.id
              LEFT JOIN entreprises e ON d.entreprise_id = e.id
              LEFT JOIN utilisateurs u ON d.utilisateur_id = u.id
              LEFT JOIN ecoles ec ON d.ecoles_id = ec.id
              ORDER BY d.date_creation DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    
    $demandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupération séparée du planning pour éviter les doublons
    $planningQuery = "SELECT demande_id, date_debut, date_fin FROM planningproduction";
    $planningStmt = $pdo->query($planningQuery);
    $plannings = $planningStmt->fetchAll(PDO::FETCH_GROUP|PDO::FETCH_UNIQUE);
    
    // Formatage des données
    $formattedDemandes = [];
    foreach ($demandes as $demande) {
        // Normalisation des chemins de fichiers (Windows/Linux)
        $logoPath = $demande['logo'];
        if ($logoPath && strpos($logoPath, 'http') !== 0) {
            $logoPath = str_replace('\\', '/', $logoPath);
            $logoPath = 'http://localhost/pole-s-project/backend/uploads/' . basename($logoPath);
        }

        $formatted = [
            'id' => $demande['id'],
            'type' => ucfirst(str_replace('_', ' ', $demande['type'])),
            'date_livraison' => $demande['date_livraison'],
            'statut' => $demande['statut'],
            'date_creation' => $demande['date_creation'],
            'client' => [
                'nom_complet' => trim($demande['client_nom'] . ' ' . $demande['client_prenom']),
                'email' => $demande['client_email'],
                'telephone' => $demande['client_telephone']
            ],
            'entreprise' => $demande['client_entreprise'] ?? $demande['entreprise_nom'] ?? null,
            'responsable' => $demande['utilisateur_nom'] ? [
                'nom_complet' => trim($demande['utilisateur_nom'] . ' ' . $demande['utilisateur_prenom']),
                'avatar' => $demande['utilisateur_avatar']
            ] : null,
            'ecole' => $demande['ecole_nom'] ?? null,
            'ecole_ville' => $demande['ecole_ville'] ?? null,
            'planning' => isset($plannings[$demande['id']]) ? [
                'date_debut' => $plannings[$demande['id']]['date_debut'],
                'date_fin' => $plannings[$demande['id']]['date_fin']
            ] : null,
            'logo_url' => $logoPath ?: null
        ];
        
        $formattedDemandes[] = $formatted;
    }
    
    http_response_code(200);
    echo json_encode([
        "status" => "success",
        "data" => [
            "demandes" => $formattedDemandes,
            "count" => count($formattedDemandes)
        ]
    ]);
    
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Erreur de récupération des demandes",
        "error_details" => $e->getMessage() // À supprimer en production
    ]);
}
?>
