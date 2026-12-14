<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\TokenRefreshException;
use App\Models\GmailAccount;
use App\Models\User;
use App\Services\Google\MailboxService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Tests\TestCase;

class MailControllerTest extends TestCase
{
    use RefreshDatabase;

    private function actingAdmin(): self
    {
        $this->actingAs(User::factory()->create());

        return $this;
    }

    public function test_mail_routes_require_authentication(): void
    {
        $account = GmailAccount::factory()->create();

        $this->get(route('accounts.mail.index', $account))->assertRedirect('/login');
    }

    public function test_inbox_lists_messages(): void
    {
        $account = GmailAccount::factory()->create();

        $this->mock(MailboxService::class, function (MockInterface $m): void {
            $m->shouldReceive('list')->once()->andReturn([
                'messages' => [[
                    'id' => 'msg1', 'thread_id' => 't1', 'from' => 'Alice <a@x.com>',
                    'from_name' => 'Alice', 'subject' => 'Project update', 'snippet' => 'Here is the…',
                    'date' => now()->toRfc2822String(), 'unread' => true,
                ]],
                'nextPageToken' => null,
            ]);
        });

        $response = $this->actingAdmin()->get(route('accounts.mail.index', $account));

        $response->assertOk();
        $response->assertSee('Project update');
        $response->assertSee('Alice');
    }

    public function test_inbox_passes_search_query(): void
    {
        $account = GmailAccount::factory()->create();

        $this->mock(MailboxService::class, function (MockInterface $m): void {
            $m->shouldReceive('list')
                ->once()
                ->with(\Mockery::type(GmailAccount::class), 'is:unread', null)
                ->andReturn(['messages' => [], 'nextPageToken' => null]);
        });

        $this->actingAdmin()
            ->get(route('accounts.mail.index', $account).'?q=is:unread')
            ->assertOk();
    }

    public function test_show_renders_message(): void
    {
        $account = GmailAccount::factory()->create();

        $this->mock(MailboxService::class, function (MockInterface $m): void {
            $m->shouldReceive('get')->once()->andReturn([
                'id' => 'msg1', 'thread_id' => 't1', 'from' => 'a@x.com', 'to' => 'me@x.com',
                'subject' => 'Hello there', 'date' => now()->toRfc2822String(),
                'html' => '<p>Body content</p>', 'text' => null,
                'label_ids' => ['INBOX'], 'attachments' => [],
            ]);
            $m->shouldReceive('labels')->once()->andReturn([]);
        });

        $response = $this->actingAdmin()->get(route('accounts.mail.show', [$account, 'msg1']));

        $response->assertOk();
        $response->assertSee('Hello there');
    }

    public function test_send_validates_input(): void
    {
        $account = GmailAccount::factory()->create();
        $this->mock(MailboxService::class); // send must never be called

        $this->actingAdmin()
            ->from(route('accounts.mail.create', $account))
            ->post(route('accounts.mail.store', $account), ['to' => 'not-an-email', 'subject' => '', 'body' => ''])
            ->assertSessionHasErrors(['to', 'subject', 'body']);
    }

    public function test_send_dispatches_and_logs(): void
    {
        $account = GmailAccount::factory()->create();

        $this->mock(MailboxService::class, function (MockInterface $m): void {
            $m->shouldReceive('send')->once()
                ->with(\Mockery::type(GmailAccount::class), 'dest@example.com', 'Hi', 'Message body')
                ->andReturn('sent-123');
        });

        $response = $this->actingAdmin()->post(route('accounts.mail.store', $account), [
            'to' => 'dest@example.com',
            'subject' => 'Hi',
            'body' => 'Message body',
        ]);

        $response->assertRedirect(route('accounts.mail.index', $account));
        $response->assertSessionHas('status');
        $this->assertDatabaseHas('actions', [
            'account_id' => $account->id,
            'action' => 'mail.sent',
        ]);
    }

    public function test_labels_can_be_modified(): void
    {
        $account = GmailAccount::factory()->create();

        $this->mock(MailboxService::class, function (MockInterface $m): void {
            $m->shouldReceive('modifyLabels')->once()
                ->with(\Mockery::type(GmailAccount::class), 'msg1', ['Label_1'], []);
        });

        $this->actingAdmin()
            ->patch(route('accounts.mail.labels', [$account, 'msg1']), ['add' => ['Label_1']])
            ->assertRedirect(route('accounts.mail.show', [$account, 'msg1']));
    }

    public function test_mail_is_blocked_for_accounts_needing_reauth(): void
    {
        $account = GmailAccount::factory()->needsReauth()->create();
        $this->mock(MailboxService::class); // nothing should be called

        $this->actingAdmin()
            ->get(route('accounts.mail.index', $account))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
    }

    public function test_token_failure_redirects_with_reconnect_message(): void
    {
        $account = GmailAccount::factory()->create();

        $this->mock(MailboxService::class, function (MockInterface $m): void {
            $m->shouldReceive('list')->once()->andThrow(new TokenRefreshException('revoked'));
        });

        $this->actingAdmin()
            ->get(route('accounts.mail.index', $account))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
    }

    protected function tearDown(): void
    {
        \Mockery::close();
        parent::tearDown();
    }
}
