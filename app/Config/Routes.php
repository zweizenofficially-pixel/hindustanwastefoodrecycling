<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Pages::home');
foreach (['about-us', 'food-waste-collection', 'food-waste-to-biogas', 'organic-fertilizer-agriculture', 'industrial-commercial-partnerships', 'contact-us'] as $slug) {
    $routes->get($slug, 'Pages::show/' . $slug);
}
$routes->get('knowledge-centre', 'Blog::index');
$routes->get('knowledge-centre/category/(:segment)', 'Blog::category/$1');
$routes->get('knowledge-centre/(:segment)', 'Blog::show/$1');
$routes->get('style-guide', 'StyleGuide::index');

// Enquiry forms: 5 submissions per IP per 10 minutes per form.
$routes->post('enquiry/(collection|industrial|contact)', 'Enquiries::submit/$1', ['filter' => 'throttle:5,600']);

// Admin. adminsession runs on admin/* from Config\Filters; adminauth guards everything but sign-in.
$routes->get('admin/login', 'Admin\Auth::login');
$routes->post('admin/login', 'Admin\Auth::attempt', ['filter' => 'throttle:20,900']);
$routes->group('admin', ['filter' => 'adminauth'], static function ($routes) {
    $routes->post('logout', 'Admin\Auth::logout');
    $routes->get('/', 'Admin\Dashboard::index', ['filter' => 'can:dashboard.view']);
});
