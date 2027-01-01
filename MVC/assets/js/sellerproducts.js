let sellerProducts = [];
let sellerProductId = 0;

function renderSellerProducts() {
  const search = sellerValue("searchInput").trim().toLowerCase();
  let html = "";
  let inStock = 0;
  let lowStock = 0;
  for (const product of sellerProducts) {
    const stock = Number(product.stock);
    if (stock > 0) inStock++;
    if (stock > 0 && stock <= 5) lowStock++;
    if (!(product.name + " " + product.category).toLowerCase().includes(search)) continue;
    html += "<tr><td>" + safeText(product.name) + "</td><td>" + safeText(product.category) +
      "</td><td>৳ " + Number(product.price).toFixed(2) + "</td><td>" + stock +
      "</td><td>" + safeText(product.status) + "</td><td>" + sellerActions(product.id) + "</td></tr>";
  }
  sellerText("totalProducts", sellerProducts.length);
  sellerText("inStock", inStock);
  sellerText("lowStock", lowStock);
  sellerElement("productTable").innerHTML = html || '<tr><td colspan="6">No products match.</td></tr>';
}

function loadSellerProducts() {
  sellerRequest("GET", "products.php", null, function (rows) {
    sellerProducts = rows;
    renderSellerProducts();
  });
}

function resetProductForm() {
  sellerProductId = 0;
  sellerText("formTitle", "Add New Product");
  sellerText("saveButton", "Add Product");
}

sellerRequest("GET", "categories.php", null, function (rows) {
  const options = sellerElement("category");
  for (const category of rows) options.add(new Option(category.name, category.id));
});
sellerElement("searchInput").addEventListener("input", renderSellerProducts);
sellerElement("productForm").addEventListener("reset", resetProductForm);
sellerElement("productForm").addEventListener("submit", function (event) {
  event.preventDefault();
  const data = {
    name: sellerValue("productName"), categoryId: sellerValue("category"), price: sellerValue("price"),
    stock: sellerValue("stock"), description: sellerValue("productDescription")
  };
  sellerSave(this, "products.php", sellerProductId, data, "formMessage", function () {
    sellerElement("productForm").reset();
    loadSellerProducts();
  });
});
sellerTableActions("productTable", function (id) {
  const product = sellerProducts.find(function (item) { return Number(item.id) === id; });
  sellerProductId = id;
  sellerText("formTitle", "Edit Product");
  sellerText("saveButton", "Save Changes");
  sellerElement("productName").value = product.name;
  sellerElement("category").value = product.categoryId;
  sellerElement("price").value = product.price;
  sellerElement("stock").value = product.stock;
  sellerElement("productDescription").value = product.description;
  sellerElement("productName").focus();
}, function (id) {
  sellerDelete("products.php", id, "listing", "formMessage", function () {
    if (id === sellerProductId) sellerElement("productForm").reset();
    loadSellerProducts();
  });
});
loadSellerProducts();
