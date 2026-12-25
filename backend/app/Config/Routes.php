<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Every address the API answers to is listed here. Anything else is a 404.
 * There is deliberately no "register" route: accounts only come from invitations.
 *
 * @var RouteCollection $routes
 */
$routes->group('api', static function (RouteCollection $routes): void {
    // ---- Open to anyone ----------------------------------------------------
    $routes->get('health', 'Health::index');
    $routes->get('auth/me', 'Auth::me');
    $routes->post('auth/login', 'Auth::login');
    $routes->post('auth/logout', 'Auth::logout');

    // One-time links. The token itself is the proof that you may use them.
    $routes->post('invitations/check', 'OneTimeLinks::checkInvitation');
    $routes->post('invitations/accept', 'OneTimeLinks::acceptInvitation');
    $routes->post('password-resets/check', 'OneTimeLinks::checkReset');
    $routes->post('password-resets/complete', 'OneTimeLinks::completeReset');

    // ---- Logged-in users ---------------------------------------------------
    $routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes): void {
        $routes->post('auth/password', 'Auth::changePassword');

        $routes->get('records', 'Records::index');
        $routes->post('records', 'Records::create');
        $routes->get('records/(:num)', 'Records::show/$1');
        $routes->put('records/(:num)', 'Records::update/$1');
        $routes->delete('records/(:num)', 'Records::delete/$1');
        $routes->post('records/(:num)/restore', 'Records::restore/$1');

        $routes->post('records/(:num)/attachments', 'Attachments::create/$1');
        $routes->get('attachments/(:num)', 'Attachments::show/$1');
        $routes->delete('attachments/(:num)', 'Attachments::delete/$1');

        $routes->get('export/csv', 'Exports::csv');
        $routes->get('export/pdf', 'Exports::pdf');
    });

    // ---- Administrators ----------------------------------------------------
    $routes->group('admin', ['filter' => 'admin'], static function (RouteCollection $routes): void {
        $routes->get('users', 'Admin\Users::index');
        $routes->patch('users/(:num)', 'Admin\Users::update/$1');
        $routes->post('users/(:num)/reset-link', 'Admin\Users::resetLink/$1');

        $routes->get('invitations', 'Admin\Invitations::index');
        $routes->post('invitations', 'Admin\Invitations::create');
        $routes->delete('invitations/(:num)', 'Admin\Invitations::delete/$1');
    });
});
