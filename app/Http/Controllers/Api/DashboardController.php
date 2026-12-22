<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MonthRequest;
use App\Http\Resources\DashboardResource;
use App\Services\ReportService;

class DashboardController extends Controller
{
    public function __invoke(MonthRequest $request, ReportService $reports): DashboardResource
    {
        return DashboardResource::make($reports->dashboard($request->user(), $request->month()));
    }
}
