<?php

use App\Http\Middleware\Peran;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
        $middleware->alias(['peran' => Peran::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Form dikirim setelah sesi habis (token CSRF kedaluwarsa): kembali ke form dengan pesan, bukan halaman 419.
        // (Laravel mengubah TokenMismatchException menjadi HttpException 419 sebelum dirender.)
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            return redirect()->back()->withInput($request->except(['password', 'password2', '_token']))
                ->withErrors(['pesan' => 'Sesi Anda sudah habis. Silakan coba lagi.']);
        });
    })->create();
