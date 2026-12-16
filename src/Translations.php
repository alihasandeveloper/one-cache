<?php

namespace OneCache;

class Translations
{
  public static function init()
  {
    register_activation_hook(ONE_CACHE_FILE_NAME, [__CLASS__, 'install']);
    add_action('one_cache_upgraded', [__CLASS__, 'install']);
  }

  public static function install()
  {
    // Local build does not download remote translation packs.
    return;
  }

  public static function delete_files()
  {
    $target_dir = WP_LANG_DIR . '/plugins';

    if (!is_dir($target_dir)) {
      return;
    }

    foreach (glob($target_dir . '/one-cache-*') as $file) {
      wp_delete_file($file);
    }
  }
}
