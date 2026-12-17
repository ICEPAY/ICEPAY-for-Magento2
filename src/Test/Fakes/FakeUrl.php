<?php

declare(strict_types=1);

namespace Icepay\Payment\Test\Fakes;

use Magento\Framework\UrlInterface;

final class FakeUrl implements UrlInterface
{
    private const BASE_URL = 'https://shop.test/';

    public function getUseSession()
    {
        return false;
    }

    public function getBaseUrl($params = [])
    {
        return self::BASE_URL;
    }

    public function getCurrentUrl()
    {
        return self::BASE_URL;
    }

    public function getRouteUrl($routePath = null, $routeParams = null)
    {
        return $this->getUrl($routePath, $routeParams);
    }

    public function addSessionParam()
    {
        return $this;
    }

    public function addQueryParams(array $data)
    {
        return $this;
    }

    public function setQueryParam($key, $data)
    {
        return $this;
    }

    public function getUrl($routePath = null, $routeParams = null)
    {
        $params = array_filter(
            $routeParams ?? [],
            static fn (string $name): bool => str_starts_with($name, '_') === false,
            ARRAY_FILTER_USE_KEY
        );

        return self::BASE_URL . $routePath . ($params === [] ? '' : '?' . http_build_query($params));
    }

    public function escape($value)
    {
        return $value;
    }

    public function getDirectUrl($url, $params = [])
    {
        return self::BASE_URL . $url;
    }

    public function sessionUrlVar($html)
    {
        return $html;
    }

    public function isOwnOriginUrl()
    {
        return true;
    }

    public function getRedirectUrl($url)
    {
        return $url;
    }

    public function setScope($params)
    {
        return $this;
    }
}
