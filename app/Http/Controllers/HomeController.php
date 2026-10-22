<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PrepDay;
use App\Models\Meal;
use App\Models\User;
use App\Services\DashboardDataService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final readonly class HomeController
{
    public function index(Request $request, DashboardDataService $dashboardDataService): View
    {
        $user = $request->user();

        if (!$user instanceof User) {
            abort(403);
        }

        return view('home', $dashboardDataService->buildFor($user));
    }
}
