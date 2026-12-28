<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\EducationType;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Skill;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class AiJobTailorService
{
    /**
     * Call the configured AI provider to tailor the developer's portfolio to
     * a job post. Returns the parsed JSON payload from the model.
     *
     * Education and certifications are never left to the model's discretion:
     * the real database records are always re-attached after parsing so the
     * generated CV can never invent, drop or alter them.
     *
     * @return array<string, mixed>
     *
     * @throws RuntimeException when the provider is not configured or fails.
     */
    public function tailor(string $companyName, string $jobTitle, string $jobDescription): array
    {
        $apiKey = (string) config('ai.api_key');

        if (trim($apiKey) === '') {
            throw new RuntimeException('AI_API_KEY is not configured. Add it to your .env file to generate tailored CVs.');
        }

        $portfolio = $this->portfolioPayload();

        $systemPrompt = <<<'PROMPT'
You are an expert ATS (Applicant Tracking System) resume writer and career coach.
You receive a candidate's portfolio data (JSON) and a target job description.
Tailor the candidate's real experience to the job WITHOUT inventing any facts,
employers, dates, degrees, certifications or technologies the candidate does not have.

Respond with STRICT JSON only (no markdown, no code fences) using exactly this shape:
{
  "headline": "short professional headline tailored to the role",
  "summary": "3-4 sentence professional summary tailored to the role",
  "matched_skills": ["skill names most relevant to the role, ordered by relevance"],
  "tailored_experiences": [
    {
      "role": "existing role title",
      "company": "existing company",
      "location": "existing location or empty",
      "period": "existing period label",
      "bullets": ["rephrased achievement bullets emphasising relevance to the role"]
    }
  ],
  "relevant_projects": [
    {
      "title": "existing project title",
      "summary": "1-2 sentence description emphasising relevance",
      "tech_stack": ["technologies used"]
    }
  ],
  "education": [
    {
      "degree": "existing degree title, copied verbatim",
      "institution": "existing institution, copied verbatim",
      "location": "existing location or empty",
      "start_date": "existing start date or empty",
      "end_date": "existing end date or period label, copied verbatim",
      "details": "existing details or null"
    }
  ],
  "certifications": [
    {
      "name": "existing certificate name, copied verbatim",
      "issuer": "existing issuing organisation, copied verbatim",
      "date": "existing issue date or period label, copied verbatim",
      "credential_id": "existing credential id or url, or null"
    }
  ],
  "company_summary": "2-3 sentence neutral summary of the company/role extracted from the job post",
  "cover_letter": "a ready-to-send cover letter / application email body, 200-300 words, professional tone, mentioning the company and role"
}

HARD RULES for "education" and "certifications":
- Copy the degree titles, institutions, certificate names, issuers, dates and credential details EXACTLY from the portfolio data.
- NEVER invent, add, drop, rewrite or alter any degree, institution, certificate name, issuer or date.
- Include every education entry and every certification present in the portfolio data.
- You may ONLY reorder the certifications by relevance to the job description.
- If the portfolio data has no education or no certifications, return an empty array for that key.
PROMPT;

        $userPrompt = json_encode([
            'company_name' => $companyName,
            'job_title' => $jobTitle,
            'job_description' => $jobDescription,
            'portfolio' => $portfolio,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $baseUrl = rtrim((string) config('ai.base_url', 'https://api.openai.com/v1'), '/');
        $endpoint = Str::endsWith($baseUrl, '/chat/completions') ? $baseUrl : "{$baseUrl}/chat/completions";

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->timeout((int) config('ai.timeout', 90))
                ->post($endpoint, [
                    'model' => (string) config('ai.model', 'gpt-4o-mini'),
                    'temperature' => 0.4,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                ]);
        } catch (\Throwable $exception) {
            throw new RuntimeException('Could not reach the AI provider: '.$exception->getMessage(), previous: $exception);
        }

        if ($response->failed()) {
            $detail = $response->json('error.message') ?? Str::limit($response->body(), 300);

            throw new RuntimeException("AI provider returned HTTP {$response->status()}: {$detail}");
        }

        $content = $response->json('choices.0.message.content');

        if (! is_string($content) || trim($content) === '') {
            throw new RuntimeException('The AI provider returned an empty response.');
        }

        $parsed = $this->parseJson($content);

        return $this->mergeSourceEducationAndCertifications($parsed);
    }

    /**
     * Read-only snapshot of the developer's portfolio data.
     *
     * @return array<string, mixed>
     */
    public function portfolioPayload(): array
    {
        $profile = Profile::query()->with(['skills', 'experiences', 'projects', 'educations'])->first();

        if ($profile === null) {
            return [
                'profile' => null,
                'skills' => [],
                'experiences' => [],
                'projects' => [],
                'educations' => [],
                'education' => [],
                'certifications' => [],
            ];
        }

        $educations = $profile->educations->sortBy(fn (Education $education): array => [
            (int) $education->sort_order,
            (int) $education->id,
        ])->values();

        $degrees = $educations->filter(fn (Education $education): bool => $education->type !== EducationType::Certification);
        $certifications = $educations->filter(fn (Education $education): bool => $education->type === EducationType::Certification);

        return [
            'profile' => [
                'full_name' => $profile->full_name,
                'headline' => $profile->headline,
                'bio' => $profile->bio,
                'location' => $profile->location,
                'email' => $profile->email,
                'phone' => $profile->phone,
                'github_url' => $profile->github_url,
                'linkedin_url' => $profile->linkedin_url,
            ],
            'skills' => $profile->skills->map(fn (Skill $skill): array => [
                'name' => $skill->name,
                'category' => $skill->category,
                'proficiency' => $skill->proficiency,
            ])->values()->all(),
            'experiences' => $profile->experiences->map(fn (Experience $experience): array => [
                'role' => $experience->role,
                'company' => $experience->company,
                'location' => $experience->location,
                'period' => $experience->periodLabel(),
                'highlights' => $experience->highlights ?? [],
            ])->values()->all(),
            'projects' => $profile->projects->map(fn (Project $project): array => [
                'title' => $project->title,
                'category' => $project->category,
                'summary' => $project->short_summary,
                'tech_stack' => $project->tech_stack ?? [],
            ])->values()->all(),
            'education' => $degrees->map(fn (Education $education): array => $this->educationEntry($education))->values()->all(),
            'certifications' => $certifications->map(fn (Education $education): array => $this->certificationEntry($education))->values()->all(),
            'educations' => $educations->map(fn (Education $education): array => [
                'degree' => $education->degree,
                'institution' => $education->institution,
                'period' => $education->period_label,
                'details' => $education->details,
                'type' => $education->type->value,
            ])->values()->all(),
        ];
    }

    /**
     * Normalized education records sourced from the database (never from the AI).
     *
     * @return array<int, array<string, mixed>>
     */
    public function sourceEducation(): array
    {
        $educations = Profile::query()
            ->first()
            ?->educations()
            ->get()
            ->filter(fn (Education $education): bool => $education->type !== EducationType::Certification)
            ->sortBy(fn (Education $education): array => [(int) $education->sort_order, (int) $education->id])
            ->values() ?? collect();

        return $educations
            ->map(fn (Education $education): array => $this->educationEntry($education))
            ->values()
            ->all();
    }

    /**
     * Normalized certification records sourced from the database (never from the AI).
     *
     * @return array<int, array<string, mixed>>
     */
    public function sourceCertifications(): array
    {
        $certifications = Profile::query()
            ->first()
            ?->educations()
            ->get()
            ->filter(fn (Education $education): bool => $education->type === EducationType::Certification)
            ->sortBy(fn (Education $education): array => [(int) $education->sort_order, (int) $education->id])
            ->values() ?? collect();

        return $certifications
            ->map(fn (Education $education): array => $this->certificationEntry($education))
            ->values()
            ->all();
    }

    /**
     * Guarantee that the AI payload contains the real education and
     * certification records. If the model omitted or emptied either section
     * while source records exist, the database records are injected verbatim.
     * If the model did return entries, they are matched back to source records
     * (verbatim fields) and ordered the way the model ranked them, with any
     * AI-invented or dropped records corrected.
     *
     * @param  array<string, mixed>  $parsed
     * @return array<string, mixed>
     */
    public function mergeSourceEducationAndCertifications(array $parsed): array
    {
        $sourceEducation = $this->sourceEducation();
        $sourceCertifications = $this->sourceCertifications();

        $parsed['education'] = $this->reconcile($parsed['education'] ?? null, $sourceEducation, 'degree');
        $parsed['certifications'] = $this->reconcile($parsed['certifications'] ?? null, $sourceCertifications, 'name');

        return $parsed;
    }

    /**
     * @param  array<int, array<string, mixed>>  $source
     * @return array<int, array<string, mixed>>
     */
    private function reconcile(mixed $aiEntries, array $source, string $titleKey): array
    {
        if ($source === []) {
            // Without source records, never show AI-invented entries.
            return [];
        }

        if (! is_array($aiEntries) || $aiEntries === []) {
            return $source;
        }

        $used = [];
        $ordered = [];

        foreach ($aiEntries as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $title = trim((string) ($entry[$titleKey] ?? ''));
            if ($title === '') {
                continue;
            }

            $index = $this->findMatchingSourceIndex($source, $title, $used);

            if ($index === null) {
                // Invented or altered entry: ignore it.
                continue;
            }

            $used[$index] = true;
            $ordered[] = $source[$index];
        }

        // Append any source record the model accidentally dropped.
        foreach ($source as $index => $record) {
            if (! isset($used[$index])) {
                $ordered[] = $record;
            }
        }

        return $ordered;
    }

    /**
     * @param  array<int, array<string, mixed>>  $source
     * @param  array<int, true>  $used
     */
    private function findMatchingSourceIndex(array $source, string $title, array $used): ?int
    {
        $needle = Str::lower($title);

        foreach ($source as $index => $record) {
            if (isset($used[$index])) {
                continue;
            }

            $candidate = Str::lower(trim((string) ($record['degree'] ?? $record['name'] ?? '')));

            if ($candidate !== '' && ($candidate === $needle || str_contains($candidate, $needle) || str_contains($needle, $candidate))) {
                return $index;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function educationEntry(Education $education): array
    {
        $period = trim((string) $education->period_label);
        [$start, $end] = $this->splitPeriod($period);

        return [
            'degree' => (string) $education->degree,
            'institution' => (string) $education->institution,
            'location' => null,
            'start_date' => $start,
            'end_date' => $end,
            'details' => $education->details !== null && trim((string) $education->details) !== '' ? (string) $education->details : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function certificationEntry(Education $education): array
    {
        return [
            'name' => (string) $education->degree,
            'issuer' => (string) $education->institution,
            'date' => trim((string) $education->period_label),
            'credential_id' => null,
        ];
    }

    /**
     * Split a free-form period label ("Sep 2019 – Dec 2021", "2022") into
     * start and end labels without inventing any values.
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function splitPeriod(string $period): array
    {
        if ($period === '') {
            return [null, null];
        }

        $parts = preg_split('/\s+[–—\-]\s+|\s+to\s+/u', $period) ?: [];

        if (count($parts) >= 2) {
            $start = trim($parts[0]);
            $end = trim($parts[1]);

            return [$start !== '' ? $start : null, $end !== '' ? $end : null];
        }

        return [$period, $period];
    }

    /**
     * Decode the model output, tolerating accidental markdown fences.
     *
     * @return array<string, mixed>
     */
    private function parseJson(string $content): array
    {
        $cleaned = trim($content);
        $cleaned = (string) preg_replace('/^```(?:json)?\s*/i', '', $cleaned);
        $cleaned = (string) preg_replace('/\s*```$/', '', $cleaned);

        $decoded = json_decode($cleaned, true);

        if (! is_array($decoded)) {
            $start = strpos($cleaned, '{');
            $end = strrpos($cleaned, '}');

            if ($start !== false && $end !== false && $end > $start) {
                $decoded = json_decode(substr($cleaned, $start, $end - $start + 1), true);
            }
        }

        if (! is_array($decoded)) {
            throw new RuntimeException('The AI response was not valid JSON. Please try again.');
        }

        return $decoded;
    }
}
