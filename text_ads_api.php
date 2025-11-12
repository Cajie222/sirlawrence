<?php
require_once 'db.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'add':
            if (empty($_POST['content'])) {
                throw new Exception('Promotion content cannot be empty.');
            }
            $stmt = $conn->prepare("INSERT INTO text_ads (content) VALUES (:content)");
            $stmt->execute([':content' => $_POST['content']]);
            $newAdId = $conn->lastInsertId();
            $stmt = $conn->prepare("SELECT * FROM text_ads WHERE id = ?");
            $stmt->execute([$newAdId]);
            $newAd = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'ad' => $newAd]);
            break;

        case 'update':
            if (empty($_POST['id']) || !isset($_POST['content'])) {
                throw new Exception('Invalid data for update.');
            }
            $stmt = $conn->prepare("UPDATE text_ads SET content = :content WHERE id = :id");
            $stmt->execute([':content' => $_POST['content'], ':id' => $_POST['id']]);
            echo json_encode(['success' => true, 'message' => 'Promotion updated.']);
            break;

        case 'delete':
            if (empty($_POST['id'])) {
                throw new Exception('Invalid ID for deletion.');
            }
            $stmt = $conn->prepare("DELETE FROM text_ads WHERE id = :id");
            $stmt->execute([':id' => $_POST['id']]);
            echo json_encode(['success' => true, 'message' => 'Promotion deleted.']);
            break;

        case 'get_active':
            $stmt = $conn->query("SELECT content FROM text_ads WHERE is_active = 1 ORDER BY created_at DESC");
            $ads = $stmt->fetchAll(PDO::FETCH_COLUMN);
            echo json_encode(['success' => true, 'ads' => $ads]);
            break;

        default:
            throw new Exception('Invalid action.');
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

/*
-- Please run this SQL query in your database (e.g., via phpMyAdmin) to create the necessary table.

CREATE TABLE `text_ads` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `content` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

*/
?>