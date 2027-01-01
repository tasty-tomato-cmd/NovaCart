function sellerRequest(method, endpoint, data, success, failure) {
  roleRequest("seller", method, endpoint, data, success, failure || function (message) {
    const status = document.querySelector("main .message");
    if (status) status.textContent = message;
  });
}

function sellerElement(id) { return document.getElementById(id); }
function sellerValue(id) { return sellerElement(id).value; }
function sellerText(id, value) { sellerElement(id).textContent = value; }

function sellerSave(form, file, id, data, messageId, done) {
  const button = form.querySelector("button[type=submit],button:not([type])");
  if (button.disabled) return;
  button.disabled = true;
  const method = id ? "PUT" : "POST";
  const endpoint = id ? file + "?id=" + id : file;
  sellerRequest(method, endpoint, data, function () {
    button.disabled = false;
    sellerText(messageId, "Saved successfully.");
    done();
  }, function (message) {
    button.disabled = false;
    sellerText(messageId, message);
  });
}

function sellerDelete(file, id, label, messageId, done) {
  if (!confirm("Delete this " + label + "?")) return;
  sellerRequest("DELETE", file + "?id=" + id, null, function () {
    sellerText(messageId, "Deleted.");
    done();
  }, function (message) {
    sellerText(messageId, message);
  });
}

function sellerActions(id) {
  return '<button type="button" class="edit-btn" data-edit="' + Number(id) + '">Edit</button> ' +
    '<button type="button" class="delete-btn" data-delete="' + Number(id) + '">Delete</button>';
}

function sellerTableActions(tableId, edit, remove) {
  sellerElement(tableId).addEventListener("click", function (event) {
    const button = event.target.closest("button");
    if (!button) return;
    if (button.dataset.edit) edit(Number(button.dataset.edit));
    if (button.dataset.delete) remove(Number(button.dataset.delete));
  });
}

function sellerAvatar(id, profile) {
  const avatar = sellerElement(id);
  avatar.textContent = (profile.name || "S").charAt(0).toUpperCase();
  avatar.style.backgroundImage = "none";
  if (profile.photo) {
    avatar.textContent = "";
    avatar.style.backgroundImage = 'url("' + profile.photo + '?v=' + Date.now() + '")';
    avatar.style.backgroundSize = "cover";
  }
}

function renderSellerHeader(profile) {
  sellerText("welcomeName", profile.name);
  sellerText("sidebarName", profile.name);
  sellerAvatar("headerAvatar", profile);
  if (sellerElement("storeVerification")) {
    sellerText("storeVerification", Number(profile.storeVerified) ? "Verified" : "Pending");
  }
}

function loadSellerNotifications() {
  sellerRequest("GET", "notifications.php", null, function (rows) {
    const list = sellerElement("notifList");
    list.replaceChildren();
    let unread = 0;
    for (const note of rows) {
      const line = document.createElement("p");
      line.textContent = note.message;
      list.appendChild(line);
      if (note.status === "Unread") unread++;
    }
    if (!rows.length) list.textContent = "No notifications.";
    sellerText("notifBadge", unread);
    sellerElement("notifBadge").style.display = unread ? "" : "none";
  });
}

sellerElement("logoutBtn").addEventListener("click", function () {
  sellerElement("logoutForm").submit();
});
sellerElement("notifBtn").addEventListener("click", function () {
  const opened = sellerElement("notifPanel").classList.toggle("open");
  if (opened) {
    loadSellerNotifications();
  } else {
    sellerRequest("PATCH", "notifications.php", {}, loadSellerNotifications);
  }
});
sellerRequest("GET", "profile.php", null, renderSellerHeader);
loadSellerNotifications();
