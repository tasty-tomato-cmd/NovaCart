<?php if (!defined("NOVACART_PAGE")) { http_response_code(404); exit; } ?>
<div id="dash-page">
            <div class="banner-box">
                <span class="banner-icon"><img src="assets/icons/dashboard.svg" alt="" width="24" height="24"></span>
                <div class="banner-text">
                    <h2>Customer Dashboard</h2>
                    <p class="sub-text">A quick overview of your orders, cart and activity on NovaCart.</p>
                </div>
            </div>

            <div class="stats-row">
                <div class="stat-box">
                    <p class="sub-text">Total Orders</p>
                    <p class="stat-num" id="dash-orders">0</p>
                </div>
                <div class="stat-box">
                    <p class="sub-text">Items in Cart</p>
                    <p class="stat-num" id="dash-cart">0</p>
                </div>
                <div class="stat-box">
                    <p class="sub-text">Total Spent</p>
                    <p class="stat-num">Tk <span id="dash-spent">0</span></p>
                </div>
                <div class="stat-box">
                    <p class="sub-text">Unread Notifications</p>
                    <p class="stat-num" id="dash-unread">0</p>
                </div>
            </div>

            <div class="two-col">
                <div class="panel">
                    <h3>Account Overview</h3>
                    <p>Student status: <span id="dash-stu-status" class="badge-red">Not Verified</span></p>
                    <p>Applied coupon: <b id="dash-coupon">None</b></p>
                    <p>Orders in progress: <b id="dash-progress">0</b></p>
                    <p>Delivered orders: <b id="dash-delivered">0</b></p>
                </div>

                <div class="panel">
                    <h3>Recent Orders</h3>
                    <table>
                        <tr>
                            <th>Order No</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                        <tbody id="recent-orders-body"></tbody>
                    </table>
                </div>
            </div>
            <div class="panel">
                <h3>Shopping Notes</h3>
                <form id="shopping-note-form">
                    <label for="shopping-note">Note</label>
                    <input id="shopping-note" required maxlength="300" placeholder="What do you need to buy?">
                    <button type="submit" id="shopping-note-save">Add Note</button>
                    <button type="button" class="btn-light" id="shopping-note-reset">Clear</button>
                </form>
                <table><thead><tr><th>Note</th><th>Actions</th></tr></thead><tbody id="shopping-note-body"></tbody></table>
            </div>
        </div>
