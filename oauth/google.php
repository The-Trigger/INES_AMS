<?php
require_once '../config/config.php';

$auth = new Auth();

// Check if Google Sign-In is properly configured
$googleClientId = getSetting('google_client_id') ?: GOOGLE_CLIENT_ID;

if (!$googleClientId || $googleClientId === 'your_google_client_id_here') {
    // Google Sign-In not configured - show helpful message
    redirect('../login.php', 'Google Sign-In is not yet configured. Please use email login or contact administrator.', 'info');
}

// Check if this is a proper Google Sign-In callback
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['credential'])) {
    $idToken = $_POST['credential'];

    if (empty($idToken)) {
        redirect('../login.php', 'Invalid Google Sign-In token. Please try again.', 'error');
    }

    try {
        // Basic JWT decoding (simplified - in production use Google's PHP client library)
        $tokenParts = explode('.', $idToken);
        if (count($tokenParts) !== 3) {
            redirect('../login.php', 'Invalid Google token format. Please try again.', 'error');
        }

        $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $tokenParts[1])), true);

        if (!$payload || !isset($payload['email'])) {
            redirect('../login.php', 'Unable to verify Google account. Please try again.', 'error');
        }

        // Extract user information
        $email = $payload['email'];
        $name = $payload['name'] ?? '';
        $firstName = $payload['given_name'] ?? '';
        $lastName = $payload['family_name'] ?? '';
        $googleId = $payload['sub'] ?? '';

        // Check if user exists with this email
        $user = $auth->getCurrentUser();
        if (!$user) {
            // Try to find existing user by email
            $existingUser = $auth->db->fetchRow("SELECT * FROM users WHERE email = ? AND status = 'active'", [$email]);

            if ($existingUser) {
                // Log in existing user
                $loginResult = $auth->login($existingUser['username'], '', false);
                if ($loginResult['success']) {
                    redirect('../index.php', 'Successfully signed in with Google!', 'success');
                }
            } else {
                // For now, just show a message that account needs to be created
                redirect('../login.php', 'No account found with this Google email. Please register first or contact administrator.', 'info');
            }
        }

        redirect('../index.php', 'Successfully signed in with Google!', 'success');

    } catch (Exception $e) {
        error_log('Google Sign-In Error: ' . $e->getMessage());
        redirect('../login.php', 'Google Sign-In failed. Please try again or use email login.', 'error');
    }

} else {
    // Direct access to this page - redirect to login with helpful message
    redirect('../login.php', 'Please use the Google Sign-In button on the login page.', 'info');
}


