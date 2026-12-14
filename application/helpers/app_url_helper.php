<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Builds an application path without pinning links to BASE_URL's hostname.
 * This keeps browser navigation and AJAX requests on the host that served the page.
 */
if (!function_exists('app_url')) {
    function app_url($uri = '')
    {
        $scriptPath = isset($_SERVER['SCRIPT_NAME'])
            ? parse_url($_SERVER['SCRIPT_NAME'], PHP_URL_PATH)
            : '/index.php';
        $appRoot = str_replace('\\', '/', dirname(is_string($scriptPath) ? $scriptPath : '/index.php'));
        if ($appRoot === '.' || $appRoot === '/') {
            $appRoot = '';
        }

        $uri = ltrim((string) $uri, '/');
        return $appRoot . '/' . $uri;
    }
}
