<?php
/**
 * OAuth Controller
 * Handles Google and Facebook OAuth login/register
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/oauth.php';
require_once __DIR__ . '/../dal/UserDAL.php';
require_once __DIR__ . '/../bll/AuthBLL.php';
require_once __DIR__ . '/../helpers/oauth.php';

class OAuthController {
    private $userDAL;

    public function __construct() {
        $this->userDAL = new UserDAL();
    }

    /**
     * Redirect user to Google OAuth
     */
    public function redirectToGoogle() {
        if (!ezymart_google_oauth_enabled()) {
            $_SESSION['login_error'] = 'Google Login is currently not enabled or credentials are not configured in Admin Settings.';
            header('Location: ' . BASE_URL . 'login.php');
            exit;
        }

        $state = bin2hex(random_bytes(16));
        $_SESSION['oauth_state_google'] = $state;

        $params = [
            'client_id' => GOOGLE_CLIENT_ID,
            'redirect_uri' => GOOGLE_REDIRECT_URI,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'access_type' => 'online',
            'state' => $state,
            'prompt' => 'select_account',
        ];
        $url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
        header('Location: ' . $url);
        exit;
    }

    /**
     * Handle Google OAuth callback
     */
    public function handleGoogleCallback($code) {
        // Handle user cancellation or denial
        if (isset($_GET['error'])) {
            $error = $_GET['error'];
            $_SESSION['login_error'] = ($error === 'access_denied') ? 'Google login was cancelled.' : 'Google authentication error: ' . htmlspecialchars($error);
            header('Location: ' . BASE_URL . 'login.php');
            exit;
        }

        // Validate state token for CSRF protection
        $state = $_GET['state'] ?? '';
        $savedState = $_SESSION['oauth_state_google'] ?? '';
        unset($_SESSION['oauth_state_google']);
        if ($savedState !== '' && !hash_equals($savedState, $state)) {
            $_SESSION['login_error'] = 'Invalid session state. Please try logging in again.';
            header('Location: ' . BASE_URL . 'login.php');
            exit;
        }

        // Exchange authorization code for access token
        $tokenData = $this->httpPost('https://oauth2.googleapis.com/token', [
            'client_id' => GOOGLE_CLIENT_ID,
            'client_secret' => GOOGLE_CLIENT_SECRET,
            'redirect_uri' => GOOGLE_REDIRECT_URI,
            'code' => $code,
            'grant_type' => 'authorization_code',
        ]);

        if (!isset($tokenData['access_token'])) {
            $errMsg = $tokenData['error_description'] ?? ($tokenData['error'] ?? 'Google authentication failed. Please check credentials in Admin Settings.');
            $_SESSION['login_error'] = 'Google login failed: ' . htmlspecialchars($errMsg);
            header('Location: ' . BASE_URL . 'login.php');
            exit;
        }

        // Get user profile info
        $userInfo = $this->httpGet(
            'https://www.googleapis.com/oauth2/v3/userinfo',
            $tokenData['access_token']
        );

        if (!isset($userInfo['email'])) {
            $userInfo = $this->httpGet(
                'https://www.googleapis.com/oauth2/v2/userinfo',
                $tokenData['access_token']
            );
        }

        if (!isset($userInfo['email'])) {
            $_SESSION['login_error'] = 'Could not retrieve email from Google. Please ensure email access permission is granted.';
            header('Location: ' . BASE_URL . 'login.php');
            exit;
        }

        $name = trim((string)($userInfo['name'] ?? ''));
        if ($name === '') {
            $name = trim(($userInfo['given_name'] ?? '') . ' ' . ($userInfo['family_name'] ?? ''));
        }
        $this->loginOrRegisterUser($name !== '' ? $name : 'Google User', $userInfo['email']);
    }

    /**
     * Redirect user to Facebook OAuth
     */
    public function redirectToFacebook() {
        if (!ezymart_facebook_oauth_enabled()) {
            $_SESSION['login_error'] = 'Facebook Login is currently not enabled or credentials are not configured in Admin Settings.';
            header('Location: ' . BASE_URL . 'login.php');
            exit;
        }

        $state = bin2hex(random_bytes(16));
        $_SESSION['oauth_state_facebook'] = $state;

        $params = [
            'client_id' => FACEBOOK_APP_ID,
            'redirect_uri' => FACEBOOK_REDIRECT_URI,
            'response_type' => 'code',
            'scope' => 'email,public_profile',
            'state' => $state,
        ];
        $url = 'https://www.facebook.com/v18.0/dialog/oauth?' . http_build_query($params);
        header('Location: ' . $url);
        exit;
    }

    /**
     * Handle Facebook OAuth callback
     */
    public function handleFacebookCallback($code) {
        // Handle user cancellation or denial
        if (isset($_GET['error'])) {
            $error = $_GET['error_description'] ?? $_GET['error'] ?? 'Cancelled';
            $_SESSION['login_error'] = 'Facebook login was cancelled or failed: ' . htmlspecialchars($error);
            header('Location: ' . BASE_URL . 'login.php');
            exit;
        }

        // Validate state token for CSRF protection
        $state = $_GET['state'] ?? '';
        $savedState = $_SESSION['oauth_state_facebook'] ?? '';
        unset($_SESSION['oauth_state_facebook']);
        if ($savedState !== '' && !hash_equals($savedState, $state)) {
            $_SESSION['login_error'] = 'Invalid session state. Please try logging in again.';
            header('Location: ' . BASE_URL . 'login.php');
            exit;
        }

        // Exchange code for access token
        $tokenData = $this->httpPost('https://graph.facebook.com/v18.0/oauth/access_token', [
            'client_id' => FACEBOOK_APP_ID,
            'client_secret' => FACEBOOK_APP_SECRET,
            'redirect_uri' => FACEBOOK_REDIRECT_URI,
            'code' => $code,
        ]);

        if (!isset($tokenData['access_token'])) {
            $errMsg = $tokenData['error']['message'] ?? 'Facebook authentication failed. Please check credentials in Admin Settings.';
            $_SESSION['login_error'] = 'Facebook login failed: ' . htmlspecialchars($errMsg);
            header('Location: ' . BASE_URL . 'login.php');
            exit;
        }

        // Get user profile info
        $userInfo = $this->httpGet(
            'https://graph.facebook.com/v18.0/me?fields=id,name,email',
            $tokenData['access_token']
        );

        $email = $userInfo['email'] ?? '';
        if (empty($email) && !empty($userInfo['id'])) {
            // Facebook accounts registered with mobile numbers may not have an email returned
            $email = $userInfo['id'] . '@facebook.cinnamonlanka.com';
        }

        if (empty($email)) {
            $_SESSION['login_error'] = 'Could not retrieve account details from Facebook. Please try email login.';
            header('Location: ' . BASE_URL . 'login.php');
            exit;
        }

        $this->loginOrRegisterUser($userInfo['name'] ?? 'Facebook User', $email);
    }

    /**
     * Login existing user or register new one from OAuth
     */
    private function loginOrRegisterUser($name, $email) {
        $user = $this->userDAL->findByEmail($email);

        if (!$user) {
            $randomPassword = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
            $this->userDAL->create($name !== '' ? $name : 'Customer', $email, $randomPassword);
            $user = $this->userDAL->findByEmail($email);
        }

        if (!$user) {
            $_SESSION['login_error'] = 'Could not sign you in. Please try again.';
            header('Location: ' . BASE_URL . 'login.php');
            exit;
        }

        $authBLL = new AuthBLL();
        $authBLL->establishCustomerSession($user);
        header('Location: ' . $authBLL->getRedirectAfterLogin());
        exit;
    }

    /**
     * HTTP POST request
     */
    private function httpPost($url, $data) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/json',
            'User-Agent: CinnamonLanka-OAuth/1.0'
        ]);
        $response = curl_exec($ch);
        curl_close($ch);
        return json_decode($response, true) ?: [];
    }

    /**
     * HTTP GET request with Bearer token
     */
    private function httpGet($url, $accessToken) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $accessToken,
            'Accept: application/json',
            'User-Agent: CinnamonLanka-OAuth/1.0'
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $response = curl_exec($ch);
        curl_close($ch);
        return json_decode($response, true) ?: [];
    }
}

// === Route handling ===
$controller = new OAuthController();
$provider = strtolower($_GET['provider'] ?? '');

// If there's a code parameter, or an error callback from the provider
if (isset($_GET['code']) || isset($_GET['error'])) {
    $code = $_GET['code'] ?? '';
    switch ($provider) {
        case 'google':
            $controller->handleGoogleCallback($code);
            break;
        case 'facebook':
            $controller->handleFacebookCallback($code);
            break;
        default:
            header('Location: ' . BASE_URL . 'login.php');
            exit;
    }
}
// Otherwise, redirect to the provider
else {
    switch ($provider) {
        case 'google':
            $controller->redirectToGoogle();
            break;
        case 'facebook':
            $controller->redirectToFacebook();
            break;
        default:
            header('Location: ' . BASE_URL . 'login.php');
            exit;
    }
}
