      <!-- USER MANAGEMENT -->
      <section id="section-users" class="section">
        <div class="page-header">
          <span class="icon"><img src="../../assets/icons/profile.svg" alt="" width="28" height="28"></span>
          <div>
            <h1>User &amp; Role Management</h1>
            <p>View and manage all registered users on NovaCart.</p>
          </div>
          <button class="btn right" id="addUserBtn"><img src="../../assets/icons/plus.svg" alt="" width="14" height="14"> Add User</button>
        </div>

        <div class="cards">
          <div class="stat-card"><span>Total Users</span><strong id="userStatTotal">0</strong></div>
          <div class="stat-card"><span>Total Sellers</span><strong id="userStatSellers">0</strong></div>
          <div class="stat-card"><span>Active Accounts</span><strong id="userStatActive">0</strong></div>
          <div class="stat-card"><span>Suspended</span><strong id="userStatSuspended">0</strong></div>
        </div>

        <div id="userDetails" class="details">
          <span id="userDetailsText"></span><br>
          <button class="small">Close</button>
        </div>

        <div class="card">
          <div id="roleTabs" class="toolbar">
            <button class="tab active" value="All">All Users</button>
            <button class="tab" value="Customer">Customers</button>
            <button class="tab" value="Seller">Sellers</button>
            <button class="tab" value="Manager">Managers</button>
            <button class="tab" value="Administrator">Admins</button>
            <button class="tab" value="Delivery Partner">Delivery Partners</button>
          </div>

          <div class="toolbar">
            <span class="search-box"><img src="../../assets/icons/search.svg" alt="" width="16" height="16"><input type="text" id="userSearch" placeholder="Search by name or email..."></span>
            <select id="roleFilter">
              <option value="All">All Roles</option>
              <option value="Customer">Customer</option>
              <option value="Seller">Seller</option>
              <option value="Manager">Manager</option>
              <option value="Administrator">Administrator</option>
              <option value="Delivery Partner">Delivery Partner</option>
            </select>
          </div>

          <div class="table-box">
            <table>
              <thead>
                <tr><th>ID</th><th>User Name</th><th>Email</th><th>Role</th><th>Account Status</th><th>Joined Date</th><th>Actions</th></tr>
              </thead>
              <tbody id="userBody"></tbody>
            </table>
          </div>
          <p id="userCount"></p>
        </div>
      </section>
