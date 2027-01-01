// NovaCart Admin Panel
// All data lives in MySQL. This file asks the PHP controllers for it with
// XMLHttpRequest (AJAX) and JSON, then draws it on the page.

const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

// The rows now on screen, filled from the server (used by View and Edit)
let users = [];
let activities = [];
let sellers = [];
let products = [];
let categories = [];
let coupons = [];
let revenueData = [];
let notifications = [];
let logs = [];
let profile = {};

// Which item is being edited? 0 means "adding a new item".
const editing = { user: 0, activity: 0, seller: 0, product: 0, category: 0, coupon: 0, revenue: 0, notification: 0, log: 0 };

let currentRole = "All";
let userRequestNumber = 0;

// AJAX
// Sends a request to an api file. onSuccess gets the decoded JSON answer.
// body: object (sent as JSON), FormData (file upload) or null.
function api(method, url, body, onSuccess, onError) {
  const xhr = new XMLHttpRequest();
  xhr.open(method, url, true);   // true = asynchronous
  if (method !== "GET") {
    xhr.setRequestHeader("X-CSRF-Token", csrfToken);
  }

  xhr.onreadystatechange = function () {
    if (xhr.readyState !== 4) {   // 4 = response received
      return;
    }
    if (xhr.status === 401) {     // session ended
      window.location.href = "login.php";
      return;
    }
    let result;
    try {
      result = JSON.parse(xhr.responseText);
    } catch (error) {
      result = { success: false, message: "The server could not be reached or sent an invalid answer. Is Apache running?", errors: {} };
    }
    if (result.success) {
      onSuccess(result);
    } else if (onError) {
      onError(result);
    } else {
      showMessage(result.message, true);
    }
  };

  if (body instanceof FormData) {
    xhr.send(body);
  } else if (body) {
    xhr.setRequestHeader("Content-Type", "application/json");
    xhr.send(JSON.stringify(body));
  } else {
    xhr.send();
  }
}

// SMALL HELPER FUNCTIONS
function getValue(id) {
  return document.getElementById(id).value;
}

function setValue(id, value) {
  document.getElementById(id).value = value ?? "";
}

function setText(id, text) {
  document.getElementById(id).innerText = text ?? "";
}

function show(id) {
  document.getElementById(id).style.display = "block";
}

function hide(id) {
  document.getElementById(id).style.display = "none";
}

// Text from the database is escaped before it goes into innerHTML (XSS protection)
function escapeHtml(value) {
  return String(value ?? "").replace(/[&<>"']/g, function (character) {
    return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[character];
  });
}

function money(amount) {
  return "৳ " + Number(amount);
}

function findById(list, id) {
  return list.find(function (item) { return item.id === id; });
}

function setRadio(name, value) {
  for (const radio of document.getElementsByName(name)) {
    radio.checked = (radio.value === value);
  }
}

function openModal(id) {
  document.getElementById(id).classList.add("show");
}

function closeModal(id) {
  document.getElementById(id).classList.remove("show");
}

function closeAllModals() {
  document.querySelectorAll(".overlay").forEach(function (overlay) { overlay.classList.remove("show"); });
}

function showMessage(text, isError = false) {
  const message = document.getElementById("message");
  message.innerText = text;
  message.style.color = isError ? "#e0443e" : "";
}

// VALIDATION MESSAGES sent back by PHP: { fieldName: "message" }
// Each one is shown in <span id="fieldNameError"> beside its field.
function errorSpan(form, field) {
  let span = document.getElementById(field + "Error");
  if (!span && form.elements[field]) {
    const input = form.elements[field].length && !form.elements[field].options
      ? form.elements[field][0] : form.elements[field];
    span = document.createElement("span");
    span.className = "error";
    span.id = field + "Error";
    input.closest("td, form").appendChild(span);
  }
  return span;
}

function showErrors(form, errors) {
  for (const [field, text] of Object.entries(errors || {})) {
    const span = errorSpan(form, field);
    if (span) {
      span.innerText = text;
    }
  }
}

function clearErrors(form) {
  form.querySelectorAll(".error").forEach(function (span) { span.innerText = ""; });
}

// Shared by every Add / Edit form: collect the fields, send them, show the result
function saveForm(formId, modalId, url, method, reload) {
  const form = document.getElementById(formId);
  const button = form.querySelector('[type="submit"]');
  clearErrors(form);
  button.disabled = true;   // no double submit

  api(method, url, Object.fromEntries(new FormData(form)), function (result) {
    button.disabled = false;
    if (modalId) {
      closeModal(modalId);
    }
    reload();
    showMessage(result.message);
  }, function (result) {
    button.disabled = false;
    showErrors(form, result.errors);
    if (!result.errors || Object.keys(result.errors).length === 0) {
      closeAllModals();
      showMessage(result.message, true);
    }
  });
}

// Shared by every status button and Delete button
function change(method, url, body, reload) {
  api(method, url, body, function (result) {
    reload();
    showMessage(result.message);
  });
}

function confirmDelete(method) {
  return window.confirm("Delete this " + method + " permanently?");
}

// SIDEBAR AND TOP BAR
const menuSections = ["dashboard", "users", "sellers", "products", "settings", "analytics"];
const sectionNames = ["dashboard", "users", "sellers", "products", "settings", "analytics", "profile", "password"];

const descriptions = {
  dashboard: "Overview of users, sellers and platform activity.",
  users: "Manage users, roles and platform access.",
  sellers: "Review seller applications and verify trusted sellers.",
  products: "Review reported products and moderate content.",
  settings: "Configure commission, categories and coupon policies.",
  analytics: "Track revenue, notifications and administrator activity.",
  profile: "View and update your administrator profile.",
  password: "Keep your account secure by changing your password."
};

// What to load from the server when a section is opened
const loaders = {
  dashboard: loadDashboard,
  users: loadUsers,
  sellers: loadSellers,
  products: loadProducts,
  settings: function () { loadCategories(); loadCoupons(); },
  analytics: function () { loadRevenue(); loadDashboard(); loadNotifications(); loadLogs(); },
  profile: loadProfile
};

// Show one section and hide the others (no page reload)
function showSection(name) {
  sectionNames.forEach(function (section) {
    hide("section-" + section);
    const menuItem = document.getElementById("menu-" + section);
    if (menuItem) {
      menuItem.className = "menu-item";
    }
  });
  show("section-" + name);
  const activeItem = document.getElementById("menu-" + name);
  if (activeItem) {
    activeItem.className = "menu-item active";
  }
  setText("description", descriptions[name]);
  hide("profileMenu");
  showMessage("");
  if (loaders[name]) {
    loaders[name]();
  }
}

function toggleProfile() {
  const menu = document.getElementById("profileMenu");
  menu.style.display = (menu.style.display === "block") ? "none" : "block";
}

function logOut() {
  document.getElementById("logoutForm").submit();
}

function openNotifications() {
  showSection("analytics");
  showAnalyticsTab("notifications");
}

function updateBell(unread) {
  setText("bellCount", unread);
  document.getElementById("bellCount").style.display = (unread === 0) ? "none" : "inline";
}

// DASHBOARD
function loadDashboard() {
  api("GET", "../api/dashboard.php", null, function (result) {
    const data = result.data;

    setText("statTotalUsers", data.users.total);
    setText("statTotalSellers", data.users.sellers);
    setText("statActive", data.users.active);
    setText("statSuspended", data.users.suspended);

    setText("pendingSellers", data.sellers.Pending);
    setText("pendingProducts", data.products.Pending);
    setText("reportedProducts", data.products.total);

    updateBell(data.unread);
    showActivities(data.activities);
  });
}

// "2 min ago" from a database date such as "2026-12-29 20:11:00" (server time is Dhaka, +06:00)
function timeAgo(createdAt) {
  const minutes = Math.floor((Date.now() - new Date(createdAt.replace(" ", "T") + "+06:00")) / 60000);
  if (minutes < 1) return "Just now";
  if (minutes < 60) return minutes + " min ago";
  if (minutes < 1440) {
    const hours = Math.floor(minutes / 60);
    return hours + (hours === 1 ? " hour ago" : " hours ago");
  }
  return createdAt.slice(0, 10);
}

// RECENT ACTIVITY
function showActivities(list) {
  activities = list;
  let rows = "";
  let listItems = "";
  for (const activity of activities) {
    const time = escapeHtml(activity.timeLabel || timeAgo(activity.createdAt));
    rows += "<tr>" +
      "<td>" + escapeHtml(activity.description) + "</td>" +
      "<td>" + time + "</td>" +
      "<td>" +
      "<button class='small' name='edit' value='" + activity.id + "'>Edit</button> " +
      "<button class='small danger' name='delete' value='" + activity.id + "'>Delete</button> " +
      "</td></tr>";
    listItems += "<li>" + escapeHtml(activity.description) + " (" + time + ")</li>";
  }
  document.getElementById("activityBody").innerHTML = rows || "<tr><td colspan='3'>No recent activity.</td></tr>";
  document.getElementById("analyticsActivity").innerHTML = listItems;
}

function openActivityForm(id) {
  editing.activity = id;
  const activity = findById(activities, id);
  setText("activityLegend", id ? "Edit Activity" : "Add Activity");
  setValue("activityText", activity ? activity.description : "");
  setValue("activityTime", activity ? (activity.timeLabel || "") : "Just now");
  openForm("activityForm", "activityModal");
}

function deleteActivity(id) {
  if (confirmDelete("activity")) {
    change("DELETE", "../api/activity-logs.php?id=" + id, null, loadDashboard);
  }
}

function openForm(formId, modalId) {
  clearErrors(document.getElementById(formId));
  openModal(modalId);
}

// USER MANAGEMENT
// The search box and the role filter are sent to PHP, which searches the database
function loadUsers() {
  const requestNumber = ++userRequestNumber;
  const query = new URLSearchParams({ role: currentRole, search: getValue("userSearch").trim() });
  api("GET", "../api/users.php?" + query.toString(), null, function (result) {
    const data = result.data;
    if (requestNumber !== userRequestNumber) {
      return;   // a newer search is already on the way
    }
    users = data.users;

    setText("userStatTotal", data.stats.total);
    setText("userStatSellers", data.stats.sellers);
    setText("userStatActive", data.stats.active);
    setText("userStatSuspended", data.stats.suspended);

    let rows = "";
    for (const user of users) {
      const suspendButton = (user.status === "Active")
        ? "<button class='small danger' name='toggle' value='" + user.id + "'>Suspend</button>"
        : "<button class='small good' name='toggle' value='" + user.id + "'>Reactivate</button>";

      rows += "<tr>" +
        "<td>#" + user.id + "</td>" +
        "<td>" + escapeHtml(user.name) + "</td>" +
        "<td>" + escapeHtml(user.email) + "</td>" +
        "<td>" + escapeHtml(user.role) + "</td>" +
        "<td><span class='badge status-" + user.status + "'>" + user.status + "</span></td>" +
        "<td>" + user.joined + "</td>" +
        "<td>" +
        "<button class='small' name='view' value='" + user.id + "'>View</button> " +
        "<button class='small' name='edit' value='" + user.id + "'>Edit</button> " +
        suspendButton + " " +
        "<button class='small danger' name='delete' value='" + user.id + "'>Delete</button> " +
        "</td></tr>";
    }
    document.getElementById("userBody").innerHTML = rows || "<tr><td colspan='7'>No users found.</td></tr>";
    setText("userCount", "Showing " + users.length + " of " + data.stats.total + " users");
  });
}

function filterRole(role) {
  currentRole = role;
  setValue("roleFilter", role);
  document.querySelectorAll("#roleTabs button").forEach(function (tab) {
    tab.className = (tab.value === role) ? "tab active" : "tab";
  });
  loadUsers();
}

function viewUser(id) {
  const user = findById(users, id);
  document.getElementById("userDetailsText").innerHTML = "<strong>User Details</strong><br>" +
    "ID: #" + user.id + "<br>Name: " + escapeHtml(user.name) + "<br>Email: " + escapeHtml(user.email) + "<br>" +
    "Role: " + escapeHtml(user.role) + "<br>Account Status: " + user.status + "<br>Joined Date: " + user.joined;
  show("userDetails");
}

function openUserForm(id) {
  editing.user = id;
  const user = findById(users, id) || { name: "", email: "", role: "", status: "Active", joined: "" };
  setText("userLegend", id ? "Edit User" : "Add User");
  setValue("userName", user.name);
  setValue("userEmail", user.email);
  setValue("userRole", user.role);
  setRadio("userStatus", user.status);
  setValue("userJoined", user.joined);
  openForm("userForm", "userModal");
}

function toggleUser(id) {
  const user = findById(users, id);
  const status = (user.status === "Active") ? "Suspended" : "Active";
  change("PATCH", "../api/users.php?id=" + id, { status: status }, loadUsers);
}

function deleteUser(id) {
  if (confirmDelete("user")) {
    hide("userDetails");
    change("DELETE", "../api/users.php?id=" + id, null, loadUsers);
  }
}

// SELLER VERIFICATION
function loadSellers() {
  api("GET", "../api/sellers.php", null, function (result) {
    const data = result.data;
    sellers = data.sellers;

    setText("sellerStatPending", data.stats.Pending);
    setText("sellerStatVerified", data.stats.Verified);
    setText("sellerStatRejected", data.stats.Rejected);

    let rows = "";
    for (const seller of sellers) {
      rows += "<tr>" +
        "<td><strong>" + escapeHtml(seller.storeName) + "</strong></td>" +
        "<td>" + seller.date + "</td>" +
        "<td>" + escapeHtml(seller.info) + "</td>" +
        "<td><span class='badge status-" + seller.status + "'>" + seller.status + "</span></td>" +
        "<td>" +
        "<button class='small' name='view' value='" + seller.id + "'>View</button> " +
        "<button class='small good' name='verify' value='" + seller.id + "'>Verify</button> " +
        "<button class='small danger' name='reject' value='" + seller.id + "'>Reject</button> " +
        "<button class='small' name='edit' value='" + seller.id + "'>Edit</button> " +
        "<button class='small danger' name='delete' value='" + seller.id + "'>Delete</button> " +
        "</td></tr>";
    }
    document.getElementById("sellerBody").innerHTML = rows || "<tr><td colspan='5'>No seller applications.</td></tr>";
    setText("sellerCount", "Showing " + sellers.length + " seller applications");
  });
}

function viewSeller(id) {
  const seller = findById(sellers, id);
  document.getElementById("sellerDetailsText").innerHTML = "<strong>Seller Application</strong><br>" +
    "Application ID: #" + seller.id + "<br>Store Name: " + escapeHtml(seller.storeName) +
    "<br>Applicant: " + escapeHtml(seller.owner) + "<br>Application Date: " + seller.date +
    "<br>Store Information: " + escapeHtml(seller.info) + "<br>Verification Status: " + seller.status;
  show("sellerDetails");
}

function openSellerForm(id) {
  editing.seller = id;
  const seller = findById(sellers, id) || { storeName: "", owner: "", date: "", info: "", status: "Pending" };
  setText("sellerLegend", id ? "Edit Seller Application" : "Add Seller Application");
  setValue("sellerStoreName", seller.storeName);
  setValue("sellerOwner", seller.owner);
  setValue("sellerDate", seller.date);
  setValue("sellerInfo", seller.info);
  setValue("sellerStatus", seller.status);
  openForm("sellerForm", "sellerModal");
}

function setSellerStatus(id, status) {
  hide("sellerDetails");
  change("PATCH", "../api/sellers.php?id=" + id, { status: status }, loadSellers);
}

function deleteSeller(id) {
  if (confirmDelete("seller application")) {
    hide("sellerDetails");
    change("DELETE", "../api/sellers.php?id=" + id, null, loadSellers);
  }
}

// PRODUCT MODERATION
function loadProducts() {
  api("GET", "../api/products.php", null, function (result) {
    const data = result.data;
    products = data.products;

    setText("productStatPending", data.stats.Pending);
    setText("productStatApproved", data.stats.Approved);
    setText("productStatRemoved", data.stats.Removed);
    document.getElementById("storeList").innerHTML = data.stores.map(function (name) {
      return "<option value='" + escapeHtml(name) + "'></option>";
    }).join("");

    let rows = "";
    for (const product of products) {
      rows += "<tr>" +
        "<td><strong>" + escapeHtml(product.name) + "</strong></td>" +
        "<td>" + escapeHtml(product.seller) + "</td>" +
        "<td>" + escapeHtml(product.reason) + "</td>" +
        "<td>" + product.date + "</td>" +
        "<td><span class='badge status-" + product.status + "'>" + product.status + "</span></td>" +
        "<td>" +
        "<button class='small' name='view' value='" + product.id + "'>View</button> " +
        "<button class='small good' name='approve' value='" + product.id + "'>Approve</button> " +
        "<button class='small danger' name='reject' value='" + product.id + "'>Reject</button> " +
        "<button class='small danger' name='remove' value='" + product.id + "'>Remove</button> " +
        "<button class='small' name='edit' value='" + product.id + "'>Edit</button> " +
        "<button class='small danger' name='delete' value='" + product.id + "'>Delete</button> " +
        "</td></tr>";
    }
    document.getElementById("productBody").innerHTML = rows || "<tr><td colspan='6'>No reported products.</td></tr>";
    setText("productCount", "Showing " + products.length + " reported products");
  });
}

function viewProduct(id) {
  const product = findById(products, id);
  document.getElementById("productDetailsText").innerHTML = "<strong>Reported Product</strong><br>" +
    "Report ID: #" + product.id + "<br>Product Name: " + escapeHtml(product.name) +
    "<br>Seller: " + escapeHtml(product.seller) + "<br>Price: " + money(product.price) +
    "<br>Report Reason: " + escapeHtml(product.reason) + "<br>Report Date: " + product.date +
    "<br>Moderation Status: " + product.status;
  show("productDetails");
}

function openProductForm(id) {
  editing.product = id;
  const product = findById(products, id) || { name: "", seller: "", price: "", reason: "", date: "", status: "Pending" };
  setText("productLegend", id ? "Edit Reported Product" : "Add Reported Product");
  setValue("productName", product.name);
  setValue("productSeller", product.seller);
  setValue("productPrice", product.price === "" ? "" : Number(product.price));
  setValue("productReason", product.reason);
  setValue("productDate", product.date);
  setValue("productStatus", product.status);
  openForm("productForm", "productModal");
}

function setProductStatus(id, status) {
  hide("productDetails");
  change("PATCH", "../api/products.php?id=" + id, { status: status }, loadProducts);
}

function deleteProduct(id) {
  if (confirmDelete("product report")) {
    hide("productDetails");
    change("DELETE", "../api/products.php?id=" + id, null, loadProducts);
  }
}

// PLATFORM SETTINGS – CATEGORIES
function loadCategories() {
  api("GET", "../api/categories.php", null, function (result) {
    const data = result.data;
    categories = data.categories;
    let rows = "";
    for (const category of categories) {
      rows += "<tr>" +
        "<td>#" + category.id + "</td>" +
        "<td><strong>" + escapeHtml(category.name) + "</strong></td>" +
        "<td>" +
        "<button class='small' name='edit' value='" + category.id + "'>Edit</button> " +
        "<button class='small danger' name='delete' value='" + category.id + "'>Delete</button> " +
        "</td></tr>";
    }
    document.getElementById("categoryBody").innerHTML = rows || "<tr><td colspan='3'>No categories.</td></tr>";
  });
}

function openCategoryForm(id) {
  editing.category = id;
  const category = findById(categories, id);
  setText("categoryLegend", id ? "Edit Category" : "Add Category");
  setValue("categoryName", category ? category.name : "");
  openForm("categoryForm", "categoryModal");
}

function deleteCategory(id) {
  if (confirmDelete("category")) {
    change("DELETE", "../api/categories.php?id=" + id, null, loadCategories);
  }
}

// PLATFORM SETTINGS – COUPONS
function loadCoupons() {
  api("GET", "../api/coupons.php", null, function (result) {
    const data = result.data;
    coupons = data.coupons;
    let rows = "";
    for (const coupon of coupons) {
      const discount = (coupon.type === "Percentage") ? Number(coupon.value) + "%" : money(coupon.value);
      rows += "<tr>" +
        "<td><strong>" + escapeHtml(coupon.code) + "</strong></td>" +
        "<td>" + coupon.type + "</td>" +
        "<td>" + discount + "</td>" +
        "<td>" + coupon.expiry + "</td>" +
        "<td>" +
        "<button class='small' name='edit' value='" + coupon.id + "'>Edit</button> " +
        "<button class='small danger' name='delete' value='" + coupon.id + "'>Delete</button> " +
        "</td></tr>";
    }
    document.getElementById("couponBody").innerHTML = rows || "<tr><td colspan='5'>No coupons.</td></tr>";
  });
}

function openCouponForm(id) {
  editing.coupon = id;
  const coupon = findById(coupons, id) || { code: "", type: "Percentage", value: "", expiry: "" };
  setText("couponLegend", id ? "Edit Coupon" : "Add Coupon");
  setValue("couponCode", coupon.code);
  setRadio("couponType", coupon.type);
  setValue("couponValue", coupon.value === "" ? "" : Number(coupon.value));
  setValue("couponExpiry", coupon.expiry);
  openForm("couponForm", "couponModal");
}

function deleteCoupon(id) {
  if (confirmDelete("coupon")) {
    change("DELETE", "../api/coupons.php?id=" + id, null, loadCoupons);
  }
}

// ANALYTICS – TABS
const analyticsTabs = ["analytics", "notifications", "logs"];

function showAnalyticsTab(name) {
  analyticsTabs.forEach(function (tab) {
    hide("panel-" + tab);
    document.getElementById("atab-" + tab).className = "tab";
  });
  show("panel-" + name);
  document.getElementById("atab-" + name).className = "tab active";
}

// ANALYTICS – MONTHLY REVENUE
function loadRevenue() {
  api("GET", "../api/revenue.php", null, function (result) {
    const data = result.data;
    revenueData = data.months;

    setText("statRevenue", money(data.totals.revenue));
    setText("statOrders", data.totals.orders);
    setText("statAvgOrder", money(data.totals.average));

    // Bar chart: the highest month gets a 180px bar
    const highest = Math.max(0, ...revenueData.map(function (item) { return Number(item.revenue); }));
    const chart = document.getElementById("chart");
    chart.innerHTML = "";
    let rows = "";

    for (const item of revenueData) {
      const column = document.createElement("div");
      column.className = "bar-column";
      const bar = document.createElement("div");
      bar.className = "bar";
      bar.style.height = (highest > 0 ? Math.round(item.revenue / highest * 180) : 0) + "px";
      bar.innerText = Math.round(item.revenue / 1000) + "k";
      const label = document.createElement("p");
      label.innerText = item.month;
      column.append(bar, label);
      chart.appendChild(column);

      rows += "<tr>" +
        "<td><strong>" + escapeHtml(item.month) + "</strong></td>" +
        "<td>" + money(item.revenue) + "</td>" +
        "<td>" + item.orders + "</td>" +
        "<td>" +
        "<button class='small' name='edit' value='" + item.id + "'>Edit</button> " +
        "<button class='small danger' name='delete' value='" + item.id + "'>Delete</button> " +
        "</td></tr>";
    }
    document.getElementById("revenueBody").innerHTML = rows || "<tr><td colspan='4'>No monthly data.</td></tr>";
  });
}

function openRevenueForm(id) {
  editing.revenue = id;
  const item = findById(revenueData, id);
  setText("revenueLegend", id ? "Edit Monthly Data" : "Add Monthly Data");
  setValue("revenueMonth", item ? item.month : "");
  setValue("revenueAmount", item ? Number(item.revenue) : "");
  setValue("revenueOrders", item ? item.orders : "");
  openForm("revenueForm", "revenueModal");
}

function deleteRevenue(id) {
  if (confirmDelete("monthly record")) {
    change("DELETE", "../api/revenue.php?id=" + id, null, loadRevenue);
  }
}

// ANALYTICS – NOTIFICATIONS
function loadNotifications() {
  api("GET", "../api/notifications.php", null, function (result) {
    const data = result.data;
    notifications = data.notifications;
    let rows = "";
    for (const note of notifications) {
      const toggleText = (note.status === "Read") ? "Mark Unread" : "Mark Read";
      rows += "<tr>" +
        "<td>" + escapeHtml(note.message) + "</td>" +
        "<td>" + note.date + "</td>" +
        "<td><span class='badge status-" + note.status + "'>" + note.status + "</span></td>" +
        "<td>" +
        "<button class='small good' name='toggle' value='" + note.id + "'>" + toggleText + "</button> " +
        "<button class='small' name='edit' value='" + note.id + "'>Edit</button> " +
        "<button class='small danger' name='delete' value='" + note.id + "'>Delete</button> " +
        "</td></tr>";
    }
    document.getElementById("notificationBody").innerHTML = rows || "<tr><td colspan='4'>No notifications.</td></tr>";
    updateBell(data.unread);
  });
}

function openNotificationForm(id) {
  editing.notification = id;
  const note = findById(notifications, id) || { message: "", date: "", status: "Unread" };
  setText("notificationLegend", id ? "Edit Notification" : "Add Notification");
  setValue("notificationMessage", note.message);
  setValue("notificationDate", note.date);
  setRadio("notificationStatus", note.status);
  openForm("notificationForm", "notificationModal");
}

function toggleNotification(id) {
  const note = findById(notifications, id);
  const status = (note.status === "Unread") ? "Read" : "Unread";
  change("PATCH", "../api/notifications.php?id=" + id, { status: status }, loadNotifications);
}

function deleteNotification(id) {
  if (confirmDelete("notification")) {
    change("DELETE", "../api/notifications.php?id=" + id, null, loadNotifications);
  }
}

// ANALYTICS – SYSTEM LOGS
function loadLogs() {
  api("GET", "../api/activity-logs.php?type=log", null, function (result) {
    const data = result.data;
    logs = data.entries;
    let rows = "";
    for (const log of logs) {
      rows += "<tr>" +
        "<td>" + escapeHtml(log.description) + "</td>" +
        "<td>" + log.date + "</td>" +
        "<td>" +
        "<button class='small' name='edit' value='" + log.id + "'>Edit</button> " +
        "<button class='small danger' name='delete' value='" + log.id + "'>Delete</button> " +
        "</td></tr>";
    }
    document.getElementById("logBody").innerHTML = rows || "<tr><td colspan='3'>No log entries.</td></tr>";
  });
}

function reloadLogs() {
  loadLogs();
  loadDashboard();
}

function openLogForm(id) {
  editing.log = id;
  const log = findById(logs, id);
  setText("logLegend", id ? "Edit Log Entry" : "Add Log Entry");
  setValue("logDescription", log ? log.description : "");
  setValue("logDate", log ? log.date : "");
  openForm("logForm", "logModal");
}

function deleteLog(id) {
  if (confirmDelete("log entry")) {
    change("DELETE", "../api/activity-logs.php?type=log&id=" + id, null, reloadLogs);
  }
}

// MY PROFILE
function loadProfile() {
  api("GET", "../api/profile.php", null, function (result) {
    const data = result.data;
    profile = data;
    showPicture();
    setText("welcomeName", profile.name);
    setText("profileName", profile.name);
    setText("profileEmail", profile.email);
    setText("profilePhone", profile.phone);
    setText("profileBirth", profile.birth);
    setText("profileAddress", profile.address);
    setText("profileRole", profile.role);
    setText("profileJoined", profile.joined);
  });
}

function openProfileForm() {
  setValue("profileNameInput", profile.name);
  setValue("profileEmailInput", profile.email);
  setValue("profilePhoneInput", profile.phone);
  setValue("profileBirthInput", profile.birth);
  setValue("profileAddressInput", profile.address);
  openForm("profileForm", "profileModal");
}

// Show the picture, or the first letter of the name when there is none
function showPicture() {
  const big = document.getElementById("profileInitial");
  const small = document.getElementById("topAvatar");
  if (profile.picture) {
    big.innerText = "";
    big.style.backgroundImage = 'url("' + profile.picture + '")';
    small.style.backgroundImage = 'url("' + profile.picture + '")';
    small.style.display = "inline-block";
  } else {
    big.innerText = (profile.name || "A").charAt(0).toUpperCase();
    big.style.backgroundImage = "none";
    small.style.display = "none";
  }
}

// Crop the chosen image to a 200 x 200 square, then give it to done()
function shrinkPicture(file, done) {
  const url = URL.createObjectURL(file);
  const image = new Image();
  image.addEventListener("load", function () {
    const canvas = document.createElement("canvas");
    canvas.width = 200;
    canvas.height = 200;
    const side = Math.min(image.width, image.height);
    const context = canvas.getContext("2d");
    context.fillStyle = "white";
    context.fillRect(0, 0, 200, 200);
    context.drawImage(image, (image.width - side) / 2, (image.height - side) / 2, side, side, 0, 0, 200, 200);
    URL.revokeObjectURL(url);
    canvas.toBlob(done, "image/jpeg", 0.85);
  });
  image.addEventListener("error", function () {
    URL.revokeObjectURL(url);
    setText("pictureError", "This file is not a valid image");
  });
  image.src = url;
}

function savePicture() {
  setText("pictureError", "");
  const input = document.getElementById("pictureInput");
  const file = input.files[0];
  input.value = "";   // so the same file can be chosen again
  if (!file) {
    return;
  }
  if (!["image/png", "image/jpeg", "image/webp"].includes(file.type)) {
    setText("pictureError", "Choose a PNG, JPG or WEBP image");
    return;
  }
  if (file.size > 2 * 1024 * 1024) {
    setText("pictureError", "The image must be smaller than 2 MB");
    return;
  }
  shrinkPicture(file, function (picture) {
    const formData = new FormData();
    formData.append("picture", picture, "profile.jpg");
    api("POST", "../api/profile.php?action=picture", formData, function (result) {
      loadProfile();
      showMessage(result.message);
    }, function (result) {
      setText("pictureError", result.message);
    });
  });
}

function removePicture() {
  setText("pictureError", "");
  api("DELETE", "../api/profile.php?action=picture", null, function (result) {
    loadProfile();
    showMessage(result.message);
  });
}

// CHANGE PASSWORD
function togglePasswords() {
  const type = document.getElementById("showPasswords").checked ? "text" : "password";
  ["currentPassword", "newPassword", "confirmPassword"].forEach(function (id) {
    document.getElementById(id).type = type;
  });
}

function savePassword() {
  const form = document.getElementById("passwordForm");
  clearErrors(form);
  api("PUT", "../api/profile.php?action=password", Object.fromEntries(new FormData(form)), function (result) {
    form.reset();
    togglePasswords();
    showMessage(result.message);
  }, function (result) {
    showErrors(form, result.errors);
    showMessage(result.message, true);
  });
}

// EVENTS
function onClick(id, handler) {
  document.getElementById(id).addEventListener("click", handler);
}

menuSections.forEach(function (name) {
  onClick("menu-" + name, function () { showSection(name); });
});
onClick("logoutBtn", logOut);
onClick("menuLogout", logOut);
onClick("bellButton", openNotifications);
onClick("profileButton", toggleProfile);
onClick("myProfileBtn", function () { showSection("profile"); });
onClick("changePasswordBtn", function () { showSection("password"); });
onClick("editProfileBtn", openProfileForm);
onClick("cancelProfileBtn", function () { closeModal("profileModal"); });
onClick("changePictureBtn", function () { document.getElementById("pictureInput").click(); });
onClick("removePictureBtn", removePicture);
document.getElementById("pictureInput").addEventListener("change", savePicture);
document.getElementById("showPasswords").addEventListener("change", togglePasswords);

document.querySelectorAll("#roleTabs button").forEach(function (tab) {
  tab.addEventListener("click", function () { filterRole(tab.value); });
});
analyticsTabs.forEach(function (name) {
  onClick("atab-" + name, function () { showAnalyticsTab(name); });
});

// Search while typing (waits 250 ms after the last key) and the role dropdown
let searchTimer;
document.getElementById("userSearch").addEventListener("input", function () {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(loadUsers, 250);
});
document.getElementById("roleFilter").addEventListener("change", function () { filterRole(getValue("roleFilter")); });

// "+ Add" buttons
onClick("addActivityBtn", function () { openActivityForm(0); });
onClick("addUserBtn", function () { openUserForm(0); });
onClick("addSellerBtn", function () { openSellerForm(0); });
onClick("addProductBtn", function () { openProductForm(0); });
onClick("addCategoryBtn", function () { openCategoryForm(0); });
onClick("addCouponBtn", function () { openCouponForm(0); });
onClick("addRevenueBtn", function () { openRevenueForm(0); });
onClick("addNotificationBtn", function () { openNotificationForm(0); });
onClick("addLogBtn", function () { openLogForm(0); });

// Forms: preventDefault() stops the page from reloading
function onSubmit(id, handler) {
  document.getElementById(id).addEventListener("submit", function (event) {
    event.preventDefault();
    handler();
  });
}
// id 0 = add a new record (POST), otherwise update it (PUT)
function saveRecord(name, file, reload) {
  const id = editing[name];
  let url = "../api/" + file + ".php";
  if (name === "log") {
    url += "?type=log";
  }
  if (id) {
    url += (name === "log" ? "&" : "?") + "id=" + id;
  }
  saveForm(name + "Form", name + "Modal", url, id ? "PUT" : "POST", reload);
}

onSubmit("userForm", function () { saveRecord("user", "users", loadUsers); });
onSubmit("activityForm", function () { saveRecord("activity", "activity-logs", loadDashboard); });
onSubmit("sellerForm", function () { saveRecord("seller", "sellers", loadSellers); });
onSubmit("productForm", function () { saveRecord("product", "products", loadProducts); });
onSubmit("categoryForm", function () { saveRecord("category", "categories", loadCategories); });
onSubmit("couponForm", function () { saveRecord("coupon", "coupons", loadCoupons); });
onSubmit("revenueForm", function () { saveRecord("revenue", "revenue", loadRevenue); });
onSubmit("notificationForm", function () { saveRecord("notification", "notifications", loadNotifications); });
onSubmit("logForm", function () { saveRecord("log", "activity-logs", reloadLogs); });
onSubmit("profileForm", function () { saveForm("profileForm", "profileModal", "../api/profile.php", "PUT", loadProfile); });
onSubmit("settingsForm", saveSettings);
onSubmit("passwordForm", savePassword);

// PLATFORM SETTINGS – COMMISSION
function saveSettings() {
  clearErrors(document.getElementById("settingsForm"));
  api("PUT", "../api/settings.php", { commission: getValue("commissionInput") }, function (result) {
    showMessage(result.message);
  }, function (result) {
    setText("commissionError", (result.errors && result.errors.commission) || result.message);
  });
}

document.querySelectorAll(".close").forEach(function (button) { button.addEventListener("click", closeAllModals); });
document.querySelectorAll(".details button").forEach(function (button) {
  button.addEventListener("click", function () { button.parentNode.style.display = "none"; });
});
document.addEventListener("keydown", function (event) {
  if (event.key === "Escape") {
    closeAllModals();
  }
});

// One listener per table (button name = action, value = id)
function listenToTable(bodyId, actions) {
  document.getElementById(bodyId).addEventListener("click", function (event) {
    const button = event.target;
    if (button.tagName === "BUTTON" && actions[button.name]) {
      actions[button.name](Number(button.value));
    }
  });
}

listenToTable("activityBody", { edit: openActivityForm, delete: deleteActivity });
listenToTable("userBody", { view: viewUser, edit: openUserForm, toggle: toggleUser, delete: deleteUser });
listenToTable("sellerBody", {
  view: viewSeller, edit: openSellerForm, delete: deleteSeller,
  verify: function (id) { setSellerStatus(id, "Verified"); },
  reject: function (id) { setSellerStatus(id, "Rejected"); }
});
listenToTable("productBody", {
  view: viewProduct, edit: openProductForm, delete: deleteProduct,
  approve: function (id) { setProductStatus(id, "Approved"); },
  reject: function (id) { setProductStatus(id, "Rejected"); },
  remove: function (id) { setProductStatus(id, "Removed"); }
});
listenToTable("categoryBody", { edit: openCategoryForm, delete: deleteCategory });
listenToTable("couponBody", { edit: openCouponForm, delete: deleteCoupon });
listenToTable("revenueBody", { edit: openRevenueForm, delete: deleteRevenue });
listenToTable("notificationBody", { toggle: toggleNotification, edit: openNotificationForm, delete: deleteNotification });
listenToTable("logBody", { edit: openLogForm, delete: deleteLog });

// START THE PAGE
loadProfile();
showSection("dashboard");
