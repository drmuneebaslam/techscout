<?php
namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\SectionGate;
use App\Models\Content;

class SearchController {
    public function search(Request $request): void {
        $q = trim((string)$request->query('q', ''));
        $enabledTypes = SectionGate::getEnabledContentTypes();
        $requestedType = trim((string)$request->query('type', 'all'));

        $allowedFilters = array_merge(['all'], $enabledTypes);
        if (in_array('prompt', $enabledTypes, true)) {
            $allowedFilters[] = 'image_prompt';
            $allowedFilters[] = 'text_prompt';
        }
        $type = in_array($requestedType, $allowedFilters, true) ? $requestedType : 'all';

        $results = [];
        if ($q !== '' && !empty($enabledTypes)) {
            $results = Content::search($q, $type, 36, $enabledTypes);
        }

        Response::view('public/search', [
            'title' => ($q ? "Search: {$q}" : 'Search Platform') . ' | TechScout',
            'query' => $q,
            'currentType' => $type,
            'enabledTypes' => $enabledTypes,
            'results' => $results
        ]);
    }
}
