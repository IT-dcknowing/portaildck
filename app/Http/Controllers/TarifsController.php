<?php

namespace App\Http\Controllers;

use App\Support\Tarifs;
use Illuminate\Http\JsonResponse;

/**
 * GET /api/tarifs : paramètres de prix en lecture seule, pour le site, le
 * portail et l'application JPO. Aucune donnée personnelle.
 */
class TarifsController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Tarifs::exportPublic(), 200, [
            'Access-Control-Allow-Origin' => '*',
            'Cache-Control' => 'public, max-age=300',
            'X-Robots-Tag' => 'noindex',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
