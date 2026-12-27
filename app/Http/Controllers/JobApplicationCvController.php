<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\JobApplication;
use App\Models\Profile;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

class JobApplicationCvController extends Controller
{
    /**
     * Render the selected ATS template for the given application as an HTML
     * page (used by the dashboard's live preview iframe).
     */
    public function preview(JobApplication $jobApplication): Response
    {
        $this->authorizeAdmin();

        return response()
            ->view($jobApplication->templateView(), $this->templateData($jobApplication))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    /**
     * Download the selected ATS template as an A4 PDF.
     */
    public function pdf(JobApplication $jobApplication): Response
    {
        $this->authorizeAdmin();

        $pdf = Pdf::loadView($jobApplication->templateView(), $this->templateData($jobApplication))
            ->setPaper('a4', 'portrait');

        return $pdf->download($jobApplication->pdfFileName());
    }

    /**
     * @return array<string, mixed>
     */
    private function templateData(JobApplication $jobApplication): array
    {
        return [
            'application' => $jobApplication,
            'profile' => Profile::query()->first(),
            'cv' => $jobApplication->cvData(),
        ];
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->is_admin === true, 403);
    }
}
