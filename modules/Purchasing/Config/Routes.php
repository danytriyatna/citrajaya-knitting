<?php

$routes->group('purchasing/purchase-order', ['namespace' => 'Modules\Purchasing\Controllers'], static function ($routes) {
  $routes->get('/', 'PurchaseOrder::index');
  $routes->get('print/(:any)', 'PurchaseOrder::print/$1');
  $routes->post('list', 'PurchaseOrder::lists');
  $routes->post('save', 'PurchaseOrder::save');
  $routes->post('set-status', 'PurchaseOrder::set_status');
  $routes->get('form', 'PurchaseOrder::form');
  $routes->get('form/(:any)', 'PurchaseOrder::form/$1');
  $routes->get('check-unit-price', 'PurchaseOrder::checkUnitPrice');
  $routes->get('print_excel_lists/(:any)/(:any)', 'PurchaseOrder::print_excel_lists/$1/$2');
});

$routes->group('purchasing/receive-item', ['namespace' => 'Modules\Purchasing\Controllers'], static function ($routes) {
  $routes->get('/', 'ReceiveItem::index');
  $routes->get('form', 'ReceiveItem::form');
  $routes->get('print/(:any)', 'ReceiveItem::print/$1');
  $routes->post('list', 'ReceiveItem::lists');
  $routes->post('list-barang', 'ReceiveItem::listsBarang');
  $routes->get('data-po', 'ReceiveItem::dataPo');
  $routes->post('save', 'ReceiveItem::save');
  $routes->get('form/(:any)', 'ReceiveItem::form/$1');
  $routes->get('check-lot', 'ReceiveItem::checkLotsNo');
});

$routes->group('purchasing/purchase-return', ['namespace' => 'Modules\Purchasing\Controllers'], static function ($routes) {
  $routes->get('/', 'PurchaseReturn::index');
  $routes->post('list', 'PurchaseReturn::lists');
  $routes->get('form', 'PurchaseReturn::form');
  $routes->get('form/(:any)', 'PurchaseReturn::form/$1');
  $routes->get('receive-list', 'PurchaseReturn::receiveList');
  $routes->get('receive-items/(:num)', 'PurchaseReturn::receiveItems/$1');
  $routes->post('save', 'PurchaseReturn::save');
  $routes->post('approve', 'PurchaseReturn::approve');
  $routes->get('print/(:any)', 'PurchaseReturn::print/$1');
  $routes->get('delete/(:any)', 'PurchaseReturn::delete/$1');
});

$routes->group('purchasing/purchase-payment', ['namespace' => 'Modules\Purchasing\Controllers'], static function ($routes) {
  $routes->get('/', 'PurchasePayment::index');
  $routes->get('print/(:any)', 'PurchasePayment::print/$1');
  $routes->get('form', 'PurchasePayment::form');
  $routes->post('list', 'PurchasePayment::lists');
  $routes->post('save', 'PurchasePayment::save');
  $routes->get('form/(:any)', 'PurchasePayment::form/$1');
  $routes->get('list-payment', 'PurchasePayment::getDataPayment');
  $routes->get('available-credits', 'PurchasePayment::availableCredits');
});
