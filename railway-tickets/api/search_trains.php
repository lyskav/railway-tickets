<?php
require_once '../includes/functions.php';
header('Content-Type: application/json');

$trains = searchTrains($pdo, $_GET);
echo json_encode($trains);
?>