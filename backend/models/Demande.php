<?php
class Demande {
    private $pdo;

    public function __construct() {
        $this->pdo = require __DIR__ . '/../config/db.php';
    }

    public function setLogoPath($path) {
        $stmt = $this->pdo->prepare("UPDATE demandes SET logo = ? WHERE id = ?");
        return $stmt->execute([$path, $this->id]);
    }
}
?>