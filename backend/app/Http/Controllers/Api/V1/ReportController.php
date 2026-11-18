<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reports\MonthlyReportRequest;
use App\Http\Requests\Reports\WeeklySummaryRequest;
use App\Http\Resources\MonthlyReportResource;
use App\Http\Resources\WeeklySummaryResource;
use App\Services\Reports\ReportService;

class ReportController extends Controller
{
    public function monthly(MonthlyReportRequest $request, ReportService $reports): MonthlyReportResource
    {
        return MonthlyReportResource::make($reports->monthly($request->user(), $request->validated('month')));
    }

    public function weekly(WeeklySummaryRequest $request, ReportService $reports): WeeklySummaryResource
    {
        return WeeklySummaryResource::make($reports->weekly($request->user(), $request->validated('week_start')));
    }
}
