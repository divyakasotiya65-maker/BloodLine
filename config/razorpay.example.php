<?php
/**
 * Razorpay configuration template for the "Support BloodLine" page.
 * Copy this file to config/razorpay.php and enter your keys. Never commit config/razorpay.php.
 *
 * Get test keys from Razorpay Dashboard > Test Mode > Account & Settings > API Keys.
 * The page stays switched off until valid keys are entered.
 */

// Keep 'test' until every payment test passes. Switch to 'live' only together with rzp_live_ keys:
// keys that do not match this mode are refused.
define('RAZORPAY_MODE', 'test');

define('RAZORPAY_KEY_ID', 'YOUR_RAZORPAY_KEY_ID');

// Used only on the server. It is never sent to the browser.
define('RAZORPAY_KEY_SECRET', 'YOUR_RAZORPAY_KEY_SECRET');
