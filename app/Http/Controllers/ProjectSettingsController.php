<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Settings › Project Titles: the code and title of each project shown in Project Management.
 * Routes are limited to Super Administrators and Administrators.
 */
class ProjectSettingsController extends Controller
{
    public function index(): View
    {
        return view('settings.projects', [
            'projects' => Project::query()->orderBy('code')->get(),
            'usage' => Document::query()
                ->where('module', Document::MODULE_PROJECT)
                ->selectRaw('project_code, count(*) as total')
                ->groupBy('project_code')
                ->pluck('total', 'project_code'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $code = strtoupper(trim((string) $request->input('code')));
        $title = $this->tidy((string) $request->input('title'));

        $validator = Validator::make(['code' => $code, 'title' => $title], [
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9][A-Z0-9-]*$/', 'unique:projects,code'],
            'title' => ['required', 'string', 'max:255'],
        ], [
            'code.regex' => 'The project code may only contain letters, numbers and dashes, e.g. TSE-400-000.',
            'code.unique' => 'That project code already exists.',
        ], ['code' => 'project code', 'title' => 'project title']);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        Project::create(['code' => $code, 'title' => $title]);

        return back()->with('status', $code.' was added to the projects.');
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $code = strtoupper(trim((string) $request->input('code', $project->code)));
        $title = $this->tidy((string) $request->input('title'));

        $validator = Validator::make(['code' => $code, 'title' => $title], [
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9][A-Z0-9-]*$/', Rule::unique('projects', 'code')->ignore($project->id)],
            'title' => ['required', 'string', 'max:255'],
        ], [
            'code.regex' => 'The project code may only contain letters, numbers and dashes, e.g. TSE-400-000.',
            'code.unique' => 'That project code already exists.',
        ], ['code' => 'project code', 'title' => 'project title']);

        if ($validator->fails()) {
            return back()->withErrors($validator);
        }

        $oldCode = $project->code;

        // Files and account access are saved against the project code, so they follow the code to its new value.
        DB::transaction(function () use ($project, $oldCode, $code, $title) {
            $project->update(['code' => $code, 'title' => $title]);

            if ($oldCode !== $code) {
                DB::table('documents')->where('project_code', $oldCode)->update(['project_code' => $code]);
                DB::table('user_projects')->where('project_code', $oldCode)->update(['project_code' => $code]);

                if (Schema::hasColumn('inventory_items', 'project_code')) {
                    DB::table('inventory_items')->where('project_code', $oldCode)->update(['project_code' => $code]);
                }
            }
        });

        if ($request->session()->get('sed.project') === $oldCode) {
            $request->session()->put('sed.project', $code);
        }

        return back()->with('status', $oldCode === $code
            ? 'The title of '.$code.' was saved.'
            : $oldCode.' is now '.$code.'. Its files and account access were moved to the new code.');
    }

    private function tidy(string $value): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $value));
    }
}
