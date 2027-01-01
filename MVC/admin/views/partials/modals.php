  <!-- POP-UP FORMS (modals) -->

  <!-- Add / Edit user -->
  <div class="overlay" id="userModal">
    <form class="dialog" role="dialog" aria-modal="true" aria-labelledby="userLegend" id="userForm">
      <button type="button" class="close" aria-label="Close">×</button>
      <fieldset>
        <legend id="userLegend">Add User</legend>
        <table>
          <tr>
            <td><label for="userName">Full Name:</label></td>
            <td><input type="text" id="userName" name="userName" placeholder="Enter full name" minlength="2" required>
                <span class="error" id="userNameError"></span></td>
          </tr>
          <tr>
            <td><label for="userEmail">Email:</label></td>
            <td><input type="email" id="userEmail" name="userEmail" placeholder="name@novacart.com" required>
                <span class="error" id="userEmailError"></span></td>
          </tr>
          <tr>
            <td><label for="userRole">Role:</label></td>
            <td><select id="userRole" name="userRole" required>
                  <option value="">-- Select Role --</option>
                  <option value="Customer">Customer</option>
                  <option value="Seller">Seller</option>
                  <option value="Manager">Manager</option>
                  <option value="Administrator">Administrator</option>
                  <option value="Delivery Partner">Delivery Partner</option>
                </select></td>
          </tr>
          <tr>
            <td>Account Status:</td>
            <td><input type="radio" id="userActive" name="userStatus" value="Active" required>
                <label for="userActive">Active</label>
                <input type="radio" id="userSuspended" name="userStatus" value="Suspended">
                <label for="userSuspended">Suspended</label></td>
          </tr>
          <tr>
            <td><label for="userJoined">Joined Date:</label></td>
            <td><input type="date" id="userJoined" name="userJoined" required></td>
          </tr>
        </table>
      </fieldset>
      <input type="submit" class="btn" value="Save">
      <input type="reset" class="btn light" value="Clear">
    </form>
  </div>

  <!-- Add / Edit activity -->
  <div class="overlay" id="activityModal">
    <form class="dialog" role="dialog" aria-modal="true" aria-labelledby="activityLegend" id="activityForm">
      <button type="button" class="close" aria-label="Close">×</button>
      <fieldset>
        <legend id="activityLegend">Add Activity</legend>
        <table>
          <tr>
            <td><label for="activityText">Activity:</label></td>
            <td><input type="text" id="activityText" name="activityText" placeholder="e.g. New order received" required>
                <span class="error" id="activityTextError"></span></td>
          </tr>
          <tr>
            <td><label for="activityTime">Time:</label></td>
            <td><input type="text" id="activityTime" name="activityTime" placeholder="e.g. 2 min ago"></td>
          </tr>
        </table>
      </fieldset>
      <input type="submit" class="btn" value="Save">
    </form>
  </div>

  <!-- Add / Edit seller application -->
  <div class="overlay" id="sellerModal">
    <form class="dialog" role="dialog" aria-modal="true" aria-labelledby="sellerLegend" id="sellerForm">
      <button type="button" class="close" aria-label="Close">×</button>
      <fieldset>
        <legend id="sellerLegend">Add Seller Application</legend>
        <table>
          <tr>
            <td><label for="sellerStoreName">Store Name:</label></td>
            <td><input type="text" id="sellerStoreName" name="sellerStoreName" placeholder="Enter store name" minlength="2" required>
                <span class="error" id="sellerStoreNameError"></span></td>
          </tr>
          <tr>
            <td><label for="sellerOwner">Applicant Name:</label></td>
            <td><input type="text" id="sellerOwner" name="sellerOwner" placeholder="Enter applicant name" required>
                <span class="error" id="sellerOwnerError"></span></td>
          </tr>
          <tr>
            <td><label for="sellerDate">Application Date:</label></td>
            <td><input type="date" id="sellerDate" name="sellerDate" required></td>
          </tr>
          <tr>
            <td><label for="sellerInfo">Store Information:</label></td>
            <td><textarea id="sellerInfo" name="sellerInfo" rows="3" cols="22" placeholder="What does the store sell?" required></textarea>
                <span class="error" id="sellerInfoError"></span></td>
          </tr>
          <tr>
            <td><label for="sellerStatus">Verification Status:</label></td>
            <td><select id="sellerStatus" name="sellerStatus">
                  <option value="Pending">Pending</option>
                  <option value="Verified">Verified</option>
                  <option value="Rejected">Rejected</option>
                </select></td>
          </tr>
        </table>
      </fieldset>
      <input type="submit" class="btn" value="Save">
      <input type="reset" class="btn light" value="Clear">
    </form>
  </div>

  <!-- Add / Edit reported product -->
  <div class="overlay" id="productModal">
    <form class="dialog" role="dialog" aria-modal="true" aria-labelledby="productLegend" id="productForm">
      <button type="button" class="close" aria-label="Close">×</button>
      <fieldset>
        <legend id="productLegend">Add Reported Product</legend>
        <table>
          <tr>
            <td><label for="productName">Product Name:</label></td>
            <td><input type="text" id="productName" name="productName" placeholder="Enter product name" required>
                <span class="error" id="productNameError"></span></td>
          </tr>
          <tr>
            <td><label for="productSeller">Seller / Store:</label></td>
            <td><input type="text" id="productSeller" name="productSeller" placeholder="Enter store name" list="storeList" autocomplete="off" required>
                <datalist id="storeList"></datalist>
                <span class="error" id="productSellerError"></span></td>
          </tr>
          <tr>
            <td><label for="productPrice">Price (৳):</label></td>
            <td><input type="number" id="productPrice" name="productPrice" min="0" placeholder="0" required></td>
          </tr>
          <tr>
            <td><label for="productReason">Report Reason:</label></td>
            <td><input type="text" id="productReason" name="productReason" placeholder="Why was it reported?" required>
                <span class="error" id="productReasonError"></span></td>
          </tr>
          <tr>
            <td><label for="productDate">Report Date:</label></td>
            <td><input type="date" id="productDate" name="productDate" required></td>
          </tr>
          <tr>
            <td><label for="productStatus">Moderation Status:</label></td>
            <td><select id="productStatus" name="productStatus">
                  <option value="Pending">Pending</option>
                  <option value="Approved">Approved</option>
                  <option value="Rejected">Rejected</option>
                  <option value="Removed">Removed</option>
                </select></td>
          </tr>
        </table>
      </fieldset>
      <input type="submit" class="btn" value="Save">
      <input type="reset" class="btn light" value="Clear">
    </form>
  </div>

  <!-- Add / Edit category -->
  <div class="overlay" id="categoryModal">
    <form class="dialog" role="dialog" aria-modal="true" aria-labelledby="categoryLegend" id="categoryForm">
      <button type="button" class="close" aria-label="Close">×</button>
      <fieldset>
        <legend id="categoryLegend">Add Category</legend>
        <table>
          <tr>
            <td><label for="categoryName">Category Name:</label></td>
            <td><input type="text" id="categoryName" name="categoryName" placeholder="e.g. Electronics" minlength="2" required>
                <span class="error" id="categoryNameError"></span></td>
          </tr>
        </table>
      </fieldset>
      <input type="submit" class="btn" value="Save">
    </form>
  </div>

  <!-- Add / Edit coupon -->
  <div class="overlay" id="couponModal">
    <form class="dialog" role="dialog" aria-modal="true" aria-labelledby="couponLegend" id="couponForm">
      <button type="button" class="close" aria-label="Close">×</button>
      <fieldset>
        <legend id="couponLegend">Add Coupon</legend>
        <table>
          <tr>
            <td><label for="couponCode">Coupon Code:</label></td>
            <td><input type="text" id="couponCode" name="couponCode" placeholder="e.g. WELCOME10" pattern="[A-Za-z0-9]+" title="Letters and digits only, no spaces" required>
                <span class="error" id="couponCodeError"></span></td>
          </tr>
          <tr>
            <td>Discount Type:</td>
            <td><input type="radio" id="couponPercentage" name="couponType" value="Percentage" required>
                <label for="couponPercentage">Percentage (%)</label>
                <input type="radio" id="couponFixed" name="couponType" value="Fixed">
                <label for="couponFixed">Fixed (৳)</label></td>
          </tr>
          <tr>
            <td><label for="couponValue">Discount Value:</label></td>
            <td><input type="number" id="couponValue" name="couponValue" min="1" placeholder="0" required>
                <span class="error" id="couponValueError"></span></td>
          </tr>
          <tr>
            <td><label for="couponExpiry">Expiry Date:</label></td>
            <td><input type="date" id="couponExpiry" name="couponExpiry" required></td>
          </tr>
        </table>
      </fieldset>
      <input type="submit" class="btn" value="Save">
      <input type="reset" class="btn light" value="Clear">
    </form>
  </div>

  <!-- Add / Edit monthly revenue -->
  <div class="overlay" id="revenueModal">
    <form class="dialog" role="dialog" aria-modal="true" aria-labelledby="revenueLegend" id="revenueForm">
      <button type="button" class="close" aria-label="Close">×</button>
      <fieldset>
        <legend id="revenueLegend">Add Monthly Data</legend>
        <table>
          <tr>
            <td><label for="revenueMonth">Month:</label></td>
            <td><input type="text" id="revenueMonth" name="revenueMonth" maxlength="8" placeholder="e.g. Jul" required>
                <span class="error" id="revenueMonthError"></span></td>
          </tr>
          <tr>
            <td><label for="revenueAmount">Revenue (৳):</label></td>
            <td><input type="number" id="revenueAmount" name="revenueAmount" min="0" placeholder="0" required></td>
          </tr>
          <tr>
            <td><label for="revenueOrders">Number of Orders:</label></td>
            <td><input type="number" id="revenueOrders" name="revenueOrders" min="0" placeholder="0" required></td>
          </tr>
        </table>
      </fieldset>
      <input type="submit" class="btn" value="Save">
      <input type="reset" class="btn light" value="Clear">
    </form>
  </div>

  <!-- Add / Edit notification -->
  <div class="overlay" id="notificationModal">
    <form class="dialog" role="dialog" aria-modal="true" aria-labelledby="notificationLegend" id="notificationForm">
      <button type="button" class="close" aria-label="Close">×</button>
      <fieldset>
        <legend id="notificationLegend">Add Notification</legend>
        <table>
          <tr>
            <td><label for="notificationMessage">Notification:</label></td>
            <td><input type="text" id="notificationMessage" name="notificationMessage" placeholder="Enter notification message" required>
                <span class="error" id="notificationMessageError"></span></td>
          </tr>
          <tr>
            <td><label for="notificationDate">Date:</label></td>
            <td><input type="date" id="notificationDate" name="notificationDate" required></td>
          </tr>
          <tr>
            <td>Status:</td>
            <td><input type="radio" id="noteUnread" name="notificationStatus" value="Unread" required>
                <label for="noteUnread">Unread</label>
                <input type="radio" id="noteRead" name="notificationStatus" value="Read">
                <label for="noteRead">Read</label></td>
          </tr>
        </table>
      </fieldset>
      <input type="submit" class="btn" value="Save">
      <input type="reset" class="btn light" value="Clear">
    </form>
  </div>

  <!-- Add / Edit system log -->
  <div class="overlay" id="logModal">
    <form class="dialog" role="dialog" aria-modal="true" aria-labelledby="logLegend" id="logForm">
      <button type="button" class="close" aria-label="Close">×</button>
      <fieldset>
        <legend id="logLegend">Add Log Entry</legend>
        <table>
          <tr>
            <td><label for="logDescription">Description:</label></td>
            <td><input type="text" id="logDescription" name="logDescription" placeholder="What did the administrator do?" required>
                <span class="error" id="logDescriptionError"></span></td>
          </tr>
          <tr>
            <td><label for="logDate">Date:</label></td>
            <td><input type="date" id="logDate" name="logDate" required></td>
          </tr>
        </table>
      </fieldset>
      <input type="submit" class="btn" value="Save">
    </form>
  </div>

  <!-- Edit profile -->
  <div class="overlay" id="profileModal">
    <form class="dialog" role="dialog" aria-modal="true" aria-labelledby="profileLegend" id="profileForm">
      <fieldset>
        <legend id="profileLegend">Edit Profile</legend>
        <table>
          <tr>
            <td><label for="profileNameInput">Full Name:</label></td>
            <td><input type="text" id="profileNameInput" name="profileNameInput" minlength="2" required>
                <span class="error" id="profileNameError"></span></td>
          </tr>
          <tr>
            <td><label for="profileEmailInput">Email:</label></td>
            <td><input type="email" id="profileEmailInput" name="profileEmailInput" required>
                <span class="error" id="profileEmailError"></span></td>
          </tr>
          <tr>
            <td><label for="profilePhoneInput">Contact No:</label></td>
            <td><input type="text" id="profilePhoneInput" name="profilePhoneInput" placeholder="+8801712345678"
                       pattern="(\+880|0)1[0-9]{9}" title="Use +880 followed by 10 digits starting with 1, or the 11-digit number starting with 01" required>
                <span class="error" id="profilePhoneError"></span></td>
          </tr>
          <tr>
            <td><label for="profileBirthInput">Date of Birth:</label></td>
            <td><input type="date" id="profileBirthInput" name="profileBirthInput" min="1950-01-01" max="2008-12-31" required></td>
          </tr>
          <tr>
            <td><label for="profileAddressInput">Address:</label></td>
            <td><textarea id="profileAddressInput" name="profileAddressInput" rows="3" cols="22" minlength="5" placeholder="House, road, area, city" required></textarea>
                <span class="error" id="profileAddressError"></span></td>
          </tr>
        </table>
      </fieldset>
      <input type="submit" class="btn" value="Save">
      <button type="button" id="cancelProfileBtn" class="btn light">Cancel</button>
    </form>
  </div>
