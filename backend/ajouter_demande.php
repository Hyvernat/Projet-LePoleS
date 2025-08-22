<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Methods: POST");

require_once './config/db.php'; // adapter le chemin si nécessaire

// Récupérer les données JSON envoyées
$data = json_decode(file_get_contents("php://input"), true);

// Vérifier que les champs obligatoires sont présents
if (
    isset($data['entreprise_id']) &&
    isset($data['utilisateur_id']) &&
    isset($data['type_site']) &&
    isset($data['date_livraison_souhaitee']) &&
    isset($data['logo']) &&
    isset($data['contenu_texte']) &&
    isset($data['contenu_media']) &&
    isset($data['statut']) &&
    isset($data['cahier_des_charges']) &&
    isset($data['client_id'])
) {
    try {
        $pdo = getPDO(); // Fonction venant de config/db.php

        $stmt = $pdo->prepare("
            INSERT INTO demandes (
                entreprise_id,
                utilisateur_id,
                type_site,
                date_livraison_souhaitee,
                logo,
                contenu_texte,
                contenu_media,
                statut,
                cahier_des_charges,
                client_id
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $data['entreprise_id'],
            $data['utilisateur_id'],
            $data['type_site'],
            $data['date_livraison_souhaitee'],
            $data['logo'],
            $data['contenu_texte'],
            $data['contenu_media'],
            $data['statut'],
            $data['cahier_des_charges'],
            $data['client_id']
        ]);

        echo json_encode(["message" => "Demande enregistrée avec succès"]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["error" => "Erreur serveur : " . $e->getMessage()]);
    }
} else {
    http_response_code(400);
    echo json_encode(["error" => "Champs requis manquants"]);
}
