<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Education;
use App\Models\Experience;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Skill;
use App\Support\StaticExport;
use Illuminate\Contracts\View\View;

class PortfolioController extends Controller
{
    public function index(): View
    {
        $profile = $this->profile();

        return view('portfolio.home', [
            'profile' => $profile,
            'skills' => Skill::query()->ordered()->get(),
            'experiences' => Experience::query()->ordered()->get(),
            'educations' => Education::query()->ordered()->get(),
            'featuredProjects' => Project::query()->featured()->ordered()->get(),
            'allProjects' => Project::query()->ordered()->get(),
            'projectCategories' => array_merge(['All'], Project::categories()),
            'isStaticExport' => StaticExport::active(),
        ]);
    }

    public function project(Project $project): View
    {
        return view('portfolio.project', [
            'project' => $project,
            'profile' => $this->profile(),
            'relatedProjects' => Project::query()
                ->where('id', '!=', $project->id)
                ->byCategory($project->category)
                ->ordered()
                ->limit(2)
                ->get(),
            'isStaticExport' => StaticExport::active(),
        ]);
    }

    private function profile(): Profile
    {
        return Profile::query()->firstOrFail();
    }
}
