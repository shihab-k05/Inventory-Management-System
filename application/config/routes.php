<?php
defined('BASEPATH') or exit('No direct script access allowed');

$route['default_controller'] = 'Auth';
$route['404_override'] = '';
$route['translate_uri_dashes'] = FALSE;

// Auth
$route['login']  = 'Auth/index';
$route['logout'] = 'Auth/logout';

// Dashboard
$route['dashboard'] = 'Dashboard/index';

// Users
$route['users']               = 'Users/index';
$route['users/save']          = 'Users/save';
$route['users/edit/(:num)']   = 'Users/edit/$1';
$route['users/update']        = 'Users/update';
$route['users/delete/(:num)'] = 'Users/delete/$1';

// Permissions
$route['permissions']       = 'Permissions/index';
$route['permissions/save']  = 'Permissions/save';

// Categories
$route['categories']               = 'Categories/index';
$route['categories/save']          = 'Categories/save';
$route['categories/edit/(:num)']   = 'Categories/edit/$1';
$route['categories/delete/(:num)'] = 'Categories/delete/$1';

// Subcategories
$route['subcategories']               = 'Subcategories/index';
$route['subcategories/save']          = 'Subcategories/save';
$route['subcategories/edit/(:num)']   = 'Subcategories/edit/$1';
$route['subcategories/delete/(:num)'] = 'Subcategories/delete/$1';
$route['subcategories/by_category']   = 'Subcategories/by_category';

// Items
$route['items']               = 'Items/index';
$route['items/save']          = 'Items/save';
$route['items/edit/(:num)']   = 'Items/edit/$1';
$route['items/delete/(:num)'] = 'Items/delete/$1';

// Stock IN
$route['stockin']             = 'Stockin/index';
$route['stockin/save']        = 'Stockin/save';

// Stock OUT
$route['stockout']            = 'Stockout/index';
$route['stockout/fetch_batch'] = 'Stockout/fetch_batch';
$route['stockout/save']       = 'Stockout/save';

// Sales
$route['sales']                       = 'Sales/index';
$route['sales/history']               = 'Sales/history';
$route['sales/edit/(:num)']           = 'Sales/edit/$1';
$route['sales/order_details']         = 'Sales/order_details';
$route['sales/create_order']          = 'Sales/create_order';
$route['sales/get_subcategories']     = 'Sales/get_subcategories';
$route['sales/get_items']             = 'Sales/get_items';
$route['sales/add_item']              = 'Sales/add_item';
$route['sales/order_items']           = 'Sales/order_items';
$route['sales/save_edit']              = 'Sales/save_edit';
$route['sales/update_customer']       = 'Sales/update_customer';
$route['sales/update_item_qty']       = 'Sales/update_item_qty';
$route['sales/remove_item']           = 'Sales/remove_item';

// Units
$route['units']               = 'Units/index';
$route['units/save']          = 'Units/save';
$route['units/edit/(:num)']   = 'Units/edit/$1';
$route['units/delete/(:num)'] = 'Units/delete/$1';

// Customers
$route['customers']               = 'Customers/index';
$route['customers/save']          = 'Customers/save';
$route['customers/edit/(:num)']   = 'Customers/edit/$1';
$route['customers/delete/(:num)'] = 'Customers/delete/$1';
