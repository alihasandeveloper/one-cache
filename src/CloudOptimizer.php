<?php

namespace OneCache;

class CloudOptimizer
{
  public static $optimizations;

  /**
   * Builds local optimization metadata without calling external cloud APIs.
   */
  public static function fetch_optimizations($html)
  {
    $hash = self::get_hash($html);
    $cache_file = Caching::get_cache_path() . Caching::get_cache_file_name('json');

    if (is_readable($cache_file)) {
      $json = json_decode(gzdecode(file_get_contents($cache_file)));
      if (is_object($json) && ($json->structure_hash ?? '') === $hash) {
        return self::$optimizations = $json;
      }
    }

    $json = self::build_local_optimizations($html, $hash);
    file_put_contents($cache_file, gzencode(json_encode($json)));

    return self::$optimizations = $json;
  }

  /**
   * Derives local optimization hints (such as external script hosts) from HTML.
   */
  private static function build_local_optimizations($html, $hash)
  {
    $site_host = strtolower((string) wp_parse_url(site_url(), PHP_URL_HOST));
    $external_domains = [];

    if (preg_match_all('/<script[^>]*\bsrc=["\']((?:https?:)?\/\/[^"\']+)["\']/i', $html, $matches)) {
      foreach ($matches[1] as $src) {
        $url = strpos($src, '//') === 0 ? 'https:' . $src : $src;
        $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
        if ($host !== '' && $host !== $site_host) {
          $external_domains[] = $host;
        }
      }
    }

    return (object) [
      'structure_hash' => $hash,
      'used_css' => '',
      'content_visibility_targets' => [],
      'critical_images' => [],
      'non_critical_bg_elems' => [],
      'critical_bg_images' => [],
      'critical_video_posters' => [],
      'critical_fonts' => [],
      'critical_iframes' => [],
      'external_domains' => array_values(array_unique($external_domains)),
    ];
  }

  // Creates a structure hash based on HTML tag structure, IDs, classes, etc.
  private static function get_hash($html)
  {
    $html = html_entity_decode($html);

    preg_match_all('/<\s*([a-zA-Z][\w:-]*)\b[^>]*>/i', $html, $tags);
    preg_match_all('/\bid\s*=\s*["\']([^"\']+)["\']/i', $html, $ids);
    preg_match_all('/\bclass\s*=\s*["\']([^"\']+)["\']/i', $html, $classes);
    preg_match_all(
      '/<link[^>]*rel=["\']stylesheet["\'][^>]*href=["\']([^"\']+)["\']/i',
      $html,
      $stylesheets
    );
    preg_match_all('/<script[^>]*src=["\']([^"\']+)["\']/i', $html, $scripts);
    preg_match_all('/background[^:]*:url\s*\([\'"]?(https?:\/\/[^\'")]+)/i', $html, $bg_images);

    // Add rucss include selectors
    $include_selectors = Config::$config['css_rucss_include_selectors'] ?? [];

    // Flatten and clean class list
    $class_list = [];
    foreach ($classes[1] as $class_string) {
      foreach (preg_split('/\s+/', trim($class_string)) as $class) {
        $class = preg_replace('/\d.*$/', '', trim($class));
        if ($class !== '') {
          $class_list[] = $class;
        }
      }
    }

    // Clean IDs
    $id_list = array_map(fn($id) => preg_replace('/\d.*$/', '', $id), $ids[1] ?? []);

    // Clean tag names
    $tag_list = array_map(fn($tag) => '<' . strtolower($tag) . '>', $tags[1] ?? []);

    // Combine and hash
    $all = array_merge(
      $id_list,
      $class_list,
      $stylesheets[1] ?? [],
      $scripts[1] ?? [],
      $bg_images[1] ?? [],
      $tag_list,
      $include_selectors
    );
    $all = array_unique(array_filter($all));
    sort($all);

    return md5(implode(' ', $all));
  }
}
