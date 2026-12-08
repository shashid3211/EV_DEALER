<?php
namespace Database\Seeders;

use App\Models\NotificationTemplate;
use Illuminate\Database\Seeder;

class CustomerNotificationTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            ['code' => 'battery_health_report_document', 'name' => 'Battery health check-up report PDF',
                'channel' => 'whatsapp', 'body_template' => 'Hello {{customer_name}}, your battery health report {{document_number}} for vehicle {{vehicle_number}} is attached.'],
            ['code' => 'proforma_invoice_document', 'name' => 'Proforma invoice PDF',
                'channel' => 'whatsapp', 'body_template' => 'Hello {{customer_name}}, your proforma invoice {{document_number}} is attached. This is not a tax invoice.'],
            ['code' => 'booking_advance_receipt_document', 'name' => 'Booking advance receipt PDF',
                'channel' => 'whatsapp', 'body_template' => 'Hello {{customer_name}}, your advance payment receipt {{document_number}} for booking {{booking_number}} is attached. Thank you.'],
            ['code' => 'quotation_document', 'name' => 'Quotation PDF',
                'channel' => 'whatsapp', 'body_template' => 'Hello {{customer_name}}, your quotation {{document_number}} is attached. Please contact our dealership if you have questions.'],
            ['code' => 'service_invoice_document', 'name' => 'Service invoice PDF',
                'channel' => 'whatsapp', 'body_template' => 'Hello {{customer_name}}, your service invoice {{document_number}} is attached. Please contact our service team if you have questions.'],
            ['code' => 'repair_estimate_document', 'name' => 'Repair estimate PDF',
                'channel' => 'whatsapp', 'body_template' => 'Hello {{customer_name}}, your repair estimate {{document_number}} is attached. Please review the proposed work and contact our service team if you have questions.'],
            ['code' => 'sales_invoice_document', 'name' => 'Sales invoice PDF',
                'channel' => 'whatsapp', 'body_template' => 'Hello {{customer_name}}, your sales invoice {{document_number}} is attached. Please contact our dealership if you have questions.'],
            ['code' => 'service_appointment_reminder', 'name' => 'Service appointment reminder',
                'channel' => 'sms', 'body_template' => 'Reminder: your EV service appointment is on {{appointment_date}} at {{showroom_name}}.'],
            ['code' => 'service_job_status', 'name' => 'Service job status update',
                'channel' => 'whatsapp', 'body_template' => 'Update for your {{vehicle_name}}: {{status_message}}. Job card: {{job_card_number}}.'],
            ['code' => 'warranty_claim_update', 'name' => 'Warranty claim update',
                'channel' => 'email', 'subject_template' => 'Warranty claim update — {{claim_number}}',
                'body_template' => 'Your warranty claim {{claim_number}} status is {{claim_status}}. {{message}}'],
            ['code' => 'service_feedback_request', 'name' => 'Service feedback request',
                'channel' => 'sms', 'body_template' => 'Thank you for visiting {{showroom_name}}. Please share feedback about your recent service.'],
            ['code' => 'service_reminder_notice', 'name' => 'Service due reminder',
                'channel' => 'email', 'subject_template' => 'Your EV service reminder',
                'body_template' => 'Hello {{customer_name}}, service is due for your {{vehicle_name}}. Due date: {{due_date}}. Please contact {{showroom_name}} to schedule an appointment.'],
            ['code' => 'service_reminder_notice', 'name' => 'Service due reminder',
                'channel' => 'sms', 'body_template' => 'Hello {{customer_name}}, service is due for your {{vehicle_name}} on {{due_date}}. Contact {{showroom_name}} to book.'],
            ['code' => 'service_reminder_notice', 'name' => 'Service due reminder',
                'channel' => 'whatsapp', 'body_template' => 'Hello {{customer_name}}, this is a reminder that service is due for your {{vehicle_name}} on {{due_date}}. Reply to {{showroom_name}} to schedule.'],
            ['code' => 'support_ticket_created', 'name' => 'Support ticket created',
                'channel' => 'email', 'subject_template' => 'We received your support request {{ticket_number}}',
                'body_template' => 'Hello {{customer_name}}, we have received your request: {{subject}}. Ticket reference: {{ticket_number}}. Our team will follow up.'],
            ['code' => 'support_ticket_created', 'name' => 'Support ticket created',
                'channel' => 'sms', 'body_template' => '{{showroom_name}} received your support request {{ticket_number}}. Our team will follow up.'],
            ['code' => 'support_ticket_created', 'name' => 'Support ticket created',
                'channel' => 'whatsapp', 'body_template' => 'Hello {{customer_name}}, your support request {{ticket_number}} has been registered. We will keep you updated.'],
            ['code' => 'support_ticket_status', 'name' => 'Support ticket status update',
                'channel' => 'email', 'subject_template' => 'Update to support request {{ticket_number}}',
                'body_template' => 'Hello {{customer_name}}, your support request {{ticket_number}} is now {{status}}. {{message}}'],
            ['code' => 'support_ticket_status', 'name' => 'Support ticket status update',
                'channel' => 'sms', 'body_template' => 'Update: support request {{ticket_number}} is now {{status}}. Contact {{showroom_name}} for help.'],
            ['code' => 'support_ticket_status', 'name' => 'Support ticket status update',
                'channel' => 'whatsapp', 'body_template' => 'Hello {{customer_name}}, your support request {{ticket_number}} is now {{status}}. {{message}}'],
        ];
        foreach ($templates as $template) {
            NotificationTemplate::firstOrCreate(
                ['code' => $template['code'], 'channel' => $template['channel'], 'locale' => 'en'],
                [...$template, 'locale' => 'en', 'is_active' => true],
            );
        }
    }
}
