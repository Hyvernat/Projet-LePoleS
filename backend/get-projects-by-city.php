<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Access-Control-Allow-Origin: *"); 
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once __DIR__ . "/config/db.php";

try {
    $pdo = getPDO();

    // Récupérer le nombre de demandes par ville (via la table ecoles)
    $sql = "
        SELECT e.ville, COUNT(d.id) as total
        FROM demandes d
        INNER JOIN ecoles e ON d.ecoles_id = e.id
        GROUP BY e.ville
    ";

    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll();

    echo json_encode([
        "success" => true,
        "data" => $rows
    ]);
} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
