import { Head } from '@inertiajs/react';
import { File, Folder, HardDrive } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

export default function FileManager({ directories, disk_usage_percent, inode_usage_percent }: { directories: any[]; disk_usage_percent: number; inode_usage_percent: number }) {
    return (
        <>
            <Head title="cPanel - File Manager" />
            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">File Manager</h1>
                    <p className="text-sm text-muted-foreground">Manage your website files and directories</p>
                </div>

                <div className="grid gap-4 md:grid-cols-2">
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between pb-2">
                            <CardTitle className="text-sm font-medium">Disk Usage</CardTitle>
                            <HardDrive className="h-4 w-4 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <div className="text-2xl font-bold">{disk_usage_percent}%</div>
                            <div className="mt-2 h-2 w-full rounded-full bg-muted">
                                <div className="h-2 rounded-full bg-blue-500" style={{ width: `${disk_usage_percent}%` }} />
                            </div>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between pb-2">
                            <CardTitle className="text-sm font-medium">Inode Usage</CardTitle>
                            <HardDrive className="h-4 w-4 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <div className="text-2xl font-bold">{inode_usage_percent}%</div>
                            <div className="mt-2 h-2 w-full rounded-full bg-muted">
                                <div className="h-2 rounded-full bg-green-500" style={{ width: `${inode_usage_percent}%` }} />
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b bg-muted/50">
                                <th className="px-4 py-3 text-left font-medium">Name</th>
                                <th className="px-4 py-3 text-left font-medium">Type</th>
                                <th className="px-4 py-3 text-left font-medium">Size</th>
                                <th className="px-4 py-3 text-left font-medium">Permissions</th>
                                <th className="px-4 py-3 text-left font-medium">Last Modified</th>
                            </tr>
                        </thead>
                        <tbody>
                            {directories.map((item: any) => (
                                <tr key={item.name} className="border-b transition-colors hover:bg-muted/50">
                                    <td className="flex items-center gap-2 px-4 py-3 font-medium">
                                        {item.type === 'directory' ? <Folder className="h-4 w-4 text-amber-500" /> : <File className="h-4 w-4 text-blue-500" />}
                                        {item.name}
                                    </td>
                                    <td className="px-4 py-3"><Badge variant={item.type === 'directory' ? 'secondary' : 'outline'}>{item.type}</Badge></td>
                                    <td className="px-4 py-3 text-muted-foreground">{item.size}</td>
                                    <td className="px-4 py-3"><code className="rounded bg-muted px-1.5 py-0.5 text-xs">{item.permissions}</code></td>
                                    <td className="px-4 py-3 text-muted-foreground">{item.modified}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}

FileManager.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: '/dashboard' },
        { title: 'cPanel', href: '/cpanel' },
        { title: 'File Manager', href: '/cpanel/files' },
    ],
};
