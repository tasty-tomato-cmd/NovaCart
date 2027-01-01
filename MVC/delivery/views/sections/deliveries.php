<?php if (!defined("NOVACART_PAGE")) { http_response_code(404); exit; } ?>
<section class="card" id="assignedSection" aria-labelledby="assignedTitle">
          <div class="section-header">
            <div>
              <h2 id="assignedTitle" class="section-title">Assigned Deliveries</h2>
              <p class="muted">View and manage your assigned orders.</p>
            </div>
            <div class="button-group">
              <button type="button" class="btn btn-primary" id="addDeliveryBtn"><img src="assets/icons/plus.svg" alt="" width="14" height="14" class="icon-white">Add Delivery</button>
              <button type="button" class="btn btn-outline" id="refreshBtn">Refresh</button>
            </div>
          </div>

          <div class="stats">
            <article class="stat-card">
              <h3 class="stat-label">Today's Deliveries</h3>
              <p class="stat-value" id="statToday">0</p>
            </article>
            <article class="stat-card">
              <h3 class="stat-label">Completed</h3>
              <p class="stat-value stat-success" id="statCompleted">0</p>
            </article>
            <article class="stat-card">
              <h3 class="stat-label">In Progress</h3>
              <p class="stat-value" id="statProgress">0</p>
            </article>
            <article class="stat-card">
              <h3 class="stat-label">Issues Reported</h3>
              <p class="stat-value stat-danger" id="statIssues">0</p>
            </article>
          </div>

          <!-- Search and filter -->
          <div class="filters">
            <label for="searchInput" class="visually-hidden">Search deliveries</label>
            <input type="search" id="searchInput" class="search-input" placeholder="Search by order ID, customer or address">

            <label for="statusFilter" class="visually-hidden">Filter by status</label>
            <select id="statusFilter">
              <option value="all">All statuses</option>
              <option value="assigned">Assigned</option>
              <option value="picked-up">Picked Up</option>
              <option value="out-for-delivery">Out for Delivery</option>
              <option value="delivered">Delivered</option>
              <option value="failed">Failed Delivery</option>
            </select>
          </div>

          <div class="table-wrap">
            <table class="data-table">
              <caption class="visually-hidden">Assigned deliveries</caption>
              <thead>
                <tr>
                  <th scope="col">Order ID</th>
                  <th scope="col">Customer Name</th>
                  <th scope="col">Delivery Address</th>
                  <th scope="col">Instructions</th>
                  <th scope="col">Status</th>
                  <th scope="col">Action</th>
                </tr>
              </thead>
              <tbody id="deliveriesBody"></tbody>
            </table>
          </div>

          <div class="table-footer">
            <p id="tableInfo"></p>
            <nav aria-label="Deliveries pagination">
              <ul class="pagination" id="pagination"></ul>
            </nav>
          </div>
        </section>
