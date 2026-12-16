<?php

namespace OneCache;
use OneCache\Optimizer\{Bloat, CDN, CSS, Font, HTML, IFrame, Image, JavaScript, Video};

class Optimizer
{
  public static function init()
  {
    ob_start([__CLASS__, 'process_output']);
    JavaScript::init();
    Bloat::init();
    CSS::init();
  }

  private static function process_output($content)
  {
    if (!Caching::is_current_request_cacheable($content)) {
      return $content;
    }

    header('Cache-Control: no-store, s-maxage=0');
    header('Cloudflare-CDN-Cache-Control: no-store');

    if (is_user_logged_in()) {
      Caching::cache_page($content);
      return $content;
    }

    // Add url to queue if user visits an uncached page
    if (!isset($_SERVER['HTTP_X_ONE_CACHE_PRELOAD'])) {
      $ignore_query_keys = apply_filters(
        'one_cache_ignore_queries',
        Caching::$default_ignore_queries
      );

      // Lowercase the path of the request URI
      $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
      $request_uri = str_replace($path, strtolower($path), site_url($_SERVER['REQUEST_URI']));

      // Remove all ignored query params from current request
      $current_url = remove_query_arg($ignore_query_keys, $request_uri);
      Preload::preload_urls([$current_url], 11, Utils::get_include_cookies());
      return $content;
    }

    // Apply early optimizations
    $content = new HTML($content);
    $content = $content->setUid();
    $content = Font::add_display_swap_to_internal_styles($content);
    $content = Font::add_display_swap_to_google_fonts($content);
    $content = Font::optimize_google_fonts($content);
    $content = Font::optimize_inline_google_fonts($content);
    $content = CSS::minify($content);
    $content = CSS::self_host_third_party_css($content);
    $content = IFrame::add_youtube_placeholder($content);

    Image::parse_images($content);
    Image::add_width_height($content);
    Image::localhost_gravatars($content);

    $content = JavaScript::minify($content);
    $content = JavaScript::self_host_third_party_js($content);

    // Build local optimization metadata (safe fallback without 503 hard-stop)
    CloudOptimizer::fetch_optimizations($content);

    // Apply remaining optimizations requiring SSO
    $content = CSS::load_used_css($content);
    $content = CSS::lazy_render($content);
    $content = IFrame::lazy_load($content);
    $content = Video::lazy_load($content);
    $content = Font::preload_fonts($content);

    Image::exclude_above_fold($content);
    Image::lazy_load($content);
    Image::responsive_images($content);
    $content = Image::write_images($content);
    $content = Image::clean_data_images($content);
    $content = Image::preload($content);
    $content = Image::lazy_load_bg_elements($content);

    $content = JavaScript::inject_speculationrules($content);
    $content = JavaScript::move_module_scripts($content);

    // Clean up the content removing all the data-uid attributes
    $content = preg_replace('/\sdata-uid="\d*"/', '', $content);

    $content = JavaScript::delay_selected_scripts($content);
    $content = JavaScript::delay_third_party_scripts($content);
    $content = JavaScript::delay_scripts($content);

    $content = JavaScript::inject_core_lib($content);

    $content = CDN::add_preconnect($content);
    $content = CDN::rewrite($content);

    $content = apply_filters('one_cache_optimization:after', $content);

    Caching::cache_page($content);

    return $content;
  }
}
