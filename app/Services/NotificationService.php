<?php

namespace App\Services;

use App\Mail\TemplatedMail;
use App\Models\MessageTemplate;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Models\Quote;
use App\Models\User;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Support\Facades\Mail;

/**
 * Customer + admin notifications.
 *  - Email: queued, template from admin ("Message templates").
 *  - WhatsApp (phase 1): we log a ready-to-send wa.me link that the admin opens with one click
 *    (and the customer-facing pages carry their own WhatsApp buttons). Phase 2 swaps `whatsapp()`
 *    for the WhatsApp Business API without touching callers.
 */
class NotificationService
{
    /** Send a template to the customer of an order or quote. Returns the WhatsApp link (if any). */
    public function toCustomer(string $key, Order|Quote $subject, array $extra = [], bool $ignoreAuto = false): ?string
    {
        $tpl = MessageTemplate::where('key', $key)->where('is_active', true)->first();
        if (! $tpl || (! $tpl->auto_send && ! $ignoreAuto)) {
            return null;
        }
        $vars = $this->vars($subject, $extra);
        $orderId = $subject instanceof Order ? $subject->id : $subject->order_id;
        $quoteId = $subject instanceof Quote ? $subject->id : $subject->quote_id;

        $cta = $extra['cta_url'] ?? ($vars['link'] ?? null);

        if ($subject->email && $tpl->email_body) {
            $body = MessageTemplate::render($tpl->email_body, $vars);
            $subjectLine = MessageTemplate::render($tpl->subject ?: $tpl->name, $vars);
            $log = NotificationLog::create(['order_id' => $orderId, 'quote_id' => $quoteId, 'channel' => 'email', 'template_key' => $key, 'recipient' => $subject->email, 'subject' => $subjectLine, 'body' => $body, 'status' => 'queued']);
            try {
                Mail::to($subject->email)->queue(new TemplatedMail($subjectLine, $body, $cta, $extra['cta_label'] ?? 'View details'));
            } catch (\Throwable $e) {
                report($e);
                $log->update(['status' => 'failed']);
            }
        }

        $link = null;
        if ($subject->phone && $tpl->whatsapp_body) {
            $text = MessageTemplate::render($tpl->whatsapp_body, $vars);
            $link = 'https://wa.me/92'.ltrim(preg_replace('/\D+/', '', \App\Models\Customer::normalizePhone($subject->phone)), '0').'?text='.rawurlencode($text);
            NotificationLog::create(['order_id' => $orderId, 'quote_id' => $quoteId, 'channel' => 'whatsapp', 'template_key' => $key, 'recipient' => $subject->phone, 'subject' => null, 'body' => $text, 'status' => 'link']);
        }

        return $link;
    }

    /** Tell the team (email + bell notification in the admin panel). */
    public function toAdmin(string $title, string $body, ?string $url = null): void
    {
        $to = Settings::get('admin_email');
        if ($to) {
            try {
                Mail::to($to)->queue(new TemplatedMail('[KHULO] '.$title, $body, $url, 'Open in admin'));
            } catch (\Throwable $e) {
                report($e);
            }
        }
        try {
            $users = User::where('is_active', true)->whereIn('role', ['owner', 'ops'])->get();
            foreach ($users as $u) {
                FilamentNotification::make()->title($title)->body($body)->sendToDatabase($u);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function vars(Order|Quote $s, array $extra = []): array
    {
        $vars = [
            'name' => $s->name ?: 'there',
            'brand' => Settings::get('site_name', 'KHULO'),
            'phone' => Settings::get('phone'),
            'whatsapp_link' => Settings::whatsappLink(),
        ];
        if ($s instanceof Order) {
            $vars += [
                'order_number' => $s->number,
                'total' => rs($s->total),
                'paid' => rs($s->paid_total),
                'balance' => rs($s->balanceDue()),
                'advance' => rs($s->advance_required),
                'track_url' => $s->trackUrl(),
                'proof_url' => $s->proofUrl(),
                'payment_url' => $s->paymentUrl(),
                'invoice_url' => $s->invoiceUrl(),
                'reorder_url' => route('reorder', $s->token),
                'courier' => $s->courier ?? '',
                'tracking_no' => $s->tracking_no ?? '',
                'tracking_url' => $s->tracking_url ?: $s->trackUrl(),
                'link' => $s->trackUrl(),
            ];
        } else {
            $vars += [
                'quote_ref' => $s->reference,
                'quote_url' => $s->url(),
                'total' => $s->displayTotal() ? rs($s->displayTotal()) : '',
                'valid_until' => $s->valid_until?->format('j M Y') ?? '',
                'link' => $s->url(),
            ];
        }

        return $extra + $vars;
    }
}
