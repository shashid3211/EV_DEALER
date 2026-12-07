import { Head, useForm } from '@inertiajs/react';

export default function ResetPassword({ token, email }: { token: string; email?: string }) {
  const form = useForm({ token, email: email ?? '', password: '', password_confirmation: '' });
  return (
    <main className="flex min-h-screen items-center justify-center bg-slate-50 px-4 dark:bg-slate-950">
      <Head title="Choose a new password" />
      <form onSubmit={e => { e.preventDefault(); form.post('/reset-password'); }} className="w-full max-w-md space-y-5 rounded-2xl border bg-white p-8 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div><h1 className="text-xl font-semibold">Choose a new password</h1><p className="mt-1 text-sm text-slate-500">Use at least 12 characters with mixed case, numbers and symbols.</p></div>
        <label className="block text-sm font-medium">Email<input type="email" required value={form.data.email} onChange={e => form.setData('email', e.target.value)} className="mt-1.5 w-full rounded-lg border bg-transparent px-3 py-2.5" /></label>
        <label className="block text-sm font-medium">New password<input type="password" required autoComplete="new-password" value={form.data.password} onChange={e => form.setData('password', e.target.value)} className="mt-1.5 w-full rounded-lg border bg-transparent px-3 py-2.5" /></label>
        <label className="block text-sm font-medium">Confirm password<input type="password" required autoComplete="new-password" value={form.data.password_confirmation} onChange={e => form.setData('password_confirmation', e.target.value)} className="mt-1.5 w-full rounded-lg border bg-transparent px-3 py-2.5" /></label>
        {Object.values(form.errors).map((error, i) => <p key={i} className="text-sm text-red-600">{error}</p>)}
        <button disabled={form.processing} className="w-full rounded-lg bg-emerald-700 px-4 py-2.5 font-medium text-white disabled:opacity-60">Update password</button>
      </form>
    </main>
  );
}
