<?php

namespace App\Jobs;

use App\Services\Settings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;

/** Meta Conversions API (server-side) event. PII is SHA-256 hashed as Meta requires. */
class SendMetaEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public string $event,
        public array $custom,
        public ?string $ip,
        public ?string $ua,
        public ?string $phone,
        public ?string $email,
        public ?string $url,
    ) {
    }

    public function handle(): void
    {
        $pixel = Settings::get('meta_pixel_id');
        $token = Settings::get('meta_capi_token');
        if (! $pixel || ! $token) {
            return;
        }
        $hash = fn (?string $v) => $v ? hash('sha256', strtolower(trim($v))) : null;
        $phone = $this->phone ? '92'.ltrim(preg_replace('/\D+/', '', $this->phone), '0') : null;

        Http::timeout(10)->post("https://graph.facebook.com/v19.0/{$pixel}/events", [
            'access_token' => $token,
            'data' => [[
                'event_name' => $this->event,
                'event_time' => time(),
                'action_source' => 'website',
                'event_source_url' => $this->url,
                'user_data' => array_filter(['em' => [$hash($this->email)], 'ph' => [$hash($phone)], 'client_ip_address' => $this->ip, 'client_user_agent' => $this->ua]),
                'custom_data' => $this->custom,
            ]],
        ])->throw();
    }
}
