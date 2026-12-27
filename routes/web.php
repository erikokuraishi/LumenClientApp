<?php

/** @var \Laravel\Lumen\Routing\Router $router */

$router->get('/', function () use ($router) {
    return $router->app->version();
});

$router->get('/posts/get-request-json', 'PostsController@getRequestJson');
$router->get('/posts/post-request-json', 'PostsController@postRequestJson');

// Form input post
$router->get('/posts/create', 'PostsController@create');
$router->post('/posts/create', 'PostsController@store');

// Web Service XML
$router->get('/posts/get-request-xml', 'PostsController@getRequestXml');
$router->get('/posts/post-request-xml', 'PostsController@postRequestXml');
$router->get('/posts/create-xml', 'PostsController@createXml');
$router->post('/posts/create-xml', 'PostsController@storeXml');
