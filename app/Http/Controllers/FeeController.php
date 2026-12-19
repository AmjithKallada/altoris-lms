<?php
namespace App\Http\Controllers;

use App\Models\{Classroom, Fee, Payment, School, Student};
use App\Services\{Billing, Notifier};
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FeeController extends Controller {
  public function index(Request $r) {
    $query = Fee::whereHas('student', fn($q) => $q->whereNull('deleted_at'))
      ->when($r->filled('class_id'), fn($q) => $q->where('classroom_id', $r->query('class_id')));
    if ($r->filled('q')) {
      $like = '%'.trim((string) $r->query('q')).'%';
      $query->where(fn($q) => $q->where('title', 'like', $like)->orWhereHas('student', fn($s) => $s->where('name', 'like', $like)));
    }
    $paidSql = '(select coalesce(sum(payments.amount), 0) from payments where payments.fee_id = fees.id and payments.school_id = fees.school_id)';
    switch ($r->query('status')) {
      case 'paid': $query->whereRaw("$paidSql >= fees.amount"); break;
      case 'overdue': $query->whereRaw("$paidSql < fees.amount")->whereDate('due_date', '<', today()); break;
      case 'partial': $query->whereRaw("$paidSql > 0 and $paidSql < fees.amount")->whereDate('due_date', '>=', today()); break;
      case 'pending': $query->whereRaw("$paidSql = 0 and fees.amount > 0")->whereDate('due_date', '>=', today()); break;
    }
    $billed = (clone $query)->sum('amount');
    $paid = Payment::whereIn('fee_id', (clone $query)->select('fees.id'))->sum('amount');
    $fees = $query->with(['student', 'classroom', 'payments'])->withSum('payments', 'amount')
      ->orderBy('due_date')->orderBy('id')->paginate(50)->withQueryString();
    $classes = Classroom::with(['terms' => fn($q) => $q->orderBy('starts_on')->orderBy('id')])->orderBy('name')->get();
    $sc = School::current(); $terms = []; $amounts = [];
    foreach ($classes as $c) {
      $terms[$c->id] = Billing::termFor($c, $c->terms);
      $amounts[$c->id] = Billing::amount($c, $sc);
    }
    $unbilledQuery = Student::query()->where(function ($q) use ($classes, $terms) {
      if ($classes->isEmpty()) { $q->whereRaw('1 = 0'); return; }
      foreach ($classes as $c) {
        $term = $terms[$c->id];
        $q->orWhere(function ($s) use ($c, $term) {
          $s->where('classroom_id', $c->id)->whereDoesntHave('fees', fn($f) => $term ? $f->where('term_id', $term->id) : $f);
        });
      }
    });
    $unbilled = $unbilledQuery->with('classroom')->orderBy('id')->paginate(50, ['*'], 'unbilled_page')->withQueryString();
    $unbilled->getCollection()->transform(fn($s) => ['s' => $s, 'c' => $s->classroom, 't' => $terms[$s->classroom_id], 'amount' => $amounts[$s->classroom_id]]);
    return view('fees.index', [
      'unbilled' => $unbilled, 'hasClasses' => $classes->isNotEmpty(), 'hasStudents' => Student::exists(),
      'school' => $sc, 'fees' => $fees, 'classes' => $classes,
      'totals' => ['billed' => $billed, 'paid' => $paid, 'due' => max(0, $billed - $paid)],
    ]);
  }

  public function students(Request $r) {
    $d = $r->validate(['classroom_id' => 'required|integer', 'q' => 'nullable|string|max:100']);
    Classroom::findOrFail($d['classroom_id']);
    return Student::where('classroom_id', $d['classroom_id'])
      ->when(!empty($d['q']), fn($q) => $q->where('name', 'like', '%'.$d['q'].'%'))
      ->orderBy('name')->limit(50)->get(['id', 'name']);
  }

  /** Create a fee for one student, or for every student in the class. */
  public function store(Request $r) {
    $schoolId = auth()->user()->school_id;
    $d = $r->validate(['classroom_id' => ['required', \Illuminate\Validation\Rule::exists('classrooms', 'id')->where('school_id', $schoolId)],
      'student_id' => ['nullable', \Illuminate\Validation\Rule::exists('students', 'id')->where('school_id', $schoolId)->where('classroom_id', $r->input('classroom_id'))->whereNull('deleted_at')],
      'title' => 'required', 'amount' => 'required|numeric|min:1', 'due_date' => 'required|date']);
    $students = Student::where('classroom_id', $d['classroom_id'])->when($d['student_id'] ?? null, fn($q, $v) => $q->where('id', $v))->get();
    if ($students->isEmpty()) return response()->json(['message' => 'This has no students yet. Add students first.'], 422);
    foreach ($students as $s) Fee::create(['classroom_id' => $s->classroom_id, 'student_id' => $s->id] + collect($d)->only(['title', 'amount', 'due_date'])->all());
    return response()->json(['msg' => $students->count().' fee(s) created']);
  }

  /** Bill every student for a new period (e.g. this month / this semester), using the class fee or the standard fee. */
  public function generate(Request $r) {
    $r->validate(['title' => 'required|max:80', 'due_date' => 'nullable|date']);
    $sc = School::current(); $due = $r->input('due_date') ?: today()->addDays($sc->fee_due_days)->toDateString(); $n = 0;
    foreach (Classroom::with('students')->get() as $c) {
      $amt = $c->fee_amount ?: $sc->fee_amount; if (!$amt) continue;
      foreach ($c->students as $s) {
        if (Fee::where('student_id', $s->id)->where('title', $r->title)->exists()) continue;
        Fee::create(['classroom_id' => $c->id, 'student_id' => $s->id, 'title' => $r->title, 'amount' => $amt, 'due_date' => $due]); $n++;
      }
    }
    return response()->json(['msg' => "$n fee(s) generated for “{$r->title}”"]);
  }

  /** Add students who are not billed yet to the payment table (default fee + current term). */
  public function billStudents(Request $r) {
    $r->validate(['ids' => 'required|array|min:1']);
    $n = 0;
    foreach (Student::with('classroom')->whereIn('id', $r->ids)->get() as $s) if (Billing::bill($s, Billing::termFor($s->classroom))) $n++;
    return response()->json(['msg' => $n ? "$n student(s) added to payments" : 'Nothing to add — set a default fee in Settings first']);
  }

  public function pay(Request $r, Fee $fee) {
    $d = $r->validate(['amount' => 'required|numeric|min:0.01|decimal:0,2', 'method' => 'required|in:cash,upi,card,bank,cheque',
      'paid_on' => 'required|date', 'note' => 'nullable|string|max:150']);
    $p = DB::transaction(function () use ($fee, $d) {
      $locked = Fee::whereKey($fee->id)->lockForUpdate()->firstOrFail();
      $paid = Payment::where('fee_id', $locked->id)->sum('amount');
      $balance = round((float) $locked->amount - (float) $paid, 2);
      if ((float) $d['amount'] > $balance) {
        throw ValidationException::withMessages(['amount' => 'The payment exceeds the current balance of ₹'.number_format($balance, 2).'.']);
      }
      $p = Payment::create($d + ['fee_id' => $locked->id, 'student_id' => $locked->student_id]);
      $p->update(['receipt_no' => 'RCPT-'.str_pad($p->id, 6, '0', STR_PAD_LEFT)]);
      return $p;
    });
    $msg = 'Payment recorded, receipt '.$p->receipt_no;
    if ($r->boolean('send')) $msg .= ' · '.$this->sendReceiptMsg($p, $r->input('channels', [])).' message(s) sent';
    return response()->json(['msg' => $msg]);
  }

  public function remind(Request $r, Fee $fee) {
    $fee->load('payments', 'student');
    $n = $this->remindOne($fee, $r->input('channels', []));
    return response()->json(['msg' => "$n reminder(s) sent"]);
  }

  /** One click: remind every parent with an overdue (or any unpaid) balance. */
  public function remindAll(Request $r) {
    $fees = Fee::with(['payments', 'student'])->whereHas('student', fn($q) => $q->whereNull('deleted_at'))
      ->when($r->class_id, fn($q, $v) => $q->where('classroom_id', $v))->get()
      ->filter(fn($f) => $r->input('scope') === 'all' ? $f->balance > 0 : $f->status === 'overdue');
    $n = 0; foreach ($fees as $f) $n += $this->remindOne($f, $r->input('channels', []));
    return response()->json(['msg' => "{$fees->count()} fee(s) reminded, $n message(s) sent"]);
  }

  public function sendReceipt(Request $r, Payment $payment) {
    return response()->json(['msg' => $this->sendReceiptMsg($payment, $r->input('channels', [])).' message(s) sent']);
  }

  /** Public, signed payment page (UPI QR + app link) linked from reminders. */
  public function payPage(string $fee) {
    $fee = Fee::withoutGlobalScope('school')->findOrFail($fee);
    request()->attributes->set('public_school_id', $fee->school_id);
    $fee->load('payments', 'student');
    $school = School::find($fee->school_id);
    return view('fees.pay', ['fee' => $fee, 'school' => $school, 'link' => $school->upiLink($fee->balance, $fee->title.' '.$fee->student->name)]);
  }

  /** Public, signed link so parents can open the receipt without logging in. */
  public function receipt(string $payment) {
    return view('fees.receipt', $this->receiptData($payment));
  }

  /** Download a PDF from the same signed, public receipt link. */
  public function downloadReceipt(string $payment) {
    $data = $this->receiptData($payment);
    $receiptNo = $data['p']->receipt_no ?: 'receipt-'.$data['p']->id;
    return Pdf::loadView('fees.receipt-pdf', $data)->setPaper('a4')->download($receiptNo.'.pdf');
  }

  private function receiptData(string $payment): array {
    $payment = Payment::withoutGlobalScope('school')->findOrFail($payment);
    request()->attributes->set('public_school_id', $payment->school_id);
    $payment->load('fee', 'student');
    $student = $payment->student;
    $fee = $payment->fee;
    return [
      'p' => $payment, 'fee' => $fee, 'student' => $student,
      'class' => Classroom::withoutGlobalScopes()->find($student->classroom_id),
      'school' => School::find($payment->school_id),
      'after' => $fee->amount - Payment::where('fee_id', $fee->id)->where('id', '<=', $payment->id)->sum('amount'),
    ];
  }

  private function remindOne(Fee $f, $ch): int {
    $m = "Fee reminder: {$f->student->name} - {$f->title}. Balance ₹".number_format($f->balance, 2)." due on {$f->due_date->format('d M Y')}. Kindly pay at the earliest.";
    $sc = School::find($f->school_id);
    if ($sc->has_upi) $m .= ' Pay via UPI: '.URL::signedRoute('pay', $f);
    return Notifier::parent($f->student, "Fee reminder: {$f->title}", $m, (array) $ch);
  }

  private function sendReceiptMsg(Payment $p, $ch): int {
    $p->load('fee.payments', 'student');
    $bal = $p->fee->amount - $p->fee->payments->where('id', '<=', $p->id)->sum('amount');
    $m = "Receipt {$p->receipt_no}: ₹".number_format($p->amount, 2)." received for {$p->student->name} ({$p->fee->title}) on {$p->paid_on->format('d M Y')}. Balance ₹".number_format($bal, 2).". View: ".URL::signedRoute('receipt', $p);
    return Notifier::parent($p->student, "Payment receipt {$p->receipt_no}", $m, (array) $ch);
  }
}
