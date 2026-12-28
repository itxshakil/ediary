# [Ediary](https://ediary.shakiltech.com)

This is an Ediary app, powered by Laravel, Blade, Vite, and modern PHP. Its main functionality is saving your diary in encrypted form. We respect your privacy and avoid asking for unneeded personal information.

It works without internet as well, Thanks to serviceworker.

## Table of contents

-   [Features](#features)
-   [Technologies used](#technologies-used)
-   [Deploying](#deploying)
-   [Contributing](#contributing)
-   [Code of Conduct](#code-of-conduct)
-   [Security Vulnerabilities](#security-vulnerabilities)
-   [License](#license)

## Features

-   Save your diary entry in encrypted form
-   Work offline, thanks to service worker
-   Privacy friendly
-   Minimal design

## Technologies Used

-   Laravel 13.x
-   PHP 8.4
-   Blade + Vite frontend

## Deploying

A push to `main` goes live by itself, and the server then runs Composer.
When Composer finishes, `php artisan app:deploy` clears the caches, runs new migrations and caches again.
It does nothing on other machines.

New code is live a few seconds before its migrations run, so a migration should only add things.
Remove a column or table in a later push, once no code uses it, and back up the database first.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Ediary, please send an e-mail to Shakil Alam via [itxshakil@gmail.com](mailto:itxshakil@gmail.com). All security vulnerabilities will be promptly addressed.

## License

The Ediary is open-sourced webapp licensed under the [MIT license](https://opensource.org/licenses/MIT).
