// Show or hide the typed password (checkbox)
document.getElementById("showPassword").addEventListener("change", function (event) {
  document.getElementById("password").type = event.target.checked ? "text" : "password";
});
