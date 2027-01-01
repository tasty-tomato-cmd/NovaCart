let sellerProfile = null;
let sellerPolicies = [];
let policyId = 0;

function renderSellerProfile(profile) {
  sellerProfile = profile;
  renderSellerHeader(profile);
  sellerAvatar("profileAvatar", profile);
  sellerText("profileName", profile.name);
  sellerText("profileStore", profile.storeName || "Store name pending");
  sellerElement("ownerName").value = profile.name;
  sellerElement("storeEmail").value = profile.email;
  sellerElement("storePhone").value = profile.phone;
  sellerElement("storeName").value = profile.storeName || "";
  sellerElement("storeAddress").value = profile.address || "";
  sellerElement("storeDescription").value = profile.storeInfo || "";
}

sellerElement("profileForm").addEventListener("submit", function (event) {
  event.preventDefault();
  const data = { name: sellerValue("ownerName"), email: sellerValue("storeEmail"), phone: sellerValue("storePhone"),
    address: sellerValue("storeAddress"), storeName: sellerValue("storeName"), storeInfo: sellerValue("storeDescription") };
  sellerRequest("PUT", "profile.php", data, function (profile) {
    renderSellerProfile(profile);
    sellerText("profileMessage", "Profile saved.");
  }, function (message) { sellerText("profileMessage", message); });
});
sellerElement("resetProfile").addEventListener("click", function () {
  if (sellerProfile) renderSellerProfile(sellerProfile);
});
sellerElement("passwordForm").addEventListener("submit", function (event) {
  event.preventDefault();
  const form = this;
  sellerRequest("PUT", "password.php", { currentPassword: sellerValue("currentPassword"),
    newPassword: sellerValue("newPassword"), confirmPassword: sellerValue("confirmPassword") }, function () {
    form.reset();
    sellerText("passwordMessage", "Password updated.");
  }, function (message) { sellerText("passwordMessage", message); });
});

sellerElement("photoInput").addEventListener("change", function () {
  const file = this.files[0];
  if (!file) return;
  const body = new FormData();
  body.append("photo", file);
  this.value = "";
  sellerRequest("POST", "profile-photo.php", body, function (response) {
    sellerProfile.photo = response.photo;
    renderSellerHeader(sellerProfile);
    sellerAvatar("profileAvatar", sellerProfile);
    sellerText("profileMessage", "Photo saved.");
  }, function (message) { sellerText("profileMessage", message); });
});
sellerElement("removePhoto").addEventListener("click", function () {
  if (!sellerProfile || !sellerProfile.photo || !confirm("Remove your profile photo?")) return;
  sellerRequest("DELETE", "profile-photo.php", null, function () {
    sellerProfile.photo = "";
    renderSellerHeader(sellerProfile);
    sellerAvatar("profileAvatar", sellerProfile);
    sellerText("profileMessage", "Photo removed.");
  }, function (message) { sellerText("profileMessage", message); });
});

function loadSellerPolicies() {
  sellerRequest("GET", "policies.php", null, function (rows) {
    sellerPolicies = rows;
    let html = "";
    for (const row of rows) {
      html += "<tr><td>" + safeText(row.title) + "</td><td>" + safeText(row.details) +
        "</td><td>" + sellerActions(row.id) + "</td></tr>";
    }
    sellerElement("policyTable").innerHTML = html || '<tr><td colspan="3">No store policies.</td></tr>';
  });
}

function resetSellerPolicy() {
  sellerElement("policyForm").reset();
  policyId = 0;
  sellerText("policyButton", "Add Policy");
  sellerElement("cancelPolicy").style.display = "none";
}

sellerElement("policyForm").addEventListener("submit", function (event) {
  event.preventDefault();
  sellerSave(this, "policies.php", policyId, { title: sellerValue("policyTitle"), details: sellerValue("policyDetails") }, "policyMessage", function () {
    resetSellerPolicy();
    loadSellerPolicies();
  });
});
sellerElement("cancelPolicy").addEventListener("click", resetSellerPolicy);
sellerTableActions("policyTable", function (id) {
  const row = sellerPolicies.find(function (policy) { return Number(policy.id) === id; });
  policyId = id;
  sellerElement("policyTitle").value = row.title;
  sellerElement("policyDetails").value = row.details;
  sellerText("policyButton", "Save Policy");
  sellerElement("cancelPolicy").style.display = "";
}, function (id) {
  sellerDelete("policies.php", id, "policy", "policyMessage", function () {
    if (id === policyId) resetSellerPolicy();
    loadSellerPolicies();
  });
});
sellerRequest("GET", "profile.php", null, renderSellerProfile);
loadSellerPolicies();
