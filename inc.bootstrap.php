<?php

use rdx\invoicer\Config;
use rdx\invoicer\Model;

require 'vendor/autoload.php';
require 'env.php';

ini_set('html_errors', '0');
header('Content-type: text/plain; charset=utf-8');

$db = new db_sqlite(DB_FILE);
try {
	$db->connect();
}
catch (db_exception $ex) {
	exit('No database connecto...');
}

$db->ensureSchema(require 'inc.db-schema.php');

Model::$_db = $db;

$config = Config::create($db);
