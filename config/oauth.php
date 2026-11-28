<?php
/**
 * OAuth Configuration
 * Supports dynamic configuration via Admin Dashboard with fallback to environment/constants.
 *
 * GOOGLE:
 * 1. Go to https://console.cloud.google.com/
 * 2. Create a project -> APIs & Services -> Credentials
 * 3. Create OAuth 2.0 Client ID (Web Application)
 * 4. Set Authorized redirect URI to your live callback URL below
 *
 * FACEBOOK:
 * 1. Go to https://developers.facebook.com/
 * 2. Create an App -> add Facebook Login
 * 3. Set Valid OAuth Redirect URI to your live callback URL below
 */

require_once __DIR__ . '/app.php';
require_once __DIR__ . '/../helpers/store.php';

// Google OAuth
$dbGoogleClientId = function_exists('store_setting') ? store_setting('google_client_id', '') : '';
$dbGoogleClientSecret = function_exists('store_setting') ? store_setting('google_client_secret', '') : '';

if (!defined('GOOGLE_CLIENT_ID')) {
    define('GOOGLE_CLIENT_ID', $dbGoogleClientId !== '' ? $dbGoogleClientId : 'YOUR_GOOGLE_CLIENT_ID_HERE');
}
if (!defined('GOOGLE_CLIENT_SECRET')) {
    define('GOOGLE_CLIENT_SECRET', $dbGoogleClientSecret !== '' ? $dbGoogleClientSecret : 'YOUR_GOOGLE_CLIENT_SECRET_HERE');
}
if (!defined('GOOGLE_REDIRECT_URI')) {
    define('GOOGLE_REDIRECT_URI', absolute_url('controllers/OAuthController.php?provider=google'));
}

// Facebook OAuth
$dbFacebookAppId = function_exists('store_setting') ? store_setting('facebook_app_id', '') : '';
$dbFacebookAppSecret = function_exists('store_setting') ? store_setting('facebook_app_secret', '') : '';

if (!defined('FACEBOOK_APP_ID')) {
    define('FACEBOOK_APP_ID', $dbFacebookAppId !== '' ? $dbFacebookAppId : 'YOUR_FACEBOOK_APP_ID_HERE');
}
if (!defined('FACEBOOK_APP_SECRET')) {
    define('FACEBOOK_APP_SECRET', $dbFacebookAppSecret !== '' ? $dbFacebookAppSecret : 'YOUR_FACEBOOK_APP_SECRET_HERE');
}
if (!defined('FACEBOOK_REDIRECT_URI')) {
    define('FACEBOOK_REDIRECT_URI', absolute_url('controllers/OAuthController.php?provider=facebook'));
}
