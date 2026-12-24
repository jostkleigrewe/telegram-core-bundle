<?php

declare(strict_types=1);

namespace Jostkleigrewe\TelegramCoreBundle\Tests\Integration;

use Jostkleigrewe\TelegramCoreBundle\ChatCommand\ChatCommandCollection;
use Jostkleigrewe\TelegramCoreBundle\Command\DebugChatCommandsCommand;
use Jostkleigrewe\TelegramCoreBundle\Manager\TelegramCoreManager;
use Jostkleigrewe\TelegramCoreBundle\Service\TelegramWebhookService;
use Jostkleigrewe\TelegramCoreBundle\Tests\MockResponseFactory;
use Jostkleigrewe\TelegramCoreBundle\Tests\TestKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Filesystem\Filesystem;

final class BundleTest extends KernelTestCase
{
    public function testKernelBootsAndServicesAreCreatedWithoutDeprecation(): void
    {
        $deprecations = [];
        set_error_handler(static function (int $type, string $message) use (&$deprecations): bool {
            $deprecations[] = $message;

            return true;
        }, \E_DEPRECATED | \E_USER_DEPRECATED);

        try {
            // DE: Ohne Cache, damit der Container wirklich neu gebaut wird. EN: No cache, so the container is really rebuilt.
            (new Filesystem())->remove(self::createKernel()->getCacheDir());
            $container = self::bootKernel()->getContainer();

            self::assertInstanceOf(TelegramCoreManager::class, $container->get(TelegramCoreManager::class));
            self::assertInstanceOf(DebugChatCommandsCommand::class, $container->get(DebugChatCommandsCommand::class));
            self::assertCount(4, iterator_to_array($container->get(ChatCommandCollection::class)->yieldHandlers()));
        } finally {
            restore_error_handler();
        }

        self::assertSame([], $deprecations);
    }

    public function testIncomingMessageGetsTheDefaultAnswer(): void
    {
        $answer = $this->answer('Hallo');

        self::assertSame('Fallback', $answer['message']);
        self::assertSame(200, $answer['statusCode']);
        self::assertSame('Hallo', $answer['updateRequest']['message']['text']);
        self::assertSame(1, $answer['updateRequest']['message']['chat']['id']);
        self::assertSame([], self::getContainer()->get(MockResponseFactory::class)->requestedUrls);
    }

    public function testChatCommandAnswersThroughTheScopedClient(): void
    {
        self::assertSame('List of commands created', $this->answer('/commands')['message']);
        self::assertSame(['https://telegram.example/bot/sendMessage'], self::getContainer()->get(MockResponseFactory::class)->requestedUrls);
    }

    public function testMissingApiKeyIsReportedOnStart(): void
    {
        $kernel = new TestKernel('missing_api_key', true, []);
        (new Filesystem())->remove($kernel->getCacheDir());

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('"apikey"');

        $kernel->boot();
    }

    /**
     * @return array<string, mixed>
     */
    private function answer(string $text): array
    {
        $service = self::bootKernel()->getContainer()->get(TelegramWebhookService::class);
        $request = $service->createUpdateRequestByJsonString(json_encode([
            'update_id' => 1,
            'message' => [
                'message_id' => 1,
                'date' => 1700000000,
                'text' => $text,
                'chat' => ['id' => 1, 'type' => 'private', 'first_name' => 'Test'],
                'from' => ['id' => 1, 'is_bot' => false, 'first_name' => 'Test'],
            ],
        ], \JSON_THROW_ON_ERROR));

        return json_decode((string) $service->getResponseByUpdateRequest($request)->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
