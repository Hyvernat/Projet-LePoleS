<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

require_once(__DIR__ . "/config/db.php");

// Gérer la pré-requête OPTIONS pour CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Récupérer l'ID depuis les paramètres de l'URL
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

if (!$id) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "ID de la demande manquant ou invalide"
    ]);
    exit;
}

try {
    $pdo = getPDO();
    $pdo->beginTransaction();

    // 1. Vérifier que la demande existe
    $stmt = $pdo->prepare("SELECT id FROM demandes WHERE id = ?");
    $stmt->execute([$id]);
    
    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode([
            "status" => "error",
            "message" => "Demande non trouvée"
        ]);
        exit;
    }

    // 2. Supprimer les documents associés
    $stmt = $pdo->prepare("DELETE FROM documents WHERE demande_id = ?");
    $stmt->execute([$id]);

    // 3. Supprimer les entrées du planning
    $stmt = $pdo->prepare("DELETE FROM planningproduction WHERE demande_id = ?");
    $stmt->execute([$id]);

    // 4. Supprimer la demande
    $stmt = $pdo->prepare("DELETE FROM demandes WHERE id = ?");
    $stmt->execute([$id]);

    $pdo->commit();
    
    http_response_code(200);
    echo json_encode([
        "status" => "success",
        "message" => "Demande supprimée avec succès"
    ]);

} catch (PDOException $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Erreur lors de la suppression",
        "error_details" => $e->getMessage() // À supprimer en production
    ]);
}
?>