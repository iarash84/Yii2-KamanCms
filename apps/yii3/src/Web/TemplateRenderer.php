<?php

declare(strict_types=1);

namespace Kaman\Yii3\Web;

use Yiisoft\Aliases\Aliases;
use Yiisoft\Yii\View\Renderer\LayoutParametersInjectionInterface;
use Yiisoft\View\WebView;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

final class TemplateRenderer
{
    private readonly WebViewRenderer $renderer;

    public function __construct(
        ResponseFactoryInterface $responseFactory,
        StreamFactoryInterface $streamFactory,
        string $viewPath,
    ) {
        $this->renderer = new WebViewRenderer(
            $responseFactory,
            $streamFactory,
            new Aliases(),
            new WebView($viewPath),
            $viewPath,
            'layout.php',
        );
    }

    public function renderPartial(string $view, array $parameters, string $locale): string
    {
        return $this->renderer->withLocale($locale)->renderPartialAsString($view, $parameters);
    }

    public function render(string $view, array $parameters, string $locale): string
    {
        $layoutParameters = array_intersect_key(
            $parameters,
            array_flip([
                'layout', 'language', 'direction', 'pageTitle', 'metaDescription', 'robots',
                'heading', 'languageUrls', 'canonicalUrl', 'metaKeywords', 'ogTitle',
                'ogDescription', 'ogType',
            ]),
        );
        $renderer = $this->renderer
            ->withLocale($locale)
            ->withAddedInjections(new class ($layoutParameters) implements LayoutParametersInjectionInterface {
                public function __construct(private readonly array $parameters)
                {
                }

                public function getLayoutParameters(): array
                {
                    return $this->parameters;
                }
            });

        return $renderer->renderAsString($view, $parameters);
    }
}
