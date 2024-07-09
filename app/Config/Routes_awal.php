<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Home::index');
$routes->post('api/auth/login', 'Api\Auth::login');
$routes->post('api/auth/profile', 'Api\Auth::profile');
$routes->post('api/auth/save-fcmtoken', 'Api\Auth::saveFcmtoken');
$routes->post('api/notifications/send/(:num)/(:num)/(:any)', 'Api\Auth::saveFcmtoken');
$routes->resource('todo');
$routes->resource('api/surattugas');
$routes->resource('api/ruang');
$routes->post('api/todo/(:num)/toggle', 'Api\Todo::toggle/$1');
$routes->resource('buatsuratthreadchat');
$routes->get('api/crypto/ping', 'Api\Crypto::ping');