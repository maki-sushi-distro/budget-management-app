<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reports\MonthlyReportRequest;
use App\Http\Resources\MonthlyReportResource;
use App\Services\Reports\ReportService;

class DashboardController extends Controller
{
    public function __invoke(MonthlyReportRequest $request, ReportService $reports): MonthlyReportResource
    {
        return MonthlyReportResource::make($reports->dashboard($request->user(), $request->validated('month')));
    }
}
