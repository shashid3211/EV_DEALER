import { AppLayout } from '@/layouts/app-layout';
import { ResourcePage } from '@/components/app/resource-page';
export default function Page() { return <AppLayout><ResourcePage title="Vehicle register" description="Serialized vehicle records and chassis/motor identity" dataKey="vehicles" /></AppLayout>; }
