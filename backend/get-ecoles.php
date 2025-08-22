<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once __DIR__.'/config/db.php';

try {
    $pdo = getPDO();
    
    $query = "SELECT id, nom, ville FROM ecoles ORDER BY nom";
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    
    $ecoles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    http_response_code(200);
    echo json_encode([
        "status" => "success",
        "data" => [
            "ecoles" => $ecoles
        ]
    ]);
    
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Erreur de récupération des écoles",
        "error_details" => $e->getMessage() // À supprimer en production
    ]);
}
?>