@php($palette = \App\Support\SchoolPalette::make($school->brand_color ?? null))
<style>
:is(.school-branded,.public-cosmos) {
  --school-color:{{ $palette['color'] }};
  --school-on-color:{{ $palette['on'] }};
  --school-shade:{{ $palette['shade'] }};
  --school-ink-light:{{ $palette['light'] }};
  --school-ink-dark:{{ $palette['dark'] }};
  --pri:var(--school-ink-light);
  --pri2:color-mix(in srgb,var(--school-color) 10%,var(--card,#fff));
  --pri3:color-mix(in srgb,var(--school-color) 19%,var(--card,#fff));
  --grad:linear-gradient(115deg,var(--school-color),var(--school-shade));
  --blue:var(--pri);
}
html[data-theme=dark] :is(.school-branded,.public-cosmos) { --pri:var(--school-ink-dark); }
</style>
<link rel="stylesheet" href="/css/school-brand.css?v=1">
