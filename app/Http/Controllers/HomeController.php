<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\InventoryItem;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $projectCounts = Document::query()
            ->where('module', Document::MODULE_PROJECT)
            ->whereIn('project_code', $user->accessibleProjectCodes())
            ->selectRaw('project_code, count(*) as total')
            ->groupBy('project_code')
            ->pluck('total', 'project_code');

        // A plain User only counts the contracts filed under their own account.
        $contractCounts = Document::query()
            ->where('module', Document::MODULE_CONTRACT)
            ->when($user->seesOnlyOwnContracts(), fn ($query) => $query->where('contractor_user_id', $user->id))
            ->selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        return view('home', [
            'projects' => $user->accessibleProjects(),
            'projectCounts' => $projectCounts,
            'stats' => [
                'projectFiles' => $projectCounts->sum(),
                'contracts' => $contractCounts->get('contract', 0),
                'rfps' => $contractCounts->get('rfp', 0),
                'inventoryItems' => InventoryItem::count(),
            ],
            'recentDocuments' => Document::with(['uploader', 'contractorUser'])->visibleTo($user)->latest()->limit(8)->get(),
        ]);
    }
}
