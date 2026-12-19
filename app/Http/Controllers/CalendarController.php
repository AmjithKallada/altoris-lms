<?php
namespace App\Http\Controllers;

use App\Models\{Attendance, Classroom, CompanyInvoice, CompanyPayment, Fee, Note, Payment, School, SchoolCalendarClosure, Student, WeeklyTimetable};
use App\Services\Notifier;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CalendarController extends Controller {
  public function classEvents(Request $r, Classroom $classroom) {
    $classroom->authorizeView();
    [$start, $end] = $this->monthRange($r);
    $events = [];
    $closures = SchoolCalendarClosure::where('school_id', $classroom->school_id)
      ->whereDate('date', '>=', $start->toDateString())->whereDate('date', '<=', $end->toDateString())
      ->get()->keyBy(fn ($closure) => $closure->date->toDateString());
    foreach ($closures as $closure) {
      $closeTime = $closure->close_time ? substr($closure->close_time, 0, 5) : null;
      $closeTimeLabel = $closeTime ? Carbon::createFromFormat('H:i', $closeTime)->format('g:i A') : null;
      $events[] = [
        'date' => $closure->date->toDateString(), 'type' => $closeTime ? 'early-closure' : 'closure',
        'title' => $closure->title,
        'close_time' => $closeTime, 'details' => $closure->details,
        'detail' => ($closeTimeLabel ? 'School closes at '.$closeTimeLabel : 'School closed all day')
          .($closure->details ? ' · '.$closure->details : ''),
        'url' => '/classes/'.$classroom->id.'#calendar',
      ];
    }

    foreach (Note::where('classroom_id', $classroom->id)->whereBetween('due_date', [$start->toDateString(), $end->toDateString()])
      ->with('student')->orderBy('due_date')->get() as $note) {
      $events[] = [
        'date' => $note->due_date->toDateString(), 'type' => $note->type === 'homework' ? 'homework' : 'note',
        'title' => $note->title, 'detail' => ($note->type === 'homework' ? 'Homework' : 'Note').' · '.($note->student->name ?? 'Whole class')
          .($note->body ? ' · '.$note->body : ''),
        'url' => '/classes/'.$classroom->id.'#notes',
      ];
    }

    foreach ($classroom->assessments()->whereBetween('date', [$start->toDateString(), $end->toDateString()])->orderBy('date')->get() as $assessment) {
      $events[] = [
        'date' => $assessment->date, 'type' => 'assessment', 'title' => $assessment->title,
        'detail' => ucfirst($assessment->type).' · Maximum '.$assessment->max_marks.' marks',
        'url' => '/classes/'.$classroom->id.'#gradebook',
      ];
    }

    $attendance = Attendance::where('classroom_id', $classroom->id)
      ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
      ->selectRaw('date, status, COUNT(*) as total')->groupBy('date', 'status')->get();
    foreach ($attendance->groupBy(fn ($row) => substr((string) $row->date, 0, 10)) as $date => $rows) {
      $counts = $rows->pluck('total', 'status');
      $events[] = [
        'date' => $date, 'type' => 'attendance', 'title' => 'Attendance marked',
        'detail' => 'Present '.$counts->get('present', 0).' · Absent '.$counts->get('absent', 0)
          .' · Late '.$counts->get('late', 0).' · Leave '.$counts->get('leave', 0),
        'url' => '/classes/'.$classroom->id.'#attendance',
      ];
    }

    $weekStart = $start->copy()->startOfWeek(Carbon::MONDAY);
    $weekEnd = $end->copy()->endOfWeek(Carbon::SUNDAY);
    $schedules = WeeklyTimetable::where('classroom_id', $classroom->id)->where('status', 'published')
      ->whereBetween('week_start', [$weekStart->toDateString(), $weekEnd->toDateString()])
      ->with(['slots.assignment.course', 'slots.assignment.teacher'])->get();
    foreach ($schedules as $schedule) {
      foreach ($schedule->slots as $slot) {
        $date = $schedule->week_start->copy()->addDays((int) $slot->day - 1);
        if ($date->lt($start) || $date->gt($end)) continue;
        $assignment = $slot->assignment;
        $startTime = substr($slot->starts_at, 0, 5);
        $endTime = substr($slot->ends_at, 0, 5);
        $startTimeLabel = Carbon::createFromFormat('H:i', $startTime)->format('g:i A');
        $endTimeLabel = Carbon::createFromFormat('H:i', $endTime)->format('g:i A');
        $closure = $closures->get($date->toDateString());
        $closeTime = $closure?->close_time ? substr($closure->close_time, 0, 5) : null;
        $closeTimeLabel = $closeTime ? Carbon::createFromFormat('H:i', $closeTime)->format('g:i A') : null;
        $title = $assignment?->course?->name ?? 'Class period';
        $type = 'timetable';
        $detail = $startTimeLabel.'–'.$endTimeLabel.($assignment?->teacher ? ' · '.$assignment->teacher->name : '');
        if ($closure && (!$closeTime || $startTime >= $closeTime)) {
          $type = 'cancelled-period';
          $detail .= ' · Cancelled: '.$closure->title;
        } elseif ($closeTime && $endTime > $closeTime) {
          $type = 'shortened-period';
          $detail .= ' · Ends early at '.$closeTimeLabel;
        }
        $events[] = [
          'date' => $date->toDateString(), 'type' => $type, 'title' => $title,
          'detail' => $detail,
          'url' => '/classes/'.$classroom->id.'#timetable',
        ];
      }
    }

    return response()->json(['events' => $events]);
  }

  public function fees() {
    return view('fees.calendar');
  }

  public function feeEvents(Request $r) {
    [$start, $end] = $this->monthRange($r);
    $events = [];
    foreach (SchoolCalendarClosure::whereDate('date', '>=', $start->toDateString())
      ->whereDate('date', '<=', $end->toDateString())->get() as $closure) {
      $closeTime = $closure->close_time ? substr($closure->close_time, 0, 5) : null;
      $closeTimeLabel = $closeTime ? Carbon::createFromFormat('H:i', $closeTime)->format('g:i A') : null;
      $events[] = [
        'date' => $closure->date->toDateString(), 'type' => $closeTime ? 'early-closure' : 'closure',
        'title' => $closure->title,
        'close_time' => $closeTime, 'details' => $closure->details,
        'detail' => ($closeTimeLabel ? 'School closes at '.$closeTimeLabel : 'School closed all day')
          .($closure->details ? ' · '.$closure->details : ''),
        'url' => '/fees/calendar',
      ];
    }

    $fees = Fee::whereHas('student', fn ($query) => $query->whereNull('deleted_at'))
      ->whereBetween('due_date', [$start->toDateString(), $end->toDateString()])
      ->with(['student', 'classroom'])->withSum('payments', 'amount')->orderBy('due_date')->get();
    foreach ($fees as $fee) {
      $events[] = [
        'date' => $fee->due_date->toDateString(), 'type' => $fee->status === 'overdue' ? 'fee-overdue' : 'fee-due',
        'title' => $fee->student->name.' · '.$fee->title,
        'detail' => ($fee->classroom->name ?? 'Class').' · '.ucfirst($fee->status).' · Balance ₹'.number_format($fee->balance, 2),
        'url' => '/fees?class_id='.$fee->classroom_id,
      ];
    }

    foreach (Payment::whereBetween('paid_on', [$start->toDateString(), $end->toDateString()])
      ->with(['student', 'fee'])->orderBy('paid_on')->get() as $payment) {
      $events[] = [
        'date' => $payment->paid_on->toDateString(), 'type' => 'fee-payment',
        'title' => 'Payment received · '.$payment->student->name,
        'detail' => ($payment->fee->title ?? 'Student fee').' · ₹'.number_format($payment->amount, 2)
          .' · '.strtoupper($payment->method),
        'url' => '/fees',
      ];
    }

    return response()->json(['events' => $events]);
  }

  public function storeClosure(Request $r) {
    $data = $r->validate([
      'date' => 'required|date_format:Y-m-d',
      'mode' => 'required|in:all_day,early_close,remove',
      'title' => 'required_unless:mode,remove|string|max:120',
      'details' => 'nullable|string|max:1000',
      'close_time' => 'required_if:mode,early_close|nullable|date_format:H:i',
      'notify' => 'nullable|boolean',
      'channels' => 'nullable|array',
      'channels.*' => 'required|in:whatsapp,sms,email',
    ]);
    $school = School::current();
    if ($data['mode'] === 'remove') {
      SchoolCalendarClosure::where('school_id', $school->id)->whereDate('date', $data['date'])->delete();
      return response()->json(['msg' => 'School closure removed.']);
    }

    $closure = SchoolCalendarClosure::where('school_id', $school->id)->whereDate('date', $data['date'])->first()
      ?? new SchoolCalendarClosure(['school_id' => $school->id, 'date' => $data['date']]);
    $closure->fill([
      'title' => $data['title'],
      'details' => $data['details'] ?? null,
      'close_time' => $data['mode'] === 'early_close' ? $data['close_time'] : null,
      'created_by' => auth()->id(),
    ])->save();
    $message = 'School closure saved.';
    $warn = null;
    if ($r->boolean('notify')) {
      $channels = array_values(array_intersect($data['channels'] ?? [], $school->channels ?? []));
      $when = Carbon::parse($closure->date)->format('l, d M Y');
      $closureMessage = $closure->close_time
        ? "School will close at ".Carbon::createFromFormat('H:i', substr($closure->close_time, 0, 5))->format('g:i A')." on $when."
        : "School will remain closed all day on $when.";
      if ($closure->details) $closureMessage .= ' '.$closure->details;
      $sent = Notifier::many(Student::where('school_id', $school->id)->get(),
        fn () => $closureMessage, $channels, 'School closure: '.$closure->title);
      $message = "School closure saved, $sent message(s) sent.";
      $warn = Notifier::problems();
    }
    return response()->json(['msg' => $message, 'warn' => $warn]);
  }

  public function platform() {
    return view('company.calendar');
  }

  public function platformEvents(Request $r) {
    [$start, $end] = $this->monthRange($r);
    $events = [];

    foreach (CompanyInvoice::withPayments()->with('school')->whereBetween('company_invoices.due_on', [$start->toDateString(), $end->toDateString()])
      ->orderBy('company_invoices.due_on')->get() as $invoice) {
      $events[] = [
        'date' => $invoice->due_on->toDateString(), 'type' => $invoice->status === 'overdue' ? 'invoice-overdue' : 'invoice-due',
        'title' => 'Invoice #'.$invoice->id.' · '.$invoice->school->name,
        'detail' => $invoice->package_name.' · '.ucfirst($invoice->status).' · Balance ₹'.number_format($invoice->balance, 2),
        'url' => '/company/invoices/'.$invoice->id,
      ];
    }

    foreach (CompanyPayment::whereNull('voided_at')->whereBetween('paid_on', [$start->toDateString(), $end->toDateString()])
      ->with('school')->orderBy('paid_on')->get() as $payment) {
      $events[] = [
        'date' => $payment->paid_on->toDateString(), 'type' => 'platform-payment',
        'title' => 'Payment received · '.$payment->school->name,
        'detail' => '₹'.number_format($payment->amount, 2).' · '.strtoupper($payment->method)
          .($payment->reference ? ' · '.$payment->reference : ''),
        'url' => '/company/payments',
      ];
    }

    return response()->json(['events' => $events]);
  }

  private function monthRange(Request $r): array {
    $data = $r->validate(['month' => 'nullable|date_format:Y-m']);
    $month = Carbon::createFromFormat('!Y-m', $data['month'] ?? today()->format('Y-m'));
    return [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()];
  }
}
