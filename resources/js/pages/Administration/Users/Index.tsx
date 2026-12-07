import { Head, useForm, router } from '@inertiajs/react';
import { FormEvent } from 'react';

type BranchOption = { id: number; name: string; code: string };
type UserRow = {
  id: number; name: string; email: string; is_active: boolean; roles: string[];
  created_at: string | null; branches: BranchOption[]; default_branch_id: number | null;
};
type Props = {
  users: { data: UserRow[]; links: Array<{ url: string | null; label: string; active: boolean }> };
  roles: string[]; branches: BranchOption[];
};

function BranchFields({ branches, selected, defaultId, setSelected, setDefault }: {
  branches: BranchOption[]; selected: number[]; defaultId: number | null;
  setSelected: (ids: number[]) => void; setDefault: (id: number | null) => void;
}) {
  const toggle = (id: number, checked: boolean) => {
    const next = checked ? [...selected, id] : selected.filter(value => value !== id);
    setSelected(next);
    if (defaultId !== null && !next.includes(defaultId)) setDefault(null);
  };
  return <fieldset className="space-y-2 md:col-span-2">
    <legend className="text-sm font-medium">Assigned branches</legend>
    {branches.length === 0 ? <p className="text-xs text-slate-500">Create and activate a branch before assigning staff.</p> :
      <div className="grid gap-2 sm:grid-cols-2">
        {branches.map(branch => <label key={branch.id} className="flex items-center gap-2 text-sm">
          <input type="checkbox" checked={selected.includes(branch.id)} onChange={e => toggle(branch.id, e.target.checked)} />
          {branch.name} <span className="text-slate-500">({branch.code})</span>
        </label>)}
      </div>}
    <label className="block space-y-1 text-sm">
      <span>Default branch</span>
      <select value={defaultId ?? ''} onChange={e => setDefault(e.target.value ? Number(e.target.value) : null)}
        className="w-full rounded-lg border bg-transparent px-3 py-2">
        <option value="">No default branch</option>
        {branches.filter(branch => selected.includes(branch.id)).map(branch =>
          <option key={branch.id} value={branch.id}>{branch.name} ({branch.code})</option>)}
      </select>
    </label>
  </fieldset>;
}

function UserActions({ user, roles, branches }: { user: UserRow; roles: string[]; branches: BranchOption[] }) {
  const edit = useForm({
    name: user.name, email: user.email, role: user.roles[0] ?? roles[0] ?? '',
    branch_ids: user.branches.map(branch => branch.id), default_branch_id: user.default_branch_id,
  });
  const password = useForm({ password: '', password_confirmation: '' });
  return <div className="min-w-64 space-y-3">
    <form onSubmit={e => { e.preventDefault(); edit.put(`/administration/users/${user.id}`); }} className="space-y-2">
      <input aria-label="User name" value={edit.data.name} onChange={e => edit.setData('name', e.target.value)} className="w-full rounded border bg-transparent px-2 py-1" />
      <input aria-label="User email" type="email" value={edit.data.email} onChange={e => edit.setData('email', e.target.value)} className="w-full rounded border bg-transparent px-2 py-1" />
      <select aria-label="User role" value={edit.data.role} onChange={e => edit.setData('role', e.target.value)} className="w-full rounded border bg-transparent px-2 py-1">
        {roles.map(role => <option key={role}>{role}</option>)}
      </select>
      <BranchFields branches={branches} selected={edit.data.branch_ids} defaultId={edit.data.default_branch_id}
        setSelected={ids => edit.setData('branch_ids', ids)} setDefault={id => edit.setData('default_branch_id', id)} />
      <button disabled={edit.processing} className="text-xs font-medium text-emerald-700">Save account and branches</button>
      {Object.values(edit.errors).map((error, i) => <p key={i} className="text-xs text-red-600">{error}</p>)}
    </form>
    <form onSubmit={e => { e.preventDefault(); password.put(`/administration/users/${user.id}/password`, { onSuccess: () => password.reset() }); }} className="space-y-1">
      <input aria-label="New password" type="password" placeholder="New password" value={password.data.password} onChange={e => password.setData('password', e.target.value)} className="w-full rounded border bg-transparent px-2 py-1" />
      <input aria-label="Confirm new password" type="password" placeholder="Confirm new password" value={password.data.password_confirmation} onChange={e => password.setData('password_confirmation', e.target.value)} className="w-full rounded border bg-transparent px-2 py-1" />
      <button className="text-xs font-medium text-emerald-700">Reset password</button>
      {Object.values(password.errors).map((error, i) => <p key={i} className="text-xs text-red-600">{error}</p>)}
    </form>
  </div>;
}

export default function UsersIndex({ users, roles, branches }: Props) {
  const form = useForm({
    name: '', email: '', password: '', password_confirmation: '', role: roles[0] ?? '',
    branch_ids: [] as number[], default_branch_id: null as number | null,
  });
  const submit = (e: FormEvent) => { e.preventDefault(); form.post('/administration/users', { onSuccess: () => form.reset() }); };
  return (
    <main className="space-y-6 p-6">
      <Head title="User administration" />
      <header><h1 className="text-2xl font-semibold">User administration</h1><p className="text-sm text-slate-500">Create and manage dealership staff access.</p></header>
      <section className="rounded-xl border bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
        <h2 className="mb-4 font-semibold">Create user</h2>
        <form onSubmit={submit} className="grid gap-3 md:grid-cols-2">
          <input required placeholder="Full name" value={form.data.name} onChange={e => form.setData('name', e.target.value)} className="rounded-lg border bg-transparent px-3 py-2" />
          <input required type="email" placeholder="Email address" value={form.data.email} onChange={e => form.setData('email', e.target.value)} className="rounded-lg border bg-transparent px-3 py-2" />
          <input required type="password" placeholder="Temporary password (12+ characters)" value={form.data.password} onChange={e => form.setData('password', e.target.value)} className="rounded-lg border bg-transparent px-3 py-2" />
          <input required type="password" placeholder="Confirm password" value={form.data.password_confirmation} onChange={e => form.setData('password_confirmation', e.target.value)} className="rounded-lg border bg-transparent px-3 py-2" />
          <select value={form.data.role} onChange={e => form.setData('role', e.target.value)} className="rounded-lg border bg-transparent px-3 py-2">{roles.map(role => <option key={role}>{role}</option>)}</select>
          <BranchFields branches={branches} selected={form.data.branch_ids} defaultId={form.data.default_branch_id}
            setSelected={ids => form.setData('branch_ids', ids)} setDefault={id => form.setData('default_branch_id', id)} />
          <button disabled={form.processing} className="rounded-lg bg-emerald-700 px-4 py-2 font-medium text-white">Create user</button>
          {Object.values(form.errors).map((error, i) => <p key={i} className="text-sm text-red-600 md:col-span-2">{error}</p>)}
        </form>
      </section>
      <section className="overflow-hidden rounded-xl border bg-white dark:border-slate-800 dark:bg-slate-900">
        <div className="overflow-x-auto"><table className="w-full text-left text-sm"><thead className="bg-slate-50 dark:bg-slate-800"><tr>{['User', 'Role', 'Assigned branches', 'Status', 'Created', 'Action'].map(x => <th key={x} className="px-4 py-3 font-semibold">{x}</th>)}</tr></thead>
          <tbody>{users.data.map(user => <tr key={user.id} className="border-t align-top dark:border-slate-800">
            <td className="px-4 py-3"><div className="font-medium">{user.name}</div><div className="text-slate-500">{user.email}</div></td>
            <td className="px-4 py-3">{user.roles.join(', ')}</td>
            <td className="px-4 py-3"><div>{user.branches.map(branch => <div key={branch.id}>{branch.name} <span className="text-slate-500">({branch.code})</span></div>)}</div>
              <div className="mt-1 text-xs text-emerald-700">Default: {user.branches.find(branch => branch.id === user.default_branch_id)?.name ?? 'Not set'}</div></td>
            <td className="px-4 py-3">{user.is_active ? 'Active' : 'Inactive'}</td>
            <td className="px-4 py-3">{user.created_at ?? '—'}</td>
            <td className="space-y-2 px-4 py-3"><button disabled={user.roles.includes('Owner')} onClick={() => router.patch(`/administration/users/${user.id}/toggle-active`)} className="font-medium text-emerald-700 disabled:opacity-40">{user.is_active ? 'Deactivate' : 'Activate'}</button>
              <UserActions user={user} roles={roles} branches={branches} /></td>
          </tr>)}</tbody>
        </table></div>
        <nav className="flex flex-wrap gap-2 border-t p-3 dark:border-slate-800">{users.links.map((link, i) => <a key={i} href={link.url ?? '#'} className={`rounded border px-3 py-1 text-sm ${link.active ? 'bg-emerald-700 text-white' : ''}`} dangerouslySetInnerHTML={{ __html: link.label }} />)}</nav>
      </section>
    </main>
  );
}
