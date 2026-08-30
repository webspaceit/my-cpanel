import { Head, useForm } from '@inertiajs/react';
import { Download, Plus } from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

export default function Backups({ backups }: { backups: any[] }) {
    const form = useForm({});

    const createBackup = () => form.post('/cpanel/backups/create');

    return (
        <>
            <Head title="cPanel - Backups" />
            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <div className="flex items-center justify-between">
                    <Heading title="Backups" description="Manage your account backups" />
                    <Button onClick={createBackup} disabled={form.processing}>
                        <Plus className="h-4 w-4" /> Create Backup
                    </Button>
                </div>

                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b bg-muted/50">
                                <th className="px-4 py-3 text-left font-medium">Name</th>
                                <th className="px-4 py-3 text-left font-medium">Type</th>
                                <th className="px-4 py-3 text-left font-medium">Size</th>
                                <th className="px-4 py-3 text-left font-medium">Date</th>
                                <th className="px-4 py-3 text-left font-medium">Download</th>
                            </tr>
                        </thead>
                        <tbody>
                            {backups.map((b: any) => (
                                <tr key={b.name} className="border-b transition-colors hover:bg-muted/50">
                                    <td className="px-4 py-3 font-medium">{b.name}</td>
                                    <td className="px-4 py-3"><Badge variant="outline">{b.type}</Badge></td>
                                    <td className="px-4 py-3 text-muted-foreground">{b.size}</td>
                                    <td className="px-4 py-3 text-muted-foreground">{b.date}</td>
                                    <td className="px-4 py-3">
                                        <a href={`/cpanel/backups/${b.name}/download`} className="inline-flex items-center gap-1 text-blue-500 hover:text-blue-700">
                                            <Download className="h-3.5 w-3.5" /> Download
                                        </a>
                                    </td>
                                </tr>
                            ))}
                            {backups.length === 0 && <tr><td colSpan={5} className="px-4 py-8 text-center text-muted-foreground">No backups found.</td></tr>}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}

Backups.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: '/dashboard' },
        { title: 'cPanel', href: '/cpanel' },
        { title: 'Backups', href: '/cpanel/backups' },
    ],
};
