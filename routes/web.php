<?php

use App\Livewire\Auth\ChangePassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Profile;
use App\Livewire\Auth\Register;
use App\Livewire\Admin\Users;
use App\Livewire\Cases\Create as CaseCreate;
use App\Livewire\Cases\Index as CaseIndex;
use App\Livewire\Cases\Show as CaseShow;
use App\Livewire\Articles\Create as ArticleCreate;
use App\Livewire\Articles\Index as ArticleIndex;
use App\Livewire\Articles\Show as ArticleShow;
use App\Livewire\News\Create as NewsCreate;
use App\Livewire\News\Index as NewsIndex;
use App\Livewire\News\Show as NewsShow;
use App\Livewire\Tags\Show as TagShow;
use App\Livewire\Notifications\Index as NotificationIndex;
use App\Livewire\History\Index as HistoryIndex;
use App\Livewire\Graph\Index as GraphIndex;
use App\Livewire\Dashboard\Index as DashboardIndex;
use App\Http\Controllers\AttachmentController;
use App\Http\Middleware\EnsureAccountSession;
use App\Http\Middleware\RequireAdmin;
use App\Models\Article;
use App\Models\News;
use App\Support\DateTimeDisplay;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(Auth::check() ? 'home' : 'login'));
Route::get('/login', Login::class)->middleware('guest')->name('login');
Route::get('/register', Register::class)->middleware('guest')->name('register');

Route::middleware(['auth', EnsureAccountSession::class])->group(function (): void {
    Route::get('/password/change', ChangePassword::class)->name('password.change');
    Route::get('/profile', Profile::class)->name('profile');
    Route::get('/home', function () {
        if (Auth::user()->must_change_password) {
            return redirect()->route('password.change');
        }

        $monthStart = Carbon::now(DateTimeDisplay::TIMEZONE)->startOfMonth();
        $nextMonthStart = $monthStart->copy()->addMonth();

        $monthlyNews = News::query()
            ->with(['publishedRevision.author', 'publishedRevision.coverAttachment'])
            ->where('status', 'published')
            ->whereNull('redacted_at')
            ->whereNotNull('published_revision_id')
            ->where('first_published_at', '>=', $monthStart->copy()->utc())
            ->where('first_published_at', '<', $nextMonthStart->copy()->utc())
            ->orderByDesc('first_published_at')
            ->orderByDesc('id')
            ->get();

        $latestArticles = Article::query()
            ->select('articles.*')
            ->join('article_revisions as published', 'published.id', '=', 'articles.published_revision_id')
            ->with('publishedRevision')
            ->where('articles.status', 'published')
            ->whereNull('articles.redacted_at')
            ->orderByRaw('COALESCE(published.approved_at, published.created_at) DESC')
            ->orderByDesc('articles.id')
            ->limit(9)
            ->get();

        return view('home', compact('monthlyNews', 'latestArticles'));
    })->name('home');
    Route::get('/cases', CaseIndex::class)->name('cases.index');
    Route::get('/cases/create', CaseCreate::class)->name('cases.create');
    Route::get('/cases/{case}', CaseShow::class)->name('cases.show');
    Route::get('/articles', ArticleIndex::class)->name('articles.index');
    Route::get('/articles/create', ArticleCreate::class)->name('articles.create');
    Route::get('/articles/{article}', ArticleShow::class)->name('articles.show');
    Route::get('/news', NewsIndex::class)->name('news.index');
    Route::get('/news/create', NewsCreate::class)->name('news.create');
    Route::get('/news/{news}', NewsShow::class)->name('news.show');
    Route::get('/tags/{tag}', TagShow::class)->name('tags.show');
    Route::get('/notifications', NotificationIndex::class)->name('notifications.index');
    Route::get('/history', HistoryIndex::class)->name('history.index');
    Route::get('/graph', GraphIndex::class)->name('graph.index');
    Route::get('/dashboard', DashboardIndex::class)->name('dashboard');
    Route::get('/attachments/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');
    Route::get('/admin/users', Users::class)->middleware(RequireAdmin::class)->name('admin.users');
    Route::post('/logout', function () {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');
});
