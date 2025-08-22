<?php
class User {
    private $conn;
    private $table = "utilisateurs";

    public $nom;
    public $prenom;
    public $email;
    public $ville;
    public $role;
    public $password; // mot de passe hashé
    public $avatar;   // nom de fichier avatar

    public function __construct($db) {
        $this->conn = $db;
    }

    public function emailExists() {
        $query = "SELECT id FROM " . $this->table . " WHERE email = :email LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $this->email);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table . " 
            (nom, prenom, email, ville, role, password, avatar)
            VALUES (:nom, :prenom, :email, :ville, :role, :password, :avatar)";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":nom", $this->nom);
        $stmt->bindParam(":prenom", $this->prenom);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":ville", $this->ville);
        $stmt->bindParam(":role", $this->role);
        $stmt->bindParam(":password", $this->password);
        $stmt->bindParam(":avatar", $this->avatar);

        return $stmt->execute();
    }
}
