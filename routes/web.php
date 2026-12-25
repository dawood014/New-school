<?php

use App\Http\Controllers\AcademicSessionController;
use App\Http\Controllers\AccountingController;
use App\Http\Controllers\AdmissionController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\BulkActionController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\AdvancedController;
use App\Http\Controllers\BiometricIngestController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\CommunicationController;
use App\Http\Controllers\DisciplineController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExaminationController;
use App\Http\Controllers\FeeController;
use App\Http\Controllers\HomeworkController;
use App\Http\Controllers\HrController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\ParentGuardianController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\QuestionBankReviewController;
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\SupportTicketController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SchoolClassController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\StaffAttendanceController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\TimetableController;
use App\Http\Controllers\TransportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AI\AiReportController;
use App\Http\Controllers\AI\AiSettingsController;
use App\Http\Controllers\AI\AnalyticsController;
use App\Http\Controllers\AI\AssistantController;
use App\Http\Controllers\AI\FeeIntelligenceController;
use App\Http\Controllers\AI\LearningAssistantController;
use App\Http\Controllers\AI\OnlineExamController;
use App\Http\Controllers\AI\StudentExamController;
use App\Http\Controllers\AI\TeacherAssistantController;
use App\Http\Controllers\AI\WhatsAppController;
use App\Http\Controllers\AI\WhatsAppWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/whatsapp/webhook', [WhatsAppWebhookController::class, 'verify'])->middleware('throttle:whatsapp-webhook');
Route::post('/whatsapp/webhook', [WhatsAppWebhookController::class, 'receive'])->middleware('throttle:whatsapp-webhook');

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::get('/admissions/apply', [AdmissionController::class, 'applyForm'])->name('admissions.apply');
Route::post('/admissions/apply', [AdmissionController::class, 'apply'])->name('admissions.apply.store');
Route::get('/admissions/track', [AdmissionController::class, 'track'])->name('admissions.track');
Route::post('/payments/jazzcash/return', [PaymentController::class, 'jazzcashReturn'])->name('payments.jazzcash.return');
Route::post('/payments/easypaisa/return', [PaymentController::class, 'easypaisaReturn'])->name('payments.easypaisa.return');
Route::get('/payments/easypaisa/return', [PaymentController::class, 'easypaisaReturn'])->name('payments.easypaisa.return.get');
Route::post('/biometric/ingest', [BiometricIngestController::class, 'store'])->name('biometric.ingest');

Route::middleware(['auth', 'subscription'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->middleware('permission:dashboard.view')->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/platform', [PlatformController::class, 'dashboard'])->name('platform.dashboard');
    Route::post('/platform/schools', [PlatformController::class, 'storeSchool'])->name('platform.schools.store');
    Route::post('/platform/plans', [PlatformController::class, 'storePlan'])->name('platform.plans.store');
    Route::post('/platform/subscriptions/{subscription}/renew', [PlatformController::class, 'renew'])->whereNumber('subscription')->name('platform.subscriptions.renew');

    Route::get('/support', [SupportTicketController::class, 'index'])->name('support.index');
    Route::post('/support', [SupportTicketController::class, 'store'])->name('support.store');
    Route::post('/support/{ticket}/reply', [SupportTicketController::class, 'reply'])->whereNumber('ticket')->name('support.reply');

    Route::middleware('permission:admissions.view')->group(function () {
        Route::get('/admissions', [AdmissionController::class, 'index'])->name('admissions.index');
        Route::get('/admissions/report', [AdmissionController::class, 'report'])->name('admissions.report');
        Route::get('/admissions/{admission}', [AdmissionController::class, 'show'])->whereNumber('admission')->name('admissions.show');
    });
    Route::middleware('permission:admissions.manage')->group(function () {
        Route::get('/admissions/create', [AdmissionController::class, 'create'])->name('admissions.create');
        Route::post('/admissions', [AdmissionController::class, 'store'])->name('admissions.store');
        Route::post('/admissions/{admission}/review', [AdmissionController::class, 'review'])->whereNumber('admission')->name('admissions.review');
        Route::post('/admissions/{admission}/documents', [AdmissionController::class, 'verifyDocument'])->whereNumber('admission')->name('admissions.documents.verify');
        Route::post('/admissions/{admission}/approve', [AdmissionController::class, 'approve'])->whereNumber('admission')->name('admissions.approve');
        Route::post('/admissions/{admission}/reject', [AdmissionController::class, 'reject'])->whereNumber('admission')->name('admissions.reject');
        Route::post('/admissions/{admission}/enroll', [AdmissionController::class, 'enroll'])->whereNumber('admission')->name('admissions.enroll');
    });

    Route::middleware('permission:transport.manage')->group(function () {
        Route::get('/transport', [TransportController::class, 'index'])->name('transport.index');
        Route::get('/transport/report', [TransportController::class, 'report'])->name('transport.report');
        Route::post('/transport/vehicles', [TransportController::class, 'storeVehicle'])->name('transport.vehicles.store');
        Route::post('/transport/staff', [TransportController::class, 'storeStaff'])->name('transport.staff.store');
        Route::post('/transport/routes', [TransportController::class, 'storeRoute'])->name('transport.routes.store');
        Route::post('/transport/stops', [TransportController::class, 'storeStop'])->name('transport.stops.store');
        Route::post('/transport/assign', [TransportController::class, 'assign'])->name('transport.assign');
        Route::post('/transport/fees', [TransportController::class, 'generateFees'])->name('transport.fees.generate');
        Route::post('/transport/fees/{fee}/paid', [TransportController::class, 'markFeePaid'])->whereNumber('fee')->name('transport.fees.paid');
        Route::post('/transport/maintenance', [TransportController::class, 'storeMaintenance'])->name('transport.maintenance.store');
        Route::post('/transport/fuel', [TransportController::class, 'storeFuel'])->name('transport.fuel.store');
        Route::post('/transport/documents', [TransportController::class, 'storeDocument'])->name('transport.documents.store');
        Route::post('/transport/attendance', [TransportController::class, 'storeAttendance'])->name('transport.attendance.store');
    });

    Route::middleware('permission:library.manage')->group(function () {
        Route::get('/library', [LibraryController::class, 'index'])->name('library.index');
        Route::get('/library/report', [LibraryController::class, 'report'])->name('library.report');
        Route::post('/library/categories', [LibraryController::class, 'storeCategory'])->name('library.categories.store');
        Route::put('/library/categories/{category}', [LibraryController::class, 'updateCategory'])->whereNumber('category')->name('library.categories.update');
        Route::delete('/library/categories/{category}', [LibraryController::class, 'destroyCategory'])->whereNumber('category')->name('library.categories.destroy');
        Route::post('/library/authors', [LibraryController::class, 'storeAuthor'])->name('library.authors.store');
        Route::post('/library/publishers', [LibraryController::class, 'storePublisher'])->name('library.publishers.store');
        Route::post('/library/books', [LibraryController::class, 'storeBook'])->name('library.books.store');
        Route::post('/library/issue', [LibraryController::class, 'issue'])->name('library.issue');
        Route::post('/library/loans/{loan}/return', [LibraryController::class, 'returnLoan'])->whereNumber('loan')->name('library.return');
        Route::post('/library/reserve', [LibraryController::class, 'reserve'])->name('library.reserve');
        Route::post('/library/incidents', [LibraryController::class, 'incident'])->name('library.incidents.store');
    });

    Route::middleware('permission:inventory.manage')->group(function () {
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('/inventory/report', [InventoryController::class, 'report'])->name('inventory.report');
        Route::post('/inventory/categories', [InventoryController::class, 'storeCategory'])->name('inventory.categories.store');
        Route::put('/inventory/categories/{category}', [InventoryController::class, 'updateCategory'])->whereNumber('category')->name('inventory.categories.update');
        Route::delete('/inventory/categories/{category}', [InventoryController::class, 'destroyCategory'])->whereNumber('category')->name('inventory.categories.destroy');
        Route::post('/inventory/locations', [InventoryController::class, 'storeLocation'])->name('inventory.locations.store');
        Route::post('/inventory/suppliers', [InventoryController::class, 'storeSupplier'])->name('inventory.suppliers.store');
        Route::post('/inventory/items', [InventoryController::class, 'storeItem'])->name('inventory.items.store');
        Route::post('/inventory/move', [InventoryController::class, 'move'])->name('inventory.move');
        Route::post('/inventory/orders', [InventoryController::class, 'storeOrder'])->name('inventory.orders.store');
        Route::post('/inventory/orders/{order}/receive', [InventoryController::class, 'receiveOrder'])->whereNumber('order')->name('inventory.orders.receive');
        Route::post('/inventory/assets', [InventoryController::class, 'storeAsset'])->name('inventory.assets.store');
        Route::post('/inventory/assets/maintain', [InventoryController::class, 'maintainAsset'])->name('inventory.assets.maintain');
        Route::post('/inventory/assets/{asset}/assign', [InventoryController::class, 'assignAsset'])->whereNumber('asset')->name('inventory.assets.assign');
        Route::post('/inventory/assets/{asset}/status', [InventoryController::class, 'markAsset'])->whereNumber('asset')->name('inventory.assets.status');
    });

    Route::middleware('permission:hr.manage')->group(function () {
        Route::get('/hr', [HrController::class, 'index'])->name('hr.index');
        Route::get('/hr/report', [HrController::class, 'report'])->name('hr.report');
        Route::post('/hr/departments', [HrController::class, 'storeDepartment'])->name('hr.departments.store');
        Route::post('/hr/designations', [HrController::class, 'storeDesignation'])->name('hr.designations.store');
        Route::post('/hr/employees', [HrController::class, 'storeEmployee'])->name('hr.employees.store');
        Route::post('/hr/salary', [HrController::class, 'storeSalary'])->name('hr.salary.store');
        Route::post('/hr/attendance', [HrController::class, 'storeAttendance'])->name('hr.attendance.store');
        Route::post('/hr/leaves', [HrController::class, 'storeLeave'])->name('hr.leaves.store');
        Route::post('/hr/leaves/{leave}/review', [HrController::class, 'reviewLeave'])->whereNumber('leave')->name('hr.leaves.review');
        Route::post('/hr/payroll/generate', [HrController::class, 'generatePayroll'])->name('hr.payroll.generate');
        Route::post('/hr/payroll/{payroll}/approve', [HrController::class, 'approvePayroll'])->whereNumber('payroll')->name('hr.payroll.approve');
        Route::post('/hr/payroll/{payroll}/pay', [HrController::class, 'payPayroll'])->whereNumber('payroll')->name('hr.payroll.pay');
        Route::get('/hr/payroll/{payroll}/slip', [HrController::class, 'slip'])->whereNumber('payroll')->name('hr.payroll.slip');
        Route::post('/hr/performance', [HrController::class, 'storePerformance'])->name('hr.performance.store');
        Route::post('/hr/documents', [HrController::class, 'storeDocument'])->name('hr.documents.store');
    });

    Route::middleware('permission:users.manage')->group(function () {
        Route::get('/settings/general', [SettingsController::class, 'general'])->name('settings.general');
        Route::put('/settings/general', [SettingsController::class, 'updateGeneral'])->name('settings.general.update');
        Route::get('/settings/system', [SettingsController::class, 'system'])->name('settings.system');
    });

    Route::middleware('permission:students.manage')->group(function () {
        Route::get('/students/create', [StudentController::class, 'create'])->name('students.create');
        Route::post('/students', [StudentController::class, 'store'])->name('students.store');
        Route::get('/students/{student}/edit', [StudentController::class, 'edit'])->name('students.edit');
        Route::put('/students/{student}', [StudentController::class, 'update'])->name('students.update');
        Route::delete('/students/{student}', [StudentController::class, 'destroy'])->name('students.destroy');
        Route::post('/students/{student}/archive', [StudentController::class, 'archive'])->name('students.archive');
        Route::post('/students/{student}/promote', [StudentController::class, 'promote'])->name('students.promote');
        Route::post('/students/{student}/transfer', [StudentController::class, 'transfer'])->name('students.transfer');
        Route::post('/students/{student}/withdraw', [StudentController::class, 'withdraw'])->name('students.withdraw');
        Route::post('/students/{student}/documents', [StudentController::class, 'storeDocument'])->name('students.documents.store');
    });
    Route::post('/students/{student}/reset-password', [StudentController::class, 'resetPassword'])->name('students.reset-password');
    Route::middleware('permission:students.view')->group(function () {
        Route::get('/students', [StudentController::class, 'index'])->name('students.index');
        Route::get('/students/{student}', [StudentController::class, 'show'])->name('students.show');
        Route::get('/students/{student}/print', [StudentController::class, 'print'])->name('students.print');
    });

    Route::middleware('permission:teachers.manage')->group(function () {
        Route::get('/teachers/create', [TeacherController::class, 'create'])->name('teachers.create');
        Route::post('/teachers', [TeacherController::class, 'store'])->name('teachers.store');
        Route::get('/teachers/{teacher}/edit', [TeacherController::class, 'edit'])->name('teachers.edit');
        Route::put('/teachers/{teacher}', [TeacherController::class, 'update'])->name('teachers.update');
        Route::delete('/teachers/{teacher}', [TeacherController::class, 'destroy'])->name('teachers.destroy');
        Route::post('/teachers/{teacher}/status', [TeacherController::class, 'toggleStatus'])->name('teachers.status');
    });
    Route::middleware('permission:teachers.view')->group(function () {
        Route::get('/teachers', [TeacherController::class, 'index'])->name('teachers.index');
        Route::get('/teachers/{teacher}', [TeacherController::class, 'show'])->name('teachers.show');
        Route::get('/teachers/{teacher}/print', [TeacherController::class, 'print'])->name('teachers.print');
    });

    Route::middleware('permission:parents.manage')->group(function () {
        Route::get('/parents/create', [ParentGuardianController::class, 'create'])->name('parents.create');
        Route::post('/parents', [ParentGuardianController::class, 'store'])->name('parents.store');
        Route::get('/parents/{parent}/edit', [ParentGuardianController::class, 'edit'])->name('parents.edit');
        Route::put('/parents/{parent}', [ParentGuardianController::class, 'update'])->name('parents.update');
        Route::delete('/parents/{parent}', [ParentGuardianController::class, 'destroy'])->name('parents.destroy');
        Route::post('/parents/{parent}/archive', [ParentGuardianController::class, 'archive'])->name('parents.archive');
    });
    Route::middleware('permission:parents.view')->group(function () {
        Route::get('/parents', [ParentGuardianController::class, 'index'])->name('parents.index');
        Route::get('/parents/{parent}', [ParentGuardianController::class, 'show'])->name('parents.show');
        Route::get('/parents/{parent}/print', [ParentGuardianController::class, 'print'])->name('parents.print');
    });

    Route::middleware('permission:classes.manage')->group(function () {
        Route::resource('classes', SchoolClassController::class)->parameters(['classes' => 'class']);
        Route::post('/classes/{class}/status', [SchoolClassController::class, 'toggleStatus'])->name('classes.status');
        Route::post('/classes/{class}/sections', [SchoolClassController::class, 'assignSection'])->name('classes.sections.assign');
        Route::post('/classes/{class}/subjects', [SchoolClassController::class, 'assignSubject'])->name('classes.subjects.assign');
        Route::get('/sections', [SectionController::class, 'index'])->name('sections.index');
        Route::post('/sections', [SectionController::class, 'store'])->name('sections.store');
        Route::put('/sections/{section}', [SectionController::class, 'update'])->name('sections.update');
        Route::delete('/sections/{section}', [SectionController::class, 'destroy'])->name('sections.destroy');
    });

    Route::middleware('permission:subjects.manage')->group(function () {
        Route::resource('subjects', SubjectController::class);
    });

    Route::middleware('permission:sessions.manage')->group(function () {
        Route::get('/sessions', [AcademicSessionController::class, 'index'])->name('sessions.index');
        Route::post('/sessions', [AcademicSessionController::class, 'store'])->name('sessions.store');
        Route::put('/sessions/{session}', [AcademicSessionController::class, 'update'])->name('sessions.update');
        Route::delete('/sessions/{session}', [AcademicSessionController::class, 'destroy'])->name('sessions.destroy');
    });

    Route::get('/attendance', [AttendanceController::class, 'index'])->middleware('permission:attendance.view')->name('attendance.index');
    Route::post('/attendance', [AttendanceController::class, 'store'])->middleware('permission:attendance.manage')->name('attendance.store');
    Route::get('/staff-attendance', [StaffAttendanceController::class, 'index'])->middleware('permission:attendance.manage')->name('staff-attendance.index');
    Route::post('/staff-attendance', [StaffAttendanceController::class, 'store'])->middleware('permission:attendance.manage')->name('staff-attendance.store');

    Route::middleware('permission:exams.view')->group(function () {
        Route::get('/exams', [ExaminationController::class, 'index'])->name('exams.index');
        Route::get('/exams/{exam}', [ExaminationController::class, 'show'])->name('exams.show');
        Route::get('/exams/{exam}/print', [ExaminationController::class, 'print'])->name('exams.print');
    });
    Route::middleware('permission:exams.manage')->group(function () {
        Route::get('/exams/{exam}/subjects/{examSubject}/marks', [ExaminationController::class, 'marks'])->name('exams.marks');
        Route::post('/exams', [ExaminationController::class, 'store'])->name('exams.store');
        Route::post('/exams/{exam}/subjects', [ExaminationController::class, 'storeSubject'])->name('exams.subjects.store');
        Route::post('/exams/{exam}/subjects/{examSubject}/marks', [ExaminationController::class, 'storeMarks'])->name('exams.marks.store');
        Route::post('/exams/{exam}/results', [ExaminationController::class, 'generateResults'])->name('exams.results.generate');
        Route::post('/exams/{exam}/publish', [ExaminationController::class, 'publishResults'])->name('exams.results.publish');
    });

    Route::middleware('permission:fees.view')->group(function () {
        Route::get('/fees', [FeeController::class, 'index'])->name('fees.index');
        Route::get('/fees/{invoice}', [FeeController::class, 'show'])->name('fees.show');
        Route::get('/fees/{invoice}/print', [FeeController::class, 'print'])->name('fees.print');
    });
    Route::middleware('permission:fees.manage')->group(function () {
        Route::post('/fees/types', [FeeController::class, 'storeType'])->name('fees.types.store');
        Route::post('/fees/structures', [FeeController::class, 'storeStructure'])->name('fees.structures.store');
        Route::post('/fees/generate', [FeeController::class, 'generate'])->name('fees.generate');
        Route::post('/fees/{invoice}/pay', [FeeController::class, 'pay'])->name('fees.pay');
    });
    Route::post('/fees/{invoice}/pay-online', [PaymentController::class, 'start'])->name('payments.start');
    Route::middleware('permission:payments.manage')->group(function () {
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::post('/payments/{transaction}/refund', [PaymentController::class, 'refund'])->whereNumber('transaction')->name('payments.refund');
    });

    Route::middleware('permission:communication.use')->group(function () {
        Route::get('/communication', [CommunicationController::class, 'index'])->name('communication.index');
        Route::post('/communication/threads', [CommunicationController::class, 'storeThread'])->name('communication.threads.store');
        Route::get('/communication/{thread}', [CommunicationController::class, 'show'])->whereNumber('thread')->name('communication.show');
        Route::post('/communication/{thread}/reply', [CommunicationController::class, 'reply'])->whereNumber('thread')->name('communication.reply');
        Route::post('/communication/meetings', [CommunicationController::class, 'storeMeeting'])->name('communication.meetings.store');
        Route::post('/communication/meetings/{meeting}/review', [CommunicationController::class, 'reviewMeeting'])->whereNumber('meeting')->name('communication.meetings.review');
    });

    Route::middleware('permission:discipline.view')->group(function () {
        Route::get('/discipline', [DisciplineController::class, 'index'])->name('discipline.index');
        Route::get('/discipline/report', [DisciplineController::class, 'report'])->name('discipline.report');
        Route::post('/discipline/categories', [DisciplineController::class, 'storeCategory'])->name('discipline.categories.store');
        Route::put('/discipline/categories/{category}', [DisciplineController::class, 'updateCategory'])->whereNumber('category')->name('discipline.categories.update');
        Route::delete('/discipline/categories/{category}', [DisciplineController::class, 'destroyCategory'])->whereNumber('category')->name('discipline.categories.destroy');
        Route::post('/discipline/incidents', [DisciplineController::class, 'storeIncident'])->name('discipline.incidents.store');
        Route::post('/discipline/rewards', [DisciplineController::class, 'storeReward'])->name('discipline.rewards.store');
    });

    Route::middleware('permission:events.view')->group(function () {
        Route::get('/events', [EventController::class, 'index'])->name('events.index');
        Route::post('/events', [EventController::class, 'store'])->name('events.store');
        Route::post('/events/{event}/register', [EventController::class, 'register'])->whereNumber('event')->name('events.register');
    });

    Route::middleware('permission:certificates.manage')->group(function () {
        Route::get('/certificates', [CertificateController::class, 'index'])->name('certificates.index');
        Route::post('/certificates/templates', [CertificateController::class, 'storeTemplate'])->name('certificates.templates.store');
        Route::post('/certificates/issue', [CertificateController::class, 'issue'])->name('certificates.issue');
        Route::get('/certificates/{certificate}/pdf', [CertificateController::class, 'pdf'])->whereNumber('certificate')->name('certificates.pdf');
        Route::get('/certificates/students/{student}/id-card', [CertificateController::class, 'studentId'])->name('certificates.student-id');
        Route::get('/certificates/teachers/{teacher}/id-card', [CertificateController::class, 'teacherId'])->name('certificates.teacher-id');
        Route::post('/certificates/documents', [CertificateController::class, 'storeDocument'])->name('certificates.documents.store');
        Route::get('/certificates/documents/{document}', [CertificateController::class, 'downloadDocument'])->whereNumber('document')->name('certificates.documents.download');
    });

    Route::get('/accounting/reports', [AccountingController::class, 'reports'])->middleware('permission:reports.view')->name('accounting.reports');
    Route::middleware('permission:accounting.manage')->group(function () {
        Route::get('/accounting', [AccountingController::class, 'index'])->name('accounting.index');
        Route::post('/accounting/accounts', [AccountingController::class, 'storeAccount'])->name('accounting.accounts.store');
        Route::post('/accounting/categories', [AccountingController::class, 'storeCategory'])->name('accounting.categories.store');
        Route::put('/accounting/categories/{category}', [AccountingController::class, 'updateCategory'])->whereNumber('category')->name('accounting.categories.update');
        Route::delete('/accounting/categories/{category}', [AccountingController::class, 'destroyCategory'])->whereNumber('category')->name('accounting.categories.destroy');
        Route::post('/accounting/years', [AccountingController::class, 'storeYear'])->name('accounting.years.store');
        Route::post('/accounting/journals', [AccountingController::class, 'storeJournal'])->name('accounting.journals.store');
        Route::post('/accounting/journals/{journal}/reverse', [AccountingController::class, 'reverse'])->whereNumber('journal')->name('accounting.journals.reverse');
    });

    Route::middleware('permission:advanced.manage')->group(function () {
        Route::get('/advanced', [AdvancedController::class, 'index'])->name('advanced.index');
        Route::post('/advanced/branches', [AdvancedController::class, 'storeBranch'])->name('advanced.branches.store');
        Route::post('/advanced/branches/assign', [AdvancedController::class, 'assignBranch'])->name('advanced.branches.assign');
        Route::post('/advanced/qr/issue', [AdvancedController::class, 'issueQr'])->name('advanced.qr.issue');
        Route::post('/advanced/qr/scan', [AdvancedController::class, 'scanQr'])->name('advanced.qr.scan');
        Route::post('/advanced/devices', [AdvancedController::class, 'storeDevice'])->name('advanced.devices.store');
        Route::post('/advanced/sms', [AdvancedController::class, 'sendSms'])->name('advanced.sms.send');
        Route::post('/advanced/backup', [AdvancedController::class, 'backup'])->name('advanced.backup');
        Route::get('/advanced/backup/{backup}', [AdvancedController::class, 'downloadBackup'])->whereNumber('backup')->name('advanced.backup.download');
    });

    Route::get('/timetable', [TimetableController::class, 'index'])->middleware('permission:timetable.view')->name('timetable.index');
    Route::post('/timetable', [TimetableController::class, 'store'])->middleware('permission:timetable.manage')->name('timetable.store');
    Route::put('/timetable/{slot}', [TimetableController::class, 'update'])->middleware('permission:timetable.manage')->name('timetable.update');
    Route::delete('/timetable/{slot}', [TimetableController::class, 'destroy'])->middleware('permission:timetable.manage')->name('timetable.destroy');

    Route::get('/homework', [HomeworkController::class, 'index'])->middleware('permission:homework.view')->name('homework.index');
    Route::post('/homework', [HomeworkController::class, 'store'])->middleware('permission:homework.manage')->name('homework.store');
    Route::get('/homework/{homework}', [HomeworkController::class, 'show'])->middleware('permission:homework.view')->name('homework.show');
    Route::delete('/homework/{homework}', [HomeworkController::class, 'destroy'])->middleware('permission:homework.manage')->name('homework.destroy');
    Route::post('/homework/{homework}/submit', [HomeworkController::class, 'submit'])->middleware('permission:homework.view')->name('homework.submit');
    Route::post('/homework/{homework}/submissions/{submission}/grade', [HomeworkController::class, 'grade'])->middleware('permission:homework.manage')->name('homework.grade');

    Route::get('/notices', [NoticeController::class, 'index'])->middleware('permission:notices.view')->name('notices.index');
    Route::post('/notices', [NoticeController::class, 'store'])->middleware('permission:notices.manage')->name('notices.store');
    Route::put('/notices/{notice}', [NoticeController::class, 'update'])->middleware('permission:notices.manage')->name('notices.update');
    Route::delete('/notices/{notice}', [NoticeController::class, 'destroy'])->middleware('permission:notices.manage')->name('notices.destroy');
    Route::post('/notices/{notice}/toggle', [NoticeController::class, 'toggle'])->middleware('permission:notices.manage')->name('notices.toggle');
    Route::post('/notices/{notice}/notify', [NoticeController::class, 'notify'])->middleware('permission:notices.manage')->name('notices.notify');

    Route::middleware('permission:reports.view')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/students', [ReportController::class, 'students'])->name('reports.students');
        Route::get('/reports/attendance', [ReportController::class, 'attendance'])->name('reports.attendance');
        Route::get('/reports/fees', [ReportController::class, 'fees'])->name('reports.fees');
        Route::get('/reports/exams', [ReportController::class, 'exams'])->name('reports.exams');
        Route::get('/reports/students/export', [ReportController::class, 'exportStudents'])->name('reports.students.export');
    });
    Route::middleware('permission:attendance.manage')->group(function () {
        Route::get('/reports/teacher-attendance', [ReportController::class, 'teacherAttendance'])->name('reports.teacher-attendance');
        Route::get('/reports/teacher-attendance/export', [ReportController::class, 'exportTeacherAttendance'])->name('reports.teacher-attendance.export');
        Route::get('/reports/teacher-attendance/pdf', [ReportController::class, 'teacherAttendancePdf'])->name('reports.teacher-attendance.pdf');
    });

    Route::middleware('permission:users.manage')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/{user}/status', [UserController::class, 'toggleStatus'])->name('users.status');
    });

    Route::post('/bulk/{module}', [BulkActionController::class, 'store'])->name('bulk.store');

    Route::middleware('permission:imports.history')->group(function () {
        Route::get('/imports/history', [ImportController::class, 'history'])->name('imports.history');
        Route::get('/imports/{batch}', [ImportController::class, 'show'])->whereNumber('batch')->name('imports.show');
        Route::get('/imports/{batch}/status', [ImportController::class, 'status'])->whereNumber('batch')->name('imports.status');
        Route::get('/imports/{batch}/errors', [ImportController::class, 'errors'])->whereNumber('batch')->name('imports.errors');
    });
    Route::middleware('permission:imports.manage')->group(function () {
        Route::get('/imports/{module}/create', [ImportController::class, 'create'])->name('imports.create');
        Route::get('/imports/{module}/template/{format}', [ImportController::class, 'template'])->name('imports.template');
        Route::post('/imports/{module}', [ImportController::class, 'store'])->name('imports.store');
        Route::get('/imports/{batch}/preview', [ImportController::class, 'preview'])->whereNumber('batch')->name('imports.preview');
        Route::post('/imports/{batch}/confirm', [ImportController::class, 'confirm'])->whereNumber('batch')->name('imports.confirm');
    });

    Route::get('/portal/profile', [PortalController::class, 'profile'])->name('portal.profile');
    Route::get('/portal/attendance', [PortalController::class, 'attendance'])->name('portal.attendance');
    Route::get('/portal/results', [PortalController::class, 'results'])->name('portal.results');
    Route::get('/portal/results/online/{onlineExamResult}/pdf', [PortalController::class, 'onlineResultPdf'])->name('portal.results.online-pdf');
    Route::get('/portal/fees', [PortalController::class, 'fees'])->name('portal.fees');
    Route::get('/portal/homework', [PortalController::class, 'homework'])->name('portal.homework');

    Route::middleware('permission:ai.assistant')->group(function () {
        Route::get('/ai/assistant', [AssistantController::class, 'index'])->name('ai.assistant');
        Route::get('/ai/assistant/widget', [AssistantController::class, 'widget'])->name('ai.assistant.widget');
        Route::post('/ai/assistant', [AssistantController::class, 'store'])->middleware('throttle:ai')->name('ai.assistant.store');
    });

    Route::get('/ai/analytics', [AnalyticsController::class, 'index'])->middleware('permission:ai.analytics')->name('ai.analytics');

    Route::middleware('permission:ai.reports')->group(function () {
        Route::get('/ai/reports', [AiReportController::class, 'index'])->name('ai.reports');
        Route::post('/ai/reports', [AiReportController::class, 'store'])->middleware('throttle:ai')->name('ai.reports.store');
        Route::get('/ai/reports/{report}', [AiReportController::class, 'show'])->name('ai.reports.show');
        Route::get('/ai/reports/{report}/pdf', [AiReportController::class, 'pdf'])->name('ai.reports.pdf');
        Route::delete('/ai/reports/{report}', [AiReportController::class, 'destroy'])->name('ai.reports.destroy');
    });

    Route::middleware('permission:ai.fees')->group(function () {
        Route::get('/ai/fees', [FeeIntelligenceController::class, 'index'])->name('ai.fees');
        Route::post('/ai/fees/{invoice}/remind', [FeeIntelligenceController::class, 'remind'])->name('ai.fees.remind');
        Route::post('/ai/fees/reminders/{reminder}/approve', [FeeIntelligenceController::class, 'approveReminder'])->name('ai.fees.reminders.approve');
    });

    Route::middleware('permission:ai.whatsapp')->group(function () {
        Route::get('/ai/whatsapp', [WhatsAppController::class, 'index'])->name('ai.whatsapp');
        Route::post('/ai/whatsapp/settings', [WhatsAppController::class, 'updateSettings'])->name('ai.whatsapp.settings');
        Route::post('/ai/whatsapp/messages/{message}/approve', [WhatsAppController::class, 'approve'])->name('ai.whatsapp.approve');
        Route::post('/ai/whatsapp/messages/{message}/retry', [WhatsAppController::class, 'retry'])->name('ai.whatsapp.retry');
        Route::post('/ai/whatsapp/ask', [WhatsAppController::class, 'ask'])->middleware('throttle:ai')->name('ai.whatsapp.ask');
        Route::post('/ai/whatsapp/attendance-summary', [WhatsAppController::class, 'queueAttendanceSummary'])->name('ai.whatsapp.attendance');
        Route::post('/ai/whatsapp/result-summaries', [WhatsAppController::class, 'queueResultSummaries'])->name('ai.whatsapp.results');
    });

    Route::middleware('permission:ai.teacher')->group(function () {
        Route::get('/ai/teacher', [TeacherAssistantController::class, 'index'])->name('ai.teacher');
        Route::post('/ai/teacher/lesson-plans', [TeacherAssistantController::class, 'lessonPlan'])->middleware('throttle:ai')->name('ai.teacher.lesson');
        Route::post('/ai/teacher/lesson-plans/{plan}/approve', [TeacherAssistantController::class, 'approvePlan'])->name('ai.teacher.lesson.approve');
        Route::post('/ai/teacher/questions', [TeacherAssistantController::class, 'generateQuestions'])->middleware('throttle:ai')->name('ai.teacher.questions');
        Route::post('/ai/teacher/questions/manual', [TeacherAssistantController::class, 'storeQuestion'])->name('ai.teacher.questions.manual');
        Route::put('/ai/teacher/questions/{question}', [TeacherAssistantController::class, 'updateQuestion'])->name('ai.teacher.questions.update');
        Route::post('/ai/teacher/questions/{question}/approve', [TeacherAssistantController::class, 'approveQuestion'])->name('ai.teacher.questions.approve');
        Route::post('/ai/teacher/questions/submit', [TeacherAssistantController::class, 'submitQuestions'])->name('ai.teacher.questions.submit');
        Route::delete('/ai/teacher/questions/{question}', [TeacherAssistantController::class, 'destroyQuestion'])->name('ai.teacher.questions.destroy');
    });

    Route::middleware('permission:online_exams.manage')->group(function () {
        Route::get('/question-bank/reviews', [QuestionBankReviewController::class, 'index'])->name('question-bank.reviews');
        Route::post('/question-bank', [QuestionBankReviewController::class, 'store'])->name('question-bank.store');
        Route::post('/question-bank/bulk', [QuestionBankReviewController::class, 'bulk'])->name('question-bank.bulk');
        Route::put('/question-bank/{question}', [QuestionBankReviewController::class, 'update'])->name('question-bank.update');
        Route::delete('/question-bank/{question}', [QuestionBankReviewController::class, 'destroy'])->name('question-bank.destroy');
        Route::post('/question-bank/{question}/approve', [QuestionBankReviewController::class, 'approve'])->name('question-bank.approve');
        Route::post('/question-bank/{question}/reject', [QuestionBankReviewController::class, 'reject'])->name('question-bank.reject');
    });

    Route::middleware('permission:online_exams.manage|online_exams.quiz')->group(function () {
        Route::get('/online-exams', [OnlineExamController::class, 'index'])->name('online-exams.index');
        Route::post('/online-exams', [OnlineExamController::class, 'store'])->name('online-exams.store');
        Route::get('/online-exams/csv-template', [OnlineExamController::class, 'csvTemplate'])->name('online-exams.csv-template');
        Route::get('/online-exams/activity', [OnlineExamController::class, 'activity'])->name('online-exams.activity');
        Route::get('/online-exams/{onlineExam}', [OnlineExamController::class, 'show'])->whereNumber('onlineExam')->name('online-exams.show');
        Route::put('/online-exams/{onlineExam}', [OnlineExamController::class, 'update'])->whereNumber('onlineExam')->name('online-exams.update');
        Route::delete('/online-exams/{onlineExam}', [OnlineExamController::class, 'destroy'])->whereNumber('onlineExam')->name('online-exams.destroy');
        Route::post('/online-exams/{onlineExam}/schedule', [OnlineExamController::class, 'schedule'])->name('online-exams.schedule');
        Route::post('/online-exams/{onlineExam}/announce', [OnlineExamController::class, 'announce'])->name('online-exams.announce');
        Route::post('/online-exams/{onlineExam}/pause', [OnlineExamController::class, 'pause'])->name('online-exams.pause');
        Route::post('/online-exams/{onlineExam}/resume', [OnlineExamController::class, 'resume'])->name('online-exams.resume');
        Route::post('/online-exams/{onlineExam}/stop', [OnlineExamController::class, 'stop'])->name('online-exams.stop');
        Route::post('/online-exams/{onlineExam}/cancel', [OnlineExamController::class, 'cancel'])->name('online-exams.cancel');
        Route::post('/online-exams/{onlineExam}/reschedule', [OnlineExamController::class, 'reschedule'])->name('online-exams.reschedule');
        Route::get('/online-exams/{onlineExam}/monitor', [OnlineExamController::class, 'monitor'])->name('online-exams.monitor');
        Route::get('/online-exams/{onlineExam}/monitor-feed', [OnlineExamController::class, 'monitorFeed'])->name('online-exams.monitor-feed');
        Route::post('/online-exams/{onlineExam}/attempts/{attempt}/restrict', [OnlineExamController::class, 'restrict'])->name('online-exams.restrict');
        Route::post('/online-exams/{onlineExam}/attempts/{attempt}/release', [OnlineExamController::class, 'releaseRestriction'])->name('online-exams.release');
        Route::post('/online-exams/{onlineExam}/attempts/{attempt}/extra-time', [OnlineExamController::class, 'grantTime'])->name('online-exams.extra-time');
        Route::post('/online-exams/{onlineExam}/approve-results', [OnlineExamController::class, 'approveResults'])->name('online-exams.results.approve');
        Route::get('/online-exams/{onlineExam}/results-export', [OnlineExamController::class, 'exportResults'])->name('online-exams.results.export');
        Route::get('/online-exams/{onlineExam}/reports', [OnlineExamController::class, 'reports'])->name('online-exams.reports');
        Route::post('/online-exams/{onlineExam}/questions', [OnlineExamController::class, 'storeQuestion'])->whereNumber('onlineExam')->name('online-exams.questions.store');
        Route::post('/online-exams/{onlineExam}/import', [OnlineExamController::class, 'importBank'])->whereNumber('onlineExam')->name('online-exams.import');
        Route::post('/online-exams/{onlineExam}/import-csv', [OnlineExamController::class, 'importCsv'])->whereNumber('onlineExam')->name('online-exams.import-csv');
        Route::post('/online-exams/{onlineExam}/generate', [OnlineExamController::class, 'generateQuestions'])->middleware('throttle:ai')->name('online-exams.generate');
        Route::post('/online-exams/{onlineExam}/publish', [OnlineExamController::class, 'publish'])->name('online-exams.publish');
        Route::get('/online-exams/{onlineExam}/attempts/{attempt}', [OnlineExamController::class, 'review'])->name('online-exams.review');
        Route::post('/online-exams/{onlineExam}/answers/{answer}/mark', [OnlineExamController::class, 'markAnswer'])->name('online-exams.answers.mark');
        Route::post('/online-exams/{onlineExam}/publish-results', [OnlineExamController::class, 'publishResults'])->name('online-exams.results.publish');
        Route::get('/online-exams/{onlineExam}/pdf', [OnlineExamController::class, 'pdf'])->name('online-exams.pdf');
    });

    Route::middleware('permission:online_exams.take')->group(function () {
        Route::get('/my-exams', [StudentExamController::class, 'index'])->name('my-exams.index');
        Route::get('/my-exams/results/{onlineExamResult}/pdf', [StudentExamController::class, 'resultPdf'])->name('my-exams.results.pdf');
        Route::get('/my-exams/{onlineExam}', [StudentExamController::class, 'show'])->name('my-exams.show');
        Route::post('/my-exams/{onlineExam}/start', [StudentExamController::class, 'start'])->name('my-exams.start');
        Route::get('/my-exams/{onlineExam}/take', [StudentExamController::class, 'take'])->name('my-exams.take');
        Route::post('/my-exams/{onlineExam}/answers', [StudentExamController::class, 'saveAnswer'])->middleware('throttle:60,1')->name('my-exams.answers.save');
        Route::post('/my-exams/{onlineExam}/heartbeat', [StudentExamController::class, 'heartbeat'])->middleware('throttle:60,1')->name('my-exams.heartbeat');
        Route::post('/my-exams/{onlineExam}/events', [StudentExamController::class, 'recordEvent'])->name('my-exams.events');
        Route::post('/my-exams/{onlineExam}/submit', [StudentExamController::class, 'submit'])->name('my-exams.submit');
    });

    Route::middleware('permission:ai.settings')->group(function () {
        Route::get('/ai/settings', [AiSettingsController::class, 'index'])->name('ai.settings');
        Route::put('/ai/settings', [AiSettingsController::class, 'update'])->name('ai.settings.update');
    });

    Route::get('/ai/learning', [LearningAssistantController::class, 'index'])->name('ai.learning');
    Route::post('/ai/learning', [LearningAssistantController::class, 'store'])->middleware('throttle:ai')->name('ai.learning.store');
});
