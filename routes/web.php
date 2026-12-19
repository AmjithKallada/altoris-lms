<?php
use App\Http\Controllers\{AttendanceController, AuthController, CalendarController, ClassroomController, NoteController, ScoreController, StudentController, TeacherController, DashboardController, FeeController, SettingsController, KudoController, PortalController, SuperController, TermController, AnnouncementController, SearchController};
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\{AcademicController, TimetableController};
use App\Http\Controllers\PlatformInvoiceController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\WorkspaceAssistantController;
use App\Http\Controllers\SalesLeadController;
use App\Http\Controllers\WebsiteContentController;

Route::get('/', fn() => auth()->check() ? redirect('/dashboard') : view('landing', ['packages' => \App\Models\Package::where('active', true)->orderBy('id')->get()]))->name('public.home');
Route::get('/faq', [\App\Http\Controllers\PublicSiteController::class, 'faq'])->name('public.faq');
Route::get('/about', [WebsiteContentController::class, 'about']);
Route::get('/contact', [SalesLeadController::class, 'contact']);
Route::post('/contact', [SalesLeadController::class, 'submit'])->middleware('throttle:6,1');
Route::get('/features/{slug}', [\App\Http\Controllers\PublicSiteController::class, 'feature'])->where('slug', '[a-z0-9-]+')->name('public.feature');
Route::get('/sitemap.xml', [\App\Http\Controllers\PublicSiteController::class, 'sitemap'])->name('public.sitemap');
Route::get('/robots.txt', [\App\Http\Controllers\PublicSiteController::class, 'robots'])->name('public.robots');
Route::get('/r/{payment}', [FeeController::class, 'receipt'])->whereNumber('payment')->name('receipt')->middleware('signed');
Route::get('/r/{payment}/download', [FeeController::class, 'downloadReceipt'])->whereNumber('payment')->name('receipt.download')->middleware('signed');
Route::get('/pay/{fee}', [FeeController::class, 'payPage'])->whereNumber('fee')->name('pay')->middleware('signed');
Route::get('/p/{student}', [PortalController::class, 'show'])->whereNumber('student')->name('portal')->middleware('signed');
Route::middleware('guest')->group(function () {
  Route::view('/login', 'auth.login')->name('login');
  Route::view('/register', 'auth.register');
  Route::post('/login', [AuthController::class, 'login']);
  Route::post('/register', [AuthController::class, 'register']);
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth');

Route::middleware(['auth', 'role:admin', 'school.workspace'])->group(function () {
  Route::get('/licence', [SettingsController::class, 'licence']);
  Route::post('/settings/package-request', [SettingsController::class, 'requestUpgrade'])->middleware('throttle:10,1');
});

Route::middleware(['auth', 'company.access'])->prefix('company')->group(function () {
  Route::get('/', [CompanyController::class, 'dashboard']);
  Route::get('/leads', [SalesLeadController::class, 'index'])->middleware('company.access:leads.view');
  Route::post('/leads/{lead}/contacted', [SalesLeadController::class, 'contacted'])->middleware('company.access:leads.manage');
  Route::post('/leads/{lead}/convert', [SalesLeadController::class, 'convert'])
    ->middleware(['company.access:leads.manage', 'company.access:institutions.create']);
  Route::get('/school-search', [CompanyController::class, 'schoolSearch']);
  Route::get('/class-search', [CompanyController::class, 'classSearch'])->middleware('company.access:support.manage');
  Route::get('/institutions', [CompanyController::class, 'institutions'])->middleware('company.access:institutions.view');
  Route::get('/institutions/create', [CompanyController::class, 'createInstitution'])->middleware('company.access:institutions.create');
  Route::post('/institutions', [CompanyController::class, 'storeInstitution'])->middleware('company.access:institutions.create');
  Route::get('/payments', [CompanyController::class, 'payments'])->middleware('company.access:payments.view');
  Route::post('/payments', [CompanyController::class, 'recordPayment'])->middleware('company.access:payments.record');
  Route::post('/payments/{payment}/void', [CompanyController::class, 'voidPayment'])->middleware('company.access:payments.record');
  Route::get('/invoices', [PlatformInvoiceController::class, 'index'])->middleware('company.access:payments.view');
  Route::get('/invoices/calendar', [CalendarController::class, 'platform'])->middleware(['company.access:payments.view', 'role:superadmin']);
  Route::get('/invoices/calendar/events', [CalendarController::class, 'platformEvents'])->middleware(['company.access:payments.view', 'role:superadmin']);
  Route::get('/invoices/{invoice}', [PlatformInvoiceController::class, 'show'])->whereNumber('invoice')->middleware('company.access:payments.view');
  Route::post('/invoices/generate', [PlatformInvoiceController::class, 'generate'])->middleware('company.access:payments.record');
  Route::post('/invoices/{invoice}/allocate', [PlatformInvoiceController::class, 'allocate'])->whereNumber('invoice')->middleware('company.access:payments.record');
  Route::get('/support', [CompanyController::class, 'support'])->middleware('company.access:support.view');
  Route::post('/support', [CompanyController::class, 'createTicket'])->middleware('company.access:support.manage');
  Route::post('/support/{ticket}', [CompanyController::class, 'updateTicket'])->middleware('company.access:support.manage');
  Route::post('/support/{ticket}/reply', [CompanyController::class, 'replyTicket'])->middleware('company.access:support.manage');
  Route::post('/support/{ticket}/approve-upgrade', [CompanyController::class, 'approveUpgrade'])->middleware('role:superadmin');
  Route::middleware('role:superadmin')->group(function () {
    Route::get('/staff', [CompanyController::class, 'staff']);
    Route::get('/staff/{user}/edit', [CompanyController::class, 'editStaff']);
    Route::post('/staff', [CompanyController::class, 'createStaff']);
    Route::post('/staff/{user}', [CompanyController::class, 'updateStaff']);
  });
});

Route::middleware(['auth', 'school.active', 'school.workspace'])->group(function () {
  Route::get('/dashboard', DashboardController::class);
  Route::middleware('role:admin,teacher')->group(function () {
  Route::get('/classes/{classroom}/assistant', [WorkspaceAssistantController::class, 'show']);
  Route::post('/classes/{classroom}/assistant/draft', [WorkspaceAssistantController::class, 'draft'])->middleware('throttle:10,1');
  Route::get('/feedback', [FeedbackController::class, 'index']);
  Route::post('/feedback', [FeedbackController::class, 'store']);
  Route::get('/classes', [ClassroomController::class, 'index']);
  Route::get('/classes/{classroom}', [ClassroomController::class, 'show']);
  Route::get('/classes/{classroom}/calendar/events', [CalendarController::class, 'classEvents']);
  Route::post('/classes/{classroom}/capacity', [ClassroomController::class, 'updateCapacity'])->middleware('role:admin');

  Route::post('/classes/{classroom}/students', [StudentController::class, 'store']);
  Route::post('/classes/{classroom}/students/remove', [StudentController::class, 'remove']);

  Route::post('/classes/{classroom}/attendance', [AttendanceController::class, 'save']);
  Route::post('/classes/{classroom}/attendance/send', [AttendanceController::class, 'send']);

  Route::post('/classes/{classroom}/assessments', [ScoreController::class, 'create']);
  Route::post('/assessments/{assessment}/scores', [ScoreController::class, 'save']);
  Route::post('/assessments/{assessment}/send', [ScoreController::class, 'send']);

  Route::post('/classes/{classroom}/kudos', [KudoController::class, 'store']);
  Route::post('/classes/{classroom}/portal/send', [PortalController::class, 'send']);
  Route::post('/classes/{classroom}/notes', [NoteController::class, 'store']);
  Route::post('/classes/{classroom}/terms', [TermController::class, 'store']);
  Route::post('/terms/{term}/delete', [TermController::class, 'destroy']);
  Route::post('/notes/{note}/delete', [NoteController::class, 'destroy']);
  Route::post('/notes/{note}/send', [NoteController::class, 'send']);
  });

  Route::get('/search', [SearchController::class, 'index']);
  Route::middleware('role:admin,accountant,superadmin')->group(function () {
    Route::get('/announcements', [AnnouncementController::class, 'index']);
    Route::get('/announcements/poll', [AnnouncementController::class, 'poll']);
    Route::post('/announcements/read-all', [AnnouncementController::class, 'readAll']);
    Route::post('/announcements/{announcement}/read', [AnnouncementController::class, 'read']);
  });
  Route::middleware('role:admin,superadmin')->group(function () {
    Route::post('/announcements', [AnnouncementController::class, 'store']);
    Route::post('/announcements/{announcement}/delete', [AnnouncementController::class, 'destroy']);
  });
  Route::post('/super/stop', [SuperController::class, 'stop']);
  Route::middleware('role:superadmin')->group(function () {
    Route::get('/super', [SuperController::class, 'index']);
    Route::get('/super/upgrades', [SuperController::class, 'upgrades']);
    Route::get('/super/website', [WebsiteContentController::class, 'edit']);
    Route::post('/super/website', [WebsiteContentController::class, 'update']);
    Route::get('/super/schools', [SuperController::class, 'schools']);
    Route::post('/super/schools', [SuperController::class, 'store']);
    Route::post('/super/schools/{school}', [SuperController::class, 'update']);
    Route::post('/super/schools/{school}/enter', [SuperController::class, 'enter']);
    Route::get('/super/packages', [SuperController::class, 'packages']);
    Route::post('/super/packages', [SuperController::class, 'createPackage']);
    Route::post('/super/packages/{package}', [SuperController::class, 'updatePackage']);
    Route::post('/super/packages/{package}/delete', [SuperController::class, 'deletePackage']);
  });

  Route::middleware('role:admin,accountant')->group(function () {
    Route::get('/fees', [FeeController::class, 'index']);
    Route::get('/fees/calendar', [CalendarController::class, 'fees'])->middleware('role:admin');
    Route::get('/fees/calendar/events', [CalendarController::class, 'feeEvents'])->middleware('role:admin');
    Route::get('/fees/students', [FeeController::class, 'students']);
    Route::post('/fees', [FeeController::class, 'store']);
    Route::post('/fees/bill-students', [FeeController::class, 'billStudents']);
    Route::post('/fees/generate', [FeeController::class, 'generate']);
    Route::post('/fees/remind-all', [FeeController::class, 'remindAll']);
    Route::post('/fees/{fee}/pay', [FeeController::class, 'pay']);
    Route::post('/fees/{fee}/remind', [FeeController::class, 'remind']);
    Route::post('/receipts/{payment}/send', [FeeController::class, 'sendReceipt']);
  });

  Route::middleware('role:admin')->group(function () {
    Route::post('/school-calendar/closures', [CalendarController::class, 'storeClosure']);
    Route::get('/assistant', [WorkspaceAssistantController::class, 'show']);
    Route::post('/assistant/draft', [WorkspaceAssistantController::class, 'draft'])->middleware('throttle:10,1');
    Route::get('/courses', [AcademicController::class, 'courses']);
    Route::post('/courses', [AcademicController::class, 'saveCourse']);
    Route::post('/courses/{course}', [AcademicController::class, 'saveCourse']);
    Route::post('/classes/{classroom}/teacher', [AcademicController::class, 'classTeacher']);
    Route::post('/classes/{classroom}/assignments', [AcademicController::class, 'assign']);
    Route::post('/classes/{classroom}/assignments/{assignment}/remove', [AcademicController::class, 'unassign']);
    Route::post('/classes', [ClassroomController::class, 'store']);
    Route::get('/settings', [SettingsController::class, 'edit']);
    Route::post('/settings', [SettingsController::class, 'update']);
    Route::post('/settings/reset', [SettingsController::class, 'reset']);
    Route::get('/teachers', [TeacherController::class, 'index']);
    Route::get('/teachers/{user}/edit', [TeacherController::class, 'edit']);
    Route::post('/teachers', [TeacherController::class, 'store']);
  Route::post('/teachers/{user}', [TeacherController::class, 'update']);
    Route::delete('/teachers/{user}', [TeacherController::class, 'destroy']);
  });
  Route::middleware('role:admin,teacher')->group(function () {
    Route::get('/classes/{classroom}/timetable/edit', [TimetableController::class, 'edit']);
    Route::post('/classes/{classroom}/timetable', [TimetableController::class, 'save']);
    Route::post('/classes/{classroom}/timetable/send', [TimetableController::class, 'send']);
  });
});
