<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 *
 * Aturan akses:
 *   auth                   = semua role yang sudah login (termasuk pelaku)
 *   auth:admin,superadmin  = pengelola
 *   auth:superadmin        = superadmin saja
 *
 * Semua aksi yang mengubah data memakai POST supaya terlindungi CSRF.
 */

// ── Login ──
$routes->get('/',           'AuthController::login');
$routes->get('auth/login',  'AuthController::login');
$routes->post('auth/login', 'AuthController::doLogin');
$routes->get('auth/logout', 'AuthController::logout');

// ── Halaman untuk semua role ──
$routes->get('dashboard', 'DashboardController::index', ['filter' => 'auth']);
$routes->get('history',   'HistoryController::index',   ['filter' => 'auth']);
$routes->get('scenarios', 'ScenarioController::index',  ['filter' => 'auth']);
$routes->get('scenarios/paparan/(:num)', 'ScenarioController::paparan/$1', ['filter' => 'auth']);

// ── Pengelola: jenis unsur & skenario ──
$routes->group('unit-types', ['filter' => 'auth:admin,superadmin'], static function ($routes) {
    $routes->get('/',              'UnitTypeController::index');
    $routes->post('store',         'UnitTypeController::store');
    $routes->post('update/(:num)', 'UnitTypeController::update/$1');
    $routes->post('delete/(:num)', 'UnitTypeController::delete/$1');
});

$routes->group('scenarios', ['filter' => 'auth:admin,superadmin'], static function ($routes) {
    $routes->get('susun/(:num)',      'ScenarioController::susun/$1');
    $routes->post('duplicate/(:num)', 'ScenarioController::duplicate/$1');
    $routes->post('store',         'ScenarioController::store');
    $routes->post('delete/(:num)', 'ScenarioController::delete/$1');
});

// ── Superadmin: user & peta ──
$routes->group('users', ['filter' => 'auth:superadmin'], static function ($routes) {
    $routes->get('/',                      'UserController::index');
    $routes->post('store',                 'UserController::store');
    $routes->post('update/(:num)',         'UserController::update/$1');
    $routes->post('delete/(:num)',         'UserController::delete/$1');
    $routes->post('reset-password/(:num)', 'UserController::resetPassword/$1');
});

$routes->group('map-settings', ['filter' => 'auth:superadmin'], static function ($routes) {
    $routes->get('/',                  'MapController::index');
    $routes->post('upload',            'MapController::upload');
    $routes->post('save-google',       'MapController::saveGoogleMap');
    $routes->post('set-active/(:num)', 'MapController::setActive/$1');
    $routes->post('delete/(:num)',     'MapController::delete/$1');
});

// ── API semua role ──
$routes->group('api', ['filter' => 'auth'], static function ($routes) {
    $routes->get('socket-token',              'SocketController::token');
    $routes->get('map/active',                'MapController::getActive');
    $routes->get('unit-types',                'UnitTypeController::getAll');
    $routes->get('units',                     'UnitController::getAll');
    $routes->get('units/trails',              'UnitController::getTrails');
    $routes->get('units/history',             'HistoryController::getHistory');
    $routes->get('history',                   'HistoryController::getHistory');
    $routes->get('scenarios/list',            'ScenarioController::listApi');
    $routes->get('scenarios/(:num)/phases',   'ScenarioController::getPhases/$1');

    // Menggeser unit boleh dilakukan semua role
    $routes->post('units/update-pos/(:num)',  'UnitController::updatePosition/$1');
});

// ── API pengelola ──
$routes->group('api', ['filter' => 'auth:admin,superadmin'], static function ($routes) {
    $routes->post('units/store',                     'UnitController::store');
    $routes->post('units/update/(:num)',             'UnitController::update/$1');
    $routes->post('units/delete/(:num)',             'UnitController::delete/$1');
    $routes->post('units/set-start/(:num)',          'UnitController::setStartPoint/$1');
    $routes->post('history/reset-unit/(:num)',       'HistoryController::resetByUnit/$1');
    $routes->post('scenarios/(:num)/phases',         'ScenarioController::savePhases/$1');
    $routes->post('map/(:num)/scale',                'MapController::saveScale/$1');
});

// ── API superadmin ──
$routes->post('api/history/reset-all', 'HistoryController::resetAll', ['filter' => 'auth:superadmin']);

$routes->set404Override(static function () {
    return view('errors/html/error_404');
});
