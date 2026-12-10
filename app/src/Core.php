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
    public function __construct(private string $version, private string $desktop, private DesktopAccess $access)
    {
    }

    public function handle(Request $request): Response
    {
        $routes = new RouteCollection();
        $routes->add('desktop', new Route('/', methods: ['GET']));
        $routes->add('health', new Route('/health', methods: ['GET']));
        $routes->add('login', new Route('/login', methods: ['GET', 'POST']));
        $routes->add('logout', new Route('/logout', methods: ['POST']));
        $routes->add('workspace', new Route('/api/workspace', methods: ['GET', 'PUT']));
        $routes->add('workspace-export', new Route('/api/workspace/export', methods: ['GET']));
        $routes->add('workspace-import', new Route('/api/workspace/import', methods: ['POST']));
        $routes->add('frame', new Route('/api/frame', methods: ['GET']));
        $routes->add('frame-consent', new Route('/api/workspace/frame', methods: ['POST']));
        $routes->add('table', new Route('/api/table', methods: ['GET']));
        $matcher = new UrlMatcher($routes, (new RequestContext())->fromRequest($request));

        try {
            $route = $matcher->match($request->getPathInfo())['_route'];
        } catch (MethodNotAllowedException $error) {
            return $this->access->routingError($request, 'error.method_not_allowed', 405, ['Allow' => implode(', ', $error->getAllowedMethods())]);
        } catch (ResourceNotFoundException) {
            return $this->access->routingError($request, 'error.not_found', 404);
        }

        return $route === 'health'
            ? new JsonResponse(['status' => 'ok', 'version' => $this->version])
            : $this->access->handle($request, $route, $this->desktop);
    }
}
