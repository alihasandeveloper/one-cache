<?php

/**
 * Plugin Name: One Cache
 * Plugin URI: https://boomdevs.com
 * Description: Lightning-Fast WordPress on Autopilot
 * Version: 1.0.0
 * Requires PHP: 7.4
 * Requires at least: 4.7
 * Author: BoomDevs
 * Text Domain: one-cache
 * Domain Path: /languages
 */

defined('ABSPATH') or die('No script kiddies please!');

require_once dirname(__FILE__) . '/vendor/autoload.php';

define('ONE_CACHE_VERSION', '1.0.0');
define('ONE_CACHE_FILE', __FILE__);
define('ONE_CACHE_FILE_NAME', plugin_basename(__FILE__));
define('ONE_CACHE_PLUGIN_URL', plugin_dir_url(__FILE__));
define('ONE_CACHE_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('ONE_CACHE_CACHE_DIR', WP_CONTENT_DIR . '/cache/one-cache/');
define('ONE_CACHE_CACHE_URL', WP_CONTENT_URL . '/cache/one-cache/');

!is_dir(ONE_CACHE_CACHE_DIR) && mkdir(ONE_CACHE_CACHE_DIR, 0755, true);

OneCache\Config::init();
OneCache\WPCache::init();
OneCache\Htaccess::init();
OneCache\AdvancedCache::init();
OneCache\Integrations::init();
OneCache\AutoPurge::init();
OneCache\Preload::init();
OneCache\ImageOptimizer::init();
OneCache\Cron::init();
OneCache\Caching::init();
OneCache\RestApi::init();
OneCache\AdminBar::init();
OneCache\Optimizer::init();
OneCache\Cloudflare::init();
OneCache\Translations::init();
OneCache\Dashboard::init();
OneCache\Database::init();
OneCache\Compatibility::init();
OneCache\Permalink::init();
OneCache\Shortcuts::init();
OneCache\Vitals::init();
OneCache\WpCLI::init();
OneCache\Queue::init();
OneCache\QueueViewer::init();
OneCache\ObjectCache::init();
