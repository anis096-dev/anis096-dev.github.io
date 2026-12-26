<?php

declare(strict_types=1);

use App\Models\Profile;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

it('serves the resume inline and as a download through the dedicated routes', function () {
    $this->seed();
    Storage::fake('public');
    Storage::disk('public')->put('resumes/cv.pdf', '%PDF-1.4 fake');

    Profile::query()->firstOrFail()->update(['resume_pdf_path' => 'resumes/cv.pdf']);

    $this->get('/resume')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'inline; filename="resume.pdf"');

    $this->get('/resume/download')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'attachment; filename=resume.pdf');
});

it('links the homepage and admin dashboard to the resume routes', function () {
    $this->seed();
    Storage::fake('public');
    Storage::disk('public')->put('resumes/cv.pdf', '%PDF-1.4 fake');

    Profile::query()->firstOrFail()->update(['resume_pdf_path' => 'resumes/cv.pdf']);

    $this->get('/')
        ->assertOk()
        ->assertSee(route('resume.preview'), false)
        ->assertSee(route('resume.download'), false);

    $this->actingAs(User::where('email', 'anis.aw0096@gmail.com')->firstOrFail())
        ->get('/admin')
        ->assertOk()
        ->assertSee(route('resume.preview'), false)
        ->assertSee(route('resume.download'), false);
});

it('hides resume links when the stored file is missing and redirects the routes', function () {
    $this->seed();
    Storage::fake('public');
    Profile::query()->firstOrFail()->update(['resume_pdf_path' => 'resumes/missing.pdf']);

    $this->get('/')->assertOk()->assertDontSee(route('resume.preview'), false);
    $this->get('/resume')->assertRedirect(route('home'));
    $this->get('/resume/download')->assertRedirect(route('home'));
});
