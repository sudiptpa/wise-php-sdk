<?php

declare(strict_types=1);

namespace Sujip\Wise\Tests\Unit\Resources\Contact;

use PHPUnit\Framework\TestCase;
use Sujip\Wise\Resources\Contact\Requests\CreateContactRequest;
use Sujip\Wise\Tests\Support\FakeTransport;
use Sujip\Wise\Tests\Support\Psr7Factory;
use Sujip\Wise\Tests\Support\TestClientFactory;

final class ContactResourceTest extends TestCase
{
    public function test_creates_contact_from_direct_identifier(): void
    {
        $fixture = file_get_contents(__DIR__.'/../../../Fixtures/wise/contact.json');
        $transport = new FakeTransport([Psr7Factory::response(201, (string) $fixture)]);
        $client = TestClientFactory::make($transport);

        $contact = $client->contact()->create(123, new CreateContactRequest('eur', 'john@example.com'));

        self::assertSame('0b1f3a5e-2c4d-4e6f-8a9b-1c2d3e4f5a6b', $contact->id);
        self::assertSame('John Wise', $contact->name);
        self::assertSame('/v2/profiles/123/contacts', $transport->lastRequest()->getUri()->getPath());
        self::assertSame(
            ['targetCurrency' => 'EUR', 'identifier' => 'john@example.com'],
            json_decode((string) $transport->lastRequest()->getBody(), true),
        );
        self::assertStringContainsString('isDirectIdentifierCreation=true', $transport->lastRequest()->getUri()->getQuery());
    }
}
