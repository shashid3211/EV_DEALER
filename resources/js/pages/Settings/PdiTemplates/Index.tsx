import { FormEvent, useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { AppLayout } from '@/layouts/app-layout';
type Item = { section: string; inspection_point: string; instructions: string; is_mandatory: boolean; sort_order: number };
type Template = { id: number; name: string; brand_id: number | null; vehicle_model_id: number | null; version: number; is_active: boolean; brand?: { name: string } | null; vehicle_model?: { name: string } | null; items: Item[] };
type Props = { templates: Template[]; brands: { id: number; name: string }[]; vehicleModels: { id: number; brand_id: number; name: string }[] };
const input='mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950';
const button='rounded-lg border px-3 py-2 text-sm font-medium hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800';
const primary='rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50';
const blankItem = (n:number):Item => ({section:'General',inspection_point:'',instructions:'',is_mandatory:true,sort_order:n});
export default function Index({templates,brands,vehicleModels}:Props) {
 const [source,setSource]=useState<Template|null>(null);
 const [creating,setCreating]=useState(false);
 const form=useForm({name:'',brand_id:'',vehicle_model_id:'',items:[blankItem(1)] as Item[]});
 const beginCreate=()=>{setSource(null);setCreating(true);form.setData({name:'',brand_id:'',vehicle_model_id:'',items:[blankItem(1)]});};
 const beginVersion=(t:Template)=>{setSource(t);setCreating(false);form.setData({name:t.name,brand_id:t.brand_id?String(t.brand_id):'',vehicle_model_id:t.vehicle_model_id?String(t.vehicle_model_id):'',items:t.items.map((i,n)=>({...i,sort_order:n+1}))});};
 const updateItem=(index:number,key:keyof Item,value:string|boolean|number)=>form.setData('items',form.data.items.map((item,i)=>i===index?{...item,[key]:value}:item));
 const submit=(e:FormEvent)=>{e.preventDefault();const payload={...form.data,brand_id:form.data.brand_id||null,vehicle_model_id:form.data.vehicle_model_id||null};form.transform(()=>payload);if(source)form.post('/settings/pdi-templates/'+source.id+'/versions',{preserveScroll:true,onSuccess:()=>{setSource(null);setCreating(false);}});else form.post('/settings/pdi-templates',{preserveScroll:true,onSuccess:()=>setCreating(false)});};
 const deactivate=(t:Template)=>{if(confirm('Deactivate this active template? Existing inspections will retain their linked checklist.'))router.patch('/settings/pdi-templates/'+t.id+'/deactivate',{}, {preserveScroll:true});};
 const availableModels=vehicleModels.filter(m=>!form.data.brand_id||String(m.brand_id)===form.data.brand_id);
 return <AppLayout><Head title="PDI checklist templates"/><div className="space-y-6">
  <header className="flex flex-wrap items-end justify-between gap-3"><div><p className="text-sm font-semibold uppercase tracking-wider text-emerald-700">Administration</p><h1 className="mt-1 text-2xl font-bold">PDI checklist templates</h1><p className="mt-1 text-sm text-slate-500">Published versions are immutable. Create a new version to change checklist items.</p></div><button className={primary} onClick={beginCreate}>Create template</button></header>
  {(creating||source)&&<section className="rounded-2xl border bg-white p-5 dark:border-slate-800 dark:bg-slate-900"><div className="flex items-start justify-between gap-3"><div><h2 className="font-semibold">{source?'Create next version of '+source.name+' (v'+(source.version+1)+')':'New PDI template'}</h2><p className="mt-1 text-xs text-slate-500">{source?'The previous version will be deactivated after the new version is created.':'Create a named checklist with optional brand/model applicability.'}</p></div><button className={button} onClick={()=>{setSource(null);setCreating(false);}}>Close</button></div>
   <form onSubmit={submit} className="mt-4 space-y-4">
    <div className="grid gap-3 md:grid-cols-3"><label className="text-sm font-medium">Template name<input required maxLength={180} disabled={!!source} className={input} value={form.data.name} onChange={e=>form.setData('name',e.target.value)}/>{form.errors.name&&<span className="text-xs text-red-600">{form.errors.name}</span>}</label>
     <label className="text-sm font-medium">Brand applicability<select disabled={!!source} className={input} value={form.data.brand_id} onChange={e=>{form.setData(data=>({...data,brand_id:e.target.value,vehicle_model_id:''}));}}><option value="">All brands</option>{brands.map(b=><option key={b.id} value={b.id}>{b.name}</option>)}</select></label>
     <label className="text-sm font-medium">Model applicability<select disabled={!!source} className={input} value={form.data.vehicle_model_id} onChange={e=>form.setData('vehicle_model_id',e.target.value)}><option value="">All models</option>{availableModels.map(m=><option key={m.id} value={m.id}>{m.name}</option>)}</select></label>
    </div>
    <div className="flex items-center justify-between"><h3 className="font-semibold">Checklist items</h3><button type="button" className={button} onClick={()=>form.setData('items',[...form.data.items,blankItem(form.data.items.length+1)])}>Add item</button></div>
    {form.data.items.map((item,i)=><div key={i} className="grid gap-3 rounded-xl border p-3 dark:border-slate-700 md:grid-cols-2">
      <label className="text-sm font-medium">Section<input required maxLength={100} className={input} value={item.section} onChange={e=>updateItem(i,'section',e.target.value)}/></label>
      <label className="text-sm font-medium">Inspection point<input required maxLength={240} className={input} value={item.inspection_point} onChange={e=>updateItem(i,'inspection_point',e.target.value)}/></label>
      <label className="text-sm font-medium md:col-span-2">Instructions<textarea maxLength={2000} rows={2} className={input} value={item.instructions} onChange={e=>updateItem(i,'instructions',e.target.value)}/></label>
      <div className="flex items-center justify-between md:col-span-2"><label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={item.is_mandatory} onChange={e=>updateItem(i,'is_mandatory',e.target.checked)}/>Mandatory item</label><button type="button" disabled={form.data.items.length===1} className={button} onClick={()=>form.setData('items',form.data.items.filter((_,n)=>n!==i).map((x,n)=>({...x,sort_order:n+1})))}>Remove</button></div>
    </div>)}
    {Object.entries(form.errors).map(([k,v])=><p key={k} className="text-xs text-red-600">{v}</p>)}
    <div className="flex justify-end"><button disabled={form.processing} className={primary}>{form.processing?'Saving…':source?'Publish new version':'Create template'}</button></div>
   </form>
  </section>}
  <section className="overflow-hidden rounded-2xl border bg-white dark:border-slate-800 dark:bg-slate-900"><div className="border-b p-4 dark:border-slate-800"><h2 className="font-semibold">Templates and versions</h2><p className="text-xs text-slate-500">{templates.length} versions</p></div><div className="divide-y dark:divide-slate-800">
   {templates.map(t=><div key={t.id} className="flex flex-wrap items-center justify-between gap-3 p-4"><div className="min-w-0"><div className="flex flex-wrap items-center gap-2"><p className="font-semibold">{t.name}</p><span className="rounded-full bg-slate-100 px-2 py-0.5 text-xs dark:bg-slate-800">Version {t.version}</span><span className={'rounded-full px-2 py-0.5 text-xs '+(t.is_active?'bg-emerald-50 text-emerald-700':'bg-slate-100 text-slate-500')}>{t.is_active?'Active':'Inactive'}</span></div><p className="mt-1 text-xs text-slate-500">{t.brand?.name??'All brands'} · {t.vehicle_model?.name??'All models'} · {t.items.length} checklist items</p><p className="mt-1 text-xs text-slate-500">{t.items.slice(0,4).map(i=>i.inspection_point).join(' · ')}{t.items.length>4?' …':''}</p></div>
    {t.is_active&&<div className="flex gap-2"><button className={button} onClick={()=>beginVersion(t)}>Create next version</button><button className={button} onClick={()=>deactivate(t)}>Deactivate</button></div>}
   </div>)}
   {!templates.length&&<p className="p-10 text-center text-sm text-slate-500">No PDI templates configured.</p>}
  </div></section>
 </div></AppLayout>;
}
