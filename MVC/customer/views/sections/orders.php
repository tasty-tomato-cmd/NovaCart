<?php if (!defined("NOVACART_PAGE")) { http_response_code(404); exit; } ?>
<div id="orders-page" class="hide">
            <div class="banner-box">
                <span class="banner-icon"><img src="assets/icons/report.svg" alt="" width="24" height="24"></span>
                <div class="banner-text">
                    <h2>My Orders</h2>
                <p class="sub-text">Track your orders, update the delivery address or cancel an order.</p>
                </div>
            </div>

            <div class="panel">
                <div class="filter-bar">
                    <button onclick="filterOrders('All')">All Orders</button>
                    <button class="btn-light" onclick="filterOrders('Pending')">Pending</button>
                    <button class="btn-light" onclick="filterOrders('Processing')">Processing</button>
                    <button class="btn-light" onclick="filterOrders('Shipped')">Shipped</button>
                    <button class="btn-light" onclick="filterOrders('Delivered')">Delivered</button>
                    <button class="btn-light" onclick="filterOrders('Cancelled')">Cancelled</button>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>Order No</th>
                            <th>Date</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="orders-table-body"></tbody>
                </table>
            </div>
        </div>
