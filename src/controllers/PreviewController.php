<?php

declare(strict_types=1);

namespace parallelogram\seo\controllers;

use Craft;
use craft\errors\SiteNotFoundException;
use craft\web\Controller;
use parallelogram\seo\craft\FieldPreview;
use parallelogram\seo\craft\PreviewElements;
use parallelogram\seo\meta\Preview;
use parallelogram\seo\Plugin;
use yii\base\InvalidConfigException;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\Response;

use function assert;

/**
 * The SEO field's live preview: the page's meta as it will be output, for
 * the element and form values the field posts.
 *
 * @internal
 */
final class PreviewController extends Controller
{
    /**
     * @throws BadRequestHttpException When the post names no element, or one that doesn't exist.
     * @throws ForbiddenHttpException When the user can't view the element, or this isn't a CP request.
     * @throws InvalidConfigException When the element or its profile can't be read.
     * @throws MethodNotAllowedHttpException When the request isn't a POST.
     * @throws SiteNotFoundException When the element's site doesn't exist.
     */
    public function actionIndex(): Response
    {
        $this->requirePostRequest();
        $this->requireCpRequest();

        $element = PreviewElements::from($this->request) ?? throw new BadRequestHttpException('No such element.');

        if (! Craft::$app->getElements()->canView($element)) {
            throw new ForbiddenHttpException('You can’t view this element.');
        }

        $plugin = $this->module;
        assert($plugin instanceof Plugin, description: 'This controller belongs to the plugin.');
        $settings = $plugin->getSettings();

        return $this->asJson(Preview::of(
            FieldPreview::meta($element, $plugin->seo(), $settings),
            $settings->titleLimit,
            $settings->descriptionLimit,
        ));
    }
}
