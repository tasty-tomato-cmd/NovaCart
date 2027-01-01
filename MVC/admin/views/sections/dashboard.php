      <!-- DASHBOARD -->
      <section id="section-dashboard" class="section">
        <div class="page-header">
          <span class="icon"><img src="../../assets/icons/dashboard.svg" alt="" width="28" height="28"></span>
          <div>
            <h1>Admin Dashboard</h1>
            <p>A quick overview of users, sellers and activity on NovaCart.</p>
          </div>
        </div>

        <div class="cards">
          <div class="stat-card"><span>Total Users</span><strong id="statTotalUsers">0</strong></div>
          <div class="stat-card"><span>Total Sellers</span><strong id="statTotalSellers">0</strong></div>
          <div class="stat-card"><span>Active Accounts</span><strong id="statActive">0</strong></div>
          <div class="stat-card"><span>Suspended</span><strong id="statSuspended">0</strong></div>
        </div>

        <div class="two-columns">
          <div class="card">
            <h3>Moderation Overview</h3>
            <p>Pending seller applications: <strong id="pendingSellers">0</strong></p>
            <p>Pending product reviews: <strong id="pendingProducts">0</strong></p>
            <p>Reported products: <strong id="reportedProducts">0</strong></p>
          </div>

          <div class="card">
            <div class="card-title">
              <h3>Recent Activity</h3>
              <button class="btn" id="addActivityBtn"><img src="../../assets/icons/plus.svg" alt="" width="14" height="14"> Add Activity</button>
            </div>
            <div class="table-box">
              <table>
                <thead><tr><th>Activity</th><th>Time</th><th>Actions</th></tr></thead>
                <tbody id="activityBody"></tbody>
              </table>
            </div>
          </div>
        </div>
      </section>
