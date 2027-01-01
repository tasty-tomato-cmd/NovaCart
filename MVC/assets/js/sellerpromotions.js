let sellerPromotions = [];
let promotionId = 0;

function loadSellerPromotions() {
  sellerRequest("GET", "promotions.php", null, function (rows) {
    sellerPromotions = rows;
    let html = "";
    for (const row of rows) {
      html += "<tr><td>" + safeText(row.name) + "</td><td>" + Number(row.discount) + "%</td><td>" + safeText(row.startDate) +
        "</td><td>" + safeText(row.endDate) + "</td><td>" + safeText(row.status) + "</td><td>" + sellerActions(row.id) + "</td></tr>";
    }
    sellerText("promotionCount", rows.length);
    sellerElement("promotionTable").innerHTML = html || '<tr><td colspan="6">No promotion requests.</td></tr>';
  });
}

function resetPromotion() {
  promotionId = 0;
  sellerElement("promotionForm").reset();
  sellerText("promotionButton", "Add Request");
  sellerElement("cancelPromotion").style.display = "none";
}

sellerElement("promotionForm").addEventListener("submit", function (event) {
  event.preventDefault();
  const data = { name: sellerValue("campaignName"), discount: sellerValue("discount"),
    startDate: sellerValue("startDate"), endDate: sellerValue("endDate") };
  sellerSave(this, "promotions.php", promotionId, data, "promotionMessage", function () {
    resetPromotion();
    loadSellerPromotions();
  });
});
sellerElement("cancelPromotion").addEventListener("click", resetPromotion);
sellerTableActions("promotionTable", function (id) {
  const row = sellerPromotions.find(function (promotion) { return Number(promotion.id) === id; });
  promotionId = id;
  sellerElement("campaignName").value = row.name;
  sellerElement("discount").value = row.discount;
  sellerElement("startDate").value = row.startDate;
  sellerElement("endDate").value = row.endDate;
  sellerText("promotionButton", "Save Request");
  sellerElement("cancelPromotion").style.display = "";
}, function (id) {
  sellerDelete("promotions.php", id, "promotion request", "promotionMessage", function () {
    if (id === promotionId) resetPromotion();
    loadSellerPromotions();
  });
});
sellerRequest("GET", "dashboard.php", null, function (data) {
  sellerText("totalSales", "৳ " + Number(data.sales).toFixed(2));
  sellerText("commission", "৳ " + (Number(data.sales) * Number(data.commission) / 100).toFixed(2));
});
loadSellerPromotions();
