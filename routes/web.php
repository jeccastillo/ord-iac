<?php
use App\Http\Controllers\AuthController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
Route::get('/', [\App\Http\Controllers\PublicController::class, 'home'])->name('home');
Route::get('/archive', [\App\Http\Controllers\PublicController::class, 'archive'])->name('archive');
Route::get('/book-of-abstracts', [\App\Http\Controllers\PublicController::class, 'bookOfAbstracts'])->name('book-of-abstracts');
Route::get('/articles/{id}/pdf', [\App\Http\Controllers\PublicController::class, 'pdf'])->name('article.pdf');
Route::get('/articles/{id}', [\App\Http\Controllers\PublicController::class, 'articleShow'])->name('article.show');
Route::get('/pages/{slug}', [\App\Http\Controllers\PublicController::class, 'page'])->name('cms.page');
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class,'loginPage'])->name('login');
    Route::post('/login', [AuthController::class,'login']);
    Route::get('/register', [AuthController::class,'registerPage'])->name('register');
    Route::post('/register', [AuthController::class,'register']);
});
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class,'logout'])->name('logout');
    Route::get('/email/verify', fn () => Inertia::render('Auth/VerifyEmail', ['status'=>session('status')]))->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) { $request->fulfill(); return redirect('/dashboard'); })->middleware(['signed','throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', function (Request $request) { $request->user()->sendEmailVerificationNotification(); \App\Models\ActivityLog::create(['user_id'=>$request->user()->id,'action'=>'verification_notification_requested']); return back()->with('status','verification-link-sent'); })->middleware('throttle:6,1')->name('verification.send');
    Route::post('/role/switch', [AuthController::class,'switchRole'])->name('role.switch');
});


Route::middleware(['auth','verified'])->group(function () {
    Route::get('/reviewer', [\App\Http\Controllers\ReviewerController::class,'dashboard'])->name('reviewer.dashboard');
    Route::get('/reviewer/assignments/{assignment}', [\App\Http\Controllers\ReviewerController::class,'show'])->name('reviewer.review.show');
    Route::post('/reviewer/assignments/{assignment}', [\App\Http\Controllers\ReviewerController::class,'submit'])->name('reviewer.review.submit');
    Route::get('/files/{file}', [\App\Http\Controllers\FileController::class,'show'])->name('files.show');
});

Route::middleware(['auth','verified'])->group(function () {
    Route::get('/author', [\App\Http\Controllers\AuthorController::class,'dashboard'])->name('author.dashboard');
    Route::get('/author/manuscripts/create', [\App\Http\Controllers\AuthorController::class,'create'])->name('author.manuscripts.create');
    Route::post('/author/manuscripts/drafts', [\App\Http\Controllers\AuthorController::class,'saveDraft'])->name('author.manuscripts.drafts.store');
    Route::post('/author/manuscripts/{manuscript}/draft', [\App\Http\Controllers\AuthorController::class,'saveDraft'])->name('author.manuscripts.drafts.update');
    Route::post('/author/manuscripts', [\App\Http\Controllers\AuthorController::class,'store'])->name('author.manuscripts.store');
    Route::get('/author/manuscripts/{manuscript}', [\App\Http\Controllers\AuthorController::class,'show'])->name('author.manuscripts.show');
    Route::post('/author/manuscripts/{manuscript}/revise', [\App\Http\Controllers\AuthorController::class,'revise'])->name('author.manuscripts.revise');
});

Route::middleware(['auth','verified'])->group(function () {
    Route::get('/eic', [\App\Http\Controllers\EicController::class,'queue'])->name('eic.queue');
    Route::get('/eic/manuscripts/{manuscript}', [\App\Http\Controllers\EicController::class,'show'])->name('eic.manuscripts.show');
    Route::post('/eic/manuscripts/{manuscript}/desk-decision', [\App\Http\Controllers\EicController::class,'deskDecision'])->name('eic.manuscripts.deskDecision');
    Route::post('/eic/manuscripts/{manuscript}/assign-reviewer', [\App\Http\Controllers\EicController::class,'assignReviewer'])->name('eic.manuscripts.assignReviewer');
    Route::post('/eic/manuscripts/{manuscript}/decide', [\App\Http\Controllers\EicController::class,'decide'])->name('eic.manuscripts.decide');
    Route::post('/eic/manuscripts/{manuscript}/comments', [\App\Http\Controllers\EicController::class,'comments'])->name('eic.manuscripts.comments');
    $c = \App\Http\Controllers\CopyeditingController::class;
    Route::get('/eic/copyediting', [$c,'queue'])->name('eic.copyediting.queue');
    Route::get('/eic/copyediting/{manuscript}', [$c,'show'])->name('eic.copyediting.show');
    Route::post('/eic/copyediting/{manuscript}/assign', [$c,'assign'])->name('eic.copyediting.assign');
    Route::post('/eic/copyediting/{manuscript}/checklist', [$c,'checklistUpdate'])->name('eic.copyediting.checklist');
    Route::post('/eic/copyediting/{manuscript}/publish', [$c,'publish'])->name('eic.copyediting.publish');
    Route::post('/eic/volumes', [$c,'storeVolume'])->name('eic.volumes.store');
    Route::post('/eic/issues', [$c,'storeIssue'])->name('eic.issues.store');
    Route::get('/copyeditor', [$c,'editorQueue'])->name('copyeditor.queue');
    Route::get('/copyeditor/manuscripts/{manuscript}', [$c,'editorShow'])->name('copyeditor.show');
    Route::post('/copyeditor/manuscripts/{manuscript}/upload', [$c,'upload'])->name('copyeditor.upload');
    Route::post('/copyeditor/manuscripts/{manuscript}/language-done', [$c,'languageDone'])->name('copyeditor.languageDone');
    Route::get('/admin/users', [\App\Http\Controllers\AdminController::class,'users'])->name('admin.users');
    Route::get('/admin/activity', [\App\Http\Controllers\AdminController::class,'activity'])->name('admin.activity');
    $cms = \App\Http\Controllers\CmsAdminController::class;
    Route::get('/admin/content', [$cms,'content'])->name('admin.content');
    Route::get('/admin/pages/{page?}', [$cms,'pageEdit'])->name('admin.pages.edit');
    Route::post('/admin/pages', [$cms,'pageStore'])->name('admin.pages.store');
    Route::put('/admin/pages/{page}', [$cms,'pageUpdate'])->name('admin.pages.update');
    Route::delete('/admin/pages/{page}', [$cms,'pageDestroy'])->name('admin.pages.destroy');
    Route::get('/admin/news/{news?}', [$cms,'newsEdit'])->name('admin.news.edit');
    Route::post('/admin/news', [$cms,'newsStore'])->name('admin.news.store');
    Route::put('/admin/news/{news}', [$cms,'newsUpdate'])->name('admin.news.update');
    Route::delete('/admin/news/{news}', [$cms,'newsDestroy'])->name('admin.news.destroy');
    Route::get('/admin/activities/{page?}', [$cms,'activityEdit'])->name('admin.activities.edit');
    Route::post('/admin/activities', [$cms,'activityStore'])->name('admin.activities.store');
    Route::put('/admin/activities/{page}', [$cms,'activityUpdate'])->name('admin.activities.update');
    Route::delete('/admin/activities/{page}', [$cms,'activityDestroy'])->name('admin.activities.destroy');
    Route::post('/admin/volumes', [$cms,'volumeStore'])->name('admin.volumes.store');
    Route::post('/admin/issues', [$cms,'issueStore'])->name('admin.issues.store');
    Route::put('/admin/issues/{issue}', [$cms,'issueUpdate'])->name('admin.issues.update');
    Route::get('/notifications', [\App\Http\Controllers\NotificationController::class,'index'])->name('notifications');
    Route::get('/dashboard', function () { return match (session('active_role')) { 'author'=>redirect()->route('author.dashboard'), 'eic'=>redirect()->route('eic.queue'), 'reviewer'=>redirect()->route('reviewer.dashboard'), 'language_editor'=>redirect()->route('copyeditor.queue'),'research_admin'=>redirect()->route('admin.users'), default=>abort(403) }; })->name('dashboard');
});

Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [\App\Http\Controllers\PasswordController::class,'requestForm'])->name('password.request');
    Route::post('/forgot-password', [\App\Http\Controllers\PasswordController::class,'email'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [\App\Http\Controllers\PasswordController::class,'resetForm'])->name('password.reset');
    Route::post('/reset-password', [\App\Http\Controllers\PasswordController::class,'reset'])->middleware('throttle:6,1')->name('password.update');
});

Route::middleware('guest')->group(function () {
    Route::get('/auth/{provider}/redirect', [\App\Http\Controllers\SsoController::class,'redirect'])->whereIn('provider',['google','microsoft'])->name('sso.redirect');
    Route::get('/auth/{provider}/callback', [\App\Http\Controllers\SsoController::class,'callback'])->whereIn('provider',['google','microsoft'])->name('sso.callback');
});




