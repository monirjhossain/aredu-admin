<?php

use Illuminate\Support\Facades\Mail;
use Illuminate\Notifications\Notifiable;
use App\Http\Controllers\Admin\BulkSmsController;
use App\Http\Controllers\Admin\CampaignController;
use App\Http\Controllers\Admin\CommonController;
use App\Http\Controllers\Admin\Currency\CurrencyController;
use App\Http\Controllers\Admin\FinanceEntryController;
use App\Http\Controllers\Admin\InquiryController;
use App\Http\Controllers\Admin\TagController;
use App\Http\Controllers\Admin\CategoryController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MyProfileController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\ReportsController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\CSCAExamController;
use App\Http\Controllers\Admin\StudentApplicationController;
use App\Http\Controllers\Admin\ScholarshipFormOptionController;
use App\Http\Controllers\Admin\WebsiteVideoController;
use App\Http\Controllers\Admin\WebsiteHomeController;
use App\Http\Controllers\Admin\WebsiteAboutController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\StudentInvoiceController;
use App\Http\Controllers\Admin\Wallet\WalletController;
use App\Http\Controllers\Admin\Wallet\WalletTransactionController;
use App\Http\Controllers\Admin\Wallet\WalletTransferController;
// use App\Http\Controllers\post\PostController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TodoController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\Admin\BranchController;
use App\Http\Controllers\Admin\SuccessStoryController;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\MessageController;
use Symfony\Component\HttpFoundation\Response;

// Notification read and redirect
Route::get('notifications/{id}/read-redirect', [NotificationController::class, 'readAndRedirect'])->name('notifications.readRedirect');

// Notification AJAX read route
Route::post('notifications/{id}/ajax-read', [App\Http\Controllers\NotificationController::class, 'ajaxRead'])->name('notifications.ajaxRead');

// test Route

// end test route

Auth::routes([
    'login'    => true,
    'logout'   => true,
    'register' => false,  // staff accounts are created in User Management only
    'reset'    => true,   // for resetting passwords
    'confirm'  => false,  // for additional password confirmations
    'verify'   => false,  // for email verification
]);
Route::get('student-application-form', [StudentController::class, 'applicationForm']);
Route::post('student-application-form', [StudentController::class, 'applicationFormSubmit'])->name('student-application-form.store');
Route::get('student-application-show/{slug}', [StudentController::class, 'applicationShow'])->name('student-application.show');
Route::get('success-story-of-areducation/{slug}', [SuccessStoryController::class, 'show'])->name('successstory.show');
Route::get('application-form', [InquiryController::class, 'applicationForm']);
Route::post('application-form', [InquiryController::class, 'applicationFormSubmit'])->name('application-form.store');
Route::get('application-form/thank-you', [InquiryController::class, 'applicationThankYou'])->name('application-form.thank-you');
Route::get('application-form/subjects', [InquiryController::class, 'applicationSubjects'])->name('application-form.subjects');
Route::get('inquiry-form/{type}', [InquiryController::class, 'publicInquiryForm'])
    ->where('type', 'csca|chinese-basic-language-course|english-spoken-course')
    ->name('inquiry-forms.show');
Route::post('inquiry-form/{type}', [InquiryController::class, 'publicInquiryFormSubmit'])
    ->where('type', 'csca|chinese-basic-language-course|english-spoken-course')
    ->name('inquiry-forms.store');
Route::get('campaign/{token}', [\App\Http\Controllers\PublicCampaignController::class, 'show'])->name('campaigns.public.show');
Route::post('campaign/{token}', [\App\Http\Controllers\PublicCampaignController::class, 'store'])->name('campaigns.public.store');
Route::get('campaign/{token}/claimed/{code}', [\App\Http\Controllers\PublicCampaignController::class, 'claimed'])->name('campaigns.public.claimed');
Route::get('campaign/{token}/claimed/{code}/pdf', [\App\Http\Controllers\PublicCampaignController::class, 'pdf'])->name('campaigns.public.pdf');


Route::get('/', [DashboardController::class, 'logincheck']);
Route::middleware(['auth', 'user.active'])->group(function () {
    Route::get('/home', [DashboardController::class, 'logincheck']);
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::middleware('role.config:user_management_role_ids')->group(function () {
        Route::patch('user-management/{user_management}/status', [UserController::class, 'toggleStatus'])->name('user-management.status');
        Route::resource('user-management', UserController::class);
    });
    Route::resource('branches', BranchController::class);
    Route::resource('posts', PostController::class);
    Route::resource('pages', PostController::class);
    Route::resource('sliders', PostController::class);
    Route::resource('services', PostController::class);
    Route::resource('testimonials', PostController::class);
    Route::resource('events', PostController::class);
    Route::resource('success-story', PostController::class);
    Route::resource('universities', PostController::class);
    // Scholarship management: roles listed in config/access.php (scholarship_role_ids)
    Route::middleware('scholarship.access')->group(function () {
        Route::get('scholarship-options', [ScholarshipFormOptionController::class, 'index'])->name('scholarship-options.index');
        Route::post('scholarship-options', [ScholarshipFormOptionController::class, 'store'])->name('scholarship-options.store');
        Route::put('scholarship-options/{scholarship_option}', [ScholarshipFormOptionController::class, 'update'])->name('scholarship-options.update');
        Route::delete('scholarship-options/{scholarship_option}', [ScholarshipFormOptionController::class, 'destroy'])->name('scholarship-options.destroy');
        Route::post('scholarships/bulk-status', [PostController::class, 'bulkStatus'])->name('scholarships.bulk-status');
        Route::resource('scholarships', PostController::class);
    });
    Route::resource('videos', PostController::class);
    // Website content management: roles in config/access.php (content_manage_role_ids)
    Route::middleware('content.access')->group(function () {
        Route::get('video-gallery', [WebsiteVideoController::class, 'index'])->name('video-gallery.index');
        Route::get('video-gallery/create', [WebsiteVideoController::class, 'create'])->name('video-gallery.create');
        Route::post('video-gallery', [WebsiteVideoController::class, 'store'])->name('video-gallery.store');
        Route::get('video-gallery/{website_video}/edit', [WebsiteVideoController::class, 'edit'])->name('video-gallery.edit');
        Route::put('video-gallery/{website_video}', [WebsiteVideoController::class, 'update'])->name('video-gallery.update');
        Route::delete('video-gallery/{website_video}', [WebsiteVideoController::class, 'destroy'])->name('video-gallery.destroy');
        Route::get('home-content', [WebsiteHomeController::class, 'edit'])->name('home-content.edit');
        Route::put('home-content', [WebsiteHomeController::class, 'update'])->name('home-content.update');
        Route::get('about-content', [WebsiteAboutController::class, 'edit'])->name('about-content.edit');
        Route::put('about-content', [WebsiteAboutController::class, 'update'])->name('about-content.update');
    });
    Route::resource('todo', TodoController::class);
    Route::resource('task', TaskController::class);
    Route::resource('category', CategoryController::class)->middleware('content.access');
    Route::resource('tag', TagController::class)->middleware('content.access');
    // Applicant data (inquiries, applications, QR codes): roles in config/access.php (inquiry_role_ids)
    Route::middleware('inquiry.access')->group(function () {
        Route::resource('inquiries', InquiryController::class);
        Route::get('application-qr-codes', [InquiryController::class, 'applicationQrCodes'])->name('application-qr-codes');
        Route::get('application-qr-codes/{branch}', [InquiryController::class, 'applicationQr'])->name('application-qr-codes.show');
        Route::get('inquiry-qr-codes/{type}', [InquiryController::class, 'courseQrCodes'])
            ->where('type', 'csca|chinese-basic-language-course|english-spoken-course')
            ->name('inquiry-qr-codes');
        Route::get('inquiry-qr-codes/{type}/{branch}', [InquiryController::class, 'courseQr'])
            ->where('type', 'csca|chinese-basic-language-course|english-spoken-course')
            ->name('inquiry-qr-codes.show');
        Route::post('inquiries/{inquiry}/convert-to-student', [InquiryController::class, 'convertToStudent'])
            ->name('inquiries.convert-to-student');
    });
    // Campaigns: roles in config/access.php (campaign_role_ids)
    Route::middleware('role.config:campaign_role_ids')->group(function () {
        Route::post('campaigns/{campaign}/claims/{claim}/mark', [CampaignController::class, 'markClaim'])->name('campaigns.claims.mark');
        Route::resource('campaigns', CampaignController::class)->except(['destroy']);
    });
    // Student records: roles in config/access.php (student_role_ids)
    Route::middleware('role.config:student_role_ids')->group(function () {
        Route::get('students/suggest-file-id', [StudentController::class, 'suggestFileId'])
            ->name('students.suggest-file-id');
        Route::patch('students/{student}/office-status', [StudentController::class, 'updateOfficeStatus'])
            ->name('students.update-office-status');
        Route::post('students/{student}/carry-over-intake', [StudentController::class, 'carryOverIntake'])
            ->name('students.carry-over-intake');
        Route::post('students/{student}/intake-attempt-notes', [StudentController::class, 'addIntakeAttemptNote'])
            ->name('students.intake-attempt-notes.store');
        Route::post('students/{student}/subjects', [StudentController::class, 'attachSubject'])
            ->name('students.attach-subject');
        Route::post('students/{student}/universities', [StudentController::class, 'attachUniversity'])
            ->name('students.attach-university');
        Route::resource('students', StudentController::class);
    });
    Route::resource('finance_entries', FinanceEntryController::class);
    Route::get('finance_entries-export', [FinanceEntryController::class, 'export'])->name('finance_entries.export');

    // Common route
    Route::get('/sms_template/{id}', [CommonController::class, 'getSmsTemplate'])->name('getSmsTemplate');
    Route::get('/sms_templates', [CommonController::class, 'getSmsTemplates'])->name('getSmsTemplates');
    Route::get('/export-posts-seeder', [PostController::class, 'exportSeeder'])->name('exportSeeder');

    Route::group(['prefix'=>'setting', 'as' => 'setting.'], function(){
        Route::resource('products', SettingController::class);
        Route::resource('expenses', SettingController::class);
        Route::resource('documents', SettingController::class);
        Route::resource('roles', SettingController::class)->middleware('role.config:role_settings_role_ids');
        Route::resource('studies', SettingController::class);
        Route::resource('subjects', SettingController::class);
        Route::resource('student_status', SettingController::class);
        Route::resource('university_status', SettingController::class);
        Route::resource('sms_template', SettingController::class);
        Route::resource('csca_exam', CSCAExamController::class);
        Route::get('website', [\App\Http\Controllers\Admin\WebsiteSettingController::class, 'edit'])->middleware('role.config:website_settings_role_ids')->name('website.edit');
        Route::put('website', [\App\Http\Controllers\Admin\WebsiteSettingController::class, 'update'])->middleware('role.config:website_settings_role_ids')->name('website.update');
    });

    Route::resource('currencies', CurrencyController::class);
    Route::get('currencies/{currency}/rates', [CurrencyController::class, 'rates'])->name('currencies.rates');
    Route::post('currencies/{currency}/rates', [CurrencyController::class, 'addRate'])->name('currencies.rates.store');

    // Wallets
    Route::resource('wallets', WalletController::class);

    // Wallet Transactions (nested)
    Route::get('wallets/{wallet}/transactions', [WalletTransactionController::class, 'index'])->name('wallets.transactions.index');

    // Wallet Transfer
    Route::get('wallet/transfer', [WalletTransferController::class, 'create'])->name('wallets.transfer.form');
    Route::post('wallet/transfer', [WalletTransferController::class, 'store'])->name('wallets.transfer');

    Route::group(['prefix'=>'finance_entrie', 'as' => 'finance_entries.'], function(){
        Route::get('invoices/export', [StudentInvoiceController::class, 'export'])->name('invoices.export');
        Route::resource('invoices', StudentInvoiceController::class);
        Route::resource('reports', ReportsController::class);
    });
    Route::group(['prefix'=>'student', 'as' => 'student.'], function(){
        Route::get('invoices/export', [StudentInvoiceController::class, 'export'])->name('invoices.export');
        Route::get('invoices/{invoice}/service-completed', [StudentInvoiceController::class, 'serviceCompletedPdf'])
            ->name('invoices.service-completed');
        Route::resource('invoices', StudentInvoiceController::class);
        Route::patch('application/{application}/status', [StudentApplicationController::class, 'updateStatus'])
            ->name('application.update-status');
        Route::resource('application', StudentApplicationController::class);

        Route::get('/send_single_sms', [BulkSmsController::class, 'sendSingleSms'])->name('sendSingleSms');
        Route::get('/send_bulk_sms', [BulkSmsController::class, 'sendBulkSms'])->name('sendBulkSms');
        Route::get('/send_bulk_sms_many', [BulkSmsController::class, 'sendBulkSmsMany'])->name('sendBulkSmsMany');
    });
    Route::group(['prefix'=>'my-profile', 'as' => 'my-profile.'], function(){
        Route::get('/', [MyProfileController::class, 'index'])->name('index');
        Route::get('/basic', [MyProfileController::class, 'basicEdit'])->name('basic_edit');
        Route::post('/basic/update', [MyProfileController::class, 'basicUpdate'])->name('basic_update');
        Route::get('/image', [MyProfileController::class, 'imageUpload'])->name('imageUpload');
        Route::post('/image/update', [MyProfileController::class, 'imageUpdate'])->name('image_update');
        Route::get('/change-password', [MyProfileController::class, 'changePassword'])->name('changepassword');
        Route::post('/update-password', [MyProfileController::class, 'updatePassword'])->name('updatepassword');
    });

    // Messaging System
    Route::prefix('messages')->group(function () {
        Route::get('/', [MessageController::class, 'index'])->name('messages.index');
        Route::get('/unread-count', [MessageController::class, 'unreadCount'])->name('messages.unreadCount');
        Route::get('/search-users', [MessageController::class, 'searchUsers'])->name('messages.searchUsers');
        Route::get('/recent', [MessageController::class, 'recent'])->name('messages.recent');
        Route::post('/start', [MessageController::class, 'startConversation'])->name('messages.start');
        Route::get('/{conversation}', [MessageController::class, 'show'])->name('messages.show');
        Route::post('/{conversation}', [MessageController::class, 'store'])->name('messages.store');
        Route::post('/{conversation}/read', [MessageController::class, 'markAsRead'])->name('messages.read');
        Route::get('/{conversation}/poll', [MessageController::class, 'poll'])->name('messages.poll');
    });
});

Route::get('/run_migration/{key?}', [
    // /run_migration/m!n@r
    function($key = null) {
        if ($key == "m!n@r") {
            try {
                echo 'Initilizing Migration';
                Artisan::call('migrate', [
                    '--force' => true,
                ]);
                Artisan::output();
                echo '<br/>All files migrated.';
            } catch (Exception $e) {
                Response::make($e->getMessage(), 500);
            }
        } else {
            App::abort(404);
        }
    }
]);
Route::get('/run_seeder/{key?}', [
    function($key = null) {
        if ($key == "m!n@r") {
            try {
                echo 'Initilizing Seeder';
                \Artisan::call('db:seed', [
                    '--force' => true,
                ]);
                \Artisan::output();
                echo '<br/>All files Seeded.';
            } catch (Exception $e) {
                Response::make($e->getMessage(), 500);
            }
        } else {
            App::abort(404);
        }
    }
]);

Route::get('/run_migration_rollback/{key?}', [
    function($key = null) {
        if ($key == "m!n@r") {
            try {
                echo 'Initilizing Migration rollback';
                \Artisan::call('migrate:rollback --step=1');
                \Artisan::output();
                echo '<br/>All files rollback migrated.';
            } catch (Exception $e) {
                Response::make($e->getMessage(), 500);
            }
        } else {
            App::abort(404);
        }
    }
]);

Route::get('/all_cache_clear/{key?}', [
    // /all_cache_clear/m!n@r
    function($key = null) {
        if ($key == "m!n@r") {
            try {
                echo 'Initilizing cache clear';
                \Artisan::call('cache:clear');
                \Artisan::call('config:clear');
                \Artisan::call('route:clear');
                \Artisan::output();
                echo '<br/>All all cache cleared';
            } catch (Exception $e) {
                Response::make($e->getMessage(), 500);
            }
        } else {
            App::abort(404);
        }
    }
]);

// Storage symlink route (for admin use only, remove after use)
Route::get('/link_storage/{key?}', [
    function($key = null) {
        if ($key == "m!n@r") {
            try {
                \Artisan::call('storage:link');
                echo 'Storage symlink created!';
            } catch (Exception $e) {
                return response($e->getMessage(), 500);
            }
        } else {
            App::abort(404);
        }
    }
]);


