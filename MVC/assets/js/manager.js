let profile = { name: "Manager", email: "", phone: "", department: "", photo: "" };
let currentSection = "";
let campaignRequest = 0;
let campaignSearchTimer;
let editingCampaignId = "";
let editingComplaintId = "";
let editingOrderId = "";
let editingTaskId = "";
let editingReportId = "";
let editingProfileRecordId = "";
let currentCampaignFilter = "All";

// SMALL HELPER FUNCTIONS
function getValue(id) {
  return document.getElementById(id).value;
}

function setValue(id, value) {
  document.getElementById(id).value = value;
}

function setText(id, text) {
  document.getElementById(id).innerText = text;
}

function show(id) {
  document.getElementById(id).style.display = "block";
}

function hide(id) {
  document.getElementById(id).style.display = "none";
}

function openModal(id) {
  const modal = document.getElementById(id);
  const form = modal.querySelector("form");
  if (form.querySelector('button[type="submit"]').disabled) return;
  setFormMessage(form, "");
  modal.classList.add("show");
}

function closeModal(id) {
  document.getElementById(id).classList.remove("show");
}

function closeAllModals() {
  document.querySelectorAll(".overlay").forEach(function (overlay) {
    overlay.classList.remove("show");
  });
}

function showError(id, text) {
  const error = document.getElementById(id);
  error.innerText = text;
}

function clearErrors(ids) {
  ids.forEach(function (id) {
    setText(id, "");
  });
}

function showMessage(text) {
  setText("message", text);
}

// AJAX helper: open -> send -> readyState 4 -> response status -> JSON.parse.
function managerRequest(method, file, data, success, failure) {
  if (failure === undefined) {
    failure = showMessage;
  }
  const request = new XMLHttpRequest();
  request.open(method, "manager/api/" + file, true);
  request.timeout = 15000;
  if (method !== "GET") {
    request.setRequestHeader("X-CSRF-Token", document.querySelector('meta[name="csrf-token"]').content);
  }
  if (data !== null && !(data instanceof FormData)) {
    request.setRequestHeader("Content-Type", "application/json");
    data = JSON.stringify(data);
  }

  request.onreadystatechange = function () {
    if (request.readyState !== 4) return;
    if (request.status === 401) {
      window.location.replace("common/auth/controllers/AuthController.php");
      return;
    }
    if (request.status === 204) {
      success();
      return;
    }
    if (request.status === 0) {
      failure("Could not reach the server. Please try again.");
      return;
    }
    let response;
    try {
      response = JSON.parse(request.responseText);
    } catch {
      failure("The server returned an unexpected response. Please try again.");
      return;
    }
    if (request.status >= 200 && request.status < 300) {
      success(response);
    } else {
      failure(response.error || "The request could not be completed.");
    }
  };
  request.send(data);
}

function setFormMessage(form, message) {
  const error = form.querySelector("[data-form-error]");
  error.textContent = message;
  error.style.display = message ? "block" : "none";
}

function sendForm(formId, method, file, data, success) {
  const form = document.getElementById(formId);
  const button = form.querySelector('button[type="submit"]');
  if (button.disabled) return;
  setFormMessage(form, "");
  button.disabled = true;
  managerRequest(method, file, data, function (response) {
    button.disabled = false;
    success(response);
  }, function (message) {
    button.disabled = false;
    setFormMessage(form, message);
  });
}

function saveRecord(formId, modalId, endpoint, id, data, label, refresh) {
  let method = "POST";
  let file = endpoint;
  let message = label + " created.";

  if (id !== "") {
    method = "PUT";
    file = endpoint + "?id=" + encodeURIComponent(id);
    message = label + " updated.";
  }

  sendForm(formId, method, file, data, function () {
    closeModal(modalId);
    showMessage(message);
    refresh();
  });
}

function deleteRecord(endpoint, id, label, refresh) {
  if (!confirm("Delete " + label + "?")) return;
  managerRequest("DELETE", endpoint + "?id=" + encodeURIComponent(id), null, function () {
    showMessage(label + " deleted.");
    refresh();
  });
}

function money(amount) {
  return Number(amount).toLocaleString("en-BD") + " ৳";
}

function calculateDays(startDate, endDate) {
  const start = new Date(startDate);
  const end = new Date(endDate);
  let diffTime = end - start;
  if (diffTime < 0) {
    diffTime = -diffTime;
  }
  const diffDays = Math.round(diffTime / (1000 * 60 * 60 * 24)) + 1;
  return diffDays + (diffDays > 1 ? " Days" : " Day");
}

function escapeHTML(value) {
  if (value === null || value === undefined) {
    return "";
  }
  let text = String(value);
  text = text.replace(/&/g, "&amp;");
  text = text.replace(/</g, "&lt;");
  text = text.replace(/>/g, "&gt;");
  text = text.replace(/"/g, "&quot;");
  text = text.replace(/'/g, "&#039;");
  return text;
}

function getInitials(fullName) {
  const clean = fullName.replace(".", "").trim();
  const parts = clean.split(" ");
  const validParts = [];
  for (const part of parts) {
    if (part !== "" && part.toUpperCase() !== "MD") {
      validParts.push(part);
    }
  }
  if (validParts.length >= 2) {
    return (validParts[0].charAt(0) + validParts[1].charAt(0)).toUpperCase();
  }
  if (validParts.length === 1) {
    return validParts[0].charAt(0).toUpperCase();
  }
  return "M";
}

// Sync photo and initials across both Profile section and Top Bar header
function syncManagerHeaderAndPhoto() {
  const initials = getInitials(profile.name);
  setText("profileInitial", initials);
  setText("avatarInitials", initials);
  setText("sidebarManagerName", profile.name);
  setText("topbarManagerName", profile.name);
  setText("welcomeManagerName", profile.name);

  const profileImg = document.getElementById("profilePhoto");
  const topbarImg = document.getElementById("topbarAvatarImg");

  if (profile.photo !== "") {
    profileImg.src = profile.photo;
    topbarImg.src = profile.photo;
    show("profilePhoto");
    hide("profileInitial");
    topbarImg.style.display = "inline-block";
    hide("avatarInitials");
  } else {
    hide("profilePhoto");
    show("profileInitial");
    hide("topbarAvatarImg");
    document.getElementById("avatarInitials").style.display = "inline-block";
  }
}

// SIDEBAR AND TOP BAR
const sectionNames = ["dashboard", "campaigns", "monitoring", "reports", "profile"];

function showSection(name) {
  currentSection = name;
  closeAllModals();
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

  hide("profileMenu");
  showMessage("");

  if (name === "dashboard") showDashboard();
  if (name === "campaigns") showCampaigns();
    showSellerPromotionRequests();
  if (name === "monitoring") showMonitoring();
  if (name === "reports") showReports();
  if (name === "profile") showProfile();
}

function toggleProfile() {
  const menu = document.getElementById("profileMenu");
  menu.style.display = (menu.style.display === "block") ? "none" : "block";
}

function goToChangePassword() {
  hide("profileMenu");
  showSection("profile");
  document.getElementById("oldPass").focus();
}

function logOut() {
  document.getElementById("logoutForm").submit();
}

// 1. DASHBOARD
function showDashboard() {
  managerRequest("GET", "dashboard.php", null, renderDashboard);
  showTasks();
}

function renderDashboard(data) {
  setText("statTotalSales", money(data.totalSales));
  setText("statTotalOrders", data.totalOrders);
  setText("statActiveCampaigns", data.activeCampaigns);
  setText("statPendingComplaints", data.openComplaints);
  // Campaigns overview (first 4)
  let campRows = "";
  for (const c of data.campaigns) {
    campRows += "<tr>" +
      "<td><strong>" + escapeHTML(c.name) + "</strong><br><small class='sub-text'>" + escapeHTML(c.category) + "</small></td>" +
      "<td><strong>" + Number(c.discount) + "% OFF</strong></td>" +
      "<td>" + money(c.budget) + "</td>" +
      "<td><span class='badge badge-" + escapeHTML(c.status) + "'>" + escapeHTML(c.status) + "</span></td>" +
      "</tr>";
  }
  document.getElementById("dashCampaignsTable").innerHTML =
    campRows || "<tr><td colspan='4' class='empty-cell'>No campaigns available.</td></tr>";

  // Recent orders (first 5)
  let orderRows = "";
  for (const o of data.orders) {
    orderRows += "<tr>" +
      "<td><strong>ORD-" + Number(o.id) + "</strong></td>" +
      "<td>" + escapeHTML(o.customer) + "<br><small class='sub-text'>" + escapeHTML(o.seller) + "</small></td>" +
      "<td>" + escapeHTML(o.date) + "</td>" +
      "<td><strong>" + money(o.amount) + "</strong></td>" +
      "<td>" + escapeHTML(o.orderStatus) + "</td>" +
      "</tr>";
  }
  document.getElementById("dashOrdersTable").innerHTML =
    orderRows || "<tr><td colspan='5' class='empty-cell'>No orders available.</td></tr>";

}

// DASHBOARD ACTION ITEM CRUD
function showTasks() {
  managerRequest("GET", "action-items.php", null, renderTasks);
}

function renderTasks(managerTasks) {
  let rows = "";
  for (const task of managerTasks) {
    rows += "<tr>" +
      "<td><strong>TASK-" + Number(task.id) + "</strong></td>" +
      "<td>" + escapeHTML(task.title) + "<br><small class='sub-text'>" + escapeHTML(task.description) + "</small></td>" +
      "<td>" + escapeHTML(task.dueDate) + "</td>" +
      "<td>" + escapeHTML(task.status) + "</td>" +
      "<td>" +
        "<button type='button' class='btn outline small btn-gap' name='edit' value='" + Number(task.id) + "'>Edit</button>" +
        "<button type='button' class='btn danger small' name='delete' value='" + Number(task.id) + "'>Delete</button>" +
      "</td>" +
      "</tr>";
  }
  document.getElementById("taskTableBody").innerHTML =
    rows || "<tr><td colspan='5' class='empty-cell'>No action items available.</td></tr>";
}

function openTaskForm(id) {
  editingTaskId = id;
  clearErrors(["taskTitleError", "taskDueDateError"]);

  if (id === "") {
    setText("taskLegend", "Create Manager Action Item");
    setValue("taskTitle", "");
    setValue("taskDescription", "");
    setValue("taskDueDate", "");
    setValue("taskStatus", "Pending");
  } else {
    managerRequest("GET", "action-items.php?id=" + encodeURIComponent(id), null, function (task) {
      if (editingTaskId !== id || currentSection !== "dashboard") return;
      setText("taskLegend", "Edit Action Item (TASK-" + task.id + ")");
      setValue("taskTitle", task.title);
      setValue("taskDescription", task.description);
      setValue("taskDueDate", task.dueDate);
      setValue("taskStatus", task.status);
      openModal("taskModal");
    });
    return;
  }
  openModal("taskModal");
}

function saveTask() {
  clearErrors(["taskTitleError", "taskDueDateError"]);
  const title = getValue("taskTitle").trim();
  const description = getValue("taskDescription").trim();
  const dueDate = getValue("taskDueDate");
  const status = getValue("taskStatus");
  let valid = true;

  if (title === "") {
    showError("taskTitleError", "Action item title must be filled out");
    valid = false;
  }
  if (dueDate === "") {
    showError("taskDueDateError", "Due date must be selected");
    valid = false;
  }
  if (!valid) return;

  saveRecord("taskForm", "taskModal", "action-items.php", editingTaskId,
    { title, description, dueDate, status }, "Action item", showTasks);
}

function deleteTask(id) {
  deleteRecord("action-items.php", id, "Action item TASK-" + id, showTasks);
}

// 2. CAMPAIGNS
function showSellerPromotionRequests() {
  managerRequest("GET", "promotion-requests.php", null, function (requests) {
    let rows = "";
    for (const item of requests) {
      const id = Number(item.id);
      rows += "<tr><td>" + escapeHTML(item.name) + "</td><td>" + escapeHTML(item.store) + "</td><td>" +
        Number(item.discount) + "%</td><td>" + escapeHTML(item.startDate) + " to " + escapeHTML(item.endDate) +
        "</td><td>" + escapeHTML(item.status) + "</td><td>" +
        '<button type="button" class="btn small" name="approve" value="' + id + '">Approve</button> ' +
        '<button type="button" class="btn outline small" name="reject" value="' + id + '">Reject</button></td></tr>';
    }
    document.getElementById("promotionRequestBody").innerHTML = rows || "<tr><td colspan='6'>No seller requests.</td></tr>";
  });
}

function reviewPromotion(id, status) {
  managerRequest("PUT", "promotion-requests.php?id=" + encodeURIComponent(id), { status: status }, function () {
    showMessage("Promotion " + status.toLowerCase() + ".");
    showSellerPromotionRequests();
  });
}

function showCampaigns() {
  const version = ++campaignRequest;
  const search = encodeURIComponent(getValue("searchCampaign").trim());
  const status = encodeURIComponent(currentCampaignFilter);
  managerRequest("GET", "campaigns.php?q=" + search + "&status=" + status, null, function (campaigns) {
    if (version === campaignRequest) {
      renderCampaigns(campaigns);
    }
  });
}

function renderCampaigns(campaigns) {
  let rows = "";
  for (const c of campaigns) {
    const duration = calculateDays(c.startDate, c.endDate);
    rows += "<tr>" +
      "<td><strong>CMP-" + Number(c.id) + "</strong></td>" +
      "<td><strong>" + escapeHTML(c.name) + "</strong><br><small class='sub-text'>" + escapeHTML(c.category) + "</small></td>" +
      "<td><strong class='primary-text'>" + Number(c.discount) + "% OFF</strong></td>" +
      "<td>" + escapeHTML(c.startDate) + " to " + escapeHTML(c.endDate) + "<br><small class='sub-text'>" + duration + "</small></td>" +
      "<td>" + money(c.budget) + "</td>" +
      "<td><span class='badge badge-" + escapeHTML(c.status) + "'>" + escapeHTML(c.status) + "</span></td>" +
      "<td>" +
        "<button type='button' class='btn outline small btn-gap' name='edit' value='" + Number(c.id) + "'>Edit</button>" +
        "<button type='button' class='btn danger small' name='delete' value='" + Number(c.id) + "'>Delete</button>" +
      "</td>" +
      "</tr>";
  }
  document.getElementById("campaignTableBody").innerHTML =
    rows || "<tr><td colspan='7' class='empty-cell'>No campaigns match your filter.</td></tr>";
}

function filterCampaigns(status) {
  currentCampaignFilter = status;
  document.querySelectorAll("#campaignTabs button").forEach(function (tab) {
    tab.className = (tab.value === status) ? "tab active" : "tab";
  });
  showCampaigns();
}

function openCampaignForm(id) {
  editingCampaignId = id;
  clearErrors(["campNameError", "campDiscountError", "campStartDateError", "campEndDateError", "campBudgetError"]);

  if (id === "") {
    setText("campaignLegend", "Create Promotional Campaign");
    setValue("campName", "");
    setValue("campCategory", "Fashion & Apparel");
    setValue("campDiscount", "");
    setValue("campStartDate", "");
    setValue("campEndDate", "");
    setValue("campBudget", "");
    setValue("campStatus", "Active");
  } else {
    managerRequest("GET", "campaigns.php?id=" + encodeURIComponent(id), null, function (campaign) {
      if (editingCampaignId !== id || currentSection !== "campaigns") return;
      setText("campaignLegend", "Edit Campaign (CMP-" + campaign.id + ")");
      setValue("campName", campaign.name);
      setValue("campCategory", campaign.category);
      setValue("campDiscount", campaign.discount);
      setValue("campStartDate", campaign.startDate);
      setValue("campEndDate", campaign.endDate);
      setValue("campBudget", campaign.budget);
      setValue("campStatus", campaign.status);
      openModal("campaignModal");
    });
    return;
  }
  openModal("campaignModal");
}

function saveCampaign() {
  clearErrors(["campNameError", "campDiscountError", "campStartDateError", "campEndDateError", "campBudgetError"]);

  const name = getValue("campName").trim();
  const category = getValue("campCategory");
  const discount = Number(getValue("campDiscount"));
  const startDate = getValue("campStartDate");
  const endDate = getValue("campEndDate");
  const budget = Number(getValue("campBudget"));
  const status = getValue("campStatus");
  let valid = true;

  if (name === "") {
    showError("campNameError", "Campaign name must be filled out");
    valid = false;
  }
  if (getValue("campDiscount") === "" || discount < 1 || discount > 90) {
    showError("campDiscountError", "Discount must be between 1% and 90%");
    valid = false;
  }
  if (startDate === "") {
    showError("campStartDateError", "Start date must be selected");
    valid = false;
  }
  if (endDate === "") {
    showError("campEndDateError", "End date must be selected");
    valid = false;
  } else if (startDate !== "" && endDate < startDate) {
    showError("campEndDateError", "End date cannot be earlier than start date");
    valid = false;
  }
  if (getValue("campBudget") === "" || budget < 1000) {
    showError("campBudgetError", "Approved budget must be at least 1000 BDT");
    valid = false;
  }
  if (!valid) return;

  saveRecord("campaignForm", "campaignModal", "campaigns.php", editingCampaignId,
    { name, category, discount, startDate, endDate, budget, status }, "Campaign", showCampaigns);
}

function deleteCampaign(id) {
  deleteRecord("campaigns.php", id, "Campaign CMP-" + id, showCampaigns);
}

// 3. OPERATIONS MONITORING & COMPLAINT RESOLUTION
function showMonitoring() {
  managerRequest("GET", "orders.php", null, renderOrders);
  managerRequest("GET", "complaints.php", null, renderComplaints);
}

function renderOrders(orders) {
  showOrderStatusChart(orders);
  // Merchant orders table
  let orderRows = "";
  for (const o of orders) {
    const id = Number(o.id);
    const marketplace = o.kind === "Checkout";
    let statuses = ["Pending", "Processing", "Shipped", "Delivered", "Cancelled"];
    if (marketplace) {
      if (o.orderStatus === "Pending") statuses = ["Pending", "Processing", "Cancelled"];
      else if (o.orderStatus === "Processing") statuses = ["Processing", "Cancelled"];
      else statuses = [o.orderStatus];
    }
    let statusCell = escapeHTML(o.orderStatus);
    if (statuses.length > 1) {
      statusCell = "<select class='status-select' name='" + id + "'>";
      for (const status of statuses) {
        statusCell += "<option" + (status === o.orderStatus ? " selected" : "") + ">" + status + "</option>";
      }
      statusCell += "</select>";
    }
    let actions = "<span class='sub-text'>Checkout order</span>";
    if (!marketplace) {
      actions = "<button type='button' class='btn outline small btn-gap' name='edit' value='" + id + "'>Edit</button>" +
        "<button type='button' class='btn danger small' name='delete' value='" + id + "'>Delete</button>";
    }
    orderRows += "<tr><td><strong>ORD-" + id + "</strong></td><td>" + escapeHTML(o.customer) +
      "</td><td>" + escapeHTML(o.seller) + "</td><td>" + escapeHTML(o.date) + "</td><td><strong>" +
      money(o.amount) + "</strong></td><td>" + escapeHTML(o.paymentStatus) + "</td><td>" + statusCell +
      "</td><td>" + actions + "</td></tr>";
  }
  document.getElementById("ordersTable").innerHTML =
    orderRows || "<tr><td colspan='8' class='empty-cell'>No orders available.</td></tr>";
}

function renderComplaints(complaints) {
  showGrievanceChart(complaints);
  // Complaints table
  let compRows = "";
  for (const c of complaints) {
    const priorityBadge = (c.priority === "Urgent")
      ? "<span class='badge badge-Urgent'>Urgent</span>"
      : escapeHTML(c.priority);

    compRows += "<tr>" +
      "<td><strong>CMPL-" + Number(c.id) + "</strong></td>" +
      "<td>" + escapeHTML(c.customer) + "<br><small class='sub-text'>Order: ORD-" + Number(c.orderId) + "</small></td>" +
      "<td>" + escapeHTML(c.description) + "</td>" +
      "<td>" + priorityBadge + "</td>" +
      "<td>" + escapeHTML(c.date) + "</td>" +
      "<td><strong>" + escapeHTML(c.status) + "</strong></td>" +
      "<td>" +
        "<button type='button' class='btn outline small btn-gap' name='resolve' value='" + Number(c.id) + "'>Resolve</button>" +
        "<button type='button' class='btn outline small btn-gap' name='edit' value='" + Number(c.id) + "'>Edit</button>" +
        "<button type='button' class='btn danger small' name='delete' value='" + Number(c.id) + "'>Delete</button>" +
      "</td>" +
      "</tr>";
  }
  document.getElementById("complaintsTable").innerHTML =
    compRows || "<tr><td colspan='7' class='empty-cell'>No complaints available.</td></tr>";
}

function buildBarList(items, total) {
  let html = "";
  for (const item of items) {
    const percent = Math.round((item.count / total) * 100);
    html += "<div class='bar-item'>" +
      "<div class='bar-header'>" +
        "<span>" + escapeHTML(item.label) + " (" + item.count + ")</span>" +
        "<span>" + percent + "%</span>" +
      "</div>" +
      "<div class='bar-track'>" +
        "<div class='bar-fill " + item.color + "' style='width: " + percent + "%;'></div>" +
      "</div>" +
      "</div>";
  }
  return html;
}

function showOrderStatusChart(orders) {
  let delivered = 0;
  let processing = 0;
  let shipped = 0;
  let pending = 0;
  let cancelled = 0;

  for (const o of orders) {
    if (o.orderStatus === "Delivered") delivered++;
    if (o.orderStatus === "Processing") processing++;
    if (o.orderStatus === "Shipped") shipped++;
    if (o.orderStatus === "Pending") pending++;
    if (o.orderStatus === "Cancelled") cancelled++;
  }

  const statuses = [
    { label: "Delivered", count: delivered, color: "green" },
    { label: "Processing", count: processing, color: "" },
    { label: "Shipped", count: shipped, color: "blue" },
    { label: "Pending", count: pending, color: "amber" },
    { label: "Cancelled", count: cancelled, color: "red" }
  ];
  document.getElementById("orderStatusChart").innerHTML = buildBarList(statuses, orders.length || 1);
}

function showGrievanceChart(complaints) {
  let urgent = 0;
  let medium = 0;
  let low = 0;

  for (const c of complaints) {
    if (c.priority === "Urgent") urgent++;
    if (c.priority === "Medium") medium++;
    if (c.priority === "Low") low++;
  }

  const priorities = [
    { label: "Urgent Priority", count: urgent, color: "red" },
    { label: "Medium Priority", count: medium, color: "amber" },
    { label: "Low Priority", count: low, color: "blue" }
  ];
  document.getElementById("grievanceChart").innerHTML = buildBarList(priorities, complaints.length || 1);
}

// ORDER CRUD
function openOrderForm(id) {
  editingOrderId = id;
  clearErrors(["orderCustomerError", "orderSellerError", "orderDateError", "orderAmountError"]);

  if (id === "") {
    setText("orderLegend", "Create Merchant Order");
    setValue("orderCustomer", "");
    setValue("orderSeller", "");
    setValue("orderDate", "");
    setValue("orderAmount", "");
    setValue("orderPayment", "Pending");
    setValue("orderStatus", "Pending");
  } else {
    managerRequest("GET", "orders.php?id=" + encodeURIComponent(id), null, function (order) {
      if (editingOrderId !== id || currentSection !== "monitoring") return;
      setText("orderLegend", "Edit Order (ORD-" + order.id + ")");
      setValue("orderCustomer", order.customer);
      setValue("orderSeller", order.seller);
      setValue("orderDate", order.date);
      setValue("orderAmount", order.amount);
      setValue("orderPayment", order.paymentStatus);
      setValue("orderStatus", order.orderStatus);
      openModal("orderModal");
    });
    return;
  }
  openModal("orderModal");
}

function saveOrder() {
  clearErrors(["orderCustomerError", "orderSellerError", "orderDateError", "orderAmountError"]);
  const customer = getValue("orderCustomer").trim();
  const seller = getValue("orderSeller").trim();
  const date = getValue("orderDate");
  const amount = Number(getValue("orderAmount"));
  const paymentStatus = getValue("orderPayment");
  const orderStatus = getValue("orderStatus");
  let valid = true;

  if (customer === "") {
    showError("orderCustomerError", "Customer name must be filled out");
    valid = false;
  }
  if (seller === "") {
    showError("orderSellerError", "Merchant name must be filled out");
    valid = false;
  }
  if (date === "") {
    showError("orderDateError", "Order date must be selected");
    valid = false;
  }
  if (getValue("orderAmount") === "" || amount <= 0) {
    showError("orderAmountError", "Amount must be greater than zero");
    valid = false;
  }
  if (!valid) return;

  saveRecord("orderForm", "orderModal", "orders.php", editingOrderId,
    { customer, seller, date, amount, paymentStatus, orderStatus }, "Order", showMonitoring);
}

function deleteOrder(id) {
  deleteRecord("orders.php", id, "Order ORD-" + id, showMonitoring);
}

function updateOrderStatus(select) {
  select.disabled = true;
  managerRequest("PATCH", "orders.php?id=" + encodeURIComponent(select.name), { orderStatus: select.value },
    function () {
      showMessage("Order ORD-" + select.name + " status updated to " + select.value + ".");
      managerRequest("GET", "orders.php", null, renderOrders, function (message) {
        select.disabled = false;
        showMessage(message);
      });
    }, function (message) {
      showMessage(message);
      managerRequest("GET", "orders.php", null, renderOrders, function () {
        select.disabled = false;
      });
    });
}

// COMPLAINT CRUD
function openArbitrateForm(id) {
  editingComplaintId = id;
  clearErrors(["arbitrateCustomerError", "arbitrateOrderError", "arbitrateSummaryError", "arbitrateDateError"]);

  if (id === "") {
    setText("arbitrateLegend", "Create Customer Complaint");
    setValue("arbitrateCustomer", "");
    setValue("arbitrateOrderId", "");
    setValue("arbitrateSummary", "");
    setValue("arbitratePriority", "Medium");
    setValue("arbitrateDate", new Date().toISOString().slice(0, 10));
    setValue("arbitrateStatus", "Open");
    setValue("arbitrateNotes", "");
  } else {
    managerRequest("GET", "complaints.php?id=" + encodeURIComponent(id), null, function (complaint) {
      if (editingComplaintId !== id || currentSection !== "monitoring") return;
      setText("arbitrateLegend", "Edit Complaint (CMPL-" + complaint.id + ")");
      setValue("arbitrateCustomer", complaint.customer);
      setValue("arbitrateOrderId", "ORD-" + complaint.orderId);
      setValue("arbitrateSummary", complaint.description);
      setValue("arbitratePriority", complaint.priority);
      setValue("arbitrateDate", complaint.date);
      setValue("arbitrateStatus", complaint.status);
      setValue("arbitrateNotes", complaint.notes || "");
      openModal("arbitrateModal");
    });
    return;
  }
  openModal("arbitrateModal");
}

function saveArbitration() {
  clearErrors(["arbitrateCustomerError", "arbitrateOrderError", "arbitrateSummaryError", "arbitrateDateError"]);
  const customer = getValue("arbitrateCustomer").trim();
  const orderId = getValue("arbitrateOrderId").trim();
  const description = getValue("arbitrateSummary").trim();
  const priority = getValue("arbitratePriority");
  const date = getValue("arbitrateDate");
  const status = getValue("arbitrateStatus");
  const notes = getValue("arbitrateNotes").trim();
  let valid = true;

  if (customer === "") {
    showError("arbitrateCustomerError", "Customer name must be filled out");
    valid = false;
  }
  if (orderId === "") {
    showError("arbitrateOrderError", "Order ID must be filled out");
    valid = false;
  }
  if (description === "") {
    showError("arbitrateSummaryError", "Complaint details must be filled out");
    valid = false;
  }
  if (date === "") {
    showError("arbitrateDateError", "Filed date must be selected");
    valid = false;
  }
  if (!valid) return;

  saveRecord("arbitrateForm", "arbitrateModal", "complaints.php", editingComplaintId,
    { customer, orderId, description, priority, date, status, notes }, "Complaint", showMonitoring);
}

function deleteComplaint(id) {
  deleteRecord("complaints.php", id, "Complaint CMPL-" + id, showMonitoring);
}

// 4. REPORTS & ANALYTICS
function showReports() {
  managerRequest("GET", "analytics.php", null, renderReports);
  showSavedReports();
}

function renderReports(data) {
  setText("reportSales", money(data.totalSales));
  setText("reportOrders", data.completedOrders);
  setText("reportAov", money(data.averageOrderValue));
  showMerchantRevenueChart(data.totalSales, data.merchants);

  let rows = "";
  for (const o of data.orders) {
    rows += "<tr>" +
      "<td><strong>ORD-" + Number(o.id) + "</strong></td>" +
      "<td>" + escapeHTML(o.customer) + "</td>" +
      "<td>" + escapeHTML(o.seller) + "</td>" +
      "<td>" + escapeHTML(o.date) + "</td>" +
      "<td><strong>" + money(o.amount) + "</strong></td>" +
      "<td>" + escapeHTML(o.paymentStatus) + "</td>" +
      "</tr>";
  }
  document.getElementById("reportOrdersTable").innerHTML =
    rows || "<tr><td colspan='6' class='empty-cell'>No order records available.</td></tr>";
}

function showMerchantRevenueChart(totalSales, merchants) {
  const maxRevenue = totalSales || 1;
  let html = "";
  for (const m of merchants) {
    const percent = Math.round((m.revenue / maxRevenue) * 100);
    html += "<div class='bar-item'>" +
      "<div class='bar-header'>" +
        "<span>" + escapeHTML(m.name) + "</span>" +
        "<span class='primary-text'>" + money(m.revenue) + " (" + percent + "%)</span>" +
      "</div>" +
      "<div class='bar-track'>" +
        "<div class='bar-fill' style='width: " + percent + "%;'></div>" +
      "</div>" +
      "</div>";
  }
  document.getElementById("merchantRevenueChart").innerHTML = html || "<p class='empty-cell'>No paid order revenue available.</p>";
}

// SAVED REPORT CRUD
function showSavedReports() {
  managerRequest("GET", "saved-reports.php", null, renderSavedReports);
}

function renderSavedReports(savedReports) {
  let rows = "";
  for (const report of savedReports) {
    rows += "<tr>" +
      "<td><strong>RPT-" + Number(report.id) + "</strong></td>" +
      "<td>" + escapeHTML(report.name) + "</td>" +
      "<td>" + escapeHTML(report.type) + "</td>" +
      "<td>" + escapeHTML(report.period) + "</td>" +
      "<td>" + escapeHTML(report.notes) + "</td>" +
      "<td>" +
        "<button type='button' class='btn outline small btn-gap' name='edit' value='" + Number(report.id) + "'>Edit</button>" +
        "<button type='button' class='btn danger small' name='delete' value='" + Number(report.id) + "'>Delete</button>" +
      "</td>" +
      "</tr>";
  }
  document.getElementById("savedReportsTable").innerHTML =
    rows || "<tr><td colspan='6' class='empty-cell'>No saved reports available.</td></tr>";
}

function openReportForm(id) {
  editingReportId = id;
  clearErrors(["savedReportNameError", "savedReportPeriodError"]);

  if (id === "") {
    setText("reportLegend", "Create Saved Report");
    setValue("savedReportName", "");
    setValue("savedReportType", "Sales");
    setValue("savedReportPeriod", "");
    setValue("savedReportNotes", "");
  } else {
    managerRequest("GET", "saved-reports.php?id=" + encodeURIComponent(id), null, function (report) {
      if (editingReportId !== id || currentSection !== "reports") return;
      setText("reportLegend", "Edit Saved Report (RPT-" + report.id + ")");
      setValue("savedReportName", report.name);
      setValue("savedReportType", report.type);
      setValue("savedReportPeriod", report.period);
      setValue("savedReportNotes", report.notes);
      openModal("reportModal");
    });
    return;
  }
  openModal("reportModal");
}

function saveReport() {
  clearErrors(["savedReportNameError", "savedReportPeriodError"]);
  const name = getValue("savedReportName").trim();
  const type = getValue("savedReportType");
  const period = getValue("savedReportPeriod").trim();
  const notes = getValue("savedReportNotes").trim();
  let valid = true;

  if (name === "") {
    showError("savedReportNameError", "Report name must be filled out");
    valid = false;
  }
  if (period === "") {
    showError("savedReportPeriodError", "Report period must be filled out");
    valid = false;
  }
  if (!valid) return;

  saveRecord("reportForm", "reportModal", "saved-reports.php", editingReportId,
    { name, type, period, notes }, "Saved report", showSavedReports);
}

function deleteReport(id) {
  deleteRecord("saved-reports.php", id, "Saved report RPT-" + id, showSavedReports);
}

function csvCell(value) {
  const text = String(value);
  const safeText = /^[\s]*[=+\-@]/.test(text) ? "'" + text : text;
  return '"' + safeText.replace(/"/g, '""') + '"';
}

function downloadCSV() {
  managerRequest("GET", "analytics.php", null, function (data) {
    let csv = "\uFEFFOrder ID,Customer,Merchant,Date,Amount (BDT),Payment Status,Order Status\r\n";
    for (const order of data.orders) {
      const fields = ["ORD-" + order.id, order.customer, order.seller, order.date,
        order.amount, order.paymentStatus, order.orderStatus];
      csv += fields.map(csvCell).join(",") + "\r\n";
    }

    const blob = new Blob([csv], { type: "text/csv;charset=utf-8" });
    const url = URL.createObjectURL(blob);
    const link = document.createElement("a");
    link.href = url;
    link.download = "NovaCart_Manager_Performance_Report.csv";
    document.body.appendChild(link);
    link.click();
    link.remove();
    setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    showMessage("Performance report downloaded.");
  });
}

// 5. MY PROFILE, PHOTO & CHANGE PASSWORD
function showProfile() {
  managerRequest("GET", "profile.php", null, renderProfile);
  showProfileRecords();
}

function renderProfile(data) {
  if (profile.photo.split("?")[0] !== data.photo) {
    data.photo = data.photo ? data.photo + "?v=" + Date.now() : "";
  } else {
    data.photo = profile.photo;
  }
  profile = data;
  syncManagerHeaderAndPhoto();
  setValue("profileName", profile.name);
  setValue("profileEmail", profile.email);
  setValue("profilePhone", profile.phone);
  setValue("profileDept", profile.department);
}

function changePhoto(event) {
  const file = event.target.files[0];
  if (!file) return;
  if (!["image/jpeg", "image/png"].includes(file.type) || file.size > 2 * 1024 * 1024) {
    setText("photoError", "Choose a JPEG or PNG image up to 2 MB.");
    setValue("photoInput", "");
    return;
  }
  const data = new FormData();
  data.append("photo", file);
  savePhoto("POST", data);
}

function savePhoto(method, data) {
  const changeButton = document.getElementById("changePhotoBtn");
  const removeButton = document.getElementById("removePhotoBtn");
  if (changeButton.disabled || removeButton.disabled) return;
  changeButton.disabled = removeButton.disabled = true;
  setText("photoError", "");

  function finish() {
    changeButton.disabled = removeButton.disabled = false;
    setValue("photoInput", "");
  }

  managerRequest(method, "profile-photo.php", data, function (response) {
    profile.photo = response ? response.photo + "?v=" + Date.now() : "";
    syncManagerHeaderAndPhoto();
    showMessage(response ? "Profile photo saved." : "Profile photo removed.");
    finish();
  }, function (message) {
    setText("photoError", message);
    finish();
  });
}

function removePhoto() {
  if (!profile.photo || !confirm("Remove your profile photo?")) return;
  savePhoto("DELETE", null);
}

function saveProfile() {
  clearErrors(["profileNameError", "profilePhoneError", "profileDeptError"]);
  const name = getValue("profileName").trim();
  const phone = getValue("profilePhone").trim();
  const dept = getValue("profileDept").trim();
  let valid = true;

  if (name === "") {
    showError("profileNameError", "Full name must be filled out");
    valid = false;
  }
  if (phone === "") {
    showError("profilePhoneError", "Mobile contact must be filled out");
    valid = false;
  }
  if (dept === "") {
    showError("profileDeptError", "Department must be filled out");
    valid = false;
  }
  if (!valid) return;

  sendForm("profileForm", "PUT", "profile.php", { name, phone, department: dept }, function (data) {
    renderProfile(data);
    showMessage("Profile updated.");
  });
}

// ADDITIONAL PROFILE RECORD CRUD
function showProfileRecords() {
  managerRequest("GET", "profile-records.php", null, renderProfileRecords);
}

function renderProfileRecords(profileRecords) {
  let rows = "";
  for (const record of profileRecords) {
    rows += "<tr>" +
      "<td><strong>PRF-" + Number(record.id) + "</strong></td>" +
      "<td>" + escapeHTML(record.type) + "</td>" +
      "<td>" + escapeHTML(record.label) + "</td>" +
      "<td>" + escapeHTML(record.value) + "</td>" +
      "<td>" +
        "<button type='button' class='btn outline small btn-gap' name='edit' value='" + Number(record.id) + "'>Edit</button>" +
        "<button type='button' class='btn danger small' name='delete' value='" + Number(record.id) + "'>Delete</button>" +
      "</td>" +
      "</tr>";
  }
  document.getElementById("profileRecordsTable").innerHTML =
    rows || "<tr><td colspan='5' class='empty-cell'>No additional profile records available.</td></tr>";
}

function openProfileRecordForm(id) {
  editingProfileRecordId = id;
  clearErrors(["profileRecordLabelError", "profileRecordValueError"]);

  if (id === "") {
    setText("profileRecordLegend", "Create Profile Record");
    setValue("profileRecordType", "Contact");
    setValue("profileRecordLabel", "");
    setValue("profileRecordValue", "");
  } else {
    managerRequest("GET", "profile-records.php?id=" + encodeURIComponent(id), null, function (record) {
      if (editingProfileRecordId !== id || currentSection !== "profile") return;
      setText("profileRecordLegend", "Edit Profile Record (PRF-" + record.id + ")");
      setValue("profileRecordType", record.type);
      setValue("profileRecordLabel", record.label);
      setValue("profileRecordValue", record.value);
      openModal("profileRecordModal");
    });
    return;
  }
  openModal("profileRecordModal");
}

function saveProfileRecord() {
  clearErrors(["profileRecordLabelError", "profileRecordValueError"]);
  const type = getValue("profileRecordType");
  const label = getValue("profileRecordLabel").trim();
  const value = getValue("profileRecordValue").trim();
  let valid = true;

  if (label === "") {
    showError("profileRecordLabelError", "Label must be filled out");
    valid = false;
  }
  if (value === "") {
    showError("profileRecordValueError", "Value must be filled out");
    valid = false;
  }
  if (!valid) return;

  saveRecord("profileRecordForm", "profileRecordModal", "profile-records.php", editingProfileRecordId,
    { type, label, value }, "Profile record", showProfileRecords);
}

function deleteProfileRecord(id) {
  deleteRecord("profile-records.php", id, "Profile record PRF-" + id, showProfileRecords);
}

function togglePasswords() {
  const type = document.getElementById("showPasswords").checked ? "text" : "password";
  ["oldPass", "newPass", "confirmPass"].forEach(function (id) {
    document.getElementById(id).type = type;
  });
}

function savePassword() {
  clearErrors(["oldPassError", "newPassError", "confirmPassError"]);
  const currentPassword = getValue("oldPass");
  const newPassword = getValue("newPass");
  const confirmPassword = getValue("confirmPass");
  let valid = true;

  if (currentPassword === "") {
    showError("oldPassError", "Enter your current password.");
    valid = false;
  }
  if (newPassword.length < 8 || !/[0-9]/.test(newPassword) || newPassword === currentPassword) {
    showError("newPassError", "Use at least 8 characters with a number and choose a different password.");
    valid = false;
  }
  if (confirmPassword !== newPassword) {
    showError("confirmPassError", "Passwords do not match.");
    valid = false;
  }
  if (!valid) return;

  sendForm("passwordForm", "PUT", "password.php", { currentPassword, newPassword, confirmPassword }, function () {
    document.getElementById("passwordForm").reset();
    togglePasswords();
    showMessage("Password updated.");
  });
}

// EVENTS (everything is connected with addEventListener)
function onClick(id, handler) {
  document.getElementById(id).addEventListener("click", handler);
}

function onSubmit(id, handler) {
  document.getElementById(id).addEventListener("submit", function (event) {
    event.preventDefault();
    handler();
  });
}

// Sidebar and top bar
sectionNames.forEach(function (name) {
  onClick("menu-" + name, function () {
    showSection(name);
  });
});

onClick("logoutBtn", logOut);
onClick("menuLogout", logOut);
onClick("profileButton", toggleProfile);
onClick("myProfileBtn", function () {
  showSection("profile");
});
onClick("changePasswordBtn", goToChangePassword);
document.getElementById("showPasswords").addEventListener("change", togglePasswords);

// Profile Photo Change, Remove & Fallback
onClick("changePhotoBtn", function () {
  document.getElementById("photoInput").click();
});
document.getElementById("photoInput").addEventListener("change", changePhoto);
onClick("removePhotoBtn", removePhoto);

document.getElementById("profilePhoto").addEventListener("error", function () {
  hide("profilePhoto");
  show("profileInitial");
});

document.getElementById("topbarAvatarImg").addEventListener("error", function () {
  hide("topbarAvatarImg");
  document.getElementById("avatarInitials").style.display = "inline-block";
});

// Dashboard CRUD buttons
onClick("addTaskBtn", function () {
  openTaskForm("");
});
onClick("dashManageCampaignsBtn", function () {
  showSection("campaigns");
});
onClick("dashViewOrdersBtn", function () {
  showSection("monitoring");
});
onSubmit("taskForm", saveTask);

// Campaign search, filter tabs & modal buttons
document.getElementById("searchCampaign").addEventListener("input", function () {
  clearTimeout(campaignSearchTimer);
  campaignSearchTimer = setTimeout(showCampaigns, 200);
});
document.querySelectorAll("#campaignTabs button").forEach(function (tab) {
  tab.addEventListener("click", function () {
    filterCampaigns(tab.value);
  });
});
onClick("addCampaignBtn", function () {
  openCampaignForm("");
});
onClick("cancelCampaignBtn", function () {
  closeModal("campaignModal");
});
onSubmit("campaignForm", saveCampaign);

// Order and complaint CRUD buttons
onClick("addOrderBtn", function () {
  openOrderForm("");
});
onClick("cancelOrderBtn", function () {
  closeModal("orderModal");
});
onSubmit("orderForm", saveOrder);

onClick("addComplaintBtn", function () {
  openArbitrateForm("");
});
onClick("cancelArbitrateBtn", function () {
  closeModal("arbitrateModal");
});
onSubmit("arbitrateForm", saveArbitration);

// Reports CRUD buttons
onClick("addReportBtn", function () {
  openReportForm("");
});
onClick("cancelReportBtn", function () {
  closeModal("reportModal");
});
onSubmit("reportForm", saveReport);
onClick("downloadCsvBtn", downloadCSV);

// Profile CRUD buttons
onClick("addProfileRecordBtn", function () {
  openProfileRecordForm("");
});
onClick("cancelProfileRecordBtn", function () {
  closeModal("profileRecordModal");
});
onSubmit("profileRecordForm", saveProfileRecord);
onSubmit("profileForm", saveProfile);
onSubmit("passwordForm", savePassword);

// Modal close buttons and Escape key
document.querySelectorAll(".close").forEach(function (button) {
  button.addEventListener("click", closeAllModals);
});
document.addEventListener("keydown", function (event) {
  if (event.key === "Escape") closeAllModals();
});

// Table event listeners
function listenToTable(bodyId, actions) {
  document.getElementById(bodyId).addEventListener("click", function (event) {
    const button = event.target.closest("button");
    if (button && actions[button.name]) {
      actions[button.name](button.value);
    }
  });
}

listenToTable("taskTableBody", {
  edit: openTaskForm,
  delete: deleteTask
});

listenToTable("campaignTableBody", {
  edit: openCampaignForm,
  delete: deleteCampaign
});

listenToTable("promotionRequestBody", {
  approve: function (id) { reviewPromotion(id, "Approved"); },
  reject: function (id) { reviewPromotion(id, "Rejected"); }
});

listenToTable("ordersTable", {
  edit: openOrderForm,
  delete: deleteOrder
});

listenToTable("complaintsTable", {
  resolve: openArbitrateForm,
  edit: openArbitrateForm,
  delete: deleteComplaint
});

listenToTable("savedReportsTable", {
  edit: openReportForm,
  delete: deleteReport
});

listenToTable("profileRecordsTable", {
  edit: openProfileRecordForm,
  delete: deleteProfileRecord
});

document.getElementById("ordersTable").addEventListener("change", function (event) {
  const select = event.target;
  if (select.tagName === "SELECT") {
    updateOrderStatus(select);
  }
});

// START THE PAGE
showSection("dashboard");
managerRequest("GET", "profile.php", null, renderProfile);
