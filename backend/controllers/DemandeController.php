<?php
require_once __DIR__ . '/../config/upload.php';
require_once __DIR__ . '/../models/Demande.php';

class DemandeController {
    private $uploadConfig;

    public function __construct() {
        $this->uploadConfig = $uploadConfig['logo']; // Chargement config
    }

    public function handleUpload($files) {
        $uploader = new FileUploader($this->uploadConfig);
        $filePath = $uploader->process($_FILES['logo']);
        
        // Enregistrement en BDD
        $demande = new Demande();
        $demande->setLogoPath($filePath);
        return $demande->save();
    }
}
?>