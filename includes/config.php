<?php
// Configuration de la base de données Supabase
define('SUPABASE_URL', 'https://votre-projet.supabase.co');
define('SUPABASE_ANON_KEY', 'votre-clé-anon');
define('SUPABASE_SERVICE_KEY', 'votre-clé-service'); // Pour les opérations admin

// Configuration du site
define('SITE_NAME', 'Ngozistes du Royaume');
define('SITE_URL', 'http://localhost/ngozistes-website');
define('SITE_EMAIL', 'contact@ngozistesduroyaume.org');
define('SITE_DESCRIPTION', 'Association Ngozistes du Royaume - Solidarité-Unité-Entraide');

// Chemins
define('ROOT_PATH', dirname(__DIR__) . '/');
define('UPLOAD_PATH', ROOT_PATH . 'uploads/');
define('UPLOAD_URL', SITE_URL . '/uploads/');
define('AVATAR_PATH', UPLOAD_PATH . 'avatars/');
define('AVATAR_URL', SITE_URL . '/uploads/avatars/');

// Types de fichiers autorisés
define('ALLOWED_IMAGES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('MAX_AVATAR_SIZE', 2 * 1024 * 1024); // 2MB pour les avatars

// Configuration des mots de passe
define('PASSWORD_MIN_LENGTH', 6);
define('PASSWORD_REQUIRE_STRENGTH', true); // Activer la vérification de force
define('PASSWORD_STRENGTH_LEVELS', [
    'weak' => 2,      // Niveau faible (0-2 critères)
    'medium' => 3,    // Niveau moyen (3 critères)
    'strong' => 4,    // Niveau fort (4 critères)
    'very_strong' => 5 // Niveau très fort (5 critères)
]);

// Sessions
session_start();
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fonctions utilitaires
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function isActiveMember() {
    return isset($_SESSION['user_role']) && in_array($_SESSION['user_role'], ['admin', 'active']);
}

function redirect($url) {
    header("Location: " . $url);
    exit();
}

function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function generateCSRFToken() {
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Fonction de téléchargement de fichier améliorée
function uploadFile($file, $targetDir, $options = []) {
    $defaultOptions = [
        'allowed_types' => ALLOWED_IMAGES,
        'max_size' => MAX_FILE_SIZE,
        'create_thumb' => false,
        'thumb_size' => 150
    ];
    
    $options = array_merge($defaultOptions, $options);
    
    // Vérifier si le répertoire existe, sinon le créer
    if (!file_exists($targetDir)) {
        if (!mkdir($targetDir, 0777, true)) {
            error_log("Erreur: Impossible de créer le répertoire " . $targetDir);
            return false;
        }
    }
    
    // Vérifier les erreurs de téléchargement
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE => 'Le fichier dépasse la taille maximale autorisée par PHP',
            UPLOAD_ERR_FORM_SIZE => 'Le fichier dépasse la taille maximale autorisée par le formulaire',
            UPLOAD_ERR_PARTIAL => 'Le fichier n\'a été que partiellement téléchargé',
            UPLOAD_ERR_NO_FILE => 'Aucun fichier n\'a été téléchargé',
            UPLOAD_ERR_NO_TMP_DIR => 'Dossier temporaire manquant',
            UPLOAD_ERR_CANT_WRITE => 'Échec de l\'écriture du fichier sur le disque',
            UPLOAD_ERR_EXTENSION => 'Une extension PHP a arrêté le téléchargement'
        ];
        
        $errorMessage = isset($uploadErrors[$file['error']]) 
            ? $uploadErrors[$file['error']] 
            : 'Erreur inconnue lors du téléchargement';
        
        error_log("Erreur upload: " . $errorMessage);
        return ['error' => $errorMessage];
    }
    
    // Vérifier le type MIME
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, $options['allowed_types'])) {
        error_log("Type de fichier non autorisé: " . $mimeType);
        return ['error' => 'Type de fichier non autorisé. Types acceptés: JPEG, PNG, GIF, WEBP'];
    }
    
    // Vérifier la taille
    if ($file['size'] > $options['max_size']) {
        $maxSizeMB = $options['max_size'] / (1024 * 1024);
        return ['error' => "Le fichier ne doit pas dépasser {$maxSizeMB}MB"];
    }
    
    // Générer un nom de fichier unique et sécurisé
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $fileName = uniqid() . '_' . date('Ymd_His') . '.' . $extension;
    $targetPath = $targetDir . $fileName;
    
    // Déplacer le fichier
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        // Créer une vignette si demandé
        if ($options['create_thumb'] && in_array($mimeType, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'])) {
            $thumbPath = $targetDir . 'thumb_' . $fileName;
            createThumbnail($targetPath, $thumbPath, $options['thumb_size']);
        }
        
        return [
            'success' => true,
            'filename' => $fileName,
            'path' => $targetPath,
            'size' => $file['size'],
            'mime' => $mimeType
        ];
    }
    
    error_log("Erreur: Impossible de déplacer le fichier uploadé");
    return ['error' => 'Erreur lors du téléchargement du fichier'];
}

// Fonction pour créer une vignette
function createThumbnail($sourcePath, $destPath, $maxSize = 150) {
    list($width, $height) = getimagesize($sourcePath);
    
    // Calculer les nouvelles dimensions
    if ($width > $height) {
        $newWidth = $maxSize;
        $newHeight = intval($height * ($maxSize / $width));
    } else {
        $newHeight = $maxSize;
        $newWidth = intval($width * ($maxSize / $height));
    }
    
    // Créer l'image selon le type
    $extension = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION));
    switch ($extension) {
        case 'jpg':
        case 'jpeg':
            $source = imagecreatefromjpeg($sourcePath);
            break;
        case 'png':
            $source = imagecreatefrompng($sourcePath);
            break;
        case 'gif':
            $source = imagecreatefromgif($sourcePath);
            break;
        case 'webp':
            $source = imagecreatefromwebp($sourcePath);
            break;
        default:
            return false;
    }
    
    // Créer la vignette
    $thumb = imagecreatetruecolor($newWidth, $newHeight);
    imagecopyresampled($thumb, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
    
    // Sauvegarder selon le type
    switch ($extension) {
        case 'jpg':
        case 'jpeg':
            imagejpeg($thumb, $destPath, 85);
            break;
        case 'png':
            imagepng($thumb, $destPath, 8);
            break;
        case 'gif':
            imagegif($thumb, $destPath);
            break;
        case 'webp':
            imagewebp($thumb, $destPath, 85);
            break;
    }
    
    // Libérer la mémoire
    imagedestroy($source);
    imagedestroy($thumb);
    
    return true;
}

// Fonction de hachage du mot de passe
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Fonction de vérification du mot de passe
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Fonction pour vérifier la force du mot de passe
function checkPasswordStrength($password) {
    $score = 0;
    $criteria = [];
    
    // Longueur
    if (strlen($password) >= PASSWORD_MIN_LENGTH) {
        $score++;
        $criteria['length'] = true;
    }
    
    // Longueur supplémentaire
    if (strlen($password) >= 8) {
        $score++;
    }
    
    // Contient des minuscules
    if (preg_match('/[a-z]/', $password)) {
        $score++;
        $criteria['lowercase'] = true;
    }
    
    // Contient des majuscules
    if (preg_match('/[A-Z]/', $password)) {
        $score++;
        $criteria['uppercase'] = true;
    }
    
    // Contient des chiffres
    if (preg_match('/\d/', $password)) {
        $score++;
        $criteria['numbers'] = true;
    }
    
    // Contient des caractères spéciaux
    if (preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
        $score++;
        $criteria['special'] = true;
    }
    
    // Déterminer le niveau
    if ($score <= PASSWORD_STRENGTH_LEVELS['weak']) {
        $level = 'weak';
    } elseif ($score <= PASSWORD_STRENGTH_LEVELS['medium']) {
        $level = 'medium';
    } elseif ($score <= PASSWORD_STRENGTH_LEVELS['strong']) {
        $level = 'strong';
    } else {
        $level = 'very_strong';
    }
    
    return [
        'score' => $score,
        'level' => $level,
        'valid' => $score >= PASSWORD_STRENGTH_LEVELS['medium'],
        'criteria' => $criteria
    ];
}

// Fonction pour valider les données du formulaire d'adhésion
function validateMembershipData($data) {
    $errors = [];
    
    // Validation des champs requis
    $required = ['nom', 'prenom', 'email', 'telephone', 'ville', 'password', 'motivation'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            $errors[$field] = "Le champ " . ucfirst($field) . " est requis";
        }
    }
    
    // Validation email
    if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "L'adresse email n'est pas valide";
    }
    
    // Validation téléphone (format français simple)
    if (!empty($data['telephone']) && !preg_match('/^(?:(?:\+|00)33|0)\s*[1-9](?:[\s.-]*\d{2}){4}$/', $data['telephone'])) {
        $errors['telephone'] = "Le numéro de téléphone n'est pas valide";
    }
    
    // Validation mot de passe
    if (!empty($data['password'])) {
        $strength = checkPasswordStrength($data['password']);
        if (!$strength['valid']) {
            $errors['password'] = "Le mot de passe est trop faible. Utilisez au moins 8 caractères avec des majuscules, minuscules et chiffres";
        }
    }
    
    // Validation des champs du lycée technique si nécessaire
    if (isset($data['lycee_technique']) && $data['lycee_technique'] === 'oui') {
        $requiredLycee = ['nom_lycee', 'filiere', 'annee_depart'];
        foreach ($requiredLycee as $field) {
            if (empty($data[$field])) {
                $errors[$field] = "Ce champ est requis car vous avez indiqué avoir été dans un lycée technique";
            }
        }
        
        // Validation année
        if (!empty($data['annee_depart'])) {
            $currentYear = date('Y');
            if ($data['annee_depart'] < 1950 || $data['annee_depart'] > $currentYear) {
                $errors['annee_depart'] = "L'année de départ n'est pas valide";
            }
        }
    }
    
    return $errors;
}

// Fonction pour nettoyer les noms de fichiers
function sanitizeFilename($filename) {
    // Remplacer les caractères spéciaux et les espaces
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
    // Éviter les doubles underscores
    $filename = preg_replace('/_+/', '_', $filename);
    // Limiter la longueur
    return substr($filename, 0, 100);
}

// Fonction pour obtenir l'IP du client
function getClientIP() {
    $ipaddress = '';
    if (isset($_SERVER['HTTP_CLIENT_IP']))
        $ipaddress = $_SERVER['HTTP_CLIENT_IP'];
    else if(isset($_SERVER['HTTP_X_FORWARDED_FOR']))
        $ipaddress = $_SERVER['HTTP_X_FORWARDED_FOR'];
    else if(isset($_SERVER['HTTP_X_FORWARDED']))
        $ipaddress = $_SERVER['HTTP_X_FORWARDED'];
    else if(isset($_SERVER['HTTP_FORWARDED_FOR']))
        $ipaddress = $_SERVER['HTTP_FORWARDED_FOR'];
    else if(isset($_SERVER['HTTP_FORWARDED']))
        $ipaddress = $_SERVER['HTTP_FORWARDED'];
    else if(isset($_SERVER['REMOTE_ADDR']))
        $ipaddress = $_SERVER['REMOTE_ADDR'];
    else
        $ipaddress = 'UNKNOWN';
    return $ipaddress;
}

// Fonction pour logger les actions
function logAction($action, $details = []) {
    $logFile = ROOT_PATH . 'logs/' . date('Y-m-d') . '.log';
    $logDir = dirname($logFile);
    
    if (!file_exists($logDir)) {
        mkdir($logDir, 0777, true);
    }
    
    $logEntry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'ip' => getClientIP(),
        'user_id' => $_SESSION['user_id'] ?? 'anonymous',
        'action' => $action,
        'details' => $details
    ];
    
    file_put_contents($logFile, json_encode($logEntry) . PHP_EOL, FILE_APPEND);
}

// Fonction pour envoyer un email (à configurer avec votre service)
function sendEmail($to, $subject, $message, $from = null) {
    $from = $from ?? SITE_EMAIL;
    
    $headers = [
        'MIME-Version: 1.0',
        'Content-type: text/html; charset=utf-8',
        'From: ' . $from,
        'Reply-To: ' . $from,
        'X-Mailer: PHP/' . phpversion()
    ];
    
    return mail($to, $subject, $message, implode("\r\n", $headers));
}

// Fonction pour générer un token de réinitialisation
function generateResetToken() {
    return bin2hex(random_bytes(32));
}

// Fonction pour vérifier si une requête est AJAX
function isAjaxRequest() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
}

// Fonction pour retourner une réponse JSON
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}

// Fonction pour formater une date
function formatDate($date, $format = 'd/m/Y') {
    if (empty($date)) return '';
    $timestamp = is_numeric($date) ? $date : strtotime($date);
    return date($format, $timestamp);
}

// Fonction pour tronquer un texte
function truncateText($text, $length = 100, $suffix = '...') {
    if (strlen($text) <= $length) return $text;
    return substr($text, 0, $length) . $suffix;
}

// Fonction pour générer un slug
function generateSlug($string) {
    $string = strtolower(trim($string));
    $string = preg_replace('/[^a-z0-9-]/', '-', $string);
    $string = preg_replace('/-+/', '-', $string);
    return trim($string, '-');
}

// Initialisation des dossiers nécessaires
$requiredDirs = [
    UPLOAD_PATH,
    AVATAR_PATH,
    ROOT_PATH . 'logs/',
    ROOT_PATH . 'cache/'
];

foreach ($requiredDirs as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0777, true);
    }
}

// Configuration du fuseau horaire
date_default_timezone_set('Europe/Paris');

// Configuration des erreurs (à désactiver en production)
if (SITE_URL === 'http://localhost/ngozistes-website') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Définir les constantes pour les rôles
define('ROLE_ADMIN', 'admin');
define('ROLE_ACTIVE', 'active');
define('ROLE_MEMBER', 'member');
define('ROLE_PENDING', 'pending');
define('ROLE_SUSPENDED', 'suspended');
define('ROLE_REJECTED', 'rejected');

// Statuts possibles pour les membres
define('STATUS_ACTIVE', 'active');
define('STATUS_PENDING', 'pending');
define('STATUS_SUSPENDED', 'suspended');
define('STATUS_REJECTED', 'rejected');

?>