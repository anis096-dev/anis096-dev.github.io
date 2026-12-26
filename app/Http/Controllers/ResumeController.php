<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Profile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResumeController extends Controller
{
    public function preview(): StreamedResponse|RedirectResponse
    {
        $path = $this->resumePath();

        if ($path === null) {
            return redirect()->route('home');
        }

        return Storage::disk('public')->response($path, 'resume.pdf', [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="resume.pdf"',
        ]);
    }

    public function download(): StreamedResponse|RedirectResponse
    {
        $path = $this->resumePath();

        if ($path === null) {
            return redirect()->route('home');
        }

        return Storage::disk('public')->download($path, 'resume.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }

    private function resumePath(): ?string
    {
        $path = Profile::query()->value('resume_pdf_path');

        if (! is_string($path) || $path === '') {
            return null;
        }

        return Storage::disk('public')->exists($path) ? $path : null;
    }
}
