import { Head, useForm } from '@inertiajs/react';
import { Database, User, Plus, Trash2, Key } from 'lucide-react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export default function Databases({ databases, database_users }: { databases: any[]; database_users: any[] }) {
    const dbForm = useForm({ name: '' });
    const userForm = useForm({ username: '', password: '' });
    const dropForm = useForm({ name: '' });
    const grantForm = useForm({ user: '', database: '' });

    const createDb = (e: React.FormEvent) => {
 e.preventDefault(); dbForm.post('/cpanel/databases/create'); 
};
    const createUser = (e: React.FormEvent) => {
 e.preventDefault(); userForm.post('/cpanel/databases/create-user'); 
};
    const dropDb = (name: string) => {
 dropForm.setData('name', name); dropForm.post('/cpanel/databases/drop'); 
};
    const grantAll = () => grantForm.post('/cpanel/databases/grant');

    return (
        <>
            <Head title="cPanel - MySQL Databases" />
            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading title="MySQL Databases" description="Create and manage MySQL databases and users" />

                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader><CardTitle className="flex items-center gap-2"><Plus className="h-4 w-4" /> Create Database</CardTitle></CardHeader>
                        <CardContent>
                            <form onSubmit={createDb} className="flex items-end gap-3">
                                <div className="flex-1 space-y-1">
                                    <Label htmlFor="dbname">Database Name</Label>
                                    <Input id="dbname" value={dbForm.data.name} onChange={e => dbForm.setData('name', e.target.value)} placeholder="my_database" required />
                                    {dbForm.errors.name && <p className="text-xs text-red-500">{dbForm.errors.name}</p>}
                                </div>
                                <Button type="submit" disabled={dbForm.processing}><Plus className="h-4 w-4" /> Create</Button>
                            </form>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader><CardTitle className="flex items-center gap-2"><User className="h-4 w-4" /> Create User</CardTitle></CardHeader>
                        <CardContent>
                            <form onSubmit={createUser} className="space-y-3">
                                <div className="space-y-1">
                                    <Label htmlFor="username">Username</Label>
                                    <Input id="username" value={userForm.data.username} onChange={e => userForm.setData('username', e.target.value)} placeholder="db_user" required />
                                </div>
                                <div className="space-y-1">
                                    <Label htmlFor="password">Password</Label>
                                    <Input id="password" type="password" value={userForm.data.password} onChange={e => userForm.setData('password', e.target.value)} required />
                                </div>
                                {userForm.errors.username && <p className="text-xs text-red-500">{userForm.errors.username}</p>}
                                <Button type="submit" disabled={userForm.processing}><User className="h-4 w-4" /> Create User</Button>
                            </form>
                        </CardContent>
                    </Card>
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader><CardTitle className="flex items-center gap-2"><Key className="h-4 w-4" /> Grant Privileges</CardTitle></CardHeader>
                        <CardContent>
                            <form onSubmit={grantAll} className="space-y-3">
                                <div className="space-y-1">
                                    <Label htmlFor="grant-user">User</Label>
                                    <Input id="grant-user" value={grantForm.data.user} onChange={e => grantForm.setData('user', e.target.value)} placeholder="user@localhost" required />
                                </div>
                                <div className="space-y-1">
                                    <Label htmlFor="grant-db">Database</Label>
                                    <Input id="grant-db" value={grantForm.data.database} onChange={e => grantForm.setData('database', e.target.value)} placeholder="database_name" required />
                                </div>
                                <Button type="submit" disabled={grantForm.processing}>Grant All Privileges</Button>
                            </form>
                        </CardContent>
                    </Card>
                </div>

                <div>
                    <h2 className="mb-3 text-lg font-semibold">Databases ({databases.length})</h2>
                    <div className="overflow-x-auto rounded-lg border">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b bg-muted/50">
                                    <th className="px-4 py-3 text-left font-medium">Name</th>
                                    <th className="px-4 py-3 text-left font-medium">Size</th>
                                    <th className="px-4 py-3 text-left font-medium">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                {databases.map((db: any) => (
                                    <tr key={db.name} className="border-b transition-colors hover:bg-muted/50">
                                        <td className="flex items-center gap-2 px-4 py-3 font-medium"><Database className="h-4 w-4 text-blue-500" /> {db.name}</td>
                                        <td className="px-4 py-3 text-muted-foreground">{db.size}</td>
                                        <td className="px-4 py-3">
                                            <Button variant="destructive" size="sm" onClick={() => dropDb(db.name)}><Trash2 className="h-3 w-3" /> Drop</Button>
                                        </td>
                                    </tr>
                                ))}
                                {databases.length === 0 && <tr><td colSpan={3} className="px-4 py-8 text-center text-muted-foreground">No databases found.</td></tr>}
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>
                    <h2 className="mb-3 text-lg font-semibold">Database Users ({database_users.length})</h2>
                    <div className="overflow-x-auto rounded-lg border">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b bg-muted/50">
                                    <th className="px-4 py-3 text-left font-medium">Username</th>
                                </tr>
                            </thead>
                            <tbody>
                                {database_users.map((u: any) => (
                                    <tr key={u.name} className="border-b transition-colors hover:bg-muted/50">
                                        <td className="px-4 py-3 font-medium">{u.name}</td>
                                    </tr>
                                ))}
                                {database_users.length === 0 && <tr><td className="px-4 py-8 text-center text-muted-foreground">No users found.</td></tr>}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </>
    );
}

Databases.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: '/dashboard' },
        { title: 'cPanel', href: '/cpanel' },
        { title: 'Databases', href: '/cpanel/databases' },
    ],
};
