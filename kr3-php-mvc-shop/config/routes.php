<?php
declare(strict_types=1);

/**
 * Маршруты приложения, которых нет в dataset (routes.csv содержит обязательный минимум).
 * Формат тот же: method, path, controller, action. «{id}» — параметр пути.
 * Всё, что меняет состояние магазина (корзина), — только POST.
 */
return [
    ['method' => 'GET', 'path' => '/catalog/{id}', 'controller' => 'CatalogController', 'action' => 'show'],

    ['method' => 'GET', 'path' => '/cart', 'controller' => 'CartController', 'action' => 'index'],
    ['method' => 'POST', 'path' => '/cart/add', 'controller' => 'CartController', 'action' => 'add'],
    ['method' => 'POST', 'path' => '/cart/update', 'controller' => 'CartController', 'action' => 'update'],
    ['method' => 'POST', 'path' => '/cart/remove', 'controller' => 'CartController', 'action' => 'remove'],
    ['method' => 'POST', 'path' => '/cart/clear', 'controller' => 'CartController', 'action' => 'clear'],
];
