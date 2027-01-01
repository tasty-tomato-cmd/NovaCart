<?php
// the page is opened through AuthController.php, not directly
if (!function_exists('e')) {
	header("Location: ../controllers/AuthController.php");
	exit();
}
?>
<!DOCTYPE html>
<html lang="en-US">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="NovaCart login page for all users">
  <meta name="author" content="NovaCart Group">
  <title>NovaCart – Log In</title>
  <link rel="icon" type="image/svg+xml" href="../../../assets/icons/logo.svg">
  <link rel="stylesheet" href="../../../assets/css/login.css">
</head>
<body>

  <main class="login-page">
    <div class="login-shell">

      <!-- Brand panel (left on desktop, compact header on phones) -->
      <aside class="brand-panel">
        <header class="brand">
          <img class="brand-logo" src="../../../assets/icons/logo.svg" alt="" width="64" height="64">
          <h1>NovaCart</h1>
          <p class="tagline">Your Budget. Your Deals. Your World.</p>
        </header>

        <ul class="highlights">
          <li><span class="dot"></span>One account for customers, sellers, managers and delivery partners</li>
          <li><span class="dot"></span>Great deals and simple ordering in one place</li>
          <li><span class="dot"></span>Track orders from checkout to your door</li>
        </ul>
      </aside>

      <!-- Login form -->
      <section class="login-card">
        <h2>Welcome back</h2>
        <p class="intro">Log in with your email and password to continue.</p>

        <form id="loginForm" method="post" action="AuthController.php">
          <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf']) ?>">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" class="with-icon icon-mail" placeholder="name@novacart.com" autocomplete="email" value="<?= e($email) ?>" required>

          <label for="password">Password</label>
          <input type="password" id="password" name="password" class="with-icon icon-lock" placeholder="Enter your password" autocomplete="current-password" required>

          <div class="show-password">
            <input type="checkbox" id="showPassword" name="showPassword">
            <label for="showPassword">Show password</label>
          </div>

          <div class="show-password">
            <input type="checkbox" id="remember" name="remember" <?= $remember ? 'checked' : '' ?>>
            <label for="remember">Remember my email</label>
          </div>

          <p id="loginError" class="error" role="alert"><?= e($error) ?></p>

          <input type="submit" class="btn" value="Log In">
        </form>

        <p class="switch">Don't have an account? <a href="AuthController.php?action=register">Register</a></p>
      </section>

    </div>

    <footer class="footer">
      © 2026 NovaCart · Your Budget. Your Deals. Your World.
    </footer>
  </main>

  <script src="../../../assets/js/login.js"></script>
</body>
</html>
