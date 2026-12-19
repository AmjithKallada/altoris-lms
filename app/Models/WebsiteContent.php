<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteContent extends Model {
    protected $table = 'website_content';
    protected $guarded = [];
    protected $casts = ['content' => 'array'];

    public static function current(): array {
        return array_replace([
            'about_title' => 'About us',
            'about_intro' => 'ALTIORA helps schools, colleges and tuition centres manage their everyday work in one workspace.',
            'about_heading' => 'What we do',
            'about_body' => 'We bring attendance, academic records, timetables, fees and family communication together so institution teams can keep track of their work.',
            'mission' => 'Our goal is to make administration easier for staff and give families clearer access to student updates.',
            'contact_title' => 'Contact us',
            'contact_intro' => 'Ask about pricing, request a demo or tell us what your institution needs.',
            'contact_email' => '', 'contact_phone' => '', 'contact_address' => '', 'contact_hours' => '',
            'team' => [],
        ], static::find(1)?->content ?? []);
    }
}
