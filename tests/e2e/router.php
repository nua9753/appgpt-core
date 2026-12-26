<?php

$root    = $_SERVER['DOCUMENT_ROOT'];
$request = rawurldecode( explode( '?', $_SERVER['REQUEST_URI'], 2 )[0] );
$file    = $root . $request;

if ( ! in_array( '..', explode( '/', $request ), true ) && ( is_file( $file ) || ( is_dir( $file ) && is_file( $file . '/index.php' ) ) ) ) {
	return false;
}

$_SERVER['SCRIPT_NAME']     = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $root . '/index.php';
require $root . '/index.php';
