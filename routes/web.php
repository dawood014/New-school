<?php

use App\Http\Controllers\AcademicSessionController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExaminationController;
use App\Http\Controllers\FeeController;
use App\Http\Controllers\HomeworkController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\ParentGuardianController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SchoolClassController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\StaffAttendanceController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\TimetableController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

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

    Route::middleware('permission:students.manage')->group(function () {
        Route::get('/students/create', [StudentController::class, 'create'])->name('students.create');
        Route::post('/students', [StudentController::class, 'store'])->name('students.store');
        Route::get('/students/{student}/edit', [StudentController::class, 'edit'])->name('students.edit');
        Route::put('/students/{student}', [StudentController::class, 'update'])->name('students.update');
        Route::delete('/students/{student}', [StudentController::class, 'destroy'])->name('students.destroy');
        Route::post('/students/{student}/promote', [StudentController::class, 'promote'])->name('students.promote');
        Route::post('/students/{student}/transfer', [StudentController::class, 'transfer'])->name('students.transfer');
        Route::post('/students/{student}/withdraw', [StudentController::class, 'withdraw'])->name('students.withdraw');
        Route::post('/students/{student}/documents', [StudentController::class, 'storeDocument'])->name('students.documents.store');
    });
    Route::middleware('permission:students.view')->group(function () {
        Route::get('/students', [StudentController::class, 'index'])->name('students.index');
        Route::get('/students/{student}', [StudentController::class, 'show'])->name('students.show');
    });

    Route::middleware('permission:teachers.manage')->group(function () {
        Route::get('/teachers/create', [TeacherController::class, 'create'])->name('teachers.create');
        Route::post('/teachers', [TeacherController::class, 'store'])->name('teachers.store');
        Route::get('/teachers/{teacher}/edit', [TeacherController::class, 'edit'])->name('teachers.edit');
        Route::put('/teachers/{teacher}', [TeacherController::class, 'update'])->name('teachers.update');
        Route::delete('/teachers/{teacher}', [TeacherController::class, 'destroy'])->name('teachers.destroy');
    });
    Route::middleware('permission:teachers.view')->group(function () {
        Route::get('/teachers', [TeacherController::class, 'index'])->name('teachers.index');
        Route::get('/teachers/{teacher}', [TeacherController::class, 'show'])->name('teachers.show');
    });

    Route::middleware('permission:parents.manage')->group(function () {
        Route::get('/parents/create', [ParentGuardianController::class, 'create'])->name('parents.create');
        Route::post('/parents', [ParentGuardianController::class, 'store'])->name('parents.store');
        Route::get('/parents/{parent}/edit', [ParentGuardianController::class, 'edit'])->name('parents.edit');
        Route::put('/parents/{parent}', [ParentGuardianController::class, 'update'])->name('parents.update');
        Route::delete('/parents/{parent}', [ParentGuardianController::class, 'destroy'])->name('parents.destroy');
    });
    Route::middleware('permission:parents.view')->group(function () {
        Route::get('/parents', [ParentGuardianController::class, 'index'])->name('parents.index');
        Route::get('/parents/{parent}', [ParentGuardianController::class, 'show'])->name('parents.show');
    });

    Route::middleware('permission:classes.manage')->group(function () {
        Route::resource('classes', SchoolClassController::class)->parameters(['classes' => 'class']);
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
        Route::get('/exams/{exam}/subjects/{examSubject}/marks', [ExaminationController::class, 'marks'])->name('exams.marks');
    });
    Route::middleware('permission:exams.manage')->group(function () {
        Route::post('/exams', [ExaminationController::class, 'store'])->name('exams.store');
        Route::post('/exams/{exam}/subjects', [ExaminationController::class, 'storeSubject'])->name('exams.subjects.store');
        Route::post('/exams/{exam}/subjects/{examSubject}/marks', [ExaminationController::class, 'storeMarks'])->name('exams.marks.store');
        Route::post('/exams/{exam}/results', [ExaminationController::class, 'generateResults'])->name('exams.results.generate');
        Route::post('/exams/{exam}/publish', [ExaminationController::class, 'publishResults'])->name('exams.results.publish');
    });

    Route::middleware('permission:fees.view')->group(function () {
        Route::get('/fees', [FeeController::class, 'index'])->name('fees.index');
        Route::get('/fees/{invoice}', [FeeController::class, 'show'])->name('fees.show');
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
    Route::post('/homework/{homework}/submit', [HomeworkController::class, 'submit'])->middleware('permission:homework.view')->name('homework.submit');
    Route::post('/homework/{homework}/submissions/{submission}/grade', [HomeworkController::class, 'grade'])->middleware('permission:homework.manage')->name('homework.grade');

    Route::get('/notices', [NoticeController::class, 'index'])->middleware('permission:notices.view')->name('notices.index');
    Route::post('/notices', [NoticeController::class, 'store'])->middleware('permission:notices.manage')->name('notices.store');
    Route::delete('/notices/{notice}', [NoticeController::class, 'destroy'])->middleware('permission:notices.manage')->name('notices.destroy');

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
    });

    Route::get('/portal/profile', [PortalController::class, 'profile'])->name('portal.profile');
    Route::get('/portal/attendance', [PortalController::class, 'attendance'])->name('portal.attendance');
    Route::get('/portal/results', [PortalController::class, 'results'])->name('portal.results');
    Route::get('/portal/fees', [PortalController::class, 'fees'])->name('portal.fees');
    Route::get('/portal/homework', [PortalController::class, 'homework'])->name('portal.homework');
});
