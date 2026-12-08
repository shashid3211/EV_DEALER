import { Link, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';
import { AppLayout } from '@/layouts/app-layout';
import { StatusBadge } from '@/components/app/status-badge';
import { ArrowLeft, ReceiptText } from 'lucide-react';

type Props = { invoice: any; paymentMethods: any[]; canCollectPayment: boolean; whatsappDelivery: any };
const field = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950';
const button = 'rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white disabled:opacity-50';
const money = (value: any) => `₹${Number(value ?? 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

export default function Page({ invoice: i, paymentMethods, canCollectPayment, whatsappDelivery }: Props) {
  const whatsapp = useForm({});
  const receipt = useForm({
    amount: String(i.balance_due ?? ''),
    payment_date: new Date().toISOString().slice(0, 10),
    payment_method_id: '',
    transaction_reference: '',
  });
  const selectedPaymentMethod = paymentMethods.find(
    (method: any) => String(method.id) === receipt.data.payment_method_id,
  );

  const submitReceipt = (event: FormEvent) => {
    event.preventDefault();
    receipt.post(`/sales/invoices/${i.id}/receipts`, {
      onSuccess: () => receipt.reset('transaction_reference'),
    });
  };

  return (
    <AppLayout>
      <main className="space-y-5 p-4 md:p-6">
        <Link href="/sales/invoices" className="inline-flex items-center text-sm text-emerald-700 hover:underline">
          <ArrowLeft size={15} className="mr-1" /> Sales invoices
        </Link>

        <header className="flex flex-wrap items-start justify-between gap-3">
          <div>
            <h1 className="text-2xl font-semibold">{i.invoice_number}</h1>
            <p className="mt-1 text-sm text-slate-500">Vehicle sales invoice · {i.invoice_date}</p>
          </div>
          <div className="flex items-center gap-2">
            <a href={`/sales/invoices/${i.id}/pdf`} className="rounded-lg border px-3 py-2 text-sm font-medium hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">Download PDF</a>
            <button type="button" onClick={() => whatsapp.post(`/sales/invoices/${i.id}/whatsapp`)} disabled={whatsapp.processing} className="rounded-lg bg-emerald-700 px-3 py-2 text-sm font-medium text-white disabled:opacity-50">{whatsapp.processing ? 'Queueing…' : 'Send PDF via WhatsApp'}</button>
            <StatusBadge status={i.status} />
          </div>
        </header>

        {whatsappDelivery && <section className="rounded-xl border bg-white p-4 text-sm dark:border-slate-800 dark:bg-slate-900"><div className="flex flex-wrap items-center justify-between gap-2"><strong>WhatsApp delivery</strong><StatusBadge status={whatsappDelivery.status} /></div>{whatsappDelivery.sent_at && <p className="mt-2 text-xs text-slate-500">Sent at {whatsappDelivery.sent_at}</p>}{whatsappDelivery.delivered_at && <p className="mt-1 text-xs text-slate-500">Delivered at {whatsappDelivery.delivered_at}</p>}{whatsappDelivery.read_at && <p className="mt-1 text-xs text-slate-500">Read at {whatsappDelivery.read_at}</p>}{whatsappDelivery.failure_reason && <p className="mt-2 text-sm text-red-600">{whatsappDelivery.failure_reason}</p>}{whatsappDelivery.provider_reference && <p className="mt-2 text-xs text-slate-500">Provider reference: {whatsappDelivery.provider_reference}</p>}</section>}

        <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
          <Info label="Customer" value={i.customer?.business_name || [i.customer?.first_name, i.customer?.last_name].filter(Boolean).join(' ')} />
          <Info label="Vehicle chassis" value={i.vehicle?.chassis_number} />
          <Info label="Invoice total" value={money(i.grand_total)} />
          <Info label="Balance due" value={money(i.balance_due)} />
        </div>

        <div className="grid gap-4 xl:grid-cols-[1.4fr_0.8fr]">
          <section className="overflow-hidden rounded-xl border bg-white dark:border-slate-800 dark:bg-slate-900">
            <div className="border-b p-4 dark:border-slate-800">
              <h2 className="font-semibold">Invoice items</h2>
              <p className="mt-1 text-xs text-slate-500">Issued invoice values are displayed as recorded.</p>
            </div>
            <div className="overflow-x-auto">
              <table className="w-full min-w-[650px] text-left text-sm">
                <thead className="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-800">
                  <tr>
                    <th className="px-4 py-3">Description</th>
                    <th className="px-4 py-3 text-right">Qty</th>
                    <th className="px-4 py-3 text-right">Unit price</th>
                    <th className="px-4 py-3 text-right">Discount</th>
                    <th className="px-4 py-3 text-right">Tax</th>
                    <th className="px-4 py-3 text-right">Line total</th>
                  </tr>
                </thead>
                <tbody className="divide-y dark:divide-slate-800">
                  {(i.lines ?? []).map((line: any) => (
                    <tr key={line.id}>
                      <td className="px-4 py-3 font-medium">{line.description}</td>
                      <td className="px-4 py-3 text-right">{line.quantity}</td>
                      <td className="px-4 py-3 text-right">{money(line.unit_price)}</td>
                      <td className="px-4 py-3 text-right">{money(line.discount_amount)}</td>
                      <td className="px-4 py-3 text-right">{money(Number(line.cgst_amount ?? 0) + Number(line.sgst_amount ?? 0) + Number(line.igst_amount ?? 0) + Number(line.cess_amount ?? 0))}</td>
                      <td className="px-4 py-3 text-right font-semibold">{money(line.line_total)}</td>
                    </tr>
                  ))}
                  {!i.lines?.length && <tr><td colSpan={6} className="px-4 py-8 text-center text-slate-500">No invoice lines found.</td></tr>}
                </tbody>
              </table>
            </div>

            <div className="ml-auto max-w-sm space-y-2 p-4 text-sm">
              <Amount label="Subtotal" value={i.subtotal} />
              <Amount label="Discount" value={i.discount_total} />
              <Amount label="Taxable total" value={i.taxable_total} />
              <Amount label="CGST" value={i.cgst_total} />
              <Amount label="SGST" value={i.sgst_total} />
              <Amount label="IGST" value={i.igst_total} />
              <Amount label="CESS" value={i.cess_total} />
              <div className="border-t pt-2 dark:border-slate-700"><Amount label="Grand total" value={i.grand_total} strong /></div>
              <Amount label="Amount received" value={i.amount_received} />
              <Amount label="Balance due" value={i.balance_due} strong />
            </div>
          </section>

          <section className="space-y-4">
            <div className="rounded-xl border bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
              <h2 className="mb-3 flex items-center gap-2 font-semibold"><ReceiptText size={17} /> Record payment</h2>
              {canCollectPayment && Number(i.balance_due) > 0 && ['issued', 'partially_paid'].includes(i.status) ? (
                <form onSubmit={submitReceipt} className="space-y-3">
                  <div>
                    <label className="mb-1 block text-sm">Amount (₹) *</label>
                    <input className={field} type="number" min="0.01" max={i.balance_due} step="0.01" value={receipt.data.amount} onChange={event => receipt.setData('amount', event.target.value)} required />
                  </div>
                  <div>
                    <label className="mb-1 block text-sm">Payment date *</label>
                    <input className={field} type="date" value={receipt.data.payment_date} onChange={event => receipt.setData('payment_date', event.target.value)} required />
                  </div>
                  <div>
                    <label className="mb-1 block text-sm">Payment method *</label>
                    <select className={field} value={receipt.data.payment_method_id} onChange={event => receipt.setData('payment_method_id', event.target.value)} required>
                      <option value="">Select method</option>
                      {paymentMethods.map((method: any) => <option key={method.id} value={method.id}>{method.name}</option>)}
                    </select>
                  </div>
                  <div>
                    <label className="mb-1 block text-sm">Transaction reference{selectedPaymentMethod?.requires_reference && <span className="text-red-600"> *</span>}</label>
                    <input className={field} value={receipt.data.transaction_reference} onChange={event => receipt.setData('transaction_reference', event.target.value)} maxLength={120} required={!!selectedPaymentMethod?.requires_reference} />
                    {selectedPaymentMethod?.requires_reference && <p className="mt-1 text-xs text-slate-500">This payment method requires a transaction reference.</p>}
                  </div>
                  <button className={button} disabled={receipt.processing}>Save receipt</button>
                  {Object.values(receipt.errors).map((error, index) => <p key={index} className="text-xs text-red-600">{error}</p>)}
                </form>
              ) : (
                <p className="text-sm text-slate-500">{!canCollectPayment ? 'You do not have permission to record payments.' : 'No payment is currently due.'}</p>
              )}
            </div>

            <div className="rounded-xl border bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
              <h2 className="mb-3 font-semibold">Payment receipts</h2>
              <div className="space-y-3">
                {(i.receipts ?? []).map((item: any) => (
                  <div key={item.id} className="flex items-start justify-between gap-3 border-b pb-3 text-sm dark:border-slate-800">
                    <div>
                      <p className="font-semibold">{item.receipt_number}</p>
                      <p className="text-xs text-slate-500">{item.payment_date} · {item.payment_method?.name ?? 'Payment'}</p>
                      {item.transaction_reference && <p className="text-xs text-slate-500">Ref: {item.transaction_reference}</p>}
                    </div>
                    <strong>{money(item.amount)}</strong>
                  </div>
                ))}
                {!i.receipts?.length && <p className="text-sm text-slate-500">No receipts recorded.</p>}
              </div>
            </div>
          </section>
        </div>
      </main>
    </AppLayout>
  );
}

function Info({ label, value }: { label: string; value: any }) {
  return <div className="rounded-xl border bg-white p-4 dark:border-slate-800 dark:bg-slate-900"><p className="text-xs text-slate-500">{label}</p><p className="mt-1 break-words text-sm font-semibold">{value || '—'}</p></div>;
}
function Amount({ label, value, strong = false }: { label: string; value: any; strong?: boolean }) {
  return <div className={`flex justify-between ${strong ? 'font-semibold' : ''}`}><span>{label}</span><span>{money(value)}</span></div>;
}
