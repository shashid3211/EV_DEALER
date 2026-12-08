import { Head, router, useForm } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

type UserOption = { id: number; name: string; email: string; is_default?: boolean; is_primary?: boolean };
type BranchRow = {
  id: number; name: string; code: string; branch_type: string; phone: string | null;
  email: string | null; city: string | null; state: string | null; is_active: boolean;
  users_count: number; users: UserOption[]; is_primary?: boolean; is_default?: boolean;
};
type Props = {
  branches: { data: BranchRow[]; links: Array<{ url: string | null; label: string; active: boolean }> };
  users: UserOption[];
};

const initial = {
  name: '', code: '', branch_type: 'showroom', phone: '', email: '', gstin: '',
  address_line_1: '', address_line_2: '', city: '', district: '', state: '',
  postal_code: '', country_code: 'IN',
};

function BranchForm({ branch, onClose }: { branch?: BranchRow; onClose: () => void }) {
  const form = useForm({
    ...initial,
    ...(branch ? {
      name: branch.name, code: branch.code, branch_type: branch.branch_type,
      phone: branch.phone ?? '', email: branch.email ?? '', city: branch.city ?? '',
      state: branch.state ?? '',
    } : {}),
  });
  const submit = (event: FormEvent) => {
    event.preventDefault();
    const options = { onSuccess: onClose };
    if (branch) form.put(`/administration/branches/${branch.id}`, options);
    else form.post('/administration/branches', options);
  };
  return <form onSubmit={submit} className="grid gap-3 md:grid-cols-2">
    <label className="text-sm">Branch name<input required value={form.data.name} onChange={e => form.setData('name', e.target.value)} className="mt-1 w-full rounded-lg border px-3 py-2 dark:bg-slate-950"/></label>
    <label className="text-sm">Branch code<input required value={form.data.code} onChange={e => form.setData('code', e.target.value)} className="mt-1 w-full rounded-lg border px-3 py-2 uppercase dark:bg-slate-950"/></label>
    <label className="text-sm">Branch type<select value={form.data.branch_type} onChange={e => form.setData('branch_type', e.target.value)} className="mt-1 w-full rounded-lg border px-3 py-2 dark:bg-slate-950">{[['showroom','Showroom'],['service_center','Service centre'],['warehouse','Warehouse'],['head_office','Head office']].map(([v,l])=><option key={v} value={v}>{l}</option>)}</select></label>
    <label className="text-sm">Phone<input value={form.data.phone} onChange={e => form.setData('phone', e.target.value)} className="mt-1 w-full rounded-lg border px-3 py-2 dark:bg-slate-950"/></label>
    <label className="text-sm">Email<input type="email" value={form.data.email} onChange={e => form.setData('email', e.target.value)} className="mt-1 w-full rounded-lg border px-3 py-2 dark:bg-slate-950"/></label>
    <label className="text-sm">GSTIN<input maxLength={15} value={form.data.gstin} onChange={e => form.setData('gstin', e.target.value.toUpperCase())} className="mt-1 w-full rounded-lg border px-3 py-2 uppercase dark:bg-slate-950"/></label>
    <label className="text-sm md:col-span-2">Address line 1<input value={form.data.address_line_1} onChange={e => form.setData('address_line_1', e.target.value)} className="mt-1 w-full rounded-lg border px-3 py-2 dark:bg-slate-950"/></label>
    <label className="text-sm md:col-span-2">Address line 2<input value={form.data.address_line_2} onChange={e => form.setData('address_line_2', e.target.value)} className="mt-1 w-full rounded-lg border px-3 py-2 dark:bg-slate-950"/></label>
    <label className="text-sm">City<input value={form.data.city} onChange={e => form.setData('city', e.target.value)} className="mt-1 w-full rounded-lg border px-3 py-2 dark:bg-slate-950"/></label>
    <label className="text-sm">District<input value={form.data.district} onChange={e => form.setData('district', e.target.value)} className="mt-1 w-full rounded-lg border px-3 py-2 dark:bg-slate-950"/></label>
    <label className="text-sm">State<input value={form.data.state} onChange={e => form.setData('state', e.target.value)} className="mt-1 w-full rounded-lg border px-3 py-2 dark:bg-slate-950"/></label>
    <label className="text-sm">Postal code<input value={form.data.postal_code} onChange={e => form.setData('postal_code', e.target.value)} className="mt-1 w-full rounded-lg border px-3 py-2 dark:bg-slate-950"/></label>
    <div className="flex flex-wrap gap-2 md:col-span-2">{Object.values(form.errors).map((error,i)=><p key={i} className="w-full text-sm text-red-600">{error}</p>)}<button disabled={form.processing} className="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white">{branch?'Save changes':'Create branch'}</button><button type="button" onClick={onClose} className="rounded-lg border px-4 py-2 text-sm">Cancel</button></div>
  </form>;
}

function AssignmentEditor({ branch, users, onClose }: { branch: BranchRow; users: UserOption[]; onClose: () => void }) {
  const [selected, setSelected] = useState<number[]>(branch.users.map(user => user.id));
  const [primary, setPrimary] = useState<number | null>(branch.users.find(user => user.is_default)?.id ?? branch.users.find(user => user.is_primary)?.id ?? null);
  const form = useForm({ user_ids: selected, primary_user_id: primary });
  const toggle = (id: number) => setSelected(current => current.includes(id) ? current.filter(value => value !== id) : [...current, id]);
  const submit = (event: FormEvent) => {
    event.preventDefault();
    form.transform(() => ({ user_ids: selected, primary_user_id: primary && selected.includes(primary) ? primary : null }));
    form.put(`/administration/branches/${branch.id}/users`, { onSuccess: onClose });
  };
  return <form onSubmit={submit} className="space-y-3">
    <p className="text-sm text-slate-500">Select staff who can be assigned to this branch and choose one default branch user.</p>
    <div className="max-h-64 space-y-2 overflow-y-auto">{users.map(user=><label key={user.id} className="flex items-center gap-3 rounded-lg border p-3 text-sm dark:border-slate-700"><input type="checkbox" checked={selected.includes(user.id)} onChange={()=>toggle(user.id)}/><span className="min-w-0 flex-1"><span className="block font-medium">{user.name}</span><span className="text-xs text-slate-500">{user.email}</span></span><input type="radio" name="primary" aria-label={`Set ${user.name} as default branch user`} disabled={!selected.includes(user.id)} checked={primary===user.id} onChange={()=>setPrimary(user.id)}/></label>)}</div>
    {Object.values(form.errors).map((error,i)=><p key={i} className="text-sm text-red-600">{error}</p>)}
    <div className="flex gap-2"><button disabled={form.processing} className="rounded-lg bg-emerald-700 px-4 py-2 text-sm text-white">Save assignments</button><button type="button" onClick={onClose} className="rounded-lg border px-4 py-2 text-sm">Cancel</button></div>
  </form>;
}

export default function BranchesIndex({ branches, users }: Props) {
  const [editing, setEditing] = useState<BranchRow | null | undefined>(undefined);
  const [assigning, setAssigning] = useState<BranchRow | null>(null);
  return <main className="space-y-6 p-6">
    <Head title="Branch administration"/>
    <header className="flex flex-wrap items-end justify-between gap-3"><div><h1 className="text-2xl font-semibold">Branch administration</h1><p className="mt-1 text-sm text-slate-500">Manage dealership locations, operating details and staff assignments.</p></div><button onClick={()=>setEditing(null)} className="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white">Add branch</button></header>
    {editing !== undefined && <section className="space-y-4 rounded-xl border bg-white p-5 dark:border-slate-800 dark:bg-slate-900"><h2 className="font-semibold">{editing?'Edit branch':'Create branch'}</h2><BranchForm branch={editing ?? undefined} onClose={()=>setEditing(undefined)}/></section>}
    {assigning && <section className="space-y-4 rounded-xl border bg-white p-5 dark:border-slate-800 dark:bg-slate-900"><h2 className="font-semibold">Staff assignments — {assigning.name}</h2><AssignmentEditor branch={assigning} users={users} onClose={()=>setAssigning(null)}/></section>}
    <section className="overflow-hidden rounded-xl border bg-white dark:border-slate-800 dark:bg-slate-900"><div className="overflow-x-auto"><table className="w-full min-w-[850px] text-left text-sm"><thead className="bg-slate-50 dark:bg-slate-800"><tr>{['Branch','Type','Location','Staff','Status','Actions'].map(item=><th key={item} className="px-4 py-3 font-semibold">{item}</th>)}</tr></thead><tbody className="divide-y dark:divide-slate-800">{branches.data.map(branch=><tr key={branch.id}><td className="px-4 py-3"><div className="font-medium">{branch.name}</div><div className="text-xs text-slate-500">{branch.code}</div></td><td className="px-4 py-3 capitalize">{branch.branch_type.replaceAll('_',' ')}</td><td className="px-4 py-3">{[branch.city,branch.state].filter(Boolean).join(', ')||'—'}</td><td className="px-4 py-3">{branch.users_count}</td><td className="px-4 py-3"><span className={branch.is_active?'text-emerald-700':'text-slate-500'}>{branch.is_active?'Active':'Inactive'}</span></td><td className="space-x-3 px-4 py-3 whitespace-nowrap"><button onClick={()=>setEditing(branch)} className="font-medium text-emerald-700">Edit</button><button onClick={()=>setAssigning(branch)} className="font-medium text-blue-700">Staff</button><button onClick={()=>router.patch(`/administration/branches/${branch.id}/toggle-active`)} className="font-medium text-slate-600">{branch.is_active?'Deactivate':'Activate'}</button></td></tr>)}{branches.data.length===0&&<tr><td colSpan={6} className="px-4 py-12 text-center text-slate-500">No branches configured yet.</td></tr>}</tbody></table></div><nav className="flex flex-wrap gap-2 border-t p-3 dark:border-slate-800">{branches.links.map((link,i)=><a key={i} href={link.url??'#'} className={`rounded border px-3 py-1 text-sm ${link.active?'bg-emerald-700 text-white':''}`} dangerouslySetInnerHTML={{__html:link.label}}/>)}</nav></section>
  </main>;
}
