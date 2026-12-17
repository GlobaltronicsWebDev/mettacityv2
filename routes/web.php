<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\NewsController as AdminNewsController;
use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\CareerController as AdminCareerController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\TicketTierController;
use App\Http\Controllers\Admin\AccordionController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\PopupVideoController;
use App\Http\Controllers\Admin\AboutVideoController;
use App\Http\Controllers\BookingController;

// Public Routes with Visit Tracking
Route::middleware(\App\Http\Middleware\TrackVisit::class)->group(function () {
    Route::get('/', function () {
        $totalVisits = \App\Models\Visit::count();
        $carousels = \App\Models\Carousel::where('is_active', true)
            ->orderBy('order')
            ->get();
        $categories = \App\Models\Category::where('is_active', true)
            ->orderBy('order')
            ->get();
        $popupVideo = \App\Models\PopupVideo::where('is_active', true)->first();
        return view('mainpage', compact('totalVisits', 'carousels', 'categories', 'popupVideo'));
    })->name('home');

    Route::get('/enter-metta-city', function () {
        $totalVisits = \App\Models\Visit::count();
        return view('iientermettacity', compact('totalVisits'));
    })->name('enter.metta.city');

    Route::get('/ticketing', function () {
        $totalVisits = \App\Models\Visit::count();
        $tiers = \App\Models\TicketTier::where('is_active', true)
            ->orderBy('order')
            ->get();
        return view('iiiticketing', compact('totalVisits', 'tiers'));
    })->name('ticketing');

    Route::get('/plan-your-visit', function () {
        $totalVisits = \App\Models\Visit::count();
        return view('ivplanvisit', compact('totalVisits'));
    })->name('visit');

    Route::get('/faqs', function () {
        $totalVisits = \App\Models\Visit::count();
        return view('vfaqs', compact('totalVisits'));
    })->name('faqs');

    Route::get('/about-us', function () {
        try {
            $totalVisits = \App\Models\Visit::count();
            $aboutVideo = \App\Models\AboutVideo::where('is_active', true)->first();
        } catch (\Exception $e) {
            $totalVisits = 0;
            $aboutVideo = null;
        }
        return view('viaboutus', compact('totalVisits', 'aboutVideo'));
    })->name('aboutus');

    Route::get('/news', function () {
        try {
            $news = \App\Models\News::where('is_active', true)
                ->orderBy('published_date', 'desc')
                ->get();
            $accordions = \App\Models\Accordion::where('is_active', true)
                ->orderBy('order')
                ->get();
            $totalVisits = \App\Models\Visit::count();
        } catch (\Exception $e) {
            $news = collect();
            $accordions = collect();
            $totalVisits = 0;
        }
        return view('news', compact('news', 'accordions', 'totalVisits'));
    })->name('news');

    Route::get('/careers', function () {
        $careers = \App\Models\Career::where('is_active', true)
            ->latest()
            ->get();
        $totalVisits = \App\Models\Visit::count();
        return view('careers', compact('careers', 'totalVisits'));
    })->name('careers');
});

// Booking Routes
Route::post('/bookings', [BookingController::class, 'store'])
    ->middleware('throttle:10,1') // 10 requests per minute
    ->name('bookings.store');

// Admin Routes
Route::prefix('admin')->group(function () {
    Route::middleware(\App\Http\Middleware\RestrictAdminIP::class)->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('admin.login');
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:5,1') // 5 attempts per minute per IP
            ->name('admin.login.post');
        Route::post('/logout', [AuthController::class, 'logout'])->name('admin.logout');

        Route::middleware(['auth', \App\Http\Middleware\IsAdmin::class])->group(function () {
            Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
            Route::resource('bookings', AdminBookingController::class)->only(['index', 'show', 'destroy'])->names('admin.bookings');
            Route::post('bookings/{booking}/status', [AdminBookingController::class, 'updateStatus'])->name('admin.bookings.updateStatus');
            
            // Profile Management (All Admins)
            Route::get('profile', [AdminProfileController::class, 'edit'])->name('admin.profile.edit');
            Route::put('profile', [AdminProfileController::class, 'update'])->name('admin.profile.update');
            Route::delete('profile/picture', [AdminProfileController::class, 'removeProfilePicture'])->name('admin.profile.removePicture');
            
            // Careers - View only for all admins
            Route::get('careers', [AdminCareerController::class, 'index'])->name('admin.careers.index');
            
            // Super Admin Only Routes
            Route::middleware(\App\Http\Middleware\IsSuperAdmin::class)->group(function () {
                Route::resource('news', AdminNewsController::class)->names('admin.news');
                Route::resource('users', AdminUserController::class)->names('admin.users');
                Route::resource('carousel', \App\Http\Controllers\Admin\CarouselController::class)->names('admin.carousel');
                Route::resource('ticket-tiers', TicketTierController::class)->names('admin.ticket-tiers');
                Route::resource('accordions', AccordionController::class)->names('admin.accordions');
                Route::resource('categories', CategoryController::class)->names('admin.categories');
                
                // Popup Video
                Route::get('popup-video', [PopupVideoController::class, 'index'])->name('admin.popup-video.index');
                Route::put('popup-video', [PopupVideoController::class, 'update'])->name('admin.popup-video.update');
                Route::delete('popup-video', [PopupVideoController::class, 'delete'])->name('admin.popup-video.delete');
                
                // About Video
                Route::resource('about-video', AboutVideoController::class)->names('admin.about-video');
                
                // Careers - Create, Edit, Delete (Super Admin only)
                Route::get('careers/create', [AdminCareerController::class, 'create'])->name('admin.careers.create');
                Route::post('careers', [AdminCareerController::class, 'store'])->name('admin.careers.store');
                Route::get('careers/{career}/edit', [AdminCareerController::class, 'edit'])->name('admin.careers.edit');
                Route::put('careers/{career}', [AdminCareerController::class, 'update'])->name('admin.careers.update');
                Route::delete('careers/{career}', [AdminCareerController::class, 'destroy'])->name('admin.careers.destroy');
            });
        });
    });
});
