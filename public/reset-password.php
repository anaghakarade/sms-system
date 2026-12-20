<?php
session_start();
require_once __DIR__ . "/../config/db.php";

$message = "";
$message_type = "";
$valid_token = false;
$user_id = null;

$token = trim($_GET['token'] ?? $_POST['token'] ?? '');

if (!$token) {
  $message = "Invalid or missing recovery token.";
  $message_type = "danger";
} else {
  // Verify token exists and is not expired
  $stmt = $conn->prepare("SELECT id, email FROM users WHERE reset_token = ? AND reset_expires > NOW()");
  $stmt->bind_param("s", $token);
  $stmt->execute();
  $res = $stmt->get_result();

  if ($res->num_rows === 1) {
    $user = $res->fetch_assoc();
    $user_id = $user['id'];
    $valid_token = true;

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
      $password = trim($_POST['password'] ?? '');
      $confirm_password = trim($_POST['confirm_password'] ?? '');

      if (strlen($password) < 6) {
        $message = "Password must be at least 6 characters long.";
        $message_type = "danger";
      } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";
        $message_type = "danger";
      } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt_update = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?");
        $stmt_update->bind_param("si", $hashed, $user_id);
        if ($stmt_update->execute()) {
          $message = "Password updated successfully! Redirecting to login...";
          $message_type = "success";
          $valid_token = false; // Hide form on success

          // Log system action
          $log_msg = "Password reset successfully for " . $user['email'];
          $stmt_log = $conn->prepare("INSERT INTO system_logs (type, message) VALUES ('auth_success', ?)");
          $stmt_log->bind_param("s", $log_msg);
          $stmt_log->execute();

          header("refresh:2;url=login.php");
        } else {
          $message = "Could not update password. Try again.";
          $message_type = "danger";
        }
      }
    }
  } else {
    $message = "The password recovery token is invalid or has expired.";
    $message_type = "danger";
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Change Password | SMSFlow</title>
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
      <h1 class="auth-title">Set new password</h1>
      <p class="auth-subtitle">Choose a secure password for your account</p>
    </div>

    <?php if ($message): ?>
      <div class="alert alert-<?= $message_type ?> py-2 text-center small" role="alert">
        <?= htmlspecialchars($message) ?>
      </div>
    <?php endif; ?>

    <?php if ($valid_token): ?>
      <form method="POST">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

        <div class="mb-3">
          <label for="password" class="form-label">New Password</label>
          <input type="password" id="password" name="password" class="form-control" placeholder="At least 6 characters" autocomplete="new-password" required>
        </div>

        <div class="mb-4">
          <label for="confirm_password" class="form-label">Confirm New Password</label>
          <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Repeat password" autocomplete="new-password" required>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2">
          Update Password
        </button>
      </form>
    <?php endif; ?>

    <div class="text-center mt-4 pt-3 border-top" style="border-color: var(--border-color) !important;">
      <a href="login.php" class="auth-link"><i data-lucide="arrow-left" style="width:15px;height:15px;" aria-hidden="true"></i> Back to Sign In</a>
    </div>
  </main>

  <script>if (window.lucide) lucide.createIcons();</script>
</body>

</html>