<?php
require_once __DIR__ . '/../includes/auth_check.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

$route_id = $data['route_id'] ?? 0;
$wagon = $data['wagon'] ?? 1;
$seat = $data['seat'] ?? '';
$class_type = $data['class_type'] ?? 'economy';
$passenger = trim($data['passenger_name'] ?? '');
$passport = trim($data['passport'] ?? '');

if (empty($passenger) || empty($passport)) {
    echo json_encode(['success' => false, 'error' => 'Заполните все поля']);
    exit;
}

$stmt = $pdo->prepare("
    SELECT id FROM tickets 
    WHERE route_id = ? AND carriage_number = ? AND seat_number = ? AND status != 'cancelled'
");
$stmt->execute([$route_id, $wagon, $seat]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'error' => 'Место уже занято']);
    exit;
}

$stmt = $pdo->prepare("SELECT price_{$class_type} as price FROM routes WHERE id = ?");
$stmt->execute([$route_id]);
$price = $stmt->fetchColumn();

$stmt = $pdo->prepare("
    INSERT INTO tickets (user_id, route_id, passenger_name, passenger_passport,
                       seat_type, seat_number, carriage_number, price, status)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'booked')
");
$stmt->execute([
    $_SESSION['user_id'], $route_id, $passenger, $passport,
    $class_type, $seat, $wagon, $price
]);

echo json_encode(['success' => true, 'ticket_id' => $pdo->lastInsertId()]);
?>