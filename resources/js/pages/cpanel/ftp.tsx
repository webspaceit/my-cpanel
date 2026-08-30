import { Head, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export default function Ftp({ accounts }: { accounts: any[] }) {
    const form = useForm({ username: '', password: '' });

    const createFtp = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/cpanel/ftp/create');
    };

    return (
        <>
            <Head title="cPanel - FTP Accounts" />
            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading title="FTP Accounts" description="Manage FTP accounts for file access" />

                <Card className="max-w-lg">
                    <CardHeader><CardTitle className="flex items-center gap-2"><Plus className="h-4 w-4" /> Create FTP Account</CardTitle></CardHeader>
                    <CardContent>
                        <form onSubmit={createFtp} className="space-y-3">
                            <div className="space-y-1">
                                <Label htmlFor="ftp-user">Username</Label>
                                <Input id="ftp-user" value={form.data.username} onChange={e => form.setData('username', e.target.value)} placeholder="ftp_user" required />
                            </div>
                            <div className="space-y-1">
                                <Label htmlFor="ftp-pass">Password</Label>
                                <Input id="ftp-pass" type="password" value={form.data.password} onChange={e => form.setData('password', e.target.value)} required />
                            </div>
                            <Button type="submit" disabled={form.processing}><Plus className="h-4 w-4" /> Create</Button>
                        </form>
                    </CardContent>
                </Card>

                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b bg-muted/50">
                                <th className="px-4 py-3 text-left font-medium">Username</th>
                                <th className="px-4 py-3 text-left font-medium">Directory</th>
                                <th className="px-4 py-3 text-left font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            {accounts.map((a: any) => (
                                <tr key={a.username} className="border-b transition-colors hover:bg-muted/50">
                                    <td className="px-4 py-3 font-medium">{a.username}</td>
                                    <td className="px-4 py-3 font-mono text-xs text-muted-foreground">{a.directory}</td>
                                    <td className="px-4 py-3"><Badge variant={a.status === 'active' ? 'default' : 'destructive'}>{a.status}</Badge></td>
                                </tr>
                            ))}
                            {accounts.length === 0 && <tr><td colSpan={3} className="px-4 py-8 text-center text-muted-foreground">No FTP accounts.</td></tr>}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}

Ftp.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: '/dashboard' },
        { title: 'cPanel', href: '/cpanel' },
        { title: 'FTP', href: '/cpanel/ftp' },
    ],
};
