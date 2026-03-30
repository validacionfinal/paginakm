<?php
/**
 * API Routes - Definición de rutas REST
 * ⚠️ El orden IMPORTA - más específicas primero
 */

// 🔐 AUTH ROUTES
$router->post('/api/login', 'AuthController@login');
$router->post('/api/register', 'AuthController@register');
$router->get('/api/me', 'AuthController@me');
$router->post('/api/logout', 'AuthController@logout');
$router->post('/api/change-password', 'AuthController@changePassword');

// 📝 BLOG ROUTES (específicas primero)
$router->get('/api/blogs/count', 'BlogController@count');
$router->get('/api/blogs/search', 'BlogController@search');
$router->get('/api/blogs/{id}', 'BlogController@show');
$router->get('/api/blogs', 'BlogController@index');
$router->post('/api/blogs', 'BlogController@store');
$router->put('/api/blogs/{id}', 'BlogController@update');
$router->delete('/api/blogs/{id}', 'BlogController@destroy');

// 💌 LEADS ROUTES (específicas primero)
$router->get('/api/leads/count', 'LeadController@count');
$router->get('/api/leads/stream', 'LeadController@stream');
$router->get('/api/leads/search', 'LeadController@search');
$router->get('/api/leads/by-estado', 'LeadController@getByEstado');
$router->get('/api/leads/by-zip', 'LeadController@getByCodigoPostal');
$router->get('/api/leads/{id}', 'LeadController@show');
$router->get('/api/leads', 'LeadController@index');
$router->post('/api/leads', 'LeadController@store');
$router->delete('/api/leads/{id}', 'LeadController@destroy');
$router->patch('/api/leads/{id}/read', 'LeadController@toggleRead');

// 📮 ZIP CODES ROUTES (específicas primero)
$router->get('/api/zip/search', 'ZipController@search');
$router->get('/api/zip/estado/{estado}', 'ZipController@getByEstado');
$router->get('/api/zip/{zip}', 'ZipController@getCounties');

// 🏠 Health Check
$router->get('/api/health', function() {
    http_response_code(200);
    echo json_encode(['status' => 'ok', 'timestamp' => date('Y-m-d H:i:s')]);
    exit;
});
?>