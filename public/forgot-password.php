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
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    body {
      min-height: 100vh;
      background: linear-gradient(135deg, #0f172a, #1e293b);
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: "Segoe UI", sans-serif;
    }

    .forgot-card {
      background: rgba(255, 255, 255, 0.08);
      backdrop-filter: blur(14px);
      border-radius: 20px;
      padding: 35px;
      color: white;
      width: 100%;
      max-width: 450px;
      box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
      animation: fadeIn .6s ease;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(15px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .brand span { color: #38bdf8; }

    .form-control {
      background: rgba(255, 255, 255, 0.15);
      border: none;
      color: white;
      border-radius: 12px;
      padding: 12px;
    }

    .form-control::placeholder { color: #cbd5f5; }

    .form-control:focus {
      background: rgba(255, 255, 255, 0.2);
      box-shadow: 0 0 0 0.15rem rgba(56, 189, 248, 0.35);
      color: white;
    }

    .btn-primary {
      background: linear-gradient(135deg, #38bdf8, #6366f1);
      border: none;
      border-radius: 12px;
      font-weight: 600;
      padding: 12px;
    }

    .btn-primary:hover { filter: brightness(1.1); }

    .footer-text {
      font-size: 0.85rem;
      color: #cbd5f5;
    }
  </style>
</head>
<body>

  <div class="forgot-card">
    <div class="text-center mb-4">
      <h3 class="brand">📩 SMS<span>Flow</span></h3>
      <p class="text-light opacity-75 mb-0">Recover Your Account Password</p>
    </div>

    <?php if ($message): ?>
      <div class="alert alert-<?= $message_type ?> py-2 text-center small">
        <?= htmlspecialchars($message) ?>
      </div>
    <?php endif; ?>

    <?php if ($reset_link): ?>
      <div class="alert alert-warning py-3 mb-4 text-start small" style="word-break: break-all;">
        <h6 class="font-weight-bold mb-1"><i class="bi bi-info-circle-fill"></i> Local Testing Link:</h6>
        <p class="mb-2">Since email SMTP is disabled on localhost, here is the generated link:</p>
        <a href="<?= $reset_link ?>" class="btn btn-sm btn-light w-100 font-monospace text-truncate text-dark" style="font-size: 0.75rem;"><?= $reset_link ?></a>
      </div>
    <?php endif; ?>

    <form method="POST">
      <div class="mb-4">
        <label class="form-label">Registered Email Address</label>
        <input type="email" name="email" class="form-control" placeholder="you@company.com" required>
      </div>

      <button type="submit" class="btn btn-primary w-100 py-2">
        Request Reset Link
      </button>
    </form>

    <div class="text-center mt-4 footer-text">
      <a href="login.php" class="text-info text-decoration-none"><i class="bi bi-arrow-left"></i> Back to Login</a>
    </div>
  </div>

</body>
</html>
