<?php if (!defined("NOVACART_PAGE")) { http_response_code(404); exit; } ?>
<form method="post" action="common/auth/controllers/AuthController.php?action=logout" id="logoutForm" hidden>
  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, "UTF-8") ?>">
</form>
