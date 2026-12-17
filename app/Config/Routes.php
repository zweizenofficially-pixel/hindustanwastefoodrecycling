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
$routes->get('sitemap.xml', 'Seo::sitemap');
$routes->get('robots.txt', 'Seo::robots');

// Enquiry forms: 5 submissions per IP per 10 minutes per form.
$routes->post('enquiry/(collection|industrial|contact)', 'Enquiries::submit/$1', ['filter' => 'throttle:5,600']);
$routes->post('track/click', 'Track::click', ['filter' => 'throttle:30,600']);

// Live chat (visitor side). Polling runs about every 4 s while the chat is open, 30 s otherwise.
$routes->post('chat/start', 'Chat::start', ['filter' => 'throttle:5,600']);
$routes->post('chat/send', 'Chat::send', ['filter' => 'throttle:40,600']);
$routes->get('chat/messages', 'Chat::messages', ['filter' => 'throttle:400,600']);

// Admin. adminsession runs on admin/* from Config\Filters; adminauth guards everything but sign-in.
$routes->get('admin/login', 'Admin\Auth::login');
$routes->post('admin/login', 'Admin\Auth::attempt', ['filter' => 'throttle:20,900']);
$routes->group('admin', ['filter' => 'adminauth', 'namespace' => 'App\Controllers\Admin'], static function ($routes) {
    $routes->post('logout', 'Auth::logout');
    $routes->get('/', 'Dashboard::index', ['filter' => 'can:dashboard.view']);

    $lead = '(collection|industrial|contact)/(:num)';
    $routes->get('leads', 'Leads::index', ['filter' => 'can:leads.view']);
    $routes->get('leads/export', 'Leads::export', ['filter' => 'can:leads.export']);
    $routes->get('leads/' . $lead, 'Leads::show/$1/$2', ['filter' => 'can:leads.view']);
    $routes->post('leads/' . $lead . '/update', 'Leads::update/$1/$2', ['filter' => 'can:leads.update']);
    $routes->post('leads/' . $lead . '/notes', 'Leads::note/$1/$2', ['filter' => 'can:leads.update']);
    $routes->post('leads/' . $lead . '/followups', 'Leads::followup/$1/$2', ['filter' => 'can:leads.update']);
    $routes->post('leads/' . $lead . '/delete', 'Leads::delete/$1/$2', ['filter' => 'can:leads.delete']);
    $routes->post('followups/(:num)', 'Leads::followupStatus/$1', ['filter' => 'can:leads.update']);

    $routes->get('chats', 'Chats::index', ['filter' => 'can:chat.manage']);
    $routes->get('chats/unread', 'Chats::unread', ['filter' => 'can:chat.manage']);
    $routes->get('chats/(:num)', 'Chats::show/$1', ['filter' => 'can:chat.manage']);
    $routes->get('chats/(:num)/messages', 'Chats::messages/$1', ['filter' => 'can:chat.manage']);
    $routes->post('chats/(:num)/reply', 'Chats::reply/$1', ['filter' => 'can:chat.manage']);
    $routes->post('chats/(:num)/update', 'Chats::update/$1', ['filter' => 'can:chat.manage']);
    $routes->post('chats/(:num)/lead', 'Chats::lead/$1', ['filter' => 'can:chat.manage,leads.update']);

    $routes->get('pages', 'Pages::index', ['filter' => 'can:cms.edit']);
    $routes->get('pages/(:num)/edit', 'Pages::edit/$1', ['filter' => 'can:cms.edit']);
    $routes->post('pages/(:num)', 'Pages::update/$1', ['filter' => 'can:cms.edit']);

    $routes->get('media', 'Media::index', ['filter' => 'can:media.manage']);
    $routes->post('media', 'Media::upload', ['filter' => 'can:media.manage']);
    $routes->post('media/(:num)', 'Media::update/$1', ['filter' => 'can:media.manage']);
    $routes->post('media/(:num)/delete', 'Media::delete/$1', ['filter' => 'can:media.manage']);

    $routes->get('posts', 'Posts::index', ['filter' => 'can:blog.edit']);
    $routes->get('posts/new', 'Posts::create', ['filter' => 'can:blog.edit']);
    $routes->post('posts', 'Posts::store', ['filter' => 'can:blog.edit']);
    $routes->get('posts/(:num)/edit', 'Posts::edit/$1', ['filter' => 'can:blog.edit']);
    $routes->post('posts/(:num)', 'Posts::update/$1', ['filter' => 'can:blog.edit']);
    $routes->post('posts/(:num)/delete', 'Posts::delete/$1', ['filter' => 'can:blog.edit']);

    $routes->get('categories', 'Categories::index', ['filter' => 'can:blog.edit']);
    $routes->post('categories', 'Categories::store', ['filter' => 'can:blog.edit']);
    $routes->post('categories/(:num)', 'Categories::update/$1', ['filter' => 'can:blog.edit']);
    $routes->post('categories/(:num)/delete', 'Categories::delete/$1', ['filter' => 'can:blog.edit']);

    $routes->get('settings', 'Settings::index', ['filter' => 'can:settings.manage']);
    $routes->post('settings', 'Settings::update', ['filter' => 'can:settings.manage']);
    $routes->get('theme', 'Theme::index', ['filter' => 'can:settings.manage']);
    $routes->post('theme', 'Theme::update', ['filter' => 'can:settings.manage']);
    $routes->get('menus', 'Menus::index', ['filter' => 'can:cms.edit']);
    $routes->post('menus', 'Menus::update', ['filter' => 'can:cms.edit']);

    $routes->get('users', 'Users::index', ['filter' => 'can:users.manage']);
    $routes->get('users/new', 'Users::create', ['filter' => 'can:users.manage']);
    $routes->post('users', 'Users::store', ['filter' => 'can:users.manage']);
    $routes->get('users/(:num)/edit', 'Users::edit/$1', ['filter' => 'can:users.manage']);
    $routes->post('users/(:num)', 'Users::update/$1', ['filter' => 'can:users.manage']);
    $routes->post('users/(:num)/delete', 'Users::delete/$1', ['filter' => 'can:users.manage']);
    $routes->get('roles', 'Roles::index', ['filter' => 'can:users.manage']);
    $routes->post('roles/(:num)', 'Roles::update/$1', ['filter' => 'can:users.manage']);

    $routes->get('activity', 'Activity::index', ['filter' => 'can:activity.view']);
    $routes->get('profile', 'Profile::index');
    $routes->post('profile', 'Profile::update');
});
