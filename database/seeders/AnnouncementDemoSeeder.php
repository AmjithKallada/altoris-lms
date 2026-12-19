<?php
namespace Database\Seeders;

use App\Models\{Announcement, School, User};
use Illuminate\Database\Seeder;

class AnnouncementDemoSeeder extends Seeder {
  public function run(): void {
    if (Announcement::exists()) return;
    Announcement::create(['user_id' => User::where('role', 'superadmin')->value('id'), 'title' => 'New: parent portal & attendance streaks', 'type' => 'info', 'audience' => 'staff',
      'body' => "We've added a parent portal link you can share from the People tab, and attendance streaks that forgive a couple of slips a month.\nOpen Settings to tune it."]);
    Announcement::create(['user_id' => User::where('role', 'superadmin')->value('id'), 'title' => 'Scheduled maintenance on Sunday, 2–3 AM', 'type' => 'maintenance', 'audience' => 'everyone', 'pinned' => true, 'expires_on' => today()->addDays(10),
      'body' => 'The platform will be briefly unavailable while we upgrade our servers.']);
    $s = School::where('institution_type', 'school')->first();
    if ($s) Announcement::create(['school_id' => $s->id, 'user_id' => User::where('school_id', $s->id)->where('role', 'admin')->value('id'), 'title' => 'Parent–teacher meeting this Saturday', 'type' => 'important', 'audience' => 'everyone', 'expires_on' => today()->addDays(6),
      'body' => 'Please meet your class teacher between 10 AM and 1 PM. Report cards will be shared.']);
  }
}
