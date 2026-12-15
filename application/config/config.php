<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| Base Site URL
|--------------------------------------------------------------------------
| Change this to your project URL e.g. http://localhost/inventory_system/
*/
$config['base_url'] = 'http://localhost/inventory_system/';

$config['index_page'] = '';  // Set to '' if using .htaccess

$config['uri_protocol']  = 'AUTO';
$config['url_suffix']    = '';
$config['language']      = 'english';
$config['charset']       = 'UTF-8';
$config['enable_hooks']  = FALSE;
$config['subclass_prefix'] = 'MY_';
$config['composer_autoload'] = FALSE;
$config['permitted_uri_chars'] = 'a-z 0-9~%.:_\-';
$config['allow_get_array']    = TRUE;
$config['enable_query_strings'] = FALSE;
$config['controller_trigger']  = 'c';
$config['function_trigger']    = 'm';
$config['directory_trigger']   = 'd';
$config['error_prefix']        = '<p>';
$config['error_suffix']        = '</p>';
$config['log_threshold']       = 0;
$config['log_path']            = '';
$config['log_file_extension']  = '';
$config['log_date_format']     = 'Y-m-d H:i:s';
$config['cache_path']          = '';
$config['encryption_key']      = 'INV3NT0RY_S3CR3T_K3Y_2024';
$config['sess_driver']         = 'database';
$config['sess_cookie_name']    = 'ci_session';
$config['sess_expiration']     = 7200;
$config['sess_save_path']      = 'ci_sessions';
$config['sess_match_ip']       = FALSE;
$config['sess_time_to_update'] = 300;
$config['sess_regenerate_destroy'] = FALSE;
$config['cookie_prefix']       = '';
$config['cookie_domain']       = '';
$config['cookie_path']         = '/';
$config['cookie_secure']       = FALSE;
$config['cookie_httponly']     = FALSE;
$config['standardize_newlines'] = FALSE;
$config['global_xss_filtering'] = FALSE;
$config['csrf_protection']     = FALSE;
$config['csrf_token_name']     = 'csrf_test_name';
$config['csrf_cookie_name']    = 'csrf_cookie_name';
$config['csrf_expire']         = 7200;
$config['csrf_regenerate']     = TRUE;
$config['csrf_exclude_uris']   = array();
$config['output_compression']  = FALSE;
$config['time_reference']      = 'local';
$config['rewrite_short_tags']  = FALSE;
$config['proxy_ips']           = '';
