import { AppLayout } from '@/layouts/app-layout';
import { ResourcePage } from '@/components/app/resource-page';
export default function Page() { return <AppLayout><ResourcePage title="Spare parts movements" description="Immutable stock ledger movement history" dataKey="movements" /></AppLayout>; }
