<?php if (!defined("NOVACART_PAGE")) { http_response_code(404); exit; } ?>
<div id="pass-page" class="hide">
            <div class="banner-box">
                <span class="banner-icon"><img src="assets/icons/lock.svg" alt="" width="24" height="24"></span>
                <div class="banner-text">
                    <h2>Change Password</h2>
                <p class="sub-text">Keep your account secure by changing your password.</p>
                </div>
            </div>

            <div class="two-col">
                <div class="panel">
                    <h3>New Password</h3>

                    <label>Current Password</label>
                    <input type="password" id="curr-pass" placeholder="Current Password">

                    <label>New Password</label>
                    <input type="password" id="new-pass" placeholder="New Password">

                    <label>Confirm Password</label>
                    <input type="password" id="conf-pass" placeholder="Confirm Password">

                    <div class="check-row">
                        <input type="checkbox" id="show-pass-box" onclick="togglePassView()">
                        <label for="show-pass-box" style="display: inline; font-weight: normal;">Show passwords</label>
                    </div>

                    <button onclick="updatePassword()">Change Password</button>
                </div>

                <div class="panel inst-list">
                    <h3>Instructions</h3>
                    <p>&bull; Enter your current password first</p>
                    <p>&bull; Use at least 8 characters</p>
                    <p>&bull; Include at least one number</p>
                    <p>&bull; The new password must be different from the current one</p>
                    <p>&bull; Type the new password again to confirm it</p>
                </div>
            </div>
        </div>
