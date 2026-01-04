<?php
// inscription.php - Gestion de l'inscription des joueurs

require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Méthode non autorisée'
    ]);
    exit;
}
// Récupérer les données JSON
$data = json_decode(file_get_contents('php://input'), true);

// Validation des données
if (empty($data['nom_complet']) || empty($data['pseudo']) || 
    empty($data['email']) || empty($data['mot_de_passe'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Tous les champs sont requis'
    ]);
    exit;
}

$nom_complet = trim($data['nom_complet']);
$pseudo = trim($data['pseudo']);
$email = trim($data['email']);
$mot_de_passe = $data['mot_de_passe'];

// Validation de l'email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Email invalide'
    ]);
    exit;
}
// Validation du mot de passe (minimum 6 caractères)
if (strlen($mot_de_passe) < 6) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Le mot de passe doit contenir au moins 6 caractères'
    ]);
    exit;
}

try {
    $conn = getDBConnection();
    
    // Vérifier si le pseudo existe déjà
    $stmt = $conn->prepare("SELECT id FROM joueurs WHERE pseudo = ?");
    $stmt->execute([$pseudo]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'message' => 'Ce pseudo est déjà utilisé'
        ]);
        exit;
    }
    
    // Vérifier si l'email existe déjà
    $stmt = $conn->prepare("SELECT id FROM joueurs WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'message' => 'Cet email est déjà utilisé'
        ]);
        exit;
    }
    
    // Hasher le mot de passe
    $mot_de_passe_hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);
    
    // Insérer le nouveau joueur
    $stmt = $conn->prepare(
        "INSERT INTO joueurs (nom_complet, pseudo, email, mot_de_passe) 
         VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([$nom_complet, $pseudo, $email, $mot_de_passe_hash]);
    
    $joueur_id = $conn->lastInsertId();
    
    // Créer les statistiques initiales
    $stmt = $conn->prepare(
        "INSERT INTO statistiques (joueur_id) VALUES (?)"
    );
    $stmt->execute([$joueur_id]);
    
    // Récupérer les informations du joueur
    $stmt = $conn->prepare(
        "SELECT id, nom_complet, pseudo, email, date_inscription 
         FROM joueurs WHERE id = ?"
    );
    $stmt->execute([$joueur_id]);
    $joueur = $stmt->fetch();
    
    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'Inscription réussie',
        'joueur' => $joueur
    ]);
    
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de l\'inscription'
    ]);
}
?>