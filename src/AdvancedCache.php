<?php

namespace OneCache;

class AdvancedCache
{
  public static function init()
  {
    register_activation_hook(ONE_CACHE_FILE_NAME, [__CLASS__, 'add_advanced_cache']);
    register_deactivation_hook(ONE_CACHE_FILE_NAME, [__CLASS__, 'remove_advanced_cache']);
    add_action('one_cache_update_config:after', [__CLASS__, 'add_advanced_cache']);
  }

  public static function add_advanced_cache()
  {
    $advanced_cache = file_get_contents(ONE_CACHE_PLUGIN_DIR . 'assets/advanced-cache.php');

    $config = Config::$config;

    // Add default ignored query string parameters to the 'cache_ignore_queries' list
    $config['cache_ignore_queries'] = apply_filters(
      'one_cache_ignore_queries',
      Caching::$default_ignore_queries
    );

    // Expose cache_include_cookies as a config option for advanced-cache.php
    $config['cache_include_cookies'] = apply_filters('one_cache_cache_include_cookies', []);

    // Prepare the config for the advanced-cache.php file
    $config = var_export($config, true);

    // Replace the config placeholder with the actual config
    $advanced_cache = str_replace('CONFIG_TO_REPLACE', $config, $advanced_cache);

    $advanced_cache_file_name = class_exists('Atomic_Persistent_Data')
      ? 'one-cache-advanced-cache.php'
      : 'advanced-cache.php';
    file_put_contents(WP_CONTENT_DIR . '/' . $advanced_cache_file_name, $advanced_cache);
  }

  public static function remove_advanced_cache()
  {
    $advanced_cache_file_name = class_exists('Atomic_Persistent_Data')
      ? 'one-cache-advanced-cache.php'
      : 'advanced-cache.php';
    if (is_file(WP_CONTENT_DIR . '/' . $advanced_cache_file_name)) {
      unlink(WP_CONTENT_DIR . '/' . $advanced_cache_file_name);
    }
  }
}
