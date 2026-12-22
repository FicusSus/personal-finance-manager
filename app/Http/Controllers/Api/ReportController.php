<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MonthRequest;
use App\Http\Requests\YearRequest;
use App\Http\Resources\ReportResource;
use App\Services\ReportService;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function monthly(MonthRequest $request): ReportResource
    {
        return ReportResource::make($this->reports->monthly($request->user(), $request->month()));
    }

    public function yearly(YearRequest $request): ReportResource
    {
        return ReportResource::make($this->reports->yearly($request->user(), $request->year()));
    }
}
