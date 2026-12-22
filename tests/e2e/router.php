<?php
/**
 * Router for the PHP built-in server used by the e2e scripts.
 *
 * Files and directories that exist under the docroot (wp-login.php, wp-admin/, assets) are served as they are;
 * every other path goes through WordPress, as a rewrite rule would.
 */

$root    = $_SERVER['DOCUMENT_ROOT'];
$request = rawurldecode( explode( '?', $_SERVER['REQUEST_URI'], 2 )[0] );
$file    = $root . $request;

// The plugin is a symlink to the checkout, so its real path is outside the docroot; only reject "..".
if ( ! in_array( '..', explode( '/', $request ), true ) && ( is_file( $file ) || ( is_dir( $file ) && is_file( $file . '/index.php' ) ) ) ) {
	return false;
}

$_SERVER['SCRIPT_NAME']     = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $root . '/index.php';
require $root . '/index.php';
