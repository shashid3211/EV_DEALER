import { Head, router, useForm } from '@inertiajs/react';
import { AppLayout } from '@/layouts/app-layout';
import { FormEvent, useState } from 'react';

type RecordItem = {
  id: number; name: string; code: string; is_active: boolean;
  address?: string | null; hex_code?: string | null; description?: string | null;
  default_labour_rate?: string | number; default_unit_price?: string | number; default_tax_rate?: string | number | null; default_unit_rate?: string | number; item_type?: string; requires_reference?: boolean;
};
type Props = {
  stockLocations: RecordItem[]; colours: RecordItem[];
  serviceCategories: RecordItem[]; paymentMethods: RecordItem[]; quotationItems: RecordItem[]; invoiceItems: RecordItem[]; serviceEstimateItems: RecordItem[]; appointmentSources: RecordItem[];
  canManage: boolean;
};
type Kind = 'stock-location' | 'colour' | 'service-category' | 'payment-method' | 'quotation-item' | 'invoice-item' | 'service-estimate-item' | 'appointment-source';
type Editor = { kind: Kind; record?: RecordItem } | null;

const input = 'mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 dark:border-slate-700 dark:bg-slate-950';
const label = 'block text-sm font-medium text-slate-700 dark:text-slate-300';
const secondary = 'rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800';
const primary = 'rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 disabled:opacity-50';

const groups: { kind: Kind; title: string; description: string; field: keyof Props }[] = [
  { kind: 'stock-location', title: 'Stock locations', description: 'Showrooms, warehouses and stock holding locations', field: 'stockLocations' },
  { kind: 'colour', title: 'Vehicle colours', description: 'Colours available for vehicle catalogue and stock', field: 'colours' },
  { kind: 'service-category', title: 'Service categories', description: 'Workshop categories and default labour rates', field: 'serviceCategories' },
  { kind: 'payment-method', title: 'Payment methods', description: 'Payment options and reference requirements', field: 'paymentMethods' },
  { kind: 'quotation-item', title: 'Quotation line items', description: 'Reusable descriptions and default pricing for quotation documents', field: 'quotationItems' },
  { kind: 'invoice-item', title: 'Invoice line items', description: 'Reusable descriptions and default pricing for future invoice line selection', field: 'invoiceItems' },
  { kind: 'service-estimate-item', title: 'Service estimate items', description: 'Reusable labour and other line definitions for workshop estimates', field: 'serviceEstimateItems' },
  { kind: 'appointment-source', title: 'Appointment sources', description: 'Channels through which customers book workshop appointments', field: 'appointmentSources' },
];

function MasterEditor({ editor, onClose }: { editor: Exclude<Editor, null>; onClose: () => void }) {
  const r = editor.record;
  const form = useForm({
    name: r?.name ?? '',
    code: r?.code ?? '',
    description: r?.description ?? (editor.kind === 'stock-location' ? r?.address ?? '' : ''),
    hex_code: r?.hex_code ?? '',
    default_labour_rate: String(r?.default_labour_rate ?? ''),
    requires_reference: Boolean(r?.requires_reference),
    default_unit_price: String(r?.default_unit_price ?? '0'),
    default_tax_rate: r?.default_tax_rate == null ? '' : String(r.default_tax_rate),
    default_unit_rate: String(r?.default_unit_rate ?? '0'),
    item_type: r?.item_type ?? 'labour',
  });
  const title = groups.find(g => g.kind === editor.kind)?.title ?? 'Master record';
  const submit = (event: FormEvent) => {
    event.preventDefault();
    const catalogueKind = ['quotation-item', 'invoice-item', 'service-estimate-item', 'appointment-source'].includes(editor.kind);
    const base = editor.kind === 'invoice-item' ? 'invoice-items' : editor.kind === 'service-estimate-item' ? 'service-estimate-items' : editor.kind === 'appointment-source' ? 'appointment-sources' : 'quotation-items';
    const url = catalogueKind
      ? (r ? `/settings/${base}/${r.id}` : `/settings/${base}`)
      : (r ? `/settings/master-data/${editor.kind}/${r.id}` : '/settings/master-data');
    if (catalogueKind) {
      if (r) form.put(url, { onSuccess: onClose });
      else form.post(url, { onSuccess: onClose });
      return;
    }
    if (r) form.put(url, { onSuccess: onClose });
    else {
      form.transform((values) => ({ ...values, type: editor.kind.replaceAll('-', '_') }));
      form.post(url, { onSuccess: onClose });
    }
  };
  return <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4" role="dialog" aria-modal="true">
    <form onSubmit={submit} className="w-full max-w-xl space-y-4 rounded-2xl bg-white p-6 shadow-2xl dark:bg-slate-900">
      <header className="flex items-start justify-between"><div><h2 className="text-lg font-semibold">{r ? 'Edit' : 'Add'} {title}</h2><p className="mt-1 text-sm text-slate-500">Changes apply to future selections; historical transaction snapshots should remain unchanged.</p></div><button type="button" className={secondary} onClick={onClose}>Close</button></header>
      <label className={label}>Name<input required maxLength={120} className={input} value={form.data.name} onChange={e=>form.setData('name',e.target.value)}/>{form.errors.name&&<span className="text-xs text-red-600">{form.errors.name}</span>}</label>
      <label className={label}>Code<input required maxLength={30} className={input} value={form.data.code} onChange={e=>form.setData('code',e.target.value)}/>{form.errors.code&&<span className="text-xs text-red-600">{form.errors.code}</span>}</label>
      {editor.kind === 'stock-location' && <label className={label}>Address<textarea rows={3} className={input} value={form.data.description} onChange={e=>form.setData('description',e.target.value)}/></label>}
      {editor.kind === 'colour' && <label className={label}>Colour hex code<input type="text" placeholder="#16A34A" pattern="^#[0-9A-Fa-f]{6}$" className={input} value={form.data.hex_code} onChange={e=>form.setData('hex_code',e.target.value)}/></label>}
      {editor.kind === 'service-category' && <>
        <label className={label}>Description<textarea rows={3} className={input} value={form.data.description} onChange={e=>form.setData('description',e.target.value)}/></label>
        <label className={label}>Default labour rate (₹)<input type="number" min="0" step="0.01" className={input} value={form.data.default_labour_rate} onChange={e=>form.setData('default_labour_rate',e.target.value)}/></label>
      </>}
      {(editor.kind === 'quotation-item' || editor.kind === 'invoice-item') && <>
        <label className={label}>Document description<input required maxLength={240} className={input} value={form.data.description} onChange={e=>form.setData('description',e.target.value)}/></label>
        <label className={label}>Default unit price (₹)<input required type="number" min="0" step="0.01" className={input} value={form.data.default_unit_price} onChange={e=>form.setData('default_unit_price',e.target.value)}/></label>
        <label className={label}>Default tax rate (%)<input type="number" min="0" max="100" step="0.001" placeholder="Leave blank if not configured" className={input} value={form.data.default_tax_rate} onChange={e=>form.setData('default_tax_rate',e.target.value)}/></label>
      </>}
      {editor.kind === 'service-estimate-item' && <>
        <label className={label}>Estimate item type<select className={input} value={form.data.item_type} onChange={e=>form.setData('item_type',e.target.value)}><option value="labour">Labour</option><option value="other">Other</option></select></label>
        <label className={label}>Estimate description<input required maxLength={240} className={input} value={form.data.description} onChange={e=>form.setData('description',e.target.value)}/></label>
        <label className={label}>Default unit rate (₹)<input required type="number" min="0" step="0.01" className={input} value={form.data.default_unit_rate} onChange={e=>form.setData('default_unit_rate',e.target.value)}/></label>
      </>}
      {editor.kind === 'payment-method' && <label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={form.data.requires_reference} onChange={e=>form.setData('requires_reference',e.target.checked)}/>Requires transaction/reference number</label>}
      {Object.entries(form.errors).filter(([k])=>!['name','code'].includes(k)).map(([k,v])=><p key={k} className="text-sm text-red-600">{v}</p>)}
      <footer className="flex justify-end gap-2 border-t pt-4 dark:border-slate-800"><button type="button" className={secondary} onClick={onClose}>Cancel</button><button disabled={form.processing} className={primary}>{form.processing?'Saving…':'Save record'}</button></footer>
    </form>
  </div>;
}

export default function MasterDataIndex({ stockLocations, colours, serviceCategories, paymentMethods, quotationItems, invoiceItems, serviceEstimateItems, appointmentSources, canManage }: Props) {
  const [editor, setEditor] = useState<Editor>(null);
  const records: Record<Kind, RecordItem[]> = {
    'stock-location': stockLocations, colour: colours,
    'service-category': serviceCategories, 'payment-method': paymentMethods, 'quotation-item': quotationItems, 'invoice-item': invoiceItems, 'service-estimate-item': serviceEstimateItems, 'appointment-source': appointmentSources,
  };
  const deactivate = (kind: Kind, record: RecordItem) => {
    if (window.confirm(`Deactivate "${record.name}"? It will be unavailable for new selections.`)) {
      if (kind === 'quotation-item') router.patch(`/settings/quotation-items/${record.id}/deactivate`, {}, { preserveScroll: true });
      else if (kind === 'invoice-item') router.patch(`/settings/invoice-items/${record.id}/deactivate`, {}, { preserveScroll: true });
      else if (kind === 'service-estimate-item') router.patch(`/settings/service-estimate-items/${record.id}/deactivate`, {}, { preserveScroll: true });
      else if (kind === 'appointment-source') router.patch(`/settings/appointment-sources/${record.id}/deactivate`, {}, { preserveScroll: true });
      else router.patch(`/settings/master-data/${kind}/${record.id}/deactivate`, {}, { preserveScroll: true });
    }
  };
  return <AppLayout><div className="space-y-6">
    <Head title="Master data settings"/>
    <header><p className="text-sm font-semibold uppercase tracking-wider text-emerald-700">Administration</p><h1 className="mt-1 text-2xl font-bold tracking-tight">Master data</h1><p className="mt-1 text-sm text-slate-500">Manage the reusable reference values used across dealership workflows.</p></header>
    <div className="grid gap-4 xl:grid-cols-2">
      {groups.map(group => {
        const rows = records[group.kind] ?? [];
        return <section key={group.kind} className="overflow-hidden rounded-2xl border bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
          <header className="flex items-start justify-between gap-3 border-b bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-800/40"><div><h2 className="font-semibold">{group.title}</h2><p className="mt-1 text-xs text-slate-500">{group.description}</p><p className="mt-2 text-xs font-medium text-slate-500">{rows.length} records</p></div>{canManage&&<button className={primary} onClick={()=>setEditor({kind:group.kind})}>Add new</button>}</header>
          <div className="divide-y dark:divide-slate-800">
            {rows.map(record=><div key={record.id} className="flex items-center justify-between gap-3 p-4"><div className="min-w-0"><div className="flex flex-wrap items-center gap-2"><p className="truncate text-sm font-semibold">{record.name}</p><span className={`rounded-full px-2 py-0.5 text-[11px] font-semibold ${record.is_active?'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300':'bg-slate-100 text-slate-600 dark:bg-slate-800'}`}>{record.is_active?'Active':'Inactive'}</span></div><p className="mt-1 text-xs text-slate-500">{record.code}{group.kind==='colour'&&record.hex_code? ` · ${record.hex_code}`:''}{group.kind==='service-category'? ` · ₹${Number(record.default_labour_rate??0).toLocaleString('en-IN')}/hr`:''}{group.kind==='payment-method'&&record.requires_reference?' · Reference required':''}{group.kind==='stock-location'&&record.address? ` · ${record.address}`:''}{(group.kind==='quotation-item'||group.kind==='invoice-item')?` · ₹${Number(record.default_unit_price??0).toLocaleString('en-IN')} · Tax ${record.default_tax_rate==null?'not set':`${record.default_tax_rate}%`}`:''}{group.kind==='service-estimate-item'?` · ${record.item_type==='labour'?'Labour':'Other'} · ₹${Number(record.default_unit_rate??0).toLocaleString('en-IN')}`:''}</p></div>{canManage&&<div className="flex shrink-0 gap-2"><button className={secondary} onClick={()=>setEditor({kind:group.kind,record})}>Edit</button>{record.is_active&&<button className={secondary} onClick={()=>deactivate(group.kind,record)}>Deactivate</button>}</div>}</div>)}
            {!rows.length&&<p className="p-8 text-center text-sm text-slate-500">No records yet. Add the first one to make it available in operational forms.</p>}
          </div>
        </section>;
      })}
    </div>
    {editor&&<MasterEditor editor={editor} onClose={()=>setEditor(null)}/>}
  </div></AppLayout>;
}
