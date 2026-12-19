<?php
namespace App\Support;

/** Tiny inline-SVG chart helpers (no JS library needed). */
class Chart {
  /** Smooth area/line path for $v (nulls count as 0) inside a $w x $h box. */
  public static function area(array $v, float $w = 300, float $h = 80, float $pad = 6, ?float $max = null): array {
    $n = count($v);
    if ($n < 2) return ['line' => '', 'area' => '', 'pts' => []];
    $vals = array_map(fn($x) => (float) ($x ?? 0), $v);
    $max = $max ?: max(max($vals), 1);
    $pts = [];
    foreach ($vals as $i => $x) $pts[] = [round($pad + ($w - 2 * $pad) * $i / ($n - 1), 1), round($h - $pad - ($h - 2 * $pad) * min($x / $max, 1), 1)];
    $d = 'M'.$pts[0][0].','.$pts[0][1];
    for ($i = 1; $i < $n; $i++) { $cx = round(($pts[$i - 1][0] + $pts[$i][0]) / 2, 1); $d .= " C$cx,{$pts[$i - 1][1]} $cx,{$pts[$i][1]} {$pts[$i][0]},{$pts[$i][1]}"; }
    return ['line' => $d, 'area' => $d.' L'.$pts[$n - 1][0].",$h L".$pts[0][0].",$h Z", 'pts' => $pts];
  }
  /** Donut segments from [['v'=>amount,'c'=>'#hex','l'=>'label'],...] -> adds pct (0-100) and offset (for pathLength=100 circles). */
  public static function donut(array $parts): array {
    $sum = max(array_sum(array_column($parts, 'v')), 0.0001); $o = 0; $out = [];
    foreach ($parts as $p) { $pc = round($p['v'] * 100 / $sum, 2); $out[] = $p + ['pct' => $pc, 'off' => $o]; $o += $pc; }
    return $out;
  }
}
