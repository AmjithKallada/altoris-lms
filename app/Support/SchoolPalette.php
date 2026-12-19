<?php
namespace App\Support;

class SchoolPalette {
  public const DEFAULT = '#4f46e5';

  public static function valid(?string $color): string {
    return is_string($color) && preg_match('/^#[0-9a-fA-F]{6}$/D', $color) ? strtolower($color) : self::DEFAULT;
  }

  private static function rgb(string $color): array {
    return [hexdec(substr($color, 1, 2)), hexdec(substr($color, 3, 2)), hexdec(substr($color, 5, 2))];
  }
  private static function mix(string $color, string $target, float $amount): string {
    $a = self::rgb($color); $b = self::rgb($target);
    return sprintf('#%02x%02x%02x', ...array_map(fn($x, $y) => (int) round($x + ($y - $x) * $amount), $a, $b));
  }
  private static function luminance(string $color): float {
    $v = array_map(function ($n) {
      $n /= 255;
      return $n <= .04045 ? $n / 12.92 : (($n + .055) / 1.055) ** 2.4;
    }, self::rgb($color));
    return .2126 * $v[0] + .7152 * $v[1] + .0722 * $v[2];
  }
  private static function contrast(string $a, string $b): float {
    $x = self::luminance($a); $y = self::luminance($b);
    return (max($x, $y) + .05) / (min($x, $y) + .05);
  }
  private static function readable(string $color, string $background, string $toward): string {
    for ($i = 0; $i <= 100; $i += 5) {
      $candidate = self::mix($color, $toward, $i / 100);
      if (self::contrast($candidate, $background) >= 4.5) return $candidate;
    }
    return $toward;
  }
  public static function make(?string $color): array {
    $color = self::valid($color);
    $on = self::contrast($color, '#ffffff') >= self::contrast($color, '#000000') ? '#ffffff' : '#000000';
    return ['color' => $color, 'on' => $on,
      'shade' => self::mix($color, $on === '#ffffff' ? '#000000' : '#ffffff', .15),
      'light' => self::readable($color, '#ffffff', '#000000'),
      'dark' => self::readable($color, '#1b2840', '#ffffff')];
  }
}
