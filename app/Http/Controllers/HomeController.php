<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\InventoryItem;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $projectCounts = Document::query()
            ->where('module', Document::MODULE_PROJECT)
            ->selectRaw('project_code, count(*) as total')
            ->groupBy('project_code')
            ->pluck('total', 'project_code');

        $contractCounts = Document::query()
            ->where('module', Document::MODULE_CONTRACT)
            ->selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        return view('home', [
            'projects' => config('sed.projects'),
            'projectCounts' => $projectCounts,
            'stats' => [
                'projectFiles' => $projectCounts->sum(),
                'contracts' => $contractCounts->get('contract', 0),
                'rfps' => $contractCounts->get('rfp', 0),
                'inventoryItems' => InventoryItem::count(),
            ],
            'recentDocuments' => Document::with('uploader')->latest()->limit(8)->get(),
        ]);
    }
}
