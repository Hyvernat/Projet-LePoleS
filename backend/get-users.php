<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once __DIR__.'/config/db.php';

try {
    $pdo = getPDO();
    
    // Requête adaptée à votre structure de table
    $query = "SELECT 
                id,
                nom AS lastname,
                prenom AS firstname,
                email,
                ville AS city,
                avatar,
                role
              FROM utilisateurs";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Construction des URLs d'avatar
    $baseUrl = "http://localhost/pole-s-project/backend/uploads/";
    foreach ($users as &$user) {
        $user['avatar_url'] = !empty($user['avatar']) 
            ? $baseUrl . basename($user['avatar'])
            : null;
        
        // Sécurité : ne pas renvoyer le mot de passe même s'il n'est pas demandé
        unset($user['password']);
    }
    
    http_response_code(200);
    echo json_encode([
        "status" => "success",
        "data" => [
            "users" => $users,
            "count" => count($users)
        ]
    ]);
    
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Erreur de récupération des utilisateurs",
        "error_details" => $e->getMessage() // À supprimer en production
    ]);
}
?>