<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BookingService;

class MonitoringController extends Controller
{
    public function index(BookingService $service)
    {
        return view('admin.monitoring', ['payload' => $service->boardPayload(true)]);
    }

    public function data(BookingService $service)
    {
        return response()->json($service->boardPayload(true));
    }
}
