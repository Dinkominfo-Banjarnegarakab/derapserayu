<?php

use App\Http\Controllers\AccountProfileController;
use App\Http\Controllers\AdminArtikelController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminSiteSettingController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\ArticleInteractionController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CeritaController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\EditorDashboardController;
use App\Http\Controllers\GaleriController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HumorController;
use App\Http\Controllers\InformationPageController;
use App\Http\Controllers\NewsletterSubscriptionController;
use App\Http\Controllers\OpiniController;
use App\Http\Controllers\PenulisArtikelController;
use App\Http\Controllers\PotensiController;
use App\Http\Controllers\PublicArtikelController;
use App\Http\Controllers\ReaderAccountController;
use App\Http\Controllers\SosokController;
use App\Http\Controllers\SudutKotaController;
use App\Http\Controllers\TeknologiController;
use App\Http\Controllers\WeatherController;
use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/daftar', function () {
    return view('auth.register');
})->name('register');

Route::get('/daftar/pembaca', function () {
    return view('auth.register-pembaca');
})->name('register.pembaca');

Route::get('/daftar/pembaca/verifikasi', [AuthController::class, 'showReaderVerification'])->name('register.pembaca.verifikasi');
Route::post('/daftar/pembaca/verifikasi', [AuthController::class, 'verifyReaderOtp'])->name('register.pembaca.verify');
Route::post('/daftar/pembaca/kirim-ulang', [AuthController::class, 'resendReaderOtp'])->name('register.pembaca.resend');
Route::get('/daftar/pembaca/selesai', function () {
    return view('auth.register-pembaca-selesai');
})->name('register.pembaca.selesai');

Route::get('/daftar/penulis', function () {
    return view('auth.register-penulis');
})->name('register.penulis');

Route::get('/daftar/penulis/verifikasi', [AuthController::class, 'showWriterVerification'])->name('register.penulis.verifikasi');
Route::post('/daftar/penulis/verifikasi', [AuthController::class, 'verifyWriterOtp'])->name('register.penulis.verify');
Route::post('/daftar/penulis/kirim-ulang', [AuthController::class, 'resendWriterOtp'])->name('register.penulis.resend');
Route::get('/daftar/penulis/selesai', function () {
    return view('auth.register-penulis-selesai');
})->name('register.penulis.selesai');

Route::get('/login', function (Request $request) {
    $articleSlug = $request->query('article');

    if (is_string($articleSlug)) {
        $article = Article::query()
            ->where('slug', $articleSlug)
            ->where('status', 'published')
            ->first();

        if ($article) {
            $request->session()->put('url.intended', route('articles.show', $article->slug));
        }
    }

    return view('auth.login');
})->name('login');
Route::post('/login', [AuthController::class, 'storeLogin'])
    ->middleware('throttle:login')
    ->name('login.store');
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');
Route::post('/daftar/penulis', [AuthController::class, 'registerWriter'])
    ->middleware('guest')
    ->name('register.penulis.store');
Route::post('/daftar/pembaca', [AuthController::class, 'registerReader'])
    ->middleware('guest')
    ->name('register.pembaca.store');

Route::get('/lupa-password', function () {
    return view('auth.forgot-password');
})->name('password.request');

Route::post('/lupa-password', [AuthController::class, 'sendPasswordResetLink'])
    ->middleware('throttle:password-reset')
    ->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetForm'])
    ->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])
    ->middleware('throttle:password-reset')
    ->name('password.update');

Route::get('/api/cuaca-dieng', [WeatherController::class, 'dieng'])
    ->middleware('throttle:60,1')
    ->name('weather.dieng');

Route::get('/', [HomeController::class, 'index'])
    ->name('home');

Route::view('/tentang-kami', 'about')
    ->name('about');

Route::get('/galeri', [GaleriController::class, 'index'])->name('galeri');

Route::get('/kecamatan', function () {
    $districts = config('kecamatan');

    $articleCounts = Article::query()
        ->where('status', 'published')
        ->whereIn('kecamatan', $districts)
        ->selectRaw('kecamatan, count(*) as total')
        ->groupBy('kecamatan')
        ->pluck('total', 'kecamatan');

    return view('kecamatan', compact('districts', 'articleCounts'));
})->name('kecamatan.index');

Route::get('/informasi/{page}', [InformationPageController::class, 'show'])
    ->whereIn('page', ['privasi', 'syarat-ketentuan', 'pedoman-media-siber'])
    ->name('information.show');
Route::get('/kebijakan-privasi', [InformationPageController::class, 'show'])
    ->defaults('page', 'privasi')
    ->name('information.privacy');
Route::get('/syarat-ketentuan', [InformationPageController::class, 'show'])
    ->defaults('page', 'syarat-ketentuan')
    ->name('information.terms');
Route::get('/pedoman-media-siber', [InformationPageController::class, 'show'])
    ->defaults('page', 'pedoman-media-siber')
    ->name('information.editorial');

Route::get('/cerita', [CeritaController::class, 'index'])
    ->name('cerita');

Route::get('/opini', [OpiniController::class, 'index'])
    ->name('opini');

Route::get('/sosok', [SosokController::class, 'index'])
    ->name('sosok');

Route::get('/komunitas', [CommunityController::class, 'publicIndex'])
    ->name('komunitas');
Route::get('/komunitas/{community:slug}', [CommunityController::class, 'show'])
    ->name('komunitas.show');

Route::get('/sudut-kota', [SudutKotaController::class, 'index'])
    ->name('sudut-kota');

Route::get('/potensi', [PotensiController::class, 'index'])
    ->name('potensi');

Route::get('/teknologi', [TeknologiController::class, 'index'])
    ->name('teknologi');

Route::get('/humor', [HumorController::class, 'index'])
    ->name('humor');

Route::get('/artikel', [PublicArtikelController::class, 'index'])
    ->name('articles.index');
Route::get('/artikel/{article:slug}/lampiran', [PublicArtikelController::class, 'downloadDocument'])
    ->name('articles.document');
Route::get('/artikel/{article:slug}', [PublicArtikelController::class, 'show'])
    ->name('articles.show');
Route::middleware(['auth', 'role:reader'])->prefix('pembaca')->name('pembaca.')->group(function () {
    Route::get('/profil', [AccountProfileController::class, 'show'])->name('profile');
    Route::get('/tersimpan', [ReaderAccountController::class, 'savedArticles'])->name('saved.index');
    Route::post('/artikel/{article:slug}/simpan', [ReaderAccountController::class, 'storeSavedArticle'])
        ->name('saved.store');
    Route::delete('/artikel/{article:slug}/simpan', [ReaderAccountController::class, 'destroySavedArticle'])
        ->name('saved.destroy');
});
Route::post('/newsletter/langganan', [NewsletterSubscriptionController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('newsletter.subscribe');

Route::middleware(['auth', 'role:writer'])->prefix('penulis')->name('penulis.')->group(function () {
    Route::get('/dashboard', [PenulisArtikelController::class, 'dashboard'])->name('dashboard');
    Route::get('/profil', [PenulisArtikelController::class, 'profile'])->name('profile');
    Route::get('/artikel', [PenulisArtikelController::class, 'index'])->name('articles.index');
    Route::get('/create', [PenulisArtikelController::class, 'create'])->name('artikel.create');
    Route::post('/artikel', [PenulisArtikelController::class, 'store'])->name('artikel.store');
    Route::get('/artikel/{article}/edit', [PenulisArtikelController::class, 'edit'])->name('articles.edit');
    Route::get('/artikel/{article}/dokumen', [PenulisArtikelController::class, 'downloadDocument'])->name('articles.document');
    Route::put('/artikel/{article}', [PenulisArtikelController::class, 'update'])->name('articles.update');
    Route::delete('/artikel/{article}', [PenulisArtikelController::class, 'destroy'])->name('articles.destroy');
    Route::get('/komunitas', [CommunityController::class, 'writerIndex'])->name('komunitas.index');
    Route::post('/komunitas', [CommunityController::class, 'store'])->name('komunitas.store');
    Route::delete('/komunitas/{community}', [CommunityController::class, 'destroy'])->name('komunitas.destroy');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/pengaturan-website', [AdminSiteSettingController::class, 'edit'])->name('settings.edit');
    Route::put('/pengaturan-website', [AdminSiteSettingController::class, 'update'])->name('settings.update');
    Route::get('/profil', [AccountProfileController::class, 'show'])->name('profile');
    Route::get('/pengguna', [AdminUserController::class, 'index'])->name('users.index');
    Route::get('/pengguna/create', [AdminUserController::class, 'create'])->name('users.create');
    Route::post('/pengguna', [AdminUserController::class, 'store'])->name('users.store');
    Route::get('/pengguna/{user}/edit', [AdminUserController::class, 'edit'])->name('users.edit');
    Route::put('/pengguna/{user}', [AdminUserController::class, 'update'])->name('users.update');
    Route::patch('/pengguna/{user}/status', [AdminUserController::class, 'toggleStatus'])->name('users.status');
    Route::delete('/pengguna/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
    Route::get('/artikel', [AdminArtikelController::class, 'index'])->name('articles.index');
    Route::post('/artikel/{article}/terbitkan', [AdminArtikelController::class, 'publish'])->name('articles.publish');
    Route::post('/artikel/{article}/tolak', [AdminArtikelController::class, 'reject'])->name('articles.reject');
    Route::get('/artikel/{article}/dokumen', [AdminArtikelController::class, 'downloadDocument'])->name('articles.document');
    Route::get('/komunitas', [CommunityController::class, 'manageIndex'])->name('komunitas.index');
    Route::post('/komunitas', [CommunityController::class, 'store'])->name('komunitas.store');
    Route::patch('/komunitas/{community}/setujui', [CommunityController::class, 'approve'])->name('komunitas.approve');
    Route::patch('/komunitas/{community}/tolak', [CommunityController::class, 'reject'])->name('komunitas.reject');
    Route::delete('/komunitas/{community}', [CommunityController::class, 'destroy'])->name('komunitas.destroy');
});

Route::middleware('auth')->group(function () {
    Route::post(
        '/artikel/{article:slug}/suka',
        [ArticleInteractionController::class, 'toggleLike']
    )->name('articles.like');

    Route::post(
        '/artikel/{article:slug}/komentar',
        [ArticleInteractionController::class, 'storeComment']
    )->name('articles.comments.store');
});

Route::middleware(['auth', 'role:editor'])
    ->prefix('editor')
    ->name('editor.')
    ->group(function () {
        Route::get('/dashboard', [EditorDashboardController::class, 'dashboard'])->name('dashboard');
        Route::get('/profil', [AccountProfileController::class, 'show'])->name('profile');
        Route::get('/artikel', [EditorDashboardController::class, 'index'])->name('articles.index');
        Route::get('/artikel/create', [PenulisArtikelController::class, 'create'])->name('articles.create');
        Route::post('/artikel', [PenulisArtikelController::class, 'store'])->name('articles.store');
        Route::get('/artikel/{article}/edit', [PenulisArtikelController::class, 'edit'])->name('articles.edit');
        Route::get('/artikel/{article}/dokumen', [PenulisArtikelController::class, 'downloadDocument'])->name('articles.document');
        Route::put('/artikel/{article}', [PenulisArtikelController::class, 'update'])->name('articles.update');
        Route::delete('/artikel/{article}', [PenulisArtikelController::class, 'destroy'])->name('articles.destroy');
        Route::get('/tinjauan', [EditorDashboardController::class, 'reviewIndex'])
            ->name('articles.review');

        Route::patch('/artikel/{article}/terbitkan', [EditorDashboardController::class, 'publish'])
            ->name('articles.publish');

        Route::patch('/artikel/{article}/revisi', [EditorDashboardController::class, 'requestRevision'])
            ->name('articles.revision');

        Route::get('/komunitas', [CommunityController::class, 'manageIndex'])->name('komunitas.index');
        Route::post('/komunitas', [CommunityController::class, 'store'])->name('komunitas.store');
        Route::patch('/komunitas/{community}/setujui', [CommunityController::class, 'approve'])->name('komunitas.approve');
        Route::patch('/komunitas/{community}/tolak', [CommunityController::class, 'reject'])->name('komunitas.reject');
        Route::delete('/komunitas/{community}', [CommunityController::class, 'destroy'])->name('komunitas.destroy');
    });
