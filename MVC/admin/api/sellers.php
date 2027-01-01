<?php
require_once(__DIR__ . "/common.php");
require_once(__DIR__ . "/../models/AdminSeller.php");

$sellerModel = new AdminSeller();

function readSeller($id) {
	global $sellerModel;
	$seller = [
		'storeName' => validateText('sellerStoreName', 'Store name', 100, 2),
		'owner' => validateText('sellerOwner', 'Applicant name', 100),
		'date' => validateDate('sellerDate', 'Application date'),
		'info' => validateText('sellerInfo', 'Store information', 500),
		'status' => validateChoice('sellerStatus', 'status', ['Pending', 'Verified', 'Rejected'])
	];
	$otherId = $sellerModel->findIdByName($seller['storeName']);
	if ($otherId !== null && $otherId != $id) {
		addError('sellerStoreName', 'This store name already exists');
	}
	stopIfErrors();
	return $seller;
}

if ($method === 'GET') {
	success('', ['sellers' => $sellerModel->getSellers(), 'stats' => $sellerModel->getStats()]);

} else if ($method === 'POST') {
	$s = readSeller(0);
	$sellerModel->addSeller($s['storeName'], $s['owner'], $s['date'], $s['info'], $s['status']);
	addLog("Added seller application {$s['storeName']}");
	success('Seller application added.', null, 201);

} else if ($method === 'PUT') {
	$id = getId();
	mustExist($sellerModel->findById($id));
	$s = readSeller($id);
	$sellerModel->updateSeller($id, $s['storeName'], $s['owner'], $s['date'], $s['info'], $s['status']);
	addLog("Updated seller application {$s['storeName']}");
	success('Seller application updated.');

} else if ($method === 'PATCH') {   // verify or reject
	$id = getId();
	$seller = mustExist($sellerModel->findById($id));
	$status = validateChoice('status', 'status', ['Verified', 'Rejected']);
	stopIfErrors();
	$sellerModel->setStatus($id, $status);
	addLog("$status seller {$seller['storeName']}");
	success("{$seller['storeName']} has been " . strtolower($status) . '.');

} else if ($method === 'DELETE') {
	$id = getId();
	$seller = mustExist($sellerModel->findById($id));
	$sellerModel->deleteSeller($id);
	addLog("Deleted seller application {$seller['storeName']}");
	success('Seller application deleted.');
}
fail('Invalid Request', 405);
