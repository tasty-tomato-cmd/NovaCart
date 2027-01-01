<?php if (!defined("NOVACART_PAGE")) { http_response_code(404); exit; } ?>
<div id="offers-page" class="hide">
            <div class="banner-box">
                <span class="banner-icon"><img src="assets/icons/campaign.svg" alt="" width="24" height="24"></span>
                <div class="banner-text">
                    <h2>Student Discount &amp; Offers</h2>
                <p class="sub-text">Verify your student status and use coupons on your cart.</p>
                </div>
            </div>

            <div class="two-col">
                <div class="panel">
                    <h3>Student Verification</h3>
                    <p>Status: <span id="stu-badge" class="badge-red">Not Verified</span></p>

                    <label>Name</label>
                    <input type="text" id="v-name" placeholder="Your full name">

                    <label>Student ID</label>
                    <input type="text" id="v-id" placeholder="Enter student ID">

                    <label>University</label>
                    <input type="text" id="v-uni" placeholder="Enter university name">

                    <button onclick="saveStudent()">Apply</button>
                    <button class="btn-light" onclick="removeStudent()">Delete</button>
                </div>

                <div class="panel">
                    <h3>How Coupons Work</h3>
                    <p class="sub-text"> Only verified students can use student offers.</p>
                    <p class="sub-text">You can apply one coupon at a time.</p>
                    <p class="sub-text">The discount is shown in your cart before you place the order.</p>
                </div>
            </div>

            <div class="panel">
                <h3>My Coupons</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Discount</th>
                            <th>Expiry Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="coupon-body"></tbody>
                </table>
            </div>
        </div>
