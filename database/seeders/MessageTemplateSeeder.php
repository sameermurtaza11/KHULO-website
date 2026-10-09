<?php

namespace Database\Seeders;

use App\Models\MessageTemplate;
use Illuminate\Database\Seeder;

class MessageTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $sig = "\n\n— {brand}\n{phone}";
        $t = [
            ['order_confirmation', 'Order confirmation', 'Order {order_number} received — shukriya, {name}!',
                "Salam {name},\n\nThank you for your order {order_number} (total {total}).\n\nNext steps:\n1. If your payment is pending, pay the advance of {advance} and upload the screenshot here: {payment_url}\n2. We will check your artwork and send a proof within 24 hours.\n3. You can track your order any time: {track_url}".$sig,
                "Salam {name}! Aap ka order {order_number} receive ho gaya hai (total {total}). Track karein: {track_url}"],
            ['payment_pending', 'Payment reminder', 'Advance payment pending for {order_number}',
                "Salam {name},\n\nWe are waiting for the advance payment of {advance} for order {order_number}. Please pay and upload your screenshot / transaction ID: {payment_url}\n\nProduction starts once the advance is verified.".$sig,
                "Salam {name}, order {order_number} ka advance {advance} abhi pending hai. Payment karke screenshot yahan upload karein: {payment_url}"],
            ['proof_ready', 'Artwork proof ready', 'Your proof for {order_number} is ready — please approve',
                "Salam {name},\n\nYour artwork proof for order {order_number} is ready. Please check the sizes, spelling and colours, then approve or ask for a change. No login needed:\n{proof_url}\n\nProduction starts only after you approve.".$sig,
                "Salam {name}! Order {order_number} ka proof tayyar hai. Dekh kar approve ya change request karein: {proof_url}"],
            ['in_production', 'In production', 'Order {order_number} is in production',
                "Salam {name},\n\nGood news — order {order_number} is now in production. We will update you when it is dispatched.\nTrack: {track_url}".$sig,
                "Salam {name}, order {order_number} production mein chala gaya hai. Track: {track_url}"],
            ['dispatched', 'Dispatched', 'Order {order_number} has been dispatched',
                "Salam {name},\n\nYour order {order_number} is on its way.\nCourier: {courier}\nTracking: {tracking_no}\nTrack here: {tracking_url}\n\nBalance due on delivery: {balance}".$sig,
                "Salam {name}! Order {order_number} dispatch ho gaya hai. Tracking: {tracking_url} (Balance: {balance})"],
            ['delivered', 'Delivered', 'Order {order_number} delivered — how did we do?',
                "Salam {name},\n\nYour order {order_number} has been delivered. We hope your customers love the unboxing!\n\nHappy with it? Leave a quick review: {track_url}\nNeed more? Reorder in one click: {reorder_url}".$sig,
                "Salam {name}! Order {order_number} deliver ho gaya. Dobara order karna ho to yahan se one-click reorder karein: {reorder_url}"],
            ['order_cancelled', 'Order cancelled', 'Order {order_number} has been cancelled',
                "Salam {name},\n\nYour order {order_number} has been cancelled. If you paid an advance, we will contact you about the refund. Questions? Reply to this email or WhatsApp us.".$sig,
                "Salam {name}, order {order_number} cancel kar diya gaya hai. Koi sawal ho to humein WhatsApp karein."],
            ['reorder_reminder', 'Reorder reminder', 'Running low on packaging? Reorder in one click',
                "Salam {name},\n\nIt has been a few weeks since your last order {order_number}. Running low? Reorder the same packaging in one click (your artwork is saved):\n{reorder_url}".$sig,
                "Salam {name}! Packaging khatam hone wali hai? Pichla order {order_number} ek click mein dobara karein: {reorder_url}"],
            ['quote_ready', 'Quote ready', 'Your KHULO quote {quote_ref}',
                "Salam {name},\n\nYour quote {quote_ref} is ready: {total}. It is valid until {valid_until}.\nView, download the PDF or accept it here: {quote_url}".$sig,
                "Salam {name}! Aap ka quote {quote_ref} tayyar hai: {total} (valid till {valid_until}). Dekhein: {quote_url}"],
            ['rfq_received', 'Quote request received', 'We got your quote request {quote_ref}',
                "Salam {name},\n\nThanks — we received your quote request {quote_ref}. We will reply with a price within a few working hours.\nYou can follow it here: {quote_url}".$sig,
                "Salam {name}! Aap ki quote request {quote_ref} mil gayi. Hum jald price bhejte hain."],
            ['sample_credit', 'Sample kit credit', 'Your sample-kit credit code',
                "Salam {name},\n\nThanks for trying our sample kit! Use code {coupon_code} for {coupon_value} off your next order of {coupon_min} or more. Valid for 90 days.".$sig,
                "Salam {name}! Sample kit ka credit code: {coupon_code} ({coupon_value} off, min order {coupon_min}). 90 din valid."],
        ];
        foreach ($t as [$key, $name, $subject, $email, $wa]) {
            MessageTemplate::updateOrCreate(['key' => $key], [
                'name' => $name, 'subject' => $subject, 'email_body' => $email, 'whatsapp_body' => $wa,
                'auto_send' => ! in_array($key, ['payment_pending', 'reorder_reminder'], true) || $key === 'reorder_reminder',
            ]);
        }
    }
}
