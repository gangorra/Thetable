<?php
/* * * * * * * * * * * * * * *
 * C O N F I G U R A Ç Ã O
 */

// Autor
define('AUTHOR', 'Joao Lucas de Lima Gangorra');
define('ANO_LETIVO', '2024/2025');

/* * * * * * * * * * * * * * *
 * B A S E   D E   D A D O S
 */
# ALTERAR GRUPO
$guru = '34';

$dsg_dbo = [
    'host' => 'mysql-sa.mgmt.ua.pt',
    'port' => '3306',
    'charset' => 'utf8',
    'dbname' => 'esan-dsg' . $guru,
    'username' => 'esan-dsg' . $guru . '-dbo',
    # COLOCAR PASSWORD DBO
    'password' => 'jv-qif]Y3eXG5o/D'
];

$dsg_web = [
    'host' => 'mysql-sa.mgmt.ua.pt',
    'port' => '3306',
    'charset' => 'utf8',
    'dbname' => 'esan-dsg' . $guru,
    'username' => 'esan-dsg' . $guru . '-web',
    # COLOCAR PASSWORD WEB
    'password' => 'wQltfHfi)Q1g@kwg'
];

/** 
 *  $db['host','port','charset','dbname','username','password'] 
 * Descomenta apenas um dos dois abaixo
 */
//$db = $dsg_dbo;
$db = $dsg_web;

/* * * * * * * * * *
 * D E B U G
 */
define('DEBUG', true);

if (defined('DEBUG') && DEBUG) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
    $_DEBUG = '';
}