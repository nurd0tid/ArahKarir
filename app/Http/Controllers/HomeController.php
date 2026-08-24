<?php

namespace App\Http\Controllers;

use App\Services\Commerce\PublicPlanCatalogService;
use Illuminate\Contracts\View\View;

final class HomeController extends Controller
{
    public function __invoke(PublicPlanCatalogService $plans): View
    {
        return view('home', ['plans' => $plans->plans()]);
    }
}
