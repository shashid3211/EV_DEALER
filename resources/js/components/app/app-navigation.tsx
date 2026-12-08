import { Link, usePage } from '@inertiajs/react';
import { Activity, GitBranch, BarChart3, BatteryCharging, Bike, Boxes, ClipboardList, ContactRound, FileText, Gauge, Headphones, LayoutDashboard, Bell, MessageSquare, Package, Settings, ShieldCheck, ShoppingCart, Truck, Users, Wrench } from 'lucide-react';
const requiredPermission: Record<string, string> = {
 '/dashboard':'dashboard.view','/customers':'customers.view','/crm/leads':'leads.view','/crm/test-rides':'test-rides.view',
 '/sales/quotations':'sales.view','/sales/bookings':'sales.view','/sales/invoices':'sales-invoices.view',
 '/catalogue':'catalogue.view','/inventory/vehicles':'inventory.view','/vehicles':'vehicles.view',
 '/procurement/suppliers':'procurement.view','/procurement/purchase-orders':'procurement.view',
 '/parts/stock':'parts.stock.view','/parts/locations':'parts.locations.view','/parts/operations':'parts.stock.view',
 '/service/appointments':'service.appointments.view','/service/job-cards':'service.job-cards.view',
 '/service/reminders':'service.reminders.view','/delivery/pdi':'delivery.pdi.view','/delivery':'delivery.view',
 '/components':'components.view','/warranty/policies':'warranty.policies.view','/warranty/claims':'warranty.claims.view',
 '/support/tickets':'support.tickets.view','/reports':'reports.operational.view',
 '/customer-feedback':'customers.feedback.view','/notifications/compose':'notifications.send',
 '/notifications/templates':'notifications.templates.view','/notifications/preferences':'notifications.preferences.view',
 '/notifications/logs':'notifications.logs.view','/settings/master-data':'settings.manage','/settings/pdi-templates':'settings.manage','/audit-logs':'audit.view',
 '/administration/users':'users.manage','/administration/branches':'branches.manage'
};
// Keep route metadata strongly typed so tuple destructuring remains safe under strict TypeScript.
type NavigationItem = [label: string, href: string, Icon: typeof LayoutDashboard];
type NavigationGroup = { title: string; items: NavigationItem[] };
const groups: NavigationGroup[] = [
 {title:'Overview',items:[['Dashboard','/dashboard',LayoutDashboard]]},
 {title:'Sales & customers',items:[['Customers','/customers',Users],['Enquiries & CRM','/crm/leads',ContactRound],['Test rides','/crm/test-rides',Bike],['Quotations','/sales/quotations',FileText],['Bookings','/sales/bookings',ShoppingCart],['Sales invoices','/sales/invoices',FileText]]},
 {title:'Vehicles & supply',items:[['Vehicle catalogue','/catalogue',Bike],['Vehicle stock','/inventory/vehicles',Boxes],['Vehicle register','/vehicles',Bike],['Suppliers','/procurement/suppliers',Truck],['Purchase orders','/procurement/purchase-orders',Truck],['Parts stock','/parts/stock',Package],['Stock locations','/parts/locations',Boxes],['Parts operations','/parts/operations',ClipboardList]]},
 {title:'After-sales',items:[['Appointments','/service/appointments',ClipboardList],['Job cards','/service/job-cards',Wrench],['Service reminders','/service/reminders',ClipboardList],['PDI','/delivery/pdi',ClipboardList],['Deliveries','/delivery',Truck],['Components','/components',BatteryCharging],['Warranty policies','/warranty/policies',ShieldCheck],['Warranty claims','/warranty/claims',ShieldCheck],['Support tickets','/support/tickets',Headphones]]},
 {title:'Insights & administration',items:[['Reports','/reports',BarChart3],['Customer feedback','/customer-feedback',Users],['Send notification','/notifications/compose',MessageSquare],['Notification templates','/notifications/templates',MessageSquare],['Customer notification consent','/notifications/preferences',Bell],['Notification delivery logs','/notifications/logs',Bell],['Master data','/settings/master-data',Settings],['PDI checklist templates','/settings/pdi-templates',ClipboardList],['Branch administration','/administration/branches',GitBranch],['User administration','/administration/users',Users],['Audit activity','/audit-logs',Activity]]}
];
export function AppNavigation({onNavigate}:{onNavigate?:()=>void}) { const {url,props}=usePage<any>(); const canManageUsers = Boolean(props.auth?.can_manage_users); const permissions = new Set<string>(props.auth?.permissions ?? []); return <nav className="space-y-6 px-3 py-4" aria-label="Main navigation">{groups.map(g=><section key={g.title}><h2 className="mb-2 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">{g.title}</h2><div className="space-y-1">{g.items.filter(([label,href]) => (label !== 'User administration' || canManageUsers) && (!requiredPermission[href] || permissions.has(requiredPermission[href]))).map(([label,href,Icon])=><Link key={href} href={href} onClick={onNavigate} className={`flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition-colors hover:bg-slate-100 dark:hover:bg-slate-800 ${url===href||url.startsWith(href+'/')?'bg-emerald-50 font-medium text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200':'text-slate-600 dark:text-slate-300'}`}><Icon size={17}/>{label}</Link>)}</div></section>)}</nav>; }
