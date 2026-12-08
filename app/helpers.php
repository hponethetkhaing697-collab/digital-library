<?php
use App\Models\LibrarySetting;
if (!function_exists('setting')) { function setting(string $key, mixed $default=null): mixed { static $cache=[]; if(!array_key_exists($key,$cache)) $cache[$key]=LibrarySetting::where('setting_key',$key)->value('setting_value'); return $cache[$key] ?? $default; } }
