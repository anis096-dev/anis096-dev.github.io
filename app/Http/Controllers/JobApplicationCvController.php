<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\JobApplication;
use App\Models\Profile;
use App\Services\CvStyleService;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

class JobApplicationCvController extends Controller
{
    public function __construct(private readonly CvStyleService $styleService) {}

    /**
     * Render the selected ATS template for the given application as an HTML
     * page (used by the dashboard's live preview iframe). The HTML preview,
     * and only the HTML preview, receives the A4 page guide (210mm sheet +
     * dashed 297mm page break lines).
     */
    public function preview(JobApplication $jobApplication): Response
    {
        $this->authorizeAdmin();

        return response()
            ->view($jobApplication->templateView(), $this->templateData($jobApplication, preview: true))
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
    private function templateData(JobApplication $jobApplication, bool $preview = false): array
    {
        return [
            'application' => $jobApplication,
            'profile' => Profile::query()->first(),
            'cv' => $jobApplication->cvData(),
            'preview' => $preview,
        ];
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->is_admin === true, 403);
    }
}
