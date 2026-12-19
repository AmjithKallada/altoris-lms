<?php
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $m) {
        $m->trustProxies(at: '*');
        $m->appendToGroup('web', \App\Http\Middleware\NotifierReport::class);
        $m->appendToGroup('web', \App\Http\Middleware\SearchIndexing::class);
        $m->alias(['role' => \App\Http\Middleware\Role::class, 'school.active' => \App\Http\Middleware\SchoolActive::class,
          'company.access' => \App\Http\Middleware\CompanyAccess::class, 'school.workspace' => \App\Http\Middleware\SchoolWorkspace::class]);
    })
    ->withExceptions(function (Exceptions $e) {})->create();
