<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Api\SearchController as ApiSearchController;
use App\Http\Controllers\Controller;
use App\Models\ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __invoke(Request $request): View
    {
        $keyword = mb_substr(trim((string) $request->input('keyword', '')), 0, ApiSearchController::MAX_KEYWORD_LENGTH);

        $providers = collect();

        if ($keyword !== '') {
            $providers = ServiceProvider::active()
                ->with('category')
                ->searchKeyword($keyword)
                ->ordered()
                ->paginate(12)
                ->withQueryString();
        }

        return view('web.search', compact('providers', 'keyword'));
    }
}
