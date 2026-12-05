<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Events\LampFaultDetected;
use App\Listeners\SendFaultNotification;
use App\Models\FaultTicket;
use App\Models\Lamp;
use App\Services\FaultNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FaultNotificationServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    public function test_lamp_fault_detected_event_is_handled_by_send_fault_notification_listener(): void
    {
        Event::fake();

        Event::assertListening(LampFaultDetected::class, SendFaultNotification::class);
    }

    public function test_whatsapp_channel_posts_message_to_technician_group(): void
    {
        config([
            'services.fault_notification.channel' => 'whatsapp',
            'services.fault_notification.whatsapp.api_url' => 'https://api.fonnte.com/send',
            'services.fault_notification.whatsapp.token' => 'wa-secret-token',
            'services.fault_notification.whatsapp.target' => '120363000000000000@g.us',
        ]);
        Http::fake(['api.fonnte.com/*' => Http::response(['status' => true])]);

        $faultTicket = $this->faultTicketForLamp('PJU-101');

        $notificationLog = app(FaultNotificationService::class)->send($faultTicket);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.fonnte.com/send'
            && $request->hasHeader('Authorization', 'wa-secret-token')
            && $request['target'] === '120363000000000000@g.us'
            && str_contains($request['message'], 'PJU-101'));

        $this->assertSame(NotificationChannel::WhatsApp, $notificationLog->channel);
        $this->assertSame(NotificationStatus::Sent, $notificationLog->status);
        $this->assertSame('120363000000000000@g.us', $notificationLog->recipient);
    }

    public function test_whatsapp_gateway_reporting_false_status_is_logged_as_failed(): void
    {
        config([
            'services.fault_notification.channel' => 'whatsapp',
            'services.fault_notification.whatsapp.api_url' => 'https://api.fonnte.com/send',
            'services.fault_notification.whatsapp.token' => 'wa-secret-token',
            'services.fault_notification.whatsapp.target' => '120363000000000000@g.us',
        ]);
        Http::fake(['api.fonnte.com/*' => Http::response(['status' => false, 'reason' => 'invalid token'])]);

        $notificationLog = app(FaultNotificationService::class)->send($this->faultTicketForLamp('PJU-102'));

        $this->assertSame(NotificationStatus::Failed, $notificationLog->status);
        $this->assertStringContainsString('invalid token', (string) $notificationLog->response_body);
    }

    public function test_webhook_channel_sends_signed_json_payload_and_stores_host_only(): void
    {
        config([
            'services.fault_notification.channel' => 'webhook',
            'services.fault_notification.webhook.url' => 'https://hooks.example.com/pju/secret-path-token',
            'services.fault_notification.webhook.secret' => 'signing-secret',
        ]);
        Http::fake(['hooks.example.com/*' => Http::response(null, 204)]);

        $notificationLog = app(FaultNotificationService::class)->send($this->faultTicketForLamp('PJU-103'));

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://hooks.example.com/pju/secret-path-token'
            && $request['event'] === 'lamp.fault_detected'
            && $request['lamp_code'] === 'PJU-103'
            && $request->hasHeader('X-Smart-PJU-Signature', 'sha256='.hash_hmac('sha256', $request->body(), 'signing-secret')));

        $this->assertSame(NotificationStatus::Sent, $notificationLog->status);
        $this->assertSame('hooks.example.com', $notificationLog->recipient);
    }

    public function test_missing_channel_credentials_are_logged_as_failed_without_sending(): void
    {
        config([
            'services.fault_notification.channel' => 'telegram',
            'services.fault_notification.telegram.bot_token' => null,
            'services.fault_notification.telegram.chat_id' => null,
        ]);
        Http::fake();

        $notificationLog = app(FaultNotificationService::class)->send($this->faultTicketForLamp('PJU-104'));

        Http::assertNothingSent();
        $this->assertSame(NotificationStatus::Failed, $notificationLog->status);
        $this->assertStringContainsString('TELEGRAM_BOT_TOKEN', (string) $notificationLog->error_message);
    }

    public function test_unknown_channel_is_logged_as_failed(): void
    {
        config(['services.fault_notification.channel' => 'sms']);
        Http::fake();

        $notificationLog = app(FaultNotificationService::class)->send($this->faultTicketForLamp('PJU-105'));

        Http::assertNothingSent();
        $this->assertSame(NotificationStatus::Failed, $notificationLog->status);
        $this->assertStringContainsString('"sms" tidak dikenali', (string) $notificationLog->error_message);
    }

    public function test_log_channel_records_sent_notification_for_local_development(): void
    {
        config(['services.fault_notification.channel' => 'log']);
        Http::fake();

        $faultTicket = $this->faultTicketForLamp('PJU-106');

        $notificationLog = app(FaultNotificationService::class)->send($faultTicket);

        Http::assertNothingSent();
        $this->assertSame(NotificationChannel::Log, $notificationLog->channel);
        $this->assertSame(NotificationStatus::Sent, $notificationLog->status);
        $this->assertNotNull($notificationLog->sent_at);
        $this->assertStringContainsString($faultTicket->ticket_code, $notificationLog->message);
    }

    private function faultTicketForLamp(string $lampCode): FaultTicket
    {
        return FaultTicket::factory()->create([
            'lamp_id' => Lamp::factory()->create(['lamp_code' => $lampCode]),
        ]);
    }
}
