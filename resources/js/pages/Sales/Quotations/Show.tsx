import { Link, router, useForm } from '@inertiajs/react';
import { AppLayout } from '@/layouts/app-layout';
import { StatusBadge } from '@/components/app/status-badge';

type Props = { quotation: any; whatsappDelivery: any; whatsappDeliveries: any[]; canRetryWhatsApp: boolean };
const money = (value: unknown) => \`₹\${Number(value ?? 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}\`;
const card = 'rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900';
const button = 'inline-flex items-center justify-center rounded-xl border border-slate-200 px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800';
const primary = 'inline-flex items-center justify-center rounded-xl bg-emerald-700 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-emerald-800 disabled:opacity-50';

function Metric({ label, value, highlight = false }: { label: string; value: unknown; highlight?: boolean }) {
  return <div className={\`rounded-xl border p-4 dark:border-slate-800 \${highlight ? 'border-emerald-200 bg-emerald-50/70 dark:bg-emerald-950/20' : 'border-slate-200 bg-white dark:bg-slate-900'}\`}><p className="text-xs font-semibold uppercase tracking-wide text-slate-500">{label}</p><p className="mt-2 text-xl font-bold tracking-tight text-slate-900 dark:text-white">{money(value)}</p></div>;
}
function Section({ title, description, children, trailing }: { title: string; description?: string; children: React.ReactNode; trailing?: React.ReactNode }) {
  return <section className={card}><div className="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800"><div><h2 className="font-semibold text-slate-900 dark:text-white">{title}</h2>{description && <p className="mt-1 text-sm text-slate-500">{description}</p>}</div>{trailing}</div>{children}</section>;
}
const customerName = (customer: any) => customer?.business_name || [customer?.first_name, customer?.last_name].filter(Boolean).join(' ') || 'Customer';

export default function Page({ quotation: q, whatsappDelivery, whatsappDeliveries = [], canRetryWhatsApp }: Props) {
  const submit = useForm({});
  const whatsapp = useForm({});
  const retry = useForm({});
  const act = (url: string) => submit.patch(url);
  const customer = q.customer || {};
  const retryDelivery = (id: number) => retry.patch(\`/notifications/logs/\${id}/retry\`, { onSuccess: () => router.reload({ only: ['whatsappDelivery', 'whatsappDeliveries'], preserveScroll: true }) });

  return <AppLayout>
    <main className="mx-auto max-w-7xl space-y-6 p-4 md:p-6">
      <Link href="/sales/quotations" className="inline-flex items-center gap-2 text-sm font-medium text-emerald-700 hover:text-emerald-800 dark:text-emerald-400">← <span>All quotations</span></Link>
      <header className="flex flex-col justify-between gap-4 rounded-2xl bg-gradient-to-br from-slate-900 to-slate-800 p-5 text-white shadow-sm sm:flex-row sm:items-center md:p-7">
        <div className="min-w-0"><p className="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-300">Sales quotation</p><h1 className="mt-2 break-words text-2xl font-bold tracking-tight md:text-3xl">{q.quotation_number}</h1><p className="mt-2 text-sm text-slate-300">{customerName(customer)} <span className="px-1 text-slate-500">·</span> {customer.phone || 'No phone recorded'}</p><p className="mt-1 text-xs text-slate-400">Valid until {q.valid_until || '—'}</p></div>
        <div className="flex flex-wrap items-center gap-2"><StatusBadge status={q.status} /><a href={\`/sales/quotations/\${q.id}/pdf\`} className="rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-sm font-semibold text-white hover:bg-white/15">Download PDF</a><button type="button" onClick={() => whatsapp.post(\`/sales/quotations/\${q.id}/whatsapp\`)} disabled={whatsapp.processing} className="rounded-xl bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-emerald-500 disabled:opacity-50">{whatsapp.processing ? 'Queueing…' : 'Send PDF via WhatsApp'}</button></div>
      </header>

      <section className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"><Metric label="Subtotal" value={q.subtotal} /><Metric label="Discount" value={q.discount_total} /><Metric label="Tax" value={q.tax_total} /><Metric label="Quotation total" value={q.grand_total} highlight /></section>

      <Section title="Quotation items" description="Saved quotation line snapshots and calculated totals.">
        <div className="overflow-x-auto"><table className="w-full min-w-[680px] text-left text-sm"><thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:bg-slate-800/60"><tr><th className="px-5 py-3">Description</th><th className="px-3 py-3 text-right">Qty</th><th className="px-3 py-3 text-right">Unit price</th><th className="px-3 py-3 text-right">Discount</th><th className="px-3 py-3 text-right">Tax</th><th className="px-5 py-3 text-right">Line total</th></tr></thead><tbody className="divide-y divide-slate-100 dark:divide-slate-800">{(q.items || []).map((item: any) => <tr key={item.id}><td className="px-5 py-3 font-medium text-slate-800 dark:text-slate-200">{item.description || item.variant?.name || 'Quotation item'}</td><td className="px-3 py-3 text-right">{item.quantity}</td><td className="px-3 py-3 text-right tabular-nums">{money(item.unit_price)}</td><td className="px-3 py-3 text-right tabular-nums">{money(item.discount_amount)}</td><td className="px-3 py-3 text-right tabular-nums">{money(item.tax_amount)}</td><td className="px-5 py-3 text-right font-semibold tabular-nums">{money(item.line_total)}</td></tr>)}{!q.items?.length && <tr><td colSpan={6} className="px-5 py-8 text-center text-slate-500">No quotation lines found.</td></tr>}</tbody></table></div>
        <div className="flex justify-end border-t border-slate-100 p-5 dark:border-slate-800"><div className="w-full max-w-xs space-y-2 text-sm"><div className="flex justify-between text-slate-500"><span>Subtotal</span><span>{money(q.subtotal)}</span></div><div className="flex justify-between text-slate-500"><span>Discount</span><span>{money(q.discount_total)}</span></div><div className="flex justify-between text-slate-500"><span>Tax</span><span>{money(q.tax_total)}</span></div><div className="flex justify-between border-t pt-3 text-base font-bold dark:border-slate-700"><span>Grand total</span><span>{money(q.grand_total)}</span></div></div></div>
      </Section>

      <Section title="Approval actions" description="Actions are controlled by the existing Laravel permissions.">
        <div className="flex flex-wrap items-center gap-2 p-5">
          {q.status === 'draft' && <button type="button" onClick={() => act(\`/sales/quotations/\${q.id}/submit\`)} disabled={submit.processing} className={primary}>Submit for approval</button>}
          {q.status === 'pending_approval' && <button type="button" onClick={() => act(\`/sales/quotations/\${q.id}/approve\`)} disabled={submit.processing} className={primary}>Approve quotation</button>}
          {!['draft', 'pending_approval'].includes(q.status) && <p className="text-sm text-slate-500">No approval action is available for this quotation status.</p>}
          {Object.values(submit.errors).map((error, index) => <p key={index} className="w-full text-sm text-red-600">{error}</p>)}
        </div>
      </Section>

      <Section title="WhatsApp delivery" description="Delivery status is reported by the configured WhatsApp provider." trailing={<div className="flex items-center gap-2">{whatsappDelivery && <StatusBadge status={whatsappDelivery.status} />}<button type="button" onClick={() => router.reload({ only: ['whatsappDelivery', 'whatsappDeliveries'], preserveScroll: true })} className={button}>Refresh status</button></div>}>
        {!whatsappDelivery ? <p className="p-5 text-sm text-slate-500">No WhatsApp delivery has been queued for this quotation.</p> : <div className="space-y-2 p-5 text-sm">
          <p className="text-slate-500">Attempts: {whatsappDelivery.attempts ?? 0}</p>
          {whatsappDelivery.sent_at && <p className="text-slate-500">Sent: {whatsappDelivery.sent_at}</p>}
          {whatsappDelivery.delivered_at && <p className="text-slate-500">Delivered: {whatsappDelivery.delivered_at}</p>}
          {whatsappDelivery.read_at && <p className="text-slate-500">Read: {whatsappDelivery.read_at}</p>}
          {whatsappDelivery.failure_reason && <p className="text-red-600">{whatsappDelivery.failure_reason}</p>}
          {whatsappDelivery.provider_reference && <p className="break-all text-xs text-slate-500">Provider reference: {whatsappDelivery.provider_reference}</p>}
          {whatsappDelivery.status === 'failed' && canRetryWhatsApp && !whatsappDelivery.metadata?.document && <button type="button" onClick={() => retryDelivery(whatsappDelivery.id)} disabled={retry.processing} className="rounded-xl bg-amber-600 px-3.5 py-2 text-sm font-semibold text-white disabled:opacity-50">{retry.processing ? 'Queueing retry…' : 'Retry WhatsApp delivery'}</button>}
          {Object.values(retry.errors).map((error, index) => <p key={index} className="text-xs text-red-600">{error}</p>)}
        </div>}
      </Section>

      <Section title="WhatsApp delivery history" description="Latest 10 attempts for this quotation.">
        {!whatsappDeliveries.length ? <p className="p-5 text-sm text-slate-500">No delivery history yet.</p> : <div className="divide-y divide-slate-100 dark:divide-slate-800">{whatsappDeliveries.map((delivery: any) => <article key={delivery.id} className="flex flex-col justify-between gap-3 p-4 sm:flex-row sm:items-center"><div><div className="flex flex-wrap items-center gap-2"><span className="text-sm font-semibold">Attempt #{delivery.id}</span><StatusBadge status={delivery.status} /></div><p className="mt-1 text-xs text-slate-500">Queued: {delivery.created_at || delivery.scheduled_at || '—'} · Attempts: {delivery.attempts ?? 0}</p>{delivery.retry_of_notification_id && <p className="mt-1 text-xs text-slate-500">Retry of attempt #{delivery.retry_of_notification_id}</p>}{delivery.sent_at && <p className="mt-1 text-xs text-slate-500">Sent: {delivery.sent_at}</p>}{delivery.delivered_at && <p className="mt-1 text-xs text-slate-500">Delivered: {delivery.delivered_at}</p>}{delivery.read_at && <p className="mt-1 text-xs text-slate-500">Read: {delivery.read_at}</p>}{delivery.failure_reason && <p className="mt-1 text-xs text-red-600">{delivery.failure_reason}</p>}</div>{delivery.status === 'failed' && canRetryWhatsApp && !delivery.metadata?.document && <button type="button" onClick={() => retryDelivery(delivery.id)} disabled={retry.processing} className="rounded-xl bg-amber-600 px-3 py-2 text-xs font-semibold text-white disabled:opacity-50">Retry this attempt</button>}</article>)}</div>}
      </Section>

      {q.notes && <Section title="Notes"><p className="whitespace-pre-wrap p-5 text-sm text-slate-700 dark:text-slate-300">{q.notes}</p></Section>}
    </main>
  </AppLayout>;
}
