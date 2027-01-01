<?php if (!defined("NOVACART_PAGE")) { http_response_code(404); exit; } ?>
<div id="profile-page" class="hide">
            <div class="banner-box">
                <span class="banner-icon"><img src="assets/icons/profile.svg" alt="" width="24" height="24"></span>
                <div class="banner-text">
                    <h2>My Profile</h2>
                <p class="sub-text">View, create, update or delete profile information.</p>
                </div>
            </div>

            <div class="two-col">
                <div class="panel">
                    <h3>Profile Info</h3>
                    <div class="profile-big-badge" id="p-badge">C</div>
                    <label for="customer-photo">Change Profile Photo</label>
                    <input type="file" id="customer-photo" accept="image/jpeg,image/png,image/webp">
                    <button type="button" class="btn-light" id="customer-remove-photo">Remove Photo</button>


                    <p class="info-row"><span class="info-label">Name:</span> <span id="show-name">Customer</span></p>
                    <p class="info-row"><span class="info-label">Email:</span> <span id="show-email"></span></p>
                    <p class="info-row"><span class="info-label">Contact No:</span> <span id="show-phone"></span></p>
                    <p class="info-row"><span class="info-label">Address:</span> <span id="show-addr"></span></p>
                    <p class="info-row"><span class="info-label">Role:</span> <span id="show-role">Customer</span></p>
                    <p class="info-row"><span class="info-label">Joined Date:</span> <span id="show-joined"></span></p>
                </div>

                <div class="panel">
                    <h3>Account Details</h3>
                    <form id="customer-account-form">
                        <label for="in-name">Name</label><input id="in-name" required maxlength="100">
                        <label for="in-email">Email</label><input type="email" id="in-email" required>
                        <label for="in-phone">Mobile</label><input id="in-phone" required>
                        <label for="in-addr">Address</label><input id="in-addr" maxlength="255">
                        <button type="submit">Save Account Details</button>
                    </form>
                </div>
            </div>

            <div class="panel">
                <h3>Saved Delivery Profiles</h3>
                <form id="delivery-profile-form">
                    <label for="delivery-label">Label</label><input id="delivery-label" required placeholder="Home or Office">
                    <label for="delivery-name">Recipient Name</label><input id="delivery-name" required>
                    <label for="delivery-phone">Mobile</label><input id="delivery-phone" required>
                    <label for="delivery-address">Address</label><input id="delivery-address" required>
                    <button type="submit" id="delivery-profile-save">Add Profile</button>
                    <button type="button" class="btn-light" id="delivery-profile-reset">Clear</button>
                </form>
                <table>
                    <thead><tr><th>Label</th><th>Recipient</th><th>Mobile</th><th>Address</th><th>Actions</th></tr></thead>
                    <tbody id="all-profiles-body"></tbody>
                </table>
            </div>
        </div>
