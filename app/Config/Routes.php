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
