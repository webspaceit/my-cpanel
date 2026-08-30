import { Head, useForm } from '@inertiajs/react';
import { Cpu, RefreshCw } from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

export default function Metrics({ cpu_usage, services }: { cpu_usage: number; services: any[] }) {
    const restartForm = useForm({ service: '' });

    const restartService = (name: string) => {
        restartForm.setData('service', name);
        restartForm.post('/cpanel/restart-service');
    };

    return (
        <>
            <Head title="cPanel - Metrics" />
            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading title="Metrics" description="Resource usage and service status" />

                <div className="grid gap-4 md:grid-cols-3">
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between pb-2">
                            <CardTitle className="text-sm font-medium">CPU Usage</CardTitle><Cpu className="h-4 w-4 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <div className="text-2xl font-bold">{cpu_usage}%</div>
                            <div className="mt-2 h-2 w-full rounded-full bg-muted">
                                <div className="h-2 rounded-full bg-yellow-500" style={{ width: `${cpu_usage}%` }} />
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <div>
                    <h2 className="mb-3 text-lg font-semibold">Services</h2>
                    <div className="overflow-x-auto rounded-lg border">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b bg-muted/50">
                                    <th className="px-4 py-3 text-left font-medium">Service</th>
                                    <th className="px-4 py-3 text-left font-medium">Status</th>
                                    <th className="px-4 py-3 text-left font-medium">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                {services.map((s: any) => (
                                    <tr key={s.name} className="border-b transition-colors hover:bg-muted/50">
                                        <td className="px-4 py-3 font-medium">{s.name}</td>
                                        <td className="px-4 py-3">
                                            <Badge variant={s.status === 'active' ? 'default' : 'destructive'}>{s.status}</Badge>
                                        </td>
                                        <td className="px-4 py-3">
                                            <Button variant="outline" size="sm" onClick={() => restartService(s.name)} disabled={restartForm.processing}>
                                                <RefreshCw className="h-3 w-3" /> Restart
                                            </Button>
                                        </td>
                                    </tr>
                                ))}
                                {services.length === 0 && <tr><td colSpan={3} className="px-4 py-8 text-center text-muted-foreground">No services detected.</td></tr>}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </>
    );
}

Metrics.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: '/dashboard' },
        { title: 'cPanel', href: '/cpanel' },
        { title: 'Metrics', href: '/cpanel/metrics' },
    ],
};
