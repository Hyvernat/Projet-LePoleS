<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);

header("Content-Type: application/json");
require_once("config/db.php");
$pdo = getPDO();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Validation champs obligatoires
$required = ['nom', 'prenom', 'email', 'ville', 'role', 'password'];
foreach ($required as $field) {
    if (empty($_POST[$field])) {
        echo json_encode(['success' => false, 'message' => "Champ requis manquant : $field"]);
        exit;
    }
}

// Avatar automatique ou image envoyée
$defaultAvatarUrl = "https://img.freepik.com/photos-premium/image-fond-papier-peint-hd_783884-62941.jpg?semt=ais_hybrid&w=740";
$avatarFileName = null;

if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = __DIR__ . "/uploads/";
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    $tmpName = $_FILES['avatar']['tmp_name'];
    $originalName = basename($_FILES['avatar']['name']);
    $avatarFileName = time() . "_" . preg_replace("/[^a-zA-Z0-9\._-]/", "_", $originalName);
    $destination = $uploadDir . $avatarFileName;

    if (!move_uploaded_file($tmpName, $destination)) {
        echo json_encode(['success' => false, 'message' => "Erreur upload image"]);
        exit;
    }

    // Créer une URL pour accéder à l’image
    $avatarFileName = "pole-s-project/backend/uploads/" . $avatarFileName;
} else {
    // Si aucune image, utiliser l'URL par défaut
    $avatarFileName = $defaultAvatarUrl;
}

// Hash du mot de passe
$hashedPassword = password_hash($_POST['password'], PASSWORD_DEFAULT);

try {
    $stmt = $pdo->prepare("
        INSERT INTO utilisateurs (nom, prenom, email, ville, role, password, avatar)
        VALUES (:nom, :prenom, :email, :ville, :role, :password, :avatar)
    ");

    $stmt->execute([
        ':nom' => $_POST['nom'],
        ':prenom' => $_POST['prenom'],
        ':email' => $_POST['email'],
        ':ville' => $_POST['ville'],
        ':role' => $_POST['role'],
        ':password' => $hashedPassword,
        ':avatar' => $avatarFileName
    ]);

    echo json_encode(['success' => true, 'message' => 'Utilisateur enregistré avec succès.']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur base : ' . $e->getMessage()]);
}
