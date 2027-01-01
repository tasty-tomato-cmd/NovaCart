      <!-- ANALYTICS & REPORTS -->
      <section id="section-analytics" class="section">
        <div class="page-header">
          <span class="icon"><img src="../../assets/icons/report.svg" alt="" width="28" height="28"></span>
          <div>
            <h1>Revenue Monitoring</h1>
            <p>Track revenue, notifications and administrator activity.</p>
          </div>
        </div>

        <div class="toolbar">
          <button id="atab-analytics" class="tab active">Analytics</button>
          <button id="atab-notifications" class="tab">Notifications</button>
          <button id="atab-logs" class="tab">System Logs</button>
        </div>

        <!-- Analytics -->
        <div id="panel-analytics">
          <div class="cards">
            <div class="stat-card"><span>Total Revenue</span><strong id="statRevenue">0</strong></div>
            <div class="stat-card"><span>Total Orders</span><strong id="statOrders">0</strong></div>
            <div class="stat-card"><span>Average Order Value</span><strong id="statAvgOrder">0</strong></div>
          </div>

          <div class="two-columns">
            <div class="card">
              <h3>Revenue Overview</h3>
              <div id="chart" class="chart"></div>
            </div>
            <div class="card">
              <h3>Recent Activity</h3>
              <ul id="analyticsActivity"></ul>
            </div>
          </div>

          <div class="card">
            <div class="card-title">
              <h3>Monthly Revenue Data</h3>
              <button class="btn" id="addRevenueBtn"><img src="../../assets/icons/plus.svg" alt="" width="14" height="14"> Add Month</button>
            </div>
            <div class="table-box">
              <table>
                <thead><tr><th>Month</th><th>Revenue</th><th>Orders</th><th>Actions</th></tr></thead>
                <tbody id="revenueBody"></tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Notifications -->
        <div id="panel-notifications">
          <div class="card">
            <div class="card-title">
              <h3>Platform Notifications</h3>
              <button class="btn" id="addNotificationBtn"><img src="../../assets/icons/plus.svg" alt="" width="14" height="14"> Add Notification</button>
            </div>
            <div class="table-box">
              <table>
                <thead><tr><th>Notification</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody id="notificationBody"></tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- System logs -->
        <div id="panel-logs">
          <div class="card">
            <div class="card-title">
              <h3>Administrator Activity Log</h3>
              <button class="btn" id="addLogBtn"><img src="../../assets/icons/plus.svg" alt="" width="14" height="14"> Add Log Entry</button>
            </div>
            <div class="table-box">
              <table>
                <thead><tr><th>Activity Description</th><th>Date</th><th>Actions</th></tr></thead>
                <tbody id="logBody"></tbody>
              </table>
            </div>
          </div>
        </div>
      </section>
