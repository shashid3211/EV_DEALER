import { Head, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';
import { LockKeyhole } from 'lucide-react';

export default function Login() {
  const form = useForm({ email: '', password: '', remember: false });
  const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    form.post('/login');
  };

  return (
    <main className="flex min-h-screen items-center justify-center bg-slate-50 px-4 py-10 dark:bg-slate-950">
      <Head title="Sign in" />
      <section className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div className="mb-7 flex items-center gap-3">
          <div className="rounded-xl bg-emerald-700 p-3 text-white"><LockKeyhole size={22} /></div>
          <div><h1 className="text-xl font-semibold text-slate-900 dark:text-white">EV Dealership Management</h1><p className="text-sm text-slate-500">Sign in to your dealership workspace</p></div>
        </div>
        <form onSubmit={submit} className="space-y-5">
          <label className="block text-sm font-medium text-slate-700 dark:text-slate-200">Email address
            <input type="email" autoComplete="username" value={form.data.email} onChange={e => form.setData('email', e.target.value)} className="mt-1.5 w-full rounded-lg border border-slate-300 bg-transparent px-3 py-2.5 outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 dark:border-slate-700" required />
          </label>
          {form.errors.email && <p className="text-sm text-red-600">{form.errors.email}</p>}
          <label className="block text-sm font-medium text-slate-700 dark:text-slate-200">Password
            <input type="password" autoComplete="current-password" value={form.data.password} onChange={e => form.setData('password', e.target.value)} className="mt-1.5 w-full rounded-lg border border-slate-300 bg-transparent px-3 py-2.5 outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 dark:border-slate-700" required />
          </label>
          <div className="flex items-center justify-between gap-3">
            <label className="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300"><input type="checkbox" checked={form.data.remember} onChange={e => form.setData('remember', e.target.checked)} /> Remember me</label>
            <a href="/forgot-password" className="text-sm font-medium text-emerald-700 hover:underline dark:text-emerald-400">Forgot password?</a>
          </div>
          <button type="submit" disabled={form.processing} className="w-full rounded-lg bg-emerald-700 px-4 py-2.5 font-medium text-white hover:bg-emerald-800 disabled:opacity-60">{form.processing ? 'Signing in…' : 'Sign in'}</button>
        </form>
      </section>
    </main>
  );
}
