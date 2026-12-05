<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProviderResource;
use App\Models\ServiceProvider;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    /** Longest keyword considered; anything beyond is ignored. */
    public const MAX_KEYWORD_LENGTH = 100;

    /**
     * GET /api/search?keyword=…&lang=ar|en
     *
     * Searches Arabic and English provider and category fields regardless of
     * `lang` (which only selects the language of the returned fields).
     */
    public function __invoke(Request $request)
    {
        $keyword = mb_substr(trim((string) $request->input('keyword', '')), 0, self::MAX_KEYWORD_LENGTH);

        if ($keyword === '') {
            return ProviderResource::collection(collect());
        }

        $providers = ServiceProvider::active()
            ->with('category')
            ->searchKeyword($keyword)
            ->ordered()
            ->paginate(15)
            ->withQueryString();

        return ProviderResource::collection($providers);
    }
}
