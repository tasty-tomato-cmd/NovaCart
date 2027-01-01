<?php
require_once(__DIR__ . "/common.php");
require_once(__DIR__ . "/../models/AdminSeller.php");
require_once(__DIR__ . "/../models/AdminProduct.php");

$productModel = new AdminProduct();
$sellerModel = new AdminSeller();

function readProduct() {
	global $sellerModel;
	$product = [
		'name' => validateText('productName', 'Product name', 150),
		'price' => validateNumber('productPrice', 'Price', 0, 99999999),
		'reason' => validateText('productReason', 'Report reason', 255),
		'date' => validateDate('productDate', 'Report date'),
		'status' => validateChoice('productStatus', 'status', ['Pending', 'Approved', 'Rejected', 'Removed'])
	];
	$store = validateText('productSeller', 'Seller name', 100);
	$product['sellerId'] = $sellerModel->findIdByName($store);
	if ($product['sellerId'] === null) {
		addError('productSeller', 'No store has this name. Add it in Seller Verification first.');
	}
	stopIfErrors();
	return $product;
}

if ($method === 'GET') {
	$stores = array_column($sellerModel->getSellers(), 'storeName');
	success('', ['products' => $productModel->getReports(), 'stats' => $productModel->getStats(), 'stores' => $stores]);

} else if ($method === 'POST') {
	$p = readProduct();
	$productModel->addReport($p['sellerId'], $p['name'], $p['price'], $p['reason'], $p['date'], $p['status']);
	addLog("Added product report for {$p['name']}");
	success('Reported product added.', null, 201);

} else if ($method === 'PUT') {
	$report = mustExist($productModel->findById(getId()));
	$p = readProduct();
	$productModel->updateReport($report['id'], $report['productId'], $p['sellerId'], $p['name'], $p['price'], $p['reason'], $p['date'], $p['status']);
	addLog("Updated product report for {$p['name']}");
	success('Reported product updated.');

} else if ($method === 'PATCH') {   // approve, reject or remove
	$report = mustExist($productModel->findById(getId()));
	$status = validateChoice('status', 'status', ['Approved', 'Rejected', 'Removed']);
	stopIfErrors();
	$productModel->setStatus($report['productId'], $status);
	addLog("$status product {$report['name']}");
	success("{$report['name']} has been " . strtolower($status) . '.');

} else if ($method === 'DELETE') {
	$report = mustExist($productModel->findById(getId()));
	$productModel->deleteReport($report);
	addLog("Deleted product report for {$report['name']}");
	success('Reported product deleted.');
}
fail('Invalid Request', 405);
