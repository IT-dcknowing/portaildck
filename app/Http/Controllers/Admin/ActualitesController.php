<?php

namespace App\Http\Controllers\Admin;

/** Back-office : actualités du cabinet (/actualites/{slug}). */
class ActualitesController extends PublicationsController
{
    protected string $type = 'actualite';

    protected string $routes = 'admin.actualites';

    protected array $libelles = ['actualité', 'Actualités', 'une actualité', 'Nouvelle actualité'];
}
