<?php if (!defined("NOVACART_PAGE")) { http_response_code(404); exit; } ?>
<div id="notif-page" class="hide">
            <div class="banner-box">
                <span class="banner-icon"><img src="assets/icons/notification_bell.svg" alt="" width="24" height="24"></span>
                <div class="banner-text">
                    <h2>Notifications</h2>
                <p class="sub-text">Updates about your orders, offers and account.</p>
                </div>
            </div>

            <div class="panel">
                <button onclick="markAllRead()">Mark All Read</button>
                <table>
                    <tr>
                        <th>Notification</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                    <tbody id="notification-body"></tbody>
                </table>
            </div>
        </div>
