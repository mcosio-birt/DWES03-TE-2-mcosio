<?php
/**
 * Configuración general de ReservaHub API
 */

declare(strict_types=1);

// Carpeta raíz del proyecto (src/)
define('BASE_PATH', dirname(__DIR__));

// Fichero CSV donde se guardan las salas
define('DATA_FILE', BASE_PATH . '/data/salas.csv');

// Separador de campos del CSV
define('CSV_SEPARATOR', ';');
