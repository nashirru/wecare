<?php

namespace App\Providers;

use App\Models\ActivityLog;
use App\Models\Ad;
use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\User;
use App\Policies\ActivityLogPolicy;
use App\Policies\AdPolicy;
use App\Policies\CategoryPolicy;
use App\Policies\MediaPolicy;
use App\Policies\PagePolicy;
use App\Policies\PostPolicy;
use App\Policies\RedirectPolicy;
use App\Policies\SettingPolicy;
use App\Policies\TagPolicy;
use App\Policies\UserPolicy;
use App\Services\PublicCacheService;
use App\Services\PublicPortalService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->configureDefaults();
        $this->configurePolicies();
        $this->invalidatePublicCacheOnModelChanges();

        View::composer('errors::404', function (\Illuminate\View\View $view): void {
            try {
                $view->with(app(PublicPortalService::class)->sharedLayoutData());
            } catch (Throwable) {
                // Keep 404 resilient even if database tables are unavailable.
            }
        });
    }

    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);
        Carbon::setLocale('id');

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(function (): Password {
            $rule = Password::min(12);

            return app()->isProduction()
                ? $rule->mixedCase()->letters()->numbers()->symbols()->uncompromised()
                : $rule;
        });
    }

    /**
     * Halaman publik di-cache; setiap perubahan data yang tampil di portal
     * harus menaikkan versi cache, termasuk perubahan di luar controller admin
     * (seeder, importer, tinker, tes).
     */
    protected function invalidatePublicCacheOnModelChanges(): void
    {
        $models = [Post::class, Category::class, Tag::class, Page::class, Media::class, Ad::class, Setting::class, Redirect::class];

        foreach ($models as $model) {
            $model::saved(static fn () => app(PublicCacheService::class)->invalidate());
            $model::deleted(static fn () => app(PublicCacheService::class)->invalidate());
        }
    }

    protected function configurePolicies(): void
    {
        Gate::policy(Post::class, PostPolicy::class);
        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Tag::class, TagPolicy::class);
        Gate::policy(Page::class, PagePolicy::class);
        Gate::policy(Media::class, MediaPolicy::class);
        Gate::policy(Ad::class, AdPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Setting::class, SettingPolicy::class);
        Gate::policy(Redirect::class, RedirectPolicy::class);
        Gate::policy(ActivityLog::class, ActivityLogPolicy::class);
    }
}
