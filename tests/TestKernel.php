<?php

declare(strict_types=1);

namespace Jostkleigrewe\TelegramCoreBundle\Tests;

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Jostkleigrewe\TelegramCoreBundle\JostkleigreweTelegramCoreBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel;

/**
 * DE: Kleinste Anwendung mit diesem Bundle; HTTP-Client und Datenbank arbeiten im Speicher.
 * EN: Smallest application using this bundle; HTTP client and database work in memory.
 */
final class TestKernel extends Kernel
{
    /**
     * @param array<string, mixed> $bundleConfig
     */
    public function __construct(string $environment, bool $debug, private readonly array $bundleConfig = ['apikey' => 'test-token'])
    {
        parent::__construct($environment, $debug);
    }

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new DoctrineBundle();
        yield new JostkleigreweTelegramCoreBundle();
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load(function (ContainerBuilder $container): void {
            $container->loadFromExtension('framework', [
                'secret' => 'test-secret',
                'test' => true,
                'http_method_override' => false,
                'handle_all_throwables' => true,
                'php_errors' => ['log' => false],
                'property_info' => ['with_constructor_extractor' => true],
                'serializer' => true,
                'http_client' => [
                    'mock_response_factory' => MockResponseFactory::class,
                    'scoped_clients' => [
                        'telegram_client' => ['base_uri' => 'https://telegram.example/bot/'],
                    ],
                ],
            ]);
            $container->loadFromExtension('doctrine', [
                'dbal' => ['driver' => 'pdo_sqlite', 'memory' => true],
                'orm' => [],
            ]);
            $container->loadFromExtension('jostkleigrewe_telegram_core', $this->bundleConfig);
            $container->register(MockResponseFactory::class)->setPublic(true);
        });
    }

    /**
     * DE: Nicht das Repo selbst, sonst legt Symfony dort erzeugte Konfigurationsdateien ab.
     * EN: Not the repository itself, otherwise Symfony writes generated config files into it.
     */
    public function getProjectDir(): string
    {
        return \dirname(__DIR__).'/var/test';
    }

    public function getCacheDir(): string
    {
        return $this->getProjectDir().'/cache/'.$this->environment;
    }

    public function getLogDir(): string
    {
        return $this->getProjectDir().'/log';
    }
}
