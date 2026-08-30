import { Head } from '@inertiajs/react';
import { ArrowRightFromLine, FileCode, Settings } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

export default function Advanced({ redirects, indexes, php_settings }: { redirects: any[]; indexes: any[]; php_settings: any }) {
    return (
        <>
            <Head title="cPanel - Advanced" />
            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">Advanced</h1>
                    <p className="text-sm text-muted-foreground">Redirects, indexes, and PHP settings</p>
                </div>

                <Card>
                    <CardHeader>
                        <div className="flex items-center gap-2">
                            <Settings className="h-4 w-4 text-muted-foreground" />
                            <CardTitle className="text-sm font-medium">PHP Settings</CardTitle>
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            {Object.entries(php_settings).map(([key, value]) => (
                                <div key={key} className="rounded-lg border p-3">
                                    <p className="text-xs uppercase text-muted-foreground">{key.replace(/_/g, ' ')}</p>
                                    <p className="mt-1 font-mono text-sm font-medium">{String(value)}{key === 'memory_limit' || key === 'upload_max_filesize' || key === 'post_max_size' ? '' : key.includes('time') ? 's' : ''}</p>
                                </div>
                            ))}
                        </div>
                    </CardContent>
                </Card>

                <div>
                    <h2 className="mb-3 flex items-center gap-2 text-lg font-semibold">
                        <ArrowRightFromLine className="h-4 w-4" /> Redirects
                    </h2>
                    <div className="overflow-x-auto rounded-lg border">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b bg-muted/50">
                                    <th className="px-4 py-3 text-left font-medium">From</th>
                                    <th className="px-4 py-3 text-left font-medium">To</th>
                                    <th className="px-4 py-3 text-left font-medium">Type</th>
                                    <th className="px-4 py-3 text-left font-medium">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                {redirects.map((r: any, i: number) => (
                                    <tr key={i} className="border-b transition-colors hover:bg-muted/50">
                                        <td className="px-4 py-3 font-mono text-xs">{r.from}</td>
                                        <td className="px-4 py-3 font-mono text-xs text-muted-foreground">{r.to}</td>
                                        <td className="px-4 py-3"><Badge variant="outline">{r.type}</Badge></td>
                                        <td className="px-4 py-3"><Badge variant={r.status === 'active' ? 'default' : 'secondary'}>{r.status}</Badge></td>
                                    </tr>
                                ))}
                                {redirects.length === 0 && (
                                    <tr>
                                        <td colSpan={4} className="px-4 py-8 text-center text-muted-foreground">No redirects configured.</td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>
                    <h2 className="mb-3 flex items-center gap-2 text-lg font-semibold">
                        <FileCode className="h-4 w-4" /> Indexes
                    </h2>
                    <div className="overflow-x-auto rounded-lg border">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b bg-muted/50">
                                    <th className="px-4 py-3 text-left font-medium">Directory</th>
                                    <th className="px-4 py-3 text-left font-medium">Index Files</th>
                                </tr>
                            </thead>
                            <tbody>
                                {indexes.map((idx: any) => (
                                    <tr key={idx.directory} className="border-b transition-colors hover:bg-muted/50">
                                        <td className="px-4 py-3 font-mono text-xs">{idx.directory}</td>
                                        <td className="px-4 py-3 font-mono text-xs text-muted-foreground">{idx.index_type}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </>
    );
}

Advanced.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: '/dashboard' },
        { title: 'cPanel', href: '/cpanel' },
        { title: 'Advanced', href: '/cpanel/advanced' },
    ],
};
