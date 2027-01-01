<?php if (!defined("NOVACART_PAGE")) { http_response_code(404); exit; } ?>
<section class="card" id="historySection" aria-labelledby="historyTitle">
            <div class="section-header">
              <div>
                <h2 id="historyTitle" class="section-title">Delivery History &amp; Report Issue</h2>
                <p class="muted">View your past deliveries and report any issues.</p>
              </div>
              <label for="historyFilter" class="visually-hidden">Show deliveries from</label>
              <select id="historyFilter">
                <option value="7">Last 7 Days</option>
                <option value="30" selected>Last 30 Days</option>
                <option value="90">Last 90 Days</option>
              </select>
            </div>

            <div class="tabs" role="tablist" aria-label="Delivery history and issue reporting">
              <button type="button" id="historyTab" class="tab active" role="tab" aria-selected="true" aria-controls="historyPanel">Delivery History</button>
              <button type="button" id="reportTab" class="tab" role="tab" aria-selected="false" aria-controls="reportPanel">Report Issue</button>
            </div>

            <div id="historyPanel" role="tabpanel" aria-labelledby="historyTab">
              <div class="table-wrap history-wrap">
                <table class="data-table">
                  <caption class="visually-hidden">Completed deliveries</caption>
                  <thead>
                    <tr>
                      <th scope="col">Order ID</th>
                      <th scope="col">Customer Name</th>
                      <th scope="col">Status</th>
                      <th scope="col">Delivered On</th>
                      <th scope="col">Action</th>
                    </tr>
                  </thead>
                  <tbody id="historyBody"></tbody>
                </table>
              </div>
            </div>

            <div id="reportPanel" role="tabpanel" aria-labelledby="reportTab" hidden>
              <form id="reportForm" novalidate>
                <h3 class="card-heading" id="issueFormTitle">Report an Issue</h3>

                <div class="form-group">
                  <label for="issueOrder">Order ID</label>
                  <select id="issueOrder" name="issueOrder"></select>
                  <small class="error" id="issueOrderError"></small>
                </div>

                <div class="form-group">
                  <label for="issueType">Issue Type</label>
                  <select id="issueType" name="issueType">
                    <option value="">Select issue type</option>
                    <option value="Customer unavailable">Customer unavailable</option>
                    <option value="Wrong or incomplete address">Wrong or incomplete address</option>
                    <option value="Customer unreachable by phone">Customer unreachable by phone</option>
                    <option value="Package damaged">Package damaged</option>
                    <option value="Other">Other</option>
                  </select>
                  <small class="error" id="issueTypeError"></small>
                </div>

                <div class="form-group">
                  <label for="issueDescription">Description</label>
                  <textarea id="issueDescription" name="issueDescription" rows="4" placeholder="Describe the problem (10 to 300 characters)"></textarea>
                  <small class="error" id="issueDescriptionError"></small>
                </div>

                <div class="button-group">
                  <button type="submit" class="btn btn-primary" id="issueSubmitBtn">Submit Report</button>
                  <button type="button" class="btn btn-outline" id="cancelIssueEditBtn" hidden>Cancel Edit</button>
                </div>
              </form>

              <h3 class="card-heading">Reported Issues</h3>
              <div class="table-wrap">
                <table class="data-table">
                  <caption class="visually-hidden">Reported delivery issues</caption>
                  <thead>
                    <tr>
                      <th scope="col">Issue ID</th>
                      <th scope="col">Order ID</th>
                      <th scope="col">Issue Type</th>
                      <th scope="col">Description</th>
                      <th scope="col">Reported On</th>
                      <th scope="col">Actions</th>
                    </tr>
                  </thead>
                  <tbody id="issuesBody"></tbody>
                </table>
              </div>
            </div>

            <div class="help-note">
              <p>Need help? Report any delivery issue using the button.</p>

              <button type="button" class="btn btn-primary btn-small" id="goReportBtn">Report Issue</button>
            </div>
          </section>
