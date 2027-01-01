<?php if (!defined("NOVACART_PAGE")) { http_response_code(404); exit; } ?>
<section class="card" id="updateSection" aria-labelledby="updateTitle">
            <div class="section-header">
              <div>
                <h2 id="updateTitle" class="section-title">Update Delivery Status</h2>
                <p class="muted">Update the current status of your delivery.</p>
              </div>
              <span class="order-tag" id="selectedOrder"></span>
            </div>

            <ol class="timeline" id="timeline"></ol>

            <div id="deliveryInfo"></div>

            <p class="label">Update Status:</p>
            <div class="button-group">
              <button type="button" id="statusPickedUp" class="btn btn-primary status-btn">Picked Up</button>
              <button type="button" id="statusOutForDelivery" class="btn btn-primary status-btn">Out for Delivery</button>
              <button type="button" id="statusDelivered" class="btn btn-success status-btn">Delivered</button>
              <button type="button" id="statusFailed" class="btn btn-danger status-btn">Failed Delivery</button>
            </div>

            <!-- Shown only when "Failed Delivery" is clicked -->
            <div class="fail-box" id="failBox" hidden>
              <div class="form-group">
                <label for="failReason">Reason for failed delivery</label>
                <select id="failReason" name="failReason">
                  <option value="">Select a reason</option>
                  <option value="Customer not available">Customer not available</option>
                  <option value="Wrong or incomplete address">Wrong or incomplete address</option>
                  <option value="Customer refused the parcel">Customer refused the parcel</option>
                  <option value="Customer unreachable by phone">Customer unreachable by phone</option>
                </select>
                <small class="error" id="failReasonError"></small>
              </div>
              <button type="button" class="btn btn-danger" id="confirmFailBtn">Confirm Failed Delivery</button>
            </div>
          </section>
