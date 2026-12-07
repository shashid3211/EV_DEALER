import '../css/app.css';
import type { ComponentType } from 'react';
import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
const pages = import.meta.glob('./pages/**/*.tsx', { eager: true });
createInertiaApp({
  resolve: name => {
    const page = pages[`./pages/${name}.tsx`] as { default: ComponentType } | undefined;
    if (!page) throw new Error(`Inertia page not found: ${name}`);
    return page;
  },
  setup({ el, App, props }) { createRoot(el).render(<App {...props} />); },
  progress: { color: '#047857' },
});
