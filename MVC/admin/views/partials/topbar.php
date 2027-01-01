    <!-- Top navigation bar -->
    <header class="topbar">
      <div>
        <h2>Welcome back, <span id="welcomeName"><?= e($admin['name']) ?></span>!</h2>
        <p id="description"></p>
      </div>
      <div class="top-right">
        <button id="bellButton" class="bell" aria-label="Notifications"><img src="../../assets/icons/notification_bell.svg" alt="" width="18" height="18"> <span id="bellCount">0</span></button>
        <button id="profileButton" class="profile-button" aria-haspopup="true"><span id="topAvatar" class="top-avatar"></span>Admin <img class="chev" src="../../assets/icons/chevron-down.svg" alt="" width="14" height="14"></button>
        <div id="profileMenu" class="profile-menu">
          <button id="myProfileBtn">My Profile</button>
          <button id="changePasswordBtn">Change Password</button>
          <button id="menuLogout">Log Out</button>
        </div>
      </div>
    </header>
