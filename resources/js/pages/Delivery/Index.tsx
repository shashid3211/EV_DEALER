import { AppLayout } from '@/layouts/app-layout';
import { ResourcePage } from '@/components/app/resource-page';
export default function Page() { return <AppLayout><ResourcePage title="Vehicle deliveries" description="Delivery scheduling and handover records" dataKey="deliveries" /></AppLayout>; }
