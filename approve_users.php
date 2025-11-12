<?php
session_start();
require_once 'db.php';

// Include PHPMailer (3rd-party) for sending emails
require_once 'phpmailer/PHPMailer-master/src/Exception.php';
require_once 'phpmailer/PHPMailer-master/src/PHPMailer.php';
require_once 'phpmailer/PHPMailer-master/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Helper to send JSON response and exit
function jsonResponse(array $data, int $statusCode = 200): void {
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

// Send approval/rejection email to a user
function sendUserDecisionEmail(string $toEmail, string $toName, string $decision): array {
    $result = ['success' => false, 'error' => null];
    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'bisligicenter@gmail.com';
        $mail->Password = 'bdeypqafizvwarqz';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('bisligicenter@gmail.com', 'Bislig iCenter');
        $mail->addReplyTo('bisligicenter@gmail.com', 'Bislig iCenter');

        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Invalid recipient email');
        }
        $mail->addAddress($toEmail, $toName ?: $toEmail);

        $decision = strtolower($decision);
        $safeName = htmlspecialchars($toName ?: 'there', ENT_QUOTES, 'UTF-8');
        $ctaUrl = 'https://admin.bisligicenter.com/admin/login.php';

        if ($decision === 'approved') {
            $subject = 'Your account has been approved';
            $body = '<h2>Hi ' . $safeName . ',</h2>'
                . '<p>Good news! 🎉 Your account has been <strong>approved</strong> by our admin team.</p>'
                . "<p>You can now log in and access your account at: <a href='" . htmlspecialchars($ctaUrl, ENT_QUOTES, 'UTF-8') . "'>Login Here</a></p>"
                . '<br>'
                . '<p>Thank you,<br>Bislig iCenter Team</p>';
        } elseif ($decision === 'rejected') {
            $subject = 'Your account request status';
            $body = '<h2>Hi ' . $safeName . ',</h2>'
                . '<p>We regret to inform you that your account registration has been <strong>rejected</strong>.</p>'
                . '<p>If you believe this was a mistake or wish to reapply, please contact our support team.</p>'
                . '<br>'
                . '<p>Thank you,<br>Bislig iCenter Team</p>';
        } else { // 'delete' or 'dropped'
            $subject = 'Your account has been removed';
            $body = '<h2>Hi ' . $safeName . ',</h2>'
                . '<p>This is a notification to inform you that your account has been <strong>removed</strong> from our system by an administrator.</p>'
                . '<p>If you believe this was a mistake or have any questions, please contact our support team.</p>'
                . '<br>'
                . '<p>Thank you,<br>Bislig iCenter Team</p>';
        }

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;

        $isApproved = ($decision === 'approved'); // Define $isApproved here
        $mail->AltBody = $isApproved // Now this ternary will work correctly
            ? "Hi {$toName},\n\nGood news! Your account has been approved by our admin team.\nYou can now log in here: {$ctaUrl}\n\nThank you,\nBislig iCenter Team"
            : ($decision === 'rejected'
                ? "Hi {$toName},\n\nWe regret to inform you that your account registration has been rejected.\nIf you believe this was a mistake or wish to reapply, please contact our support team.\n\nThank you,\nBislig iCenter Team"
                : "Hi {$toName},\n\nThis is a notification to inform you that your account has been removed from our system by an administrator.\nIf you believe this was a mistake or have any questions, please contact our support team.\n\nThank you,\nBislig iCenter Team");

        $mail->send();
        $result['success'] = true;
    } catch (Exception $e) {
        $result['error'] = 'Mailer error: ' . $e->getMessage();
    }
    return $result;
}
// Backward/alias function per request: call this to send user email
function sendUserEmail(string $toEmail, string $toName, string $decision): array {
    return sendUserDecisionEmail($toEmail, $toName, $decision);
}

// Handle GET requests for AJAX actions
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    if ($_GET['action'] === 'get_pending_count') {
        // Security check: Ensure an admin is logged in
        if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
            jsonResponse(['success' => false, 'error' => 'Unauthorized'], 403);
        }
        try {
            $stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE status = 'pending'");
            $stmt->execute();
            $count = $stmt->fetchColumn();
            jsonResponse(['success' => true, 'count' => (int)$count]);
        } catch (PDOException $e) {
            error_log('Get pending count error: ' . $e->getMessage());
            jsonResponse(['success' => false, 'error' => 'Database query failed.'], 500);
        }
    }
}


// Refactored function to handle all user actions
function handleUserAction(PDO $conn, string $action, int $userId): array {
    // First, fetch the user's details
    $userStmt = $conn->prepare('SELECT id, username, email FROM users WHERE id = :id');
    $userStmt->execute([':id' => $userId]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        return ['message' => 'User not found.', 'type' => 'error'];
    }

    switch ($action) {
        case 'approve':
            $stmt = $conn->prepare('UPDATE users SET status = :status, approved = 1 WHERE id = :id');
            $stmt->execute([':status' => 'approved', ':id' => $userId]);
            $send = sendUserEmail($user['email'], $user['username'], 'approved');
            if ($send['success']) {
                return ['message' => 'User approved and email sent.', 'type' => 'success'];
            }
            return ['message' => 'User approved but email failed to send. ' . ($send['error'] ?? ''), 'type' => 'error'];

        case 'reject':
            $stmt = $conn->prepare('UPDATE users SET status = :status WHERE id = :id');
            $stmt->execute([':status' => 'rejected', ':id' => $userId]);
            $send = sendUserEmail($user['email'], $user['username'], 'rejected');
            if ($send['success']) {
                return ['message' => 'User rejected and email sent.', 'type' => 'success'];
            }
            return ['message' => 'User rejected but email failed to send. ' . ($send['error'] ?? ''), 'type' => 'error'];

        case 'delete':
            // Send notification email *before* deleting the user
            $send = sendUserEmail($user['email'], $user['username'], 'delete');
            
            $stmt = $conn->prepare('DELETE FROM users WHERE id = :id');
            $stmt->execute([':id' => $userId]);

            if ($stmt->rowCount() > 0) {
                if ($send['success']) {
                    return ['message' => 'User dropped and notification email sent.', 'type' => 'success'];
                }
                return ['message' => 'User dropped, but the notification email failed to send. ' . ($send['error'] ?? ''), 'type' => 'warning'];
            }
            return ['message' => 'Failed to drop user or user not found.', 'type' => 'error'];

        default:
            return ['message' => 'Invalid action specified.', 'type' => 'error'];
    }
}

// Initialize message variables
$message = '';
$messageType = '';

// Handle POST requests for both AJAX and form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest');
    $input = $isAjax ? json_decode(file_get_contents('php://input'), true) : $_POST;

    $action = $input['action'] ?? null;
    $userId = isset($input['user_id']) ? intval($input['user_id']) : 0;

    if ($action && in_array($action, ['approve', 'reject', 'delete']) && $userId > 0) {
        $result = handleUserAction($conn, $action, $userId);
        if ($isAjax) {
            jsonResponse($result);
        }
        $message = $result['message'];
        $messageType = $result['type'];
    }
}

// Fetch all unapproved users (pending only)
$stmt = $conn->prepare('SELECT id, username, email, role FROM users WHERE approved = 0 AND (status IS NULL OR status = "pending")');
$stmt->execute();

// Fetch approved users, excluding the currently logged-in admin to prevent self-modification
$current_admin_id = $_SESSION['user_id'] ?? 0;
$approvedStmt = $conn->prepare('SELECT id, username, email, role FROM users WHERE approved = 1 AND status = "approved" AND id != :current_admin_id');
$approvedStmt->execute([':current_admin_id' => $current_admin_id]);
$approvedUsers = $approvedStmt->fetchAll(PDO::FETCH_ASSOC);
$pendingUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch recent user activity for the log
try {
    $activityLogStmt = $conn->prepare('SELECT username, role, login_time, logout_time FROM users WHERE login_time IS NOT NULL ORDER BY login_time DESC LIMIT 20');
    $activityLogStmt->execute();
    $activityLogs = $activityLogStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // If columns don't exist, fetch original data to prevent fatal error
    $activityLogStmt = $conn->prepare('SELECT username, role, last_activity AS login_time FROM users WHERE last_activity IS NOT NULL ORDER BY last_activity DESC LIMIT 20');
    $activityLogStmt->execute();
    $activityLogs = $activityLogStmt->fetchAll(PDO::FETCH_ASSOC);
}

date_default_timezone_set('Asia/Manila'); // Set to your timezone

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Approve Users - Admin Panel</title>
    <link rel="icon" type="image/png" href="images/iCenter.png">
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css">
    <style>
      body { font-family: 'Inter', sans-serif; background: #f8fafc; color: #1a202c; min-height: 100vh; }
      .container { padding: 2rem; max-width: 900px; margin: 0 auto; }
      .content-card { background: #fff; border-radius: 20px; padding: 2rem; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #e2e8f0; }
      .content-card-approved { background: #fff; border-radius: 20px; padding: 2rem; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #e2e8f0; margin-top: 20px; }
      h1 { font-size: 2.2rem; font-weight: 700; color: #1a202c; margin-bottom: 0.5rem; }
      .subtitle { color: #64748b; font-size: 1.1rem; margin-bottom: 2rem; }
      table { width: 100%; border-collapse: separate; border-spacing: 0; background: #fff; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.08); border: 1px solid #e2e8f0; }
      th, td { padding: 1rem 1.5rem; border-bottom: 1px solid #e2e8f0; text-align: left; }
      th { background: #1a202c; color: #fff; font-weight: 600; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 0.05em; }
      tr:hover { background: #f8fafc; transform: translateY(-1px); transition: all 0.3s ease; }
      tr:last-child td { border-bottom: none; }
      .btn { padding: 0.6rem 1.2rem; border-radius: 12px; font-weight: 600; font-size: 0.875rem; cursor: pointer; border: none; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 0.5rem; text-decoration: none; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
      .btn-approve { background: #0ad82a; color: #fff; border: 1px solid #0ad82a; }
      .btn-approve:hover { background: #07b21a; }
      .btn-reject { background: #d80a0a; color: #fff; border: 1px solid #d80a0a; margin-left: 8px; }
      .btn-reject:hover { background: #a30c0c; }
      .btn-back { background: #1a202c; color: #fff; border: 1px solid #1a202c; box-shadow: none; }
      .btn-back:hover { background: #2d3748; }
      .message { margin-bottom: 1.5rem; padding: 1rem 1.5rem; border-radius: 12px; font-weight: 600; border-left: 4px solid; }
      .message.success { background: #f0fdf4; color: #166534; border-left-color: #22c55e; }
      .message.error { background: #fef2f2; color: #dc2626; border-left-color: #ef4444; }
      .empty-state { text-align: center; padding: 4rem 2rem; color: #64748b; }
      .empty-state i { font-size: 4rem; margin-bottom: 1rem; opacity: 0.5; }
      @media (max-width: 1024px) {
        .container { padding: 1.5rem; }
        .content-card { padding: 1.5rem; }
        h1 { font-size: 2rem; }
      }
      @media (max-width: 768px) {
        .container { padding: 1rem; }
        .content-card { padding: 1rem; border-radius: 15px; }
        h1 { font-size: 1.5rem; }
        .subtitle { font-size: 1rem; }
        th, td { padding: 0.75rem 0.5rem; }
        .btn { padding: 0.5rem 1rem; font-size: 0.8rem; }
      }
      @media (max-width: 640px) {
        .container { padding: 0.75rem; }
        .content-card { padding: 0.75rem; border-radius: 12px; }
        h1 { font-size: 1.2rem; }
        .subtitle { font-size: 0.9rem; }
        th, td { padding: 0.5rem 0.25rem; }
        .btn { padding: 0.4rem 0.8rem; font-size: 0.75rem; gap: 0.25rem; }
      }
      @media (max-width: 480px) {
        .container { padding: 0.5rem; }
        .content-card { padding: 0.5rem; border-radius: 10px; }
        h1 { font-size: 1rem; }
        .subtitle { font-size: 0.8rem; }
        th, td { padding: 0.4rem 0.2rem; }
        .btn { padding: 0.35rem 0.7rem; font-size: 0.7rem; }
        .empty-state { padding: 2rem 1rem; }
        .empty-state i { font-size: 2.5rem; }
      }
      /* Responsive table for mobile */
      @media (max-width: 640px) {
        .overflow-x-auto { border-radius: 10px; overflow: hidden; }
        table { min-width: 100%; }
        table, thead, tbody, th, td, tr { display: block; }
        thead tr { position: absolute; top: -9999px; left: -9999px; }
        tr { border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 1rem; padding: 0.5rem; background: #f8fafc; }
        td { border: none; position: relative; padding: 0.5rem 0; padding-left: 50%; text-align: left; }
        td:before { content: attr(data-label); position: absolute; left: 0.5rem; width: 45%; font-weight: 600; color: #1a202c; }
      }
    </style>
</head>
<body>
  <header class="bg-gradient-to-r from-[#1a1a1a] to-[#2d2d2d] shadow-lg border-b border-white/10 sticky top-0 z-20 backdrop-blur-sm">
    <div class="flex justify-between items-center px-4 sm:px-6 lg:px-8 py-4 sm:py-6">      <div class="flex items-center space-x-4 lg:space-x-6 w-64">
        <div class="text-xs lg:text-sm text-white flex flex-col space-y-1">
          <span class="font-semibold text-sm lg:text-lg" id="currentDate"></span>
          <div class="text-white/80 text-xs lg:text-sm">
            <i class="ri-time-line mr-1 lg:mr-2"></i>
            <span id="currentTime"></span>
          </div>
        </div>
      </div>
      <div class="flex-1 text-center">
        <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-white">PENDING USER APPROVAL</h1>
      </div>
      <div class="w-64"></div> <!-- Spacer to balance the header -->
    </div>
  </header>
    <div class="container">
    <div class="content-card">
      <a href="admin.php" class="btn btn-back mb-6">
        <i class="fas fa-arrow-left"></i>
        Back to Dashboard
      </a>
      <?php if (!empty($message)) echo "<div class='message " . ($messageType === 'error' ? 'error' : 'success') . "'>$message</div>"; ?>
        <?php if (count($pendingUsers) === 0): ?>
        <div class="empty-state">
            <i class="fas fa-user-clock"></i>
          <h3 class="text-xl font-semibold mb-2">No Users Pending Approval</h3>
          <p>There are currently no users awaiting approval.</p>
        </div>
        <?php else: ?>
        <div class="overflow-x-auto">
            <table>
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pendingUsers as $user): ?>
                    <tr>
                  <td data-label="Username"><?php echo htmlspecialchars($user['username']); ?></td>
                  <td data-label="Email"><?php echo htmlspecialchars($user['email']); ?></td>
                  <td data-label="Role"><?php echo htmlspecialchars($user['role']); ?></td>
                  <td data-label="Action">
                            <button class="btn btn-approve user-action-btn" data-action="approve" data-user-id="<?php echo $user['id']; ?>" data-username="<?php echo htmlspecialchars($user['username']); ?>"><i class="fas fa-check"></i>Approve</button>
                            <button class="btn btn-reject user-action-btn" data-action="reject" data-user-id="<?php echo $user['id']; ?>" data-username="<?php echo htmlspecialchars($user['username']); ?>"><i class="fas fa-times"></i>Reject</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            </table>
        </div>
        <?php endif; ?>
      </div>

      <!-- Activity Log Card -->
      <div class="content-card" style="margin-top: 20px;">
        <h2 class="text-xl font-semibold mb-4">Recent User Activity</h2>
        <?php if (empty($activityLogs)): ?>
          <div class="empty-state">
            <i class="fas fa-history"></i>
            <h3 class="text-xl font-semibold mb-2">No Recent Activity</h3>
            <p>There are no user activity logs to display yet.</p>
          </div>
        <?php else: ?>
          <div class="overflow-x-auto">
            <table>
              <thead>
                <tr>
                  <th>User</th>
                  <th>Role</th>
                  <th>Date</th>
                  <th>Time In</th>
                  <th>Time Out</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($activityLogs as $log): ?>
                  <tr>
                    <td data-label="User"><?php echo htmlspecialchars($log['username']); ?></td>
                    <td data-label="Role"><?php echo htmlspecialchars($log['role']); ?></td>
                    <td data-label="Date"><?php echo date('l, F j, Y', strtotime($log['login_time'])); ?></td>
                    <td data-label="Time In"><?php echo date('h:i A', strtotime($log['login_time'])); ?></td>
                    <td data-label="Time Out">
                        <?php 
                        // Display logout time if it's set, otherwise show 'Active'
                        echo (isset($log['logout_time']) && $log['logout_time'] > $log['login_time']) ? date('h:i A', strtotime($log['logout_time'])) : '<span class="inline-flex items-center px-2 py-1 bg-green-100 text-green-800 text-xs font-medium rounded-full"><span class="w-2 h-2 mr-1 bg-green-500 rounded-full"></span>Active</span>'; 
                        ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>


      <div class="content-card-approved">
        <h2>Approved Users</h2>
        <?php if (count($approvedUsers) === 0): ?>
          <div class="empty-state">
            <i class="fas fa-user-check"></i>
            <h3 class="text-xl font-semibold mb-2">No Approved Users</h3>
            <p>There are currently no approved users.</p>
          </div>
        <?php else: ?>
          <div class="overflow-x-auto">
            <table>
              <thead>
                <tr>
                  <th>Username</th>
                  <th>Email</th>
                  <th>Role</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($approvedUsers as $user): ?>
                  <tr>
                    <td data-label="Username"><?php echo htmlspecialchars($user['username']); ?></td>
                    <td data-label="Email"><?php echo htmlspecialchars($user['email']); ?></td>
                    <td data-label="Role"><?php echo htmlspecialchars($user['role']); ?></td>
                    <td data-label="Action">
                        <button class="btn btn-reject user-action-btn" data-action="delete" data-user-id="<?php echo $user['id']; ?>" data-username="<?php echo htmlspecialchars($user['username']); ?>">
                            <i class="fas fa-trash"></i> Drop
                        </button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>

    </div>

    <!-- Action Confirmation Modal -->
    <div id="actionModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center p-4 z-50">
        <div class="bg-white rounded-2xl shadow-xl border border-gray-200 max-w-md w-full p-6">
            <div class="flex items-center mb-4">
                <div id="modalIcon" class="mr-3 text-red-500"><i class="fas fa-exclamation-triangle text-2xl"></i></div>
                <h3 id="modalTitle" class="text-lg font-semibold text-gray-900">Confirm Action</h3>
            </div>
            <p id="modalMessage" class="text-gray-700 mb-6">Are you sure?</p>
            <div class="flex justify-end gap-4">
                <button id="cancelActionBtn" class="btn bg-gray-200 text-gray-800 hover:bg-gray-300">Cancel</button>
                <button id="confirmActionBtn" class="btn btn-reject">Confirm</button>
            </div>
        </div>
    </div>

  </div>
  <!-- Email status modal -->
  <div id="emailStatusModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center p-4 z-50">
    <div class="bg-white rounded-2xl shadow-xl border border-gray-200 max-w-md w-full p-6">
      <div class="flex items-center mb-4" id="emailStatusHeader">
        <div id="emailStatusIcon" class="mr-3"></div>
        <h3 id="emailStatusTitle" class="text-lg font-semibold text-gray-900"></h3>
      </div>
      <p id="emailStatusMessage" class="text-gray-700"></p>
      <div class="mt-6 text-right">
        <button id="emailStatusClose" class="btn btn-back">OK</button>
      </div>
    </div>
  </div>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      // Current time display
      function updateTime() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('en-US', { 
          hour12: true, 
          hour: '2-digit', 
          minute: '2-digit', 
          second: '2-digit' 
        });
        const timeElement = document.getElementById('currentTime');
        if (timeElement) {
          timeElement.textContent = timeString;
        }
        // Date
        const dateString = now.toLocaleDateString('en-US', {
          weekday: 'long',
          year: 'numeric',
          month: 'long',
          day: 'numeric'
        });
        const dateElement = document.getElementById('currentDate');
        if (dateElement) {
          dateElement.textContent = dateString;
        }
      }

      // Update time and date every second
      setInterval(updateTime, 1000);
      updateTime(); // Initial call

      // --- AJAX Logic ---
      const actionModal = document.getElementById('actionModal');
      const modalTitle = document.getElementById('modalTitle');
      const modalMessage = document.getElementById('modalMessage');
      const modalIcon = document.getElementById('modalIcon');
      const confirmActionBtn = document.getElementById('confirmActionBtn');
      const cancelActionBtn = document.getElementById('cancelActionBtn');
      
      // --- Email Status Modal Logic ---
      const emailStatusModal = document.getElementById('emailStatusModal');
      const emailStatusTitle = document.getElementById('emailStatusTitle');
      const emailStatusMessage = document.getElementById('emailStatusMessage');
      const emailStatusIcon = document.getElementById('emailStatusIcon');
      const emailStatusCloseBtn = document.getElementById('emailStatusClose');

      function showStatusModal(message, type) {
        emailStatusMessage.textContent = message;
        if (type === 'success') {
          emailStatusTitle.textContent = 'Action Successful';
          emailStatusIcon.innerHTML = '<i class="fas fa-check-circle text-green-500 text-2xl"></i>';
        } else if (type === 'warning') {
            emailStatusTitle.textContent = 'Action Completed with a Warning';
            emailStatusIcon.innerHTML = '<i class="fas fa-exclamation-triangle text-yellow-500 text-2xl"></i>';
        } else { // error
          emailStatusTitle.textContent = 'An Error Occurred';
          emailStatusIcon.innerHTML = '<i class="fas fa-times-circle text-red-500 text-2xl"></i>';
        }
        emailStatusModal.classList.remove('hidden');
        emailStatusModal.classList.add('flex');
      }

      function closeStatusModal() {
        emailStatusModal.classList.add('hidden');
        emailStatusModal.classList.remove('flex');
        window.location.reload(); // Reload the page after closing the status modal
      }
      emailStatusCloseBtn.addEventListener('click', closeStatusModal);

      let currentAction = null;
      let currentUserId = null;

      function showActionModal(action, userId, username) {
          currentAction = action;
          currentUserId = userId;

          const configs = {
              approve: {
                  title: 'Confirm Approval',
                  message: `Are you sure you want to approve the user "<strong>${username}</strong>"?`,
                  icon: '<i class="fas fa-check-circle text-green-500 text-2xl"></i>',
                  buttonClass: 'btn-approve',
                  buttonText: 'Approve'
              },
              reject: {
                  title: 'Confirm Rejection',
                  message: `Are you sure you want to reject the user "<strong>${username}</strong>"?`,
                  icon: '<i class="fas fa-times-circle text-yellow-500 text-2xl"></i>',
                  buttonClass: 'btn-reject',
                  buttonText: 'Reject'
              },
              delete: {
                  title: 'Confirm Deletion',
                  message: `Are you sure you want to permanently delete the user "<strong>${username}</strong>"? This action cannot be undone.`,
                  icon: '<i class="fas fa-exclamation-triangle text-red-500 text-2xl"></i>',
                  buttonClass: 'btn-reject',
                  buttonText: 'Delete'
              }
          };

          const config = configs[action];
          modalTitle.textContent = config.title;
          modalMessage.innerHTML = config.message;
          modalIcon.innerHTML = config.icon;
          confirmActionBtn.className = `btn ${config.buttonClass}`;
          confirmActionBtn.textContent = config.buttonText;

          actionModal.classList.remove('hidden');
          actionModal.classList.add('flex');
      }

      function closeActionModal() {
          actionModal.classList.add('hidden');
          actionModal.classList.remove('flex');
      }

      document.querySelectorAll('.user-action-btn').forEach(button => {
          button.addEventListener('click', function() {
              const action = this.dataset.action;
              const userId = this.dataset.userId;
              const username = this.dataset.username;
              showActionModal(action, userId, username);
          });
      });

      cancelActionBtn.addEventListener('click', closeActionModal);
      actionModal.addEventListener('click', (e) => {
          if (e.target === actionModal) closeActionModal();
      });

      confirmActionBtn.addEventListener('click', async function() {
          if (!currentAction || !currentUserId) return;

          this.disabled = true;
          this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';

          try {
              const response = await fetch('approve_users.php', {
                  method: 'POST',
                  headers: {
                      'Content-Type': 'application/json',
                      'X-Requested-With': 'XMLHttpRequest'
                  },
                  body: JSON.stringify({
                      action: currentAction,
                      user_id: currentUserId
                  })
              });

              const result = await response.json();

              // Show the status modal with the result from the server
              showStatusModal(result.message, result.type);

          } catch (error) {
              console.error('AJAX Error:', error);
              showStatusModal('A network error occurred. Please try again.', 'error');
          } finally {
              this.disabled = false;
              // The button text will be reset on page reload, so no need to reset it here.
              closeActionModal();
          }
      });
    });
  </script>
</body>
</html>