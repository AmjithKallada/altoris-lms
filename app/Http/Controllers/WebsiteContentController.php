<?php
namespace App\Http\Controllers;

use App\Models\{CompanyActivity, WebsiteContent};
use Illuminate\Http\Request;

class WebsiteContentController extends Controller {
    public function about() {
        return view('public.about', ['content' => WebsiteContent::current(), 'seoTitle' => 'About us · ALTIORA',
            'seoDescription' => 'Learn about ALTIORA and its education management platform.', 'seoPath' => '/about']);
    }

    public function edit() {
        return view('super.website', ['content' => WebsiteContent::current()]);
    }

    public function update(Request $request) {
        $data = $request->validate([
            'about_title' => 'required|string|max:120', 'about_intro' => 'required|string|max:1000',
            'about_heading' => 'required|string|max:120', 'about_body' => 'required|string|max:5000',
            'mission' => 'nullable|string|max:2000', 'contact_title' => 'required|string|max:120',
            'contact_intro' => 'required|string|max:1000', 'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:80', 'contact_address' => 'nullable|string|max:1000',
            'contact_hours' => 'nullable|string|max:200', 'team' => 'nullable|array|max:50',
            'team.*.name' => 'required|string|max:120', 'team.*.role' => 'required|string|max:120',
            'team.*.bio' => 'nullable|string|max:1000',
        ]);
        $data['team'] = array_values($data['team'] ?? []);
        WebsiteContent::updateOrCreate(['id' => 1], ['content' => $data]);
        CompanyActivity::log('website.updated', 'Updated About and Contact website content');
        return redirect('/super/website')->with('ok', 'Website content saved.');
    }
}
