<?php
require_once(__DIR__ . "/common.php");
require_once(__DIR__ . "/../models/AdminRevenue.php");

$revenueModel = new AdminRevenue();

function readMonth($id) {
	global $revenueModel;
	$row = [
		'month' => validateText('revenueMonth', 'Month', 8),
		'revenue' => validateNumber('revenueAmount', 'Revenue', 0, 9999999999),
		'orders' => validateNumber('revenueOrders', 'Number of orders', 0, 100000000)
	];
	if (floor($row['orders']) != $row['orders']) {
		addError('revenueOrders', 'Number of orders must be a whole number');
	}
	if ($revenueModel->monthTaken($row['month'], $id)) {
		addError('revenueMonth', 'Data for this month already exists');
	}
	stopIfErrors();
	return $row;
}

if ($method === 'GET') {
	success('', ['months' => $revenueModel->getMonths(), 'totals' => $revenueModel->getTotals()]);

} else if ($method === 'POST') {
	$r = readMonth(0);
	$revenueModel->addMonth($r['month'], $r['revenue'], (int) $r['orders']);
	addLog("Added monthly data for {$r['month']}");
	success("Monthly data for {$r['month']} added.", null, 201);

} else if ($method === 'PUT') {
	$id = getId();
	mustExist($revenueModel->findById($id));
	$r = readMonth($id);
	$revenueModel->updateMonth($id, $r['month'], $r['revenue'], (int) $r['orders']);
	addLog("Updated monthly data for {$r['month']}");
	success("Monthly data for {$r['month']} updated.");

} else if ($method === 'DELETE') {
	$id = getId();
	$row = mustExist($revenueModel->findById($id));
	$revenueModel->deleteMonth($id);
	addLog("Deleted monthly data for {$row['month']}");
	success('Monthly data deleted.');
}
fail('Invalid Request', 405);
