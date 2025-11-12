<?php
session_start();

// Check if the user is logged in (admin or staff)
if (
    (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) &&
    (!isset($_SESSION['staff_logged_in']) || $_SESSION['staff_logged_in'] !== true)
) {
    // User is not logged in, send an error response
    http_response_code(403); // Forbidden
    echo "Error: You must be logged in to perform this action.";
    exit();
}

require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reservation_id'])) {
    $reservationId = $_POST['reservation_id'];

    try {
        $stmt = $conn->prepare("UPDATE reservations SET archived = 1 WHERE reservation_id = :reservation_id");
        $stmt->bindParam(':reservation_id', $reservationId, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            echo "success";
        } else {
            echo "Error: Failed to execute the archive query.";
        }
    } catch (PDOException $e) {
        http_response_code(500); // Internal Server Error
        echo "Database error: " . $e->getMessage();
    }
} else {
    http_response_code(400); // Bad Request
    echo "Error: Invalid request. Reservation ID is missing.";
}
?>