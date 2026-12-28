<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\JobApplication;
use App\Models\Project;
use App\Services\AiJobTailorService;
use App\Services\CvStyleService;
use App\Services\LocalMatchScoreService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Title('AI Job Match & CV Builder')]
#[Layout('layouts.admin')]
class JobApplicationsManager extends Component
{
    /**
     * ATS-safe accent colour presets, keyed by accent name with the heading
     * accent hex and the matching subtle divider colour.
     *
     * @var array<string, array{label: string, accent: string, border: string}>
     */
    public const ACCENTS = [
        'classic' => ['label' => 'Charcoal', 'accent' => '#1f2937', 'border' => '#cbd5e1'],
        'navy' => ['label' => 'Navy', 'accent' => '#1e3a8a', 'border' => '#bfdbfe'],
        'teal' => ['label' => 'Teal', 'accent' => '#0f766e', 'border' => '#99f6e4'],
        'slate' => ['label' => 'Slate', 'accent' => '#475569', 'border' => '#cbd5e1'],
        'burgundy' => ['label' => 'Burgundy', 'accent' => '#7f1d1d', 'border' => '#fecaca'],
    ];

    /**
     * Font density options (base font size / vertical rhythm).
     *
     * @var array<string, string>
     */
    public const DENSITY_OPTIONS = [
        'compact' => 'Compact',
        'normal' => 'Normal',
        'spacious' => 'Spacious',
    ];

    /**
     * Section toggles that can hide optional CV sections to fit one page.
     *
     * @var array<string, string>
     */
    public const SECTION_TOGGLES = [
        'projects' => 'Projects',
        'education' => 'Education',
        'certifications' => 'Certifications',
    ];

    public ?int $editingId = null;

    #[Validate(['required', 'string', 'max:255'])]
    public string $companyName = '';

    #[Validate(['required', 'string', 'max:255'])]
    public string $jobTitle = '';

    #[Validate(['required', 'string', 'min:20'])]
    public string $jobDescription = '';

    public string $selectedTemplate = 'ats-classic';

    public string $coverLetter = '';

    public string $status = 'saved';

    public string $companySummary = '';

    public bool $isGenerating = false;

    public bool $hasGenerated = false;

    public bool $showForm = false;

    public ?string $successMessage = null;

    public ?string $errorMessage = null;

    /**
     * "preview" (live A4 preview) or "customize" (Edit & Preview panel).
     */
    public string $editorTab = 'preview';

    /**
     * Cache-busting token appended to the preview iframe URL.
     */
    public int $previewVersion = 0;

    /**
     * Whether the full-screen A4 preview modal is open.
     */
    public bool $showPreviewModal = false;

    /**
     * Exact page count reported by DomPDF for the current saved layout.
     */
    public ?int $pdfPageCount = null;

    /**
     * True when "Fit to 1 Page" could not reach a single page at the readable
     * minimum sizes (content must be trimmed or a section hidden).
     */
    public bool $fitWarning = false;

    /**
     * Editable CV content pulled from generated_cv_data.
     */
    public string $cvHeadline = '';

    public string $cvSummary = '';

    /**
     * Editable core skills (tag list).
     *
     * @var array<int, string>
     */
    public array $cvSkills = [];

    public string $newSkill = '';

    /**
     * Editable professional experience entries. Each entry keeps the original
     * role/company/location/period metadata and exposes bullets as a textarea
     * (one bullet per line) so they can be edited directly.
     *
     * @var array<int, array<string, mixed>>
     */
    public array $cvExperiences = [];

    /**
     * Editable relevant project entries.
     *
     * @var array<int, array<string, mixed>>
     */
    public array $cvProjects = [];

    /**
     * Editable education entries.
     *
     * @var array<int, array<string, string|bool>>
     */
    public array $education = [];

    /**
     * Editable certification entries.
     *
     * @var array<int, array<string, string|bool>>
     */
    public array $certifications = [];

    /**
     * Minimal ATS-safe layout options stored inside generated_cv_data.style.
     *
     * @var array<string, mixed>
     */
    public array $style = [
        'section_projects' => true,
        'section_education' => true,
        'section_certifications' => true,
        'density' => 'normal',
        'accent' => 'classic',
        'font_family' => 'times',
        'body_font_size' => 9.5,
        'name_size' => 18.0,
        'title_size' => 9.5,
        'section_title_size' => 9.0,
        'line_height' => 1.35,
        'margin_top' => 12.0,
        'margin_bottom' => 12.0,
        'margin_left' => 14.0,
        'margin_right' => 14.0,
        'header_gap' => 10.5,
        'section_gap' => 10.5,
        'entry_gap' => 7.5,
        'bullet_gap' => 1.5,
        'bullet_indent' => 12.0,
    ];

    /**
     * Local match result passed to the Alpine match widget.
     *
     * @var array<string, mixed>
     */
    public array $matchResult = [
        'score' => 0,
        'matched_skills' => [],
        'missing_skills' => [],
        'has_data' => false,
    ];

    public function mount(): void
    {
        $this->authorize('viewAny', JobApplication::class);
        $this->refreshLocalMatch();
    }

    public function updatedJobDescription(): void
    {
        $this->refreshLocalMatch();
    }

    public function create(AiJobTailorService $tailorService): void
    {
        $this->authorize('create', JobApplication::class);
        $this->resetForm();
        $this->showForm = true;
        $this->seedDefaultsFromPortfolio($tailorService);
    }

    public function edit(int $id): void
    {
        $application = JobApplication::findOrFail($id);
        $this->authorize('update', $application);

        $this->editingId = $application->id;
        $this->companyName = $application->company_name;
        $this->jobTitle = $application->job_title;
        $this->jobDescription = $application->job_description;
        $this->selectedTemplate = $application->selected_template ?: 'ats-classic';
        $this->coverLetter = (string) $application->cover_letter;
        $this->status = $application->status ?: 'saved';
        $this->companySummary = (string) $application->company_summary;
        $this->hasGenerated = $application->hasGeneratedCv();

        $this->loadCvEditorState($application);

        $this->successMessage = null;
        $this->errorMessage = null;
        $this->fitWarning = false;
        $this->showForm = true;
        $this->editorTab = 'preview';
        $this->showPreviewModal = false;
        $this->refreshLocalMatch();
        $this->refreshPdfPageCount();
    }

    public function save(): void
    {
        $application = $this->editingId ? JobApplication::findOrFail($this->editingId) : new JobApplication;
        $this->authorize($this->editingId ? 'update' : 'create', $application);

        $this->jobDescription = trim($this->jobDescription);

        $validated = $this->validate();
        $this->validatedCvEditor();

        $application->fill([
            'company_name' => $validated['companyName'],
            'job_title' => $validated['jobTitle'],
            'job_description' => $validated['jobDescription'],
            'selected_template' => $this->selectedTemplate,
            'cover_letter' => $this->coverLetter !== '' ? $this->coverLetter : null,
            'status' => $this->status,
            'company_summary' => $this->companySummary !== '' ? $this->companySummary : null,
        ]);

        $this->persistCvData($application);

        $this->hasGenerated = $application->hasGeneratedCv();
        $this->previewVersion++;
        $this->successMessage = 'Application saved successfully.';
        $this->errorMessage = null;
        $this->refreshPdfPageCount();
    }

    /**
     * Persist the CV edits and layout options without calling any AI service,
     * then force the preview iframe to reload. This is the "Save & Refresh
     * Preview" action of the Edit & Preview panel.
     */
    public function saveAndRefreshPreview(): void
    {
        if (! $this->editingId) {
            return;
        }

        $application = JobApplication::findOrFail($this->editingId);
        $this->authorize('update', $application);

        $this->validatedCvEditor();

        $this->persistCvData($application);

        $this->hasGenerated = $application->hasGeneratedCv();
        $this->previewVersion++;
        $this->refreshPdfPageCount();
        $this->fitWarning = false;
        $this->successMessage = 'CV saved and preview refreshed.';
        $this->errorMessage = null;
    }

    /**
     * Merge the editable CV content and layout style into generated_cv_data while
     * preserving any extra keys already stored on the application.
     */
    private function persistCvData(JobApplication $application): void
    {
        $existing = is_array($application->generated_cv_data) ? $application->generated_cv_data : [];
        $education = $this->normalizeEducation($this->education);
        $certifications = $this->normalizeCertifications($this->certifications);
        $normalizedStyle = $this->normalizeStyle($this->style);

        $application->generated_cv_data = array_merge($existing, [
            'headline' => trim($this->cvHeadline),
            'summary' => trim($this->cvSummary),
            'matched_skills' => $this->normalizeStringList($this->cvSkills),
            'tailored_experiences' => $this->serializeExperiences(),
            'relevant_projects' => $this->serializeProjects(),
            'education' => $education,
            'certifications' => $certifications,
            'style' => $normalizedStyle,
        ]);

        $application->save();

        if ($this->editingId === null) {
            $this->editingId = $application->id;
        }

        $this->education = $this->withEducationVisibility($education);
        $this->certifications = $this->withCertificationVisibility($certifications);
        $this->style = $normalizedStyle;
    }

    /**
     * Recalculate the exact DomPDF page count for the currently-edited
     * application using the style currently held in the editor state.
     */
    public function refreshPdfPageCount(): void
    {
        if (! $this->editingId) {
            $this->pdfPageCount = null;

            return;
        }

        $application = JobApplication::find($this->editingId);
        if (! $application || ! $application->hasGeneratedCv()) {
            $this->pdfPageCount = null;

            return;
        }

        try {
            $this->pdfPageCount = app(CvStyleService::class)->pageCountForStyle($application, $this->style);
        } catch (\Throwable) {
            $this->pdfPageCount = null;
        }
    }

    /**
     * Iteratively tighten spacing, line height, margins and font size until
     * DomPDF reports exactly one page. Writes the resulting numbers back into
     * the editor so they can still be fine-tuned manually (zero AI calls).
     */
    public function fitToOnePage(): void
    {
        if (! $this->editingId) {
            return;
        }

        $application = JobApplication::findOrFail($this->editingId);
        $this->authorize('update', $application);

        $service = app(CvStyleService::class);
        $result = $service->fitToOnePage($application, $this->style);

        $this->style = $result['style'];
        $this->pdfPageCount = $result['page_count'];
        $this->fitWarning = ! $result['fits'];

        // Persist and refresh preview so the iframe and PDF match the new style.
        $this->persistCvData($application);
        $this->hasGenerated = $application->hasGeneratedCv();
        $this->previewVersion++;
        $this->successMessage = $result['fits']
            ? 'Layout tightened to fit exactly 1 page.'
            : 'Still more than 1 page at the minimum readable size.';
        $this->errorMessage = null;
    }

    /**
     * Reset all layout values (toggles, accent, font and every numeric control)
     * back to the selected template's defaults.
     */
    public function resetStyleToTemplateDefaults(): void
    {
        $this->style = $this->normalizeStyle(
            app(CvStyleService::class)->defaults($this->selectedTemplate),
            $this->selectedTemplate,
        );
        $this->fitWarning = false;

        if ($this->editingId) {
            $application = JobApplication::find($this->editingId);
            if ($application) {
                $this->authorize('update', $application);
                $this->persistCvData($application);
                $this->previewVersion++;
            }
        }

        $this->refreshPdfPageCount();
        $this->successMessage = 'Layout reset to template defaults.';
        $this->errorMessage = null;
    }

    /**
     * Apply a quick preset (convenience shortcut) into the numeric inputs.
     */
    public function applyStylePreset(string $preset): void
    {
        $this->style = $this->normalizeStyle(
            app(CvStyleService::class)->applyPreset($this->style, $preset),
            $this->selectedTemplate,
        );
    }

    public function updatedSelectedTemplate(string $value): void
    {
        $this->switchTemplate($value);
    }

    public function switchTemplate(string $template): void
    {
        if (array_key_exists($template, JobApplication::TEMPLATES)) {
            $this->selectedTemplate = $template;
        }

        // Persist the template on the currently-loaded application so the live
        // preview iframe and PDF download immediately reflect the new selection.
        if ($this->editingId) {
            $application = JobApplication::find($this->editingId);

            if ($application) {
                $this->authorize('update', $application);
                $application->update(['selected_template' => $this->selectedTemplate]);
            }
        }

        $this->previewVersion++;
        $this->refreshPdfPageCount();
    }

    public function updatedStyle(): void
    {
        $this->style = $this->normalizeStyle($this->style);
    }

    public function setStyleDensity(string $density): void
    {
        if (array_key_exists($density, self::DENSITY_OPTIONS)) {
            $this->style['density'] = $density;
        }
    }

    public function setStyleAccent(string $accent): void
    {
        if (array_key_exists($accent, self::ACCENTS)) {
            $this->style['accent'] = $accent;
        }
    }

    public function setStyleFontFamily(string $fontFamily): void
    {
        if (array_key_exists($fontFamily, CvStyleService::FONT_FAMILIES)) {
            $this->style['font_family'] = $fontFamily;
        }
    }

    public function addSkill(): void
    {
        $skill = trim($this->newSkill);

        if ($skill === '') {
            return;
        }

        if (! in_array($skill, $this->cvSkills, true)) {
            $this->cvSkills[] = $skill;
        }

        $this->newSkill = '';
    }

    public function removeSkill(int $index): void
    {
        unset($this->cvSkills[$index]);
        $this->cvSkills = array_values($this->cvSkills);
    }

    public function addExperience(): void
    {
        $this->cvExperiences[] = [
            'role' => '',
            'company' => '',
            'location' => '',
            'period' => '',
            'bullets' => '',
            'visible' => true,
        ];
    }

    public function removeExperience(int $index): void
    {
        unset($this->cvExperiences[$index]);
        $this->cvExperiences = array_values($this->cvExperiences);
    }

    public function addExperienceBullet(int $index): void
    {
        if (! isset($this->cvExperiences[$index])) {
            return;
        }

        $bullets = $this->splitBullets((string) ($this->cvExperiences[$index]['bullets'] ?? ''));
        $bullets[] = '';
        $this->cvExperiences[$index]['bullets'] = implode("\n", $bullets);
    }

    public function removeExperienceBullet(int $index, int $bulletIndex): void
    {
        if (! isset($this->cvExperiences[$index])) {
            return;
        }

        $bullets = $this->splitBullets((string) ($this->cvExperiences[$index]['bullets'] ?? ''));
        unset($bullets[$bulletIndex]);
        $this->cvExperiences[$index]['bullets'] = implode("\n", array_values($bullets));
    }

    public function toggleExperience(int $index): void
    {
        if (! isset($this->cvExperiences[$index])) {
            return;
        }

        $this->cvExperiences[$index]['visible'] = ! (bool) ($this->cvExperiences[$index]['visible'] ?? true);
    }

    public function removeProject(int $index): void
    {
        unset($this->cvProjects[$index]);
        $this->cvProjects = array_values($this->cvProjects);
    }

    public function toggleProject(int $index): void
    {
        if (! isset($this->cvProjects[$index])) {
            return;
        }

        $this->cvProjects[$index]['visible'] = ! (bool) ($this->cvProjects[$index]['visible'] ?? true);
    }

    public function addEducation(): void
    {
        $this->education[] = [
            'degree' => '',
            'institution' => '',
            'location' => '',
            'start_date' => '',
            'end_date' => '',
            'details' => '',
            'visible' => true,
        ];
    }

    public function removeEducation(int $index): void
    {
        unset($this->education[$index]);
        $this->education = array_values($this->education);
    }

    public function toggleEducation(int $index): void
    {
        if (! isset($this->education[$index])) {
            return;
        }

        $this->education[$index]['visible'] = ! filter_var($this->education[$index]['visible'] ?? true, FILTER_VALIDATE_BOOLEAN);
    }

    public function addCertification(): void
    {
        $this->certifications[] = [
            'name' => '',
            'issuer' => '',
            'date' => '',
            'credential_id' => '',
            'visible' => true,
        ];
    }

    public function removeCertification(int $index): void
    {
        unset($this->certifications[$index]);
        $this->certifications = array_values($this->certifications);
    }

    public function toggleCertification(int $index): void
    {
        if (! isset($this->certifications[$index])) {
            return;
        }

        $this->certifications[$index]['visible'] = ! filter_var($this->certifications[$index]['visible'] ?? true, FILTER_VALIDATE_BOOLEAN);
    }

    public function openPreviewModal(): void
    {
        $this->refreshPdfPageCount();
        $this->showPreviewModal = true;
    }

    public function closePreviewModal(): void
    {
        $this->showPreviewModal = false;
    }

    /**
     * Seed the optional education and certification inputs from the portfolio
     * database records when starting a brand-new application.
     */
    public function seedDefaultsFromPortfolio(AiJobTailorService $tailorService): void
    {
        if ($this->editingId !== null) {
            return;
        }

        if ($this->education === []) {
            $this->education = $this->withEducationVisibility($this->normalizeEducation($tailorService->sourceEducation()));
        }

        if ($this->certifications === []) {
            $this->certifications = $this->withCertificationVisibility($this->normalizeCertifications($tailorService->sourceCertifications()));
        }
    }

    public function generate(AiJobTailorService $tailorService): void
    {
        $application = $this->editingId ? JobApplication::findOrFail($this->editingId) : new JobApplication;
        $this->authorize($this->editingId ? 'update' : 'create', $application);

        $this->jobDescription = trim($this->jobDescription);

        $validated = $this->validate();

        $this->errorMessage = null;
        $this->successMessage = null;

        try {
            $result = $tailorService->tailor(
                $validated['companyName'],
                $validated['jobTitle'],
                $validated['jobDescription'],
            );
        } catch (\Throwable $exception) {
            $this->errorMessage = $exception->getMessage();

            return;
        }

        $education = $this->resolveEntries(
            $this->normalizeEducation($this->education),
            $result['education'] ?? [],
            $tailorService->sourceEducation(),
            'degree',
        );

        $certifications = $this->resolveEntries(
            $this->normalizeCertifications($this->certifications),
            $result['certifications'] ?? [],
            $tailorService->sourceCertifications(),
            'name',
        );

        $this->loadCvEditorStateFromData([
            'headline' => $result['headline'] ?? '',
            'summary' => $result['summary'] ?? '',
            'matched_skills' => $this->normalizeStringList($result['matched_skills'] ?? []),
            'tailored_experiences' => $result['tailored_experiences'] ?? [],
            'relevant_projects' => $result['relevant_projects'] ?? [],
            'education' => $education,
            'certifications' => $certifications,
            'style' => $this->normalizeStyle($this->style),
        ]);

        $cvData = [
            'headline' => trim($this->cvHeadline),
            'summary' => trim($this->cvSummary),
            'matched_skills' => $this->cvSkills,
            'tailored_experiences' => $this->serializeExperiences(),
            'relevant_projects' => $this->serializeProjects(),
            'education' => $education,
            'certifications' => $certifications,
            'style' => $this->normalizeStyle($this->style),
        ];

        $application->fill([
            'company_name' => $validated['companyName'],
            'job_title' => $validated['jobTitle'],
            'job_description' => $validated['jobDescription'],
            'selected_template' => $this->selectedTemplate,
            'generated_cv_data' => $cvData,
            'cover_letter' => $result['cover_letter'] ?? '',
            'company_summary' => $result['company_summary'] ?? null,
            'status' => $application->status ?: $this->status,
        ]);
        $application->save();

        $this->editingId = $application->id;
        $this->coverLetter = (string) ($result['cover_letter'] ?? '');
        $this->companySummary = (string) ($result['company_summary'] ?? '');
        $this->hasGenerated = true;
        $this->loadCvEditorState($application);
        $this->previewVersion++;
        $this->successMessage = 'Tailored CV and cover letter generated.';
    }

    public function updateStatus(int $id, string $status): void
    {
        if (! array_key_exists($status, JobApplication::STATUSES)) {
            return;
        }

        $application = JobApplication::findOrFail($id);
        $this->authorize('update', $application);

        $application->update(['status' => $status]);

        if ($this->editingId === $id) {
            $this->status = $status;
        }
    }

    public function delete(int $id): void
    {
        $application = JobApplication::findOrFail($id);
        $this->authorize('delete', $application);
        $application->delete();

        if ($this->editingId === $id) {
            $this->resetForm();
        }

        $this->successMessage = 'Application deleted.';
        $this->errorMessage = null;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    /**
     * Recompute the last saved application's local match against the current
     * job description (called on save so results are portable).
     */
    public function refreshLocalMatch(): void
    {
        $this->matchResult = app(LocalMatchScoreService::class)->score($this->jobDescription);
    }

    /**
     * Load every editable CV field of the given application into the editor.
     */
    private function loadCvEditorState(JobApplication $application): void
    {
        $this->loadCvEditorStateFromData(is_array($application->generated_cv_data) ? $application->generated_cv_data : []);
    }

    /**
     * @param  array<string, mixed>  $cvData
     */
    private function loadCvEditorStateFromData(array $cvData): void
    {
        $this->cvHeadline = trim((string) ($cvData['headline'] ?? ''));
        $this->cvSummary = trim((string) ($cvData['summary'] ?? ''));
        $this->cvSkills = $this->normalizeStringList($cvData['matched_skills'] ?? []);
        $this->newSkill = '';
        $this->cvExperiences = $this->normalizeExperiences($cvData['tailored_experiences'] ?? []);
        $this->cvProjects = $this->normalizeProjects($cvData['relevant_projects'] ?? []);
        $this->education = $this->withEducationVisibility($this->normalizeEducation($cvData['education'] ?? []));
        $this->certifications = $this->withCertificationVisibility($this->normalizeCertifications($cvData['certifications'] ?? []));
        $this->style = $this->normalizeStyle(is_array($cvData['style'] ?? null) ? $cvData['style'] : []);
    }

    private function resetForm(): void
    {
        $this->reset([
            'editingId', 'companyName', 'jobTitle', 'jobDescription', 'selectedTemplate',
            'coverLetter', 'status', 'companySummary', 'hasGenerated', 'successMessage', 'errorMessage',
            'cvHeadline', 'cvSummary', 'cvSkills', 'newSkill', 'cvExperiences', 'cvProjects',
            'editorTab', 'showPreviewModal',
        ]);
        $this->education = [];
        $this->certifications = [];
        $this->selectedTemplate = 'ats-classic';
        $this->style = $this->defaultStyle();
        $this->status = 'saved';
        $this->showForm = false;
        $this->fitWarning = false;
        $this->pdfPageCount = null;
        $this->resetValidation();
        $this->refreshLocalMatch();
    }

    /**
     * Validate the CV editor inputs (zero AI calls).
     */
    private function validatedCvEditor(): void
    {
        $this->validate([
            'cvHeadline' => ['nullable', 'string', 'max:255'],
            'cvSummary' => ['nullable', 'string', 'max:5000'],
            'cvSkills' => ['array'],
            'cvSkills.*' => ['nullable', 'string', 'max:120'],
            'cvExperiences' => ['array'],
            'cvExperiences.*.role' => ['nullable', 'string', 'max:255'],
            'cvExperiences.*.company' => ['nullable', 'string', 'max:255'],
            'cvExperiences.*.location' => ['nullable', 'string', 'max:255'],
            'cvExperiences.*.period' => ['nullable', 'string', 'max:255'],
            'cvExperiences.*.bullets' => ['nullable', 'string'],
            'cvExperiences.*.visible' => ['boolean'],
            'cvProjects' => ['array'],
            'cvProjects.*.title' => ['nullable', 'string', 'max:255'],
            'cvProjects.*.summary' => ['nullable', 'string', 'max:2000'],
            'cvProjects.*.tech_stack' => ['nullable', 'string', 'max:500'],
            'cvProjects.*.live_demo_url' => ['nullable', 'string', 'max:500'],
            'cvProjects.*.github_url' => ['nullable', 'string', 'max:500'],
            'cvProjects.*.visible' => ['boolean'],
            'education' => ['array'],
            'education.*.degree' => ['nullable', 'string', 'max:255'],
            'education.*.institution' => ['nullable', 'string', 'max:255'],
            'education.*.location' => ['nullable', 'string', 'max:255'],
            'education.*.start_date' => ['nullable', 'string', 'max:60'],
            'education.*.end_date' => ['nullable', 'string', 'max:60'],
            'education.*.details' => ['nullable', 'string', 'max:2000'],
            'education.*.visible' => ['boolean'],
            'certifications' => ['array'],
            'certifications.*.name' => ['nullable', 'string', 'max:255'],
            'certifications.*.issuer' => ['nullable', 'string', 'max:255'],
            'certifications.*.date' => ['nullable', 'string', 'max:60'],
            'certifications.*.credential_id' => ['nullable', 'string', 'max:500'],
            'certifications.*.visible' => ['boolean'],
            'style.section_projects' => ['boolean'],
            'style.section_education' => ['boolean'],
            'style.section_certifications' => ['boolean'],
            'style.density' => ['in:'.implode(',', array_keys(self::DENSITY_OPTIONS))],
            'style.accent' => ['in:'.implode(',', array_keys(self::ACCENTS))],
            'style.font_family' => ['in:'.implode(',', array_keys(CvStyleService::FONT_FAMILIES))],
            'style.body_font_size' => ['numeric', 'between:'.CvStyleService::NUMERIC['body_font_size']['min'].','.CvStyleService::NUMERIC['body_font_size']['max']],
            'style.name_size' => ['numeric', 'between:'.CvStyleService::NUMERIC['name_size']['min'].','.CvStyleService::NUMERIC['name_size']['max']],
            'style.title_size' => ['numeric', 'between:'.CvStyleService::NUMERIC['title_size']['min'].','.CvStyleService::NUMERIC['title_size']['max']],
            'style.section_title_size' => ['numeric', 'between:'.CvStyleService::NUMERIC['section_title_size']['min'].','.CvStyleService::NUMERIC['section_title_size']['max']],
            'style.line_height' => ['numeric', 'between:'.CvStyleService::NUMERIC['line_height']['min'].','.CvStyleService::NUMERIC['line_height']['max']],
            'style.margin_top' => ['numeric', 'between:'.CvStyleService::NUMERIC['margin_top']['min'].','.CvStyleService::NUMERIC['margin_top']['max']],
            'style.margin_bottom' => ['numeric', 'between:'.CvStyleService::NUMERIC['margin_bottom']['min'].','.CvStyleService::NUMERIC['margin_bottom']['max']],
            'style.margin_left' => ['numeric', 'between:'.CvStyleService::NUMERIC['margin_left']['min'].','.CvStyleService::NUMERIC['margin_left']['max']],
            'style.margin_right' => ['numeric', 'between:'.CvStyleService::NUMERIC['margin_right']['min'].','.CvStyleService::NUMERIC['margin_right']['max']],
            'style.header_gap' => ['numeric', 'between:'.CvStyleService::NUMERIC['header_gap']['min'].','.CvStyleService::NUMERIC['header_gap']['max']],
            'style.section_gap' => ['numeric', 'between:'.CvStyleService::NUMERIC['section_gap']['min'].','.CvStyleService::NUMERIC['section_gap']['max']],
            'style.entry_gap' => ['numeric', 'between:'.CvStyleService::NUMERIC['entry_gap']['min'].','.CvStyleService::NUMERIC['entry_gap']['max']],
            'style.bullet_gap' => ['numeric', 'between:'.CvStyleService::NUMERIC['bullet_gap']['min'].','.CvStyleService::NUMERIC['bullet_gap']['max']],
            'style.bullet_indent' => ['numeric', 'between:'.CvStyleService::NUMERIC['bullet_indent']['min'].','.CvStyleService::NUMERIC['bullet_indent']['max']],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultStyle(): array
    {
        return app(CvStyleService::class)->defaults($this->selectedTemplate);
    }

    /**
     * Normalize style options so older saved CVs keep rendering identically.
     *
     * @param  array<string, mixed>  $style
     * @return array<string, mixed>
     */
    private function normalizeStyle(array $style, ?string $template = null): array
    {
        return app(CvStyleService::class)->normalize($style, $template ?? $this->selectedTemplate);
    }

    /**
     * @return array<int, string>
     */
    private function normalizeStringList(mixed $values): array
    {
        if (! is_array($values)) {
            return [];
        }

        $normalized = [];
        foreach ($values as $value) {
            if (is_string($value) && trim($value) !== '') {
                $normalized[] = trim($value);
            } elseif (is_array($value) && isset($value['name']) && is_string($value['name'])) {
                $normalized[] = trim($value['name']);
            }
        }

        return array_values(array_unique($normalized));
    }

    /**
     * Normalize experience entries for the editor.
     *
     * @return array<int, array<string, mixed>>
     */
    private function normalizeExperiences(mixed $entries): array
    {
        if (! is_array($entries)) {
            return [];
        }

        $normalized = [];

        foreach ($entries as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $role = trim((string) ($entry['role'] ?? ''));
            $company = trim((string) ($entry['company'] ?? ''));

            if ($role === '' && $company === '') {
                continue;
            }

            $normalized[] = [
                'role' => $role,
                'company' => $company,
                'location' => trim((string) ($entry['location'] ?? '')),
                'period' => trim((string) ($entry['period'] ?? '')),
                'bullets' => implode("\n", $this->normalizeBullets($entry['bullets'] ?? [])),
                'visible' => filter_var($entry['visible'] ?? true, FILTER_VALIDATE_BOOLEAN),
            ];
        }

        return $normalized;
    }

    /**
     * Convert editor experience rows back into the persisted CV shape.
     *
     * @return array<int, array<string, mixed>>
     */
    private function serializeExperiences(): array
    {
        $serialized = [];

        foreach ($this->cvExperiences as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $role = trim((string) ($entry['role'] ?? ''));
            $company = trim((string) ($entry['company'] ?? ''));

            if ($role === '' && $company === '') {
                continue;
            }

            $serialized[] = [
                'role' => $role,
                'company' => $company,
                'location' => trim((string) ($entry['location'] ?? '')),
                'period' => trim((string) ($entry['period'] ?? '')),
                'bullets' => $this->splitBullets((string) ($entry['bullets'] ?? '')),
                'visible' => filter_var($entry['visible'] ?? true, FILTER_VALIDATE_BOOLEAN),
            ];
        }

        return $serialized;
    }

    /**
     * `$entry['bullets']` is a newline-separated string in the editor but a
     * plain list when stored, so accept both.
     *
     * @return array<int, string>
     */
    private function splitBullets(string $value): array
    {
        return $this->normalizeBullets(preg_split('/\r\n|\r|\n/', $value) ?: []);
    }

    /**
     * @return array<int, string>
     */
    private function normalizeBullets(mixed $bullets): array
    {
        if (is_string($bullets)) {
            $bullets = preg_split('/\r\n|\r|\n/', $bullets) ?: [];
        }

        if (! is_array($bullets)) {
            return [];
        }

        $normalized = [];
        foreach ($bullets as $bullet) {
            if (! is_scalar($bullet)) {
                continue;
            }

            $text = trim(str_replace(["\r\n", "\r", "\n"], ' ', (string) $bullet));

            if ($text !== '') {
                $normalized[] = $text;
            }
        }

        return $normalized;
    }

    /**
     * Normalize project entries for the editor, resolving the live demo and
     * GitHub URLs from the Project model when the stored CV lacks them.
     *
     * @return array<int, array<string, mixed>>
     */
    private function normalizeProjects(mixed $entries): array
    {
        if (! is_array($entries)) {
            return [];
        }

        /** @var array<string, Project> $projectsByTitle */
        $projectsByTitle = Project::query()->get()
            ->keyBy(fn (Project $project): string => mb_strtolower(trim((string) $project->title)));

        $normalized = [];

        foreach ($entries as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $title = trim((string) ($entry['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $project = $projectsByTitle->get(mb_strtolower($title));

            $liveDemo = trim((string) ($entry['live_demo_url'] ?? ''));
            $github = trim((string) ($entry['github_url'] ?? ''));

            $normalized[] = [
                'title' => $title,
                'summary' => trim((string) ($entry['summary'] ?? '')),
                'tech_stack' => implode(', ', $this->normalizeStringList($entry['tech_stack'] ?? [])),
                'live_demo_url' => $liveDemo !== '' ? $liveDemo : trim((string) ($project?->live_demo_url ?? '')),
                'github_url' => $github !== '' ? $github : trim((string) ($project?->github_url ?? '')),
                'visible' => filter_var($entry['visible'] ?? true, FILTER_VALIDATE_BOOLEAN),
            ];
        }

        return $normalized;
    }

    /**
     * Convert editor project rows back into the persisted CV shape.
     *
     * @return array<int, array<string, mixed>>
     */
    private function serializeProjects(): array
    {
        $serialized = [];

        foreach ($this->cvProjects as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $title = trim((string) ($entry['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $techStack = is_array($entry['tech_stack'] ?? null)
                ? $entry['tech_stack']
                : explode(',', (string) ($entry['tech_stack'] ?? ''));

            $serialized[] = [
                'title' => $title,
                'summary' => trim((string) ($entry['summary'] ?? '')),
                'tech_stack' => $this->normalizeStringList($techStack),
                'live_demo_url' => trim((string) ($entry['live_demo_url'] ?? '')),
                'github_url' => trim((string) ($entry['github_url'] ?? '')),
                'visible' => filter_var($entry['visible'] ?? true, FILTER_VALIDATE_BOOLEAN),
            ];
        }

        return $serialized;
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function normalizeEducation(mixed $entries): array
    {
        if (! is_array($entries)) {
            return [];
        }

        $normalized = [];

        foreach ($entries as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $degree = trim((string) ($entry['degree'] ?? ''));
            $institution = trim((string) ($entry['institution'] ?? ''));

            if ($degree === '' && $institution === '') {
                continue;
            }

            $normalized[] = [
                'degree' => $degree,
                'institution' => $institution,
                'location' => trim((string) ($entry['location'] ?? '')),
                'start_date' => trim((string) ($entry['start_date'] ?? '')),
                'end_date' => trim((string) ($entry['end_date'] ?? '')),
                'details' => trim((string) ($entry['details'] ?? '')),
            ];
        }

        return $normalized;
    }

    /**
     * @param  array<int, array<string, string>>  $entries
     * @return array<int, array<string, string|bool>>
     */
    private function withEducationVisibility(array $entries): array
    {
        return array_map(static fn (array $entry): array => array_merge($entry, [
            'visible' => (bool) ($entry['visible'] ?? true),
        ]), $entries);
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function normalizeCertifications(mixed $entries): array
    {
        if (! is_array($entries)) {
            return [];
        }

        $normalized = [];

        foreach ($entries as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $name = trim((string) ($entry['name'] ?? ''));
            $issuer = trim((string) ($entry['issuer'] ?? ''));

            if ($name === '' && $issuer === '') {
                continue;
            }

            $credential = $entry['credential_id'] ?? ($entry['url'] ?? '');

            $normalized[] = [
                'name' => $name,
                'issuer' => $issuer,
                'date' => trim((string) ($entry['date'] ?? '')),
                'credential_id' => is_string($credential) ? trim($credential) : '',
            ];
        }

        return $normalized;
    }

    /**
     * @param  array<int, array<string, string>>  $entries
     * @return array<int, array<string, string|bool>>
     */
    private function withCertificationVisibility(array $entries): array
    {
        return array_map(static fn (array $entry): array => array_merge($entry, [
            'visible' => (bool) ($entry['visible'] ?? true),
        ]), $entries);
    }

    /**
     * Choose which education/certification records to persist:
     * manual inputs win, then AI output, then database defaults.
     *
     * @param  array<int, array<string, string>>  $manual
     * @return array<int, array<string, mixed>>
     */
    private function resolveEntries(array $manual, mixed $aiEntries, array $sourceEntries, string $titleKey): array
    {
        if ($manual !== []) {
            return $manual;
        }

        if (is_array($aiEntries) && $aiEntries !== []) {
            $filtered = array_values(array_filter($aiEntries, fn (mixed $entry): bool => is_array($entry) && trim((string) ($entry[$titleKey] ?? '')) !== ''));

            if ($filtered !== []) {
                return $filtered;
            }
        }

        return $sourceEntries;
    }

    public function render(): View
    {
        $applications = JobApplication::query()->latestFirst()->get();

        $currentApplication = null;
        if ($this->editingId) {
            $currentApplication = JobApplication::find($this->editingId);
        }

        return view('livewire.admin.job-applications-manager', [
            'applications' => $applications,
            'templates' => JobApplication::TEMPLATES,
            'statuses' => JobApplication::STATUSES,
            'accents' => self::ACCENTS,
            'presets' => CvStyleService::PRESETS,
            'numericControls' => CvStyleService::NUMERIC,
            'fontFamilies' => CvStyleService::FONT_FAMILIES,
            'sectionToggles' => self::SECTION_TOGGLES,
            'previewApplication' => $currentApplication,
            'previewUrl' => $currentApplication
                ? route('admin.job-applications.preview', [
                    'jobApplication' => $currentApplication,
                    'v' => $this->previewVersion,
                ])
                : null,
            'pdfUrl' => $currentApplication
                ? route('admin.job-applications.pdf', [
                    'jobApplication' => $currentApplication,
                    'v' => $this->previewVersion,
                ])
                : null,
        ]);
    }
}
