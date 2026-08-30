import { Head, useForm } from '@inertiajs/react';
import { Shield, ShieldCheck } from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export default function Ssl({ certificates }: { certificates: any[] }) {
    const form = useForm({ domain: '' });
    const installSsl = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/cpanel/ssl/install');
    };

    return (
        <>
            <Head title="cPanel - SSL/TLS" />
            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading title="SSL/TLS" description="Manage SSL certificates for your domains" />

                <Card className="max-w-lg">
                    <CardHeader><CardTitle className="flex items-center gap-2"><ShieldCheck className="h-4 w-4" /> Install Let's Encrypt SSL</CardTitle></CardHeader>
                    <CardContent>
                        <form onSubmit={installSsl} className="flex items-end gap-3">
                            <div className="flex-1 space-y-1">
                                <Label htmlFor="domain">Domain</Label>
                                <Input id="domain" value={form.data.domain} onChange={e => form.setData('domain', e.target.value)} placeholder="example.com" required />
                            </div>
                            <Button type="submit" disabled={form.processing}>Install</Button>
                        </form>
                    </CardContent>
                </Card>

                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b bg-muted/50">
                                <th className="px-4 py-3 text-left font-medium">Domain</th>
                                <th className="px-4 py-3 text-left font-medium">Issuer</th>
                                <th className="px-4 py-3 text-left font-medium">Type</th>
                                <th className="px-4 py-3 text-left font-medium">Expires</th>
                                <th className="px-4 py-3 text-left font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            {certificates.map((c: any) => (
                                <tr key={c.domain} className="border-b transition-colors hover:bg-muted/50">
                                    <td className="flex items-center gap-2 px-4 py-3 font-medium">
                                        {c.status === 'active' ? <ShieldCheck className="h-4 w-4 text-green-500" /> : <Shield className="h-4 w-4 text-muted-foreground" />}
                                        {c.domain}
                                    </td>
                                    <td className="px-4 py-3 text-muted-foreground">{c.issuer}</td>
                                    <td className="px-4 py-3"><Badge variant="outline">{c.type}</Badge></td>
                                    <td className="px-4 py-3 text-muted-foreground">{c.expires}</td>
                                    <td className="px-4 py-3"><Badge variant={c.status === 'active' ? 'default' : 'destructive'}>{c.status}</Badge></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}

Ssl.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: '/dashboard' },
        { title: 'cPanel', href: '/cpanel' },
        { title: 'SSL/TLS', href: '/cpanel/ssl' },
    ],
};
