<?php

use App\Http\Controllers\AcademicSessionController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\BulkActionController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExaminationController;
use App\Http\Controllers\FeeController;
use App\Http\Controllers\HomeworkController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\ParentGuardianController;
use App\Http\Controllers\PortalController;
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

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->middleware('permission:dashboard.view')->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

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

    Route::get('/timetable', [TimetableController::class, 'index'])->middleware('permission:timetable.view')->name('timetable.index');
    Route::post('/timetable', [TimetableController::class, 'store'])->middleware('permission:timetable.manage')->name('timetable.store');
    Route::delete('/timetable/{slot}', [TimetableController::class, 'destroy'])->middleware('permission:timetable.manage')->name('timetable.destroy');

    Route::get('/homework', [HomeworkController::class, 'index'])->middleware('permission:homework.view')->name('homework.index');
    Route::post('/homework', [HomeworkController::class, 'store'])->middleware('permission:homework.manage')->name('homework.store');
    Route::get('/homework/{homework}', [HomeworkController::class, 'show'])->middleware('permission:homework.view')->name('homework.show');
    Route::delete('/homework/{homework}', [HomeworkController::class, 'destroy'])->middleware('permission:homework.manage')->name('homework.destroy');
    Route::post('/homework/{homework}/submit', [HomeworkController::class, 'submit'])->middleware('permission:homework.view')->name('homework.submit');
    Route::post('/homework/{homework}/submissions/{submission}/grade', [HomeworkController::class, 'grade'])->middleware('permission:homework.manage')->name('homework.grade');

    Route::get('/notices', [NoticeController::class, 'index'])->middleware('permission:notices.view')->name('notices.index');
    Route::post('/notices', [NoticeController::class, 'store'])->middleware('permission:notices.manage')->name('notices.store');
    Route::delete('/notices/{notice}', [NoticeController::class, 'destroy'])->middleware('permission:notices.manage')->name('notices.destroy');
    Route::post('/notices/{notice}/toggle', [NoticeController::class, 'toggle'])->middleware('permission:notices.manage')->name('notices.toggle');

    Route::middleware('permission:reports.view')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/students', [ReportController::class, 'students'])->name('reports.students');
        Route::get('/reports/attendance', [ReportController::class, 'attendance'])->name('reports.attendance');
        Route::get('/reports/fees', [ReportController::class, 'fees'])->name('reports.fees');
        Route::get('/reports/exams', [ReportController::class, 'exams'])->name('reports.exams');
        Route::get('/reports/students/export', [ReportController::class, 'exportStudents'])->name('reports.students.export');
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
        Route::delete('/ai/teacher/questions/{question}', [TeacherAssistantController::class, 'destroyQuestion'])->name('ai.teacher.questions.destroy');
    });

    Route::middleware('permission:online_exams.manage')->group(function () {
        Route::get('/online-exams', [OnlineExamController::class, 'index'])->name('online-exams.index');
        Route::post('/online-exams', [OnlineExamController::class, 'store'])->name('online-exams.store');
        Route::get('/online-exams/{onlineExam}', [OnlineExamController::class, 'show'])->name('online-exams.show');
        Route::post('/online-exams/{onlineExam}/questions', [OnlineExamController::class, 'storeQuestion'])->name('online-exams.questions.store');
        Route::post('/online-exams/{onlineExam}/import', [OnlineExamController::class, 'importBank'])->name('online-exams.import');
        Route::post('/online-exams/{onlineExam}/generate', [OnlineExamController::class, 'generateQuestions'])->middleware('throttle:ai')->name('online-exams.generate');
        Route::post('/online-exams/{onlineExam}/publish', [OnlineExamController::class, 'publish'])->name('online-exams.publish');
        Route::get('/online-exams/{onlineExam}/attempts/{attempt}', [OnlineExamController::class, 'review'])->name('online-exams.review');
        Route::post('/online-exams/{onlineExam}/answers/{answer}/mark', [OnlineExamController::class, 'markAnswer'])->name('online-exams.answers.mark');
        Route::post('/online-exams/{onlineExam}/publish-results', [OnlineExamController::class, 'publishResults'])->name('online-exams.results.publish');
        Route::get('/online-exams/{onlineExam}/pdf', [OnlineExamController::class, 'pdf'])->name('online-exams.pdf');
    });

    Route::middleware('permission:online_exams.take')->group(function () {
        Route::get('/my-exams', [StudentExamController::class, 'index'])->name('my-exams.index');
        Route::get('/my-exams/{onlineExam}', [StudentExamController::class, 'show'])->name('my-exams.show');
        Route::post('/my-exams/{onlineExam}/start', [StudentExamController::class, 'start'])->name('my-exams.start');
        Route::get('/my-exams/{onlineExam}/take', [StudentExamController::class, 'take'])->name('my-exams.take');
        Route::post('/my-exams/{onlineExam}/answers', [StudentExamController::class, 'saveAnswer'])->name('my-exams.answers.save');
        Route::post('/my-exams/{onlineExam}/submit', [StudentExamController::class, 'submit'])->name('my-exams.submit');
    });

    Route::middleware('permission:ai.settings')->group(function () {
        Route::get('/ai/settings', [AiSettingsController::class, 'index'])->name('ai.settings');
        Route::put('/ai/settings', [AiSettingsController::class, 'update'])->name('ai.settings.update');
    });

    Route::get('/ai/learning', [LearningAssistantController::class, 'index'])->name('ai.learning');
    Route::post('/ai/learning', [LearningAssistantController::class, 'store'])->middleware('throttle:ai')->name('ai.learning.store');
});
