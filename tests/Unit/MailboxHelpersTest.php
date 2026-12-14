<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Google\MailboxService;
use PHPUnit\Framework\TestCase;

class MailboxHelpersTest extends TestCase
{
    public function test_parse_headers_is_lowercase_keyed(): void
    {
        $headers = [
            ['name' => 'From', 'value' => 'Alice <alice@example.com>'],
            ['name' => 'Subject', 'value' => 'Hello'],
        ];

        $parsed = MailboxService::parseHeaders($headers);

        $this->assertSame('Alice <alice@example.com>', $parsed['from']);
        $this->assertSame('Hello', $parsed['subject']);
    }

    public function test_display_from_extracts_name(): void
    {
        $this->assertSame('Alice Smith', MailboxService::displayFrom('Alice Smith <alice@example.com>'));
        $this->assertSame('Bob', MailboxService::displayFrom('"Bob" <bob@example.com>'));
        $this->assertSame('plain@example.com', MailboxService::displayFrom('plain@example.com'));
    }

    public function test_base64url_round_trip(): void
    {
        $original = "Hello, world!\r\n<b>HTML</b> & symbols ?/=";
        $encoded = MailboxService::base64UrlEncode($original);

        $this->assertStringNotContainsString('+', $encoded);
        $this->assertStringNotContainsString('/', $encoded);
        $this->assertStringNotContainsString('=', $encoded);
        $this->assertSame($original, MailboxService::base64UrlDecode($encoded));
    }

    public function test_decode_body_prefers_html_and_text_from_tree(): void
    {
        $payload = [
            'mimeType' => 'multipart/alternative',
            'parts' => [
                ['mimeType' => 'text/plain', 'body' => ['data' => MailboxService::base64UrlEncode('plain version')]],
                ['mimeType' => 'text/html', 'body' => ['data' => MailboxService::base64UrlEncode('<p>html version</p>')]],
            ],
        ];

        $body = MailboxService::decodeBody($payload);

        $this->assertSame('<p>html version</p>', $body['html']);
        $this->assertSame('plain version', $body['text']);
    }

    public function test_decode_body_handles_single_part(): void
    {
        $payload = [
            'mimeType' => 'text/plain',
            'body' => ['data' => MailboxService::base64UrlEncode('just text')],
        ];

        $body = MailboxService::decodeBody($payload);

        $this->assertNull($body['html']);
        $this->assertSame('just text', $body['text']);
    }

    public function test_collect_attachments_finds_named_parts(): void
    {
        $payload = [
            'mimeType' => 'multipart/mixed',
            'parts' => [
                ['mimeType' => 'text/plain', 'body' => ['data' => 'x']],
                ['mimeType' => 'application/pdf', 'filename' => 'report.pdf', 'body' => ['attachmentId' => 'att1', 'size' => 2048]],
            ],
        ];

        $attachments = MailboxService::collectAttachments($payload);

        $this->assertCount(1, $attachments);
        $this->assertSame('report.pdf', $attachments[0]['filename']);
        $this->assertSame('att1', $attachments[0]['id']);
        $this->assertSame(2048, $attachments[0]['size']);
    }

    public function test_encode_raw_message_is_decodable_rfc822(): void
    {
        $raw = MailboxService::encodeRawMessage('me@example.com', 'you@example.com', 'Subject Line', '<p>Body</p>');
        $decoded = MailboxService::base64UrlDecode($raw);

        $this->assertStringContainsString('From: me@example.com', $decoded);
        $this->assertStringContainsString('To: you@example.com', $decoded);
        $this->assertStringContainsString('Content-Type: text/html; charset=UTF-8', $decoded);
        // Subject is RFC-2047 base64 encoded.
        $this->assertStringContainsString('=?UTF-8?B?'.base64_encode('Subject Line').'?=', $decoded);
        // Body is base64 in the payload.
        $this->assertStringContainsString(trim(chunk_split(base64_encode('<p>Body</p>'))), $decoded);
    }
}
