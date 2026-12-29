<?php

declare(strict_types=1);

namespace Tests\Rules\Data\UndefinedRouteNames;

use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Uri;
use Tests\Rules\Data\UndefinedRouteNames\Concerns\RedirectsToEmployees;

enum RouteName: string
{
    case Typo  = 'employees.indx';
    case Index = 'employees.index';
}

class EmployeeController
{
    use RedirectsToEmployees;

    private const TYPO = 'employees.indx';

    public function undefined(UrlGenerator $url, Redirector $redirector): void
    {
        route('employees.indx');
        to_route('employees.indx');
        url()->route('employees.indx');
        redirect()->route('employees.indx');
        response()->redirectToRoute('employees.indx');
        $url->signedRoute('employees.indx');
        $url->temporarySignedRoute('employees.indx', 60);
        $redirector->signedRoute('employees.indx');
        URL::route('employees.indx');
        Redirect::route('employees.indx');
        Response::redirectToRoute('employees.indx');
        Uri::route('employees.indx');
        route(parameters: [], name: 'employees.indx');
        Redirect::temporarySignedRoute(expiration: 60, route: 'employees.indx');
        route(self::TYPO);
        route('employees.' . 'indx');
        route(RouteName::Typo);
        [route('employees.new'), route('employees.lst')];
    }

    public function notReported(Request $request, string $name, RouteName $routeName, bool $isNew): void
    {
        route('employees.index');
        route(RouteName::Index);

        route($name);
        route($routeName);
        route("employees.{$name}");
        route($isNew ? 'employees.new' : 'employees.indx');
        array_map(route(...), [$name]);
        url()->route();

        $request->route('employee');
        $request->routeIs('employees.*');

        Route::has('login') ? route('login') : null;

        if (! app('router')->has('register')) {
            return;
        }

        array_map(static fn (int $id): string => route('register', $id), [1]);
    }
}

class DepartmentController
{
    use RedirectsToEmployees;
}
