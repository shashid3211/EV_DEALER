import { AppLayout } from '@/layouts/app-layout';
import { ResourcePage } from '@/components/app/resource-page';
export default function Page() { return <AppLayout><ResourcePage title="Vehicle catalogue" description="Manage EV brands, models and variants" dataKey="brands" /></AppLayout>; }
