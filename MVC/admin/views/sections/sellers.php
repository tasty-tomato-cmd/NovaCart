      <!-- SELLER VERIFICATION -->
      <section id="section-sellers" class="section">
        <div class="page-header">
          <span class="icon"><img src="../../assets/icons/lock.svg" alt="" width="28" height="28"></span>
          <div>
            <h1>Seller Verification</h1>
            <p>Review seller applications and verify trusted sellers.</p>
          </div>
          <button class="btn right" id="addSellerBtn"><img src="../../assets/icons/plus.svg" alt="" width="14" height="14"> Add Seller Application</button>
        </div>

        <div class="cards">
          <div class="stat-card"><span>Pending applications</span><strong id="sellerStatPending">0</strong></div>
          <div class="stat-card"><span>Verified sellers</span><strong id="sellerStatVerified">0</strong></div>
          <div class="stat-card"><span>Rejected applications</span><strong id="sellerStatRejected">0</strong></div>
        </div>

        <div id="sellerDetails" class="details">
          <span id="sellerDetailsText"></span><br>
          <button class="small">Close</button>
        </div>

        <div class="card">
          <h3>Seller Applications</h3>
          <div class="table-box">
            <table>
              <thead>
                <tr><th>Store Name</th><th>Applied Date</th><th>Store Information</th><th>Verification Status</th><th>Actions</th></tr>
              </thead>
              <tbody id="sellerBody"></tbody>
            </table>
          </div>
          <p id="sellerCount"></p>
        </div>
      </section>
