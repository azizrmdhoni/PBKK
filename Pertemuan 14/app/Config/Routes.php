<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'HomeController::index');
$routes->get('events', 'HomeController::catalog');
$routes->get('events/(:segment)', 'HomeController::event/$1');
$routes->get('login', 'AuthController::login');
$routes->get('register', 'AuthController::register');
$routes->get('forgot-password', 'AuthController::forgot');
$routes->get('reset-password/(:segment)', 'AuthController::reset/$1');
$routes->post('auth/login', 'AuthController::processLogin');
$routes->post('auth/register', 'AuthController::processRegister');
$routes->post('auth/forgot', 'AuthController::sendReset');
$routes->post('auth/reset', 'AuthController::changePassword');
$routes->post('logout', 'AuthController::logout', ['filter' => 'auth']);

$routes->group('customer', ['filter' => 'auth:customer'], static function ($routes) {
    $routes->get('dashboard', 'CustomerController::dashboard');
    $routes->get('checkout/(:num)', 'CustomerController::checkout/$1');
    $routes->get('bookings', 'CustomerController::bookings');
    $routes->post('bookings', 'CustomerController::reserve');
    $routes->get('bookings/(:segment)', 'CustomerController::booking/$1');
    $routes->get('bookings/(:segment)/receipt', 'CustomerController::receipt/$1');
    $routes->post('bookings/(:segment)/cancel', 'CustomerController::cancel/$1');
    $routes->post('payments', 'CustomerController::pay');
    $routes->post('bookings/(:segment)/payment-status', 'CustomerController::refreshPayment/$1');
    $routes->post('payments/demo', 'CustomerController::demoPayment');
    $routes->get('tickets', 'CustomerController::tickets');
    $routes->get('tickets/(:segment)', 'CustomerController::ticket/$1');
    $routes->get('tickets/(:segment)/pdf', 'CustomerController::ticketPdf/$1');
    $routes->post('tickets/(:segment)/email', 'CustomerController::emailTicket/$1');
});
$routes->get('profile', 'AuthController::profile', ['filter' => 'auth']);
$routes->post('profile', 'AuthController::updateProfile', ['filter' => 'auth']);
$routes->post('webhooks/payment', 'CustomerController::webhook');

foreach (['admin', 'organizer', 'officer'] as $role) {
    $routes->group($role, ['filter' => 'auth:' . $role], static function ($routes) use ($role) {
        $routes->get('dashboard', 'ManagementController::dashboard');
        $routes->get('check-in', 'ManagementController::checkIn');
        $routes->post('check-in', 'ManagementController::scan');
        if ($role === 'officer') {
            return;
        }
        $routes->get('events', 'ManagementController::events');
        $routes->get('events/new', 'ManagementController::editEvent');
        $routes->get('events/(:num)', 'ManagementController::editEvent/$1');
        $routes->post('events', 'ManagementController::saveEvent');
        $routes->put('events/(:num)', 'ManagementController::saveEvent/$1');
        $routes->delete('events/(:num)', 'ManagementController::archiveEvent/$1');
        $routes->post('events/(:num)/tickets', 'ManagementController::saveTicket/$1');
        $routes->post('events/(:num)/officers', 'ManagementController::assignOfficer/$1');
        $routes->post('events/(:num)/officers/(:num)/remove', 'ManagementController::removeOfficer/$1/$2');
        $routes->get('bookings', 'ManagementController::orders');
        $routes->get('payments', 'ManagementController::payments');
        $routes->post('payments/(:num)', 'ManagementController::verifyPayment/$1');
        $routes->get('tickets', 'ManagementController::issuedTickets');
        $routes->get('reports', 'ManagementController::reports');
        $routes->get('reports/(:segment)', 'ManagementController::export/$1');
        if ($role === 'admin') {
            $routes->get('users', 'ManagementController::users');
            $routes->post('users', 'ManagementController::saveUser');
            $routes->post('users/(:num)', 'ManagementController::saveUser/$1');
            $routes->get('categories', 'ManagementController::categories');
            $routes->post('categories', 'ManagementController::saveCategory');
            $routes->post('categories/(:num)', 'ManagementController::saveCategory/$1');
        }
    });
}
