<?php
declare(strict_types=1);

/**
 * Маршруты приложения, которых нет в dataset (routes.csv содержит обязательный минимум).
 * Формат тот же: method, path, controller, action. «{id}» — параметр пути.
 */
return [
    ['method' => 'GET', 'path' => '/catalog/{id}', 'controller' => 'CatalogController', 'action' => 'show'],
];
