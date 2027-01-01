      <!-- PRODUCT MODERATION -->
      <section id="section-products" class="section">
        <div class="page-header">
          <span class="icon"><img src="../../assets/icons/order.svg" alt="" width="28" height="28"></span>
          <div>
            <h1>Product Moderation</h1>
            <p>Review reported products and maintain content quality.</p>
          </div>
          <button class="btn right" id="addProductBtn"><img src="../../assets/icons/plus.svg" alt="" width="14" height="14"> Add Reported Product</button>
        </div>

        <div class="cards">
          <div class="stat-card"><span>Pending product reviews</span><strong id="productStatPending">0</strong></div>
          <div class="stat-card"><span>Approved products</span><strong id="productStatApproved">0</strong></div>
          <div class="stat-card"><span>Removed products</span><strong id="productStatRemoved">0</strong></div>
        </div>

        <div id="productDetails" class="details">
          <span id="productDetailsText"></span><br>
          <button class="small">Close</button>
        </div>

        <div class="card">
          <h3>Reported Products</h3>
          <div class="table-box">
            <table>
              <thead>
                <tr><th>Product Name</th><th>Seller</th><th>Report Reason</th><th>Report Date</th><th>Moderation Status</th><th>Actions</th></tr>
              </thead>
              <tbody id="productBody"></tbody>
            </table>
          </div>
          <p id="productCount"></p>
        </div>
      </section>
