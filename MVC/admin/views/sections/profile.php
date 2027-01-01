      <!-- My profile -->
      <section id="section-profile" class="section">
        <div class="page-header">
          <span class="icon"><img src="../../assets/icons/profile.svg" alt="" width="28" height="28"></span>
          <div>
            <h1>My Profile</h1>
            <p>View and update your administrator profile.</p>
          </div>
          <button id="editProfileBtn" class="btn right">Edit Profile</button>
        </div>

        <div class="card">
          <div class="profile-head">
            <div id="profileInitial" class="profile-picture" role="img" aria-label="Profile picture">A</div>
            <div class="picture-actions">
              <h3>Profile Picture</h3>
              <p class="hint">PNG, JPG or WEBP, up to 2 MB.</p>
              <input type="file" id="pictureInput" accept="image/png, image/jpeg, image/webp" hidden>
              <button type="button" id="changePictureBtn" class="btn">Change Picture</button>
              <!-- <button type="button" id="folderPictureBtn" class="btn light">Use Pictures Folder</button> -->
              <button type="button" id="removePictureBtn" class="btn light">Remove Picture</button>
              <span class="error" id="pictureError"></span>
            </div>
          </div>

          <h3>Profile Details</h3>
          <div class="profile-info">
            <p><span>Name</span> <strong id="profileName"></strong></p>
            <p><span>Email</span> <strong id="profileEmail"></strong></p>
            <p><span>Contact No</span> <strong id="profilePhone"></strong></p>
            <p><span>Date of Birth</span> <strong id="profileBirth"></strong></p>
            <p><span>Address</span> <strong id="profileAddress"></strong></p>
            <p><span>Role</span> <strong id="profileRole"></strong></p>
            <p><span>Joined Date</span> <strong id="profileJoined"></strong></p>
          </div>
        </div>
      </section>
