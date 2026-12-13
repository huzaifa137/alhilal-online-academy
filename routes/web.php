<?php

use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\Teacher\TeacherLessonController;
use App\Http\Controllers\Teacher\SettingsController;
use App\Http\Controllers\Teacher\ExamController;
use App\Http\Controllers\Teacher\QuizController;
use App\Http\Controllers\Teacher\ClassAssignmentController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\LevelController;
use App\Http\Controllers\Admin\SectionController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\StudentLessonController;
use App\Http\Controllers\Student\PaymentController;
use Illuminate\Support\Facades\Session;
use App\Http\Controllers\Student\CertificateController as StudentCertificateController;
use App\Http\Controllers\Student\ReportCardController as StudentReportCardController;
use App\Http\Controllers\Admin\CertificateController as AdminCertificateController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\EnrollmentController as AdminEnrollmentController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ClassController as AdminClassController;

// Language switcher (English / Arabic / Swahili)
Route::get('/language/{locale}', [\App\Http\Controllers\LanguageController::class, 'switch'])
    ->where('locale', '[a-z]{2}')
    ->name('language.switch');

Route::get('/all-sessions', function () {
    dd(Session::all());
});

Route::controller(TeacherController::class)->group(function () {
    Route::group(['middleware' => ['AdminAuth']], function () {
        Route::get('/teacher/dashboard', 'teacherDashboard')->name('teacher.dashboard');
    });
});

Route::controller(UserController::class)->group(function () {

    Route::group(['middleware' => ['AdminAuth']], function () {
        Route::get('/user-profile', 'userProfile')->name('user.profile');
        Route::post('/profile/update', 'updateProfile')->name('profile.update');
    });

    Route::group(['prefix' => '/users'], function () {

        Route::get('/user-logout', 'userLogout')->name('user-logout');
        Route::get('/student-logout', 'studentLogout')->name('student-logout');
        Route::get('/teacher-logout', 'teacherLogout')->name('teacher-logout');

        Route::post('auth-user-check', 'checkUser')->name('auth-user-check');
        Route::post('user-account-creation', 'userAccountCreation')->name('user-account-creation');
        Route::get('/forgot-password', 'forgotPassword')->name('forgot-password');
        Route::post('user-generate-forgot-password-link', 'generateForgotPasswordLink')->name('user-generate-forgot-password-link');
        Route::post('user-store-new-password', 'store_new_password')->name('user-store-new-password');

        Route::group(['middleware' => ['AdminAuth']], function () {
            Route::get('/dashboard', 'dashboard')->name('admin.dashboard');
            Route::get('/users-profile', 'userProfile')->name('users-profile');
            Route::get('/users-information', 'userInformation')->name('users.user-information');
            Route::get('user-account-information/{id}', 'userAccountInformation');
            Route::get('delete-user/{id}', 'deleteUser');
            Route::get('/home-page', 'homePage')->name('home.page');
            Route::get('/home-page', 'homePage')->name('home');
            Route::get('/edit-user-information', 'editUserInformation');
            Route::get('/edit-specific-user/{userid}', 'editSpecificUser');
            Route::get('/terms-and-conditions', 'user_terms_and_conditions')->name('users.terms-and-conditions');
        });

        Route::post('store-internal-user', 'storeInternalUser')->name('store-internal-user');
        Route::post('update-internal-user', 'storeUpdatedInternalUser')->name('update-internal-user');
        Route::post('save-role', 'saveUserRole')->name('save-role');
        Route::post('store-role-update', 'storeRoleUpdate')->name('store-role-update');
        Route::post('store-updated-information', 'storeUpdatedInformation')->name('store-updated-information');
    });

    Route::get('password/reset/{id}', 'createNewPassword')->name('password/reset');
    Route::get('reload-captcha', 'reload_captcha')->name('reload-captcha');
});

Route::controller(MasterDataController::class)->group(function () {

    Route::group(['prefix' => 'master-data'], function () {
        Route::get('master-code-to-data', 'masterCodeToData')->name('master-code-to-data');
        Route::get('/load-data', 'loadData')->name('load.data');
        Route::get('master-table', 'master_table')->name('master-table');
        Route::get('master-code', 'master_code')->name('master-code');
        Route::get('edit-record/{id}', 'editRecord');
        Route::get('add-record', 'addRecord')->name('add-record');
        Route::get('add-code', 'addMasterCode')->name('add-code');
        Route::get('edit-code/{id}', 'editMasterCode');
        Route::get('master-code-list/{id}', 'masterCodeList')->name('master-code-list');
        Route::get('master-code-list', 'masterCodeList');
    });

    Route::post('update-master-record', 'updateMasterrecord')->name('update-master-record');
    Route::post('update-master-code', 'updateMasterCode')->name('update-master-code');
    Route::post('send-master-code', 'sendMasterCode')->name('send-master-code');
    Route::post('add-new-record', 'addNewRecord')->name('add-new-record');
    Route::get('delete-record/{id}', 'deleteRecord');
    Route::get('delete-code/{id}', 'deleteCode');
});

Route::controller(StudentController::class)->group(function () {
    Route::group(['middleware' => ['AdminAuth']], function () {

        Route::get('/', 'homePage');

        Route::group(['prefix' => '/users'], function () {
            Route::get('/login', 'login')->name('users.login');
            Route::get('/login', 'login')->name('login');
            Route::get('/register', 'register')->name('users.register');
            Route::get('/terms-and-conditions', 'user_terms_and_conditions')->name('users.terms-and-conditions');
        });

        Route::group(['prefix' => '/student'], function () {
            Route::get('/dashboard', 'studentDashboard')->name('student.dashboard');
        });
    });
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/sections', [SectionController::class, 'index'])->name('sections.index');
    Route::get('/sections/create', [SectionController::class, 'create'])->name('sections.create');
    Route::post('/sections', [SectionController::class, 'store'])->name('sections.store');
    Route::get('/sections/{section}', [SectionController::class, 'show'])->name('sections.show');
    Route::get('/sections/{section}/edit', [SectionController::class, 'edit'])->name('sections.edit');
    Route::put('/sections/{section}', [SectionController::class, 'update'])->name('sections.update');
    Route::delete('/sections/{section}', [SectionController::class, 'destroy'])->name('sections.destroy');
});

Route::get('/admin/sections/{section}/levels', [LevelController::class, 'index'])->name('admin.levels.index');
Route::get('/admin/levels/create', [LevelController::class, 'create'])->name('admin.levels.create');
Route::post('/admin/levels', [LevelController::class, 'store'])->name('admin.levels.store');
Route::get('/admin/levels/{level}/edit', [LevelController::class, 'edit'])->name('admin.levels.edit');
Route::put('/admin/levels/{level}', [LevelController::class, 'update'])->name('admin.levels.update');


// ─── Teacher Routes (single merged group) ────────────────────────────────────
Route::middleware(['AdminAuth'])->prefix('teacher')->name('teacher.')->group(function () {

    Route::get('/dashboard', [TeacherController::class, 'teacherDashboard'])->name('dashboard');

    // Lessons
    Route::prefix('lessons')->name('lessons.')->controller(TeacherLessonController::class)->group(function () {

        Route::get('/', 'index')->name('index');
        Route::get('/lists', 'lessonList')->name('lists');
        Route::get('/create', 'createLesson')->name('create');
        Route::post('/store', 'store')->name('store');

        // ↓ ALL specific routes BEFORE the /{lesson} wildcard
        Route::get('/classes/list', 'getAvailableClasses')->name('classes.list');
        Route::get('/classes/{classId}/subjects', 'getAvailableClassSubjects')->name('classes.subjects');
        Route::get('/classes/{classId}/subjects/{subjectId}/topics', 'getSubjectTopics')->name('subject.topics');

        Route::prefix('progress')->name('progress.')
            ->controller(\App\Http\Controllers\Teacher\StudentProgressController::class)
            ->group(function () {
                Route::post('/mark-completed', 'markCompleted')->name('mark-completed');
                Route::post('/update', 'updateProgress')->name('update');
                Route::get('/{lessonId}/{studentId}', 'getProgress')->name('get');
                Route::get('/lesson/{lessonId}', 'getLessonProgress')->name('lesson');
            });

        // ↓ Wildcard routes LAST
        Route::get('/{lesson}', 'showLesson')->name('show');
        Route::get('/{lesson}/edit', 'edit')->name('edit');
        Route::put('/{lesson}', 'update')->name('update');
        Route::patch('/{lesson}/publish', 'publish')->name('publish');
        Route::patch('/{lesson}/unpublish', 'unpublish')->name('unpublish');
        Route::delete('/{lesson}', 'destroy')->name('destroy');
    });

    // Subject Materials (class + subject PDFs)
    Route::prefix('materials')->name('materials.')
        ->controller(\App\Http\Controllers\Teacher\TeacherMaterialController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/store', 'store')->name('store');
            Route::post('/{material}/toggle', 'toggle')->name('toggle');
            Route::delete('/{material}', 'destroy')->name('destroy');
        });

    // Enrollments
    Route::prefix('enrollments')->name('enrollments.')->group(function () {
        Route::get('/', [TeacherLessonController::class, 'enrollmentManagement'])->name('index');
        Route::post('/enroll', [TeacherLessonController::class, 'enrollStudent'])->name('enroll');
        Route::put('/{enrollmentId}', [TeacherLessonController::class, 'updateEnrollment'])->name('update');
        Route::delete('/{enrollmentId}', [TeacherLessonController::class, 'removeEnrollment'])->name('remove');
        Route::get('/class/{classId}', [TeacherLessonController::class, 'getEnrolledStudents'])->name('class-students');
    });

    // Settings
    Route::prefix('settings')->name('settings.')->group(function () {

        Route::controller(SettingsController::class)->group(function () {
            Route::get('/', 'index')->name('index');

            Route::get('/sections', 'getSections')->name('sections');
            Route::post('/sections', 'storeSection')->name('sections.store');
            Route::put('/sections/{section}', 'updateSection')->name('sections.update');
            Route::delete('/sections/{section}', 'destroySection')->name('sections.destroy');

            Route::get('/levels', 'getLevels')->name('levels');
            Route::post('/levels', 'storeLevel')->name('levels.store');
            Route::put('/levels/{level}', 'updateLevel')->name('levels.update');
            Route::delete('/levels/{level}', 'destroyLevel')->name('levels.destroy');

            Route::get('/classes', 'getClasses')->name('classes');
            Route::post('/classes', 'storeClass')->name('classes.store');
            Route::put('/classes/{class}', 'updateClass')->name('classes.update');
            Route::delete('/classes/{class}', 'destroyClass')->name('classes.destroy');
            Route::get('/classes/{class}/bundle-suggestion', 'bundleSuggestion')->name('classes.bundle-suggestion');

            Route::get('/subjects', 'getSubjects')->name('subjects');
            Route::post('/subjects', 'storeSubject')->name('subjects.store');
            Route::put('/subjects/{subject}', 'updateSubject')->name('subjects.update');
            Route::delete('/subjects/{subject}', 'destroySubject')->name('subjects.destroy');

            Route::get('/topics', 'getTopics')->name('topics');
            Route::post('/topics', 'storeTopic')->name('topics.store');
            Route::put('/topics/{topic}', 'updateTopic')->name('topics.update');
            Route::delete('/topics/{topic}', 'destroyTopic')->name('topics.destroy');
        });

        Route::controller(ClassAssignmentController::class)->group(function () {
            Route::get('/teachers', 'getTeachers')->name('teachers');

            Route::get('/class-teachers', 'getClassTeacherAssignments')->name('class-teachers');
            Route::post('/class-teachers/{class}', 'assignClassTeacher')->name('class-teachers.assign');

            Route::get('/subject-assignments', 'getSubjectAssignments')->name('subject-assignments');
            Route::post('/subject-assignments', 'storeSubjectAssignment')->name('subject-assignments.store');
            Route::put('/subject-assignments/{classSubject}', 'updateSubjectAssignment')->name('subject-assignments.update');
            Route::delete('/subject-assignments/{classSubject}', 'destroySubjectAssignment')->name('subject-assignments.destroy');
        });
    });

    // Quizzes
    Route::prefix('quizzes')->name('quizzes.')->controller(QuizController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'createLesson')->name('create');
        Route::post('/store', 'store')->name('store');
        Route::get('/{examId}/add-questions', 'addQuestions')->name('add-questions');
        Route::post('/{examId}/save-questions', 'saveQuestions')->name('save-questions');
        Route::get('/{examId}/edit', 'edit')->name('edit');
        Route::put('/{examId}', 'update')->name('update');
        Route::delete('/{examId}', 'destroy')->name('destroy');
        Route::get('/{examId}/statistics', 'statistics')->name('statistics');
    });
});


// ─── Exam Routes ─────────────────────────────────────────────────────────────
Route::middleware(['AdminAuth'])->prefix('exams')->name('exams.')->controller(ExamController::class)->group(function () {
    Route::get('/create-lesson-quiz/{lessonId}', 'createLessonQuiz')->name('create-lesson-quiz');
    Route::post('/store', 'store')->name('store');
    Route::get('/{examId}/add-questions', 'addQuestions')->name('add-questions');
    Route::post('/{examId}/store-questions', 'storeQuestions')->name('store-questions');
    Route::get('/{examId}/take', 'takeQuiz')->name('take');
    Route::post('/{examId}/submit', 'submitQuiz')->name('submit');
    Route::get('/{examId}/results', 'showResults')->name('results');
    Route::get('/lesson/{lessonId}/quizzes', 'getLessonQuizzes')->name('lesson-quizzes');
    Route::get('/class/{classId}/quizzes', 'getClassQuizzes')->name('class-quizzes');
});


// ─── Student Routes ───────────────────────────────────────────────────────────
// Lesson files and study-material PDFs. They live on a private disk, so this is
// the only way to fetch them; access (role, enrolment, payment, language) is
// checked on every request. Add ?download=1 to force a download.
Route::middleware(['AdminAuth'])->prefix('content')->name('content.')
    ->controller(\App\Http\Controllers\ContentFileController::class)->group(function () {
        Route::get('lesson-resources/{resource}', 'lessonResource')->name('resource');
        Route::get('materials/{material}', 'material')->name('material');
    });

Route::middleware(['AdminAuth'])->prefix('student')->name('student.')->group(function () {

    Route::controller(StudentLessonController::class)->group(function () {
        Route::get('/classes/browse', 'browseClasses')->name('classes.browse');
        Route::post('/enroll', 'selfEnroll')->name('enroll');
        Route::get('/lessons/lists', 'studentLessonList')->name('lessons.lists');
        Route::get('/lessons/{lesson}', 'showLesson')->name('lessons.show');
        Route::post('/lessons/{lesson}/start', 'startLesson')->name('lessons.start');
        Route::post('/lessons/{lesson}/complete', 'completeLesson')->name('lessons.complete');
        Route::post('/lessons/{lesson}/progress', 'updateProgress')->name('lessons.progress');
        Route::post('/activate-class', 'activateClass')->name('activate-class');
    });

    Route::controller(PaymentController::class)->group(function () {
        Route::post('/pay-class', 'initiateClassPayment')->name('pay-class');
        Route::post('/pay-lesson', 'initiateLessonPayment')->name('pay-lesson');
        Route::post('/pay-material', 'initiateMaterialPayment')->name('pay-material');
        Route::post('/pay-bundle', 'initiateBundlePayment')->name('pay-bundle');
        Route::get('/payment/status', 'checkStatus')->name('payment.status');
    });

    Route::controller(StudentCertificateController::class)
        ->prefix('certificates')->name('certificates.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/class/{class}/check', 'checkEligibility')->name('check');
            Route::get('/class/{class}/preview', 'preview')->name('preview');
            Route::get('/class/{class}/download', 'download')->name('download');
        });

    Route::controller(StudentReportCardController::class)
        ->prefix('report-card')->name('report-card.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/class/{class}/summary', 'summary')->name('summary');
            Route::get('/class/{class}/preview', 'preview')->name('preview');
            Route::get('/class/{class}/download', 'download')->name('download');
        });
});


Route::prefix('admin')->name('admin.')->middleware(['AdminAuth'])->group(function () {
    Route::prefix('certificates')->name('certificates.')->controller(AdminCertificateController::class)
        ->group(function () {

            Route::get('/', 'index')->name('index');
            Route::get('/{certificate}', 'show')->name('show');
            Route::post('/{certificate}/revoke', 'revoke')->name('revoke');
            Route::post('/{certificate}/reissue', 'reissue')->name('reissue');
            Route::get('/{certificate}/download', 'download')->name('download');

        });
});

Route::get('/certificates/verify', [StudentCertificateController::class, 'verify'])
    ->name('certificates.verify');

Route::get('/privacy-policy', [LevelController::class, 'index'])->name('privacy-policy');

Route::post('/payment/webhook', [PaymentController::class, 'webhook'])->name('payment.webhook');

// ─── Admin Portal Routes ──────────────────────────────────────────────────────
Route::prefix('admin')->name('admin.')->middleware(['AdminAuth'])->group(function () {

    // Dashboard (direct)
    Route::get('/home', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard.home');

    // User Management — Students
    Route::get('/students',          [\App\Http\Controllers\Admin\UserManagementController::class, 'students'])->name('students');
    Route::get('/students/{id}',     [\App\Http\Controllers\Admin\UserManagementController::class, 'showStudent'])->name('students.show');
    Route::post('/students/{id}/toggle', [\App\Http\Controllers\Admin\UserManagementController::class, 'toggleStudentStatus'])->name('students.toggle');
    Route::delete('/students/{id}',  [\App\Http\Controllers\Admin\UserManagementController::class, 'destroyStudent'])->name('students.destroy');

    // User Management — Teachers
    Route::get('/teachers',          [\App\Http\Controllers\Admin\UserManagementController::class, 'teachers'])->name('teachers');
    Route::post('/teachers',         [\App\Http\Controllers\Admin\UserManagementController::class, 'storeTeacher'])->name('teachers.store');
    Route::get('/teachers/{id}',     [\App\Http\Controllers\Admin\UserManagementController::class, 'showTeacher'])->name('teachers.show');
    Route::put('/teachers/{id}',     [\App\Http\Controllers\Admin\UserManagementController::class, 'updateTeacher'])->name('teachers.update');
    Route::post('/teachers/{id}/toggle', [\App\Http\Controllers\Admin\UserManagementController::class, 'toggleTeacherStatus'])->name('teachers.toggle');
    Route::delete('/teachers/{id}',  [\App\Http\Controllers\Admin\UserManagementController::class, 'destroyTeacher'])->name('teachers.destroy');

    // Enrollments
    Route::get('/enrollments',               [\App\Http\Controllers\Admin\EnrollmentController::class, 'index'])->name('enrollments');
    Route::post('/enrollments',              [\App\Http\Controllers\Admin\EnrollmentController::class, 'store'])->name('enrollments.store');
    Route::post('/enrollments/{id}/approve', [\App\Http\Controllers\Admin\EnrollmentController::class, 'approve'])->name('enrollments.approve');
    Route::post('/enrollments/{id}/reject',  [\App\Http\Controllers\Admin\EnrollmentController::class, 'reject'])->name('enrollments.reject');
    Route::delete('/enrollments/{id}',       [\App\Http\Controllers\Admin\EnrollmentController::class, 'destroy'])->name('enrollments.destroy');

    // Payments
    Route::get('/payments',      [\App\Http\Controllers\Admin\PaymentController::class, 'index'])->name('payments');
    Route::get('/payments/{id}', [\App\Http\Controllers\Admin\PaymentController::class, 'show'])->name('payments.show');

    // Reports
    Route::get('/reports', [\App\Http\Controllers\Admin\ReportController::class, 'index'])->name('reports');

    // Classes
    Route::get('/classes', [\App\Http\Controllers\Admin\ClassController::class, 'index'])->name('classes.index');
});