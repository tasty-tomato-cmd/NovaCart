<?php if (!defined("NOVACART_PAGE")) { http_response_code(404); exit; } ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <base href="../../">
    <meta charset="UTF-8">
    <meta name="csrf-token" content="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NovaCart - Customer</title>
    <link rel="icon" type="image/svg+xml" href="assets/icons/logo.svg">
    <link rel="stylesheet" href="assets/css/customer.css">
</head>
<body>

    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="brand-title">
                <img src="assets/icons/logo.svg" alt="" width="34" height="34">
                NovaCart
            </div>
            <div class="brand-subtitle">Customer Panel</div>
        </div>

        <div class="sidebar-menu">
            <a href="#" id="link-dash" class="menu-item active" onclick="showDash(); return false;"><img src="assets/icons/dashboard.svg" alt="" width="18" height="18"><span>Dashboard</span></a>
            <a href="#" id="link-shop" class="menu-item" onclick="showShop(); return false;"><img src="assets/icons/search.svg" alt="" width="18" height="18"><span>Shop</span></a>
            <a href="#" id="link-cart" class="menu-item" onclick="showCart(); return false;"><img src="assets/icons/order.svg" alt="" width="18" height="18"><span>Cart</span><span class="cart-count" id="nav-cart-count">0</span></a>
            <a href="#" id="link-orders" class="menu-item" onclick="showOrders(); return false;"><img src="assets/icons/report.svg" alt="" width="18" height="18"><span>My Orders</span></a>
            <a href="#" id="link-offers" class="menu-item" onclick="showOffers(); return false;"><img src="assets/icons/campaign.svg" alt="" width="18" height="18"><span>Offers &amp; Coupons</span></a>
        </div>

        <div class="sidebar-footer">
            <div class="customer-meta">
                <strong id="customer-sidebar-name">Customer</strong>
                <span>Customer Account</span>
            </div>
            <button type="button" class="logout-btn" title="Log out" onclick="logOut()">
                <img src="assets/icons/logout.svg" alt="Logout" width="16" height="16">
            </button>
        </div>
    </div>

    <div class="main-area">
        <!-- Top Bar -->
        <div class="top-bar">
            <div class="welcome-msg">Welcome back, <span id="welcome-name">Customer</span>!</div>

            <div class="top-right">
                <button type="button" class="icon-btn" title="Notifications" aria-label="Notifications" onclick="showNotif()">
                    <img src="assets/icons/notification_bell.svg" alt="Notifications" width="18" height="18">
                    <span id="top-notif-count" class="notif-count">0</span>
                </button>

                <button type="button" class="profile-trigger" onclick="toggleMenu()">
                    <span class="user-badge" id="top-badge">C</span>
                    <span id="top-name">Customer</span>
                    <img src="assets/icons/chevron-down.svg" alt="" width="12" height="12">
                </button>

                <div id="user-menu" class="dropdown-box">
                    <a href="#" onclick="showProfile(); return false;"><img src="assets/icons/profile.svg" alt="" width="15" height="15"> My Profile</a>
                    <a href="#" onclick="showPassPage(); return false;"><img src="assets/icons/lock.svg" alt="" width="15" height="15"> Change Password</a>
                    <div class="menu-divider"></div>
                    <a href="#" class="danger-text" onclick="logOut(); return false;"><img src="assets/icons/logout.svg" alt="" width="15" height="15"> Log Out</a>
                </div>
            </div>
        </div>

        <!-- Confirmation message -->
        <p class="message" id="message" aria-live="polite"></p>

        <!-- 1. Dashboard -->
        <?php require __DIR__ . "/sections/dashboard.php"; ?>

        <!-- 2. Shop -->
        <?php require __DIR__ . "/sections/shop.php"; ?>

        <!-- 3. Cart -->
        <?php require __DIR__ . "/sections/cart.php"; ?>

        <!-- 4. My Orders -->
        <?php require __DIR__ . "/sections/orders.php"; ?>

        <!-- 5. Offers & Coupons -->
        <?php require __DIR__ . "/sections/offers.php"; ?>
        <!-- 6. Notifications -->
        <?php require __DIR__ . "/sections/notifications.php"; ?>
<!-- 7. My Profile -->
        <?php require __DIR__ . "/sections/profile.php"; ?>

        <!-- 8. Change Password -->
        <?php require __DIR__ . "/sections/password.php"; ?>
        <div class="footer">
            © 2026 NovaCart · Your Budget, Your Deals, Your World.
        </div>
    </div>

    <dialog id="order-details-dialog" class="panel" aria-labelledby="order-details-title">
        <h3 id="order-details-title">Order Details</h3>
        <p id="order-details-text"></p>
        <form method="dialog"><button type="submit">Close</button></form>
    </dialog>
    <script src="assets/js/role-api.js"></script>
    <script src="assets/js/customer.js"></script>
  <?php require __DIR__ . "/../../common/auth/views/logout-form.php"; ?>
</body>
</html>
