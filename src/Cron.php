<?php

namespace OneCache;

class Cron
{
  public static function init()
  {
    add_action('cron_schedules', [__CLASS__, 'add_custom_schedules']);
    add_action('init', [__CLASS__, 'clear_legacy_license_cron']);
  }

  public static function clear_legacy_license_cron()
  {
    if (wp_next_scheduled('one_cache_license_reactivation')) {
      wp_clear_scheduled_hook('one_cache_license_reactivation');
    }
  }

  public static function add_custom_schedules($schedules)
  {
    $schedules['1min'] = [
      'interval' => 60,
      'display' => 'Once every minute',
    ];

    $schedules['2hours'] = [
      'interval' => 7200,
      'display' => 'Once every 2 hours',
    ];

    $schedules['6hours'] = [
      'interval' => 21600,
      'display' => 'Once every 6 hours',
    ];

    $schedules['monthly'] = [
      'display' => 'Once monthly',
      'interval' => 2635200,
    ];

    return $schedules;
  }
}
