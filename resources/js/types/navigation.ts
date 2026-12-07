export type NavigationItem = {
  label: string;
  href: string;
  icon: string;
  permission?: string;
  children?: NavigationItem[];
};

export type AuthUser = {
  id: number;
  name: string;
  email: string;
  permissions: string[];
  roles: string[];
};

export type SharedPageProps = {
  auth: { user: AuthUser | null };
  app: { name: string; showroomName: string; timezone: string };
  flash: { success?: string; error?: string; warning?: string };
};
