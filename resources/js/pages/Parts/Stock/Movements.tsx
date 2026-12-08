import { router, usePage } from '@inertiajs/react';
import { AppLayout } from '@/layouts/app-layout';
import { ArrowLeft, ArrowDownLeft, ArrowUpRight, Activity } from 'lucide-react';

export default function Page() {
  const p = usePage().props as any;
  const part = p.part;
  const rows = p.movements?.data ?? [];
  const money = (value: any) => value == null ? '—' : '₹' + Number(value).toLocaleString('en-IN', { minimumFractionDigits: 2 });
  const applyFilter = (type: string) => router.get('/parts/catalogue/' + part.id + '/movements', type ? { movement_type: type } : {}, { preserveState: true, replace: true });
  return <AppLayout><div className="space-y-5">
    <div><a href="/parts/stock" className="inline-flex items-center gap-2 text-sm text-emerald-700"><ArrowLeft size={15}/> Spare parts stock</a><p className="mt-3 text-xs font-semibold uppercase tracking-wider text-emerald-700">Stock ledger</p><h1 className="mt-1 text-2xl font-semibold">{part.name}</h1><p className="text-sm text-slate-500">{part.sku} · Stock movement history</p></div>
    <div className="grid gap-3 sm:grid-cols-3">
      <div className="rounded-xl border bg-white p-4 dark:bg-slate-900"><Activity size={17}/><p className="mt-2 text-xs text-slate-500">Matching movements</p><p className="mt-1 text-2xl font-semibold">{p.summary?.count ?? 0}</p></div>
      <div className="rounded-xl border bg-white p-4 dark:bg-slate-900"><ArrowDownLeft size={17} className="text-emerald-700"/><p className="mt-2 text-xs text-slate-500">Inbound quantity</p><p className="mt-1 text-2xl font-semibold tabular-nums">{p.summary?.inbound ?? 0}</p></div>
      <div className="rounded-xl border bg-white p-4 dark:bg-slate-900"><ArrowUpRight size={17} className="text-amber-700"/><p className="mt-2 text-xs text-slate-500">Outbound quantity</p><p className="mt-1 text-2xl font-semibold tabular-nums">{p.summary?.outbound ?? 0}</p></div>
    </div>
    <div className="flex flex-wrap items-center justify-between gap-3"><h2 className="font-semibold">Movement history</h2><select value={p.filters?.movement_type ?? ''} onChange={e => applyFilter(e.target.value)} className="rounded-lg border px-3 py-2 text-sm dark:bg-slate-950"><option value="">All movement types</option>{(p.movementTypes ?? []).map((type: string) => <option key={type} value={type}>{type.replaceAll('_', ' ')}</option>)}</select></div>
    <section className="overflow-hidden rounded-xl border bg-white dark:bg-slate-900"><div className="overflow-x-auto"><table className="w-full min-w-[850px] text-left text-sm"><thead className="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-800"><tr>{['Movement','Date / time','Type','Location / bin','Quantity change','Unit cost','Reference','Notes'].map(label => <th key={label} className="p-3">{label}</th>)}</tr></thead><tbody className="divide-y dark:divide-slate-800">{rows.map((m: any) => <tr key={m.id}><td className="p-3 font-medium">{m.movement_number}</td><td className="p-3">{m.occurred_at ? new Date(m.occurred_at).toLocaleString('en-IN') : '—'}</td><td className="p-3 capitalize">{m.movement_type?.replaceAll('_', ' ')}</td><td className="p-3">{m.location?.name ?? '—'}{m.bin ? ' / ' + m.bin.code : ''}</td><td className={'p-3 font-semibold tabular-nums ' + (Number(m.quantity_delta) < 0 ? 'text-amber-700' : 'text-emerald-700')}>{Number(m.quantity_delta) > 0 ? '+' : ''}{m.quantity_delta}</td><td className="p-3">{money(m.unit_cost)}</td><td className="p-3">{m.reference_type ? m.reference_type.split('\\\\').pop() : '—'}{m.reference_id ? ' #' + m.reference_id : ''}</td><td className="max-w-[220px] whitespace-pre-wrap p-3 text-xs text-slate-500">{m.notes ?? '—'}</td></tr>)}{!rows.length && <tr><td colSpan={8} className="p-10 text-center text-slate-500">No movements match this filter.</td></tr>}</tbody></table></div>
      <div className="flex flex-wrap items-center justify-between gap-3 border-t p-3 dark:border-slate-800"><span className="text-xs text-slate-500">{p.movements?.total ?? 0} movements · Page {p.movements?.current_page ?? 1} of {p.movements?.last_page ?? 1}</span><div className="flex flex-wrap gap-1">{(p.movements?.links ?? []).map((link: any, i: number) => <button key={i} disabled={!link.url} onClick={() => link.url && router.visit(link.url, { preserveScroll: true })} className={'rounded border px-3 py-1.5 text-xs disabled:opacity-40 ' + (link.active ? 'bg-emerald-700 text-white' : 'dark:border-slate-700')} dangerouslySetInnerHTML={{ __html: link.label }} />)}</div></div>
    </section>
  </div></AppLayout>;
}
