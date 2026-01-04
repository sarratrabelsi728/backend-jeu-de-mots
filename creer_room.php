<?php
header('Content-Type: application/json');
require_once 'config.php';

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['joueur_id'])) {
    echo json_encode(["success" => false, "message" => "joueur_id manquant"]);
    exit;
}

$joueur_id = intval($data['joueur_id']);

try {
    $conn = getDBConnection(); // Assurez-vous que c'est un objet PDO

    // Générer un code unique à 6 chiffres
    do {
        $code = str_pad(rand(0, 999999), 6, "0", STR_PAD_LEFT);

        $stmt = $conn->prepare("SELECT id FROM rooms WHERE code_room = ?");
        $stmt->execute([$code]);
        $exists = $stmt->fetch(PDO::FETCH_ASSOC);
    } while ($exists);

    // Créer la room
    $stmt = $conn->prepare("
        INSERT INTO rooms (code_room, createur_id, date_creation, statut)
        VALUES (?, ?, NOW(), 'attente')
    ");
    $stmt->execute([$code, $joueur_id]);
    $room_id = $conn->lastInsertId();

    // Ajouter le créateur comme participant
    $stmt = $conn->prepare("
        INSERT INTO participants (room_id, joueur_id)
        VALUES (?, ?)
    ");
    $stmt->execute([$room_id, $joueur_id]);

    echo json_encode([
        "success" => true,
        "room_id" => $room_id,
        "code_room" => $code
    ]);

} catch(PDOException $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
