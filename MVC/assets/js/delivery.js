//Status keys and the labels shown on screen

const STATUS = {
  'assigned': 'Assigned',
  'picked-up': 'Picked Up',
  'out-for-delivery': 'Out for Delivery',
  'delivered': 'Delivered',
  'failed': 'Failed Delivery'
};

//Allowed status changes

const NEXT_STATUS = {
  'assigned': ['picked-up', 'failed'],
  'picked-up': ['out-for-delivery', 'failed'],
  'out-for-delivery': ['delivered', 'failed'],
  'delivered': [],
  'failed': ['picked-up']
};

//validation
function validateIssue({ orderId, type, description }) {
  const errors = {};
  const text = description.trim();

  if (orderId === '') errors.orderId = 'Select the order this issue is about.';
  if (type === '') errors.type = 'Select an issue type.';

  if (text === '') {
    errors.description = 'Describe the problem.';
  } else if (text.length < 10) {
    errors.description = 'Description must be at least 10 characters.';
  } else if (text.length > 300) {
    errors.description = 'Description must be 300 characters or fewer.';
  }

  return errors;
}


//Returns an error message, or an empty string when valid
function validateFailReason(reason) {
  return reason === '' ? 'Select a reason for the failed delivery.' : '';
}

//An order is "active" while it can still move to another status
const isActive = order => NEXT_STATUS[order.status].length > 0;

const isToday = iso => new Date(iso).toDateString() === new Date().toDateString();

function getStats(orders, issues) {
  let today = 0;
  let completed = 0;
  let inProgress = 0;

  for (const order of orders) {
    if (isToday(order.assignedAt)) {
      today++;
      if (order.status === 'delivered') completed++;
      if (order.status === 'picked-up' || order.status === 'out-for-delivery') inProgress++;
    }
  }

  return {
    today: today,
    completed: completed,
    inProgress: inProgress,
    issues: issues.length
  };
}


//Search by order ID, customer or address, and filter by status
function filterOrders(orders, search, status) {
  const term = search.trim().toLowerCase();
  const results = [];
  for (const order of orders) {
    const matchesStatus = status === 'all' || order.status === status;
    const matchesText = term === '' ||
      (order.id + ' ' + order.customer + ' ' + order.address).toLowerCase().includes(term);
    if (matchesStatus && matchesText) results.push(order);
  }
  return results;
}

//Delivered orders from the last N days, newest first
function getHistory(orders, days) {
  const cutoff = Date.now() - days * 86400000;
  const history = [];

  for (const order of orders) {
    if (order.status === 'delivered' && new Date(order.times.delivered).getTime() >= cutoff) {
      history.push(order);
    }
  }

  for (let i = 0; i < history.length; i++) {
    for (let j = i + 1; j < history.length; j++) {
      const firstTime = new Date(history[i].times.delivered).getTime();
      const secondTime = new Date(history[j].times.delivered).getTime();
      if (secondTime > firstTime) {
        const temporary = history[i];
        history[i] = history[j];
        history[j] = temporary;
      }
    }
  }

  return history;
}


//Stops data from being read as HTML
const escapeHtml = value => String(value).replace(/[&<>"']/g, ch => (
  { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]
));

const statusBadge = status => '<span class="status status-' + status + '">' + STATUS[status] + '</span>';

const formatDateTime = iso => new Date(iso).toLocaleString('en-GB', {
  day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit'
});
const formatDate = iso => new Date(iso).toLocaleDateString('en-GB', {
  day: 'numeric', month: 'short', year: 'numeric'
});

//Top bar and stats 
function renderProfile(name) {
  document.getElementById('partnerName').textContent = name;
  document.getElementById('profileName').textContent = name;
  document.getElementById('sidebarName').textContent = name;
  const avatar = document.getElementById('avatar');
  if (!avatar.style.backgroundImage || avatar.style.backgroundImage === 'none') avatar.textContent = name.charAt(0).toUpperCase();
}

function renderStats(stats, activeCount) {
  document.getElementById('statToday').textContent = stats.today;
  document.getElementById('statCompleted').textContent = stats.completed;
  document.getElementById('statProgress').textContent = stats.inProgress;
  document.getElementById('statIssues').textContent = stats.issues;
  document.getElementById('notifCount').textContent = activeCount;
  document.getElementById('notifCount').hidden = activeCount === 0;
}

//Deliveries table 
function renderDeliveries(list, selectedId) {
  if (list.length === 0) {
    document.getElementById('deliveriesBody').innerHTML = '<tr><td colspan="6" class="empty-row">No deliveries match your search.</td></tr>';
    return;
  }
  let rows = '';
  for (const order of list) {
    rows += '<tr id="deliveryRow-' + escapeHtml(order.id) + '" class="' + (order.id === selectedId ? 'selected' : '') + '">' +
      '<td>#' + escapeHtml(order.id) + '</td>' +
      '<td>' + escapeHtml(order.customer) + '</td>' +
      '<td>' + escapeHtml(order.address) + '</td>' +
      '<td>' + escapeHtml(order.instructions) + '</td>' +
      '<td>' + statusBadge(order.status) + '</td>' +
      '<td>' + (isActive(order)
        ? '<button type="button" class="btn btn-primary btn-small update-action">Update Status</button>'
        : '<button type="button" class="btn btn-outline btn-small view-action">View Details</button>') +
      (order.orderId ? '' : ' <button type="button" class="btn btn-outline btn-small edit-delivery-action">Edit</button>' +
        ' <button type="button" class="btn btn-danger btn-small delete-delivery-action">Delete</button>') +
      '</td></tr>';
  }
  document.getElementById('deliveriesBody').innerHTML = rows;
}

function renderTableInfo(total, from, to) {
  document.getElementById('tableInfo').textContent = total === 0
    ? 'Showing 0 deliveries'
    : 'Showing ' + (from + 1) + '\u2013' + to + ' of ' + total + ' deliveries';
}

function renderPagination(pages, current) {
  let html = '<li><button type="button" class="page-btn" value="prev" aria-label="Previous page" ' + (current === 1 ? 'disabled' : '') + '>&laquo;</button></li>';
  for (let p = 1; p <= pages; p++) {
    html += '<li><button type="button" class="page-btn ' + (p === current ? 'active' : '') + '" value="' + p + '">' + p + '</button></li>';
  }
  html += '<li><button type="button" class="page-btn" value="next" aria-label="Next page" ' + (current === pages ? 'disabled' : '') + '>&raquo;</button></li>';
  document.getElementById('pagination').innerHTML = html;
}

//Update status panel 
const TIMELINE_STEPS = ['picked-up', 'out-for-delivery', 'delivered', 'failed'];

function detailsHtml(order) {
  const cash = order.cod ? 'Tk ' + order.cod.toLocaleString('en-US') : 'No cash to collect';
  return '<dl class="details-list">' +
    '<dt>Customer</dt><dd>' + escapeHtml(order.customer) + '</dd>' +
    '<dt>Phone</dt><dd>' + escapeHtml(order.phone) + '</dd>' +
    '<dt>Address</dt><dd>' + escapeHtml(order.address) + '</dd>' +
    '<dt>Instructions</dt><dd>' + escapeHtml(order.instructions) + '</dd>' +
    '<dt>Cash to collect</dt><dd>' + cash + '</dd>' +
    '<dt>Status</dt><dd>' + statusBadge(order.status) + '</dd>' +
    (order.failReason ? '<dt>Failure reason</dt><dd>' + escapeHtml(order.failReason) + '</dd>' : '') +
    '</dl>';
}

function renderSelectedDetails(order) {
  document.getElementById('selectedOrder').textContent = 'Order #' + order.id;

  let timeline = '';
  for (const step of TIMELINE_STEPS) {
    const time = order.times[step];
    let cls = 'timeline-step';
    if (order.status === step) cls += step === 'failed' ? ' current failed' : ' current';
    else if (time) cls += ' done';
    timeline += '<li class="' + cls + '"><strong>' + STATUS[step] + '</strong>' + (time ? '<small>' + formatDateTime(time) + '</small>' : '') + '</li>';
  }
  document.getElementById('timeline').innerHTML = timeline;

  document.getElementById('deliveryInfo').innerHTML = '<h3 class="card-heading">Delivery Details</h3>' + detailsHtml(order);

  
  // Only the allowed next statuses stay enabled
  const statusButtons = [
    { id: 'statusPickedUp', status: 'picked-up' },
    { id: 'statusOutForDelivery', status: 'out-for-delivery' },
    { id: 'statusDelivered', status: 'delivered' },
    { id: 'statusFailed', status: 'failed' }
  ];
  for (const item of statusButtons) {
    document.getElementById(item.id).disabled = !NEXT_STATUS[order.status].includes(item.status);
  }
  toggleFailBox(false);
}

function toggleFailBox(show) {
  document.getElementById('failBox').hidden = !show;
  if (!show) {
    document.getElementById('failReason').value = '';
    setError('failReason', '');
  }
}

//History and report form 
function renderHistory(list) {
  if (list.length === 0) {
    document.getElementById('historyBody').innerHTML = '<tr><td colspan="5" class="empty-row">No deliveries in this period.</td></tr>';
    return;
  }
  let rows = '';
  for (const order of list) {
    rows += '<tr id="historyRow-' + escapeHtml(order.id) + '">' +
      '<td>#' + escapeHtml(order.id) + '</td>' +
      '<td>' + escapeHtml(order.customer) + '</td>' +
      '<td>' + statusBadge(order.status) + '</td>' +
      '<td>' + formatDate(order.times.delivered) + '</td>' +
      '<td><button type="button" class="btn btn-outline btn-small view-action">View</button></td>' +
      '</tr>';
  }
  document.getElementById('historyBody').innerHTML = rows;
}

function fillOrderSelect(orders) {
  const select = document.getElementById('issueOrder');
  const current = select.value;
  let options = '<option value="">Select an order</option>';
  for (const order of orders) {
    options += '<option value="' + escapeHtml(order.id) + '">#' + escapeHtml(order.id) + ' - ' + escapeHtml(order.customer) + '</option>';
  }
  select.innerHTML = options;
  select.value = current;
}

function showTab(name) {
  document.querySelectorAll('.tab').forEach(tab => {
    const on = tab.id === (name === 'history' ? 'historyTab' : 'reportTab');
    tab.classList.toggle('active', on);
    tab.setAttribute('aria-selected', String(on));
  });
  document.getElementById('historyPanel').hidden = name !== 'history';
  document.getElementById('reportPanel').hidden = name !== 'report';
}

//Messages, errors, dialog 
function setError(fieldId, message = '') {
  document.getElementById(fieldId + 'Error').textContent = message;
  document.getElementById(fieldId).classList.toggle('invalid', message !== '');
}

let toastTimer;
function showToast(message, type = 'success') {
  const toast = document.getElementById('toast');
  toast.textContent = message;
  toast.className = 'toast ' + (type === 'error' ? 'toast-error' : '');
  toast.hidden = false;
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => { toast.hidden = true; }, 3500);
}

function openDetails(order) {
  document.getElementById('detailsTitle').textContent = 'Order #' + order.id;
  document.getElementById('detailsContent').innerHTML = detailsHtml(order);
  document.getElementById('detailsDialog').showModal();
}


//dashboard and status
const PER_PAGE = 4;

const state = {
  orders: [],
  issues: [],
  selectedId: null,
  search: '',
  status: 'all',
  page: 1,
  historyDays: 30
};
let editingDeliveryId = null;
let editingIssueId = null;


function selectedOrder() {
  for (const order of state.orders) {
    if (order.id === state.selectedId) return order;
  }
  return null;
}

function findOrder(id) {
  for (const order of state.orders) {
    if (order.id === id) return order;
  }
  return null;
}

function findIssue(id) {
  for (const issue of state.issues) {
    if (issue.id === id) return issue;
  }
  return null;
}

function init() {
  loadData();
  bindEvents();
}

function loadData() {
  deliveryRequest("GET", "overview.php", null, function (data) {
    renderProfile(data.name);
    state.orders = [];
    for (const row of data.deliveries) {
      const times = { "picked-up": row.pickedUp, "out-for-delivery": row.outForDelivery, delivered: row.delivered, failed: row.failed };
      state.orders.push({
        id: row.orderId ? "ORD-" + row.orderId : "DEL-" + row.id,
        recordId: Number(row.id), orderId: row.orderId, customer: row.customer, phone: row.phone,
        address: row.address, instructions: row.instructions, cod: Number(row.cod),
        status: row.status === "pending" ? "assigned" : row.status, assignedAt: row.assigned,
        times: times, failReason: row.failReason
      });
    }
    state.issues = [];
    for (const row of data.issues) {
      const order = state.orders.find(function (item) { return item.recordId === Number(row.deliveryId); });
      if (order) state.issues.push({ id: "ISS-" + row.id, recordId: Number(row.id),
        orderId: order.id, type: row.type, description: row.description, reportedAt: row.date });
    }
    if (!selectedOrder()) selectFirstDelivery();
    renderAll();
  });
}

function deliveryRequest(method, file, data, done, failure) {
  roleRequest("delivery", method, file, data, done, failure || function (message) { showToast(message, "error"); });
}

function selectFirstDelivery() {
  let first = null;
  for (const order of state.orders) {
    if (isActive(order)) {
      first = order;
      break;
    }
  }
  if (!first) first = state.orders[0];
  state.selectedId = first ? first.id : null;
}

function openDeliveryForm(id) {
  const form = document.getElementById('deliveryForm');
  form.reset();
  editingDeliveryId = id || null;

  setError('deliveryCustomer', '');
  setError('deliveryPhone', '');
  setError('deliveryAddress', '');
  setError('deliveryCod', '');

  if (editingDeliveryId) {
    const order = findOrder(editingDeliveryId);
    if (!order) return;

    document.getElementById('deliveryFormTitle').textContent = 'Edit Delivery';
    document.getElementById('deliveryCustomer').value = order.customer;
    document.getElementById('deliveryPhone').value = order.phone;
    document.getElementById('deliveryAddress').value = order.address;
    document.getElementById('deliveryInstructions').value = order.instructions;
    document.getElementById('deliveryCod').value = order.cod;
    document.getElementById('saveDeliveryBtn').textContent = 'Save Changes';
  } else {
    document.getElementById('deliveryFormTitle').textContent = 'Add Delivery';
    document.getElementById('deliveryCod').value = '0';
    document.getElementById('saveDeliveryBtn').textContent = 'Save Delivery';
  }

  document.getElementById('deliveryFormDialog').showModal();
}

function saveDelivery(event) {
  event.preventDefault();
  const button = document.getElementById("saveDeliveryBtn");
  if (button.disabled) return;
  const order = editingDeliveryId ? findOrder(editingDeliveryId) : null;
  const file = order ? "deliveries.php?id=" + order.recordId : "deliveries.php";
  const data = {
    customer: document.getElementById("deliveryCustomer").value, phone: document.getElementById("deliveryPhone").value,
    address: document.getElementById("deliveryAddress").value, instructions: document.getElementById("deliveryInstructions").value,
    cod: document.getElementById("deliveryCod").value
  };
  button.disabled = true;
  deliveryRequest(order ? "PUT" : "POST", file, data, function (row) {
    button.disabled = false;
    editingDeliveryId = null;
    document.getElementById("deliveryFormDialog").close();
    state.selectedId = order ? order.id : "DEL-" + row.id;
    loadData();
    showToast("Delivery saved.");
  }, function (message) {
    button.disabled = false;
    setError("deliveryCustomer", message);
  });
}

function deleteDelivery(id) {
  const order = findOrder(id);
  if (!order || !confirm("Delete this manual delivery and its issue reports?")) return;
  deliveryRequest("DELETE", "deliveries.php?id=" + order.recordId, null, function () {
    if (state.selectedId === id) state.selectedId = null;
    loadData();
    showToast("Delivery deleted.");
  });
}

//Rendering 
function renderAll() {
  let activeCount = 0;
  for (const order of state.orders) {
    if (isActive(order)) activeCount++;
  }
  renderStats(getStats(state.orders, state.issues), activeCount);
  renderTable();
  renderSelected();
  renderHistory(getHistory(state.orders, state.historyDays));
  fillOrderSelect(state.orders);
  renderIssues(state.issues);
}

function renderIssues(issues) {
  if (issues.length === 0) {
    document.getElementById('issuesBody').innerHTML = '<tr><td colspan="6" class="empty-row">No issues have been reported.</td></tr>';
    return;
  }

  let rows = '';
  for (const issue of issues) {
    rows += '<tr id="issueRow-' + escapeHtml(issue.id) + '">' +
      '<td>' + escapeHtml(issue.id) + '</td>' +
      '<td>#' + escapeHtml(issue.orderId) + '</td>' +
      '<td>' + escapeHtml(issue.type) + '</td>' +
      '<td>' + escapeHtml(issue.description) + '</td>' +
      '<td>' + formatDateTime(issue.reportedAt) + '</td>' +
      '<td><button type="button" class="btn btn-outline btn-small edit-issue-action">Edit</button> ' +
      '<button type="button" class="btn btn-danger btn-small delete-issue-action">Delete</button></td>' +
      '</tr>';
  }
  document.getElementById('issuesBody').innerHTML = rows;
}

function renderTable() {
  const list = filterOrders(state.orders, state.search, state.status);
  const pages = Math.max(1, Math.ceil(list.length / PER_PAGE));
  state.page = Math.min(Math.max(state.page, 1), pages);

  const start = (state.page - 1) * PER_PAGE;
  const end = Math.min(start + PER_PAGE, list.length);

  const pageOrders = [];
  for (let i = start; i < end; i++) {
    pageOrders.push(list[i]);
  }
  renderDeliveries(pageOrders, state.selectedId);
  renderTableInfo(list.length, start, end);
  renderPagination(pages, state.page);
}

function renderSelected() {
  const order = selectedOrder();
  if (order) {
    renderSelectedDetails(order);
    return;
  }

  document.getElementById('selectedOrder').textContent = 'No delivery selected';
  document.getElementById('timeline').innerHTML = '';
  document.getElementById('deliveryInfo').innerHTML = '';
  document.getElementById('statusPickedUp').disabled = true;
  document.getElementById('statusOutForDelivery').disabled = true;
  document.getElementById('statusDelivered').disabled = true;
  document.getElementById('statusFailed').disabled = true;
  toggleFailBox(false);
}

//Actions 
function updateDeliveryStatus(status, reason) {
  const order = selectedOrder();
  if (!order) return;
  deliveryRequest("PATCH", "deliveries.php?id=" + order.recordId, { status: status, reason: reason }, function () {
    loadData();
    showToast("Delivery status updated.");
  });
}

function changeStatus(status) {
  if (status === "failed") {
    toggleFailBox(true);
    return;
  }
  updateDeliveryStatus(status, "");
}

function confirmFailed() {
  const reason = document.getElementById("failReason").value;
  const message = validateFailReason(reason);
  setError("failReason", message);
  if (!message) updateDeliveryStatus("failed", reason);
}

function submitIssue(event) {
  event.preventDefault();
  const issue = editingIssueId ? findIssue(editingIssueId) : null;
  const order = findOrder(document.getElementById("issueOrder").value);
  const data = {
    orderId: order ? order.id : "", type: document.getElementById("issueType").value,
    description: document.getElementById("issueDescription").value
  };
  const errors = validateIssue(data);
  setError("issueOrder", errors.orderId);
  setError("issueType", errors.type);
  setError("issueDescription", errors.description);
  if (Object.keys(errors).length > 0) return;
  const button = document.getElementById("issueSubmitBtn");
  if (button.disabled) return;
  button.disabled = true;
  data.deliveryId = order.recordId;
  deliveryRequest(issue ? "PUT" : "POST", "issues.php" + (issue ? "?id=" + issue.recordId : ""), data, function () {
    button.disabled = false;
    resetIssueForm();
    loadData();
    showToast("Issue report saved.");
  }, function (message) {
    button.disabled = false;
    setError("issueDescription", message);
  });
}

function resetIssueForm() {
  editingIssueId = null;
  document.getElementById('reportForm').reset();
  document.getElementById('issueFormTitle').textContent = 'Report an Issue';
  document.getElementById('issueSubmitBtn').textContent = 'Submit Report';
  document.getElementById('cancelIssueEditBtn').hidden = true;
  setError('issueOrder', '');
  setError('issueType', '');
  setError('issueDescription', '');
}

function editIssue(id) {
  const issue = findIssue(id);
  if (!issue) return;

  editingIssueId = issue.id;
  document.getElementById('issueOrder').value = issue.orderId;
  document.getElementById('issueType').value = issue.type;
  document.getElementById('issueDescription').value = issue.description;
  document.getElementById('issueFormTitle').textContent = 'Edit Issue Report';
  document.getElementById('issueSubmitBtn').textContent = 'Save Changes';
  document.getElementById('cancelIssueEditBtn').hidden = false;
  setError('issueOrder', '');
  setError('issueType', '');
  setError('issueDescription', '');
  showTab('report');
}

function deleteIssue(id) {
  const issue = findIssue(id);
  if (!issue || !confirm("Delete this issue report?")) return;
  deliveryRequest("DELETE", "issues.php?id=" + issue.recordId, null, function () {
    if (editingIssueId === id) resetIssueForm();
    loadData();
    showToast("Issue report deleted.");
  });
}

//Events 
function bindEvents() {
  // Search and filter
  document.getElementById('searchInput').addEventListener('input', e => {
    state.search = e.target.value;
    state.page = 1;
    renderTable();
  });
  document.getElementById('statusFilter').addEventListener('change', e => {
    state.status = e.target.value;
    state.page = 1;
    renderTable();
  });

  //Deliveries table buttons
  document.getElementById('deliveriesBody').addEventListener('click', e => {
    const btn = e.target.closest('button.update-action, button.view-action, button.edit-delivery-action, button.delete-delivery-action');
    if (!btn) return;
    const id = btn.closest('tr').id.replace('deliveryRow-', '');

    if (btn.classList.contains('edit-delivery-action')) {
      openDeliveryForm(id);
    } else if (btn.classList.contains('delete-delivery-action')) {
      deleteDelivery(id);
    } else if (btn.classList.contains('update-action')) {
      state.selectedId = id;
      renderTable();
      renderSelected();
      document.getElementById('updateSection').scrollIntoView({ behavior: 'smooth' });
    } else {
      openDetails(findOrder(id));
    }
  });

  //Pagination
  document.getElementById('pagination').addEventListener('click', e => {
    const btn = e.target.closest('button.page-btn');
    if (!btn) return;
    const value = btn.value;
    state.page = value === 'prev' ? state.page - 1 : value === 'next' ? state.page + 1 : Number(value);
    renderTable();
  });

  //Refresh
  document.getElementById('addDeliveryBtn').addEventListener('click', () => openDeliveryForm(null));
  document.getElementById('refreshBtn').addEventListener('click', () => {
    loadData();
    showToast('Deliveries refreshed.');
  });
  document.getElementById('deliveryForm').addEventListener('submit', saveDelivery);
  document.getElementById('cancelDeliveryBtn').addEventListener('click', () => {
    editingDeliveryId = null;
    document.getElementById('deliveryFormDialog').close();
  });
  for (const fieldId of ['deliveryCustomer', 'deliveryPhone', 'deliveryAddress', 'deliveryCod']) {
    document.getElementById(fieldId).addEventListener('input', () => setError(fieldId, ''));
  }

  //Status buttons
  document.getElementById('statusPickedUp').addEventListener('click', () => changeStatus('picked-up'));
  document.getElementById('statusOutForDelivery').addEventListener('click', () => changeStatus('out-for-delivery'));
  document.getElementById('statusDelivered').addEventListener('click', () => changeStatus('delivered'));
  document.getElementById('statusFailed').addEventListener('click', () => changeStatus('failed'));
  document.getElementById('confirmFailBtn').addEventListener('click', confirmFailed);

  //History
  document.getElementById('historyFilter').addEventListener('change', e => {
    state.historyDays = Number(e.target.value);
    renderHistory(getHistory(state.orders, state.historyDays));
  });
  document.getElementById('historyBody').addEventListener('click', e => {
    const btn = e.target.closest('button.view-action');
    if (btn) openDetails(findOrder(btn.closest('tr').id.replace('historyRow-', '')));
  });
  document.getElementById('issuesBody').addEventListener('click', e => {
    const btn = e.target.closest('button.edit-issue-action, button.delete-issue-action');
    if (!btn) return;
    const id = btn.closest('tr').id.replace('issueRow-', '');
    if (btn.classList.contains('edit-issue-action')) editIssue(id);
    else deleteIssue(id);
  });

  //Tabs and report form
  document.getElementById('historyTab').addEventListener('click', () => showTab('history'));
  document.getElementById('reportTab').addEventListener('click', () => showTab('report'));
  document.getElementById('goReportBtn').addEventListener('click', () => showTab('report'));
  document.getElementById('reportForm').addEventListener('submit', submitIssue);
  document.getElementById('cancelIssueEditBtn').addEventListener('click', resetIssueForm);

  //Clear a field's error as soon as the user fixes it
  ['issueOrder', 'issueType', 'issueDescription', 'failReason'].forEach(id => {
    document.getElementById(id).addEventListener('input', () => setError(id, ''));
  });

  //Sidebar navigation
  const navItems = ['navDeliveries', 'navHistory', 'navReport'];
  function setActiveNav(activeId) {
    for (const id of navItems) {
      document.getElementById(id).classList.toggle('active', id === activeId);
    }
    document.getElementById('sidebar').classList.remove('open');
  }
  document.getElementById('navDeliveries').addEventListener('click', () => setActiveNav('navDeliveries'));
  document.getElementById('navHistory').addEventListener('click', () => {
    setActiveNav('navHistory');
    showTab('history');
  });
  document.getElementById('navReport').addEventListener('click', () => {
    setActiveNav('navReport');
    showTab('report');
  });
  document.getElementById('menuToggle').addEventListener('click', () => document.getElementById('sidebar').classList.toggle('open'));

  //Notifications, dialog, logout
  document.getElementById('notifBtn').addEventListener('click', () => {
    deliveryRequest("GET", "notifications.php", null, function (rows) {
      const unread = rows.filter(function (note) { return note.status === "Unread"; });
      if (unread.length) {
        showToast(unread[0].message);
        deliveryRequest("PUT", "notifications.php?id=" + unread[0].id, { status: "Read" }, function () {});
      } else {
        showToast("No unread delivery notifications.");
      }
    });
  });
  document.getElementById('closeDialog').addEventListener('click', () => document.getElementById('detailsDialog').close());
  document.getElementById('logoutBtn').addEventListener('click', () => {
    document.getElementById("logoutForm").submit();
  });
}

function showDeliveryAccount(profile) {
  renderProfile(profile.name);
  document.getElementById("partnerFullName").value = profile.name;
  document.getElementById("partnerEmail").value = profile.email;
  document.getElementById("partnerPhone").value = profile.phone;
  document.getElementById("partnerVehicle").value = profile.vehicleType || "";
  document.getElementById("partnerArea").value = profile.deliveryArea || "";
  const avatar = document.getElementById("avatar");
  avatar.style.backgroundImage = profile.photo ? 'url("' + profile.photo + '?v=' + Date.now() + '")' : "none";
  avatar.style.backgroundSize = "cover";
  avatar.textContent = profile.photo ? "" : profile.name.charAt(0).toUpperCase();
  document.getElementById("removeDeliveryPhoto").disabled = !profile.photo;
}

function deliveryAccountMessage(message) {
  document.getElementById("deliveryAccountMessage").textContent = message;
}

function refreshDeliveryAccount() {
  deliveryRequest("GET", "profile.php", null, showDeliveryAccount, deliveryAccountMessage);
}

document.getElementById("navProfile").addEventListener("click", function () {
  document.getElementById("accountSection").hidden = false;
  document.getElementById("sidebar").classList.remove("open");
  refreshDeliveryAccount();
});
document.getElementById("deliveryProfileForm").addEventListener("submit", function (event) {
  event.preventDefault();
  const data = { name: document.getElementById("partnerFullName").value, email: document.getElementById("partnerEmail").value,
    phone: document.getElementById("partnerPhone").value, vehicleType: document.getElementById("partnerVehicle").value,
    deliveryArea: document.getElementById("partnerArea").value };
  deliveryRequest("PUT", "profile.php", data, function (profile) {
    showDeliveryAccount(profile);
    deliveryAccountMessage("Profile updated.");
  }, deliveryAccountMessage);
});
document.getElementById("deliveryPasswordForm").addEventListener("submit", function (event) {
  event.preventDefault();
  const form = this;
  const data = { currentPassword: document.getElementById("partnerCurrentPassword").value,
    newPassword: document.getElementById("partnerNewPassword").value,
    confirmPassword: document.getElementById("partnerConfirmPassword").value };
  deliveryRequest("PUT", "password.php", data, function () {
    form.reset();
    deliveryAccountMessage("Password updated.");
  }, deliveryAccountMessage);
});
document.getElementById("deliveryPhoto").addEventListener("change", function () {
  const file = this.files[0];
  if (!file) return;
  const data = new FormData();
  data.append("photo", file);
  this.value = "";
  deliveryRequest("POST", "profile-photo.php", data, function () {
    refreshDeliveryAccount();
    deliveryAccountMessage("Photo saved.");
  }, deliveryAccountMessage);
});
document.getElementById("removeDeliveryPhoto").addEventListener("click", function () {
  if (confirm("Remove your profile photo?")) {
    deliveryRequest("DELETE", "profile-photo.php", null, function () {
      refreshDeliveryAccount();
      deliveryAccountMessage("Photo removed.");
    }, deliveryAccountMessage);
  }
});
init();
refreshDeliveryAccount();
