<?php
/**
 * SystemInfo - read-only CPU, memory and disk information for Server Utilities.
 */
class SystemInfo {

    public static function cpu() {
        $d = ['available' => false, 'count' => 0, 'model' => '', 'vendor' => '', 'mhz' => '', 'cache' => '', 'util' => 0.0];
        if (@is_readable('/proc/cpuinfo')) {
            $raw = (string)@file_get_contents('/proc/cpuinfo');
            $blocks = preg_split('/\r?\n\r?\n/', trim($raw));
            foreach ($blocks as $b) {
                if (!preg_match('/^processor\s*:/m', $b)) continue;
                $d['count']++;
                if ($d['model'] === '') {
                    $get = function ($k) use ($b) {
                        return preg_match('/^' . preg_quote($k, '/') . '\s*:\s*(.+)$/m', $b, $m) ? trim($m[1]) : '';
                    };
                    $d['model']  = $get('model name') ?: $get('Processor');
                    $d['vendor'] = $get('vendor_id') ?: $get('CPU implementer');
                    $d['mhz']    = $get('cpu MHz');
                    $d['cache']  = $get('cache size');
                }
            }
            $d['available'] = $d['count'] > 0;
            $d['util'] = self::cpuUtil();
            return $d;
        }
        $d['count'] = (int)(getenv('NUMBER_OF_PROCESSORS') ?: 1);
        $d['model'] = php_uname('m');
        return $d;
    }

    private static function cpuStat() {
        $lines = @file('/proc/stat');
        if (!$lines) return null;
        $parts = preg_split('/\s+/', trim($lines[0]));
        if (($parts[0] ?? '') !== 'cpu') return null;
        array_shift($parts);
        return array_map('intval', $parts);
    }

    private static function cpuUtil() {
        $a = self::cpuStat();
        if (!$a) return 0.0;
        usleep(180000);
        $b = self::cpuStat();
        if (!$b) return 0.0;
        $dt = array_sum($b) - array_sum($a);
        if ($dt <= 0) return 0.0;
        $idle = ($b[3] - $a[3]) + (($b[4] ?? 0) - ($a[4] ?? 0));
        return round(max(0, min(100, (1 - $idle / $dt) * 100)), 1);
    }

    public static function ram() {
        $d = ['available' => false, 'total' => 0, 'used' => 0, 'free' => 0, 'available_kb' => 0, 'buffers' => 0, 'cached' => 0, 'swap_total' => 0, 'swap_used' => 0, 'util' => 0.0];
        if (!@is_readable('/proc/meminfo')) return $d;
        $info = [];
        foreach (@file('/proc/meminfo') ?: [] as $line) {
            if (preg_match('/^([A-Za-z0-9_()]+):\s+(\d+)/', $line, $m)) $info[$m[1]] = (int)$m[2];
        }
        if (empty($info['MemTotal'])) return $d;
        $total = $info['MemTotal'];
        $free  = $info['MemFree'] ?? 0;
        $buf   = $info['Buffers'] ?? 0;
        $cache = $info['Cached'] ?? 0;
        $avail = $info['MemAvailable'] ?? ($free + $buf + $cache);
        $used  = max(0, $total - $avail);
        $swapTotal = $info['SwapTotal'] ?? 0;
        $swapFree  = $info['SwapFree'] ?? 0;
        return [
            'available'   => true,
            'total'       => $total,
            'used'        => $used,
            'free'        => $free,
            'available_kb'=> $avail,
            'buffers'     => $buf,
            'cached'      => $cache,
            'swap_total'  => $swapTotal,
            'swap_used'   => max(0, $swapTotal - $swapFree),
            'util'        => $total > 0 ? round($used / $total * 100, 1) : 0.0,
        ];
    }

    public static function memoryTable() {
        $out = ['available' => false, 'columns' => ['Total', 'Used', 'Free', 'Shared', 'Buff/Cache', 'Available'], 'rows' => []];
        if (Host::isLinux()) {
            $res = Host::run('free -k 2>/dev/null', 8);
            $lines = preg_split('/\r?\n/', trim($res['output']));
            if (count($lines) >= 3 && stripos($lines[0], 'Total') !== false) {
                foreach ($lines as $i => $line) {
                    if ($i === 0 || trim($line) === '') continue;
                    $parts = preg_split('/\s+/', trim($line));
                    $label = rtrim((string)array_shift($parts), ':');
                    if ($label === '') continue;
                    $out['rows'][] = ['label' => $label, 'values' => $parts];
                }
                $out['available'] = true;
                return $out;
            }
        }
        $ram = self::ram();
        if (!empty($ram['available'])) {
            $out['rows'][] = ['label' => 'Mem',  'values' => [(string)$ram['total'], (string)$ram['used'], (string)$ram['free'], '', (string)($ram['buffers'] + $ram['cached']), (string)$ram['available_kb']]];
            $out['rows'][] = ['label' => 'Swap', 'values' => [(string)$ram['swap_total'], (string)$ram['swap_used'], (string)($ram['swap_total'] - $ram['swap_used']), '', '', '']];
            $out['rows'][] = ['label' => 'Total', 'values' => [(string)$ram['total'], (string)$ram['used'], (string)$ram['free'], '', '', '']];
            $out['available'] = true;
        }
        return $out;
    }

    public static function diskInfo() {
        $out = ['available' => false, 'total' => 0, 'used' => 0, 'util' => 0.0, 'inode_total' => 0, 'inode_used' => 0, 'inode_util' => 0.0, 'rows' => []];
        if (!Host::isLinux()) return $out;
        $res = Host::run('df -kP -x tmpfs -x devtmpfs 2>/dev/null', 10);
        $total = 0; $used = 0; $rows = [];
        foreach (preg_split('/\r?\n/', $res['output']) as $i => $line) {
            if ($i === 0 || trim($line) === '') continue;
            $p = preg_split('/\s+/', trim($line));
            if (count($p) < 6) continue;
            $size = (int)$p[1] * 1024; $u = (int)$p[2] * 1024;
            $total += $size; $used += $u;
            $rows[] = ['fs' => $p[0], 'size' => $p[1], 'used' => $p[2], 'avail' => $p[3], 'pct' => $p[4], 'mount' => $p[5]];
        }
        $res2 = Host::run('df -iP -x tmpfs -x devtmpfs 2>/dev/null', 10);
        $iTotal = 0; $iUsed = 0;
        foreach (preg_split('/\r?\n/', $res2['output']) as $i => $line) {
            if ($i === 0 || trim($line) === '') continue;
            $p = preg_split('/\s+/', trim($line));
            if (count($p) < 6 || !is_numeric($p[1])) continue;
            $iTotal += (int)$p[1]; $iUsed += (int)$p[2];
        }
        $out['available'] = true;
        $out['total'] = $total;
        $out['used'] = $used;
        $out['util'] = $total > 0 ? round($used / $total * 100, 1) : 0.0;
        $out['inode_total'] = $iTotal;
        $out['inode_used'] = $iUsed;
        $out['inode_util'] = $iTotal > 0 ? round($iUsed / $iTotal * 100, 1) : 0.0;
        $out['rows'] = $rows;
        return $out;
    }

    /** All mounted filesystems as shown by df -h (includes tmpfs). */
    public static function diskRows() {
        $rows = [];
        if (!Host::isLinux()) return $rows;
        $res = Host::run('df -hP 2>/dev/null', 10);
        foreach (preg_split('/\r?\n/', $res['output']) as $i => $line) {
            if ($i === 0 || trim($line) === '') continue;
            $p = preg_split('/\s+/', trim($line));
            if (count($p) >= 6) {
                $rows[] = ['fs' => $p[0], 'size' => $p[1], 'used' => $p[2], 'avail' => $p[3], 'pct' => $p[4], 'mount' => $p[5]];
            }
        }
        return $rows;
    }

    public static function physicalDisks() {
        $names = [];
        if (@is_readable('/proc/partitions')) {
            foreach (@file('/proc/partitions') ?: [] as $i => $line) {
                if ($i < 2) continue;
                $p = preg_split('/\s+/', trim($line));
                if (count($p) >= 4) $names[] = $p[3];
            }
        }
        return $names;
    }

    public static function systemInfo() {
        if (Host::isLinux()) return php_uname('a');
        return php_uname('s') . ' ' . php_uname('r') . ' ' . php_uname('m');
    }

    public static function loadAvg() {
        $l = function_exists('sys_getloadavg') ? @sys_getloadavg() : null;
        return $l ? array_map(fn($v) => round((float)$v, 2), $l) : [0, 0, 0];
    }
}
