let sellerTasks = [];
let taskId = 0;

function loadSellerDashboard() {
  sellerRequest("GET", "dashboard.php", null, function (data) {
    sellerText("totalOrders", data.orders);
    sellerText("totalProducts", data.products);
    sellerText("totalPromotions", data.promotions);
  });
}

function loadSellerTasks() {
  sellerRequest("GET", "tasks.php", null, function (tasks) {
    sellerTasks = tasks;
    let html = "";
    for (const task of tasks) {
      html += "<tr><td>" + safeText(task.name) + "</td><td>" + safeText(task.date || "—") +
        "</td><td>" + sellerActions(task.id) + "</td></tr>";
    }
    sellerElement("taskTable").innerHTML = html || '<tr><td colspan="3">No tasks yet.</td></tr>';
  });
}

function resetTask() {
  sellerElement("taskForm").reset();
  taskId = 0;
  sellerText("taskButton", "Add Task");
  sellerElement("cancelTask").style.display = "none";
}

sellerElement("taskForm").addEventListener("submit", function (event) {
  event.preventDefault();
  sellerSave(this, "tasks.php", taskId, { name: sellerValue("taskName"), date: sellerValue("taskDate") }, "taskMessage", function () {
    resetTask();
    loadSellerTasks();
  });
});
sellerElement("cancelTask").addEventListener("click", resetTask);
sellerTableActions("taskTable", function (id) {
  const task = sellerTasks.find(function (item) { return Number(item.id) === id; });
  taskId = id;
  sellerElement("taskName").value = task.name;
  sellerElement("taskDate").value = task.date || "";
  sellerText("taskButton", "Save Task");
  sellerElement("cancelTask").style.display = "";
}, function (id) {
  sellerDelete("tasks.php", id, "task", "taskMessage", function () {
    if (id === taskId) resetTask();
    loadSellerTasks();
  });
});
loadSellerDashboard();
loadSellerTasks();
