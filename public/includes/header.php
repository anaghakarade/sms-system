<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title><?= isset($page_title) ? htmlspecialchars($page_title) . ' | SMSFlow' : 'SMSFlow | Dashboard' ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../../assets/css/style.css') ?: time() ?>" rel="stylesheet">
  <script src="https://unpkg.com/lucide@latest"></script>
  <?= isset($extra_head) ? $extra_head : '' ?>
</head>
<body>

<div class="sidebar-backdrop" id="sidebarBackdrop" aria-hidden="true"></div>

<div class="app-shell">
  <!-- Sidebar component -->
  <?php include_once "sidebar.php"; ?>

  <!-- Main Content wrapper -->
  <main class="app-main">
    <!-- Topbar component -->
    <?php include_once "topbar.php"; ?>

    <!-- Dynamic Content Body -->
    <div id="main-content">
