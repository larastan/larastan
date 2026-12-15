<?php

namespace MailableRecipients;

use Illuminate\Mail\Mailable;

use function PHPStan\Testing\assertType;

function test(Mailable $mailable): void
{
    assertType('list<array{name: string|null, address: string}>', $mailable->from);
    assertType('list<array{name: string|null, address: string}>', $mailable->to);
    assertType('list<array{name: string|null, address: string}>', $mailable->cc);
    assertType('list<array{name: string|null, address: string}>', $mailable->bcc);
    assertType('list<array{name: string|null, address: string}>', $mailable->replyTo);
}
