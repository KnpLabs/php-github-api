<?php

namespace Github\HttpClient\Plugin;

use Github\AuthMethod;
use Github\Exception\RuntimeException;
use Http\Client\Common\Plugin;
use Http\Promise\Promise;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\UriInterface;

/**
 * Add authentication to the request.
 *
 * @author Tobias Nyholm <tobias.nyholm@gmail.com>
 */
final class Authentication implements Plugin
{
    /**
     * @var string
     */
    private $tokenOrLogin;

    /**
     * @var string|null
     */
    private $password;

    /**
     * @var string|null
     */
    private $method;

    /**
     * @var UriInterface[]|null
     */
    private $urls;

    /**
     * @param string              $tokenOrLogin GitHub private token/username/client ID
     * @param string|null         $password     GitHub password/secret (optionally can contain $method)
     * @param string|null         $method       One of the AUTH_* class constants
     * @param UriInterface[]|null $urls         URLs of the origins to authenticate, or null for all
     */
    public function __construct(string $tokenOrLogin, ?string $password, ?string $method, ?array $urls = null)
    {
        $this->tokenOrLogin = $tokenOrLogin;
        $this->password = $password;
        $this->method = $method;
        $this->urls = $urls;
    }

    /**
     * @return Promise
     */
    public function handleRequest(RequestInterface $request, callable $next, callable $first): Promise
    {
        $header = $this->getAuthorizationHeader();

        if ($this->isAuthenticated($request->getUri())) {
            $request = $request->withHeader('Authorization', $header);
        } elseif ($request->getHeaderLine('Authorization') === $header) {
            // a redirected request already carries it
            $request = $request->withoutHeader('Authorization');
        }

        return $next($request);
    }

    private function isAuthenticated(UriInterface $uri): bool
    {
        if (null === $this->urls) {
            return true;
        }

        foreach ($this->urls as $url) {
            if ($uri->getScheme() === $url->getScheme() && $uri->getHost() === $url->getHost() && $uri->getPort() === $url->getPort()) {
                return true;
            }
        }

        return false;
    }

    private function getAuthorizationHeader(): string
    {
        switch ($this->method) {
            case AuthMethod::CLIENT_ID:
                return sprintf('Basic %s', base64_encode($this->tokenOrLogin.':'.$this->password));
            case AuthMethod::ACCESS_TOKEN:
                return sprintf('token %s', $this->tokenOrLogin);
            case AuthMethod::JWT:
                return sprintf('Bearer %s', $this->tokenOrLogin);
            default:
                throw new RuntimeException(sprintf('%s not yet implemented', $this->method));
        }
    }
}
