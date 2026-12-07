import { AppLayout } from '@/layouts/app-layout';
import { ResourcePage } from '@/components/app/resource-page';
export default function Page() { return <AppLayout><ResourcePage title="Customers" description="Customer directory" dataKey="customers" /></AppLayout>; }
