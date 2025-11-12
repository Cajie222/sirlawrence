<?php
session_start();

// Check if the user is logged in as admin or staff
if (
    (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) &&
    (!isset($_SESSION['staff_logged_in']) || $_SESSION['staff_logged_in'] !== true)
) {
    header("Location: login.php");
    exit();
}

require_once 'db.php';

// Fetch reservations that are 'completed' and older than 7 days
try {
    $stmt = $conn->prepare("
        SELECT reservation_id, name, email, contact_number, status_update_timestamp
        FROM reservations
        WHERE status = 'completed'
        AND status_update_timestamp <= NOW() - INTERVAL 7 DAY
        AND (archived IS NULL OR archived = 0)
        ORDER BY status_update_timestamp ASC
    ");
    $stmt->execute();
    $overdue_reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Overdue Reservation Reminders - Admin</title>
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="icon" type="image/png" href="images/iCenter.png">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
        }
        .btn {
            transition: all 0.3s ease;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
    </style>
</head>
<body>
    <div class="container mx-auto p-4 sm:p-6 lg:p-8">
        <header class="mb-8">
            <h1 class="text-3xl font-bold text-gray-800">Overdue Reservation Reminders</h1>
            <p class="text-gray-500 mt-2">Send reminder emails to customers who have not collected their completed reservations after 7 days.</p>
        </header>

        <div class="mb-6">
            <a href="admin.php" class="inline-flex items-center text-sm bg-black text-white rounded-lg px-4 py-2 hover:bg-gray-800 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i>
                Back to Dashboard
            </a>
        </div>

        <!-- Response Messages -->
        <div id="responseMessage" class="hidden p-4 mb-6 rounded-lg"></div>

        <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-200">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-xl font-semibold">
                    Overdue Reservations (<?= count($overdue_reservations) ?>)
                </h2>
                <?php if (count($overdue_reservations) > 0): ?>
                <button id="sendAllRemindersBtn" class="btn bg-blue-600 text-white px-4 py-2 rounded-lg font-semibold">
                    <i class="fas fa-envelope mr-2"></i>
                    Send Reminder to All
                </button>
                <?php endif; ?>
            </div>

            <div class="overflow-x-auto">
                <?php if (empty($overdue_reservations)): ?>
                    <div class="text-center py-12 text-gray-500">
                        <i class="fas fa-check-circle text-5xl text-green-500 mb-4"></i>
                        <h3 class="text-xl font-semibold">No Overdue Reservations</h3>
                        <p>All completed reservations are within the 7-day collection period.</p>
                    </div>
                <?php else: ?>
                    <table class="min-w-full table-auto">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Reservation ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Days Overdue</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($overdue_reservations as $res): ?>
                                <?php
                                    $completedDate = new DateTime($res['status_update_timestamp']);
                                    $now = new DateTime();
                                    $daysOverdue = $now->diff($completedDate)->days - 7;
                                ?>
                                <tr id="row-<?= $res['reservation_id'] ?>">
                                    <td class="px-6 py-4 whitespace-nowrap font-mono">#<?= htmlspecialchars($res['reservation_id']) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($res['name']) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($res['email']) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="font-bold text-red-600"><?= $daysOverdue ?> day(s)</span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <button class="btn send-reminder-btn bg-green-500 text-white px-3 py-1 rounded-md text-sm" data-id="<?= $res['reservation_id'] ?>">
                                            <i class="fas fa-paper-plane mr-1"></i> Send Reminder
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const responseMessage = document.getElementById('responseMessage');

    async function sendReminder(reservationId) {
        const button = document.querySelector(`.send-reminder-btn[data-id='${reservationId}']`);
        if (button) {
            button.disabled = true;
            button.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Sending...';
        }

        try {
            const response = await fetch('send_reminders.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ reservation_id: reservationId })
            });
            const result = await response.json();

            if (result.success) {
                const row = document.getElementById(`row-${reservationId}`);
                if (row) row.style.opacity = '0.5';
                if (button) button.innerHTML = '<i class="fas fa-check"></i> Sent';
                showResponseMessage(result.message, 'success');
            } else {
                if (button) {
                    button.disabled = false;
                    button.innerHTML = '<i class="fas fa-paper-plane mr-1"></i> Send Reminder';
                }
                showResponseMessage(`Error for ID ${reservationId}: ${result.message}`, 'error');
            }
        } catch (error) {
            if (button) button.disabled = false;
            showResponseMessage('A network error occurred.', 'error');
        }
    }

    document.querySelectorAll('.send-reminder-btn').forEach(button => {
        button.addEventListener('click', () => sendReminder(button.dataset.id));
    });

    const sendAllBtn = document.getElementById('sendAllRemindersBtn');
    if (sendAllBtn) {
        sendAllBtn.addEventListener('click', async () => {
            if (!confirm('Are you sure you want to send reminders to all overdue reservations?')) return;
            
            const buttons = document.querySelectorAll('.send-reminder-btn:not(:disabled)');
            for (const button of buttons) {
                await sendReminder(button.dataset.id);
            }
            showResponseMessage('All reminders have been processed.', 'success');
        });
    }

    function showResponseMessage(message, type) {
        responseMessage.textContent = message;
        responseMessage.className = `p-4 mb-6 rounded-lg ${type === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}`;
        responseMessage.classList.remove('hidden');
        setTimeout(() => responseMessage.classList.add('hidden'), 5000);
    }
});
</script>
</body>
</html>