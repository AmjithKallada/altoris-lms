@php
  $paths = [
    'school' => '<path d="m3 10 9-6 9 6M5 10v10h14V10M9 20v-6h6v6M10 9h4"/>',
    'college' => '<path d="m2 9 10-5 10 5-10 5-10-5Zm4 3v5c4 3 8 3 12 0v-5M22 9v8"/>',
    'tuition' => '<path d="M4 5h12a4 4 0 0 1 4 4v11H8a4 4 0 0 1-4-4zM8 20V9M11 10h6"/>',
    'attendance' => '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18m-13 5 3 3 5-6"/>',
    'fees' => '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M3 10h18m-14 5h4"/>',
    'grades' => '<path d="M5 3h10l4 4v14H5zM14 3v5h5M8 13h8m-8 4h6"/>',
    'portal' => '<circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2m1-15a3 3 0 0 1 0 6m1 3a5 5 0 0 1 4 5v1"/>',
    'notes' => '<path d="M5 4h14v16H5zM8 8h8m-8 4h8m-8 4h5"/>',
    'stars' => '<path d="m12 3 3 6 6 1-4.5 4.5 1 6.5-5.5-3-5.5 3 1-6.5L3 10l6-1z"/>',
    'news' => '<path d="M4 9v6h4l9 4V5L8 9zM8 15l2 5h3l-2-4m9-7v6"/>',
    'brand' => '<path d="m12 3 9 5-9 5-9-5 9-5Zm-9 9 9 5 9-5m-18 4 9 5 9-5"/>',
  ];
@endphp
<svg class="feature-glyph" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $paths[$name] !!}</svg>
