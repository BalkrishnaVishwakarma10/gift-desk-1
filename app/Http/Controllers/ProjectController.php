<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Project\StoreProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Models\Project;
use App\Services\Contracts\ProjectServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ProjectController extends Controller
{
    public function __construct(private readonly ProjectServiceInterface $projects) {}

    public function index(Request $request): View
    {
        return view('projects.index', [
            'projects' => $this->projects->paginate(
                $request->string('search')->toString(),
                $request->string('status')->toString()
            ),
        ]);
    }

    public function create(): View
    {
        return view('projects.create');
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $this->projects->create($request->validated());

        return redirect()->route('projects.index')->with('status', 'project-created');
    }

    public function edit(Project $project): View
    {
        return view('projects.edit', compact('project'));
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        $this->projects->update($project, $request->validated());

        return redirect()->route('projects.index')->with('status', 'project-updated');
    }

    public function show(Project $project): View
    {
        return view('projects.show', compact('project'));
    }

    public function select(Project $project): RedirectResponse
    {
        session(['active_project_id' => $project->id]);

        return redirect()->route('orders.index');
    }

    public function clearActive(): RedirectResponse
    {
        session()->forget('active_project_id');

        return redirect()->route('projects.index');
    }

    public function destroy(Project $project): RedirectResponse
    {
        $this->projects->delete($project);

        return redirect()->route('projects.index')->with('status', 'project-deleted');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:projects,id'],
        ]);

        $ids = $validated['ids'];
        $deleted = 0;

        foreach ($ids as $id) {
            $project = Project::find($id);
            if ($project && $this->projects->delete($project)) {
                $deleted++;
            }
        }

        return redirect()->route('projects.index')
            ->with('status', 'projects-bulk-deleted')
            ->with('bulk_count', $deleted);
    }
}
