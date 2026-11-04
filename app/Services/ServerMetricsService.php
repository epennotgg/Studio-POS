<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class ServerMetricsService
{
    public function isWindows(): bool
    {
        return strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';
    }

    /**
     * Collect CPU & RAM metrics for both Linux (bare-metal / Docker / cgroup v1 & v2) and Windows.
     */
    public function getQuickMetrics(): array
    {
        return Cache::remember('server_quick_metrics_v2', 4, function () {
            if ($this->isWindows()) {
                return $this->getWindowsQuickMetrics();
            }
            return $this->getLinuxQuickMetrics();
        });
    }

    protected function getWindowsQuickMetrics(): array
    {
        $cpu = 0;
        $cores = (int) (getenv('NUMBER_OF_PROCESSORS') ?: 1);
        $totalRam = 0;
        $freeRam = 0;

        if (function_exists('shell_exec')) {
            // Single fast PowerShell call to fetch CPU Load, LogicalProcessors, TotalVisibleMemorySize, FreePhysicalMemory
            $psCmd = 'powershell -NoProfile -NonInteractive -Command "$os = Get-CimInstance Win32_OperatingSystem; $cpu = (Get-CimInstance Win32_Processor | Measure-Object -Property LoadPercentage -Average).Average; $cores = (Get-CimInstance Win32_ComputerSystem).NumberOfLogicalProcessors; Write-Output \"$($cpu)|$($cores)|$($os.TotalVisibleMemorySize)|$($os.FreePhysicalMemory)\""';
            $out = @shell_exec($psCmd);
            if ($out && str_contains($out, '|')) {
                $parts = explode('|', trim($out));
                if (count($parts) >= 4) {
                    $cpu = (int) round((float) $parts[0]);
                    $cores = max(1, (int) $parts[1]);
                    // TotalVisibleMemorySize and FreePhysicalMemory are in KB
                    $totalRam = (float) $parts[2] * 1024;
                    $freeRam = (float) $parts[3] * 1024;
                }
            }

            // Fallback to wmic if Get-CimInstance failed
            if ($totalRam <= 0) {
                $wmicMem = @shell_exec('wmic OS get FreePhysicalMemory,TotalVisibleMemorySize /Value');
                if ($wmicMem) {
                    if (preg_match('/TotalVisibleMemorySize=(\d+)/i', $wmicMem, $m)) {
                        $totalRam = (float) $m[1] * 1024;
                    }
                    if (preg_match('/FreePhysicalMemory=(\d+)/i', $wmicMem, $m)) {
                        $freeRam = (float) $m[1] * 1024;
                    }
                }
                $wmicCpu = @shell_exec('wmic cpu get loadpercentage /Value');
                if ($wmicCpu && preg_match('/LoadPercentage=(\d+)/i', $wmicCpu, $m)) {
                    $cpu = (int) $m[1];
                }
            }
        }

        return [
            'cpu' => max(0, min(100, $cpu)),
            'cores' => max(1, $cores),
            'free_ram' => $freeRam,
            'total_ram' => $totalRam > 0 ? $totalRam : 1,
        ];
    }

    protected function getLinuxQuickMetrics(): array
    {
        $cores = 1;

        // 1. Check cgroup v2 CPU quota first (for Docker/Pterodactyl)
        if (@is_readable('/sys/fs/cgroup/cpu.max')) {
            $cpuMax = trim((string) @file_get_contents('/sys/fs/cgroup/cpu.max'));
            $parts = preg_split('/\s+/', $cpuMax);
            if (isset($parts[0], $parts[1]) && $parts[0] !== 'max' && (int) $parts[1] > 0) {
                $cgCores = (int) ceil((int) $parts[0] / (int) $parts[1]);
                if ($cgCores > 0) {
                    $cores = $cgCores;
                }
            }
        } elseif (@is_readable('/proc/cpuinfo')) {
            $cpuinfo = (string) @file_get_contents('/proc/cpuinfo');
            $count = substr_count($cpuinfo, 'processor');
            if ($count > 0) {
                $cores = $count;
            }
        }

        // 2. CPU usage calculation: prefer /proc/stat delta, fallback to sys_getloadavg()
        $cpu = 0;
        $stat1 = $this->readLinuxProcStat();
        if ($stat1) {
            usleep(120000); // 120ms sample
            $stat2 = $this->readLinuxProcStat();
            if ($stat2) {
                $totalDiff = $stat2['total'] - $stat1['total'];
                $idleDiff = $stat2['idle'] - $stat1['idle'];
                if ($totalDiff > 0) {
                    $cpu = (int) round((($totalDiff - $idleDiff) / $totalDiff) * 100);
                }
            }
        } else {
            $load = function_exists('sys_getloadavg') ? @sys_getloadavg() : false;
            if (is_array($load) && isset($load[0])) {
                $cpu = (int) round(($load[0] * 100) / max(1, $cores));
            }
        }

        // 3. RAM usage: check cgroup v2 / v1 container limits first, then /proc/meminfo, then `free -b`
        $totalRam = 0;
        $freeRam = 0;

        $cgTotal = 0;
        $cgUsed = 0;
        if (@is_readable('/sys/fs/cgroup/memory.max') && @is_readable('/sys/fs/cgroup/memory.current')) {
            $maxRaw = trim((string) @file_get_contents('/sys/fs/cgroup/memory.max'));
            $curRaw = trim((string) @file_get_contents('/sys/fs/cgroup/memory.current'));
            if ($maxRaw !== 'max' && is_numeric($maxRaw) && (float) $maxRaw < 1e15) {
                $cgTotal = (float) $maxRaw;
                $cgUsed = (float) $curRaw;
            }
        } elseif (@is_readable('/sys/fs/cgroup/memory/memory.limit_in_bytes') && @is_readable('/sys/fs/cgroup/memory/memory.usage_in_bytes')) {
            $maxRaw = trim((string) @file_get_contents('/sys/fs/cgroup/memory/memory.limit_in_bytes'));
            $curRaw = trim((string) @file_get_contents('/sys/fs/cgroup/memory/memory.usage_in_bytes'));
            if (is_numeric($maxRaw) && (float) $maxRaw < 1e15) {
                $cgTotal = (float) $maxRaw;
                $cgUsed = (float) $curRaw;
            }
        }

        if ($cgTotal > 0) {
            $totalRam = $cgTotal;
            $freeRam = max(0, $cgTotal - $cgUsed);
        } elseif (@is_readable('/proc/meminfo')) {
            $meminfo = (string) @file_get_contents('/proc/meminfo');
            if (preg_match('/MemTotal:\s+(\d+)/i', $meminfo, $m)) {
                $totalRam = (float) $m[1] * 1024;
            }
            if (preg_match('/MemAvailable:\s+(\d+)/i', $meminfo, $m)) {
                $freeRam = (float) $m[1] * 1024;
            } elseif (preg_match('/MemFree:\s+(\d+)/i', $meminfo, $m)) {
                $freeRam = (float) $m[1] * 1024;
            }
        }

        if ($totalRam <= 0 && function_exists('shell_exec')) {
            $freeOut = @shell_exec('free -b 2>/dev/null');
            if ($freeOut) {
                $lines = explode("\n", trim($freeOut));
                if (isset($lines[1])) {
                    $parts = preg_split('/\s+/', trim($lines[1]));
                    $totalRam = (float) ($parts[1] ?? 0);
                    $usedRam = (float) ($parts[2] ?? 0);
                    $freeRam = max(0, $totalRam - $usedRam);
                }
            }
        }

        return [
            'cpu' => max(0, min(100, $cpu)),
            'cores' => max(1, $cores),
            'free_ram' => (float) $freeRam,
            'total_ram' => (float) ($totalRam > 0 ? $totalRam : 1),
        ];
    }

    private function readLinuxProcStat(): ?array
    {
        if (!@is_readable('/proc/stat')) {
            return null;
        }
        $stat = (string) @file_get_contents('/proc/stat');
        if (preg_match('/^cpu\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)/m', $stat, $m)) {
            $user = (float) $m[1];
            $nice = (float) $m[2];
            $system = (float) $m[3];
            $idle = (float) $m[4];
            $iowait = (float) $m[5];
            $irq = (float) $m[6];
            $softirq = (float) $m[7];
            $total = $user + $nice + $system + $idle + $iowait + $irq + $softirq;
            return ['total' => $total, 'idle' => $idle + $iowait];
        }
        return null;
    }

    public function getCpuUsage(): int
    {
        $metrics = $this->getQuickMetrics();
        return (int) ($metrics['cpu'] ?? 0);
    }

    public function getCpuCores(): int
    {
        $metrics = $this->getQuickMetrics();
        return (int) ($metrics['cores'] ?? 1);
    }

    public function getRamUsage(): array
    {
        $metrics = $this->getQuickMetrics();
        $total = (float) ($metrics['total_ram'] ?? 1);
        $free = (float) ($metrics['free_ram'] ?? 0);
        $used = max(0, $total - $free);
        $percentage = $total > 1 ? round(($used / $total) * 100, 1) : 0;

        return [
            'total' => $total,
            'used' => $used,
            'free' => $free,
            'percentage' => $percentage,
        ];
    }

    public function getDiskUsage(): array
    {
        $path = base_path();
        try {
            $total = (float) (@disk_total_space($path) ?: 0);
            $free = (float) (@disk_free_space($path) ?: 0);
            if ($total > 0) {
                $used = max(0, $total - $free);
                return [
                    'total' => $total,
                    'used' => $used,
                    'free' => $free,
                    'percentage' => round(($used / $total) * 100, 1),
                ];
            }
        } catch (\Throwable $e) {
            // Fallback below
        }

        return ['total' => 1, 'used' => 0, 'free' => 1, 'percentage' => 0];
    }

    public function getProcesses(): array
    {
        return Cache::remember('server_processes_v2', 5, function () {
            $processes = [];
            $targetApps = ['php', 'nginx', 'apache', 'httpd', 'node', 'mysql', 'mysqld', 'mariadbd', 'mariadb', 'sqlservr', 'postgres', 'redis', 'caddy'];

            if ($this->isWindows()) {
                if (function_exists('shell_exec')) {
                    $psCmd = 'powershell -NoProfile -NonInteractive -Command "Get-Process | Where-Object { $_.ProcessName -match \'php|nginx|apache|httpd|node|mysql|mysqld|mariadb|sqlservr|postgres|redis\' } | Select-Object -First 25 Id,ProcessName,WorkingSet64 | ForEach-Object { \"$($_.Id)|$($_.ProcessName)|$($_.WorkingSet64)\" }"';
                    $output = @shell_exec($psCmd);
                    if ($output) {
                        $lines = explode("\n", trim($output));
                        foreach ($lines as $line) {
                            $line = trim($line);
                            if (!$line || !str_contains($line, '|')) {
                                continue;
                            }
                            $parts = explode('|', $line);
                            if (count($parts) >= 3) {
                                $processes[] = [
                                    'pid' => trim($parts[0]),
                                    'name' => trim($parts[1]),
                                    'memory' => (float) trim($parts[2]),
                                ];
                            }
                        }
                    }
                }
            } else {
                $pattern = implode('|', $targetApps);
                if (function_exists('shell_exec')) {
                    // Use ps -eo pid,comm,rss (rss is in KB on Linux)
                    $output = @shell_exec("ps -eo pid,comm,rss 2>/dev/null | grep -iE '{$pattern}' | grep -v grep");
                    if ($output) {
                        $lines = explode("\n", trim($output));
                        foreach ($lines as $line) {
                            $parts = preg_split('/\s+/', trim($line));
                            if (count($parts) >= 3) {
                                $processes[] = [
                                    'pid' => $parts[0],
                                    'name' => basename($parts[1]),
                                    'memory' => (float) $parts[2] * 1024, // KB to Bytes
                                ];
                            }
                        }
                    }
                }
            }

            // Always include current PHP worker if shell_exec is restricted on shared/container Linux
            if (empty($processes)) {
                $processes[] = [
                    'pid' => (string) getmypid(),
                    'name' => 'php-fpm / php',
                    'memory' => (float) memory_get_usage(true),
                ];
            }

            $sqlApps = ['mysql', 'mysqld', 'mariadb', 'mariadbd', 'postgres', 'sqlservr', 'redis'];
            $categorized = ['internal' => [], 'sql' => []];

            foreach ($processes as $proc) {
                $name = strtolower($proc['name'] ?? '');
                if (!$name) {
                    continue;
                }

                $isSql = false;
                foreach ($sqlApps as $app) {
                    if (str_contains($name, $app)) {
                        $categorized['sql'][] = $proc;
                        $isSql = true;
                        break;
                    }
                }
                if (!$isSql) {
                    $categorized['internal'][] = $proc;
                }
            }

            return $categorized;
        });
    }

    public function updateCache(): void
    {
        Cache::forget('server_quick_metrics_v2');
        Cache::forget('server_processes_v2');
        $this->getQuickMetrics();
    }

    public function getSystemInfo(): array
    {
        return [
            'os' => PHP_OS_FAMILY . ' (' . PHP_OS . ')',
            'hostname' => gethostname() ?: 'localhost',
            'php_version' => PHP_VERSION,
            'is_docker' => @file_exists('/.dockerenv') || @is_readable('/sys/fs/cgroup/memory.max'),
        ];
    }
}
