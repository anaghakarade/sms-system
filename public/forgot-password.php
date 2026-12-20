<?php
session_start();
require_once __DIR__ . "/../config/db.php";

$message = "";
$message_type = "";
$reset_link = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $email = trim($_POST['email'] ?? '');

  if (!$email) {
    $message = "Please enter your email address.";
    $message_type = "danger";
  } else {
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 1) {
      $user = $res->fetch_assoc();
      $user_id = $user['id'];

      // Generate secure token
      $token = bin2hex(random_bytes(32));
      $expires = date("Y-m-d H:i:s", strtotime("+1 hour"));

      $stmt_update = $conn->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?");
      $stmt_update->bind_param("ssi", $token, $expires, $user_id);
      if ($stmt_update->execute()) {
        $message = "A password reset link has been generated successfully.";
        $message_type = "success";

        // Construct the reset URL
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
        $host = $_SERVER['HTTP_HOST'];
        $reset_link = $protocol . $host . "/sms-system/public/reset-password.php?token=" . $token;

        // Log this to system logs for safety
        $log_msg = "Password reset link requested for " . $email;
        $stmt_log = $conn->prepare("INSERT INTO system_logs (type, message) VALUES ('auth_warning', ?)");
        $stmt_log->bind_param("s", $log_msg);
        $stmt_log->execute();
      } else {
        $message = "Failed to generate token. Try again.";
        $message_type = "danger";
      }
    } else {
      // Keep user guessing for security, but say check mail (or show mock message)
      $message = "If the email is registered, a password reset link will be active.";
      $message_type = "info";
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Reset Password | SMSFlow</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?: time() ?>" rel="stylesheet">
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="auth-body">

  <main class="auth-card">
    <div class="mb-4">
      <div class="auth-brand">
        <span class="sidebar-logo-mark" aria-hidden="true"><i data-lucide="message-circle"></i></span>
        <span>SMSFlow</span>
      </div>
      <span class="gold-rule mb-3"></span>
      <h1 class="auth-title">Reset password</h1>
      <p class="auth-subtitle">Enter your registered email to generate a recovery link</p>
    </div>

    <?php if ($message): ?>
      <div class="alert alert-<?= $message_type ?> py-2 text-center small" role="alert">
        <?= htmlspecialchars($message) ?>
      </div>
    <?php endif; ?>

    <?php if ($reset_link): ?>
      <div class="alert alert-warning py-3 mb-4 text-start small" style="word-break: break-all;">
        <h6 class="fw-semibold mb-1 d-flex align-items-center gap-1"><i data-lucide="circle-help" style="width:15px;height:15px;" aria-hidden="true"></i> Local Testing Link</h6>
        <p class="mb-2">Since email SMTP is disabled on localhost, use the generated link below:</p>
        <a href="<?= htmlspecialchars($reset_link) ?>" class="btn btn-sm btn-outline-light w-100 font-monospace text-truncate" style="font-size: 0.75rem;"><?= htmlspecialchars($reset_link) ?></a>
      </div>
    <?php endif; ?>

    <form method="POST">
      <div class="mb-4">
        <label for="email" class="form-label">Registered Email Address</label>
        <input type="email" id="email" name="email" class="form-control" placeholder="you@company.com" autocomplete="email" required>
      </div>

      <button type="submit" class="btn btn-primary w-100 py-2">
        Request Reset Link
      </button>
    </form>

    <div class="text-center mt-4 pt-3 border-top" style="border-color: var(--border-color) !important;">
      <a href="login.php" class="auth-link"><i data-lucide="arrow-left" style="width:15px;height:15px;" aria-hidden="true"></i> Back to Sign In</a>
    </div>
  </main>

  <script>if (window.lucide) lucide.createIcons();</script>
</body>

</html>