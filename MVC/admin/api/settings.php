<?php
require_once(__DIR__ . "/common.php");
require_once(__DIR__ . "/../models/AdminSetting.php");

if ($method === 'PUT') {
	$commission = validateNumber('commission', 'Commission', 0, 100);
	stopIfErrors();
	$settingModel = new AdminSetting();
	$settingModel->saveCommission((string) $commission);
	addLog("Updated platform commission to $commission%");
	success("Platform settings saved. Commission is now $commission%.", ['commission' => $commission]);
}
fail('Invalid Request', 405);
