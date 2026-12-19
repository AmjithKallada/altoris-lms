<?php
namespace App\Services;

use App\Models\{MessageLog, School};
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class Notifier {
  /** What happened during this request, so the UI can say WHY a message did not go out. */
  public static array $stats = ['sent' => 0, 'failed' => 0, 'nocontact' => 0, 'nochannel' => 0, 'logmail' => 0];
  public static string $err = '';

  public static function problems(): ?string {
    $s = self::$stats; $p = [];
    if ($s['nochannel']) $p[] = 'no notification channel is selected or enabled for this school (check the boxes at the top of the page and Settings)';
    if ($s['nocontact']) $p[] = $s['nocontact'].' skipped: no phone / email on file';
    if ($s['failed']) $p[] = $s['failed'].' failed: '.Str::limit(self::$err, 110);
    if ($s['logmail']) $p[] = $s['logmail'].' email(s) were only written to the log — set the MAIL_* values in .env to really send';
    return $p ? implode(' · ', $p) : null;
  }

  /** Notify a student's contact(s) - guardian, student or both, per the institution's setting - on every enabled channel. */
  public static function parent($student, string $subject, string $body, array $channels, ?string $targetOverride = null): int {
    static $cache = [];
    $sch = $cache[$student->school_id] ??= School::find($student->school_id);
    $channels = array_values(array_intersect($channels, $sch?->channels ?? []));
    if (!$channels) { self::$stats['nochannel']++; return 0; }
    $target = $targetOverride ?? ($sch->notify_target ?: 'guardian');
    $sent = 0;
    foreach ($channels as $ch) {
      $tos = [];
      if (in_array($target, ['guardian', 'both'])) $tos[] = $ch === 'email' ? $student->parent_email : $student->parent_phone;
      if (in_array($target, ['student', 'both'])) $tos[] = $ch === 'email' ? $student->email : $student->phone;
      $tos = array_unique(array_filter($tos));
      if (!$tos) { self::$stats['nocontact']++; continue; }
      foreach ($tos as $to) {
        $ok = false; $err = null;
        try {
          if ($ch === 'email') {
            Mail::raw($body, fn($m) => $m->to($to)->subject($subject));
            $ok = true;
            if (config('mail.default') === 'log') self::$stats['logmail']++;
          } else {
            $c = config('messaging');
            if (!$c['sid'] || !$c['token']) throw new \RuntimeException('Twilio keys (TWILIO_SID / TWILIO_TOKEN) are missing in .env');
            $wa = $ch === 'whatsapp';
            if (!($wa ? $c['wa_from'] : $c['sms_from'])) throw new \RuntimeException(($wa ? 'TWILIO_WHATSAPP_FROM' : 'TWILIO_FROM').' is missing in .env');
            $r = Http::asForm()->withBasicAuth($c['sid'], $c['token'])
              ->post("https://api.twilio.com/2010-04-01/Accounts/{$c['sid']}/Messages.json", [
                'From' => $wa ? 'whatsapp:'.$c['wa_from'] : $c['sms_from'],
                'To'   => ($wa ? 'whatsapp:' : '').$to,
                'Body' => $body,
              ]);
            $ok = $r->successful();
            if (!$ok) $err = $r->json('message') ?: Str::limit($r->body(), 120);
          }
        } catch (\Throwable $e) { $err = $e->getMessage(); }
        MessageLog::create(['student_id' => $student->id, 'channel' => $ch, 'to' => $to, 'body' => $body, 'ok' => $ok, 'error' => $err]);
        if ($ok) { $sent++; self::$stats['sent']++; } else { self::$stats['failed']++; self::$err = $err ?: self::$err; }
      }
    }
    return $sent;
  }

  public static function many($students, callable $msg, array $channels, string $subject): int {
    $n = 0;
    foreach ($students as $s) $n += self::parent($s, $subject, $msg($s), $channels);
    return $n;
  }
}
