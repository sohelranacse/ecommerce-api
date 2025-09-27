<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Home::index');

$routes->group('api', function($routes){
    $routes->post('register', 'Auth::register');
    $routes->post('login', 'Auth::login');
    $routes->get('profile', 'Auth::profile');
    $routes->delete('delete-user/(:num)', 'Auth::deleteUser/$1');
    $routes->put('update-user/(:num)', 'Auth::updateUser/$1');
});