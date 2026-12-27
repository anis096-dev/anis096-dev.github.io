<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Experience;
use App\Models\Project;
use App\Models\Skill;
use Illuminate\Support\Str;

/**
 * Zero-cost, zero-API local keyword matcher. Scores a job description against
 * the skills/projects/experiences stored in the database so the admin can
 * decide whether tailoring is worth spending AI tokens on.
 */
class LocalMatchScoreService
{
    /**
     * Common resume/job words that carry no signal for matching.
     */
    private const STOPWORDS = [
        'the', 'and', 'for', 'with', 'that', 'this', 'from', 'your', 'you', 'our', 'are', 'will',
        'have', 'has', 'can', 'all', 'any', 'not', 'but', 'was', 'were', 'they', 'them', 'their',
        'into', 'over', 'more', 'than', 'must', 'should', 'would', 'could', 'about', 'across',
        'also', 'such', 'using', 'used', 'use', 'work', 'works', 'working', 'team', 'teams',
        'role', 'job', 'position', 'company', 'candidate', 'candidates', 'experience', 'years',
        'year', 'strong', 'good', 'ability', 'skills', 'skill', 'knowledge', 'including',
        'etc', 'via', 'per', 'within', 'well', 'new', 'who', 'what', 'when', 'where', 'how',
        'need', 'needs', 'plus', 'bonus', 'preferred', 'required', 'requirements', 'responsibilities',
        'apply', 'application', 'looking', 'join', 'help', 'make', 'like', 'other', 'same',
        'is', 'it', 'to', 'in', 'on', 'of', 'at', 'as', 'by', 'or', 'an', 'be', 'do', 'if', 'so',
        'up', 'out', 'we', 'us', 'he', 'she', 'its', 'our', 'who', 'may', 'get', 'set', 'see',
        'senior', 'junior', 'lead', 'head', 'staff', 'principal', 'developer', 'engineer',
        'engineers', 'developer', 'developers', 'specialist', 'manager', 'analyst', 'consultant',
        'designer', 'architect', 'full', 'stack', 'fullstack', 'backend', 'frontend', 'software',
        'application', 'applications', 'systems', 'solutions', 'services', 'service', 'product',
        'products', 'platform', 'project', 'projects', 'business', 'technical', 'technology',
        'technologies', 'digital', 'data', 'modern', 'best', 'practices', 'high', 'quality',
        'large', 'small', 'multiple', 'various', 'strong', 'excellent', 'great', 'solid',
        'deep', 'proven', 'hands', 'hand', 'least', 'well', 'able', 'etc', 'including', 'such',
        'e', 'g', 'i', 'ie', 'eg',
    ];

    /**
     * @return array{
     *     score: int,
     *     matched_skills: array<int, string>,
     *     missing_skills: array<int, string>,
     *     detected_keywords: array<int, string>,
     *     has_data: bool
     * }
     */
    public function score(string $jobDescription): array
    {
        $jobDescription = trim($jobDescription);

        $skills = Skill::query()->pluck('name')->map(fn ($name): string => trim((string) $name))->filter()->all();
        $projects = Project::query()->get(['title', 'short_summary', 'tech_stack']);
        $experiences = Experience::query()->get(['role', 'company', 'highlights']);

        $hasData = $skills !== [] || $projects->isNotEmpty() || $experiences->isNotEmpty();

        if ($jobDescription === '' || ! $hasData) {
            return [
                'score' => 0,
                'matched_skills' => [],
                'missing_skills' => [],
                'detected_keywords' => [],
                'has_data' => $hasData,
            ];
        }

        $haystack = $this->haystack($jobDescription);

        // 1. Match the developer's own skills against the description.
        $matchedSkills = [];
        foreach ($skills as $skill) {
            if ($skill !== '' && $this->contains($haystack, $skill)) {
                $matchedSkills[] = $skill;
            }
        }
        $matchedSkills = array_values(array_unique($matchedSkills));

        // 2. Extract meaningful keywords from the job description.
        $keywords = $this->extractKeywords($jobDescription);

        // 3. Build a corpus of everything the developer knows (skills + projects + experiences).
        $candidateCorpus = $this->candidateCorpus($skills, $projects, $experiences);

        $matchedKeywords = [];
        $missingKeywords = [];
        foreach ($keywords as $keyword) {
            if ($this->contains($candidateCorpus, $keyword)) {
                $matchedKeywords[] = $keyword;
            } else {
                $missingKeywords[] = $keyword;
            }
        }

        // 4. Matched skills = the developer's listed skills that appear in the job
        //    description, plus any extracted keywords found in their wider corpus
        //    (projects & experiences) that weren't already covered. Preserve the
        //    original casing of known skills when a case-insensitive duplicate exists.
        $matchedLower = array_map(fn (string $value): string => Str::lower($value), $matchedSkills);
        $notableSkills = array_values(array_filter($skills, fn (string $skill): bool => ! $this->isStopword($skill)));
        $skillNameByLower = [];
        foreach ($skills as $skill) {
            $skillNameByLower[Str::lower($skill)] = $skill;
        }
        foreach ($matchedKeywords as $keyword) {
            $lower = Str::lower($keyword);
            if (in_array($lower, $matchedLower, true)) {
                continue;
            }
            $matchedSkills[] = $skillNameByLower[$lower] ?? $keyword;
            $matchedLower[] = $lower;
        }

        // 5. Score: keyword coverage against the candidate's wider corpus, boosted
        //    by explicit hits on the developer's listed skills.
        $totalKeywords = count($matchedKeywords) + count($missingKeywords);
        $keywordCoverage = $totalKeywords > 0 ? count($matchedKeywords) / $totalKeywords : 0.0;

        $skillHitRatio = count($notableSkills) > 0
            ? min(1.0, count(array_filter(
                $notableSkills,
                fn (string $skill): bool => in_array(Str::lower($skill), $matchedLower, true),
            )) / count($notableSkills))
            : 0.0;

        $raw = ($keywordCoverage * 0.75) + ($skillHitRatio * 0.25);
        $score = (int) round(min(100, max(0, $raw * 100)));

        return [
            'score' => $score,
            'matched_skills' => $matchedSkills,
            'missing_skills' => array_slice($missingKeywords, 0, 25),
            'detected_keywords' => $keywords,
            'has_data' => true,
        ];
    }

    private function haystack(string $text): string
    {
        return ' '.Str::lower(preg_replace('/\s+/', ' ', $text) ?? $text).' ';
    }

    private function isStopword(string $word): bool
    {
        $lower = Str::lower(trim($word));

        if ($lower === '' || ctype_digit($lower) || strlen($lower) < 2) {
            return true;
        }

        return in_array($lower, self::STOPWORDS, true);
    }

    private function contains(string $haystack, string $needle): bool
    {
        $needle = trim(Str::lower($needle));

        if ($needle === '') {
            return false;
        }

        // For short terms, use word boundaries to avoid false positives (e.g. "go" in "good").
        if (preg_match('/^[a-z0-9]{1,3}$/', $needle) === 1) {
            return preg_match('/(?<![a-z0-9])'.preg_quote($needle, '/').'(?![a-z0-9])/i', $haystack) === 1;
        }

        return str_contains($haystack, $needle);
    }

    /**
     * Extract meaningful technical keywords from the job description.
     *
     * @return array<int, string>
     */
    private function extractKeywords(string $text): array
    {
        $keywords = [];

        if (preg_match_all('/[A-Za-z][A-Za-z0-9]*(?:[+#.\/_-][A-Za-z0-9#+]+)*/', $text, $matches) > 0) {
            foreach ($matches[0] as $raw) {
                $token = trim($raw, ".-_/+");
                if ($this->isStopword($token)) {
                    continue;
                }

                $lower = Str::lower($token);
                $keywords[$lower] = $token;
            }
        }

        // Add known skill/tech phrases if present in the text.
        $phrases = [
            'laravel', 'livewire', 'tailwind', 'react', 'vue', 'node', 'php', 'mysql', 'postgres',
            'postgresql', 'docker', 'kubernetes', 'redis', 'aws', 'azure', 'gcp', 'linux', 'git',
            'rest api', 'graphql', 'ci/cd', 'unit testing', 'agile', 'scrum', 'typescript',
            'javascript', 'python', 'java', 'golang', 'rust', 'sql', 'nosql', 'mongodb',
            'machine learning', 'healthcare', 'ehr', 'emr', 'devops', 'microservices', 'saas',
        ];

        $haystack = $this->haystack($text);
        foreach ($phrases as $phrase) {
            if ($this->contains($haystack, $phrase)) {
                $keywords[Str::lower($phrase)] = $phrase;
            }
        }

        // Remove single words that are contained inside a multi-word phrase to cut noise.
        $result = [];
        foreach ($keywords as $lower => $original) {
            $redundant = false;
            foreach ($keywords as $otherLower => $otherOriginal) {
                if ($otherLower !== $lower && str_contains($otherLower, $lower) && str_contains($otherLower, ' ')) {
                    $redundant = true;
                    break;
                }
            }
            if (! $redundant) {
                $result[] = $original;
            }
        }

        return array_values(array_unique($result));
    }

    /**
     * @param  array<int, string>  $skills
     * @param  \Illuminate\Support\Collection<int, Project>  $projects
     * @param  \Illuminate\Support\Collection<int, Experience>  $experiences
     */
    private function candidateCorpus(array $skills, $projects, $experiences): string
    {
        $parts = $skills;

        foreach ($projects as $project) {
            $parts[] = (string) $project->title;
            $parts[] = (string) $project->short_summary;
            if (is_array($project->tech_stack)) {
                foreach ($project->tech_stack as $tech) {
                    $parts[] = (string) $tech;
                }
            }
        }

        foreach ($experiences as $experience) {
            $parts[] = (string) $experience->role;
            $parts[] = (string) $experience->company;
            foreach ((array) $experience->highlights as $highlight) {
                $parts[] = (string) $highlight;
            }
        }

        return $this->haystack(implode(' ', $parts));
    }
}
