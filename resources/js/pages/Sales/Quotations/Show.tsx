import { Link, router, useForm } from '@inertiajs/react';
import { AppLayout } from '@/layouts/app-layout';
import { StatusBadge } from '@/components/app/status-badge';

type Props = { quotation: any; whatsappDelivery: any; whatsappDeliveries: any[]; canRetryWhatsApp: boolean };

export default function Page({ quotation: q, whatsappDelivery, whatsappDeliveries, canRetryWhatsApp }: Props) {
  const submit = useForm({});
  const whatsapp = useForm({});
  const retry = useForm({});
  const act = (url: string) => submit.patch(url);
  const customer = q.customer || {};

  return <AppLayout><main className="space-y-5 p-4 md:p-6">
    <Link href="/sales/quotations" className="text-sm text-emerald-700">← Quotations</Link>
    <header className="flex flex-wrap items-start justify-between gap-3">
      <div>
        <h1 className="text-2xl font-semibold">{q.quotation_number}</h1>
        <p className="text-sm text-slate-500">{customer.business_name || `${customer.first_name || ''} ${customer.last_name || ''}`} · Valid until {q.valid_until}</p>
        <div className="mt-2 flex flex-wrap gap-2">
          <a href={`/sales/quotations/${q.id}/pdf`} className="inline-flex rounded-lg border px-3 py-2 text-sm font-medium hover:bg-slate-50">Download PDF</a>
          <button type="button" onClick={() => whatsapp.post(`/sales/quotations/${q.id}/whatsapp`)} disabled={whatsapp.processing} className="inline-flex rounded-lg bg-emerald-700 px-3 py-2 text-sm font-medium text-white disabled:opacity-50">{whatsapp.processing ? 'Queueing…' : 'Send PDF via WhatsApp'}</button>
        </div>
      </div>
      <StatusBadge status={q.status} />
    </header>

    <section className="rounded-xl border bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <strong>WhatsApp delivery</strong>
        <div className="flex items-center gap-2">
          {whatsappDelivery && <StatusBadge status={whatsappDelivery.status} />}
          <button type="button" onClick={() => router.reload({ only: ['whatsappDelivery', 'whatsappDeliveries'], preserveScroll: true })} className="rounded-lg border px-3 py-1.5 text-xs font-medium hover:bg-slate-50 dark:border-slate-700">Refresh status</button>
        </div>
      </div>
      {!whatsappDelivery ? <p className="mt-2 text-sm text-slate-500">No WhatsApp delivery has been queued for this quotation.</p> : <>
        <p className="mt-2 text-xs text-slate-500">Attempts: {whatsappDelivery.attempts ?? 0}</p>
        {whatsappDelivery.sent_at && <p className="mt-1 text-xs text-slate-500">Sent at {whatsappDelivery.sent_at}</p>}
        {whatsappDelivery.delivered_at && <p className="mt-1 text-xs text-slate-500">Delivered at {whatsappDelivery.delivered_at}</p>}
        {whatsappDelivery.read_at && <p className="mt-1 text-xs text-slate-500">Read at {whatsappDelivery.read_at}</p>}
        {whatsappDelivery.failure_reason && <p className="mt-2 text-sm text-red-600">{whatsappDelivery.failure_reason}</p>}
        {whatsappDelivery.provider_reference && <p className="mt-2 break-all text-xs text-slate-500">Provider reference: {whatsappDelivery.provider_reference}</p>}
        {whatsappDelivery.status === 'failed' && canRetryWhatsApp && !whatsappDelivery.metadata?.document && <button type="button" onClick={() => retry.patch(`/notifications/logs/${whatsappDelivery.id}/retry`, { onSuccess: () => router.reload({ only: ['whatsappDelivery'], preserveScroll: true }) })} disabled={retry.processing} className="mt-3 rounded-lg bg-amber-600 px-3 py-2 text-sm font-medium text-white disabled:opacity-50">{retry.processing ? 'Queueing retry…' : 'Retry WhatsApp delivery'}</button>}
      </>}
      {retry.errors && Object.values(retry.errors).map((error, index) => <p key={index} className="mt-2 text-xs text-red-600">{error}</p>)}
    </section>

    </section>

    <section className="rounded-xl border bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
      <div className="mb-3 flex items-center justify-between gap-2"><h2 className="font-semibold">WhatsApp delivery history</h2><span className="text-xs text-slate-500">Latest 10 attempts</span></div>
      {!whatsappDeliveries?.length ? <p className="text-sm text-slate-500">No delivery history yet.</p> : <div className="space-y-3">{whatsappDeliveries.map((delivery: any) => <article key={delivery.id} className="rounded-lg border p-3 dark:border-slate-700"><div className="flex flex-wrap items-center justify-between gap-2"><div className="text-sm font-medium">Attempt #{delivery.id}</div><StatusBadge status={delivery.status} /></div><p className="mt-1 text-xs text-slate-500">Queued: {delivery.created_at || delivery.scheduled_at || '—'} · Attempts: {delivery.attempts ?? 0}</p>{delivery.retry_of_notification_id && <p className="mt-1 text-xs text-slate-500">Retry of attempt #{delivery.retry_of_notification_id}</p>}{delivery.sent_at && <p className="mt-1 text-xs text-slate-500">Sent: {delivery.sent_at}</p>}{delivery.delivered_at && <p className="mt-1 text-xs text-slate-500">Delivered: {delivery.delivered_at}</p>}{delivery.read_at && <p className="mt-1 text-xs text-slate-500">Read: {delivery.read_at}</p>}{delivery.failure_reason && <p className="mt-2 text-xs text-red-600">{delivery.failure_reason}</p>}{delivery.provider_reference && <p className="mt-2 break-all text-xs text-slate-500">Provider: {delivery.provider_reference}</p>}{delivery.status === 'failed' && canRetryWhatsApp && !delivery.metadata?.document && <button type="button" onClick={() => retry.patch(`/notifications/logs/${delivery.id}/retry`, { onSuccess: () => router.reload({ only: ['whatsappDelivery', 'whatsappDeliveries'], preserveScroll: true }) })} disabled={retry.processing} className="mt-2 rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-medium text-white disabled:opacity-50">{retry.processing ? 'Queueing…' : 'Retry this attempt'}</button>}</article>)}</div>}
    </section>

    <section className="rounded-xl border bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
      <h2 className="mb-3 font-semibold">Quotation items</h2>
      <div className="overflow-x-auto"><table className="w-full text-sm"><thead><tr className="border-b text-left text-xs text-slate-500"><th className="p-2">Description</th><th className="p-2">Qty</th><th className="p-2 text-right">Unit price</th><th className="p-2 text-right">Discount</th><th className="p-2 text-right">Tax</th><th className="p-2 text-right">Line total</th></tr></thead><tbody>{(q.items || []).map((item: any) => <tr key={item.id} className="border-b"><td className="p-2">{item.description}</td><td className="p-2">{item.quantity}</td><td className="p-2 text-right">₹{item.unit_price}</td><td className="p-2 text-right">₹{item.discount_amount}</td><td className="p-2 text-right">₹{item.tax_amount}</td><td className="p-2 text-right">₹{item.line_total}</td></tr>)}</tbody></table></div>
      <div className="ml-auto mt-4 max-w-xs space-y-1 text-right text-sm"><p>Subtotal: ₹{q.subtotal}</p><p>Discount: ₹{q.discount_total}</p><p>Tax: ₹{q.tax_total}</p><p className="border-t pt-2 text-lg font-semibold">Total: ₹{q.grand_total}</p></div>
    </section>
    <section className="flex flex-wrap gap-2 rounded-xl border bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
      {q.status === 'draft' && <button onClick={() => act(`/sales/quotations/${q.id}/submit`)} disabled={submit.processing} className="rounded bg-amber-600 px-4 py-2 text-white">Submit for approval</button>}
      {q.status === 'pending_approval' && <button onClick={() => act(`/sales/quotations/${q.id}/approve`)} disabled={submit.processing} className="rounded bg-emerald-700 px-4 py-2 text-white">Approve quotation</button>}
      <span className="self-center text-xs text-slate-500">Actions are authorized by Laravel permissions.</span>
    </section>
    {q.notes && <section className="rounded-xl border bg-white p-4 dark:border-slate-800 dark:bg-slate-900"><h2 className="font-semibold">Notes</h2><p className="mt-2 whitespace-pre-wrap text-sm">{q.notes}</p></section>}
  </main></AppLayout>;
}
