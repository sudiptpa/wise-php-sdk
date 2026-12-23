<?php

declare(strict_types=1);

namespace Sujip\Wise\Tests\Unit\Resources\RecipientAccount;

use PHPUnit\Framework\TestCase;
use Sujip\Wise\Exceptions\ValidationException;
use Sujip\Wise\Tests\Support\FakeTransport;
use Sujip\Wise\Tests\Support\Psr7Factory;
use Sujip\Wise\Tests\Support\TestClientFactory;

final class RecipientListingTest extends TestCase
{
    public function test_search_hydrates_a_page_and_exposes_the_next_position(): void
    {
        $transport = new FakeTransport([Psr7Factory::response(200, $this->fixture('recipient_list_v2'))]);
        $client = TestClientFactory::make($transport);

        $page = $client->recipientAccount()->search(profileId: 55);

        $request = $transport->lastRequest();
        self::assertSame('GET', $request->getMethod());
        self::assertSame('/v2/accounts', $request->getUri()->getPath());
        self::assertSame('profileId=55', $request->getUri()->getQuery());
        self::assertCount(2, $page->items);
        self::assertSame(705141437, $page->items[0]->id);
        self::assertSame('Test Recipient', $page->items[0]->fullName);
        self::assertSame('EUR', $page->items[0]->currency);
        self::assertSame('Iban', $page->items[0]->type);
        self::assertTrue($page->items[0]->active);
        self::assertFalse($page->items[0]->ownedByCustomer);
        self::assertSame('DE89370400440532013000', $page->items[0]->details['iban']);
        self::assertSame(2, $page->size);
        self::assertSame(705141436, $page->seekPositionForNext);
        self::assertTrue($page->hasMore());
    }

    public function test_last_page_has_no_next_position(): void
    {
        $transport = new FakeTransport([Psr7Factory::response(200, '{"content":[],"size":20}')]);
        $client = TestClientFactory::make($transport);

        $page = $client->recipientAccount()->search();

        self::assertSame([], $page->items);
        self::assertNull($page->seekPositionForNext);
        self::assertFalse($page->hasMore());
    }

    public function test_search_sends_every_filter(): void
    {
        $transport = new FakeTransport([Psr7Factory::response(200, '{"content":[]}')]);
        $client = TestClientFactory::make($transport);

        $client->recipientAccount()->search(
            profileId: 55,
            currency: 'eur',
            types: ['iban', ' sort_code '],
            ownedByCustomer: false,
            size: 5,
            seekPosition: 705141436,
        );

        parse_str($transport->lastRequest()->getUri()->getQuery(), $query);
        self::assertSame([
            'profileId' => '55',
            'currency' => 'EUR',
            'type' => 'iban,sort_code',
            'ownedByCustomer' => 'false',
            'size' => '5',
            'seekPosition' => '705141436',
        ], $query);
    }

    public function test_search_rejects_bad_input(): void
    {
        $client = TestClientFactory::make(new FakeTransport([]));

        foreach ([
            fn () => $client->recipientAccount()->search(size: 0),
            fn () => $client->recipientAccount()->search(size: 21),
            fn () => $client->recipientAccount()->search(currency: 'EURO'),
            fn () => $client->recipientAccount()->search(types: []),
            fn () => $client->recipientAccount()->search(types: [' ']),
        ] as $call) {
            try {
                $call();
                self::fail('Expected a ValidationException.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_list_can_filter_by_currency(): void
    {
        $transport = new FakeTransport([Psr7Factory::response(200, '[]')]);
        $client = TestClientFactory::make($transport);

        $client->recipientAccount()->list(55, 'gbp');

        self::assertSame('/v1/accounts', $transport->lastRequest()->getUri()->getPath());
        self::assertSame('profile=55&currency=GBP', $transport->lastRequest()->getUri()->getQuery());
    }

    public function test_deactivate_sends_delete_and_accepts_an_empty_response(): void
    {
        $transport = new FakeTransport([Psr7Factory::response(200, '')]);
        $client = TestClientFactory::make($transport);

        $client->recipientAccount()->deactivate(705141434);

        self::assertSame('DELETE', $transport->lastRequest()->getMethod());
        self::assertSame('/v1/accounts/705141434', $transport->lastRequest()->getUri()->getPath());
    }

    private function fixture(string $name): string
    {
        return (string) file_get_contents(__DIR__.'/../../../Fixtures/wise/'.$name.'.json');
    }
}
