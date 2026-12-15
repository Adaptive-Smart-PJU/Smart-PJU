<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\FaultType;
use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\TicketStatus;
use App\Models\FaultNotificationLog;
use App\Models\FaultTicket;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class FaultNotificationService
{
    private const RESPONSE_BODY_LIMIT = 2000;

    /**
     * Send the fault alert to the technician group and persist the delivery log (KAN-48 / KF-10).
     */
    public function send(FaultTicket $ticket): FaultNotificationLog
    {
        $ticket->loadMissing('lamp');

        $configuredChannel = (string) config('services.fault_notification.channel');
        $channel = NotificationChannel::tryFrom($configuredChannel);
        $message = $this->buildMessage($ticket);

        if ($channel === null) {
            return $this->storeLog($ticket, NotificationChannel::Log, $message, $this->failedResult(
                null,
                "Kanal notifikasi \"{$configuredChannel}\" tidak dikenali. Gunakan telegram, whatsapp, webhook, atau log.",
            ));
        }

        try {
            $result = match ($channel) {
                NotificationChannel::Telegram => $this->sendViaTelegram($message),
                NotificationChannel::WhatsApp => $this->sendViaWhatsApp($message),
                NotificationChannel::Webhook => $this->sendViaWebhook($ticket, $message),
                NotificationChannel::Log => $this->sendViaLog($ticket, $message),
            };
        } catch (ConnectionException $exception) {
            $result = $this->failedResult(
                $this->recipientFor($channel),
                'Gagal terhubung ke layanan '.$channel->label().': '.$exception->getMessage(),
            );
        }

        return $this->storeLog($ticket, $channel, $message, $result);
    }

    /**
     * Compose the alert text containing lamp code, location, time and fault type.
     */
    public function buildMessage(FaultTicket $ticket): string
    {
        $lamp = $ticket->lamp;
        $faultType = FaultType::tryFrom((string) $ticket->fault_type);
        $faultTypeLabel = $faultType !== null
            ? "{$faultType->label()} ({$faultType->value})"
            : (string) $ticket->fault_type;

        $occurredAt = ($ticket->detected_at ?? $ticket->created_at ?? now())
            ->copy()
            ->setTimezone((string) config('services.fault_notification.timezone', 'Asia/Jakarta'))
            ->format('d/m/Y H:i:s T');

        $lines = [
            '🚨 NOTIFIKASI GANGGUAN PJU',
            '',
            "Tiket      : {$ticket->ticket_code}",
            "Kode Lampu : {$lamp->lamp_code} ({$lamp->name})",
            "Lokasi     : {$lamp->location}",
            "Koordinat  : {$lamp->latitude}, {$lamp->longitude}",
            "Peta       : https://maps.google.com/?q={$lamp->latitude},{$lamp->longitude}",
            "Waktu      : {$occurredAt}",
            "Jenis      : {$faultTypeLabel}",
            "Prioritas  : {$ticket->severity}",
            "Indikasi   : {$ticket->title}",
        ];

        if (filled($ticket->description)) {
            $lines[] = "Keterangan : {$ticket->description}";
        }

        $lines[] = '';
        $lines[] = 'Mohon segera ditindaklanjuti oleh teknisi lapangan.';

        return implode("\n", $lines);
    }

    /**
     * @return array{recipient: ?string, status: NotificationStatus, response_code: ?int, response_body: ?string, error_message: ?string}
     */
    private function sendViaTelegram(string $message): array
    {
        $botToken = (string) config('services.fault_notification.telegram.bot_token');
        $chatId = (string) config('services.fault_notification.telegram.chat_id');

        if ($botToken === '' || $chatId === '') {
            return $this->failedResult(
                $chatId !== '' ? $chatId : null,
                'Konfigurasi Telegram belum lengkap (TELEGRAM_BOT_TOKEN / TELEGRAM_TECHNICIAN_CHAT_ID).',
            );
        }

        $response = $this->pendingRequest()->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
            'chat_id' => $chatId,
            'text' => $message,
            'disable_web_page_preview' => true,
        ]);

        return $this->resultFromResponse(
            $chatId,
            $response,
            $response->successful() && $response->json('ok') === true,
            NotificationChannel::Telegram,
        );
    }

    /**
     * @return array{recipient: ?string, status: NotificationStatus, response_code: ?int, response_body: ?string, error_message: ?string}
     */
    private function sendViaWhatsApp(string $message): array
    {
        $apiUrl = (string) config('services.fault_notification.whatsapp.api_url');
        $token = (string) config('services.fault_notification.whatsapp.token');
        $target = (string) config('services.fault_notification.whatsapp.target');

        if ($apiUrl === '' || $token === '' || $target === '') {
            return $this->failedResult(
                $target !== '' ? $target : null,
                'Konfigurasi WhatsApp belum lengkap (WHATSAPP_API_URL / WHATSAPP_API_TOKEN / WHATSAPP_TECHNICIAN_GROUP_ID).',
            );
        }

        $response = $this->pendingRequest()
            ->withHeaders(['Authorization' => $token])
            ->asForm()
            ->post($apiUrl, [
                'target' => $target,
                'message' => $message,
            ]);

        return $this->resultFromResponse(
            $target,
            $response,
            $response->successful() && $response->json('status') !== false,
            NotificationChannel::WhatsApp,
        );
    }

    /**
     * @return array{recipient: ?string, status: NotificationStatus, response_code: ?int, response_body: ?string, error_message: ?string}
     */
    private function sendViaWebhook(FaultTicket $ticket, string $message): array
    {
        $url = (string) config('services.fault_notification.webhook.url');
        $secret = (string) config('services.fault_notification.webhook.secret');

        if ($url === '') {
            return $this->failedResult(null, 'Konfigurasi webhook belum lengkap (FAULT_NOTIFICATION_WEBHOOK_URL).');
        }

        $body = json_encode(
            $this->webhookPayload($ticket, $message),
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );

        $headers = ['X-Smart-PJU-Event' => 'lamp.fault_detected'];

        if ($secret !== '') {
            $headers['X-Smart-PJU-Signature'] = 'sha256='.hash_hmac('sha256', $body, $secret);
        }

        $response = $this->pendingRequest()
            ->withHeaders($headers)
            ->withBody($body, 'application/json')
            ->post($url);

        return $this->resultFromResponse(
            $this->recipientFor(NotificationChannel::Webhook),
            $response,
            $response->successful(),
            NotificationChannel::Webhook,
        );
    }

    /**
     * Fallback channel for local development when no messaging credentials are configured.
     *
     * @return array{recipient: ?string, status: NotificationStatus, response_code: ?int, response_body: ?string, error_message: ?string}
     */
    private function sendViaLog(FaultTicket $ticket, string $message): array
    {
        Log::info('Fault notification dispatched to technician group.', [
            'ticket_code' => $ticket->ticket_code,
            'message' => $message,
        ]);

        return [
            'recipient' => $this->recipientFor(NotificationChannel::Log),
            'status' => NotificationStatus::Sent,
            'response_code' => null,
            'response_body' => null,
            'error_message' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function webhookPayload(FaultTicket $ticket, string $message): array
    {
        $lamp = $ticket->lamp;

        return [
            'event' => 'lamp.fault_detected',
            'ticket_code' => $ticket->ticket_code,
            'lamp_code' => $lamp->lamp_code,
            'lamp_name' => $lamp->name,
            'location' => $lamp->location,
            'latitude' => $lamp->latitude,
            'longitude' => $lamp->longitude,
            'fault_type' => $ticket->fault_type,
            'fault_type_label' => FaultType::tryFrom((string) $ticket->fault_type)?->label(),
            'severity' => $ticket->severity,
            'title' => $ticket->title,
            'description' => $ticket->description,
            'detected_at' => ($ticket->detected_at ?? $ticket->created_at)?->toIso8601String(),
            'message' => $message,
        ];
    }

    private function pendingRequest(): PendingRequest
    {
        return Http::connectTimeout((int) config('services.fault_notification.connect_timeout', 3))
            ->timeout((int) config('services.fault_notification.timeout', 5))
            ->acceptJson();
    }

    /**
     * @return array{recipient: ?string, status: NotificationStatus, response_code: ?int, response_body: ?string, error_message: ?string}
     */
    private function resultFromResponse(
        ?string $recipient,
        Response $response,
        bool $isDelivered,
        NotificationChannel $channel,
    ): array {
        return [
            'recipient' => $recipient,
            'status' => $isDelivered ? NotificationStatus::Sent : NotificationStatus::Failed,
            'response_code' => $response->status(),
            'response_body' => Str::limit($response->body(), self::RESPONSE_BODY_LIMIT),
            'error_message' => $isDelivered
                ? null
                : "Layanan {$channel->label()} menolak pengiriman (HTTP {$response->status()}).",
        ];
    }

    /**
     * @return array{recipient: ?string, status: NotificationStatus, response_code: ?int, response_body: ?string, error_message: ?string}
     */
    private function failedResult(?string $recipient, string $errorMessage): array
    {
        return [
            'recipient' => $recipient,
            'status' => NotificationStatus::Failed,
            'response_code' => null,
            'response_body' => null,
            'error_message' => $errorMessage,
        ];
    }

    /**
     * Identify the destination without exposing secrets embedded in URLs (e.g. webhook tokens).
     */
    private function recipientFor(NotificationChannel $channel): ?string
    {
        $recipient = match ($channel) {
            NotificationChannel::Telegram => config('services.fault_notification.telegram.chat_id'),
            NotificationChannel::WhatsApp => config('services.fault_notification.whatsapp.target'),
            NotificationChannel::Webhook => parse_url((string) config('services.fault_notification.webhook.url'), PHP_URL_HOST),
            NotificationChannel::Log => 'log',
        };

        return filled($recipient) ? (string) $recipient : null;
    }

    /**
     * @param  array{recipient: ?string, status: NotificationStatus, response_code: ?int, response_body: ?string, error_message: ?string}  $result
     */
    private function storeLog(
        FaultTicket $ticket,
        NotificationChannel $channel,
        string $message,
        array $result,
    ): FaultNotificationLog {
        return $ticket->notificationLogs()->create([
            'channel' => $channel,
            'recipient' => $result['recipient'],
            'message' => $message,
            'status' => $result['status'],
            'response_code' => $result['response_code'],
            'response_body' => $this->redactSecrets($result['response_body']),
            'error_message' => $this->redactSecrets($result['error_message']),
            'sent_at' => $result['status'] === NotificationStatus::Sent ? now() : null,
        ]);
    }

    /**
     * Strip credentials that HTTP client exceptions may echo back (e.g. the Telegram bot token in the URL).
     */
    private function redactSecrets(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }

        $secrets = array_filter([
            (string) config('services.fault_notification.telegram.bot_token'),
            (string) config('services.fault_notification.whatsapp.token'),
            (string) config('services.fault_notification.webhook.url'),
            (string) config('services.fault_notification.webhook.secret'),
        ], fn (string $secret): bool => $secret !== '');

        return $secrets === [] ? $text : str_replace($secrets, '[REDACTED]', $text);
    }

    /**
     * Retrieve prioritized incoming fault notifications for technicians (KAN-49 / KF-10).
     *
     * @param  array{search?: ?string, severity?: ?string, fault_type?: ?string, ticket_status?: ?string, notification_status?: ?string}  $filters
     * @return Collection<int, FaultNotificationLog>
     */
    public function listForTechnician(array $filters = [], ?int $limit = null): Collection
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $severity = trim((string) ($filters['severity'] ?? ''));
        $faultType = trim((string) ($filters['fault_type'] ?? ''));
        $ticketStatus = trim((string) ($filters['ticket_status'] ?? ''));
        $notificationStatus = trim((string) ($filters['notification_status'] ?? ''));

        $query = FaultNotificationLog::query()
            ->select('fault_notification_logs.*')
            ->join('fault_tickets', 'fault_tickets.id', '=', 'fault_notification_logs.fault_ticket_id')
            ->join('lamps', 'lamps.id', '=', 'fault_tickets.lamp_id')
            ->with(['faultTicket.lamp', 'faultTicket.assignee']);

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('lamps.lamp_code', 'like', '%'.$search.'%')
                    ->orWhere('lamps.name', 'like', '%'.$search.'%')
                    ->orWhere('lamps.location', 'like', '%'.$search.'%')
                    ->orWhere('fault_tickets.ticket_code', 'like', '%'.$search.'%')
                    ->orWhere('fault_tickets.title', 'like', '%'.$search.'%');
            });
        }

        if ($severity !== '') {
            $query->where('fault_tickets.severity', $severity);
        }

        if ($faultType !== '') {
            $query->where('fault_tickets.fault_type', $faultType);
        }

        if ($ticketStatus !== '') {
            $query->where('fault_tickets.status', $ticketStatus);
        }

        if ($notificationStatus !== '') {
            $query->where('fault_notification_logs.status', $notificationStatus);
        }

        $query->orderByRaw("CASE fault_tickets.status WHEN 'RESOLVED' THEN 1 ELSE 0 END ASC")
            ->orderByRaw("CASE fault_tickets.severity WHEN 'CRITICAL' THEN 1 WHEN 'HIGH' THEN 2 WHEN 'MEDIUM' THEN 3 WHEN 'LOW' THEN 4 ELSE 5 END ASC")
            ->orderByRaw('COALESCE(fault_tickets.detected_at, fault_notification_logs.sent_at, fault_notification_logs.created_at) DESC')
            ->orderByDesc('fault_notification_logs.id');

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get();
    }

    /**
     * Summarize incoming fault notifications for technician prioritization (KAN-49).
     *
     * @return array{total: int, unresolved: int, critical_high: int, open: int, in_progress: int, sent: int, failed: int}
     */
    public function technicianSummary(): array
    {
        $row = FaultNotificationLog::query()
            ->join('fault_tickets', 'fault_tickets.id', '=', 'fault_notification_logs.fault_ticket_id')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN fault_tickets.status IN (?, ?) THEN 1 ELSE 0 END) as unresolved', [
                TicketStatus::Open->value,
                TicketStatus::InProgress->value,
            ])
            ->selectRaw("SUM(CASE WHEN fault_tickets.status IN (?, ?) AND fault_tickets.severity IN ('CRITICAL', 'HIGH') THEN 1 ELSE 0 END) as critical_high", [
                TicketStatus::Open->value,
                TicketStatus::InProgress->value,
            ])
            ->selectRaw('SUM(CASE WHEN fault_tickets.status = ? THEN 1 ELSE 0 END) as open_count', [
                TicketStatus::Open->value,
            ])
            ->selectRaw('SUM(CASE WHEN fault_tickets.status = ? THEN 1 ELSE 0 END) as in_progress_count', [
                TicketStatus::InProgress->value,
            ])
            ->selectRaw('SUM(CASE WHEN fault_notification_logs.status = ? THEN 1 ELSE 0 END) as sent_count', [
                NotificationStatus::Sent->value,
            ])
            ->selectRaw('SUM(CASE WHEN fault_notification_logs.status = ? THEN 1 ELSE 0 END) as failed_count', [
                NotificationStatus::Failed->value,
            ])
            ->first();

        return [
            'total' => (int) ($row?->total ?? 0),
            'unresolved' => (int) ($row?->unresolved ?? 0),
            'critical_high' => (int) ($row?->critical_high ?? 0),
            'open' => (int) ($row?->open_count ?? 0),
            'in_progress' => (int) ($row?->in_progress_count ?? 0),
            'sent' => (int) ($row?->sent_count ?? 0),
            'failed' => (int) ($row?->failed_count ?? 0),
        ];
    }
}
