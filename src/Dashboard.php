<?php

namespace OneCache;

class Dashboard
{
  public static function init()
  {
    add_action('admin_menu', [__CLASS__, 'add_menu']);
    add_action('admin_head', [__CLASS__, 'add_menu_css']);
  }

  public static function add_menu_css()
  {
    if (!Auth::is_allowed()) {
      return;
    }

    echo '<style>
      body:not(.folded) #adminmenu #toplevel_page_one-cache div.wp-menu-image {
        display: none;
        width: 0;
      }
      body:not(.folded) #adminmenu #toplevel_page_one-cache .wp-menu-name {
        padding-left: 12px;
      }
      body.rtl:not(.folded) #adminmenu #toplevel_page_one-cache .wp-menu-name {
        padding-left: 0;
        padding-right: 12px;
      }
    </style>';
  }

  public static function add_menu()
  {
    if (!Auth::is_allowed()) {
      return;
    }

    $menu = add_menu_page(
      'One Cache',
      'One Cache',
      'edit_posts',
      'one-cache',
      [__CLASS__, 'render'],
      'none',
      '81'
    );

    // A kind of hack to inject JS only in the page we need
    add_action('admin_print_scripts-' . $menu, [__CLASS__, 'add_js']);
  }

  public static function add_js()
  {
    wp_enqueue_script(
      'one_cache_dashboard',
      ONE_CACHE_PLUGIN_URL . 'assets/app.js',
      ['wp-i18n'],
      filemtime(ONE_CACHE_PLUGIN_DIR . 'assets/app.js'),
      true
    );

    wp_set_script_translations('one_cache_dashboard', 'one-cache', WP_LANG_DIR . '/plugins');
  }

  public static function render()
  {
    $data = [
      'config' => array_diff_key(Config::$config, [
        'cf_rules_version' => '',
      ]),
      'version' => ONE_CACHE_VERSION,
      'redis_available' => class_exists('Redis'),
    ];
    echo '<script>window.one_cache=' . json_encode($data) . '</script>';
    echo '<div id="app"></div>';
  }
}
