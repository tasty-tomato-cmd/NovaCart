let sellerOrders = [];
let sellerNotes = [];
let sellerOrderId = 0;
let sellerNoteId = 0;
let dispatchId = 0;

function loadSellerOrders() {
  sellerRequest("GET", "orders.php", null, function (rows) {
    sellerOrders = rows;
    let html = "";
    let pending = 0;
    let completed = 0;
    const noteOrder = sellerElement("noteOrder");
    const selected = noteOrder.value;
    noteOrder.replaceChildren(new Option("Select order", ""));
    for (const order of rows) {
      const id = Number(order.id);
      const label = "ORD-" + id;
      noteOrder.add(new Option(label + " · " + order.customer, id));
      if (order.status === "Pending") pending++;
      if (order.status === "Delivered") completed++;
      let actions = "";
      if (order.kind === "Seller") {
        actions = sellerActions(id);
      } else if (order.kind === "Checkout") {
        if (order.status === "Pending") {
          actions = '<button type="button" class="edit-btn" data-confirm="' + id + '">Confirm Order</button>';
        } else if (order.status === "Processing") {
          actions = '<button type="button" class="edit-btn" data-dispatch="' + id + '">Assign &amp; Dispatch</button>';
        }
        if (order.status === "Pending" || order.status === "Processing") {
          actions += ' <button type="button" class="delete-btn" data-cancel="' + id + '">Cancel</button>';
        }
      }
      html += "<tr><td><strong>" + label + "</strong>" + (order.reference ? "<br>" + safeText(order.reference) : "") +
        "</td><td>" + safeText(order.customer) + "</td><td>" + safeText(order.items || order.manualProduct || "—") +
        "</td><td>" + Number(order.amount).toFixed(2) + "</td><td>" + safeText(order.status) + "</td><td>" + (actions || "—") + "</td></tr>";
    }
    noteOrder.value = selected;
    sellerElement("orderTable").innerHTML = html || '<tr><td colspan="6">No orders yet.</td></tr>';
    sellerText("orderCount", rows.length);
    sellerText("pendingCount", pending);
    sellerText("completedCount", completed);
  });
}

function changeSellerOrder(id, status, partnerId) {
  sellerRequest("PATCH", "orders.php?id=" + id, { status: status, partnerId: partnerId }, function () {
    sellerText("orderMessage", "Order status updated.");
    sellerElement("dispatchForm").hidden = true;
    loadSellerOrders();
  }, function (message) { sellerText("orderMessage", message); });
}

function resetSellerOrder() {
  sellerOrderId = 0;
  sellerElement("orderForm").reset();
  sellerText("orderFormTitle", "Add Manual Order");
  sellerText("orderButton", "Add Order");
  sellerElement("cancelOrder").style.display = "none";
}

sellerElement("orderForm").addEventListener("submit", function (event) {
  event.preventDefault();
  const data = { reference: sellerValue("orderId"), customer: sellerValue("customerName"),
    product: sellerValue("productName"), amount: sellerValue("orderAmount"), status: sellerValue("orderStatus") };
  sellerSave(this, "orders.php", sellerOrderId, data, "orderMessage", function () {
    resetSellerOrder();
    loadSellerOrders();
  });
});
sellerElement("cancelOrder").addEventListener("click", resetSellerOrder);
sellerTableActions("orderTable", function (id) {
  const row = sellerOrders.find(function (order) { return Number(order.id) === id; });
  sellerOrderId = id;
  sellerElement("orderId").value = row.reference;
  sellerElement("customerName").value = row.customer;
  sellerElement("productName").value = row.manualProduct;
  sellerElement("orderAmount").value = row.amount;
  sellerElement("orderStatus").value = row.status;
  sellerText("orderFormTitle", "Edit Manual Order");
  sellerText("orderButton", "Save Changes");
  sellerElement("cancelOrder").style.display = "";
  sellerElement("orderId").focus();
}, function (id) {
  sellerDelete("orders.php", id, "manual order", "orderMessage", function () {
    if (id === sellerOrderId) resetSellerOrder();
    loadSellerOrders();
    loadSellerNotes();
  });
});

sellerElement("orderTable").addEventListener("click", function (event) {
  const button = event.target.closest("button");
  if (!button) return;
  if (button.dataset.confirm) changeSellerOrder(Number(button.dataset.confirm), "Processing", null);
  if (button.dataset.cancel && confirm("Cancel this order?")) changeSellerOrder(Number(button.dataset.cancel), "Cancelled", null);
  if (button.dataset.dispatch) {
    dispatchId = Number(button.dataset.dispatch);
    sellerText("dispatchOrder", "ORD-" + dispatchId);
    sellerRequest("GET", "partners.php", null, function (partners) {
      const select = sellerElement("deliveryPartner");
      select.replaceChildren(new Option("Select a delivery partner", ""));
      for (const partner of partners) select.add(new Option(partner.name + (partner.area ? " · " + partner.area : ""), partner.id));
      sellerElement("dispatchForm").hidden = false;
      select.focus();
    });
  }
});
sellerElement("dispatchForm").addEventListener("submit", function (event) {
  event.preventDefault();
  changeSellerOrder(dispatchId, "Shipped", sellerValue("deliveryPartner"));
});
sellerElement("cancelDispatch").addEventListener("click", function () { sellerElement("dispatchForm").hidden = true; });

function loadSellerNotes() {
  sellerRequest("GET", "order-notes.php", null, function (rows) {
    sellerNotes = rows;
    let html = "";
    for (const row of rows) {
      html += "<tr><td>ORD-" + Number(row.orderId) + "</td><td>" + safeText(row.note) +
        "</td><td>" + sellerActions(row.id) + "</td></tr>";
    }
    sellerElement("noteTable").innerHTML = html || '<tr><td colspan="3">No order notes.</td></tr>';
  });
}

function resetSellerNote() {
  sellerNoteId = 0;
  sellerElement("noteForm").reset();
  sellerText("noteButton", "Add Note");
  sellerElement("cancelNote").style.display = "none";
}

sellerElement("noteForm").addEventListener("submit", function (event) {
  event.preventDefault();
  sellerSave(this, "order-notes.php", sellerNoteId, { orderId: sellerValue("noteOrder"), note: sellerValue("noteText") }, "noteMessage", function () {
    resetSellerNote();
    loadSellerNotes();
  });
});
sellerElement("cancelNote").addEventListener("click", resetSellerNote);
sellerTableActions("noteTable", function (id) {
  const row = sellerNotes.find(function (note) { return Number(note.id) === id; });
  sellerNoteId = id;
  sellerElement("noteOrder").value = row.orderId;
  sellerElement("noteText").value = row.note;
  sellerText("noteButton", "Save Note");
  sellerElement("cancelNote").style.display = "";
}, function (id) {
  sellerDelete("order-notes.php", id, "note", "noteMessage", function () {
    if (id === sellerNoteId) resetSellerNote();
    loadSellerNotes();
  });
});
loadSellerOrders();
loadSellerNotes();
