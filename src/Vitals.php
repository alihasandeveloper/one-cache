<?php

namespace OneCache;

class Vitals
{
  private const DB_VERSION = '1';
  private const DB_VERSION_OPTION = 'ONE_CACHE_VITALS_DB_VERSION';
  private const RETENTION_DAYS = 30;
  private const VALID_METRICS = ['ttfb', 'lcp', 'inp', 'cls'];
  private const PERIOD_CONFIG = [
    '1h' => ['seconds' => 3600, 'step' => 300, 'buckets' => 12],
    '24h' => ['seconds' => 86400, 'step' => 3600, 'buckets' => 24],
    '7d' => ['seconds' => 604800, 'step' => 86400, 'buckets' => 7],
    '30d' => ['seconds' => 2592000, 'step' => 86400, 'buckets' => 30],
  ];

  public static function init()
  {
    add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue_vitals_script']);
    add_action('one_cache_upgraded', [__CLASS__, 'maybe_create_table']);
    register_activation_hook(ONE_CACHE_FILE_NAME, [__CLASS__, 'maybe_create_table']);
  }

  public static function get_site_id()
  {
    return md5((string) wp_parse_url(get_site_url(), PHP_URL_HOST));
  }

  public static function table_name()
  {
    global $wpdb;
    return $wpdb->prefix . 'one_cache_vitals';
  }

  public static function maybe_create_table()
  {
    global $wpdb;

    if (get_option(self::DB_VERSION_OPTION) === self::DB_VERSION) {
      return;
    }

    $table = self::table_name();
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $charset_collate = $wpdb->get_charset_collate();
    $sql = "CREATE TABLE $table (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      path VARCHAR(255) NOT NULL,
      device VARCHAR(16) NOT NULL DEFAULT 'desktop',
      country VARCHAR(8) NOT NULL DEFAULT '',
      ttfb INT UNSIGNED NULL,
      fcp INT UNSIGNED NULL,
      lcp INT UNSIGNED NULL,
      inp INT UNSIGNED NULL,
      cls DECIMAL(6,2) NULL,
      created_at DATETIME NOT NULL,
      PRIMARY KEY  (id),
      KEY idx_created (created_at),
      KEY idx_device_created (device, created_at),
      KEY idx_path_created (path, created_at)
    ) $charset_collate;";

    dbDelta($sql);
    update_option(self::DB_VERSION_OPTION, self::DB_VERSION);
  }

  public static function delete_table()
  {
    global $wpdb;

    delete_option(self::DB_VERSION_OPTION);
    $wpdb->query('DROP TABLE IF EXISTS ' . self::table_name());
  }

  public static function enqueue_vitals_script()
  {
    if (is_admin() || empty(Config::$config['vitals'])) {
      return;
    }

    wp_enqueue_script(
      'one-cache-vitals',
      ONE_CACHE_PLUGIN_URL . 'assets/vitals.min.js',
      [],
      ONE_CACHE_VERSION,
      true
    );

    wp_localize_script('one-cache-vitals', 'one_cache_vitals', [
      'site_id' => self::get_site_id(),
      'endpoint' => get_rest_url(null, 'one-cache/vitals/collect'),
    ]);
  }

  public static function collect($data)
  {
    if (empty(Config::$config['vitals']) || !is_array($data)) {
      return ['success' => false];
    }

    $site_id = (string) ($data['site_id'] ?? '');
    if ($site_id === '' || !hash_equals(self::get_site_id(), $site_id)) {
      return ['success' => false];
    }

    $ttfb = self::sanitize_ms($data['ttfb'] ?? null);
    $fcp = self::sanitize_ms($data['fcp'] ?? null);
    $lcp = self::sanitize_ms($data['lcp'] ?? null);
    $inp = self::sanitize_ms($data['inp'] ?? null);
    $cls = self::sanitize_cls($data['cls'] ?? null);

    if ($ttfb === null && $fcp === null && $lcp === null && $inp === null && $cls === null) {
      return ['success' => false];
    }

    self::maybe_create_table();

    global $wpdb;
    $table = self::table_name();

    $path = self::sanitize_path((string) ($data['path'] ?? '/'));
    $device = ($data['device'] ?? '') === 'mobile' ? 'mobile' : 'desktop';
    $country = self::detect_country();

    $wpdb->insert($table, [
      'path' => $path,
      'device' => $device,
      'country' => $country,
      'ttfb' => $ttfb,
      'fcp' => $fcp,
      'lcp' => $lcp,
      'inp' => $inp,
      'cls' => $cls,
      'created_at' => gmdate('Y-m-d H:i:s'),
    ]);

    // Periodically prune expired rows (roughly 1% of writes)
    if (wp_rand(1, 100) === 1) {
      self::prune_old_records();
    }

    return ['success' => true];
  }

  public static function get_summary()
  {
    self::maybe_create_table();

    global $wpdb;
    $table = self::table_name();
    $since = gmdate('Y-m-d H:i:s', time() - self::RETENTION_DAYS * DAY_IN_SECONDS);

    $rows = $wpdb->get_results(
      $wpdb->prepare("SELECT lcp, inp, cls FROM $table WHERE created_at >= %s", $since),
      ARRAY_A
    );

    if (empty($rows)) {
      return ['lcp' => null, 'inp' => null, 'cls' => null];
    }

    $lcp_values = [];
    $inp_values = [];
    $cls_values = [];

    foreach ($rows as $row) {
      if ($row['lcp'] !== null) {
        $lcp_values[] = (float) $row['lcp'];
      }
      if ($row['inp'] !== null) {
        $inp_values[] = (float) $row['inp'];
      }
      if ($row['cls'] !== null) {
        $cls_values[] = (float) $row['cls'];
      }
    }

    return [
      'lcp' => self::format_metric_value('lcp', self::percentile_75($lcp_values)),
      'inp' => self::format_metric_value('inp', self::percentile_75($inp_values)),
      'cls' => self::format_metric_value('cls', self::percentile_75($cls_values)),
    ];
  }

  public static function get_analytics($params)
  {
    self::maybe_create_table();

    $metric = in_array($params['metric'] ?? '', self::VALID_METRICS, true)
      ? $params['metric']
      : 'lcp';
    $device = ($params['device'] ?? '') === 'desktop' ? 'desktop' : 'mobile';
    $period = isset(self::PERIOD_CONFIG[$params['period'] ?? ''])
      ? $params['period']
      : '24h';

    $cfg = self::PERIOD_CONFIG[$period];
    $now = time();
    $since_ts = $now - $cfg['seconds'];
    $since = gmdate('Y-m-d H:i:s', $since_ts);

    $countries = array_values(
      array_filter(array_map([__CLASS__, 'sanitize_country'], (array) ($params['countries'] ?? [])))
    );
    $paths = array_values(
      array_filter(array_map([__CLASS__, 'sanitize_path'], (array) ($params['paths'] ?? [])))
    );

    global $wpdb;
    $table = self::table_name();

    $where = ["created_at >= %s", "device = %s", "$metric IS NOT NULL"];
    $args = [$since, $device];

    if (!empty($countries)) {
      $placeholders = implode(', ', array_fill(0, count($countries), '%s'));
      $where[] = "country IN ($placeholders)";
      $args = array_merge($args, $countries);
    }

    if (!empty($paths)) {
      $placeholders = implode(', ', array_fill(0, count($paths), '%s'));
      $where[] = "path IN ($placeholders)";
      $args = array_merge($args, $paths);
    }

    $sql =
      "SELECT path, country, $metric AS metric_value, UNIX_TIMESTAMP(created_at) AS ts FROM $table WHERE " .
      implode(' AND ', $where);

    $rows = $wpdb->get_results($wpdb->prepare($sql, ...$args), ARRAY_A) ?: [];

    return [
      'by_time' => self::aggregate_by_time($rows, $metric, $now, $cfg),
      'by_path' => self::aggregate_by_field($rows, 'path', $metric),
      'by_country' => self::aggregate_by_field($rows, 'country', $metric),
    ];
  }

  private static function aggregate_by_time($rows, $metric, $now, $cfg)
  {
    $step = $cfg['step'];
    $buckets_count = $cfg['buckets'];
    $end_bucket = (int) (floor($now / $step) * $step);
    $start_bucket = $end_bucket - ($buckets_count - 1) * $step;

    $grouped = [];
    for ($i = 0; $i < $buckets_count; $i++) {
      $grouped[$start_bucket + $i * $step] = [];
    }

    foreach ($rows as $row) {
      $ts = (int) $row['ts'];
      $bucket_ts = (int) (floor($ts / $step) * $step);
      if (isset($grouped[$bucket_ts])) {
        $grouped[$bucket_ts][] = (float) $row['metric_value'];
      }
    }

    $result = [];
    foreach ($grouped as $bucket_ts => $values) {
      $result[] = [
        'bucket' => gmdate('Y-m-d\TH:i:s\Z', $bucket_ts),
        'value' => self::format_metric_value($metric, self::percentile_75($values)),
      ];
    }

    return $result;
  }

  private static function aggregate_by_field($rows, $field, $metric)
  {
    $grouped = [];

    foreach ($rows as $row) {
      $key = (string) ($row[$field] ?? '');
      if ($key === '') {
        continue;
      }
      $grouped[$key][] = (float) $row['metric_value'];
    }

    $items = [];
    foreach ($grouped as $key => $values) {
      $items[] = [
        $field => $key,
        'samples' => count($values),
        'value' => self::format_metric_value($metric, self::percentile_75($values)),
      ];
    }

    usort($items, fn($a, $b) => $b['samples'] <=> $a['samples']);

    return array_slice($items, 0, 20);
  }

  private static function percentile_75($values)
  {
    $count = count($values);
    if ($count === 0) {
      return null;
    }

    sort($values, SORT_NUMERIC);
    $index = max(0, (int) ceil(0.75 * $count) - 1);
    return $values[$index];
  }

  private static function format_metric_value($metric, $value)
  {
    if ($value === null) {
      return null;
    }

    return $metric === 'cls' ? round((float) $value, 2) : (int) round((float) $value);
  }

  private static function prune_old_records()
  {
    global $wpdb;
    $table = self::table_name();
    $cutoff = gmdate('Y-m-d H:i:s', time() - self::RETENTION_DAYS * DAY_IN_SECONDS);
    $wpdb->query($wpdb->prepare("DELETE FROM $table WHERE created_at < %s", $cutoff));
  }

  private static function sanitize_ms($value)
  {
    if (!is_numeric($value)) {
      return null;
    }
    $num = (int) round((float) $value);
    return $num >= 0 && $num <= 120000 ? $num : null;
  }

  private static function sanitize_cls($value)
  {
    if (!is_numeric($value)) {
      return null;
    }
    $num = round((float) $value, 2);
    return $num >= 0 && $num <= 100 ? $num : null;
  }

  private static function sanitize_path($path)
  {
    $path = trim(wp_unslash($path));
    if ($path === '') {
      return '/';
    }
    $path = '/' . ltrim($path, '/');
    return substr($path, 0, 255);
  }

  private static function sanitize_country($code)
  {
    $code = strtoupper(trim($code));
    if (preg_match('/^[A-Z]{2}$/', $code) && $code !== 'XX' && $code !== 'T1') {
      return $code;
    }
    return '';
  }

  private static function detect_country()
  {
    foreach (['HTTP_CF_IPCOUNTRY', 'HTTP_CLOUDFRONT_VIEWER_COUNTRY', 'HTTP_X_COUNTRY_CODE'] as $hdr) {
      if (!empty($_SERVER[$hdr])) {
        $country = self::sanitize_country((string) $_SERVER[$hdr]);
        if ($country !== '') {
          return $country;
        }
      }
    }
    return '';
  }
}
