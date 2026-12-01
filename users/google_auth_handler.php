<?php
require_once 'includes/company_mode.php';
session_start();
header('Content-Type: application/json');
require_once '../admin/includes/db.php';
require_once 'includes/google_config.php';

// This is a simple handler that expects a JSON POST with the 'credential' (ID Token)
$data = json_decode(file_get_contents('php://input'), true);
$id_token = $data['credential'] ?? '';

if (!$id_token) {
    echo json_encode(['success' => false, 'message' => 'No credential provided']);
    exit();
}

// Verify the ID Token via Google's tokeninfo endpoint
// Using cURL because file_get_contents('https://...') is often disabled in php.ini
$url = "https://oauth2.googleapis.com/tokeninfo?id_token=" . $id_token;

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // For local testing
$response = curl_exec($ch);
curl_close($ch);

$payload = json_decode($response, true);

if (isset($payload['aud']) && $payload['aud'] === GOOGLE_CLIENT_ID) {
    $google_id = $payload['sub'];
    $email = $payload['email'];
    $fullname = $payload['name'];

    // Check if user exists with this google_id
    $stmt = $pdo->prepare("SELECT * FROM users WHERE google_id = ?");
    $stmt->execute([$google_id]);
    $user = $stmt->fetch();

    if ($user) {
        // User exists, log them in
        if ($user['status'] === 'banned') {
            echo json_encode(['success' => false, 'message' => 'Your account has been suspended.']);
            exit();
        }
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['fullname'];
        echo json_encode(['success' => true]);
    } else {
        // User doesn't exist, check if email exists
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $existing_user = $stmt->fetch();

        if ($existing_user) {
            // Update existing user with google_id
            $stmt = $pdo->prepare("UPDATE users SET google_id = ? WHERE id = ?");
            $stmt->execute([$google_id, $existing_user['id']]);

            $_SESSION['user_id'] = $existing_user['id'];
            $_SESSION['user_name'] = $existing_user['fullname'];
            echo json_encode(['success' => true]);
        } else {
            // Register new user
            $stmt = $pdo->prepare("INSERT INTO users (fullname, email, google_id, status) VALUES (?, ?, ?, 'active')");
            if ($stmt->execute([$fullname, $email, $google_id])) {
                $_SESSION['user_id'] = $pdo->lastInsertId();
                $_SESSION['user_name'] = $fullname;
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to create account']);
            }
        }
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid ID Token']);
}
?>