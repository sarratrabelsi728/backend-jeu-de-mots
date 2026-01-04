<?php
header('Content-Type: application/json');
require_once 'config.php';

$room_id = $_GET['room_id'] ?? null;

if (!$room_id) {
    echo json_encode(["success" => false, "message" => "Room manquant"]);
    exit;
}

try {
    $conn = getDBConnection();

    $stmt = $conn->prepare("SELECT COUNT(*) AS nb FROM participants WHERE room_id=?");
    $stmt->execute([$room_id]);
    $nb = $stmt->fetch()['nb'];

    $stmt = $conn->prepare("SELECT statut FROM rooms WHERE id=?");
    $stmt->execute([$room_id]);
    $statut = $stmt->fetch()['statut'];

    echo json_encode([
        "success" => true,
        "nb_participants" => $nb,
        "statut" => $statut
    ]);

} catch(PDOException $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
