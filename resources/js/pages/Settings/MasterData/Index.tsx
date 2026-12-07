import { AppLayout } from '@/layouts/app-layout';
import { ResourcePage } from '@/components/app/resource-page';
export default function Page() { return <AppLayout><ResourcePage title="Master data settings" description="Maintain configurable dealership reference data" dataKey="masters" /></AppLayout>; }
