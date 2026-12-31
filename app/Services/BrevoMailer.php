<?php
/**
 * BrevoMailer: sends transactional emails via Brevo REST API v3.
 */
class BrevoMailer
{
    private const API_URL = 'https://api.brevo.com/v3/smtp/email';

    public static function isConfigured(): bool
    {
        return defined('BREVO_API_KEY')
            && trim((string)BREVO_API_KEY) !== ''
            && strpos((string)BREVO_API_KEY, 'YOUR_') !== 0
            && defined('BREVO_SENDER_EMAIL')
            && filter_var(BREVO_SENDER_EMAIL, FILTER_VALIDATE_EMAIL) !== false
            && function_exists('curl_init');
    }

    /** Log the technical reason and return a message that is safe to show. */
    private static function fail(string $reason): array
    {
        error_log('BrevoMailer: ' . $reason);
        return ['ok' => false, 'message' => 'The email could not be sent. Please try again later.'];
    }

    /**
     * Send a password reset email containing both a 6-digit code and a reset link.
     *
     * @param string $role 'donor' or 'hospital'
     * @return array{ok: bool, message: string}
     */
    public static function sendPasswordResetEmail(
        string $toEmail,
        string $toName,
        string $otpCode,
        string $resetUrl,
        string $role = 'donor'
    ): array {
        $words = $role === 'hospital'
            ? ['title' => 'Reset Your Hospital Password', 'account' => 'hospital account password', 'button' => 'Reset Password', 'secret' => 'password']
            : ['title' => 'Reset Your Donor PIN / Password', 'account' => 'Donor Portal PIN / Password', 'button' => 'Reset PIN / Password', 'secret' => 'PIN'];
        $subject = 'BloodLine - ' . $words['title'];
        $safeName = htmlspecialchars($toName, ENT_QUOTES, 'UTF-8');
        $safeOtp = htmlspecialchars($otpCode, ENT_QUOTES, 'UTF-8');
        $safeUrl = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');

        $htmlContent = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>{$words['title']}</title>
</head>
<body style="margin:0;padding:0;background-color:#fff6f7;font-family:Arial,Helvetica,sans-serif;color:#17263a;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:28px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background:#ffffff;border:1px solid #f0d7db;border-radius:14px;overflow:hidden;">
          <tr>
            <td style="background:#c80c23;padding:22px 26px;color:#ffffff;">
              <div style="font-size:22px;font-weight:700;letter-spacing:0.2px;">BloodLine</div>
              <div style="font-size:13px;color:#ffe6e9;margin-top:4px;">Every Drop Connects a Life</div>
            </td>
          </tr>
          <tr>
            <td style="padding:26px;">
              <h2 style="margin:0 0 10px;font-size:20px;color:#17263a;">{$words['title']}</h2>
              <p style="margin:0 0 14px;font-size:14.5px;line-height:1.55;color:#3c4a5e;">
                Hello {$safeName},
              </p>
              <p style="margin:0 0 18px;font-size:14.5px;line-height:1.55;color:#3c4a5e;">
                We received a request to reset your BloodLine {$words['account']}. Use the 6-digit verification code below or click the reset button. This request expires in <strong>15 minutes</strong>.
              </p>
              <div style="background:#fff2f3;border:1px dashed #e50922;border-radius:10px;padding:16px;text-align:center;margin:0 0 20px;">
                <div style="font-size:12px;text-transform:uppercase;letter-spacing:1px;color:#8f1423;font-weight:700;margin-bottom:6px;">Your 6-Digit Reset Code</div>
                <div style="font-size:30px;font-weight:800;letter-spacing:6px;color:#c80c23;">{$safeOtp}</div>
              </div>
              <p style="text-align:center;margin:0 0 22px;">
                <a href="{$safeUrl}" style="display:inline-block;background:#e50922;color:#ffffff;text-decoration:none;font-weight:700;font-size:14.5px;padding:12px 24px;border-radius:8px;">
                  {$words['button']}
                </a>
              </p>
              <p style="margin:0 0 8px;font-size:12.5px;line-height:1.5;color:#647183;">
                If the button does not work, copy and paste this link into your browser:
              </p>
              <p style="margin:0 0 18px;font-size:12px;word-break:break-all;color:#526075;">
                {$safeUrl}
              </p>
              <p style="margin:0;font-size:12.5px;line-height:1.5;color:#647183;border-top:1px solid #f0dfe1;padding-top:14px;">
                If you did not request a password reset, you can safely ignore this email. Your existing {$words['secret']} will remain unchanged.
              </p>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;

        $textContent = "Hello {$toName},\n\n"
            . "We received a request to reset your BloodLine {$words['account']}.\n"
            . "Your 6-digit reset code is: {$otpCode}\n"
            . "Or open this link: {$resetUrl}\n\n"
            . "This code and link expire in 15 minutes. If you did not request this, please ignore this email.\n";

        return self::send($toEmail, $toName, $subject, $htmlContent, $textContent);
    }

    /**
     * Send an email using the Brevo v3 transactional email endpoint.
     *
     * @return array{ok: bool, message: string}
     */
    public static function send(
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlContent,
        string $textContent = ''
    ): array {
        if (!self::isConfigured()) {
            return self::fail('API key, sender email, or the cURL extension is missing.');
        }

        $payload = [
            'sender' => [
                'name'  => defined('BREVO_SENDER_NAME') ? BREVO_SENDER_NAME : 'BloodLine',
                'email' => BREVO_SENDER_EMAIL,
            ],
            'to' => [
                [
                    'email' => $toEmail,
                    'name'  => $toName !== '' ? $toName : $toEmail,
                ],
            ],
            'subject'     => $subject,
            'htmlContent' => $htmlContent,
        ];

        if ($textContent !== '') {
            $payload['textContent'] = $textContent;
        }

        $ch = curl_init(self::API_URL);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTPHEADER     => [
                'accept: application/json',
                'api-key: ' . BREVO_API_KEY,
                'content-type: application/json',
            ],
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);

        $responseBody = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($responseBody === false) {
            return self::fail('connection failed: ' . $curlError);
        }

        if ($httpCode >= 200 && $httpCode < 300) {
            return ['ok' => true, 'message' => 'Reset email sent successfully.'];
        }

        $decoded = json_decode($responseBody, true);
        $apiError = is_array($decoded) && !empty($decoded['message'])
            ? (string)$decoded['message']
            : "Brevo API returned HTTP {$httpCode}.";

        return self::fail($apiError);
    }
}
