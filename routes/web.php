<?php

declare(strict_types=1);

use App\Http\Controllers\AuthController;
use App\Http\Controllers\JobApplicationCvController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\ResumeController;
use App\Http\Controllers\VerifyEmailController;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\EducationManager;
use App\Livewire\Admin\ExperienceManager;
use App\Livewire\Admin\JobApplicationsManager;
use App\Livewire\Admin\MessagesInbox;
use App\Livewire\Admin\ProfileSettings;
use App\Livewire\Admin\ProjectsManager;
use App\Livewire\Admin\SkillsManager;
use App\Livewire\LoginForm;
use Illuminate\Support\Facades\Route;

Route::get('/', [PortfolioController::class, 'index'])->name('home');
Route::get('/projects/{project:slug}', [PortfolioController::class, 'project'])->name('projects.show');

Route::get('/resume', [ResumeController::class, 'preview'])->name('resume.preview');
Route::get('/resume/download', [ResumeController::class, 'download'])->name('resume.download');

Route::livewire('/login', LoginForm::class)->name('login');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/email/verify', [VerifyEmailController::class, 'notice'])
    ->middleware('auth')
    ->name('verification.notice');
Route::get('/email/verify/{id}/{hash}', [VerifyEmailController::class, 'verify'])
    ->middleware(['auth', 'signed'])
    ->name('verification.verify');
Route::post('/email/verification-notification', [VerifyEmailController::class, 'resend'])
    ->middleware(['auth', 'throttle:6,1'])
    ->name('verification.send');

Route::middleware(['auth', 'verified'])
    ->prefix('admin')
    ->as('admin.')
    ->group(function (): void {
        Route::livewire('/', Dashboard::class)->name('dashboard');
        Route::livewire('/projects', ProjectsManager::class)->name('projects');
        Route::livewire('/skills', SkillsManager::class)->name('skills');
        Route::livewire('/experience', ExperienceManager::class)->name('experience');
        Route::livewire('/educations', EducationManager::class)->name('educations');
        Route::livewire('/profile', ProfileSettings::class)->name('profile');
        Route::livewire('/messages', MessagesInbox::class)->name('messages');
        Route::livewire('/job-applications', JobApplicationsManager::class)->name('job-applications');
        Route::get('/job-applications/{jobApplication}/preview', [JobApplicationCvController::class, 'preview'])
            ->name('job-applications.preview');
        Route::get('/job-applications/{jobApplication}/pdf', [JobApplicationCvController::class, 'pdf'])
            ->name('job-applications.pdf');
    });
