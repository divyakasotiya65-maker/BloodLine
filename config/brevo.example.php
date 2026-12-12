<?php
/**
 * Brevo Transactional Email API configuration template for BloodLine.
 * Copy this file to config/brevo.php and enter your Brevo API key and verified sender email.
 */

if (!defined('BREVO_API_KEY')) {
    define('BREVO_API_KEY', getenv('BREVO_API_KEY') ?: 'YOUR_BREVO_API_KEY');
}

if (!defined('BREVO_SENDER_EMAIL')) {
    define('BREVO_SENDER_EMAIL', getenv('BREVO_SENDER_EMAIL') ?: 'your-verified-sender@example.com');
}

if (!defined('BREVO_SENDER_NAME')) {
    define('BREVO_SENDER_NAME', getenv('BREVO_SENDER_NAME') ?: 'BloodLine');
}
