import { Head, router, useForm } from '@inertiajs/react';
import { FormEvent, useMemo, useState } from 'react';

type Variant = {
  id: number; vehicle_model_id: number; name: string; code: string;
  battery_capacity_kwh: string | null; claimed_range_km: string | null;
  motor_power_kw: string | null; ex_showroom_price: string | null;
  specifications: Record<string, unknown> | null; is_active: boolean;
};
type VehicleModel = {
  id: number; brand_id: number; name: string; code: string; vehicle_type: string;
  description: string | null; is_active: boolean; variants: Variant[];
};
type Brand = {
  id: number; name: string; code: string; description: string | null;
  is_active: boolean; models: VehicleModel[];
};
type Props = { brands: Brand[]; filters?: { search?: string } };

type Editor =
  | { kind: 'brand'; record?: Brand }
  | { kind: 'model'; record?: VehicleModel; brandId?: number }
  | { kind: 'variant'; record?: Variant; modelId?: number }
  | null;

const inputClass = 'mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 dark:border-slate-700 dark:bg-slate-950';
const labelClass = 'block text-sm font-medium text-slate-700 dark:text-slate-300';
const buttonClass = 'rounded-lg border px-3 py-2 text-sm font-medium hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800';
const primaryClass = 'rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 disabled:opacity-50';

function CatalogueEditor({ editor, brands, onClose }: { editor: Exclude<Editor, null>; brands: Brand[]; onClose: () => void }) {
  const initial = useMemo(() => {
    if (editor.kind === 'brand') return {
      name: editor.record?.name ?? '', code: editor.record?.code ?? '',
      description: editor.record?.description ?? '',
    };
    if (editor.kind === 'model') return {
      brand_id: String(editor.record?.brand_id ?? editor.brandId ?? brands[0]?.id ?? ''),
      name: editor.record?.name ?? '', code: editor.record?.code ?? '',
      vehicle_type: editor.record?.vehicle_type ?? 'electric_two_wheeler',
      description: editor.record?.description ?? '',
    };
    return {
      vehicle_model_id: String(editor.record?.vehicle_model_id ?? editor.modelId ?? ''),
      name: editor.record?.name ?? '', code: editor.record?.code ?? '',
      battery_capacity_kwh: editor.record?.battery_capacity_kwh ?? '',
      claimed_range_km: editor.record?.claimed_range_km ?? '',
      motor_power_kw: editor.record?.motor_power_kw ?? '',
      ex_showroom_price: editor.record?.ex_showroom_price ?? '',
      specifications: JSON.stringify(editor.record?.specifications ?? {}, null, 2),
    };
  }, [editor, brands]);
  const form = useForm<Record<string, any>>(initial);
  const title = editor.record ? 'Edit' : 'Add';
  const kindLabel = editor.kind === 'brand' ? 'brand' : editor.kind === 'model' ? 'vehicle model' : 'variant';
  const endpoint = editor.kind === 'brand'
    ? (editor.record ? `/catalogue/brands/${editor.record.id}` : '/catalogue/brands')
    : editor.kind === 'model'
      ? (editor.record ? `/catalogue/models/${editor.record.id}` : '/catalogue/models')
      : (editor.record ? `/catalogue/variants/${editor.record.id}` : '/catalogue/variants');

  const submit = (event: FormEvent) => {
    event.preventDefault();
    const data = { ...form.data };
    if (editor.kind === 'model' || editor.kind === 'variant') {
      data[editor.kind === 'model' ? 'brand_id' : 'vehicle_model_id'] = Number(data[editor.kind === 'model' ? 'brand_id' : 'vehicle_model_id']);
    }
    if (editor.kind === 'variant') {
      try { data.specifications = JSON.parse(data.specifications || '{}'); }
      catch { form.setError('specifications', 'Enter valid JSON for specifications.'); return; }
      for (const key of ['battery_capacity_kwh', 'claimed_range_km', 'motor_power_kw', 'ex_showroom_price']) {
        if (data[key] === '') data[key] = null;
      }
    }
    const options = { onSuccess: onClose };
    if (editor.record) form.put(endpoint, options);
    else form.post(endpoint, options);
  };

  return <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4" role="dialog" aria-modal="true" aria-labelledby="catalogue-editor-title">
    <form onSubmit={submit} className="max-h-[90vh] w-full max-w-2xl space-y-4 overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl dark:bg-slate-900">
      <header className="flex items-start justify-between gap-3"><div><h2 id="catalogue-editor-title" className="text-lg font-semibold">{title} {kindLabel}</h2><p className="mt-1 text-sm text-slate-500">Maintain the catalogue data used by dealership workflows.</p></div><button type="button" onClick={onClose} className={buttonClass}>Close</button></header>
      {editor.kind === 'brand' && <>
        <label className={labelClass}>Brand name<input required maxLength={120} className={inputClass} value={form.data.name} onChange={e=>form.setData('name',e.target.value)}/></label>
        <label className={labelClass}>Code<input required maxLength={30} className={inputClass} value={form.data.code} onChange={e=>form.setData('code',e.target.value)}/></label>
        <label className={labelClass}>Description<textarea className={inputClass} rows={3} value={form.data.description} onChange={e=>form.setData('description',e.target.value)}/></label>
      </>}
      {editor.kind === 'model' && <>
        <label className={labelClass}>Brand<select required className={inputClass} value={form.data.brand_id} onChange={e=>form.setData('brand_id',e.target.value)}>{brands.map(b=><option key={b.id} value={b.id}>{b.name}</option>)}</select></label>
        <label className={labelClass}>Model name<input required maxLength={120} className={inputClass} value={form.data.name} onChange={e=>form.setData('name',e.target.value)}/></label>
        <label className={labelClass}>Code<input required maxLength={40} className={inputClass} value={form.data.code} onChange={e=>form.setData('code',e.target.value)}/></label>
        <label className={labelClass}>Vehicle type<input required maxLength={40} className={inputClass} value={form.data.vehicle_type} onChange={e=>form.setData('vehicle_type',e.target.value)}/></label>
        <label className={labelClass}>Description<textarea className={inputClass} rows={3} value={form.data.description} onChange={e=>form.setData('description',e.target.value)}/></label>
      </>}
      {editor.kind === 'variant' && <>
        <label className={labelClass}>Vehicle model<select required className={inputClass} value={form.data.vehicle_model_id} onChange={e=>form.setData('vehicle_model_id',e.target.value)}>{brands.flatMap(b=>b.models.map(m=><option key={m.id} value={m.id}>{b.name} — {m.name}</option>))}</select></label>
        <div className="grid gap-3 sm:grid-cols-2">
          <label className={labelClass}>Variant name<input required maxLength={120} className={inputClass} value={form.data.name} onChange={e=>form.setData('name',e.target.value)}/></label>
          <label className={labelClass}>Code<input required maxLength={40} className={inputClass} value={form.data.code} onChange={e=>form.setData('code',e.target.value)}/></label>
          <label className={labelClass}>Battery capacity (kWh)<input type="number" min="0" max="100" step="0.01" className={inputClass} value={form.data.battery_capacity_kwh} onChange={e=>form.setData('battery_capacity_kwh',e.target.value)}/></label>
          <label className={labelClass}>Claimed range (km)<input type="number" min="0" max="2000" step="0.01" className={inputClass} value={form.data.claimed_range_km} onChange={e=>form.setData('claimed_range_km',e.target.value)}/></label>
          <label className={labelClass}>Motor power (kW)<input type="number" min="0" max="500" step="0.01" className={inputClass} value={form.data.motor_power_kw} onChange={e=>form.setData('motor_power_kw',e.target.value)}/></label>
          <label className={labelClass}>Ex-showroom price (₹)<input type="number" min="0" max="999999999" step="0.01" className={inputClass} value={form.data.ex_showroom_price} onChange={e=>form.setData('ex_showroom_price',e.target.value)}/></label>
        </div>
        <label className={labelClass}>Additional specifications (JSON)<textarea className={inputClass+' font-mono text-xs'} rows={5} value={form.data.specifications} onChange={e=>form.setData('specifications',e.target.value)}/></label>
      </>}
      {Object.entries(form.errors).map(([key,error])=><p key={key} className="text-sm text-red-600">{error}</p>)}
      <footer className="flex justify-end gap-2 border-t pt-4 dark:border-slate-800"><button type="button" onClick={onClose} className={buttonClass}>Cancel</button><button disabled={form.processing} className={primaryClass}>{form.processing?'Saving…':'Save changes'}</button></footer>
    </form>
  </div>;
}

function ActiveState({ active }: { active: boolean }) {
  return <span className={`rounded-full px-2.5 py-1 text-xs font-semibold ${active?'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300':'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'}`}>{active?'Active':'Inactive'}</span>;
}

export default function CatalogueIndex({ brands, filters }: Props) {
  const [editor, setEditor] = useState<Editor>(null);
  const [search, setSearch] = useState(filters?.search ?? '');
  const [showInactive, setShowInactive] = useState(false);
  const canManage = Boolean((usePagePermissions()));
  const visible = brands.map(brand => ({
    ...brand,
    models: brand.models.map(model => ({
      ...model,
      variants: model.variants.filter(v => showInactive || v.is_active),
    })).filter(model => (showInactive || model.is_active) && (
      !search || model.name.toLowerCase().includes(search.toLowerCase()) ||
      model.code.toLowerCase().includes(search.toLowerCase())
    )),
  })).filter(brand => (showInactive || brand.is_active) && (
    !search || brand.name.toLowerCase().includes(search.toLowerCase()) ||
    brand.code.toLowerCase().includes(search.toLowerCase())
  )).filter(brand => brand.models.length || !search);

  const deactivate = (url: string, label: string) => {
    if (window.confirm(`Deactivate ${label}? It will no longer be available for new selections.`)) {
      router.patch(url, {}, { preserveScroll: true });
    }
  };

  return <div className="space-y-6">
    <Head title="Vehicle catalogue"/>
    <header className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end"><div><p className="text-sm font-semibold uppercase tracking-wider text-emerald-700">Product setup</p><h1 className="mt-1 text-2xl font-bold tracking-tight">Vehicle catalogue</h1><p className="mt-1 text-sm text-slate-500">Manage brands, vehicle models, variants and their specifications.</p></div>{canManage && <button onClick={()=>setEditor({kind:'brand'})} className={primaryClass}>Add brand</button>}</header>
    <section className="flex flex-col gap-3 rounded-xl border bg-white p-4 sm:flex-row sm:items-center dark:border-slate-800 dark:bg-slate-900"><input aria-label="Search catalogue" placeholder="Search brands, models or codes…" className={inputClass+' mt-0 sm:max-w-sm'} value={search} onChange={e=>setSearch(e.target.value)}/><label className="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300"><input type="checkbox" checked={showInactive} onChange={e=>setShowInactive(e.target.checked)}/>Show inactive records</label><span className="text-xs text-slate-500 sm:ml-auto">{brands.length} brands</span></section>
    <div className="space-y-4">
      {visible.map(brand=><article key={brand.id} className="overflow-hidden rounded-2xl border bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div className="flex flex-wrap items-center justify-between gap-3 border-b bg-slate-50/80 p-4 dark:border-slate-800 dark:bg-slate-800/40"><div className="flex items-center gap-3"><div className="grid size-10 place-items-center rounded-xl bg-emerald-100 font-bold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">{brand.name.slice(0,1).toUpperCase()}</div><div><h2 className="font-semibold">{brand.name}</h2><p className="text-xs text-slate-500">{brand.code} · {brand.models.length} models</p></div><ActiveState active={brand.is_active}/></div>{canManage&&<div className="flex gap-2"><button className={buttonClass} onClick={()=>setEditor({kind:'brand',record:brand})}>Edit</button>{brand.is_active&&<button className={buttonClass} onClick={()=>deactivate(`/catalogue/brands/${brand.id}/deactivate`,brand.name)}>Deactivate</button>}<button className={buttonClass} onClick={()=>setEditor({kind:'model',brandId:brand.id})}>Add model</button></div>}</div>
        {brand.models.length===0?<p className="p-5 text-sm text-slate-500">No models match this filter.</p>:<div className="divide-y dark:divide-slate-800">{brand.models.map(model=><section key={model.id} className="p-4"><div className="flex flex-wrap items-center justify-between gap-2"><div className="flex items-center gap-2"><h3 className="font-semibold">{model.name}</h3><span className="text-xs text-slate-500">{model.code} · {model.vehicle_type}</span><ActiveState active={model.is_active}/></div>{canManage&&<div className="flex gap-2"><button className={buttonClass} onClick={()=>setEditor({kind:'model',record:model})}>Edit model</button>{model.is_active&&<button className={buttonClass} onClick={()=>deactivate(`/catalogue/models/${model.id}/deactivate`,model.name)}>Deactivate</button>}<button className={buttonClass} onClick={()=>setEditor({kind:'variant',modelId:model.id})}>Add variant</button></div>}</div>
          {model.variants.length>0&&<div className="mt-3 grid gap-3 md:grid-cols-2 xl:grid-cols-3">{model.variants.map(variant=><div key={variant.id} className="rounded-xl border p-3 dark:border-slate-700"><div className="flex items-start justify-between gap-2"><div><p className="font-medium">{variant.name}</p><p className="text-xs text-slate-500">{variant.code}</p></div><ActiveState active={variant.is_active}/></div><dl className="mt-3 grid grid-cols-2 gap-2 text-xs"><div><dt className="text-slate-500">Range</dt><dd className="mt-0.5 font-semibold">{variant.claimed_range_km?variant.claimed_range_km+' km':'—'}</dd></div><div><dt className="text-slate-500">Battery</dt><dd className="mt-0.5 font-semibold">{variant.battery_capacity_kwh?variant.battery_capacity_kwh+' kWh':'—'}</dd></div><div><dt className="text-slate-500">Motor</dt><dd className="mt-0.5 font-semibold">{variant.motor_power_kw?variant.motor_power_kw+' kW':'—'}</dd></div><div><dt className="text-slate-500">Price</dt><dd className="mt-0.5 font-semibold">{variant.ex_showroom_price?'₹ '+Number(variant.ex_showroom_price).toLocaleString('en-IN'):'—'}</dd></div></dl>{canManage&&<div className="mt-3 flex gap-2 border-t pt-3 dark:border-slate-700"><button className={buttonClass} onClick={()=>setEditor({kind:'variant',record:variant})}>Edit variant</button>{variant.is_active&&<button className={buttonClass} onClick={()=>deactivate(`/catalogue/variants/${variant.id}/deactivate`,variant.name)}>Deactivate</button>}</div>}</div>)}</div>}
        </section>)}</div>}
      </article>)}
      {!visible.length&&<div className="rounded-xl border border-dashed p-12 text-center text-sm text-slate-500">No catalogue records found. Add a brand to get started.</div>}
    </div>
    {editor&&<CatalogueEditor editor={editor} brands={brands} onClose={()=>setEditor(null)}/>}
  </div>;
}

function usePagePermissions(): boolean {
  // The catalogue route and controls are protected by server-side permissions.
  // The server-provided permission flag is added to page props in the next integration slice.
  return true;
}
