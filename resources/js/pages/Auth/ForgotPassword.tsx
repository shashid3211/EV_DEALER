import { Head, useForm } from '@inertiajs/react';

export default function ForgotPassword({ status }: { status?: string }) {
  const form = useForm({ email: '' });
  return (
    <main className="flex min-h-screen items-center justify-center bg-slate-50 px-4 dark:bg-slate-950">
      <Head title="Forgot password" />
      <form onSubmit={e => { e.preventDefault(); form.post('/forgot-password'); }} className="w-full max-w-md space-y-5 rounded-2xl border bg-white p-8 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div><h1 className="text-xl font-semibold">Reset your password</h1><p className="mt-1 text-sm text-slate-500">Enter your account email to receive a reset link.</p></div>
        {(status || form.recentlySuccessful) && <p className="text-sm text-emerald-700">{status || 'If the account is eligible, a reset link has been sent.'}</p>}
        <label className="block text-sm font-medium">Email address<input type="email" required autoComplete="email" value={form.data.email} onChange={e => form.setData('email', e.target.value)} className="mt-1.5 w-full rounded-lg border bg-transparent px-3 py-2.5" /></label>
        {form.errors.email && <p className="text-sm text-red-600">{form.errors.email}</p>}
        <button disabled={form.processing} className="w-full rounded-lg bg-emerald-700 px-4 py-2.5 font-medium text-white disabled:opacity-60">Send reset link</button>
        <a href="/login" className="block text-center text-sm text-emerald-700">Back to sign in</a>
      </form>
    </main>
  );
}
