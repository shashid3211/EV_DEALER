<?php

namespace App\Http\Controllers;

use App\Models\NotificationTemplate;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationTemplateController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('notifications.templates.view'), 403);
        return Inertia::render('Notifications/Templates/Index', [
            'templates' => NotificationTemplate::query()
                ->when($request->filled('channel'), fn ($q) => $q->where('channel', $request->string('channel')))
                ->when($request->filled('search'), fn ($q) => $q->where(fn ($inner) => $inner
                    ->where('name', 'like', '%'.$request->input('search').'%')
                    ->orWhere('code', 'like', '%'.$request->input('search').'%')))
                ->orderBy('code')->paginate(30)->withQueryString(),
            'filters' => $request->only(['channel', 'search']),
        ]);
    }

    public function store(Request $request, AuditLogger $audit)
    {
        abort_unless($request->user()->can('notifications.templates.manage'), 403);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:80', 'regex:/^[a-z][a-z0-9_]*$/', Rule::unique('notification_templates')->where(fn ($query) => $query->where('channel', $request->input('channel'))->where('locale', $request->input('locale')))],
            'name' => ['required', 'string', 'max:150'],
            'channel' => ['required', 'in:email,sms,whatsapp'],
            'locale' => ['required', 'string', 'max:12'],
            'subject_template' => ['nullable', 'string', 'max:255'],
            'body_template' => ['required', 'string', 'max:20000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $template = NotificationTemplate::create([...$data, 'is_active' => (bool) ($data['is_active'] ?? true)]);
        $audit->record('notification_template.created', $template, [], $template->toArray());
        return back()->with('success', 'Notification template created.');
    }

    public function update(Request $request, NotificationTemplate $template, AuditLogger $audit)
    {
        abort_unless($request->user()->can('notifications.templates.manage'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'subject_template' => ['nullable', 'string', 'max:255'],
            'body_template' => ['required', 'string', 'max:20000'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
        $before = $template->only(array_keys($data));
        $template->update($data);
        $audit->record('notification_template.updated', $template, $before, $template->only(array_keys($data)));
        return back()->with('success', 'Notification template updated.');
    }

    public function toggle(Request $request, NotificationTemplate $template, AuditLogger $audit)
    {
        abort_unless($request->user()->can('notifications.templates.manage'), 403);
        $before = ['is_active' => $template->is_active];
        $template->update(['is_active' => ! $template->is_active]);
        $audit->record('notification_template.toggled', $template, $before, ['is_active' => $template->is_active]);
        return back()->with('success', 'Template status updated.');
    }
}
