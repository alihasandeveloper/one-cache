<?php

namespace OneCache;

class AdminBar
{
  public static function init()
  {
    // Add the admin bar menu
    add_action('admin_bar_menu', [__CLASS__, 'add_menu_items'], 10000);

    // Inject WP Rest API URL in the head (both frontend and backend)
    add_action('wp_head', [__CLASS__, 'inject_rest_api_url']);
    add_action('admin_head', [__CLASS__, 'inject_rest_api_url']);

    // Inject the JavaScript
    add_action('wp_loaded', [__CLASS__, 'enqueue_scripts']);
  }

  public static function inject_rest_api_url()
  {
    if (!is_admin_bar_showing()) {
      return;
    }

    $rest_url = get_rest_url(null, 'one-cache');
    echo "<script id='one-cache-rest'>var one_cache_rest_url='$rest_url'</script>";
  }

  public static function enqueue_scripts()
  {
    if (!is_admin_bar_showing()) {
      return;
    }

    wp_enqueue_script(
      'one-cache-admin-bar',
      ONE_CACHE_PLUGIN_URL . 'assets/admin.js',
      [],
      ONE_CACHE_VERSION,
      true
    );
  }

  public static function add_menu_items($admin_bar)
  {
    if (!Auth::is_allowed()) {
      return;
    }

    $admin_bar->add_menu([
      'id' => 'one-cache',
      'title' => 'One Cache',
      'href' => admin_url('admin.php?page=one-cache'),
    ]);

    if (!is_admin()) {
      $admin_bar->add_menu([
        'id' => 'purge-current-page',
        'parent' => 'one-cache',
        'title' => __('Purge Current Page', 'one-cache'),
        'href' => '#',
        'meta' => [
          'onclick' => 'purge_current_page()',
        ],
      ]);
    }

    $admin_bar->add_menu([
      'id' => 'preload-cache',
      'parent' => 'one-cache',
      'title' => __('Preload Cache', 'one-cache'),
      'href' => '#',
      'meta' => [
        'onclick' => 'preload_cache()',
      ],
    ]);

    $admin_bar->add_menu([
      'id' => 'purge-pages-and-preload',
      'parent' => 'one-cache',
      'title' => __('Purge and Preload Cache', 'one-cache'),
      'href' => '#',
      'meta' => [
        'onclick' => 'purge_pages_and_preload()',
      ],
    ]);
  }
}
