<?php

declare(strict_types=1);

namespace Sujip\Wise\Tests\Unit\Resources\RecipientAccount;

use PHPUnit\Framework\TestCase;
use Sujip\Wise\Exceptions\ValidationException;
use Sujip\Wise\Tests\Support\FakeTransport;
use Sujip\Wise\Tests\Support\Psr7Factory;
use Sujip\Wise\Tests\Support\TestClientFactory;

final class RecipientCompatibilityTest extends TestCase
{
    private const QUOTE_ID = '0ca7bcb2-877b-4881-b614-9a90ddf1db51';

    public function test_posts_to_the_compatibility_path_without_a_body(): void
    {
        $transport = new FakeTransport([Psr7Factory::response(200, $this->fixture('recipient_compatibility'))]);
        $client = TestClientFactory::make($transport);

        $result = $client->recipientAccount()->checkCompatibility(705141544, self::QUOTE_ID);

        $request = $transport->lastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('/v1/accounts/705141544/quotes/'.self::QUOTE_ID.'/compatibility', $request->getUri()->getPath());
        self::assertSame('', (string) $request->getBody());
        self::assertSame(705141544, $result->accountId);
        self::assertSame(self::QUOTE_ID, $result->quoteId);
        self::assertNull($result->confirmations);
    }

    public function test_hydrates_confirmation_outcomes(): void
    {
        $transport = new FakeTransport([Psr7Factory::response(200, $this->fixture('recipient_compatibility_confirmations'))]);
        $client = TestClientFactory::make($transport);

        $confirmations = $client->recipientAccount()->checkCompatibility(705141544, self::QUOTE_ID)->confirmations;

        self::assertNotNull($confirmations);
        self::assertFalse($confirmations->acceptedOutcomes);
        self::assertNull($confirmations->acceptedAt);
        self::assertSame(self::QUOTE_ID, $confirmations->quoteId);
        self::assertTrue($confirmations->requiresCustomerAcceptance());
        self::assertCount(1, $confirmations->outcomes);
        $check = $confirmations->outcomes[0];
        self::assertSame('NAME_MATCHING', $check->type);
        self::assertSame('PARTIAL_FAILURE', $check->outcome);
        self::assertFalse($check->succeeded());
        self::assertSame(['name/fullName', 'details/iban'], $check->fieldsChecked);
        self::assertSame('Jon Doe', $check->providedName);
        self::assertSame('John Doe', $check->resolvedName);
        self::assertSame('2026-03-07', $check->timestamp?->format('Y-m-d'));
        self::assertSame([], $check->recommendedUpdates);
    }

    public function test_rejects_a_blank_quote_id(): void
    {
        $client = TestClientFactory::make(new FakeTransport([]));

        $this->expectException(ValidationException::class);
        $client->recipientAccount()->checkCompatibility(1, ' ');
    }

    private function fixture(string $name): string
    {
        return (string) file_get_contents(__DIR__.'/../../../Fixtures/wise/'.$name.'.json');
    }
}
