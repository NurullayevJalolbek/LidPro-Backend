<?php

namespace App\Providers;

use App\Services\Admin\PlatformContract;
use App\Services\Admin\PlatformService;
use App\Services\Auth\AuthContract;
use App\Services\Auth\AuthService;
use App\Services\Crm\BranchContract;
use App\Services\Crm\BranchService;
use App\Services\Crm\CenterAccessContract;
use App\Services\Crm\CenterAccessService;
use App\Services\Crm\CenterContract;
use App\Services\Crm\CenterService;
use App\Services\Crm\CompanyContract;
use App\Services\Crm\CompanyService;
use App\Services\Crm\PositionContract;
use App\Services\Crm\PositionService;
use App\Services\Leads\LeadContract;
use App\Services\Leads\LeadService;
use App\Services\Privacy\PrivacyContract;
use App\Services\Privacy\PrivacyService;
use App\Services\Schedule\ScheduleContract;
use App\Services\Schedule\ScheduleService;
use App\Services\Students\StudentContract;
use App\Services\Students\StudentService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PrivacyContract::class, PrivacyService::class);
        $this->app->bind(ScheduleContract::class, ScheduleService::class);
        $this->app->bind(LeadContract::class, LeadService::class);
        $this->app->bind(StudentContract::class, StudentService::class);
        $this->app->bind(PlatformContract::class, PlatformService::class);
        $this->app->bind(AuthContract::class, AuthService::class);
        $this->app->bind(CompanyContract::class, CompanyService::class);
        $this->app->bind(CenterAccessContract::class, CenterAccessService::class);
        $this->app->bind(BranchContract::class, BranchService::class);
        $this->app->bind(PositionContract::class, PositionService::class);
        $this->app->bind(CenterContract::class, CenterService::class);
    }

    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request): array {
            $username = $request->input('login', $request->input('username'));
            $account = is_string($username) ? Str::lower(Str::substr(trim($username), 0, 64)) : '';

            return [
                Limit::perMinute(30)->by('ip:'.$request->ip()),
                Limit::perMinute(5)->by('account:'.$account.'|'.$request->ip()),
            ];
        });
    }
}
