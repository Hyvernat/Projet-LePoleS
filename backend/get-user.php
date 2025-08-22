<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
require_once("config/db.php");
$pdo = getPDO();
$id = $_GET['id'] ?? null;

if (!$id) {
    echo json_encode(["success" => false, "message" => "ID manquant."]);
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user) {
    $baseURL = "http://localhost/"; // adapter si besoin

    $avatarURL = $user["avatar"];
    if (!$avatarURL || $avatarURL === "NULL") {
        $avatarURL = null;
    } elseif (!str_starts_with($avatarURL, "http")) {
        $avatarURL = $baseURL . ltrim($avatarURL, "/");
    }

    // Remplacer le champ avatar dans $user
    $user["avatar"] = $avatarURL;

    echo json_encode(["success" => true, "user" => $user]);
} else {
    echo json_encode(["success" => false, "message" => "Utilisateur non trouvé."]);
} 
