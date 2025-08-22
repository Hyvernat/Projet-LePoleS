<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST");
header("Content-Type: application/json");

require_once("config/db.php");

$response = ["success" => false];

if (!isset($_POST['id'])) {
    $response["message"] = "ID manquant.";
    echo json_encode($response);
    exit;
}

$id = $_POST['id'];
$nom = $_POST['nom'];
$prenom = $_POST['prenom'];
$email = $_POST['email'];
$ville = $_POST['ville'];
$role = $_POST['role'];

$avatarPath = null;

// ✅ Gestion de l'upload si un fichier a été envoyé
if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true); // Créer le dossier si inexistant
    }

    $filename = uniqid() . "_" . basename($_FILES['avatar']['name']);
    $targetPath = $uploadDir . $filename;

    if (move_uploaded_file($_FILES['avatar']['tmp_name'], $targetPath)) {
        $avatarPath = $targetPath;
    } else {
        $response["message"] = "Échec du téléchargement de l'image.";
        echo json_encode($response);
        exit;
    }
}

// ✅ Préparer la requête SQL
if ($avatarPath) {
    $stmt = $pdo->prepare("UPDATE utilisateurs SET nom = ?, prenom = ?, email = ?, ville = ?, role = ?, avatar = ? WHERE id = ?");
    $success = $stmt->execute([$nom, $prenom, $email, $ville, $role, $avatarPath, $id]);
} else {
    $stmt = $pdo->prepare("UPDATE utilisateurs SET nom = ?, prenom = ?, email = ?, ville = ?, role = ? WHERE id = ?");
    $success = $stmt->execute([$nom, $prenom, $email, $ville, $role, $id]);
}

$response["success"] = $success;
echo json_encode($response);
