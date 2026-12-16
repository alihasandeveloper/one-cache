<?php

namespace OneCache;

class RestApi
{
  public static function init()
  {
    add_action('rest_api_init', [__CLASS__, 'register_rest_apis']);
    add_action('admin_notices', [__CLASS__, 'rest_api_notice']);
  }

  public static function register_rest_apis()
  {
    register_rest_route('one-cache', '/vitals/collect/', [
      'methods' => 'POST',
      'callback' => [__CLASS__, 'collect_vitals'],
      'permission_callback' => '__return_true',
    ]);

    // Only allow access to the REST API for users with the specified roles
    if (!Auth::is_allowed()) {
      return;
    }

    register_rest_route('one-cache', '/vitals/summary/', [
      'methods' => 'GET',
      'callback' => [__CLASS__, 'get_vitals_summary'],
      'permission_callback' => '__return_true',
    ]);

    register_rest_route('one-cache', '/vitals/analytics/', [
      'methods' => 'GET',
      'callback' => [__CLASS__, 'get_vitals_analytics'],
      'permission_callback' => '__return_true',
    ]);

    register_rest_route('one-cache', '/cache_status/', [
      'methods' => 'POST',
      'callback' => [__CLASS__, 'get_cache_status'],
      'permission_callback' => '__return_true',
    ]);

    register_rest_route('one-cache', '/config/', [
      'methods' => 'POST',
      'callback' => [__CLASS__, 'update_config'],
      'permission_callback' => '__return_true',
    ]);

    register_rest_route('one-cache', '/purge-current-page/', [
      'methods' => 'POST',
      'callback' => [__CLASS__, 'purge_current_page'],
      'permission_callback' => '__return_true',
    ]);

    register_rest_route('one-cache', '/preload-cache/', [
      'methods' => 'POST',
      'callback' => [__CLASS__, 'preload_cache'],
      'permission_callback' => '__return_true',
    ]);

    register_rest_route('one-cache', '/purge-pages-and-preload/', [
      'methods' => 'POST',
      'callback' => [__CLASS__, 'purge_pages_and_preload'],
      'permission_callback' => '__return_true',
    ]);

    register_rest_route('one-cache', '/purge-everything/', [
      'methods' => 'POST',
      'callback' => [__CLASS__, 'purge_everything'],
      'permission_callback' => '__return_true',
    ]);

    register_rest_route('one-cache/image-optimizer', '/optimize/', [
      'methods' => 'POST',
      'callback' => [__CLASS__, 'optimize_images'],
      'permission_callback' => '__return_true',
    ]);

    register_rest_route('one-cache/image-optimizer', '/restore/', [
      'methods' => 'POST',
      'callback' => [__CLASS__, 'restore_images'],
      'permission_callback' => '__return_true',
    ]);

    register_rest_route('one-cache/image-optimizer', '/delete/', [
      'methods' => 'POST',
      'callback' => [__CLASS__, 'delete_images'],
      'permission_callback' => '__return_true',
    ]);

    register_rest_route('one-cache/image-optimizer', '/stop/', [
      'methods' => 'POST',
      'callback' => [__CLASS__, 'stop_optimization'],
      'permission_callback' => '__return_true',
    ]);

    register_rest_route('one-cache/image-optimizer', '/status/', [
      'methods' => 'POST',
      'callback' => [__CLASS__, 'image_optimizer_status'],
      'permission_callback' => '__return_true',
    ]);

    register_rest_route('one-cache', '/purge-object-cache/', [
      'methods' => 'POST',
      'callback' => [__CLASS__, 'purge_object_cache'],
      'permission_callback' => '__return_true',
    ]);
  }

  public static function rest_api_notice()
  {
    $is_one_cache_page = isset($_GET['page']) && $_GET['page'] === 'one-cache';

    if (!is_admin() || !Auth::is_allowed() || !$is_one_cache_page) {
      return;
    }

    // Backup current user
    $current_user = wp_get_current_user();

    // Simulate logged-out user
    wp_set_current_user(0);

    $result = apply_filters('rest_authentication_errors', null);

    // Restore user
    wp_set_current_user((int) ($current_user->ID ?? 0));

    $is_blocked = is_wp_error($result);

    if (!$is_blocked) {
      return;
    }

    echo "<div class='notice notice-error'><p><strong>OneCache:</strong> WordPress REST API is disabled. It must be accessible (including for non-logged-in users) for OneCache to work.</p></div>";
  }

  public static function get_cache_status()
  {
    return [
      'pages_cached' => Caching::count_pages(ONE_CACHE_CACHE_DIR),
      'pages_in_queue' => Preload::get_remaining_tasks_count(),
      'object_cache' => ObjectCache::get_stats(),
    ];
  }

  public static function update_config($request)
  {
    $config = $request->get_json_params();

    if (empty($config)) {
      return new \WP_Error('one-cache/invalid-config', 'Invalid config');
    }

    unset($config['cf_status']);

    Config::update_config($config);
    return Config::$config;
  }

  public static function preload_cache()
  {
    Preload::preload_cache();
    return ['success' => true];
  }

  public static function purge_current_page($request)
  {
    function_exists('fastcgi_finish_request') && fastcgi_finish_request();
    $url = $request->get_param('url');

    if (empty($url)) {
      return new \WP_Error('one-cache/invalid-url', 'Invalid URL');
    }

    Purge::purge_urls([$url]);
    Preload::preload_urls([$url], 11);
    return ['success' => true];
  }

  public static function purge_pages_and_preload()
  {
    Purge::purge_pages();
    Preload::preload_cache();
    return ['success' => true];
  }

  public static function purge_everything()
  {
    Purge::purge_everything();
    return ['success' => true];
  }

  public static function optimize_images()
  {
    return ImageOptimizer::optimize_images();
  }

  public static function stop_optimization()
  {
    return ImageOptimizer::stop_optimization();
  }

  public static function restore_images()
  {
    return ImageOptimizer::restore_images();
  }

  public static function delete_images()
  {
    return ImageOptimizer::delete_original_images();
  }

  public static function image_optimizer_status()
  {
    return ImageOptimizer::get_status();
  }

  public static function collect_vitals($request)
  {
    $data = $request->get_json_params();
    if (!is_array($data)) {
      $data = json_decode($request->get_body(), true);
    }

    return Vitals::collect(is_array($data) ? $data : []);
  }

  public static function get_vitals_summary()
  {
    return Vitals::get_summary();
  }

  public static function get_vitals_analytics($request)
  {
    return Vitals::get_analytics([
      'device' => $request->get_param('device'),
      'metric' => $request->get_param('metric'),
      'period' => $request->get_param('period'),
      'countries' => $request->get_param('country'),
      'paths' => $request->get_param('path'),
    ]);
  }

  public static function purge_object_cache()
  {
    global $wp_object_cache;

    if (!$wp_object_cache instanceof \OC_Object_Cache) {
      return new \WP_Error('one-cache/purge-failed', 'Failed to purge object cache');
    }

    if (!$wp_object_cache->flush()) {
      return new \WP_Error('one-cache/purge-failed', 'Failed to purge object cache');
    }

    return ['success' => true];
  }
}
