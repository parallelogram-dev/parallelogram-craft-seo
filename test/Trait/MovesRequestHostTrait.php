<?php

declare(strict_types=1);

namespace parallelogram\seo\test\Trait;

use Craft;
use craft\errors\SiteNotFoundException;
use craft\web\Request;
use PHPUnit\Framework\Assert;

/**
 * For tests that serve the primary site from different hosts and schemes:
 * points its base URL at `@web`, moves the request (and `@web`) between
 * origins with {@see visit()}, and puts everything back.
 *
 * Call {@see setUpRequestHost()} from setUp() and
 * {@see tearDownRequestHost()} from tearDown().
 *
 * @internal
 */
trait MovesRequestHostTrait
{
    private string $originalBaseUrl = '';

    private string $originalHostInfo = '';

    private string $originalWeb = '';

    protected static function visit(string $origin): void
    {
        self::request()->setHostInfo($origin);
        Craft::setAlias('@web', $origin);
    }

    private static function request(): Request
    {
        $request = Craft::$app->getRequest();

        return $request instanceof Request ? $request : Assert::fail('The Craft suite runs web requests.');
    }

    /**
     * @throws SiteNotFoundException
     */
    protected function setUpRequestHost(): void
    {
        $site                   = Craft::$app->getSites()->getPrimarySite();
        $this->originalHostInfo = self::request()->getHostInfo() ?? '';
        $this->originalWeb      = Craft::getAlias('@web');
        $this->originalBaseUrl  = (string) $site->getBaseUrl(parse: false);
        $site->setBaseUrl('@web');
    }

    /**
     * @throws SiteNotFoundException
     */
    protected function tearDownRequestHost(): void
    {
        Craft::$app->getSites()->getPrimarySite()->setBaseUrl($this->originalBaseUrl);
        self::request()->setHostInfo($this->originalHostInfo);
        Craft::setAlias('@web', $this->originalWeb);
    }
}
