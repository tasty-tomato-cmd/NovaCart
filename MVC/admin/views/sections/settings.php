      <!-- PLATFORM SETTINGS -->
      <section id="section-settings" class="section">
        <div class="page-header">
          <span class="icon"><img src="../../assets/icons/settings_icon.svg" alt="" width="28" height="28"></span>
          <div>
            <h1>Platform Configuration</h1>
            <p>Manage commission, product categories and coupon policies.</p>
          </div>
        </div>

        <div class="card">
          <h3>Platform Commission</h3>
          <p>Percentage the platform keeps from each seller sale.</p>
          <form id="settingsForm">
            <input type="number" id="commissionInput" name="commission" min="0" max="100" step="0.5" value="<?= e($commission) ?>" required> %
            <input type="submit" class="btn" value="Save Settings">
            <span class="error" id="commissionError"></span>
          </form>
        </div>

        <div class="card">
          <div class="card-title">
            <h3>Product Categories</h3>
            <button class="btn" id="addCategoryBtn"><img src="../../assets/icons/plus.svg" alt="" width="14" height="14"> Add Category</button>
          </div>
          <div class="table-box">
            <table>
              <thead><tr><th>ID</th><th>Category Name</th><th>Actions</th></tr></thead>
              <tbody id="categoryBody"></tbody>
            </table>
          </div>
        </div>

        <div class="card">
          <div class="card-title">
            <h3>Coupon Policies</h3>
            <button class="btn" id="addCouponBtn"><img src="../../assets/icons/plus.svg" alt="" width="14" height="14"> Add Coupon</button>
          </div>
          <div class="table-box">
            <table>
              <thead><tr><th>Code</th><th>Discount Type</th><th>Discount Value</th><th>Expiry Date</th><th>Actions</th></tr></thead>
              <tbody id="couponBody"></tbody>
            </table>
          </div>
        </div>
      </section>
