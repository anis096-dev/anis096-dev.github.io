<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\EducationType;
use App\Enums\ProjectCategory;
use App\Enums\SkillCategory;
use App\Support\DemoAdmin;
use App\Support\StaticExport;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class DemoSandboxMiddleware
{
    /**
     * Serve the client-side recruiter sandbox for static exports and for the
     * seeded demo account, while leaving the real Livewire CMS untouched for
     * every other authenticated administrator.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $path = trim($request->path(), '/');
        $exporting = StaticExport::active($request);
        $demoUser = DemoAdmin::isDemoUser($request->user());

        if ($exporting && $path === 'login') {
            return response()->view('auth.demo-login', [
                'snapshot' => DemoAdmin::snapshot(),
                'demoConfig' => [
                    'email' => DemoAdmin::EMAIL,
                    'password' => DemoAdmin::PASSWORD,
                    'adminUrl' => url('admin').'/',
                    'minutes' => DemoAdmin::SESSION_MINUTES,
                    'isStatic' => true,
                ],
            ]);
        }

        if (($exporting || $demoUser) && $path === 'admin') {
            return response()->view('admin.demo-sandbox', [
                'snapshot' => DemoAdmin::snapshot(),
                'demoConfig' => [
                    'loginUrl' => $exporting ? url('login').'/' : route('login'),
                    'logoutUrl' => route('logout'),
                    'csrfToken' => csrf_token(),
                    'email' => DemoAdmin::EMAIL,
                    'minutes' => DemoAdmin::SESSION_MINUTES,
                    'isStatic' => $exporting,
                    'startSession' => ! $exporting && session()->pull('demo_login', false),
                    'projectCategories' => array_column(ProjectCategory::cases(), 'value'),
                    'skillCategories' => array_column(SkillCategory::cases(), 'value'),
                    'educationTypes' => array_column(EducationType::cases(), 'value'),
                ],
            ]);
        }

        // A recruiter signed in as the demo account must never reach the real
        // database-backed CMS routes; everything happens in the browser.
        if ($demoUser && str_starts_with($path, 'admin/')) {
            return redirect()->to(url('admin'));
        }

        return $next($request);
    }
}
