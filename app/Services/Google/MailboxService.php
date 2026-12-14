<?php

declare(strict_types=1);

namespace App\Services\Google;

use App\Models\GmailAccount;
use Google\Service\Gmail;
use Google\Service\Gmail\ModifyMessageRequest;

/**
 * Per-account Gmail mailbox operations: list, read, send, search, labels.
 *
 * Network calls go through GmailService::gmailFor(). The parsing/encoding
 * helpers are pure static methods so they can be unit-tested without the API.
 */
class MailboxService
{
    public function __construct(private readonly GmailService $gmail) {}

    /**
     * List messages (optionally filtered by a Gmail search query).
     *
     * @return array{messages: array<int, array<string, mixed>>, nextPageToken: ?string}
     */
    public function list(GmailAccount $account, ?string $query = null, ?string $pageToken = null, int $max = 20): array
    {
        $service = $this->gmail->gmailFor($account);

        $params = ['maxResults' => $max];
        if ($query !== null && $query !== '') {
            $params['q'] = $query;
        }
        if ($pageToken) {
            $params['pageToken'] = $pageToken;
        }

        $list = $service->users_messages->listUsersMessages('me', $params);

        $messages = [];
        foreach ($list->getMessages() ?? [] as $ref) {
            $messages[] = $this->summary($service, $ref->getId());
        }

        return [
            'messages' => $messages,
            'nextPageToken' => $list->getNextPageToken(),
        ];
    }

    /**
     * A lightweight message summary (headers only).
     *
     * @return array<string, mixed>
     */
    private function summary(Gmail $service, string $id): array
    {
        $msg = $service->users_messages->get('me', $id, [
            'format' => 'metadata',
            'metadataHeaders' => ['From', 'Subject', 'Date'],
        ]);

        $payload = self::payloadToArray($msg->getPayload());
        $headers = self::parseHeaders($payload['headers'] ?? []);
        $labelIds = $msg->getLabelIds() ?? [];

        return [
            'id' => $id,
            'thread_id' => $msg->getThreadId(),
            'from' => $headers['from'] ?? '',
            'from_name' => self::displayFrom($headers['from'] ?? ''),
            'subject' => $headers['subject'] ?? '(no subject)',
            'snippet' => html_entity_decode((string) $msg->getSnippet(), ENT_QUOTES),
            'date' => $headers['date'] ?? null,
            'unread' => in_array('UNREAD', $labelIds, true),
        ];
    }

    /**
     * Full message with decoded body and attachment metadata.
     *
     * @return array<string, mixed>
     */
    public function get(GmailAccount $account, string $id): array
    {
        $service = $this->gmail->gmailFor($account);
        $msg = $service->users_messages->get('me', $id, ['format' => 'full']);

        $payload = self::payloadToArray($msg->getPayload());
        $headers = self::parseHeaders($payload['headers'] ?? []);
        $body = self::decodeBody($payload);

        return [
            'id' => $id,
            'thread_id' => $msg->getThreadId(),
            'from' => $headers['from'] ?? '',
            'to' => $headers['to'] ?? '',
            'subject' => $headers['subject'] ?? '(no subject)',
            'date' => $headers['date'] ?? null,
            'html' => $body['html'],
            'text' => $body['text'],
            'label_ids' => $msg->getLabelIds() ?? [],
            'attachments' => self::collectAttachments($payload),
        ];
    }

    /**
     * Number of unread messages in the INBOX (single label-get call).
     */
    public function unreadCount(GmailAccount $account): int
    {
        $service = $this->gmail->gmailFor($account);
        $label = $service->users_labels->get('me', 'INBOX');

        return (int) ($label->getMessagesUnread() ?? 0);
    }

    /**
     * Send a message as the account. Returns the sent message id.
     */
    public function send(GmailAccount $account, string $to, string $subject, string $body): string
    {
        $service = $this->gmail->gmailFor($account);

        $raw = self::encodeRawMessage($account->email, $to, $subject, $body);

        $message = new Gmail\Message;
        $message->setRaw($raw);

        return (string) $service->users_messages->send('me', $message)->getId();
    }

    /**
     * All labels on the account.
     *
     * @return array<int, array{id: string, name: string, type: string}>
     */
    public function labels(GmailAccount $account): array
    {
        $service = $this->gmail->gmailFor($account);
        $labels = [];
        foreach ($service->users_labels->listUsersLabels('me')->getLabels() ?? [] as $label) {
            $labels[] = [
                'id' => $label->getId(),
                'name' => $label->getName(),
                'type' => $label->getType(),
            ];
        }

        return $labels;
    }

    /**
     * Add and/or remove labels on a message.
     *
     * @param  array<int, string>  $add
     * @param  array<int, string>  $remove
     */
    public function modifyLabels(GmailAccount $account, string $messageId, array $add = [], array $remove = []): void
    {
        $service = $this->gmail->gmailFor($account);

        $request = new ModifyMessageRequest;
        $request->setAddLabelIds(array_values($add));
        $request->setRemoveLabelIds(array_values($remove));

        $service->users_messages->modify('me', $messageId, $request);
    }

    // --- Pure helpers (unit-testable) ------------------------------------

    /**
     * Normalize a Gmail MessagePart (or null) to a plain array.
     *
     * @return array<string, mixed>
     */
    public static function payloadToArray(mixed $payload): array
    {
        if ($payload === null) {
            return [];
        }

        $json = json_encode($payload->toSimpleObject());

        return is_string($json) ? (json_decode($json, true) ?: []) : [];
    }

    /**
     * Map Gmail header pairs to a lowercase-keyed array.
     *
     * @param  array<int, array{name?: string, value?: string}>  $headers
     * @return array<string, string>
     */
    public static function parseHeaders(array $headers): array
    {
        $out = [];
        foreach ($headers as $header) {
            if (isset($header['name'])) {
                $out[strtolower($header['name'])] = $header['value'] ?? '';
            }
        }

        return $out;
    }

    /**
     * Recursively decode the best HTML and text body from a payload tree.
     *
     * @param  array<string, mixed>  $payload
     * @return array{html: ?string, text: ?string}
     */
    public static function decodeBody(array $payload): array
    {
        $result = ['html' => null, 'text' => null];

        $walk = function (array $part) use (&$walk, &$result): void {
            $mime = $part['mimeType'] ?? '';
            $data = $part['body']['data'] ?? null;

            if ($data !== null) {
                $decoded = self::base64UrlDecode($data);
                if ($mime === 'text/html' && $result['html'] === null) {
                    $result['html'] = $decoded;
                } elseif ($mime === 'text/plain' && $result['text'] === null) {
                    $result['text'] = $decoded;
                }
            }

            foreach ($part['parts'] ?? [] as $child) {
                $walk($child);
            }
        };

        $walk($payload);

        return $result;
    }

    /**
     * Collect attachment metadata (parts with a filename).
     *
     * @param  array<string, mixed>  $payload
     * @return array<int, array{id: ?string, filename: string, mime: string, size: int}>
     */
    public static function collectAttachments(array $payload): array
    {
        $found = [];

        $walk = function (array $part) use (&$walk, &$found): void {
            $filename = $part['filename'] ?? '';
            if ($filename !== '') {
                $found[] = [
                    'id' => $part['body']['attachmentId'] ?? null,
                    'filename' => $filename,
                    'mime' => $part['mimeType'] ?? 'application/octet-stream',
                    'size' => (int) ($part['body']['size'] ?? 0),
                ];
            }
            foreach ($part['parts'] ?? [] as $child) {
                $walk($child);
            }
        };

        $walk($payload);

        return $found;
    }

    /**
     * Build a base64url-encoded RFC-2822 HTML message for sending.
     */
    public static function encodeRawMessage(string $from, string $to, string $subject, string $body): string
    {
        $encodedSubject = '=?UTF-8?B?'.base64_encode($subject).'?=';

        $lines = [
            'From: '.$from,
            'To: '.$to,
            'Subject: '.$encodedSubject,
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            '',
            chunk_split(base64_encode($body)),
        ];

        return self::base64UrlEncode(implode("\r\n", $lines));
    }

    public static function base64UrlDecode(string $data): string
    {
        return (string) base64_decode(strtr($data, '-_', '+/'), true);
    }

    public static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Extract a human display name from a "Name <email>" From header.
     */
    public static function displayFrom(string $from): string
    {
        if (preg_match('/^\s*"?([^"<]+?)"?\s*</', $from, $m)) {
            return trim($m[1]);
        }

        return trim($from);
    }
}
