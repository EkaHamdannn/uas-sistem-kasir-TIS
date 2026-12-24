<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Auth::home');
$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::attempt');
$routes->post('logout', 'Auth::logout');

// Authenticated routes (Pemilik & Kasir)
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    // Produk (lihat untuk semua peran)
    $routes->get('products', 'Products::index');

    // Transaksi Kasir & Riwayat
    $routes->get('sales/pos', 'Sales::pos');
    $routes->get('sales/search-products', 'Sales::searchProducts');
    $routes->post('sales/store', 'Sales::store');
    $routes->get('sales', 'Sales::index');
    $routes->get('sales/detail/(:num)', 'Sales::detail/$1');
    $routes->get('sales/receipt/(:num)', 'Sales::receipt/$1');

    // Stok Masuk & Pelunasan Tempo
    $routes->get('stock-ins', 'StockIns::index');
    $routes->get('stock-ins/create', 'StockIns::create');
    $routes->post('stock-ins/store', 'StockIns::store');
    $routes->get('stock-ins/tempo', 'StockIns::tempo');
    $routes->get('stock-ins/detail/(:num)', 'StockIns::detail/$1');
    $routes->post('stock-ins/settle/(:num)', 'StockIns::settle/$1');

    // Pengeluaran
    $routes->get('expenses', 'Expenses::index');
    $routes->post('expenses/store', 'Expenses::store');
    $routes->get('expenses/edit/(:num)', 'Expenses::edit/$1');
    $routes->post('expenses/update/(:num)', 'Expenses::update/$1');
    $routes->post('expenses/delete/(:num)', 'Expenses::delete/$1');

    // Tutup Kas Harian
    $routes->get('cash-closings', 'CashClosings::index');
    $routes->post('cash-closings/store', 'CashClosings::store');
    $routes->get('cash-closings/detail/(:num)', 'CashClosings::detail/$1');

    // Pemilik only routes
    $routes->group('', ['filter' => 'role:pemilik'], static function ($routes) {
        $routes->get('dashboard', 'Dashboard::index');

        // Pembatalan transaksi khusus pemilik
        $routes->post('sales/cancel/(:num)', 'Sales::cancel/$1');

        // Produk CRUD khusus pemilik
        $routes->get('products/create', 'Products::create');
        $routes->post('products/store', 'Products::store');
        $routes->get('products/edit/(:num)', 'Products::edit/$1');
        $routes->post('products/update/(:num)', 'Products::update/$1');
        $routes->post('products/toggle/(:num)', 'Products::toggle/$1');
        $routes->post('products/delete/(:num)', 'Products::delete/$1');

        // Kategori CRUD
        $routes->get('categories', 'Categories::index');
        $routes->post('categories/store', 'Categories::store');
        $routes->post('categories/update/(:num)', 'Categories::update/$1');
        $routes->post('categories/delete/(:num)', 'Categories::delete/$1');

        // Pemasok CRUD
        $routes->get('suppliers', 'Suppliers::index');
        $routes->post('suppliers/store', 'Suppliers::store');
        $routes->post('suppliers/update/(:num)', 'Suppliers::update/$1');
        $routes->post('suppliers/delete/(:num)', 'Suppliers::delete/$1');

        // Pengguna CRUD
        $routes->get('users', 'Users::index');
        $routes->post('users/store', 'Users::store');
        $routes->post('users/update/(:num)', 'Users::update/$1');
        $routes->post('users/toggle/(:num)', 'Users::toggle/$1');

        // Laporan khusus pemilik
        $routes->get('reports', 'Reports::index');
    });
});
