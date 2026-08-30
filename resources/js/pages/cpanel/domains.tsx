import { Head, useForm } from '@inertiajs/react';
import { Globe, ShieldCheck, Plus } from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export default function Domains({ domains, ssl_certificates }: { domains: any[]; ssl_certificates: any[] }) {
    const domainForm = useForm({ domain: '' });
    const sslForm = useForm({ domain: '' });

    const createDomain = (e: React.FormEvent) => {
 e.preventDefault(); domainForm.post('/cpanel/domains/create'); 
};
    const installSsl = (e: React.FormEvent) => {
 e.preventDefault(); sslForm.post('/cpanel/ssl/install'); 
};

    return (
        <>
            <Head title="cPanel - Domains" />
            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading title="Domains" description="Manage domains and subdomains" />

                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader><CardTitle className="flex items-center gap-2"><Plus className="h-4 w-4" /> Add Domain</CardTitle></CardHeader>
                        <CardContent>
                            <form onSubmit={createDomain} className="flex items-end gap-3">
                                <div className="flex-1 space-y-1">
                                    <Label htmlFor="domain">Domain</Label>
                                    <Input id="domain" value={domainForm.data.domain} onChange={e => domainForm.setData('domain', e.target.value)} placeholder="example.com" required />
                                </div>
                                <Button type="submit" disabled={domainForm.processing}><Plus className="h-4 w-4" /> Add</Button>
                            </form>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader><CardTitle className="flex items-center gap-2"><ShieldCheck className="h-4 w-4" /> Install SSL</CardTitle></CardHeader>
                        <CardContent>
                            <form onSubmit={installSsl} className="flex items-end gap-3">
                                <div className="flex-1 space-y-1">
                                    <Label htmlFor="ssl-domain">Domain</Label>
                                    <Input id="ssl-domain" value={sslForm.data.domain} onChange={e => sslForm.setData('domain', e.target.value)} placeholder="example.com" required />
                                </div>
                                <Button type="submit" disabled={sslForm.processing}>Install SSL</Button>
                            </form>
                        </CardContent>
                    </Card>
                </div>

                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b bg-muted/50">
                                <th className="px-4 py-3 text-left font-medium">Domain</th>
                                <th className="px-4 py-3 text-left font-medium">Type</th>
                                <th className="px-4 py-3 text-left font-medium">Document Root</th>
                                <th className="px-4 py-3 text-left font-medium">SSL</th>
                            </tr>
                        </thead>
                        <tbody>
                            {domains.map((d: any) => (
                                <tr key={d.name} className="border-b transition-colors hover:bg-muted/50">
                                    <td className="flex items-center gap-2 px-4 py-3 font-medium">
                                        <Globe className="h-4 w-4 text-blue-500" /> {d.name}
                                    </td>
                                    <td className="px-4 py-3">
                                        <Badge variant={d.type === 'main' ? 'default' : 'secondary'}>{d.type}</Badge>
                                    </td>
                                    <td className="px-4 py-3 font-mono text-xs text-muted-foreground">{d.document_root}</td>
                                    <td className="px-4 py-3">
                                        {ssl_certificates?.some((c: any) => c.domain === d.name)
                                            ? <ShieldCheck className="h-4 w-4 text-green-500" />
                                            : <span className="text-muted-foreground">—</span>}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}

Domains.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: '/dashboard' },
        { title: 'cPanel', href: '/cpanel' },
        { title: 'Domains', href: '/cpanel/domains' },
    ],
};
