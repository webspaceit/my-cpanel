import { Link } from '@inertiajs/react';
import {
    Database, FileArchive, FileCode, Globe,
    HardDrive, LayoutGrid, Mail, Server, Shield, Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarGroup,
    SidebarGroupLabel,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { dashboard } from '@/routes';
import cpanel from '@/routes/cpanel';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
];

const cpanelNavItems: NavItem[] = [
    { title: 'cPanel Home', href: cpanel.dashboard(), icon: Server },
    { title: 'File Manager', href: cpanel.files(), icon: FileArchive },
    { title: 'Databases', href: cpanel.databases(), icon: Database },
    { title: 'Domains', href: cpanel.domains(), icon: Globe },
    { title: 'Email', href: cpanel.emails(), icon: Mail },
    { title: 'FTP', href: cpanel.ftp(), icon: Users },
    { title: 'Backups', href: cpanel.backups(), icon: HardDrive },
    { title: 'SSL/TLS', href: cpanel.ssl(), icon: Shield },
    { title: 'Metrics', href: cpanel.metrics(), icon: FileCode },
    { title: 'Advanced', href: cpanel.advanced(), icon: Globe },
];

export function AppSidebar() {
    const { isCurrentUrl } = useCurrentUrl();

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />

                <SidebarGroup className="px-2 py-0">
                    <SidebarGroupLabel>cPanel</SidebarGroupLabel>
                    <SidebarMenu>
                        {cpanelNavItems.map((item) => (
                            <SidebarMenuItem key={item.title}>
                                <SidebarMenuButton
                                    asChild
                                    isActive={isCurrentUrl(item.href)}
                                    tooltip={{ children: item.title }}
                                >
                                    <Link href={item.href} prefetch>
                                        {item.icon && <item.icon />}
                                        <span>{item.title}</span>
                                    </Link>
                                </SidebarMenuButton>
                            </SidebarMenuItem>
                        ))}
                    </SidebarMenu>
                </SidebarGroup>
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
