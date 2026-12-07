import { AppLayout } from '@/layouts/app-layout';
import { ResourcePage } from '@/components/app/resource-page';
export default function Page() { return <AppLayout><ResourcePage title="Sales invoices" description="Issued vehicle invoices and payment status" dataKey="invoices" /></AppLayout>; }
