<?php

namespace App\Http\Controllers;

use App\Services\VpsService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CpanelController extends Controller
{
    protected VpsService $vps;

    public function __construct(VpsService $vps)
    {
        $this->vps = $vps;
    }

    public function dashboard()
    {
        try {
            $disk = $this->vps->diskUsage();
            $mem = $this->vps->memoryUsage();
            $domains = $this->vps->listDomains();
            $dbs = $this->vps->listDatabases();
            $emails = $this->vps->listEmailAccounts();
            $ftp = $this->vps->listFtpAccounts();
            $certs = $this->vps->listSslCertificates();
            $services = $this->vps->serviceStatus();
            $cpu = $this->vps->cpuUsage();
            $uptime = $this->vps->uptime();
            $phpVer = $this->vps->phpVersion();
            $mysqlVer = $this->vps->mysqlVersion();

            $stats = [
                'disk_usage' => ['used' => $disk['used'], 'total' => $disk['total'], 'unit' => 'GB'],
                'memory_usage' => ['used' => $mem['used'], 'total' => $mem['total'], 'unit' => 'MB'],
                'cpu_usage' => $cpu,
                'server_uptime' => $uptime,
                'php_version' => $phpVer,
                'mysql_version' => $mysqlVer,
                'domains' => count($domains),
                'databases' => count($dbs),
                'email_accounts' => count($emails),
                'ftp_accounts' => count($ftp),
                'ssl_certificates' => count($certs),
                'services' => $services,
                'connected' => true,
            ];
        } catch (\Exception $e) {
            $stats = ['connected' => false, 'error' => $e->getMessage()];
        }

        return Inertia::render('cpanel/dashboard', ['stats' => $stats]);
    }

    public function files()
    {
        try {
            $files = $this->vps->listDirectory();
            $disk = $this->vps->diskUsage();
        } catch (\Exception $e) {
            $files = [];
            $disk = ['used' => 0, 'total' => 0, 'percent' => '0%'];
        }

        $percent = (int) str_replace('%', '', $disk['percent'] ?? '0');

        return Inertia::render('cpanel/files', [
            'directories' => $files,
            'disk_usage_percent' => $percent,
            'inode_usage_percent' => 0,
            'path' => config('vps.user_home').'/public_html',
        ]);
    }

    public function databases()
    {
        try {
            $dbs = $this->vps->listDatabases();
            $users = $this->vps->listDatabaseUsers();
        } catch (\Exception $e) {
            $dbs = [];
            $users = [];
        }

        return Inertia::render('cpanel/databases', [
            'databases' => $dbs,
            'database_users' => $users,
        ]);
    }

    public function createDatabase(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:64|alpha_dash']);
        $this->vps->createDatabase($data['name']);

        return redirect()->back()->with('flash', ['type' => 'success', 'message' => "Database {$data['name']} created."]);
    }

    public function dropDatabase(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:64']);
        $this->vps->dropDatabase($data['name']);

        return redirect()->back()->with('flash', ['type' => 'success', 'message' => "Database {$data['name']} dropped."]);
    }

    public function createDatabaseUser(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string|max:32|alpha_dash',
            'password' => 'required|string|min:8',
        ]);
        $this->vps->createDatabaseUser($data['username'], $data['password']);

        return redirect()->back()->with('flash', ['type' => 'success', 'message' => "User {$data['username']} created."]);
    }

    public function grantPrivileges(Request $request)
    {
        $data = $request->validate([
            'user' => 'required|string',
            'database' => 'required|string',
        ]);
        $this->vps->grantPrivileges($data['user'], $data['database']);

        return redirect()->back()->with('flash', ['type' => 'success', 'message' => 'Privileges granted.']);
    }

    public function domains()
    {
        try {
            $domains = $this->vps->listDomains();
            $certs = $this->vps->listSslCertificates();
        } catch (\Exception $e) {
            $domains = [];
            $certs = [];
        }

        return Inertia::render('cpanel/domains', [
            'domains' => $domains,
            'ssl_certificates' => $certs,
        ]);
    }

    public function createDomain(Request $request)
    {
        $data = $request->validate(['domain' => 'required|string|max:255']);
        $this->vps->createDomain($data['domain']);

        return redirect()->back()->with('flash', ['type' => 'success', 'message' => "Domain {$data['domain']} created."]);
    }

    public function emails()
    {
        try {
            $accounts = $this->vps->listEmailAccounts();
        } catch (\Exception $e) {
            $accounts = [];
        }

        return Inertia::render('cpanel/emails', [
            'accounts' => $accounts,
            'forwarders' => [],
        ]);
    }

    public function ftp()
    {
        try {
            $accounts = $this->vps->listFtpAccounts();
        } catch (\Exception $e) {
            $accounts = [];
        }

        return Inertia::render('cpanel/ftp', ['accounts' => $accounts]);
    }

    public function createFtpUser(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string|max:32|alpha_dash',
            'password' => 'required|string|min:8',
        ]);
        $this->vps->createFtpUser($data['username'], $data['password']);

        return redirect()->back()->with('flash', ['type' => 'success', 'message' => "FTP user {$data['username']} created."]);
    }

    public function backups()
    {
        try {
            $backups = $this->vps->listBackups();
        } catch (\Exception $e) {
            $backups = [];
        }

        return Inertia::render('cpanel/backups', ['backups' => $backups]);
    }

    public function createBackup()
    {
        $this->vps->createBackup();

        return redirect()->back()->with('flash', ['type' => 'success', 'message' => 'Backup created.']);
    }

    public function ssl()
    {
        try {
            $certs = $this->vps->listSslCertificates();
        } catch (\Exception $e) {
            $certs = [];
        }

        return Inertia::render('cpanel/ssl', ['certificates' => $certs]);
    }

    public function installSsl(Request $request)
    {
        $data = $request->validate(['domain' => 'required|string|max:255']);
        $this->vps->installSsl($data['domain']);

        return redirect()->back()->with('flash', ['type' => 'success', 'message' => "SSL installed for {$data['domain']}."]);
    }

    public function metrics()
    {
        return Inertia::render('cpanel/metrics', [
            'cpu_usage' => $this->vps->cpuUsage(),
            'services' => $this->vps->serviceStatus(),
            'visitors' => [],
            'errors' => [],
        ]);
    }

    public function restartService(Request $request)
    {
        $data = $request->validate(['service' => 'required|string']);
        $this->vps->restartService($data['service']);

        return redirect()->back()->with('flash', ['type' => 'success', 'message' => "{$data['service']} restarted."]);
    }

    public function advanced()
    {
        return Inertia::render('cpanel/advanced', [
            'redirects' => [],
            'indexes' => [],
            'php_settings' => [
                'version' => $this->vps->phpVersion(),
                'memory_limit' => ini_get('memory_limit'),
                'upload_max_filesize' => ini_get('upload_max_filesize'),
                'post_max_size' => ini_get('post_max_size'),
                'max_execution_time' => ini_get('max_execution_time'),
                'max_input_time' => ini_get('max_input_time'),
            ],
        ]);
    }
}
