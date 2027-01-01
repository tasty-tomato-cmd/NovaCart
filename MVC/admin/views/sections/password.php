      <!-- Change password -->
      <section id="section-password" class="section">
        <div class="page-header">
          <span class="icon"><img src="../../assets/icons/lock.svg" alt="" width="28" height="28"></span>
          <div>
            <h1>Change Password</h1>
            <p>Keep your account secure by choosing a strong password.</p>
          </div>
        </div>

        <div class="two-columns">
          <div class="card">
            <h3>New Password</h3>
            <form id="passwordForm" class="plain-form">
              <table>
                <tr>
                  <td><label for="currentPassword">Current Password:</label></td>
                  <td><input type="password" id="currentPassword" name="currentPassword" required>
                      <span class="error" id="currentPasswordError"></span></td>
                </tr>
                <tr>
                  <td><label for="newPassword">New Password:</label></td>
                  <td><input type="password" id="newPassword" name="newPassword" minlength="8" required>
                      <span class="error" id="newPasswordError"></span></td>
                </tr>
                <tr>
                  <td><label for="confirmPassword">Confirm Password:</label></td>
                  <td><input type="password" id="confirmPassword" name="confirmPassword" required>
                      <span class="error" id="confirmPasswordError"></span></td>
                </tr>
                <tr>
                  <td></td>
                  <td><input type="checkbox" id="showPasswords" name="showPasswords">
                      <label for="showPasswords">Show passwords</label></td>
                </tr>
              </table>
              <input type="submit" class="btn" value="Change Password">
            </form>
          </div>

          <div class="card">
            <h3>Instructions</h3>
            <ul>
              <li>Enter your current password first.</li>
              <li>Use at least 8 characters.</li>
              <li>Include at least one number.</li>
              <li>The new password must be different from the current one.</li>
              <li>Type the new password again to confirm it.</li>
            </ul>
          </div>
        </div>
      </section>
