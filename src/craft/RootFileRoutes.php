<?php

declare(strict_types=1);

namespace parallelogram\seo\craft;

use Closure;
use craft\events\RegisterUrlRulesEvent;
use craft\web\UrlManager;
use yii\base\Event;

use function preg_quote;

/**
 * Routes each root file's path on every site to the plugin, passing the
 * path along, for whatever files project config defines when the request is
 * parsed. A physical file at the same path in the web root wins, since the
 * web server serves it before PHP runs.
 *
 * @internal
 */
final readonly class RootFileRoutes
{
    public const string ROUTE = 'p-seo/root-files/serve';

    /**
     * @param Closure(): RootFileConfig $config
     */
    public function __construct(
        private Closure $config,
    ) {}

    public function register(): void
    {
        Event::on(UrlManager::class, UrlManager::EVENT_REGISTER_SITE_URL_RULES, [$this, 'rules']);
    }

    public function rules(RegisterUrlRulesEvent $event): void
    {
        foreach (($this->config)()->all()->files as $file) {
            $event->rules['<path:' . preg_quote($file->path, delimiter: '#') . '>'] = self::ROUTE;
        }
    }
}
