<?php

declare(strict_types=1);

namespace App\Services;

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
employers, dates, degrees, or technologies the candidate does not have.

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
  "company_summary": "2-3 sentence neutral summary of the company/role extracted from the job post",
  "cover_letter": "a ready-to-send cover letter / application email body, 200-300 words, professional tone, mentioning the company and role"
}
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

        return $this->parseJson($content);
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
            return ['profile' => null, 'skills' => [], 'experiences' => [], 'projects' => [], 'educations' => []];
        }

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
            'educations' => $profile->educations->map(fn ($education): array => [
                'degree' => $education->degree,
                'institution' => $education->institution,
                'period' => $education->period_label,
                'type' => $education->type->value ?? null,
            ])->values()->all(),
        ];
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
