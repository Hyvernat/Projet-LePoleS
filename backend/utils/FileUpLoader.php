<?php
class FileUploader {
    private $config;
    private $uploadDir;

    public function __construct(array $config) {
        $this->config = $config;
        $this->uploadDir = __DIR__ . '/../../uploads/' . $this->config['dir'] . '/';
        $this->ensureUploadDirExists();
    }

    /**
     * Upload un fichier de manière sécurisée
     * @param array $file Élément de $_FILES
     * @return string Chemin relatif du fichier uploadé
     * @throws Exception
     */
    public function upload(array $file): string {
        $this->validateFile($file);
        $filename = $this->generateSecureFilename($file['name']);
        $destination = $this->uploadDir . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new Exception("Échec du déplacement du fichier");
        }

        // Compression automatique pour les images
        if ($this->isImage($file['type'])) {
            $this->compressImage($destination);
        }

        return '/uploads/' . $this->config['dir'] . '/' . $filename;
    }

    private function ensureUploadDirExists(): void {
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }
    }

    private function validateFile(array $file): void {
        // Vérification basique
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception("Erreur d'upload: " . $this->getUploadError($file['error']));
        }

        // Vérification du type MIME réel
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);

        if (!in_array($mimeType, $this->config['allowed_types'])) {
            throw new Exception("Type MIME $mimeType non autorisé");
        }

        // Vérification taille
        if ($file['size'] > $this->config['max_size']) {
            $maxSizeMB = round($this->config['max_size'] / 1024 / 1024, 2);
            throw new Exception("Taille maximale dépassée ($maxSizeMB Mo max)");
        }
    }

    private function generateSecureFilename(string $originalName): string {
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $basename = bin2hex(random_bytes(16)); // 32 caractères aléatoires
        return $basename . '.' . $extension;
    }

    private function isImage(string $mimeType): bool {
        return strpos($mimeType, 'image/') === 0;
    }

    private function compressImage(string $filepath): void {
        try {
            $quality = $this->config['compression_quality'] ?? 75;
            
            switch (mime_content_type($filepath)) {
                case 'image/jpeg':
                    $image = imagecreatefromjpeg($filepath);
                    imagejpeg($image, $filepath, $quality);
                    break;
                    
                case 'image/png':
                    $image = imagecreatefrompng($filepath);
                    imagepng($image, $filepath, round(9 * $quality / 100));
                    break;
            }
            
            if (isset($image)) {
                imagedestroy($image);
            }
        } catch (Exception $e) {
            // Loguer l'erreur sans interrompre
            error_log("Compression échouée: " . $e->getMessage());
        }
    }

    private function getUploadError(int $errorCode): string {
        $errors = [
            UPLOAD_ERR_INI_SIZE => 'Fichier trop volumineux (php.ini)',
            UPLOAD_ERR_FORM_SIZE => 'Fichier trop volumineux (formulaire)',
            UPLOAD_ERR_PARTIAL => 'Upload partiel',
            UPLOAD_ERR_NO_FILE => 'Aucun fichier',
            UPLOAD_ERR_NO_TMP_DIR => 'Dossier temp manquant',
            UPLOAD_ERR_CANT_WRITE => 'Erreur écriture disque',
            UPLOAD_ERR_EXTENSION => 'Extension bloquée'
        ];
        return $errors[$errorCode] ?? "Erreur inconnue ($errorCode)";
    }
}
?>