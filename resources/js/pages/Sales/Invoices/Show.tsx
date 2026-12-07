import { AppLayout } from '@/layouts/app-layout';
import { ResourcePage } from '@/components/app/resource-page';
export default function Page() { return <AppLayout><ResourcePage title="Sales invoice details" description="Tax breakdown, receipts and outstanding balance" dataKey="salesInvoice" /></AppLayout>; }
