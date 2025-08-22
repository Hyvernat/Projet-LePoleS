<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

require_once("config/db.php");

try {
    $stmt = $pdo->query("SELECT id, nom, prenom, email, ville, role FROM utilisateurs");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'users' => $users]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur serveur : ' . $e->getMessage()]);
}
