import { FormEvent } from 'react';
import { Link, useForm } from '@inertiajs/react';
import { AppLayout } from '@/layouts/app-layout';
import { PageHeader } from '@/components/app/page-header';
import { StatusBadge } from '@/components/app/status-badge';
type Props = { records: { data: any[]; total: number; links: { url: string | null; label: string; active: boolean }[] }; eligibleOrders: any[]; templates: any[]; canManage: boolean };
const input = 'mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950';
const vehicleName = (v: any) => [v?.variant?.vehicle_model?.brand?.name, v?.variant?.vehicle_model?.name, v?.variant?.name].filter(Boolean).join(' ') || 'Vehicle';
const customerName = (c: any) => c?.business_name || [c?.first_name, c?.last_name].filter(Boolean).join(' ') || 'Customer';
export default function Page({ records, eligibleOrders, templates, canManage }: Props) {
 const form = useForm({ sales_order_id: '', pdi_template_id: '', overall_notes: '' });
 const selectedOrder = eligibleOrders.find(o => String(o.id) === form.data.sales_order_id);
 const selectedBrandId = selectedOrder?.vehicle?.variant?.vehicle_model?.brand_id;
 const selectedModelId = selectedOrder?.vehicle?.variant?.vehicle_model?.id;
 const applicableTemplates = templates.filter(t =>
  (t.brand_id == null || Number(t.brand_id) === Number(selectedBrandId)) &&
  (t.vehicle_model_id == null || Number(t.vehicle_model_id) === Number(selectedModelId))
 );
 const submit = (e: FormEvent) => { e.preventDefault(); form.post('/delivery/pdi'); };
 return <AppLayout><div className="space-y-5">
  <PageHeader title="Pre-delivery inspection" description="Start inspections from eligible sales orders, complete the configured checklist and review inspection history."/>
  {canManage && <section className="rounded-xl border bg-white p-5 dark:border-slate-800 dark:bg-slate-900"><h2 className="font-semibold">Start a PDI</h2><p className="mt-1 text-sm text-slate-500">Only orders awaiting delivery without an active or passed PDI are available.</p>
   <form onSubmit={submit} className="mt-4 grid gap-3 md:grid-cols-2">
    <label className="text-sm font-medium">Eligible sales order<select required className={input} value={form.data.sales_order_id} onChange={e=>{form.setData('sales_order_id',e.target.value);form.setData('pdi_template_id','');}}><option value="">Select sales order</option>{eligibleOrders.map(o=><option key={o.id} value={o.id}>{o.sales_order_number} · {customerName(o.customer)} · {vehicleName(o.vehicle)}</option>)}</select>{form.errors.sales_order_id&&<span className="text-xs text-red-600">{form.errors.sales_order_id}</span>}</label>
    <label className="text-sm font-medium">Applicable PDI checklist template<select required className={input} value={form.data.pdi_template_id} onChange={e=>form.setData('pdi_template_id',e.target.value)} disabled={!form.data.sales_order_id}><option value="">Select applicable template</option>{applicableTemplates.map(t=><option key={t.id} value={t.id}>{t.name} · v{t.version} ({t.items.length} items)</option>)}</select>{form.errors.pdi_template_id&&<span className="text-xs text-red-600">{form.errors.pdi_template_id}</span>}{form.data.sales_order_id&&!applicableTemplates.length&&<span className="mt-1 block text-xs text-amber-700">No active PDI template matches this vehicle's brand and model. Configure one in Settings → PDI Templates.</span>}</label>
    <label className="text-sm font-medium md:col-span-2">Initial notes<textarea rows={2} className={input} value={form.data.overall_notes} onChange={e=>form.setData('overall_notes',e.target.value)}/></label>
    {Object.entries(form.errors).filter(([k])=>!['sales_order_id','pdi_template_id'].includes(k)).map(([k,v])=><p key={k} className="text-sm text-red-600 md:col-span-2">{v}</p>)}
    <div className="md:col-span-2"><button disabled={form.processing||!eligibleOrders.length||!form.data.sales_order_id||!applicableTemplates.length||!form.data.pdi_template_id} className="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">{form.processing?'Starting…':'Start inspection'}</button>{!eligibleOrders.length&&<p className="mt-2 text-xs text-amber-700">No eligible sales orders are currently available.</p>}{!templates.length&&<p className="mt-2 text-xs text-amber-700">No active PDI templates are configured.</p>}</div>
   </form></section>}
  <section className="overflow-hidden rounded-xl border bg-white dark:border-slate-800 dark:bg-slate-900"><div className="border-b p-4 dark:border-slate-800"><h2 className="font-semibold">Inspection register</h2><p className="text-xs text-slate-500">{records.total} records</p></div>
   <div className="overflow-x-auto"><table className="w-full min-w-[760px] text-left text-sm"><thead className="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-800"><tr>{['PDI number','Sales order','Customer','Vehicle','Template','Started','Status',''].map(x=><th key={x} className="px-4 py-3">{x}</th>)}</tr></thead><tbody className="divide-y dark:divide-slate-800">
    {records.data.map(p=><tr key={p.id}><td className="px-4 py-3 font-semibold">{p.pdi_number}</td><td className="px-4 py-3">{p.sales_order?.sales_order_number??'—'}</td><td className="px-4 py-3">{customerName(p.sales_order?.customer)}</td><td className="px-4 py-3">{vehicleName(p.vehicle)}<div className="text-xs text-slate-500">{p.vehicle?.chassis_number}</div></td><td className="px-4 py-3">{p.template?.name??'—'} · v{p.template?.version}</td><td className="px-4 py-3">{p.started_at?new Date(p.started_at).toLocaleString('en-IN'):'—'}</td><td className="px-4 py-3"><StatusBadge status={p.status}/></td><td className="px-4 py-3"><Link className="font-medium text-emerald-700 hover:underline" href={'/delivery/pdi/'+p.id}>Open</Link></td></tr>)}
    {!records.data.length&&<tr><td colSpan={8} className="p-10 text-center text-slate-500">No PDI inspections have been started.</td></tr>}
   </tbody></table></div>
   {records.links?.length>0&&<div className="flex flex-wrap gap-2 border-t p-3 dark:border-slate-800">{records.links.map((l,i)=><Link key={i} href={l.url??'#'} preserveScroll className={'rounded border px-3 py-1 text-xs '+(l.active?'bg-emerald-700 text-white':'text-slate-600')+(!l.url?' pointer-events-none opacity-40':'')} dangerouslySetInnerHTML={{__html:l.label}}/>)}</div>}
  </section>
 </div></AppLayout>;
}
