<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET,POST,PUT,DELETE");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once 'core/Router.php';
require_once 'controllers/ContactController.php';

$router = new Router();
$controller = new ContactController();

// Define Routes
$router->get('/api/contacts', [$controller, 'getAll']);
$router->post('/api/contacts', [$controller, 'create']);
$router->get('/api/contacts/{id}', [$controller, 'getOne']);
$router->put('/api/contacts/{id}', [$controller, 'update']);
$router->delete('/api/contacts/{id}', [$controller, 'delete']);

// Dispatch
$router->run();
