<?php

namespace OneCache\Integrations\I18n;

class WPML
{
  public static function init()
  {
    // Check if WPML is active
    if (!defined('ICL_SITEPRESS_VERSION')) {
      return;
    }

    // Filter URLs on preloading all URLs
    add_filter('one_cache_preload_urls', [__CLASS__, 'add_translated_urls'], 10, 1);

    // Filter URLs on auto purging URLs
    add_filter('one_cache_auto_purge_urls', [__CLASS__, 'add_auto_purge_urls'], 10, 1);
  }

  public static function add_translated_urls($urls)
  {
    $languages = apply_filters('wpml_active_languages', null, []);
    $translated_urls = [];

    // Get the subsequent translated URLs of the original URLs
    foreach ($urls as $url) {
      foreach ($languages as $language) {
        $translated_urls[] = apply_filters('wpml_permalink', $url, $language['code'], true);
      }
    }

    return array_unique([...$urls, ...$translated_urls]);
  }

  public static function add_auto_purge_urls($urls)
  {
    // Add home URLs for each language along with translated urls
    return self::add_translated_urls([...$urls, home_url()]);
  }
}
