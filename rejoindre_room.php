<?php
header('Content-Type: application/json');
require_once 'config.php';

$data = json_decode(file_get_contents("php://input"), true);

$joueur_id = $data['joueur_id'] ?? null;
$code_room = $data['code_room'] ?? null;

if (!$joueur_id || !$code_room) {
    echo json_encode(["success" => false, "message" => "Données manquantes"]);
    exit;
}

try {
    $conn = getDBConnection();

    // Vérifier si la room existe
    $stmt = $conn->prepare("SELECT id, statut FROM rooms WHERE code_room=?");
    $stmt->execute([$code_room]);
    $room = $stmt->fetch();

    if (!$room) {
        echo json_encode(["success" => false, "message" => "Room introuvable"]);
        exit;
    }

    $room_id = $room['id'];

    // Vérifier si le joueur est déjà participant
    $stmt = $conn->prepare("SELECT id FROM participants WHERE room_id=? AND joueur_id=?");
    $stmt->execute([$room_id, $joueur_id]);
    if ($stmt->fetch()) {
        echo json_encode(["success" => false, "message" => "Vous avez déjà rejoint la room"]);
        exit;
    }

    // Vérifier le nombre de participants
    $stmt = $conn->prepare("SELECT COUNT(*) AS nb FROM participants WHERE room_id=?");
    $stmt->execute([$room_id]);
    $nb = $stmt->fetch()['nb'];

    if ($nb >= 4) {
        echo json_encode(["success" => false, "message" => "Room déjà complète"]);
        exit;
    }

    // Ajouter le joueur
    $stmt = $conn->prepare("INSERT INTO participants (room_id, joueur_id) VALUES (?, ?)");
    $stmt->execute([$room_id, $joueur_id]);

    $nb++;

    // Si room complète, changer le statut
    if ($nb == 4) {
        $stmt = $conn->prepare("UPDATE rooms SET statut='actif' WHERE id=?");
        $stmt->execute([$room_id]);
    }

    echo json_encode([
        "success" => true,
        "room_id" => $room_id,
        "statut" => $nb == 4 ? "actif" : "attente",
        "nb_participants" => $nb
    ]);

} catch(PDOException $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
