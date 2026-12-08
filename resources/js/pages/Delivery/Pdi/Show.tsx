import { FormEvent } from 'react';
import { Link, router, useForm } from '@inertiajs/react';
import { AppLayout } from '@/layouts/app-layout';
import { PageHeader } from '@/components/app/page-header';
import { StatusBadge } from '@/components/app/status-badge';
type Props = { pdi: any; canManage: boolean; canApprove: boolean };
const input = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950';
const vehicleName = (v: any) => [v?.variant?.vehicle_model?.brand?.name, v?.variant?.vehicle_model?.name, v?.variant?.name].filter(Boolean).join(' ') || 'Vehicle';
export default function Page({ pdi, canManage, canApprove }: Props) {
 const form = useForm({ results: (pdi.results ?? []).map((r: any) => ({ pdi_template_item_id: r.pdi_template_item_id, result: r.result, observed_value: r.observed_value ?? '', remarks: r.remarks ?? '', corrective_action: r.corrective_action ?? '' })) });
 const reopen = useForm({ reason: '' });
 const save = (e: FormEvent) => { e.preventDefault(); form.put('/delivery/pdi/'+pdi.id+'/results', { preserveScroll: true }); };\n const submitPdi = () => form.put('/delivery/pdi/'+pdi.id+'/results', { preserveScroll: true, onSuccess: () => router.patch('/delivery/pdi/'+pdi.id+'/submit') });
 const complete = form.data.results.filter((r: any) => r.result !== 'pending').length;
 const failed = form.data.results.filter((r: any) => r.result === 'fail').length;\n const mandatoryPending = (pdi.template?.items ?? []).filter((item: any) => item.is_mandatory && form.data.results.find((r: any) => Number(r.pdi_template_item_id) === Number(item.id))?.result === 'pending').length;
 return <AppLayout><div className="space-y-5">
  <div><Link href="/delivery/pdi" className="text-sm text-emerald-700 hover:underline">← PDI register</Link><div className="mt-3 flex flex-wrap items-start justify-between gap-3"><div><PageHeader title={pdi.pdi_number} description={(pdi.sales_order?.sales_order_number ?? 'Sales order')+' · '+vehicleName(pdi.vehicle)+' · '+(pdi.vehicle?.chassis_number ?? '')}/><p className="mt-2 text-xs text-slate-500">Checklist: {pdi.template?.name ?? 'Template'} · version {pdi.template?.version ?? '—'}</p></div><StatusBadge status={pdi.status}/></div></div>
  <section className="grid gap-3 sm:grid-cols-3"><Info label="Customer" value={pdi.sales_order?.customer?.business_name || [pdi.sales_order?.customer?.first_name,pdi.sales_order?.customer?.last_name].filter(Boolean).join(' ')}/><Info label="Started" value={pdi.started_at ? new Date(pdi.started_at).toLocaleString('en-IN') : '—'}/><Info label="Checklist progress" value={complete+' / '+form.data.results.length+' completed'}/></section>
  {pdi.overall_notes && <section className="rounded-xl border bg-white p-4 text-sm dark:border-slate-800 dark:bg-slate-900"><h2 className="font-semibold">Initial inspection notes</h2><p className="mt-1 whitespace-pre-wrap text-slate-600 dark:text-slate-300">{pdi.overall_notes}</p></section>}
  <form onSubmit={save} className="space-y-4">
   {(pdi.template?.items ?? []).map((item: any) => {
    const index = form.data.results.findIndex((r: any) => Number(r.pdi_template_item_id) === Number(item.id));
    if (index < 0) return <section key={item.id} className="rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">Checklist item "{item.inspection_point}" has no result record. This inspection requires data reconciliation.</section>;
    const result = form.data.results[index];
    const update = (field: string, value: string) => form.setData('results', form.data.results.map((r: any, i: number) => i === index ? { ...r, [field]: value } : r));
    return <section key={item.id} className="rounded-xl border bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
     <div className="flex flex-wrap items-start justify-between gap-2"><div><p className="text-xs font-semibold uppercase tracking-wide text-emerald-700">{item.section}</p><h2 className="mt-1 font-semibold">{item.inspection_point}{item.is_mandatory && <span className="ml-2 text-xs text-rose-600">Mandatory</span>}</h2>{item.instructions && <p className="mt-1 text-sm text-slate-500">{item.instructions}</p>}</div><StatusBadge status={result.result}/></div>
     <div className="mt-3 grid gap-3 md:grid-cols-2">
      <label className="text-sm font-medium">Inspection result<select disabled={!canManage || pdi.status !== 'in_progress'} className={input+' mt-1'} value={result.result} onChange={e=>update('result',e.target.value)}><option value="pending">Pending</option><option value="pass">Pass</option><option value="fail">Fail</option><option value="not_applicable">Not applicable</option></select></label>
      <label className="text-sm font-medium">Observed value<input disabled={!canManage || pdi.status !== 'in_progress'} className={input+' mt-1'} maxLength={500} value={result.observed_value} onChange={e=>update('observed_value',e.target.value)}/></label>
      <label className="text-sm font-medium md:col-span-2">Remarks<textarea disabled={!canManage || pdi.status !== 'in_progress'} rows={2} className={input+' mt-1'} value={result.remarks} onChange={e=>update('remarks',e.target.value)}/></label>
      {result.result === 'fail' && <label className="text-sm font-medium text-rose-700 md:col-span-2">Corrective action<textarea disabled={!canManage || pdi.status !== 'in_progress'} rows={2} className={input+' mt-1'} value={result.corrective_action} onChange={e=>update('corrective_action',e.target.value)}/></label>}
     </div>
     {pdi.status !== 'in_progress' && result.checked_at && <p className="mt-2 text-xs text-slate-500">Checked {new Date(result.checked_at).toLocaleString('en-IN')}</p>}
    </section>;
   })}
   {canManage && pdi.status === 'in_progress' && <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border bg-white p-4 dark:border-slate-800 dark:bg-slate-900"><p className="text-sm text-slate-600 dark:text-slate-300">{complete} of {form.data.results.length} completed · {failed} failed</p><button disabled={form.processing} className="rounded-lg border border-emerald-700 px-4 py-2 text-sm font-semibold text-emerald-700 disabled:opacity-50">{form.processing?'Saving…':'Save checklist results'}</button></div>}
   {Object.values(form.errors).map((error: any, i: number)=><p key={i} className="text-sm text-rose-600">{error}</p>)}
  </form>
  {canManage && canApprove && pdi.status === 'in_progress' && <section className="rounded-xl border bg-white p-4 dark:border-slate-800 dark:bg-slate-900"><h2 className="font-semibold">Complete PDI</h2><p className="mt-1 text-sm text-slate-500">The server requires every mandatory checklist item to be completed and no failed items. Optional items may remain pending. Your latest checklist changes will be saved before submission.</p><button disabled={form.processing || mandatoryPending > 0 || failed > 0} onClick={()=>{if(confirm('Save the checklist and submit this PDI as passed?')) submitPdi();}} className="mt-3 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-40">Submit for approval</button></section>}
  {canApprove && pdi.status === 'passed' && <section className="rounded-xl border bg-white p-4 dark:border-slate-800 dark:bg-slate-900"><h2 className="font-semibold">Reopen inspection</h2><p className="mt-1 text-sm text-slate-500">Record a reason if a passed inspection needs correction.</p><form onSubmit={e=>{e.preventDefault();reopen.patch('/delivery/pdi/'+pdi.id+'/reopen');}} className="mt-3 space-y-2"><textarea required minLength={8} maxLength={1000} className={input} value={reopen.data.reason} onChange={e=>reopen.setData('reason',e.target.value)} placeholder="Reason for reopening"/>{reopen.errors.reason&&<p className="text-xs text-rose-600">{reopen.errors.reason}</p>}<button disabled={reopen.processing} className="rounded-lg border px-4 py-2 text-sm font-semibold">Reopen PDI</button></form></section>}
 </div></AppLayout>;
}
function Info({label,value}:{label:string;value:any}) { return <div className="rounded-xl border bg-white p-4 dark:border-slate-800 dark:bg-slate-900"><p className="text-xs text-slate-500">{label}</p><p className="mt-1 text-sm font-semibold">{value || '—'}</p></div>; }
