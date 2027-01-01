<?php
require_once(__DIR__ . "/common.php");
require_once(__DIR__ . "/../models/AdminCategory.php");

$categoryModel = new AdminCategory();

function readName($id) {
	global $categoryModel;
	$name = validateText('categoryName', 'Category name', 60, 2);
	if ($categoryModel->nameTaken($name, $id)) {
		addError('categoryName', 'This category already exists');
	}
	stopIfErrors();
	return $name;
}

if ($method === 'GET') {
	success('', ['categories' => $categoryModel->getCategories()]);

} else if ($method === 'POST') {
	$name = readName(0);
	$categoryModel->addCategory($name);
	addLog("Added category $name");
	success("Category added: $name.", null, 201);

} else if ($method === 'PUT') {
	$id = getId();
	mustExist($categoryModel->findById($id));
	$name = readName($id);
	$categoryModel->updateCategory($id, $name);
	addLog("Updated category $name");
	success("Category updated: $name.");

} else if ($method === 'DELETE') {
	$id = getId();
	$category = mustExist($categoryModel->findById($id));
	$categoryModel->deleteCategory($id);
	addLog("Deleted category {$category['name']}");
	success('Category deleted.');
}
fail('Invalid Request', 405);
