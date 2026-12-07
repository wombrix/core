<?php

declare(strict_types=1);

namespace WomBrix;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Exception\MethodNotAllowedException;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

final readonly class Core
{
    public function __construct(private string $version, private string $desktop)
    {
    }

    public function handle(Request $request): Response
    {
        $routes = new RouteCollection();
        $routes->add('desktop', new Route('/', methods: ['GET']));
        $routes->add('health', new Route('/health', methods: ['GET']));
        $matcher = new UrlMatcher($routes, (new RequestContext())->fromRequest($request));

        try {
            $route = $matcher->match($request->getPathInfo())['_route'];
        } catch (MethodNotAllowedException $error) {
            return new Response('', 405, ['Allow' => implode(', ', $error->getAllowedMethods())]);
        } catch (ResourceNotFoundException) {
            return new Response('', 404);
        }

        return $route === 'desktop'
            ? new Response($this->desktop)
            : new JsonResponse(['status' => 'ok', 'version' => $this->version]);
    }
}
