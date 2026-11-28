<?php
/**
 * MCP Configuration endpoint.
 *
 * A small Model Context Protocol server (JSON-RPC 2.0 over HTTP) that lets
 * MCP-capable assistants read panel inventory with a scoped token.
 */
class McpController extends Controller {
    private $store;

    public function __construct() {
        parent::__construct();
        $this->store = new FeatureStore();
    }

    public function handle() {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Headers: authorization, content-type');
        header('Access-Control-Allow-Methods: POST, OPTIONS');
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
            http_response_code(204);
            return;
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            echo json_encode(['jsonrpc' => '2.0', 'error' => ['code' => -32000, 'message' => 'POST required'], 'id' => null]);
            return;
        }
        $token = $this->bearerToken();
        $record = $token ? $this->findToken($token) : null;
        if (!$record) {
            http_response_code(401);
            echo json_encode(['jsonrpc' => '2.0', 'error' => ['code' => -32001, 'message' => 'Invalid or missing MCP token'], 'id' => null]);
            return;
        }
        $body = json_decode(file_get_contents('php://input'), true);
        if (!is_array($body)) {
            echo json_encode(['jsonrpc' => '2.0', 'error' => ['code' => -32700, 'message' => 'Parse error'], 'id' => null]);
            return;
        }
        $id = $body['id'] ?? null;
        $method = $body['method'] ?? '';
        try {
            switch ($method) {
                case 'initialize':
                    $result = [
                        'protocolVersion' => '2024-11-05',
                        'capabilities'    => ['tools' => ['listChanged' => false]],
                        'serverInfo'      => ['name' => 'web-control-panel', 'version' => '1.0.0'],
                        'instructions'    => 'Read-only access to hosting inventory. Tokens are managed in Configuration → MCP Configuration.',
                    ];
                    break;
                case 'notifications/initialized':
                    http_response_code(202);
                    return;
                case 'ping':
                    $result = new stdClass();
                    break;
                case 'tools/list':
                    $result = ['tools' => $this->tools()];
                    break;
                case 'tools/call':
                    $result = $this->callTool($body['params']['name'] ?? '', $body['params']['arguments'] ?? [], $record);
                    break;
                default:
                    echo json_encode(['jsonrpc' => '2.0', 'error' => ['code' => -32601, 'message' => 'Method not found: ' . $method], 'id' => $id]);
                    return;
            }
            echo json_encode(['jsonrpc' => '2.0', 'id' => $id, 'result' => $result]);
        } catch (Throwable $e) {
            echo json_encode(['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => -32603, 'message' => $e->getMessage()]]);
        }
    }

    private function bearerToken() {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
        if (stripos($header, 'Bearer ') === 0) return trim(substr($header, 7));
        return trim($_GET['token'] ?? '');
    }

    private function findToken($token) {
        $hash = hash('sha256', $token);
        foreach ($this->store->get('mcp_tokens', []) as $record) {
            if (hash_equals($record['hash'] ?? '', $hash)) return $record;
        }
        return null;
    }

    private function tools() {
        return [
            [
                'name' => 'list_domains',
                'description' => 'List domains hosted in the panel with type, document root and status.',
                'inputSchema' => ['type' => 'object', 'properties' => new stdClass()],
            ],
            [
                'name' => 'list_databases',
                'description' => 'List MySQL databases with size and granted users.',
                'inputSchema' => ['type' => 'object', 'properties' => new stdClass()],
            ],
            [
                'name' => 'list_mailboxes',
                'description' => 'List email accounts, quotas and enabled state.',
                'inputSchema' => ['type' => 'object', 'properties' => new stdClass()],
            ],
            [
                'name' => 'list_dns_records',
                'description' => 'List DNS records for a hosted domain.',
                'inputSchema' => ['type' => 'object', 'properties' => ['domain' => ['type' => 'string', 'description' => 'Domain name']], 'required' => ['domain']],
            ],
            [
                'name' => 'list_cron_jobs',
                'description' => 'List scheduled cron jobs.',
                'inputSchema' => ['type' => 'object', 'properties' => new stdClass()],
            ],
            [
                'name' => 'system_status',
                'description' => 'Panel version, PHP/MySQL versions, service state and resource counts.',
                'inputSchema' => ['type' => 'object', 'properties' => new stdClass()],
            ],
        ];
    }

    private function callTool($name, $args, $record) {
        switch ($name) {
            case 'list_domains':
                Domain::ensureTables();
                $rows = array_map(fn($d) => [
                    'name' => $d['name'], 'type' => $d['type'], 'document_root' => $d['document_root'],
                    'enabled' => (bool)$d['enabled'], 'redirect' => $d['redirect_url'],
                ], (new Domain())->getAll());
                return $this->textContent($rows);
            case 'list_databases':
                try {
                    $rows = array_map(fn($d) => ['name' => $d['name'], 'size' => $d['size'], 'users' => $d['users']], (new DbAdmin())->listDatabases());
                } catch (Throwable $e) {
                    $rows = ['error' => $e->getMessage()];
                }
                return $this->textContent($rows);
            case 'list_mailboxes':
                Mailbox::ensureTables();
                $rows = array_map(fn($m) => [
                    'address' => $m['local_part'] . '@' . $m['domain'], 'quota_mb' => (int)$m['quota_mb'],
                    'enabled' => (bool)$m['enabled'],
                ], (new Mailbox())->getAll());
                return $this->textContent($rows);
            case 'list_dns_records':
                $domain = strtolower(trim($args['domain'] ?? ''));
                $zone = (new DnsZone())->getZoneByDomain($domain);
                if (!$zone) return $this->textContent(['error' => 'No DNS zone for ' . $domain]);
                $records = array_map(fn($r) => [
                    'type' => $r['type'], 'name' => $r['name'], 'value' => $r['value'],
                    'ttl' => (int)$r['ttl'], 'priority' => $r['priority'] !== null ? (int)$r['priority'] : null,
                ], (new DnsZone())->getRecords($zone['id']));
                return $this->textContent(['domain' => $domain, 'records' => $records]);
            case 'list_cron_jobs':
                CronJob::ensureTables();
                $rows = array_map(fn($j) => [
                    'name' => $j['name'], 'schedule' => $j['schedule'], 'command' => $j['command'],
                    'enabled' => (bool)$j['enabled'], 'last_status' => $j['last_status'] ?? null,
                ], (new CronJob())->all());
                return $this->textContent($rows);
            case 'system_status':
                $dbVersion = 'N/A';
                try { $dbVersion = Database::getInstance()->getConnection()->query('SELECT VERSION()')->fetchColumn(); } catch (Throwable $e) {}
                $status = [
                    'panel' => 'Web Control Panel',
                    'php' => PHP_VERSION,
                    'mysql' => $dbVersion,
                    'hostname' => gethostname(),
                    'domains' => (new Domain())->countAll(),
                    'databases' => (new DbAdmin())->countDatabases(),
                    'mailboxes' => count((new Mailbox())->getAll()),
                    'services' => [
                        'nginx' => Host::serviceStatus('nginx'),
                        'postfix' => Host::serviceStatus('postfix'),
                        'dovecot' => Host::serviceStatus('dovecot'),
                        'vsftpd' => Host::serviceStatus('vsftpd'),
                        'fail2ban' => Host::serviceStatus('fail2ban'),
                    ],
                    'hosting_helper' => Host::hasHelper(),
                ];
                return $this->textContent($status);
            default:
                throw new RuntimeException('Unknown tool: ' . $name);
        }
    }

    private function textContent($data) {
        return ['content' => [['type' => 'text', 'text' => json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)]]];
    }
}
