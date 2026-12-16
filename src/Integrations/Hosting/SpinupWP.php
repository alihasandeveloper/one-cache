<?php

namespace OneCache\Integrations\Hosting;

class SpinupWP
{
  public static function init()
  {
    // Purge SpinupWP cache before purging pages by OneCache
    add_action('one_cache_purge_pages:before', [__CLASS__, 'purge_cache']);
    // Purge SpinupWP cache before purging entire OneCache cache
    add_action('one_cache_purge_everything:before', [__CLASS__, 'purge_cache']);
  }

  public static function purge_cache()
  {
    if (!class_exists('SpinupWp\Cache')) {
      return;
    }

    if (function_exists('spinupwp_purge_site')) {
      \spinupwp_purge_site();
    }
  }
}
