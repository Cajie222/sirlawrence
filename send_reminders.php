<?php
session_start();

header('Content-Type: application/json');

// Check if the user is logged in
if (
    (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) &&
    (!isset($_SESSION['staff_logged_in']) || $_SESSION['staff_logged_in'] !== true)
) {
    echo json_encode(['success' => false, 'message' => 'Access denied.']);
    exit();
}

require_once 'db.php';
require_once 'phpmailer/PHPMailer-master/src/Exception.php';
require_once 'phpmailer/PHPMailer-master/src/PHPMailer.php';
require_once 'phpmailer/PHPMailer-master/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Sends a reminder email for an overdue reservation.
 *
 * @param array $reservation The reservation details.
 * @return void
 * @throws Exception
 */
function sendOverdueReminderEmail(array $reservation): void {
    $mail = new PHPMailer(true);

    // Server settings
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'bisligicenter@gmail.com';
    $mail->Password = 'bdeypqafizvwarqz'; // App-specific password
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;

    // Recipients
    $mail->setFrom('bisligicenter@gmail.com', 'Bislig iCenter');
    $mail->addAddress($reservation['email'], $reservation['name']);

    // Content
    $mail->isHTML(true);
    $mail->Subject = 'Reminder: Your Reservation is Waiting for Collection';
    $safeName = htmlspecialchars($reservation['name']);
    $safeReservationId = htmlspecialchars($reservation['reservation_id']);

    $mail->Body = "
        <div style='font-family: Arial, sans-serif; line-height: 1.6;'>
            <h2>Hi {$safeName},</h2>
            <p>This is a friendly reminder that your reservation (ID: <strong>{$safeReservationId}</strong>) is still waiting for you at our store.</p>
            <p>It has been over 7 days since your items were made available for collection. Please visit our store as soon as possible to collect your reserved items.</p>
            <p><strong>Please be aware that reservations not collected within a reasonable time may be subject to cancellation.</strong></p>
            <p>If you have already collected your items or have any questions, please disregard this email or contact our support team.</p>
            <br>
            <p>Thank you for choosing Bislig iCenter!</p>
            <p><strong>Bislig iCenter Team</strong></p>
        </div>
    ";

    $mail->AltBody = "Hi {$safeName},\n\nThis is a friendly reminder that your reservation (ID: {$safeReservationId}) is still waiting for collection. It has been over 7 days. Please visit our store soon to avoid cancellation.\n\nThank you,\nBislig iCenter Team";

    $mail->send();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $reservation_id = $data['reservation_id'] ?? null;

    if (!$reservation_id) {
        echo json_encode(['success' => false, 'message' => 'Missing reservation ID.']);
        exit();
    }

    try {
        $stmt = $conn->prepare("
            SELECT * FROM reservations 
            WHERE reservation_id = ? AND status = 'completed'
        ");
        $stmt->execute([$reservation_id]);
        $reservation = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$reservation) {
            echo json_encode(['success' => false, 'message' => 'Reservation not found or not completed.']);
            exit();
        }

        sendOverdueReminderEmail($reservation);

        echo json_encode(['success' => true, 'message' => 'Reminder sent successfully to ' . htmlspecialchars($reservation['email'])]);

    } catch (Exception $e) {
        error_log("Reminder Mailer Error for reservation {$reservation_id}: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Failed to send email: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}
?>