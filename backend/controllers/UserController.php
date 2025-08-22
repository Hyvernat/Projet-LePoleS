<?php
require_once './config/db.php';
require_once './models/User.php';

class UserController {
    public static function register($data) {
        $database = new Database();
        $db = $database->getConnection();

        $user = new User($db);

        // Sanitize
        $user->nom = htmlspecialchars(strip_tags($data->nom));
        $user->prenom = htmlspecialchars(strip_tags($data->prenom));
        $user->email = htmlspecialchars(strip_tags($data->email));
        $user->ville = htmlspecialchars(strip_tags($data->ville));
        $user->role = htmlspecialchars(strip_tags($data->role));

        // Vérifie que le champ password est bien présent
        if (empty($data->password)) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Le mot de passe est requis."]);
            return;
        }

        // Hash du mot de passe
        $user->password = password_hash($data->password, PASSWORD_DEFAULT);

        // Vérification si l'email existe déjà
        if ($user->emailExists()) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Email déjà utilisé."]);
            return;
        }

        // Tentative de création de l'utilisateur
        if ($user->create()) {
            http_response_code(201);
            echo json_encode(["success" => true, "message" => "Inscription réussie."]);
        } else {
            http_response_code(500);
            echo json_encode(["success" => false, "message" => "Erreur lors de l'inscription."]);
        }
    }
}
