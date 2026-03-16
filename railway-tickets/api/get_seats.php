<?php
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json');

$route_id = $_GET['route'] ?? 0;
$wagon = $_GET['wagon'] ?? 1;

$stmt = $pdo->prepare("
    SELECT seat_number FROM tickets 
    WHERE route_id = ? AND carriage_number = ? AND status != 'cancelled'
");
$stmt->execute([$route_id, $wagon]);
$occupied = $stmt->fetchAll(PDO::FETCH_COLUMN);

$seats = [];
for ($i = 1; $i <= 36; $i++) {
    $num = ceil($i/2) . ($i % 2 ? 'Н' : 'В');
    $seats[] = [
        'number' => $num,
        'status' => in_array($num, $occupied) ? 'occupied' : 'available'
    ];
}

echo json_encode(['seats' => $seats, 'wagon' => $wagon]);
?>