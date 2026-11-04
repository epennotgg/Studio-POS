<?php

namespace App\Http\Controllers;

use App\Services\ServerMetricsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ServerPanelController extends Controller
{
    protected $metricsService;

    public function __construct(ServerMetricsService $metricsService)
    {
        $this->metricsService = $metricsService;
    }

    public function index()
    {
        try {
            if (Auth::user()->role !== 'admin' && Auth::user()->username !== 'admin') {
                abort(403, 'Unauthorized.');
            }

            $this->metricsService->updateCache();

            return view('server_panel.index', [
                'cpu' => $this->metricsService->getCpuUsage(),
                'cpu_cores' => $this->metricsService->getCpuCores(),
                'ram' => $this->metricsService->getRamUsage(),
                'disk' => $this->metricsService->getDiskUsage(),
                'processes' => $this->metricsService->getProcesses(),
                'system' => $this->metricsService->getSystemInfo(),
            ]);
        } catch (\Throwable $e) {
            return response('Server Panel Error: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
        }
    }

    public function getMetrics(Request $request)
    {
        try {
            if (Auth::user()->role !== 'admin' && Auth::user()->username !== 'admin') {
                return response()->json(['error' => 'Unauthorized'], 403);
            }

            if ($request->boolean('refresh')) {
                $this->metricsService->updateCache();
            }

            return response()->json([
                'success' => true,
                'cpu' => $this->metricsService->getCpuUsage(),
                'cpu_cores' => $this->metricsService->getCpuCores(),
                'ram' => $this->metricsService->getRamUsage(),
                'disk' => $this->metricsService->getDiskUsage(),
                'processes' => $this->metricsService->getProcesses(),
                'updated_at' => now()->format('H:i:s'),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
