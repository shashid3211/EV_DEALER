import { Link, useForm } from '@inertiajs/react';
import { AppLayout } from '@/layouts/app-layout';

type Props = { booking: any; paymentMethods?: any[] };
const money = (value: unknown) => \`₹\${Number(value ?? 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}\`;
const card = 'rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900';
const button = 'inline-flex items-center justify-center rounded-xl border border-slate-200 px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800';
const primary = 'inline-flex items-center justify-center rounded-xl bg-emerald-700 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-emerald-800 disabled:cursor-not-allowed disabled:opacity-50';
const field = 'mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 dark:border-slate-700 dark:bg-slate-950';
const label = 'block text-sm font-medium text-slate-700 dark:text-slate-300';
const displayName = (customer: any) => customer?.business_name || [customer?.first_name, customer?.last_name].filter(Boolean).join(' ') || 'Customer';
const vehicleName = (vehicle: any) => [vehicle?.variant?.vehicle_model?.brand?.name, vehicle?.variant?.vehicle_model?.name, vehicle?.variant?.name].filter(Boolean).join(' ') || 'Vehicle details unavailable';

function Metric({ label: title, value, detail, emphasis = false }: { label: string; value: unknown; detail?: string; emphasis?: boolean }) {
  return <div className={\`rounded-xl border p-4 dark:border-slate-800 \${emphasis ? 'border-emerald-200 bg-emerald-50/70 dark:bg-emerald-950/20' : 'border-slate-200 bg-white dark:bg-slate-900'}\`}>
    <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">{title}</p>
    <p className="mt-2 text-xl font-bold tracking-tight text-slate-900 dark:text-white">{money(value)}</p>
    {detail && <p className="mt-1 text-xs text-slate-500">{detail}</p>}
  </div>;
}
function SectionTitle({ title, description, trailing }: { title: string; description?: string; trailing?: React.ReactNode }) {
  return <div className="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800"><div><h2 className="font-semibold text-slate-900 dark:text-white">{title}</h2>{description && <p className="mt-1 text-sm text-slate-500">{description}</p>}</div>{trailing}</div>;
}

export default function Page({ booking: b, paymentMethods = [] }: Props) {
  const cancelForm = useForm({ reason: '', refund_amount: '0', payment_method_id: '', transaction_reference: '' });
  const action = useForm({});
  const selectedRefundMethod = paymentMethods.find((method: any) => String(method.id) === cancelForm.data.payment_method_id);
  const vehicle = b.vehicle || {};
  const customer = b.customer || {};
  const hasSalesOrder = Boolean(b.sales_order);
  const canManageBooking = ['confirmed', 'allocated'].includes(b.status);

  const cancel = (event: React.FormEvent) => {
    event.preventDefault();
    if (confirm('Cancel this booking and release its vehicle reservation?')) {
      cancelForm.patch(\`/sales/bookings/\${b.id}/cancel\`);
    }
  };
  const queueProforma = () => {
    if (confirm('Queue this proforma invoice PDF for WhatsApp delivery?')) {
      action.post(\`/sales/orders/\${b.sales_order.id}/proforma/whatsapp\`);
    }
  };

  return <AppLayout>
    <main className="mx-auto max-w-7xl space-y-6 p-4 md:p-6">
      <Link href="/sales/bookings" className="inline-flex items-center gap-2 text-sm font-medium text-emerald-700 hover:text-emerald-800 dark:text-emerald-400">← <span>All bookings</span></Link>

      <header className="flex flex-col justify-between gap-4 rounded-2xl bg-gradient-to-br from-slate-900 to-slate-800 p-5 text-white shadow-sm sm:flex-row sm:items-center md:p-7">
        <div className="min-w-0">
          <p className="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-300">Vehicle booking</p>
          <h1 className="mt-2 break-words text-2xl font-bold tracking-tight md:text-3xl">{b.booking_number}</h1>
          <p className="mt-2 text-sm text-slate-300">{displayName(customer)} <span className="px-1 text-slate-500">·</span> {vehicleName(vehicle)}</p>
        </div>
        <span className="inline-flex w-fit items-center rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-xs font-semibold capitalize text-white">{String(b.status || 'unknown').replaceAll('_', ' ')}</span>
      </header>

      <section className="grid gap-3 sm:grid-cols-3">
        <Metric label="On-road total" value={b.on_road_total} detail="Booking amount" />
        <Metric label="Advance received" value={b.advance_received} detail="Recorded payments" />
        <Metric label="Balance due" value={b.balance_due} detail="As recorded on booking" emphasis />
      </section>

      <section className={card}>
        <SectionTitle title="Booking and vehicle details" description="Customer, vehicle identification and original booking amounts." />
        <div className="grid gap-x-8 gap-y-5 p-5 sm:grid-cols-2 lg:grid-cols-3">
          {[
            ['Customer', displayName(customer)],
            ['Phone', customer.phone || '—'],
            ['Booking date', b.booking_date || '—'],
            ['Expected delivery', b.expected_delivery_date || 'Not scheduled'],
            ['Vehicle', vehicleName(vehicle)],
            ['Chassis number', vehicle.chassis_number || '—'],
            ['VIN', vehicle.vin || '—'],
            ['Vehicle price', money(b.vehicle_price)],
            ['Discount', money(b.discount_amount)],
            ['Tax amount', money(b.tax_amount)],
            ['Advance required', money(b.advance_required)],
          ].map(([key, value]) => <div key={key}><p className="text-xs font-medium text-slate-500">{key}</p><p className="mt-1 break-words text-sm font-semibold text-slate-800 dark:text-slate-200">{value}</p></div>)}
        </div>
      </section>

      {b.quotation && <section className={card}>
        <SectionTitle title={\`Linked quotation · \${b.quotation.quotation_number}\`} description="Reference only. Quotation lines are not automatically included in booking or sales-order totals." trailing={<span className="text-base font-bold">{money(b.quotation.grand_total)}</span>} />
        <div className="overflow-x-auto"><table className="w-full min-w-[560px] text-left text-sm"><thead className="bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:bg-slate-800/60"><tr><th className="px-5 py-3">Description</th><th className="px-4 py-3 text-right">Qty</th><th className="px-4 py-3 text-right">Unit price</th><th className="px-5 py-3 text-right">Line total</th></tr></thead><tbody className="divide-y divide-slate-100 dark:divide-slate-800">{(b.quotation.items || []).map((item: any) => <tr key={item.id}><td className="px-5 py-3 font-medium">{item.description}</td><td className="px-4 py-3 text-right">{item.quantity}</td><td className="px-4 py-3 text-right">{money(item.unit_price)}</td><td className="px-5 py-3 text-right font-semibold">{money(item.line_total)}</td></tr>)}</tbody></table></div>
      </section>}

      {hasSalesOrder && <section className={card}>
        <SectionTitle title="Proforma invoice" description="Generated from the linked sales order. This document is not a tax invoice." trailing={<span className="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">{b.sales_order.status?.replaceAll('_', ' ')}</span>} />
        <div className="flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center">
          <div><p className="text-lg font-bold text-slate-900 dark:text-white">{b.sales_order.sales_order_number}</p><p className="mt-1 text-sm text-slate-500">Order date: {b.sales_order.order_date || '—'}</p><p className="mt-2 text-2xl font-bold">{money(b.sales_order.grand_total)}</p><p className="text-xs text-slate-500">Sales order total</p></div>
          <div className="flex flex-wrap gap-2"><a href={\`/sales/orders/\${b.sales_order.id}/proforma/pdf\`} className={button}>Download PDF</a><button type="button" onClick={queueProforma} disabled={action.processing} className={primary}>{action.processing ? 'Queueing…' : 'Send PDF via WhatsApp'}</button></div>
        </div>
      </section>}

      <section className={card}>
        <SectionTitle title="Booking actions" description="Available actions depend on the current booking status." />
        <div className="flex flex-wrap gap-2 p-5">
          {b.status === 'confirmed' && <button type="button" disabled={action.processing} onClick={() => action.patch(\`/sales/bookings/\${b.id}/allocate\`)} className={primary}>Allocate vehicle</button>}
          {canManageBooking && !hasSalesOrder && <button type="button" disabled={action.processing} onClick={() => { if (confirm('Convert this booking into a sales order?')) action.post(\`/sales/bookings/\${b.id}/sales-order\`); }} className={button}>Convert to sales order</button>}
          {hasSalesOrder && <span className="self-center text-sm text-slate-500">Sales order already created: {b.sales_order.sales_order_number}</span>}
        </div>
      </section>

      <section className={card}>
        <SectionTitle title="Advance receipts" description="Recorded advance payments and their customer-shareable receipts." />
        {!b.payments?.length ? <p className="p-5 text-sm text-slate-500">No advance receipts recorded for this booking.</p> : <div className="divide-y divide-slate-100 px-5 dark:divide-slate-800">{b.payments.map((payment: any) => <article key={payment.id} className="flex flex-col justify-between gap-3 py-4 sm:flex-row sm:items-center">
          <div><div className="flex flex-wrap items-center gap-2"><p className="font-semibold">{payment.receipt_number}</p><span className={\`rounded-full px-2.5 py-1 text-xs font-semibold capitalize \${payment.status === 'recorded' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'}\`}>{payment.status?.replaceAll('_', ' ')}</span></div><p className="mt-1 text-xs text-slate-500">{payment.payment_method?.name || 'Payment method'} · {payment.payment_date || '—'}</p>{payment.transaction_reference && <p className="mt-1 text-xs text-slate-500">Reference: {payment.transaction_reference}</p>}</div>
          <div className="flex flex-wrap items-center gap-3"><strong className="text-base">{money(payment.amount)}</strong>{payment.status === 'recorded' && <><a href={\`/sales/bookings/\${b.id}/payments/\${payment.id}/receipt/pdf\`} className={button}>Download receipt</a><button type="button" disabled={action.processing} onClick={() => { if (confirm('Generate and queue this advance receipt PDF for WhatsApp delivery?')) action.post(\`/sales/bookings/\${b.id}/payments/\${payment.id}/receipt/whatsapp\`); }} className={primary}>WhatsApp</button></>}</div>
        </article>)}</div>}
      </section>

      {canManageBooking && <section className={card}>
        <SectionTitle title="Cancel booking / request advance refund" description="Cancellation releases the vehicle reservation. Any refund request follows the existing approval process." />
        <form onSubmit={cancel} className="grid gap-4 p-5 sm:grid-cols-2">
          <label className={\`\${label} sm:col-span-2\`}>Cancellation reason<textarea required minLength={8} maxLength={1000} rows={3} className={field} value={cancelForm.data.reason} onChange={event => cancelForm.setData('reason', event.target.value)} />{cancelForm.errors.reason && <span className="mt-1 block text-xs text-red-600">{cancelForm.errors.reason}</span>}</label>
          <label className={label}>Refund amount (₹)<input type="number" min="0" step="0.01" max={b.advance_received} className={field} value={cancelForm.data.refund_amount} onChange={event => cancelForm.setData('refund_amount', event.target.value)} />{cancelForm.errors.refund_amount && <span className="mt-1 block text-xs text-red-600">{cancelForm.errors.refund_amount}</span>}</label>
          <label className={label}>Refund payment method<select className={field} value={cancelForm.data.payment_method_id} onChange={event => cancelForm.setData('payment_method_id', event.target.value)}><option value="">Select method</option>{paymentMethods.map((method: any) => <option key={method.id} value={method.id}>{method.name}</option>)}</select>{cancelForm.errors.payment_method_id && <span className="mt-1 block text-xs text-red-600">{cancelForm.errors.payment_method_id}</span>}</label>
          <label className={\`\${label} sm:col-span-2\`}>Transaction reference{selectedRefundMethod?.requires_reference && <span className="text-red-600"> *</span>}<input className={field} maxLength={120} required={Number(cancelForm.data.refund_amount) > 0 && !!selectedRefundMethod?.requires_reference} value={cancelForm.data.transaction_reference} onChange={event => cancelForm.setData('transaction_reference', event.target.value)} />{selectedRefundMethod?.requires_reference && <span className="mt-1 block text-xs text-slate-500">The selected refund method requires a transaction reference.</span>}{cancelForm.errors.transaction_reference && <span className="mt-1 block text-xs text-red-600">{cancelForm.errors.transaction_reference}</span>}</label>
          <div className="sm:col-span-2"><button type="submit" disabled={cancelForm.processing} className="inline-flex items-center justify-center rounded-xl bg-red-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-800 disabled:opacity-50">{cancelForm.processing ? 'Submitting…' : 'Cancel booking'}</button></div>
        </form>
      </section>}
      {(Object.keys(action.errors).length > 0 || Object.keys(cancelForm.errors).length > 0) && <p role="alert" className="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/30 dark:text-red-300">{[...Object.values(action.errors), ...Object.values(cancelForm.errors)].join(' · ')}</p>}
    </main>
  </AppLayout>;
}
