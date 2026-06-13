<?php

/**
 * mail_config.php  –  ResumeVault Mail Configuration
 * ══════════════════════════════════════════════════════════════════════
 *
 * ┌─────────────────────────────────────────────────────────────────────┐
 * │  DO NOT EDIT anything except the constants in this section         │
 * └─────────────────────────────────────────────────────────────────────┘
 *
 * GoDaddy SMTP settings for 7hills-manpower.com:
 *   Outgoing Server : 7hills-manpower.com
 *   SMTP Port       : 465  (SSL)
 *   Username        : admin@7hills-manpower.com
 *   Password        : 7Hills@123
 *
 * XAMPP local testing:
 *   Change MAIL_HOST to 'smtp.gmail.com' or use Mailtrap (mailtrap.io)
 *   and update credentials accordingly.
 */

// ── SMTP credentials ─────────────────────────────────────────────────────────
if (!defined('MAIL_HOST'))     define('MAIL_HOST',      'mail.7hills-manpower.com');
if (!defined('MAIL_PORT'))     define('MAIL_PORT',      465);
if (!defined('MAIL_USER'))     define('MAIL_USER',      'admin@7hills-manpower.com');
if (!defined('MAIL_PASS'))     define('MAIL_PASS',      '7Hills@123');
if (!defined('MAIL_FROM'))     define('MAIL_FROM',      'admin@7hills-manpower.com');
if (!defined('MAIL_FROM_NAME')) define('MAIL_FROM_NAME', '7hillsTS ResumeVault');
if (!defined('MAIL_ENCRYPT'))  define('MAIL_ENCRYPT',   'PHPMailer::ENCRYPTION_SMTPS');   // 'ssl' for port 465, 'tls' for 587

/**
 * sendResetEmail()
 *
 * Sends a password-reset email using PHPMailer over SMTP.
 *
 * @param  string $toEmail      Recipient email address
 * @param  string $toName       Recipient display name (username)
 * @param  string $resetToken   The raw reset token (48-char hex string)
 * @param  string $resetUrl     Full URL of the reset page (login.php)
 * @return bool                 true on success, false on failure
 * @throws \Exception           Re-throws PHPMailer exceptions with readable message
 */
function sendResetEmail(string $toEmail, string $toName, string $resetToken, string $resetUrl): bool
{
  // PHPMailer is loaded via Composer autoloader (vendor/autoload.php)
  if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
    throw new \RuntimeException(
      'PHPMailer not found. Run: composer require phpmailer/phpmailer  ' .
        'or upload the vendor/ folder to the server.'
    );
  }

  $mail = new \PHPMailer\PHPMailer\PHPMailer(true); // true = throw exceptions

  // ── SMTP configuration ────────────────────────────────────────────────────
  $mail->isSMTP();
  $mail->Host        = MAIL_HOST;
  $mail->SMTPAuth    = true;
  $mail->Username    = MAIL_USER;
  $mail->Password    = MAIL_PASS;
  $mail->SMTPSecure  = MAIL_ENCRYPT;   // 'ssl' for port 465
  $mail->Port        = MAIL_PORT;      // 465

  // GoDaddy shared hosting sometimes needs this to accept its own SSL cert
  $mail->SMTPOptions = [
    'ssl' => [
      'verify_peer'       => false,
      'verify_peer_name'  => false,
      'allow_self_signed' => true,
    ],
  ];

  // ── From / To ─────────────────────────────────────────────────────────────
  $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
  $mail->addAddress($toEmail, $toName);
  $mail->addReplyTo(MAIL_FROM, MAIL_FROM_NAME);

  // ── Content ───────────────────────────────────────────────────────────────
  $mail->isHTML(true);
  $mail->CharSet = 'UTF-8';
  $mail->Subject = '7hillsTS ResumeVault — Password Reset';

  // Token expires in 1 hour
  $expiryTime  = date('d M Y, h:i A', time() + 3600);
  $safeToken   = htmlspecialchars($resetToken, ENT_QUOTES, 'UTF-8');
  $safeEmail   = htmlspecialchars($toEmail,    ENT_QUOTES, 'UTF-8');
  $safeName    = htmlspecialchars($toName,     ENT_QUOTES, 'UTF-8');
  $safeUrl     = htmlspecialchars($resetUrl,   ENT_QUOTES, 'UTF-8');

  $mail->Body = '
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f0f4f8;font-family:Arial,sans-serif">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f0f4f8;padding:30px 0">
  <tr><td align="center">
    <table width="520" cellpadding="0" cellspacing="0"
           style="background:#ffffff;border-radius:14px;overflow:hidden;
                  box-shadow:0 4px 24px rgba(0,0,0,.10);max-width:520px;width:100%">

      <!-- Header -->
      <tr>
        <td style="background:linear-gradient(135deg,#87CEEB 0%,#48CAE4 50%,#e87722 100%);
                   padding:28px 32px;text-align:center">
          <h1 style="margin:0;color:#ffffff;font-size:22px;font-weight:700;
                     text-shadow:0 1px 3px rgba(0,0,0,.3)">
            &#128274; Password Reset Request
          </h1>
          <p style="margin:6px 0 0;color:rgba(255,255,255,.85);font-size:13px">
            7hillsTS ResumeVault Screener
          </p>
        </td>
      </tr>

      <!-- Body -->
      <tr>
        <td style="padding:32px 36px">
          <p style="margin:0 0 18px;font-size:15px;color:#1a1d2e;line-height:1.6">
            Hello <strong>' . $safeName . '</strong>,
          </p>
          <p style="margin:0 0 18px;font-size:14px;color:#5a6072;line-height:1.6">
            We received a password reset request for your account
            (<strong>' . $safeEmail . '</strong>).
            Use the token below to reset your password.
          </p>

          <!-- Token box -->
          <div style="background:#f0f4f8;border:2px dashed #48CAE4;border-radius:10px;
                      padding:18px 24px;text-align:center;margin:24px 0">
            <p style="margin:0 0 6px;font-size:12px;color:#9098b5;font-weight:600;
                      letter-spacing:.08em;text-transform:uppercase">
              Your Reset Token
            </p>
            <p style="margin:0;font-family:\'Courier New\',monospace;font-size:15px;
                      font-weight:700;color:#1a1d2e;word-break:break-all;
                      letter-spacing:.04em">
              ' . $safeToken . '
            </p>
          </div>

          <!-- Steps -->
          <ol style="margin:0 0 24px;padding-left:20px;font-size:14px;
                     color:#5a6072;line-height:1.8">
            <li>Go to the <a href="' . $safeUrl . '" style="color:#e87722">ResumeVault Login page</a></li>
            <li>Click the <strong>Reset Password</strong> tab</li>
            <li>Enter your email, click <em>Send Reset Token</em></li>
            <li>Paste the token above and set your new password</li>
          </ol>

          <!-- Expiry warning -->
          <div style="background:#fffbeb;border:1px solid #fcd34d;border-radius:8px;
                      padding:12px 18px;margin-bottom:24px">
            <p style="margin:0;font-size:13px;color:#92400e">
              &#9888;&nbsp; This token expires at <strong>' . $expiryTime . '</strong>.
              If you did not request this, you can ignore this email.
            </p>
          </div>

          <p style="margin:0;font-size:13px;color:#9098b5;line-height:1.6">
            If you have trouble, contact your system administrator.
          </p>
        </td>
      </tr>

      <!-- Footer -->
      <tr>
        <td style="background:#f8f9fc;border-top:1px solid #e4e8f0;
                   padding:16px 36px;text-align:center">
          <p style="margin:0;font-size:12px;color:#9098b5">
            &copy; ' . date('Y') . ' 7hillsTS &middot; ResumeVault Screener &middot;
            <a href="' . $safeUrl . '" style="color:#e87722;text-decoration:none">
              7hills-manpower.com
            </a>
          </p>
        </td>
      </tr>

    </table>
  </td></tr>
</table>
</body>
</html>';

  // Plain-text fallback (for email clients that don't render HTML)
  $mail->AltBody =
    "Hello {$toName},\n\n" .
    "Your ResumeVault password reset token is:\n\n" .
    "  {$resetToken}\n\n" .
    "Steps:\n" .
    "1. Go to: {$resetUrl}\n" .
    "2. Click the Reset Password tab\n" .
    "3. Enter your email and click Send Reset Token\n" .
    "4. Paste the token above and set your new password\n\n" .
    "This token expires in 1 hour.\n\n" .
    "If you did not request this, ignore this email.\n\n" .
    "— 7hillsTS ResumeVault";

  return $mail->send();
}
