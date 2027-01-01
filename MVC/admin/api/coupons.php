<?php
require_once(__DIR__ . "/common.php");
require_once(__DIR__ . "/../models/AdminCoupon.php");

$couponModel = new AdminCoupon();

function readCoupon($id) {
	global $couponModel;
	$coupon = [
		'code' => strtoupper(validateText('couponCode', 'Coupon code', 30)),
		'type' => validateChoice('couponType', 'discount type', ['Percentage', 'Fixed']),
		'value' => validateNumber('couponValue', 'Discount value', 1, 99999999),
		'expiry' => validateDate('couponExpiry', 'Expiry date')
	];
	if ($coupon['code'] !== '' && !preg_match('/^[A-Z0-9]+$/', $coupon['code'])) {
		addError('couponCode', 'Use letters and digits only, no spaces');
	}
	if ($coupon['type'] === 'Percentage' && $coupon['value'] > 100) {
		addError('couponValue', 'A percentage discount cannot be more than 100');
	}
	if ($couponModel->codeTaken($coupon['code'], $id)) {
		addError('couponCode', 'This coupon code already exists');
	}
	stopIfErrors();
	return $coupon;
}

if ($method === 'GET') {
	success('', ['coupons' => $couponModel->getCoupons()]);

} else if ($method === 'POST') {
	$c = readCoupon(0);
	$couponModel->addCoupon($c['code'], $c['type'], $c['value'], $c['expiry']);
	addLog("Added coupon {$c['code']}");
	success("Coupon {$c['code']} added.", null, 201);

} else if ($method === 'PUT') {
	$id = getId();
	mustExist($couponModel->findById($id));
	$c = readCoupon($id);
	$couponModel->updateCoupon($id, $c['code'], $c['type'], $c['value'], $c['expiry']);
	addLog("Updated coupon {$c['code']}");
	success("Coupon {$c['code']} updated.");

} else if ($method === 'DELETE') {
	$id = getId();
	$coupon = mustExist($couponModel->findById($id));
	$couponModel->deleteCoupon($id);
	addLog("Deleted coupon {$coupon['code']}");
	success('Coupon deleted.');
}
fail('Invalid Request', 405);
