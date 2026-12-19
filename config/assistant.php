<?php
return [
  'api_key' => env('OPENAI_API_KEY'),
  'model' => env('OPENAI_DRAFT_MODEL', 'gpt-4.1-mini'),
];
