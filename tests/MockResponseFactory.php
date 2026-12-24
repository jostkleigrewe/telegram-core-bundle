<?php

declare(strict_types=1);

namespace Jostkleigrewe\TelegramCoreBundle\Tests;

use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * DE: Merkt sich die angefragten Adressen und antwortet wie die Bot-Schnittstelle bei Erfolg.
 * EN: Records the requested URLs and answers like the bot API does on success.
 */
final class MockResponseFactory
{
    /** @var list<string> */
    public array $requestedUrls = [];

    public function __invoke(string $method, string $url): MockResponse
    {
        $this->requestedUrls[] = $url;

        return new MockResponse('{"ok":true}');
    }
}
