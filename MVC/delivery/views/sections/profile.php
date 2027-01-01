<?php if (!defined("NOVACART_PAGE")) { http_response_code(404); exit; } ?>
<section class="card" id="accountSection" aria-labelledby="accountTitle" hidden>
  <h2 class="section-title" id="accountTitle">My Profile</h2>
  <p role="status" id="deliveryAccountMessage"></p>
  <div class="button-group">
    <label for="deliveryPhoto">Profile photo</label>
    <input id="deliveryPhoto" type="file" accept="image/jpeg,image/png,image/webp">
    <button type="button" class="btn btn-outline" id="removeDeliveryPhoto">Remove Photo</button>
  </div>
  <form id="deliveryProfileForm">
    <div class="filters">
      <label for="partnerFullName">Name</label><input id="partnerFullName" required maxlength="100">
      <label for="partnerEmail">Email</label><input id="partnerEmail" type="email" required>
      <label for="partnerPhone">Mobile</label><input id="partnerPhone" type="tel" required>
      <label for="partnerVehicle">Vehicle</label><select id="partnerVehicle" required>
        <option value="">Select a vehicle</option><option>Bicycle</option><option>Motorbike</option><option>Van</option>
      </select>
      <label for="partnerArea">Delivery Area</label><input id="partnerArea" required maxlength="100">
    </div>
    <button class="btn btn-primary" type="submit">Save Profile</button>
  </form>
  <form id="deliveryPasswordForm">
    <h3 class="card-heading">Change Password</h3>
    <div class="filters">
      <label for="partnerCurrentPassword">Current Password</label><input id="partnerCurrentPassword" type="password" autocomplete="current-password" required>
      <label for="partnerNewPassword">New Password</label><input id="partnerNewPassword" type="password" autocomplete="new-password" required minlength="8">
      <label for="partnerConfirmPassword">Confirm Password</label><input id="partnerConfirmPassword" type="password" autocomplete="new-password" required>
    </div>
    <button class="btn btn-primary" type="submit">Change Password</button>
  </form>
</section>
