<?php

namespace App\Http\Controllers\Admin;

/** Back-office : articles du centre de ressources (/ressources/{slug}). */
class ArticlesController extends PublicationsController
{
    protected string $type = 'article';

    protected string $routes = 'admin.articles';

    protected array $libelles = ['article', 'Articles', 'un article', 'Nouvel article'];
}
