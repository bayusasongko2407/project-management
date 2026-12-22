<?php

namespace Tests\Feature;

use App\Engineering\LoggedVerificationLink;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class LoggedVerificationLinkTest extends TestCase
{
    private function link(int $minutes = 60): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addMinutes($minutes), [
            'id' => 123,
            'hash' => sha1('verification-fixture@example.test'),
        ]);
    }

    public function test_html_link_is_decoded_before_signature_validation(): void
    {
        $link = $this->link();
        $log = '<a href="'.htmlspecialchars($link, ENT_QUOTES).'">Verify</a>';

        $this->assertStringContainsString('&amp;', $log);
        $this->assertSame($link, LoggedVerificationLink::latestValid($log, url('/')));
    }

    public function test_markdown_wrapper_is_excluded_from_the_link(): void
    {
        $link = $this->link();

        $this->assertSame($link, LoggedVerificationLink::latestValid('[Verify]('.$link.')', url('/')));
    }

    public function test_expired_and_modified_links_are_rejected(): void
    {
        $this->assertNull(LoggedVerificationLink::latestValid($this->link(-1), url('/')));
        $this->assertNull(LoggedVerificationLink::latestValid($this->link().'&extra=1', url('/')));
    }

    public function test_another_origin_is_rejected_even_with_a_valid_signature(): void
    {
        $this->assertNull(LoggedVerificationLink::latestValid($this->link(), 'https://another.example.test'));
    }

    public function test_latest_valid_link_is_selected_and_empty_log_is_supported(): void
    {
        $older = $this->link(30);
        $newer = $this->link(60);

        $this->assertSame($newer, LoggedVerificationLink::latestValid($older."\n".$newer, url('/')));
        $this->assertNull(LoggedVerificationLink::latestValid('', url('/')));
    }
}
