<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Home::index');

$routes->group('api/v1', function($routes){
    $routes->post('register', 'Auth::register');
    $routes->post('login', 'Auth::login');
    $routes->get('profile', 'Auth::profile');
    $routes->delete('delete-user/(:num)', 'Auth::deleteUser/$1');
    $routes->put('update-user/(:num)', 'Auth::updateUser/$1');

    // Products
    $routes->get('products', 'Products::index');
    $routes->get('products/(:num)', 'Products::show/$1');
    $routes->post('products', 'Products::create'); // admin only
    $routes->put('products/(:num)', 'Products::update/$1'); // admin only
    $routes->delete('products/(:num)', 'Products::delete/$1'); // admin only

    // Categories & Brands (brands CRUD omitted for brevity)
    $routes->get('categories', 'Categories::index');
    $routes->get('categories/(:num)', 'Categories::show/$1');
    $routes->get('categories/(:num)/products', 'Categories::products/$1');
    $routes->post('categories', 'Categories::create'); // admin
    $routes->put('categories/(:num)', 'Categories::update/$1');
    $routes->delete('categories/(:num)', 'Categories::delete/$1');

    // Brands
    $routes->get('brands', 'Brands::index');
    $routes->get('brands/(:num)', 'Brands::show/$1');
    $routes->get('brands/(:num)/products', 'Brands::products/$1');
    $routes->post('brands', 'Brands::create'); // admin
    $routes->put('brands/(:num)', 'Brands::update/$1');
    $routes->delete('brands/(:num)', 'Brands::delete/$1');

    // Cart
    $routes->get('cart', 'Cart::index');
    $routes->post('cart/add', 'Cart::add');
    $routes->put('cart/update/(:num)', 'Cart::update/$1');
    $routes->delete('cart/remove/(:num)', 'Cart::remove/$1');
    $routes->delete('cart/clear', 'Cart::clear');

    // Wishlist
    $routes->get('wishlist', 'Wishlist::index');
    $routes->post('wishlist/add', 'Wishlist::add');
    $routes->delete('wishlist/remove/(:num)', 'Wishlist::remove/$1');

    // Orders
    $routes->post('orders', 'Orders::create');
    $routes->get('orders', 'Orders::index');
    $routes->get('orders/(:num)', 'Orders::show/$1');
    $routes->put('orders/(:num)/status', 'Orders::updateStatus/$1'); // admin only

    // Payments
    $routes->post('payments/create', 'Payments::create');
    $routes->post('payments/verify', 'Payments::verify');
    $routes->get('payments/history', 'Payments::history');

    // Reviews
    $routes->post('reviews', 'Reviews::create');
    $routes->get('reviews/(:num)', 'Reviews::listByProduct/$1');
    $routes->delete('reviews/(:num)', 'Reviews::delete/$1');
});