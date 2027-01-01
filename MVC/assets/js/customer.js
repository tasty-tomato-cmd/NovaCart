const PAGES = ["dash-page", "shop-page", "cart-page", "orders-page", "offers-page", "notif-page", "profile-page", "pass-page"];
const LINKS = ["link-dash", "link-shop", "link-cart", "link-orders", "link-offers"];
let products = [];
let orderRows = [];
let notifications = [];
let student = null;
let deliveryProfiles = [];
let shoppingNotes = [];
let currentCategory = "All";
let orderFilter = "All";
let editingNote = 0;
let editingProfile = 0;

function byId(id) { return document.getElementById(id); }
function value(id) { return byId(id).value; }
function text(id, result) { byId(id).textContent = result; }
function money(value) { return Number(value).toLocaleString("en-BD", { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }

function customerRequest(method, file, data, done, fail) {
  roleRequest("customer", method, file, data, done, fail || function (message) { showMessage(message, true); });
}

function showPage(page, link) {
  for (const id of PAGES) byId(id).style.display = id === page ? "block" : "none";
  for (const id of LINKS) byId(id).classList.toggle("active", id === link);
  byId("user-menu").style.display = "none";
  showMessage("");
}
function showDash() {
  showPage("dash-page", "link-dash");
  loadOrders();
  loadCart();
  loadNotifications();
  loadStudent();
  loadShoppingNotes();
}
function showShop() { showPage("shop-page", "link-shop"); loadCatalogue(); }
function showCart() { showPage("cart-page", "link-cart"); loadCart(); loadDeliveryProfiles(); }
function showOrders() { showPage("orders-page", "link-orders"); loadOrders(); }
function showOffers() { showPage("offers-page", "link-offers"); loadStudent(); loadOffers(); }
function showNotif() { showPage("notif-page"); loadNotifications(); }
function showProfile() { showPage("profile-page"); loadProfile(); loadDeliveryProfiles(); }
function showPassPage() { showPage("pass-page"); }
function logOut() { byId("logoutForm").submit(); }
function toggleMenu() {
  const menu = byId("user-menu");
  menu.style.display = menu.style.display === "block" ? "none" : "block";
}

let messageTimer;
function showMessage(message, error) {
  const box = byId("message");
  box.textContent = message;
  box.className = error ? "message error" : "message";
  clearTimeout(messageTimer);
  if (message) messageTimer = setTimeout(function () { box.textContent = ""; }, 6500);
}

function emptyRow(columns, message) {
  return '<tr><td colspan="' + columns + '" class="sub-text">' + safeText(message) + "</td></tr>";
}
function stateBadge(status) {
  let color = "purple";
  if (["Delivered", "Read", "Verified", "Active"].includes(status)) color = "green";
  if (["Cancelled", "Expired", "Rejected", "Not Verified"].includes(status)) color = "red";
  return '<span class="badge-' + color + '">' + safeText(status) + '</span>';
}

function loadCatalogue() {
  customerRequest("GET", "catalogue.php", null, function (rows) {
    products = rows;
    const categories = ["All"];
    for (const product of rows) {
      if (!categories.includes(product.category)) categories.push(product.category);
    }
    if (!categories.includes(currentCategory)) currentCategory = "All";
    const filters = byId("shop-filters");
    filters.replaceChildren();
    for (const category of categories) {
      const button = document.createElement("button");
      button.type = "button";
      button.textContent = category;
      if (category !== currentCategory) button.className = "btn-light";
      button.addEventListener("click", function () {
        currentCategory = category;
        for (const item of filters.children) item.className = item === button ? "" : "btn-light";
        renderCatalogue();
      });
      filters.appendChild(button);
    }
    renderCatalogue();
  });
}

function renderCatalogue() {
  const search = value("search-box").trim().toLowerCase();
  let html = "";
  for (const product of products) {
    if (currentCategory !== "All" && product.category !== currentCategory) continue;
    if (!(product.name + " " + product.seller + " " + product.category).toLowerCase().includes(search)) continue;
    const id = Number(product.id);
    const price = Number(product.price) * (100 - Number(product.promotion)) / 100;
    html += '<article class="product-card"><p class="sub-text">' + safeText(product.category) +
      '</p><h3>' + safeText(product.name) + '</h3><p class="sub-text">' + safeText(product.seller) +
      '</p><p class="price-text">Tk ' + money(Math.round(price * 100) / 100) + '</p>' +
      '<p class="sub-text">' + (Number(product.stock) ? Number(product.stock) + ' in stock' : 'Out of stock') +
      '</p><button type="button" data-add="' + id + '"' + (Number(product.stock) ? '' : ' disabled') +
      '>Add to Cart</button> <button type="button" class="btn-light" data-details="' + id + '">Details</button></article>';
  }
  byId("product-grid").innerHTML = html || '<p class="sub-text">No matching products.</p>';
}

byId("search-box").addEventListener("input", renderCatalogue);
byId("product-grid").addEventListener("click", function (event) {
  const button = event.target.closest("button");
  if (!button) return;
  if (button.dataset.add) {
    customerRequest("POST", "cart.php", { productId: Number(button.dataset.add), quantity: 1 }, function (cart) {
      renderCart(cart);
      showMessage("Added to cart.");
    });
  }
  if (button.dataset.details) {
    const product = products.find(function (item) { return Number(item.id) === Number(button.dataset.details); });
    openCustomerDetails(product.name, [product.seller, product.category, product.description].filter(Boolean).join(" · "));
  }
});

function loadCart() { customerRequest("GET", "cart.php", null, renderCart); }
function renderCart(data) {
  let html = "";
  for (const item of data.items) {
    const id = Number(item.id);
    html += "<tr><td>" + safeText(item.name) + (item.available ? "" : ' <span class="badge-red">Unavailable</span>') +
      "</td><td>" + safeText(item.seller) + "</td><td>Tk " + money(item.unitPrice) +
      '</td><td><input type="number" min="1" max="99" aria-label="Quantity for ' + safeText(item.name) +
      '" data-quantity="' + id + '" value="' + Number(item.quantity) + '"></td><td>Tk ' +
      money(Number(item.unitPrice) * Number(item.quantity)) + '</td><td><button type="button" class="btn-danger" data-remove="' +
      id + '">Remove</button></td></tr>';
  }
  byId("cart-table-body").innerHTML = html || emptyRow(6, "Your cart is empty.");
  text("nav-cart-count", data.quantity);
  text("cart-qty-text", data.quantity);
  text("dash-cart", data.quantity);
  text("sum-sub", money(data.subtotal));
  text("sum-disc", money(data.discount));
  text("sum-total", money(data.total));
  text("cart-coupon", data.coupon ? data.coupon + (data.couponValid ? "" : " (unavailable)") : "None");
  text("dash-coupon", data.coupon || "None");
  byId("clear-coupon").hidden = !data.coupon;
}

byId("cart-table-body").addEventListener("change", function (event) {
  const input = event.target.closest("input[data-quantity]");
  if (!input) return;
  customerRequest("PUT", "cart.php", { productId: Number(input.dataset.quantity), quantity: input.value }, renderCart,
    function (message) { showMessage(message, true); loadCart(); });
});
byId("cart-table-body").addEventListener("click", function (event) {
  const button = event.target.closest("button[data-remove]");
  if (button) customerRequest("DELETE", "cart.php?id=" + Number(button.dataset.remove), null, renderCart);
});
function applyCoupon(code) {
  customerRequest("PATCH", "cart.php", { code: code }, function (cart) {
    renderCart(cart);
    showMessage(code ? "Coupon applied." : "Coupon removed.");
  });
}
byId("clear-coupon").addEventListener("click", function () { applyCoupon(""); });

function submitOrder() {
  const button = byId("place-order");
  if (button.disabled) return;
  button.disabled = true;
  const data = { recipient: value("del-recipient"), address: value("del-address"), phone: value("del-phone"), paymentMethod: value("del-payment"),
    instructions: value("del-note") };
  customerRequest("POST", "checkout.php", data, function (result) {
    button.disabled = false;
    byId("del-note").value = "";
    showOrders();
    loadCart();
    loadNotifications();
    showMessage("Order placed: " + result.ids.map(function (id) { return "ORD-" + id; }).join(", ") + ".");
  }, function (message) { button.disabled = false; showMessage(message, true); });
}

function loadOrders() {
  customerRequest("GET", "orders.php", null, function (rows) {
    orderRows = rows;
    renderOrderRows();
  });
}
function filterOrders(status) {
  orderFilter = status;
  renderOrderRows();
}
function renderOrderRows() {
  let html = "";
  let recent = "";
  let spent = 0;
  let progress = 0;
  let delivered = 0;
  for (const order of orderRows) {
    const id = Number(order.id);
    const status = order.status;
    const open = status === "Pending" || status === "Processing";
    if (open || status === "Shipped") progress++;
    if (status === "Delivered") delivered++;
    if (order.paymentStatus === "Paid") spent += Number(order.amount);
    if (orderRows.indexOf(order) < 3) {
      recent += "<tr><td>ORD-" + id + "</td><td>" + safeText(order.date) + "</td><td>Tk " +
        money(order.amount) + "</td><td>" + stateBadge(status) + "</td></tr>";
    }
    if (orderFilter !== "All" && status !== orderFilter) continue;
    html += "<tr><td>ORD-" + id + "</td><td>" + safeText(order.date) + "</td><td>" +
      safeText(order.items || order.seller) + "</td><td>Tk " + money(order.amount) + "</td><td>" +
      safeText(order.payment || "—") + "<br>" + safeText(order.paymentStatus) + "</td><td>" + stateBadge(status) +
      (order.deliveryStatus ? "<br><small>" + safeText(order.deliveryStatus.replaceAll("-", " ")) + "</small>" : "") +
      '</td><td><button type="button" class="btn-light" data-view="' + id + '">View</button>' +
      (open && order.kind === "Checkout" ? ' <button type="button" class="btn-light" data-address="' + id +
        '">Edit Address</button> <button type="button" class="btn-danger" data-cancel="' + id + '">Cancel</button>' : "") + "</td></tr>";
  }
  byId("orders-table-body").innerHTML = html || emptyRow(7, "No orders match.");
  byId("recent-orders-body").innerHTML = recent || emptyRow(4, "No orders yet.");
  text("dash-orders", orderRows.length);
  text("dash-spent", money(spent));
  text("dash-progress", progress);
  text("dash-delivered", delivered);
}
function openCustomerDetails(title, body) {
  text("order-details-title", title);
  text("order-details-text", body);
  byId("order-details-dialog").showModal();
}
byId("orders-table-body").addEventListener("click", function (event) {
  const button = event.target.closest("button");
  if (!button) return;
  if (button.dataset.view) {
    const id = Number(button.dataset.view);
    customerRequest("GET", "orders.php?id=" + id, null, function (order) {
      openCustomerDetails("Order ORD-" + id, [order.items, order.seller, order.address, order.status].filter(Boolean).join(" · "));
    });
  }
  if (button.dataset.address) {
    const id = Number(button.dataset.address);
    const order = orderRows.find(function (row) { return Number(row.id) === id; });
    const address = prompt("Delivery address", order.address);
    if (address !== null) customerRequest("PUT", "orders.php?id=" + id, { address: address }, function () {
      showMessage("Delivery address updated.");
      loadOrders();
    });
  }
  if (button.dataset.cancel && confirm("Cancel this order?")) {
    customerRequest("DELETE", "orders.php?id=" + Number(button.dataset.cancel), null, function () {
      showMessage("Order cancelled.");
      loadOrders();
      loadNotifications();
    });
  }
});

function loadStudent() {
  customerRequest("GET", "student.php", null, function (application) {
    student = application;
    const status = application ? application.status : "Not Verified";
    for (const id of ["stu-badge", "dash-stu-status"]) byId(id).outerHTML = stateBadge(status).replace("<span", '<span id="' + id + '"');
    byId("v-name").value = application ? application.name : "";
    byId("v-id").value = application ? application.studentId : "";
    byId("v-uni").value = application ? application.university : "";
  });
}
function saveStudent() {
  const data = { name: value("v-name"), studentId: value("v-id"), university: value("v-uni") };
  customerRequest(student ? "PUT" : "POST", "student.php", data, function () {
    showMessage("Student application submitted.");
    loadStudent();
  });
}
function removeStudent() {
  if (student && confirm("Delete your student application?")) {
    customerRequest("DELETE", "student.php", null, function () { showMessage("Application deleted."); loadStudent(); });
  }
}
function loadOffers() {
  customerRequest("GET", "offers.php", null, function (rows) {
    let html = "";
    for (const coupon of rows) {
      const discount = coupon.type === "Fixed" ? "Tk " + money(coupon.value) : Number(coupon.value) + "%";
      html += "<tr><td><strong>" + safeText(coupon.code) + "</strong>" + (Number(coupon.studentOnly) ? "<br>Students only" : "") +
        "</td><td>" + discount + "</td><td>" + safeText(coupon.expiry) + "</td><td>" + stateBadge(coupon.status) +
        '</td><td><button type="button" data-coupon="' + safeText(coupon.code) + '"' +
        (coupon.status === "Expired" ? " disabled" : "") + ">Apply</button></td></tr>";
    }
    byId("coupon-body").innerHTML = html || emptyRow(5, "No coupons available.");
  });
}
byId("coupon-body").addEventListener("click", function (event) {
  const button = event.target.closest("button[data-coupon]");
  if (button) applyCoupon(button.dataset.coupon);
});

function loadNotifications() {
  customerRequest("GET", "notifications.php", null, function (rows) {
    notifications = rows;
    let unread = 0;
    let html = "";
    for (const note of rows) {
      if (note.status === "Unread") unread++;
      html += "<tr><td>" + safeText(note.message) + "</td><td>" + safeText(note.date) + "</td><td>" +
        stateBadge(note.status) + '</td><td><button type="button" class="btn-light" data-toggle="' + Number(note.id) +
        '">' + (note.status === "Read" ? "Mark Unread" : "Mark Read") +
        '</button> <button type="button" class="btn-danger" data-delete="' + Number(note.id) + '">Delete</button></td></tr>';
    }
    text("dash-unread", unread);
    text("top-notif-count", unread);
    byId("top-notif-count").hidden = unread === 0;
    byId("notification-body").innerHTML = html || emptyRow(4, "No notifications.");
  });
}
function markAllRead() { customerRequest("PATCH", "notifications.php", {}, loadNotifications); }
byId("notification-body").addEventListener("click", function (event) {
  const button = event.target.closest("button");
  if (!button) return;
  if (button.dataset.toggle) {
    const id = Number(button.dataset.toggle);
    const note = notifications.find(function (row) { return Number(row.id) === id; });
    customerRequest("PUT", "notifications.php?id=" + id, { status: note.status === "Read" ? "Unread" : "Read" }, loadNotifications);
  }
  if (button.dataset.delete) {
    customerRequest("DELETE", "notifications.php?id=" + Number(button.dataset.delete), null, loadNotifications);
  }
});

function renderCustomerProfile(profile) {
  for (const id of ["welcome-name", "top-name", "customer-sidebar-name", "show-name"]) text(id, profile.name);
  for (const pair of [["email", "email"], ["phone", "phone"], ["addr", "address"]]) {
    text("show-" + pair[0], profile[pair[1]] || "—");
    byId("in-" + pair[0]).value = profile[pair[1]] || "";
  }
  text("show-joined", profile.joined || "—");
  renderCustomerPhoto(profile);
  byId("in-name").value = profile.name;
  if (!value("del-recipient")) byId("del-recipient").value = profile.name;
  if (!value("del-phone")) byId("del-phone").value = profile.phone || "";
  if (!value("del-address")) byId("del-address").value = profile.address || "";
}
function renderCustomerPhoto(profile) {
  for (const id of ["p-badge", "top-badge"]) {
    text(id, profile.photo ? "" : profile.name.charAt(0).toUpperCase());
    byId(id).style.backgroundImage = profile.photo ? 'url("' + profile.photo + '?v=' + Date.now() + '")' : "none";
    byId(id).style.backgroundSize = "cover";
  }
  byId("customer-remove-photo").disabled = !profile.photo;
}
byId("customer-photo").addEventListener("change", function () {
  const file = this.files[0];
  if (!file) return;
  const body = new FormData();
  body.append("photo", file);
  this.value = "";
  customerRequest("POST", "profile-photo.php", body, function () { loadProfile(); showMessage("Photo saved."); });
});
byId("customer-remove-photo").addEventListener("click", function () {
  if (confirm("Remove your profile photo?")) {
    customerRequest("DELETE", "profile-photo.php", null, function () { loadProfile(); showMessage("Photo removed."); });
  }
});
function loadProfile() { customerRequest("GET", "profile.php", null, renderCustomerProfile); }
byId("customer-account-form").addEventListener("submit", function (event) {
  event.preventDefault();
  const data = { name: value("in-name"), email: value("in-email"), phone: value("in-phone"), address: value("in-addr") };
  customerRequest("PUT", "profile.php", data, function (profile) { renderCustomerProfile(profile); showMessage("Account details saved."); });
});

function actionButtons(id) {
  return '<button type="button" class="btn-light" data-edit="' + Number(id) + '">Edit</button> ' +
    '<button type="button" class="btn-danger" data-delete="' + Number(id) + '">Delete</button>';
}
function loadDeliveryProfiles() {
  customerRequest("GET", "profile-records.php", null, function (rows) {
    deliveryProfiles = rows;
    let html = "";
    const select = byId("checkout-profile");
    const old = select.value;
    select.replaceChildren(new Option("Enter details below", ""));
    for (const row of rows) {
      select.add(new Option(row.label + " · " + row.name, row.id));
      html += "<tr><td>" + safeText(row.label) + "</td><td>" + safeText(row.name) + "</td><td>" + safeText(row.phone) +
        "</td><td>" + safeText(row.address) + "</td><td>" + actionButtons(row.id) + "</td></tr>";
    }
    select.value = old;
    byId("all-profiles-body").innerHTML = html || emptyRow(5, "No saved delivery profiles.");
  });
}
byId("checkout-profile").addEventListener("change", function () {
  const profile = deliveryProfiles.find(function (row) { return Number(row.id) === Number(this.value); }, this);
  if (!profile) return;
  byId("del-recipient").value = profile.name;
  byId("del-address").value = profile.address;
  byId("del-phone").value = profile.phone;
});
function resetDeliveryProfile() {
  editingProfile = 0;
  byId("delivery-profile-form").reset();
  text("delivery-profile-save", "Add Profile");
}
byId("delivery-profile-reset").addEventListener("click", resetDeliveryProfile);
byId("delivery-profile-form").addEventListener("submit", function (event) {
  event.preventDefault();
  const data = { label: value("delivery-label"), name: value("delivery-name"), phone: value("delivery-phone"), address: value("delivery-address") };
  customerRequest(editingProfile ? "PUT" : "POST", "profile-records.php" + (editingProfile ? "?id=" + editingProfile : ""),
    data, function () { resetDeliveryProfile(); loadDeliveryProfiles(); showMessage("Delivery profile saved."); });
});
byId("all-profiles-body").addEventListener("click", function (event) {
  const button = event.target.closest("button");
  if (!button) return;
  if (button.dataset.edit) {
    editingProfile = Number(button.dataset.edit);
    const row = deliveryProfiles.find(function (profile) { return Number(profile.id) === editingProfile; });
    byId("delivery-label").value = row.label;
    byId("delivery-name").value = row.name;
    byId("delivery-phone").value = row.phone;
    byId("delivery-address").value = row.address;
    text("delivery-profile-save", "Save Changes");
  }
  if (button.dataset.delete && confirm("Delete this delivery profile?")) {
    customerRequest("DELETE", "profile-records.php?id=" + Number(button.dataset.delete), null, function () {
      resetDeliveryProfile();
      loadDeliveryProfiles();
      showMessage("Delivery profile deleted.");
    });
  }
});

function loadShoppingNotes() {
  customerRequest("GET", "shopping-notes.php", null, function (rows) {
    shoppingNotes = rows;
    let html = "";
    for (const row of rows) html += "<tr><td>" + safeText(row.note) + "</td><td>" + actionButtons(row.id) + "</td></tr>";
    byId("shopping-note-body").innerHTML = html || emptyRow(2, "No shopping notes.");
  });
}
function resetShoppingNote() {
  editingNote = 0;
  byId("shopping-note-form").reset();
  text("shopping-note-save", "Add Note");
}
byId("shopping-note-reset").addEventListener("click", resetShoppingNote);
byId("shopping-note-form").addEventListener("submit", function (event) {
  event.preventDefault();
  customerRequest(editingNote ? "PUT" : "POST", "shopping-notes.php" + (editingNote ? "?id=" + editingNote : ""),
    { note: value("shopping-note") }, function () { resetShoppingNote(); loadShoppingNotes(); });
});
byId("shopping-note-body").addEventListener("click", function (event) {
  const button = event.target.closest("button");
  if (!button) return;
  if (button.dataset.edit) {
    editingNote = Number(button.dataset.edit);
    const row = shoppingNotes.find(function (note) { return Number(note.id) === editingNote; });
    byId("shopping-note").value = row.note;
    text("shopping-note-save", "Save Note");
  }
  if (button.dataset.delete && confirm("Delete this shopping note?")) {
    customerRequest("DELETE", "shopping-notes.php?id=" + Number(button.dataset.delete), null, function () {
      resetShoppingNote(); loadShoppingNotes();
    });
  }
});

function updatePassword() {
  customerRequest("PUT", "password.php", { currentPassword: value("curr-pass"), newPassword: value("new-pass"),
    confirmPassword: value("conf-pass") }, function () {
    for (const id of ["curr-pass", "new-pass", "conf-pass"]) byId(id).value = "";
    showMessage("Password changed.");
  });
}
function togglePassView() {
  const type = byId("show-pass-box").checked ? "text" : "password";
  for (const id of ["curr-pass", "new-pass", "conf-pass"]) byId(id).type = type;
}
loadProfile();
showDash();
