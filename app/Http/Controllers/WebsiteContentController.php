<?php
namespace App\Http\Controllers;

use App\Models\{CompanyActivity, WebsiteContent};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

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
            'team.*.image' => 'nullable|image|mimes:jpeg,png,webp|max:5120|dimensions:max_width=3000,max_height=3000',
        ]);
        $previousTeam = WebsiteContent::current()['team'] ?? [];
        $storedImages = [];
        $team = [];

        foreach ($data['team'] ?? [] as $index => $member) {
            $image = $request->file("team.$index.image");
            unset($member['image']);
            if ($image) {
                $path = $image->storePublicly('team-members', 'public');
                if (!$path) {
                    Storage::disk('public')->delete($storedImages);
                    throw new \RuntimeException('Unable to store the team member photo.');
                }
                $storedImages[] = $path;
                $member['image'] = $path;
            } elseif (!empty($previousTeam[$index]['image'])) {
                $member['image'] = $previousTeam[$index]['image'];
            }
            $team[] = $member;
        }

        $data['team'] = $team;
        try {
            DB::transaction(function () use ($data) {
                WebsiteContent::updateOrCreate(['id' => 1], ['content' => $data]);
                CompanyActivity::log('website.updated', 'Updated About and Contact website content');
            });
        } catch (\Throwable $error) {
            Storage::disk('public')->delete($storedImages);
            throw $error;
        }

        $retainedImages = array_column($team, 'image');
        foreach ($previousTeam as $member) {
            $path = $member['image'] ?? null;
            if ($path && str_starts_with($path, 'team-members/') && !in_array($path, $retainedImages, true)) {
                Storage::disk('public')->delete($path);
            }
        }
        return redirect('/super/website')->with('ok', 'Website content saved.');
    }
}
