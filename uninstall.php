<?php

defined('WP_UNINSTALL_PLUGIN') or die();

require_once __DIR__ . '/vendor/autoload.php';

delete_option('ONE_CACHE_CONFIG');
delete_option('ONE_CACHE_VERSION');
OneCache\Translations::delete_files();
OneCache\Queue::delete_table();
OneCache\Vitals::delete_table();
