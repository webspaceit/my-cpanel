import { Head, Link } from '@inertiajs/react';
import { AlertCircle, Database, FileArchive, Globe, HardDrive, Mail, Server, Shield, Users } from 'lucide-react';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import cpanel from '@/routes/cpanel';

export default function CpanelDashboard({ stats }: { stats: any }) {
    const connected = stats?.connected;
    const error = stats?.error;

    return (
        <>
            <Head title="cPanel - Dashboard" />
            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">Server Dashboard</h1>
                    {connected && (
                        <p className="text-sm text-muted-foreground">
                            {stats.server_uptime} uptime &middot; PHP {stats.php_version} &middot; MySQL {stats.mysql_version} &middot; CPU: {stats.cpu_usage}%
                        </p>
                    )}
                </div>

                {!connected && (
                    <Alert variant="destructive">
                        <AlertCircle className="h-4 w-4" />
                        <AlertTitle>Not Connected</AlertTitle>
                        <AlertDescription>
                            {error ? `SSH Error: ${error}` : 'Configure VPS_HOST, VPS_USERNAME, and VPS_PASSWORD (or VPS_KEY_PATH) in your .env file.'}
                        </AlertDescription>
                    </Alert>
                )}

                {connected && (
                    <>
                        <div className="grid gap-4 md:grid-cols-3">
                            <Card>
                                <CardHeader className="flex flex-row items-center justify-between pb-2">
                                    <CardTitle className="text-sm font-medium">Disk Usage</CardTitle>
                                    <HardDrive className="h-4 w-4 text-blue-500" />
                                </CardHeader>
                                <CardContent>
                                    <div className="text-2xl font-bold">{stats.disk_usage.used} GB / {stats.disk_usage.total} GB</div>
                                    <div className="mt-3 h-2 w-full rounded-full bg-muted">
                                        <div className="h-2 rounded-full bg-blue-500" style={{ width: `${(stats.disk_usage.used / stats.disk_usage.total) * 100}%` }} />
                                    </div>
                                </CardContent>
                            </Card>
                            <Card>
                                <CardHeader className="flex flex-row items-center justify-between pb-2">
                                    <CardTitle className="text-sm font-medium">Memory</CardTitle>
                                    <Server className="h-4 w-4 text-purple-500" />
                                </CardHeader>
                                <CardContent>
                                    <div className="text-2xl font-bold">{stats.memory_usage.used} MB / {stats.memory_usage.total} MB</div>
                                    <div className="mt-3 h-2 w-full rounded-full bg-muted">
                                        <div className="h-2 rounded-full bg-purple-500" style={{ width: `${(stats.memory_usage.used / stats.memory_usage.total) * 100}%` }} />
                                    </div>
                                </CardContent>
                            </Card>
                            <Card>
                                <CardHeader className="flex flex-row items-center justify-between pb-2">
                                    <CardTitle className="text-sm font-medium">CPU</CardTitle>
                                    <Server className="h-4 w-4 text-green-500" />
                                </CardHeader>
                                <CardContent>
                                    <div className="text-2xl font-bold">{stats.cpu_usage}%</div>
                                    <div className="mt-3 h-2 w-full rounded-full bg-muted">
                                        <div className="h-2 rounded-full bg-green-500" style={{ width: `${stats.cpu_usage}%` }} />
                                    </div>
                                </CardContent>
                            </Card>
                        </div>

                        <div>
                            <h2 className="mb-4 text-lg font-semibold">Quick Links</h2>
                            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                {[
                                    { label: 'File Manager', icon: FileArchive, href: cpanel.files(), desc: 'Manage your website files' },
                                    { label: 'Databases', icon: Database, href: cpanel.databases(), desc: 'Create and manage databases' },
                                    { label: 'Domains', icon: Globe, href: cpanel.domains(), desc: 'Manage domains & subdomains' },
                                    { label: 'Email', icon: Mail, href: cpanel.emails(), desc: 'Manage email accounts' },
                                    { label: 'FTP', icon: Users, href: cpanel.ftp(), desc: 'Manage FTP access' },
                                    { label: 'Backups', icon: FileArchive, href: cpanel.backups(), desc: 'Backup your account' },
                                    { label: 'SSL/TLS', icon: Shield, href: cpanel.ssl(), desc: 'Manage SSL certificates' },
                                    { label: 'Metrics', icon: Server, href: cpanel.metrics(), desc: 'View resource usage' },
                                ].map((link) => (
                                    <Link key={link.label} href={link.href}>
                                        <Card className="h-full transition-colors hover:bg-accent/50">
                                            <CardContent className="flex flex-col items-center gap-3 pt-6 text-center">
                                                <div className="flex h-12 w-12 items-center justify-center rounded-lg bg-primary/10">
                                                    <link.icon className="h-6 w-6 text-primary" />
                                                </div>
                                                <div>
                                                    <p className="font-medium">{link.label}</p>
                                                    <p className="text-xs text-muted-foreground">{link.desc}</p>
                                                </div>
                                            </CardContent>
                                        </Card>
                                    </Link>
                                ))}
                            </div>
                        </div>

                        <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                            <Card>
                                <CardHeader><CardTitle className="text-sm">Usage Summary</CardTitle></CardHeader>
                                <CardContent className="space-y-3 text-sm">
                                    {[
                                        { label: 'Databases', value: stats.databases },
                                        { label: 'Email Accounts', value: stats.email_accounts },
                                        { label: 'FTP Accounts', value: stats.ftp_accounts },
                                        { label: 'Domains', value: stats.domains },
                                        { label: 'SSL Certificates', value: stats.ssl_certificates },
                                    ].map((item) => (
                                        <div key={item.label} className="flex items-center justify-between">
                                            <span className="text-muted-foreground">{item.label}</span>
                                            <span className="font-medium">{item.value}</span>
                                        </div>
                                    ))}
                                </CardContent>
                            </Card>
                            {stats.services?.length > 0 && (
                                <Card>
                                    <CardHeader><CardTitle className="text-sm">Services</CardTitle></CardHeader>
                                    <CardContent className="space-y-2 text-sm">
                                        {stats.services.map((s: any) => (
                                            <div key={s.name} className="flex items-center justify-between">
                                                <span className="font-mono text-xs">{s.name}</span>
                                                <Badge variant={s.status === 'active' ? 'default' : 'destructive'} className="text-xs">{s.status}</Badge>
                                            </div>
                                        ))}
                                    </CardContent>
                                </Card>
                            )}
                        </div>
                    </>
                )}
            </div>
        </>
    );
}

CpanelDashboard.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: '/dashboard' },
        { title: 'cPanel', href: '/cpanel' },
    ],
};
