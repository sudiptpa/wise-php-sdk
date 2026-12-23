<?php

declare(strict_types=1);

namespace Sujip\Wise\Tests\Unit\Resources\RecipientAccount;

use PHPUnit\Framework\TestCase;
use Sujip\Wise\Resources\RecipientAccount\Models\RecipientAccount;
use Sujip\Wise\Resources\RecipientAccount\Requests\CreateRecipientAccountRequest;
use Sujip\Wise\Tests\Support\FakeTransport;
use Sujip\Wise\Tests\Support\Psr7Factory;
use Sujip\Wise\Tests\Support\TestClientFactory;

final class RecipientAccountResourceTest extends TestCase
{
    public function test_creates_recipient_account(): void
    {
        $fixture = file_get_contents(__DIR__.'/../../../Fixtures/wise/recipient_account.json');
        $transport = new FakeTransport([Psr7Factory::response(200, (string) $fixture)]);
        $client = TestClientFactory::make($transport);

        $account = $client->recipientAccount()->create(new CreateRecipientAccountRequest(
            profile: 123,
            accountHolderName: 'Jane Doe',
            currency: 'EUR',
            type: 'iban',
            details: ['iban' => 'DE123'],
        ));

        self::assertSame(2001, $account->id);
        self::assertSame('/v1/accounts', $transport->lastRequest()->getUri()->getPath());
    }

    public function test_hydrates_confirmations_on_a_recipient(): void
    {
        $account = RecipientAccount::fromArray([
            'id' => 2001,
            'profile' => 123,
            'accountHolderName' => 'Jane Doe',
            'currency' => 'GBP',
            'type' => 'sort_code',
            'details' => [],
            'confirmations' => [
                'acceptedOutcomes' => false,
                'acceptedAt' => null,
                'quoteId' => null,
                'outcomes' => [
                    ['type' => 'NAME_MATCHING', 'outcome' => 'PARTIAL_FAILURE', 'requiresCustomerAcceptance' => true],
                ],
            ],
        ]);

        self::assertNotNull($account->confirmations);
        self::assertTrue($account->confirmations->requiresCustomerAcceptance());
        self::assertSame('NAME_MATCHING', $account->confirmations->outcomes[0]->type);
    }

    public function test_confirmations_are_null_when_wise_sends_none(): void
    {
        $account = RecipientAccount::fromArray(['id' => 1, 'profile' => 2, 'details' => []]);

        self::assertNull($account->confirmations);
    }
}
