<?php

namespace OneCache\Integrations\Hosting;

class SiteGround
{
  public static function init()
  {
    // Purge SiteGround cache before purging pages by OneCache
    add_action('one_cache_purge_pages:before', [__CLASS__, 'purge_cache']);
    // Purge SiteGround cache before purging entire OneCache cache
    add_action('one_cache_purge_everything:before', [__CLASS__, 'purge_cache']);
  }

  public static function purge_cache()
  {
    if (!class_exists('SiteGround_Optimizer\File_Cacher\Cache')) {
      return;
    }

    if (function_exists('sg_cachepress_purge_everything')) {
      \sg_cachepress_purge_everything();
    }
  }
}
