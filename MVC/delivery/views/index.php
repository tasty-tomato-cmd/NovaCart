<?php if (!defined("NOVACART_PAGE")) { http_response_code(404); exit; } ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <base href="../../">
  <meta charset="UTF-8">
  <meta name="csrf-token" content="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Delivery Partner Dashboard | NovaCart</title>
  <link rel="icon" type="image/svg+xml" href="assets/icons/logo.svg">
  <link rel="stylesheet" href="assets/css/delivery.css">
</head>

<body class="dashboard-page">

  <div class="layout">

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">

      <div class="sidebar-header">
        <div class="brand-title">
          <img src="assets/icons/logo.svg" alt="" width="34" height="34">
          NovaCart
        </div>
        <div class="brand-subtitle">Delivery Partner</div>
      </div>

      <nav aria-label="Delivery partner menu" class="sidebar-menu">
        <a href="delivery/controllers/DeliveryController.php#assignedSection" id="navDeliveries" class="menu-item active"><img src="assets/icons/order.svg" alt="" width="18" height="18"><span>My Deliveries</span></a>
        <a href="delivery/controllers/DeliveryController.php#historyPanel" id="navHistory" class="menu-item"><img src="assets/icons/report.svg" alt="" width="18" height="18"><span>Delivery History</span></a>
        <a href="delivery/controllers/DeliveryController.php#reportPanel" id="navReport" class="menu-item"><img src="assets/icons/campaign.svg" alt="" width="18" height="18"><span>Report Issue</span></a>
        <a href="delivery/controllers/DeliveryController.php#accountSection" id="navProfile" class="menu-item"><img src="assets/icons/profile.svg" alt="" width="18" height="18"><span>My Profile</span></a>
      </nav>

      <div class="sidebar-footer">
        <div class="partner-meta">
          <strong id="sidebarName"></strong>
          <span>Delivery Partner</span>
        </div>
        <button type="button" class="logout-btn" id="logoutBtn" title="Log out">
          <img src="assets/icons/logout.svg" alt="Logout" width="16" height="16">
        </button>
      </div>
    </aside>

    <div class="content">

      <!-- Top bar -->
      <header class="topbar">
        <button type="button" class="menu-toggle" id="menuToggle" aria-label="Toggle menu">&#9776;</button>

        <div class="welcome">
          <h1 class="page-title">Welcome back, <span id="partnerName"></span>!</h1>
          <p class="muted">Deliver smiles, one package at a time.</p>
        </div>

        <button type="button" class="icon-btn" id="notifBtn" aria-label="Notifications" title="Notifications">
          <img src="assets/icons/notification_bell.svg" alt="" width="18" height="18">
          <span class="badge" id="notifCount">0</span>
        </button>

        <div class="profile">
          <span class="avatar" id="avatar"></span>
          <span id="profileName"></span>
        </div>
      </header>

      <main class="main">

        <!-- Section 1: Assigned Deliveries  -->
        <?php require __DIR__ . "/sections/deliveries.php"; ?>

        <div class="panel-row">

          <!-- ===== Section 2: Update Delivery Status ===== -->
          <?php require __DIR__ . "/sections/status.php"; ?>

          <!-- ===== Section 3: Delivery History and Report Issue ===== -->
          <?php require __DIR__ . "/sections/history.php"; ?>

        </div>
        <?php require __DIR__ . "/sections/profile.php"; ?>
      </main>
    </div>
  </div>

  <!-- Order details pop-up -->
  <dialog id="detailsDialog" class="dialog" aria-labelledby="detailsTitle">
    <h2 id="detailsTitle" class="section-title">Order Details</h2>
    <div id="detailsContent"></div>
    <button type="button" class="btn btn-primary" id="closeDialog">Close</button>
  </dialog>

  <!-- Add or edit a delivery -->
  <dialog id="deliveryFormDialog" class="dialog" aria-labelledby="deliveryFormTitle">
    <form id="deliveryForm" novalidate>
      <h2 id="deliveryFormTitle" class="section-title">Add Delivery</h2>

      <div class="form-group">
        <label for="deliveryCustomer">Customer name</label>
        <input type="text" id="deliveryCustomer" name="deliveryCustomer">
        <small class="error" id="deliveryCustomerError"></small>
      </div>

      <div class="form-group">
        <label for="deliveryPhone">Phone</label>
        <input type="tel" id="deliveryPhone" name="deliveryPhone">
        <small class="error" id="deliveryPhoneError"></small>
      </div>

      <div class="form-group">
        <label for="deliveryAddress">Delivery address</label>
        
        <input type="text" id="deliveryAddress" name="deliveryAddress">
        <small class="error" id="deliveryAddressError"></small>
      </div>

      <div class="form-group">
        <label for="deliveryInstructions">Delivery instructions</label>
        <textarea id="deliveryInstructions" name="deliveryInstructions" rows="3"></textarea>
      </div>

      <div class="form-group">
        <label for="deliveryCod">Cash to collect (Tk)</label>
        <input type="number" id="deliveryCod" name="deliveryCod" min="0" step="0.01" value="0">
        <small class="error" id="deliveryCodError"></small>
      </div>

      <div class="button-group">
        <button type="button" class="btn btn-outline" id="cancelDeliveryBtn">Cancel</button>
        <button type="submit" class="btn btn-primary" id="saveDeliveryBtn">Save Delivery</button>
      </div>
    </form>
  </dialog>

  <!-- Short messages (success / error) -->
  <div class="toast" id="toast" role="status" hidden></div>

  <script src="assets/js/role-api.js"></script>
  <script src="assets/js/delivery.js"></script>
  <?php require __DIR__ . "/../../common/auth/views/logout-form.php"; ?>
</body>
</html>
