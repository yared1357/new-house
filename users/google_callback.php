<?php
require_once 'includes/company_mode.php';
session_start();
require_once '../admin/includes/db.php';
require_once 'includes/google_config.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

if (isset($_GET['error'])) {
    showError('Google sign-in was cancelled or denied.');
    exit();
}

$code = $_GET['code'] ?? '';
$state = $_GET['state'] ?? '';
$expectedState = $_SESSION['google_oauth_state'] ?? null;
unset($_SESSION['google_oauth_state']);

if (
    !is_string($code) ||
    $code === '' ||
    !is_string($state) ||
    !is_array($expectedState) ||
    !isset($expectedState['value'], $expectedState['flow']) ||
    !is_string($expectedState['value']) ||
    !is_string($expectedState['flow']) ||
    !hash_equals($expectedState['value'], $state) ||
    !in_array($expectedState['flow'], ['login', 'signup'], true)
) {
    showError('The Google sign-in request could not be verified. Please try again.');
    exit();
}

$flow = $expectedState['flow'];
$tokenData = http_build_query([
    'code' => $code,
    'client_id' => GOOGLE_CLIENT_ID,
    'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'grant_type' => 'authorization_code',
]);

$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $tokenData,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
]);
$tokenResponse = curl_exec($ch);
$curlError = curl_error($ch);
$tokenStatus = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
curl_close($ch);

if ($tokenResponse === false || $curlError || $tokenStatus !== 200) {
    showError('Google could not complete sign-in. Please check the OAuth redirect URI and try again.');
    exit();
}

$token = json_decode($tokenResponse, true);
if (!is_array($token) || empty($token['access_token'])) {
    showError('Google did not return an access token. Please try again.');
    exit();
}

$ch = curl_init('https://www.googleapis.com/oauth2/v3/userinfo');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token['access_token']],
]);
$userinfoResponse = curl_exec($ch);
$curlError = curl_error($ch);
$userinfoStatus = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
curl_close($ch);

if ($userinfoResponse === false || $curlError || $userinfoStatus !== 200) {
    showError('Could not fetch your Google profile. Please try again.');
    exit();
}

$userinfo = json_decode($userinfoResponse, true);
if (
    !is_array($userinfo) ||
    empty($userinfo['sub']) ||
    empty($userinfo['email']) ||
    ($userinfo['email_verified'] ?? false) !== true
) {
    showError('Google did not provide a verified email address. Please use another account.');
    exit();
}

$googleId = $userinfo['sub'];
$email = $userinfo['email'];
$fullname = $userinfo['name'] ?? 'User';

try {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE google_id = ? LIMIT 1');
    $stmt->execute([$googleId]);
    $user = $stmt->fetch();

    if (!$user) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && !empty($user['google_id']) && $user['google_id'] !== $googleId) {
            showError('This email is already linked to a different Google account.');
            exit();
        } elseif ($user && empty($user['google_id'])) {
            $stmt = $pdo->prepare('UPDATE users SET google_id = ? WHERE id = ?');
            $stmt->execute([$googleId, $user['id']]);
        } elseif (!$user && $flow === 'login') {
            showError('No account was found for this Google email. Please sign up first.');
            exit();
        } elseif (!$user) {
            $randomPassword = bin2hex(random_bytes(32));
            $passwordHash = password_hash($randomPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                "INSERT INTO users (fullname, email, google_id, password, status) VALUES (?, ?, ?, ?, 'active')"
            );
            $stmt->execute([$fullname, $email, $googleId, $passwordHash]);
            $user = [
                'id' => $pdo->lastInsertId(),
                'fullname' => $fullname,
                'status' => 'active',
            ];
        }
    }

    if ($user['status'] === 'banned') {
        showError('Your account has been suspended. Please contact support.');
        exit();
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['fullname'];
    header('Location: index.php');
    exit();
} catch (PDOException $e) {
    error_log('Google sign-in database error: ' . $e->getMessage());
    showError('A database error occurred. Please try again.');
}

function showError(string $message): void
{
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Sign-In Error | LuxeEstate</title>
        <script src="https://cdn.tailwindcss.com"></script>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700&display=swap" rel="stylesheet">
        <style>body { font-family: 'Outfit', sans-serif; }</style>
    </head>
    <body class="min-h-screen bg-gray-50 flex items-center justify-center px-4">
        <div class="max-w-sm w-full bg-white rounded-3xl shadow-xl p-8 text-center">
            <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h1 class="text-xl font-bold text-gray-900 mb-2">Sign-In Failed</h1>
            <p class="text-gray-500 text-sm mb-6"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
            <div class="flex gap-3 justify-center">
                <a href="login.php"
                    class="inline-block bg-blue-600 text-white font-bold px-5 py-3 rounded-full text-sm hover:bg-blue-700 transition-colors">
                    Try Again
                </a>
                <a href="../index.php"
                    class="inline-block bg-gray-100 text-gray-700 font-bold px-5 py-3 rounded-full text-sm hover:bg-gray-200 transition-colors">
                    Go Home
                </a>
            </div>
        </div>
    </body>
    </html>
    <?php
}
