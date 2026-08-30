import { Head } from '@inertiajs/react';
import { Mail, Forward } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

export default function Emails({ accounts, forwarders, max_accounts, disk_usage_total, disk_quota_total }: { accounts: any[]; forwarders: any[]; max_accounts: number; disk_usage_total: string; disk_quota_total: string }) {
    return (
        <>
            <Head title="cPanel - Email Accounts" />
            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">Email Accounts</h1>
                    <p className="text-sm text-muted-foreground">Manage email accounts and forwarders</p>
                </div>

                <div className="grid gap-4 md:grid-cols-3">
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between pb-2">
                            <CardTitle className="text-sm font-medium">Accounts</CardTitle>
                            <Mail className="h-4 w-4 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <div className="text-2xl font-bold">{accounts.length} / {max_accounts}</div>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between pb-2">
                            <CardTitle className="text-sm font-medium">Disk Usage</CardTitle>
                            <Mail className="h-4 w-4 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <div className="text-2xl font-bold">{disk_usage_total}</div>
                            <p className="text-xs text-muted-foreground">of {disk_quota_total}</p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between pb-2">
                            <CardTitle className="text-sm font-medium">Forwarders</CardTitle>
                            <Forward className="h-4 w-4 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <div className="text-2xl font-bold">{forwarders.length}</div>
                        </CardContent>
                    </Card>
                </div>

                <div>
                    <h2 className="mb-3 text-lg font-semibold">Email Accounts</h2>
                    <div className="overflow-x-auto rounded-lg border">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b bg-muted/50">
                                    <th className="px-4 py-3 text-left font-medium">Email</th>
                                    <th className="px-4 py-3 text-left font-medium">Usage</th>
                                    <th className="px-4 py-3 text-left font-medium">Quota</th>
                                    <th className="px-4 py-3 text-left font-medium">Forwarders</th>
                                    <th className="px-4 py-3 text-left font-medium">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                {accounts.map((a: any) => (
                                    <tr key={a.email} className="border-b transition-colors hover:bg-muted/50">
                                        <td className="px-4 py-3 font-medium">{a.email}</td>
                                        <td className="px-4 py-3 text-muted-foreground">{a.disk_usage}</td>
                                        <td className="px-4 py-3 text-muted-foreground">{a.quota}</td>
                                        <td className="px-4 py-3">{a.forwarders}</td>
                                        <td className="px-4 py-3">
                                            <Badge variant={a.status === 'active' ? 'default' : 'destructive'}>{a.status}</Badge>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>

                {forwarders.length > 0 && (
                    <div>
                        <h2 className="mb-3 text-lg font-semibold">Forwarders</h2>
                        <div className="overflow-x-auto rounded-lg border">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b bg-muted/50">
                                        <th className="px-4 py-3 text-left font-medium">From</th>
                                        <th className="px-4 py-3 text-left font-medium">To</th>
                                        <th className="px-4 py-3 text-left font-medium">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {forwarders.map((f: any, i: number) => (
                                        <tr key={i} className="border-b transition-colors hover:bg-muted/50">
                                            <td className="px-4 py-3 font-medium">{f.from}</td>
                                            <td className="px-4 py-3 text-muted-foreground">{f.to}</td>
                                            <td className="px-4 py-3">
                                                <Badge variant={f.status === 'active' ? 'default' : 'secondary'}>{f.status}</Badge>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}
            </div>
        </>
    );
}

Emails.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: '/dashboard' },
        { title: 'cPanel', href: '/cpanel' },
        { title: 'Email', href: '/cpanel/emails' },
    ],
};
