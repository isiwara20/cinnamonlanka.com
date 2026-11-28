<?php
/**
 * Email Configuration
 * 
 * Using hosting provider's SMTP server
 * Sends emails from hello@etrending.lk
 * 
 * NOTE: When running on cPanel (production), use 'localhost' as MAIL_HOST
 * since the mail server is on the same server. This avoids DNS/SSL issues.
 * If sending from external server, use 'etrending.lk' or 'mail.etrending.lk'
 */

define('MAIL_HOST', 'localhost');
define('MAIL_PORT', 587);
define('MAIL_USERNAME', 'info@cinnamonlanka.com');
define('MAIL_PASSWORD', '');
define('MAIL_FROM_EMAIL', 'info@cinnamonlanka.com');
define('MAIL_FROM_NAME', 'Cinnamon Lanka');
define('MAIL_ENCRYPTION', ''); // Empty = auto-detect (SMTPAutoTLS will try TLS if available)
