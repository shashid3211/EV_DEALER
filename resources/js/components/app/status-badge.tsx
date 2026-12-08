const tones: Record<string, string> = {
  open: 'bg-sky-100 text-sky-800', in_progress: 'bg-blue-100 text-blue-800',
  waiting_customer: 'bg-amber-100 text-amber-800', resolved: 'bg-emerald-100 text-emerald-800',
  closed: 'bg-slate-100 text-slate-600', failed: 'bg-red-100 text-red-800',
  approved: 'bg-emerald-100 text-emerald-800', cancelled: 'bg-red-100 text-red-700',
  queued: 'bg-amber-100 text-amber-800', processing: 'bg-blue-100 text-blue-800',
  sent: 'bg-sky-100 text-sky-800', delivered: 'bg-emerald-100 text-emerald-800',
  read: 'bg-violet-100 text-violet-800', draft: 'bg-slate-100 text-slate-700',
  pending_approval: 'bg-amber-100 text-amber-800', issued: 'bg-sky-100 text-sky-800',
  partially_paid: 'bg-amber-100 text-amber-800', paid: 'bg-emerald-100 text-emerald-800',
};
export function StatusBadge({ status }: { status: string }) {
  const key = (status || 'unknown').toLowerCase();
  return <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-medium ${tones[key] ?? 'bg-slate-100 text-slate-700'}`}>{key.replaceAll('_', ' ')}</span>;
}
