import { PropsWithChildren, useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import { Menu, Search, Bell, PanelLeftClose, PanelLeftOpen } from 'lucide-react';
import { AppNavigation } from '@/components/app/app-navigation';
import type { SharedPageProps } from '@/types/navigation';

export function AppLayout({ children }: PropsWithChildren) {
  const { auth, app, flash } = usePage<SharedPageProps>().props;
  const [collapsed, setCollapsed] = useState(false);
  const [mobileOpen, setMobileOpen] = useState(false);
  return <div className="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
    <aside className={`fixed inset-y-0 left-0 z-30 hidden border-r border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900 lg:block ${collapsed ? 'w-[76px]' : 'w-64'}`}>
      <Link href="/dashboard" className="flex h-16 items-center gap-3 border-b px-4"><span className="grid size-9 place-items-center rounded-lg bg-emerald-600 font-bold text-white">EV</span>{!collapsed && <span><b className="block text-sm">EV Dealership</b><small className="text-slate-500">Management System</small></span>}</Link>
      <div className="h-[calc(100vh-8rem)] overflow-y-auto">{!collapsed && <AppNavigation />}</div>
      <button className="absolute inset-x-2 bottom-3 flex items-center justify-center gap-2 rounded-md border p-2 text-xs" onClick={() => setCollapsed(v => !v)}>{collapsed ? <PanelLeftOpen size={16}/> : <><PanelLeftClose size={16}/> Collapse</>}</button>
    </aside>
    <div className={collapsed ? 'lg:pl-[76px]' : 'lg:pl-64'}>
      <header className="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/95 px-4 backdrop-blur dark:border-slate-800 dark:bg-slate-900/95">
        <button className="rounded-md p-2 lg:hidden" onClick={() => setMobileOpen(v => !v)} aria-label="Open navigation"><Menu size={20}/></button>
        <span className="hidden text-sm text-slate-500 md:block">{app?.showroomName ?? 'Showroom'}</span>
        <div className="ml-auto flex w-full max-w-sm items-center gap-2 rounded-lg border px-3 py-2 text-sm text-slate-400"><Search size={16}/><input className="w-full bg-transparent outline-none" placeholder="Search customers, vehicles, job cards…" aria-label="Global search"/></div>
        <button className="rounded-md p-2" aria-label="Notifications"><Bell size={19}/></button>
        <span className="hidden max-w-36 truncate text-sm font-medium sm:block">{auth.user?.name ?? 'User'}</span>
      </header>
      {mobileOpen && <div className="fixed inset-0 z-40 bg-black/40 lg:hidden" onClick={() => setMobileOpen(false)}><div className="h-full w-72 bg-white dark:bg-slate-900" onClick={e => e.stopPropagation()}><AppNavigation onNavigate={() => setMobileOpen(false)}/></div></div>}
      <main className="mx-auto max-w-[1600px] space-y-5 p-4 md:p-6">
        {flash?.success && <div role="status" className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{flash.success}</div>}
        {flash?.error && <div role="alert" className="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{flash.error}</div>}
        {children}
      </main>
    </div>
  </div>;
}
