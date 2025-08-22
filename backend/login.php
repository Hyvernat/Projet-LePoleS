<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);

header("Content-Type: application/json");

require_once("config/db.php");
$pdo = getPDO();
$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['email']) || !isset($data['password'])) {
    echo json_encode(['success' => false, 'message' => 'Champs requis manquants.']);
    exit;
}

$email = $data['email'];
$password = $data['password'];

try {
    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = :email");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
    $baseURL = "http://localhost/"; // ⚠️ à adapter si tu passes en ligne plus tard

    $avatarURL = $user["avatar"];
    if (!$avatarURL || $avatarURL === "NULL") {
        $avatarURL = null;
    } elseif (!str_starts_with($avatarURL, "http")) {
        // S’il ne commence pas par http, on ajoute le host
        $avatarURL = $baseURL . ltrim($avatarURL, "/");
    }

    echo json_encode([
    'success' => true,
    'message' => 'Connexion réussie',
    'id'=> $user['id'],
    'prenom' => $user['prenom'],
    'avatar' => $avatarURL,
    'role' => $user['role'],
    'ville' => $user['ville'],
    'email' => $user['email']
]);
} else {
        echo json_encode(['success' => false, 'message' => 'Email ou mot de passe incorrect.']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur serveur : ' . $e->getMessage()]);
}
