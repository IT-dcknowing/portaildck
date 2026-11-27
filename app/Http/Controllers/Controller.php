<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Validator;

abstract class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * Validation pour les formulaires envoyés en AJAX : renvoie toujours du JSON
     * ({success:false, message, errors}) avec un message lisible par le visiteur,
     * même si la requête n'annonce pas « Accept: application/json ».
     */
    protected function validateJson(Request $request, array $rules, array $attributes = []): array
    {
        $validator = Validator::make($request->all(), $rules, [], $attributes);

        if ($validator->fails()) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422));
        }

        return $validator->validated();
    }

    protected function jsonResult(bool $ok, string $successMessage)
    {
        return $ok
            ? response()->json(['success' => true, 'message' => $successMessage])
            : response()->json([
                'success' => false,
                'message' => "Votre demande n'a pas pu être transmise. Réessayez dans quelques minutes ou appelez-nous.",
            ], 500);
    }
}
