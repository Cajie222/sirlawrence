<?php
session_start();

// Check if the user is logged in
if (
    (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) &&
    (!isset($_SESSION['staff_logged_in']) || $_SESSION['staff_logged_in'] !== true)
) {
    http_response_code(403);
    echo "Access denied. Please log in.";
    exit();
}

require_once 'db.php';

// Include PHPMailer for sending emails
require_once 'phpmailer/PHPMailer-master/src/Exception.php';
require_once 'phpmailer/PHPMailer-master/src/PHPMailer.php';
require_once 'phpmailer/PHPMailer-master/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reservation_id = $_POST['reservation_id'] ?? null;
    $status = $_POST['status'] ?? null;

    if (!$reservation_id || !$status) {
        http_response_code(400);
        echo "Error: Missing reservation ID or status.";
        exit();
    }

    try {
        // Fetch reservation details before updating
        $stmt = $conn->prepare("SELECT * FROM reservations WHERE reservation_id = ?");
        $stmt->execute([$reservation_id]);
        $reservation = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$reservation) {
            http_response_code(404);
            echo "Error: Reservation not found.";
            exit();
        }

        // Update the status and the status update timestamp in the database
        $updateStmt = $conn->prepare("
            UPDATE reservations 
            SET STATUS = ?, status_update_timestamp = NOW() 
            WHERE reservation_id = ?
        ");
        $updateStmt->execute([$status, $reservation_id]);

        // If status is 'completed', send an email notification
        if ($status === 'completed') {
            sendCompletionEmail($reservation);
        }

        echo "success";

    } catch (PDOException $e) {
        http_response_code(500);
        error_log("Database error in update_status.php: " . $e->getMessage());
        echo "Database error: " . $e->getMessage();
    } catch (Exception $e) {
        http_response_code(500);
        error_log("General error in update_status.php: " . $e->getMessage());
        echo "An error occurred: " . $e->getMessage();
    }
}

/**
 * Sends a completion notification email to the customer.
 *
 * @param array $reservation The reservation details.
 * @return void
 */
function sendCompletionEmail(array $reservation): void {
    $mail = new PHPMailer(true);

    try {
        // Server settings from approve_users.php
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

        // Collect product names
        $productNames = [];
        for ($i = 1; $i <= 5; $i++) {
            if (!empty($reservation["product_name_$i"])) {
                $productNames[] = htmlspecialchars($reservation["product_name_$i"]);
            }
        }
        $productList = !empty($productNames) ? '<ul><li>' . implode('</li><li>', $productNames) . '</li></ul>' : 'your reserved product(s)';

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Your Reservation is Ready for Collection!';
        $safeName = htmlspecialchars($reservation['name']);
        $safeReservationId = htmlspecialchars($reservation['reservation_id']);

        $mail->Body = "
            <div style='font-family: Arial, sans-serif; line-height: 1.6;'>
                <h2>Hi {$safeName},</h2>
                <p>Great news! Your reservation (ID: <strong>{$safeReservationId}</strong>) has been processed and is now ready for collection.</p>
                <p><strong>Reserved Items:</strong></p>
                {$productList}
                <p>Please visit our store within <strong>3 days</strong> to collect your items. Don't forget to bring a valid ID for verification.</p>
                <p>If you have any questions, feel free to reply to this email or contact our support team.</p>
                <br>
                <p>Thank you for choosing Bislig iCenter!</p>
                <p><strong>Bislig iCenter Team</strong></p>
            </div>
        ";

        $mail->AltBody = "Hi {$safeName},\n\nGreat news! Your reservation (ID: {$safeReservationId}) has been processed and is now ready for collection.\n\nPlease visit our store within 7 days to collect your items. Don't forget to bring a valid ID for verification.\n\nThank you for choosing Bislig iCenter!\nBislig iCenter Team";

        $mail->send();
        error_log("Completion email sent successfully to " . $reservation['email']);

    } catch (Exception $e) {
        // Log the error, but don't block the main process.
        // The status update is more critical than the email notification.
        error_log("Mailer Error for reservation {$reservation['reservation_id']}: " . $mail->ErrorInfo);
    }
}
?>