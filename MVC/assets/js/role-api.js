// Shared XMLHttpRequest helper. Each role calls its own PHP API.
function roleRequest(role, method, file, data, success, failure) {
  const request = new XMLHttpRequest();
  request.open(method, role + "/api/" + file, true);
  request.timeout = 15000;
  if (method !== "GET") {
    request.setRequestHeader("X-CSRF-Token", document.querySelector('meta[name="csrf-token"]').content);
  }
  if (data !== null && !(data instanceof FormData)) {
    request.setRequestHeader("Content-Type", "application/json");
    data = JSON.stringify(data);
  }
  request.onreadystatechange = function () {
    if (request.readyState !== 4) return;
    if (request.status === 401) {
      window.location.replace("common/auth/controllers/AuthController.php");
      return;
    }
    if (request.status === 204) {
      success();
      return;
    }
    if (request.status === 0) {
      failure("Could not reach the server. Please try again.");
      return;
    }
    let response;
    try {
      response = JSON.parse(request.responseText);
    } catch {
      failure("The server returned an unexpected response.");
      return;
    }
    if (request.status >= 200 && request.status < 300) {
      success(response);
    } else {
      failure(response.error || "The request could not be completed.");
    }
  };
  request.send(data);
}

function safeText(value) {
  return String(value ?? "").replace(/[&<>"']/g, function (character) {
    const entities = { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#039;" };
    return entities[character];
  });
}
