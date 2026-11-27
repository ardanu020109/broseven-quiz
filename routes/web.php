<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CredentialController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\PublicLandingController;
use App\Http\Controllers\Api\Superadmin\DashboardController;
use App\Http\Controllers\Api\Superadmin\FaqController;
use App\Http\Controllers\Api\Superadmin\StudentController;
use App\Http\Controllers\Api\Superadmin\TeacherController;
use App\Http\Controllers\Api\Superadmin\WebsiteSettingController;
use App\Http\Controllers\Api\Superadmin\WorkProcedureController;
use App\Http\Controllers\Api\Student\AssignmentController as StudentAssignmentController;
use App\Http\Controllers\Api\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Api\Student\ExamController as StudentExamController;
use App\Http\Controllers\Api\Student\ResultController as StudentResultController;
use App\Http\Controllers\Api\SystemController;
use App\Http\Controllers\Api\Teacher\AssignmentController;
use App\Http\Controllers\Api\Teacher\QuestionCategoryController;
use App\Http\Controllers\Api\Teacher\ResultController;
use App\Http\Controllers\Api\Teacher\QuestionController;
use App\Http\Controllers\Api\Teacher\QuestionPackageController;
use App\Http\Controllers\Api\Teacher\DashboardController as TeacherDashboardController;
use App\Http\Controllers\Api\Teacher\StudentController as TeacherStudentController;
use App\Http\Controllers\SpaController;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->group(function () {
    // SEMENTARA (hapus sebelum deployment)
    Route::get('/ping', [SystemController::class, 'ping']);

    // Publik
    Route::get('/public/landing', PublicLandingController::class)->middleware('throttle:60,1');

    Route::post('/auth/login', [AuthController::class, 'login']);

    Route::middleware(['auth', 'active'])->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        // ---------------- Semua role: akun sendiri & notifikasi ----------------
        Route::get('/notifications', [NotificationController::class, 'index']);

        Route::prefix('account')->group(function () {
            Route::put('/profile', [ProfileController::class, 'update']);
            Route::put('/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:10,1');
            Route::post('/photo', [ProfileController::class, 'updatePhoto'])->middleware('throttle:20,1');
            Route::delete('/photo', [ProfileController::class, 'destroyPhoto']);
        });

        // ---------------- Kredensial awal (sekali unduh) ----------------
        Route::middleware('role:superadmin,teacher')->group(function () {
            Route::get('/credentials/{token}/download', [CredentialController::class, 'download'])
                ->where('token', '[A-Za-z0-9]{40}')
                ->middleware('throttle:20,1');
            Route::delete('/credentials/{token}', [CredentialController::class, 'discard'])
                ->where('token', '[A-Za-z0-9]{40}');
        });

        // ---------------- Superadmin ----------------
        Route::prefix('superadmin')->middleware('role:superadmin')->group(function () {
            // SEMENTARA (hapus sebelum deployment)
            Route::get('/ping', [SystemController::class, 'rolePing']);

            Route::get('/dashboard', DashboardController::class);

            // Pengaturan website
            Route::get('/website-settings', [WebsiteSettingController::class, 'show']);
            Route::post('/website-settings', [WebsiteSettingController::class, 'update'])
                ->middleware('throttle:30,1');

            Route::get('/faqs', [FaqController::class, 'index']);
            Route::post('/faqs', [FaqController::class, 'store']);
            Route::put('/faqs/reorder', [FaqController::class, 'reorder']);
            Route::put('/faqs/{faq}', [FaqController::class, 'update'])->whereNumber('faq');
            Route::delete('/faqs/{faq}', [FaqController::class, 'destroy'])->whereNumber('faq');

            Route::get('/work-procedures', [WorkProcedureController::class, 'index']);
            Route::post('/work-procedures', [WorkProcedureController::class, 'store']);
            Route::put('/work-procedures/reorder', [WorkProcedureController::class, 'reorder']);
            Route::put('/work-procedures/{workProcedure}', [WorkProcedureController::class, 'update'])->whereNumber('workProcedure');
            Route::delete('/work-procedures/{workProcedure}', [WorkProcedureController::class, 'destroy'])->whereNumber('workProcedure');

            // Manajemen teacher
            Route::get('/teachers', [TeacherController::class, 'index']);
            Route::post('/teachers', [TeacherController::class, 'store']);
            Route::get('/teachers/options', [TeacherController::class, 'options']);
            Route::get('/teachers/export', [TeacherController::class, 'export'])->middleware('throttle:20,1');
            Route::get('/teachers/import/template', [TeacherController::class, 'importTemplate']);
            Route::post('/teachers/import/preview', [TeacherController::class, 'importPreview'])->middleware('throttle:20,1');
            Route::post('/teachers/import', [TeacherController::class, 'import'])->middleware('throttle:10,1');
            Route::get('/teachers/{id}', [TeacherController::class, 'show'])->whereNumber('id');
            Route::put('/teachers/{id}', [TeacherController::class, 'update'])->whereNumber('id');
            Route::patch('/teachers/{id}/status', [TeacherController::class, 'status'])->whereNumber('id');
            Route::post('/teachers/{id}/reset-password', [TeacherController::class, 'resetPassword'])
                ->whereNumber('id')->middleware('throttle:20,1');
            Route::delete('/teachers/{id}', [TeacherController::class, 'destroy'])->whereNumber('id');

            // Manajemen student
            Route::get('/students', [StudentController::class, 'index']);
            Route::post('/students', [StudentController::class, 'store']);
            Route::get('/students/export', [StudentController::class, 'export'])->middleware('throttle:20,1');
            Route::get('/students/import/template', [StudentController::class, 'importTemplate']);
            Route::post('/students/import/preview', [StudentController::class, 'importPreview'])->middleware('throttle:20,1');
            Route::post('/students/import', [StudentController::class, 'import'])->middleware('throttle:10,1');
            Route::post('/students/assign-teacher', [StudentController::class, 'assignTeacher']);
            Route::get('/students/{id}', [StudentController::class, 'show'])->whereNumber('id');
            Route::put('/students/{id}', [StudentController::class, 'update'])->whereNumber('id');
            Route::patch('/students/{id}/status', [StudentController::class, 'status'])->whereNumber('id');
            Route::post('/students/{id}/reset-password', [StudentController::class, 'resetPassword'])
                ->whereNumber('id')->middleware('throttle:20,1');
            Route::delete('/students/{id}', [StudentController::class, 'destroy'])->whereNumber('id');
        });

        // SEMENTARA: endpoint uji pembatasan role (hapus sebelum deployment)
        Route::prefix('teacher')->middleware('role:teacher')->group(function () {
            // SEMENTARA (hapus sebelum deployment)
            Route::get('/ping', [SystemController::class, 'rolePing']);

            Route::get('/dashboard', TeacherDashboardController::class);

            Route::get('/students', [TeacherStudentController::class, 'index']);
            Route::post('/students', [TeacherStudentController::class, 'store']);
            Route::get('/students/export', [TeacherStudentController::class, 'export'])->middleware('throttle:20,1');
            Route::get('/students/import/template', [TeacherStudentController::class, 'importTemplate']);
            Route::post('/students/import/preview', [TeacherStudentController::class, 'importPreview'])->middleware('throttle:20,1');
            Route::post('/students/import', [TeacherStudentController::class, 'import'])->middleware('throttle:10,1');
            Route::get('/students/{id}', [TeacherStudentController::class, 'show'])->whereNumber('id');
            Route::put('/students/{id}', [TeacherStudentController::class, 'update'])->whereNumber('id');
            Route::patch('/students/{id}/status', [TeacherStudentController::class, 'status'])->whereNumber('id');
            Route::post('/students/{id}/reset-password', [TeacherStudentController::class, 'resetPassword'])
                ->whereNumber('id')->middleware('throttle:20,1');

            // Kategori, paket soal, dan soal
            Route::get('/question-categories', [QuestionCategoryController::class, 'index']);
            Route::post('/question-categories', [QuestionCategoryController::class, 'store']);
            Route::delete('/question-categories/{category}', [QuestionCategoryController::class, 'destroy'])->whereNumber('category');

            Route::get('/question-packages', [QuestionPackageController::class, 'index']);
            Route::post('/question-packages', [QuestionPackageController::class, 'store']);
            Route::get('/question-packages/{package}', [QuestionPackageController::class, 'show'])->whereNumber('package');
            Route::put('/question-packages/{package}', [QuestionPackageController::class, 'update'])->whereNumber('package');
            Route::patch('/question-packages/{package}/status', [QuestionPackageController::class, 'status'])->whereNumber('package');
            Route::delete('/question-packages/{package}', [QuestionPackageController::class, 'destroy'])->whereNumber('package');

            Route::get('/question-packages/{package}/questions', [QuestionController::class, 'index'])->whereNumber('package');
            Route::post('/question-packages/{package}/questions', [QuestionController::class, 'store'])
                ->whereNumber('package')->middleware('throttle:60,1');
            Route::put('/question-packages/{package}/questions/reorder', [QuestionController::class, 'reorder'])->whereNumber('package');
            Route::post('/question-packages/{package}/questions/{question}', [QuestionController::class, 'update'])
                ->whereNumber(['package', 'question'])->middleware('throttle:60,1');
            Route::delete('/question-packages/{package}/questions/{question}', [QuestionController::class, 'destroy'])
                ->whereNumber(['package', 'question']);

            // Assignment
            Route::get('/assignment-options/packages', [AssignmentController::class, 'packageOptions']);
            Route::get('/assignment-options/students', [AssignmentController::class, 'studentOptions']);

            Route::get('/assignments', [AssignmentController::class, 'index']);
            Route::post('/assignments', [AssignmentController::class, 'store'])->middleware('throttle:30,1');
            Route::get('/assignments/{id}', [AssignmentController::class, 'show'])->whereNumber('id');
            Route::put('/assignments/{id}', [AssignmentController::class, 'update'])->whereNumber('id');
            Route::delete('/assignments/{id}', [AssignmentController::class, 'destroy'])->whereNumber('id');

            Route::get('/assignments/{id}/students', [AssignmentController::class, 'students'])->whereNumber('id');
            Route::post('/assignments/{id}/students', [AssignmentController::class, 'addStudents'])
                ->whereNumber('id')->middleware('throttle:30,1');
            Route::delete('/assignments/{id}/students/{row}', [AssignmentController::class, 'cancelStudent'])
                ->whereNumber(['id', 'row']);

            // Pemeriksaan dan ranking
            Route::get('/results/packages', [ResultController::class, 'packages']);
            Route::get('/results/packages/{package}', [ResultController::class, 'package'])->whereNumber('package');
            Route::get('/results/packages/{package}/rows', [ResultController::class, 'rows'])->whereNumber('package');
            Route::get('/results/packages/{package}/export', [ResultController::class, 'export'])
                ->whereNumber('package')->middleware('throttle:20,1');
            Route::get('/results/attempts/{attempt}', [ResultController::class, 'attempt'])->whereNumber('attempt');
            Route::put('/results/attempts/{attempt}/answers/{question}/review', [ResultController::class, 'review'])
                ->whereNumber(['attempt', 'question'])->middleware('throttle:120,1');
            Route::delete('/results/attempts/{attempt}/answers/{question}/review', [ResultController::class, 'resetReview'])
                ->whereNumber(['attempt', 'question'])->middleware('throttle:120,1');
        });

        Route::prefix('student')->middleware('role:student')->group(function () {
            // SEMENTARA (hapus sebelum deployment)
            Route::get('/ping', [SystemController::class, 'rolePing']);

            Route::get('/dashboard', StudentDashboardController::class);

            Route::get('/assignments', [StudentAssignmentController::class, 'index']);
            Route::post('/assignments/{id}/start', [StudentAssignmentController::class, 'start'])
                ->whereNumber('id')->middleware('throttle:20,1');

            Route::get('/exams/{id}', [StudentExamController::class, 'show'])->whereNumber('id');
            Route::put('/exams/{id}/answers', [StudentExamController::class, 'saveAnswers'])
                ->whereNumber('id')->middleware('throttle:240,1');
            Route::post('/exams/{id}/submit', [StudentExamController::class, 'submit'])
                ->whereNumber('id')->middleware('throttle:20,1');

            Route::get('/results', [StudentResultController::class, 'index']);
            Route::get('/results/{attempt}', [StudentResultController::class, 'show'])->whereNumber('attempt');
        });
    });
});

// Semua URL non-API diarahkan ke SPA (Vue Router).
Route::get('/{any?}', SpaController::class)->where('any', '^(?!api(/|$)).*$');
