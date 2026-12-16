<?php

namespace OneCache;

class WpCLI
{
  public static function init()
  {
    if (defined('WP_CLI') && WP_CLI) {
      \WP_CLI::add_command('one-cache', [__CLASS__, 'sub_commands']);
    }
  }

  public static function sub_commands($args, $assoc_args)
  {
    if (empty($args)) {
      \WP_CLI::error(
        'Please specify a subcommand: preload-cache, purge-pages-and-preload, purge-everything, or stats.'
      );
    }

    $subcommand = $args[0];

    if (
      !in_array($subcommand, ['stats'], true) &&
      !is_writable(ONE_CACHE_CACHE_DIR)
    ) {
      \WP_CLI::error(
        'Error: Unable to write to the wp-content/cache folder. Verify folder permissions and try again.'
      );
    }

    switch ($subcommand) {
      case 'preload-cache': // usage: wp one-cache preload-cache
        try {
          Preload::preload_cache();
          \WP_CLI::success('Cache preloaded successfully.');
        } catch (\Exception $e) {
          \WP_CLI::error('Error preloading cache: ' . $e->getMessage());
        }
        break;

      case 'purge-pages-and-preload': // usage: wp one-cache purge-pages-and-preload
        try {
          Purge::purge_pages();
          Preload::preload_cache();
          \WP_CLI::success('Pages purged and Cache preloaded successfully.');
        } catch (\Exception $e) {
          \WP_CLI::error('Error purging pages: ' . $e->getMessage());
        }
        break;

      case 'purge-everything': // usage: wp one-cache purge-everything
        try {
          Purge::purge_everything();
          \WP_CLI::success('Everything purged successfully.');
        } catch (\Exception $e) {
          \WP_CLI::error('Error: ' . $e->getMessage());
        }
        break;

      case 'stats': // usage: wp one-cache stats
        try {
          $image_status = ImageOptimizer::get_status();

          \WP_CLI\Utils\format_items(
            'table',
            [
              ['Field' => 'Pages Cached', 'Value' => Caching::count_pages(ONE_CACHE_CACHE_DIR)],
              ['Field' => 'URLs in Queue', 'Value' => Preload::get_remaining_tasks_count()],
              ['Field' => 'Images Processed', 'Value' => $image_status['processed_images']],
              ['Field' => 'Total Images', 'Value' => $image_status['total_images']],
              [
                'Field' => 'Optimized Image Size',
                'Value' => size_format($image_status['optimized_size'], 1),
              ],
              [
                'Field' => 'Total Image Size',
                'Value' => size_format($image_status['original_size'], 1),
              ],
            ],
            ['Field', 'Value']
          );
        } catch (\Exception $e) {
          \WP_CLI::error('Error fetching stats: ' . $e->getMessage());
        }
        break;

      default:
        \WP_CLI::error('Invalid command: ' . $subcommand);
    }
  }
}
