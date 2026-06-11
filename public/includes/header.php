<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title><?= isset($page_title) ? htmlspecialchars($page_title) . ' | SMS System' : 'SMS System | Dashboard' ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
  <!-- Use exact match path for assets so it resolves from /public/ -->
  <link href="../assets/css/style.css" rel="stylesheet">
  <!-- Additional Head contents (page specific) -->
  <?= isset($extra_head) ? $extra_head : '' ?>
</head>
<body>

<div class="container-fluid p-0">
  <div class="row g-0">
    
    <!-- Sidebar component -->
    <?php include_once "sidebar.php"; ?>

    <!-- Main Content wrapper -->
    <main class="col-md-10 px-0 d-flex flex-column" style="min-height: 100vh;">
      
      <!-- Topbar component -->
      <?php include_once "topbar.php"; ?>

      <!-- Dynamic Content Body -->
      <div class="flex-grow-1 p-4" id="main-content">
