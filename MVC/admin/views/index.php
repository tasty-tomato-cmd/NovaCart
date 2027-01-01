<?php
// the page is opened through AdminController.php, not directly
if (!isset($admin)) {
	header("Location: ../controllers/AdminController.php");
	exit();
}
?>
<!DOCTYPE html>
<html lang="en-US">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="NovaCart administrator panel (CSC 3215 Web Technologies project)">
  <meta name="author" content="NovaCart Group">
  <meta name="csrf-token" content="<?= e($csrfToken) ?>">
  <title>NovaCart – Admin Panel</title>
  <link rel="icon" type="image/svg+xml" href="../../assets/icons/logo.svg">
  <link rel="stylesheet" href="../../assets/css/admin.css">
</head>
<body>

<?php require __DIR__ . '/partials/sidebar.php'; ?>

  <!-- MAIN AREA -->
  <div class="main">

<?php require __DIR__ . '/partials/topbar.php'; ?>

    <!-- Confirmation messages appear here -->
    <p id="message" class="message" aria-live="polite"></p>

    <main>
<?php
foreach (['dashboard', 'users', 'sellers', 'products', 'settings', 'analytics', 'profile', 'password'] as $section) {
    require __DIR__ . "/sections/$section.php";
}
?>
    </main>

<?php require __DIR__ . '/partials/footer.php'; ?>
  </div>

  <!-- Log out is a POST request with a CSRF token -->
  <form id="logoutForm" method="post" action="../../common/auth/controllers/AuthController.php?action=logout" hidden>
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
  </form>

<?php require __DIR__ . '/partials/modals.php'; ?>

  <script src="../../assets/js/admin.js"></script>
</body>
</html>
