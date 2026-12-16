<?php

namespace OneCache;

class Htaccess
{
  public static function init()
  {
    register_activation_hook(ONE_CACHE_FILE_NAME, [__CLASS__, 'add_htaccess_rules']);
    register_deactivation_hook(ONE_CACHE_FILE_NAME, [__CLASS__, 'remove_htaccess_rules']);
    add_action('one_cache_upgraded', [__CLASS__, 'add_htaccess_rules']);
    add_action('one_cache_update_config:after', [__CLASS__, 'on_config_updated'], 10, 2);
  }

  public static function on_config_updated($new, $prev)
  {
    if ($new['cache_mobile'] !== $prev['cache_mobile']) {
      self::add_htaccess_rules();
    }
  }

  public static function add_htaccess_rules()
  {
    $htaccess_file = ABSPATH . '.htaccess';

    if (!is_readable($htaccess_file) || !is_writeable($htaccess_file)) {
      return;
    }

    // Get the contents of the .htaccess file
    $htaccess_contents = file_get_contents($htaccess_file);

    // Return early if the file is not readable or empty
    if ($htaccess_contents === false || trim($htaccess_contents) === '') {
      return;
    }

    // Get the rules we want to add
    $one_cache_rules = file_get_contents(ONE_CACHE_PLUGIN_DIR . 'assets/htaccess.txt');

    // If server is OpenLiteSpeed, remove gzip related rules
    if (preg_match('/openlitespeed/i', $_SERVER['LSWS_EDITION'] ?? '')) {
      $one_cache_rules = preg_replace(
        '/# GZIP compression for text files: HTML, CSS, JS, Text, XML, fonts.*# End rewrite requests to cache\n*/s',
        '',
        $one_cache_rules
      );
    }

    // If separate mobile caching is enabled, replace MOBILE_CACHING_FLAG:0 with MOBILE_CACHING_FLAG:1
    if (Config::$config['cache_mobile']) {
      $one_cache_rules = str_replace(
        'MOBILE_CACHING_FLAG:0',
        'MOBILE_CACHING_FLAG:1',
        $one_cache_rules
      );
    }

    // Get the site's hostname
    $hostname = parse_url(site_url(), PHP_URL_HOST);

    // Replace HOSTNAME with the current site's hostname
    $one_cache_rules = str_replace('HOSTNAME', $hostname, $one_cache_rules);

    $marker_regex = '/# BEGIN OneCache.*# END OneCache/s';

    // If the rules is already in the file, replace it
    if (preg_match($marker_regex, $htaccess_contents)) {
      $htaccess_contents = preg_replace_callback(
        $marker_regex,
        fn() => $one_cache_rules,
        $htaccess_contents
      );
    }
    // If WordPress rules are present, add it before that
    elseif (strpos($htaccess_contents, '# BEGIN WordPress') !== false) {
      $htaccess_contents = str_replace(
        '# BEGIN WordPress',
        "$one_cache_rules\n\n# BEGIN WordPress",
        $htaccess_contents
      );
    }
    // Otherwise, add it to the top of the file
    else {
      $htaccess_contents = "$one_cache_rules\n$htaccess_contents";
    }

    file_put_contents($htaccess_file, $htaccess_contents, LOCK_EX);
  }

  public static function remove_htaccess_rules()
  {
    $htaccess_file = ABSPATH . '.htaccess';

    if (!is_readable($htaccess_file) || !is_writeable($htaccess_file)) {
      return;
    }

    $htaccess = file_get_contents($htaccess_file);

    // Return early if the file is not readable or empty
    if ($htaccess === false || trim($htaccess) === '') {
      return;
    }

    // Remove our rules
    $htaccess = preg_replace('/# BEGIN OneCache.*# END OneCache\n*/s', '', $htaccess);

    // Write back to htaccess
    file_put_contents($htaccess_file, $htaccess, LOCK_EX);
  }
}
