<?php

declare(strict_types=1);

namespace Sujip\Wise\Tests\Unit\Resources\RecipientAccount;

use PHPUnit\Framework\TestCase;
use Sujip\Wise\Exceptions\ValidationException;
use Sujip\Wise\Resources\RecipientAccount\Requests\RefreshAccountRequirementsRequest;
use Sujip\Wise\Tests\Support\FakeTransport;
use Sujip\Wise\Tests\Support\Psr7Factory;
use Sujip\Wise\Tests\Support\TestClientFactory;

final class AccountRequirementsTest extends TestCase
{
    private const QUOTE_ID = '8ee784fc-b6e8-4e74-a275-22091129533c';

    public function test_requirements_calls_the_quote_endpoint_with_the_minor_version_header(): void
    {
        $transport = new FakeTransport([Psr7Factory::response(200, $this->fixture('account_requirements_eur'))]);
        $client = TestClientFactory::make($transport);

        $client->recipientAccount()->requirements(self::QUOTE_ID);

        $request = $transport->lastRequest();
        self::assertSame('GET', $request->getMethod());
        self::assertSame('/v1/quotes/'.self::QUOTE_ID.'/account-requirements', $request->getUri()->getPath());
        self::assertSame('', $request->getUri()->getQuery());
        self::assertSame('1', $request->getHeaderLine('Accept-Minor-Version'));
    }

    public function test_requirements_sends_the_optional_query_values(): void
    {
        $transport = new FakeTransport([Psr7Factory::response(200, '[]')]);
        $client = TestClientFactory::make($transport);

        $client->recipientAccount()->requirements(self::QUOTE_ID, 'business', true);

        self::assertSame('originatorLegalEntityType=BUSINESS&addressRequired=true', $transport->lastRequest()->getUri()->getQuery());
    }

    public function test_hydrates_types_sections_and_fields(): void
    {
        $transport = new FakeTransport([Psr7Factory::response(200, $this->fixture('account_requirements_eur'))]);
        $client = TestClientFactory::make($transport);

        $requirements = $client->recipientAccount()->requirements(self::QUOTE_ID);

        self::assertCount(2, $requirements);
        $iban = $requirements->ofType('iban');
        self::assertNotNull($iban);
        self::assertNotSame('', $iban->title);
        self::assertNotEmpty($iban->sections);

        $legalType = $iban->field('legalType');
        self::assertNotNull($legalType);
        self::assertTrue($legalType->required);
        self::assertTrue($legalType->refreshRequirementsOnChange);
        self::assertSame('select', $legalType->type);
        self::assertTrue($legalType->allows('PRIVATE'));
        self::assertTrue($legalType->allows('BUSINESS'));
        self::assertFalse($legalType->allows('OTHER'));

        self::assertContains('IBAN', $iban->requiredKeys());
        self::assertContains('legalType', $iban->refreshKeys());
        self::assertNull($requirements->ofType('swift_code'));
    }

    public function test_free_text_fields_allow_any_value_and_have_no_allowed_list(): void
    {
        $transport = new FakeTransport([Psr7Factory::response(200, $this->fixture('account_requirements_eur'))]);
        $client = TestClientFactory::make($transport);

        $iban = $client->recipientAccount()->requirements(self::QUOTE_ID)->ofType('iban');
        $field = $iban?->field('IBAN');

        self::assertNotNull($field);
        self::assertNull($field->valuesAllowed);
        self::assertTrue($field->allows('anything'));
    }

    public function test_refresh_posts_currency_type_and_details(): void
    {
        $transport = new FakeTransport([Psr7Factory::response(200, $this->fixture('account_requirements_usd_us'))]);
        $client = TestClientFactory::make($transport);

        $requirements = $client->recipientAccount()->refreshRequirements(
            self::QUOTE_ID,
            new RefreshAccountRequirementsRequest('usd', 'aba', ['address' => ['country' => 'US']]),
        );

        $request = $transport->lastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('/v1/quotes/'.self::QUOTE_ID.'/account-requirements', $request->getUri()->getPath());
        self::assertSame('1', $request->getHeaderLine('Accept-Minor-Version'));
        self::assertSame(
            ['currency' => 'USD', 'type' => 'aba', 'details' => ['address' => ['country' => 'US']]],
            json_decode((string) $request->getBody(), true),
        );
        self::assertNotNull($requirements->ofType('aba')?->field('address.state'));
    }

    public function test_the_state_field_is_absent_before_the_country_is_set(): void
    {
        $transport = new FakeTransport([Psr7Factory::response(200, $this->fixture('account_requirements_usd'))]);
        $client = TestClientFactory::make($transport);

        $aba = $client->recipientAccount()->requirements(self::QUOTE_ID)->ofType('aba');

        self::assertNull($aba?->field('address.state'));
        self::assertContains('address.country', $aba?->refreshKeys() ?? []);
    }

    public function test_refresh_with_no_details_sends_an_empty_json_object(): void
    {
        $transport = new FakeTransport([Psr7Factory::response(200, '[]')]);
        $client = TestClientFactory::make($transport);

        $client->recipientAccount()->refreshRequirements(self::QUOTE_ID, new RefreshAccountRequirementsRequest('EUR', 'iban'));

        self::assertStringContainsString('"details":{}', (string) $transport->lastRequest()->getBody());
    }

    public function test_refresh_sends_the_originator_type_query(): void
    {
        $transport = new FakeTransport([Psr7Factory::response(200, '[]')]);
        $client = TestClientFactory::make($transport);

        $client->recipientAccount()->refreshRequirements(self::QUOTE_ID, new RefreshAccountRequirementsRequest('EUR', 'iban'), 'PRIVATE');

        self::assertSame('originatorLegalEntityType=PRIVATE', $transport->lastRequest()->getUri()->getQuery());
    }

    public function test_rejects_invalid_input(): void
    {
        $client = TestClientFactory::make(new FakeTransport([]));

        $cases = [
            'empty quote id' => fn () => $client->recipientAccount()->requirements(' '),
            'bad entity type' => fn () => $client->recipientAccount()->requirements(self::QUOTE_ID, 'COMPANY'),
            'bad currency' => fn () => new RefreshAccountRequirementsRequest('EURO', 'iban'),
            'empty type' => fn () => new RefreshAccountRequirementsRequest('EUR', ' '),
        ];

        foreach ($cases as $label => $call) {
            try {
                $call();
                self::fail("Expected ValidationException for: {$label}");
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    private function fixture(string $name): string
    {
        return (string) file_get_contents(__DIR__.'/../../../Fixtures/wise/'.$name.'.json');
    }
}
