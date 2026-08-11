# Laravel URL Security

[![Latest Version on Packagist](https://img.shields.io/packagist/v/tuetamsuphu/laravel-url-security.svg)](https://packagist.org/packages/tuetamsuphu/laravel-url-security)
[![PHP Version](https://img.shields.io/badge/php-%5E8.2-777BB4.svg)](https://www.php.net/)
[![Laravel](https://img.shields.io/badge/Laravel-11%20%7C%2012-FF2D20.svg)](https://laravel.com/)
[![License](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

Automatic URL encoding, decoding, and HMAC signature protection for Laravel route parameters and query strings.

**Laravel URL Security** automatically encodes numeric URL parameters using [Sqids](https://sqids.org/), adds an HMAC signature to protect against tampering, and decodes the values automatically when the request reaches your Laravel application.

> This package provides URL encoding and integrity protection. It is **not a replacement for encryption** and should not be used to protect confidential data.

## Features

* 🔐 **Sqids Encoding** — Encode numeric IDs into short, URL-friendly values
* 🛡️ **HMAC Signature** — Detect modification of encoded URL parameters
* ⚡ **Automatic Encoding** — Encode supported numeric route and query parameters automatically
* 🔓 **Automatic Decoding** — Decode protected parameters before your controller runs
* 🎯 **Route Filtering** — Exclude specific routes from URL processing
* 🔎 **Query Ignore** — Ignore selected parameters
* 🔗 **Safe Query Parameters** — Prevent URL/text values from being decoded accidentally
* 🔢 **Non-negative Integers** — Process non-negative numeric values while preserving negative values
* 🚀 **Laravel URL Generator Integration** — Works with Laravel's standard `route()` helper
* 📦 **Laravel Package Discovery** — No manual service provider registration required

## Requirements

* PHP `^8.2`
* Laravel `11.x` or `12.x`
* [Sqids](https://github.com/sqids/sqids-php) `^0.5`

## Installation

Install the package via Composer:

```bash
composer require tuetamsuphu/laravel-url-security
```

Laravel automatically discovers the package service provider.

No manual registration is required.

## Publish Configuration

Publish the configuration file:

```bash
php artisan vendor:publish --tag="url-security-config"
```

This creates:

```text
config/url-security.php
```

After publishing, you can customize the package configuration for your application.

---

# How It Works

Laravel URL Security combines two mechanisms:

1. **Sqids** encodes supported numeric values.
2. **HMAC-SHA256** generates a signature for the encoded value.

A protected parameter has the following conceptual structure:

```text
encoded-value~signature
```

For example:

```text
xxxxxxxx~abcdefghij
```

Where:

* `xxxxxxxx` is the Sqids encoded value
* `~` is the configured separator
* `abcdefghij` is the HMAC signature

When a request arrives, the package:

1. Reads the route or query parameter.
2. Detects the encoded value and signature.
3. Verifies the HMAC signature.
4. Decodes the Sqids value.
5. Replaces the encoded value with the original numeric value.
6. Passes the request to your application.

If the signature is invalid, the request is rejected with HTTP `404`.

---

# Route Parameters

Suppose you have the following route:

```php
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/users/{user}', [UserController::class, 'show'])
    ->name('users.show');
```

Generate the URL normally:

```php
$url = route('users.show', ['user' => 123]);
```

Without URL Security:

```text
/users/123
```

With URL Security enabled, the parameter is automatically encoded and signed:

```text
/users/{encoded-value}~{signature}
```

For example:

```text
/users/xxxxxxxx~abcdefghij
```

The exact encoded value depends on your Sqids configuration.

You do not need to manually encode the ID.

## Controller

Your controller continues to work with the original numeric value:

```php
public function show($user)
{
    // $user contains the decoded numeric ID.
}
```

The package decodes route parameters before Laravel's model binding is processed.

This allows existing routes and controllers to continue using normal numeric IDs.

---

# Positional Route Parameters

The package also supports positional parameters.

For example:

```php
route('users.show', 123);
```

and:

```php
route('users.show', [$id]);
```

The package normalizes positional parameters to the actual parameter names defined by the route before generating the HMAC signature.

For example:

```php
Route::get('/users/{user}', ...);
```

The value:

```php
123
```

is treated as:

```php
[
    'user' => 123,
]
```

before it is encoded and signed.

---

# HMAC Signature

Each encoded parameter is protected with an HMAC signature.

The signature is generated from:

```text
parameter-name:encoded-value
```

using:

```text
HMAC-SHA256
```

The package then uses the configured signature length.

For example:

```text
user:xxxxxxxx
```

may produce:

```text
abcdefghij
```

The final protected parameter becomes:

```text
xxxxxxxx~abcdefghij
```

The separator can be configured:

```php
'separator' => '~',
```

## Tamper Protection

Suppose the original URL contains:

```text
/users/xxxxxxxx~abcdefghij
```

If somebody changes the encoded value:

```text
/users/yyyyyyyy~abcdefghij
```

the original signature no longer matches the new value.

The package detects the invalid signature and rejects the request.

This protects the integrity of the encoded parameter against simple URL manipulation.

---

# Sqids

This package uses the [`sqids/sqids`](https://github.com/sqids/sqids-php) library.

Numeric values are encoded using Sqids and decoded back to integers when the request is received.

For example, conceptually:

```text
123
```

becomes:

```text
xxxxxxxx
```

and is later decoded back to:

```text
123
```

The exact encoded value depends on the configured Sqids alphabet and minimum length.

## Supported Values

The package automatically processes numeric values that are:

* numeric
* non-negative

For example:

```text
123
456
789
```

Negative values are intentionally left unchanged:

```text
-1
-10
```

This allows applications to use negative values as special application-level values without automatically encoding them.

---

# Query Parameters

The package can also process query string parameters.

For example:

```text
/users/xxxxxxxx?page=2&sort=name
```

Some query parameters normally should not be encoded or decoded.

You can configure them with the `ignore` option:

```php
'ignore' => [
    'page',
    'sort',
    'search',
    'q',
    'slug',
    'locale',
    'token',
],
```

These parameter names are ignored during URL parameter processing.

You can customize the list:

```php
'ignore' => [
    'page',
    'sort',
    'search',
    'filter',
],
```

---

# Safe Query Parameters

Some query parameters contain complete URLs or arbitrary text.

For example:

```text
?return_url=https://example.com/users/123
```

These values should not be interpreted as encoded URL parameters.

The package provides `skip_query_keys` for this purpose:

```php
'skip_query_keys' => [
    'return_url',
    'redirect_to',
    'callback_url',
    'next',
],
```

These parameters are excluded from the decoding process.

You can add your own keys:

```php
'skip_query_keys' => [
    'return_url',
    'redirect_to',
    'callback_url',
    'next',
    'continue_url',
],
```

This is useful for parameters containing:

* return URLs
* redirect destinations
* callback URLs
* arbitrary URL/text values

---

# Route Filtering

Specific routes can be excluded from URL processing.

Configure:

```php
'except_routes' => [
    '*.index',
    '*.create',
],
```

Route names support wildcard matching.

For example:

```text
users.index
users.create
products.index
products.create
```

match:

```php
'*.index'
'*.create'
```

You can also exclude an entire route group:

```php
'except_routes' => [
    'admin.*',
],
```

Or combine multiple patterns:

```php
'except_routes' => [
    '*.index',
    '*.create',
    'admin.*',
    'api.public.*',
],
```

Excluded routes are skipped for both encoding and decoding.

---

# Middleware

The package automatically registers its middleware for the configured Laravel middleware groups.

By default:

```php
'middleware_groups' => [
    'web',
    'api',
],
```

The package registers its decoding middleware at the beginning of these groups.

This ensures that encoded route parameters are decoded before Laravel's model binding processes them.

In normal usage, you do not need to manually add the middleware to every route.

## Custom Middleware Groups

To process only `web` routes:

```php
'middleware_groups' => [
    'web',
],
```

To process both `web` and `api` routes:

```php
'middleware_groups' => [
    'web',
    'api',
],
```

---

# Configuration

The default configuration is:

```php
return [
    'enabled' => env('URL_SECURITY_ENABLED', true),

    'separator' => '~',

    'key' => env('URL_SECURITY_KEY', env('APP_KEY')),

    'signature_length' => env('URL_SECURITY_SIGNATURE_LENGTH', 10),

    'sqids' => [
        'alphabet'   => env('URL_SECURITY_ALPHABET'),
        'min_length' => env('URL_SECURITY_MIN_LENGTH', 8),
    ],

    'ignore' => [
        'page',
        'sort',
        'search',
        'q',
        'slug',
        'locale',
        'token',
    ],

    'middleware_groups' => [
        'web',
        'api',
    ],

    'except_routes' => [
        '*.index',
        '*.create',
    ],

    'skip_query_keys' => [
        'return_url',
        'redirect_to',
        'callback_url',
        'next',
    ],
];
```

## Configuration Reference

| Option              | Description                                   | Default                           |
| ------------------- | --------------------------------------------- | --------------------------------- |
| `enabled`           | Enable or disable URL Security                | `true`                            |
| `separator`         | Separator between encoded value and signature | `~`                               |
| `key`               | HMAC secret key                               | `APP_KEY`                         |
| `signature_length`  | HMAC signature length                         | `10`                              |
| `sqids.alphabet`    | Custom Sqids alphabet                         | Package default                   |
| `sqids.min_length`  | Minimum Sqids encoded length                  | `8`                               |
| `ignore`            | Parameter names ignored during processing     | `page`, `sort`, etc.              |
| `middleware_groups` | Laravel middleware groups to process          | `web`, `api`                      |
| `except_routes`     | Route patterns excluded from processing       | `*.index`, `*.create`             |
| `skip_query_keys`   | Query keys excluded from decoding             | `return_url`, `redirect_to`, etc. |

---

# Environment Variables

You can configure the package through `.env`.

```env
URL_SECURITY_ENABLED=true
URL_SECURITY_KEY=your-secret-key
URL_SECURITY_SIGNATURE_LENGTH=10
URL_SECURITY_ALPHABET=
URL_SECURITY_MIN_LENGTH=8
```

## Enable / Disable

Enabled by default:

```env
URL_SECURITY_ENABLED=true
```

Disable URL Security:

```env
URL_SECURITY_ENABLED=false
```

When disabled, URL parameters are left unchanged.

## Security Key

Set a dedicated key:

```env
URL_SECURITY_KEY=your-secret-key
```

If `URL_SECURITY_KEY` is not configured, the package uses Laravel's `APP_KEY`.

Keep the key secret.

## Signature Length

The default signature length is `10`:

```env
URL_SECURITY_SIGNATURE_LENGTH=10
```

## Sqids Minimum Length

The default minimum encoded length is `8`:

```env
URL_SECURITY_MIN_LENGTH=8
```

## Custom Sqids Alphabet

You can configure a custom alphabet:

```env
URL_SECURITY_ALPHABET=abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890
```

If no alphabet is configured, the package uses its built-in default alphabet.

---

# Complete Example

## Route

```php
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/users/{user}', [UserController::class, 'show'])
    ->name('users.show');
```

## Generate the URL

Use Laravel's standard `route()` helper:

```php
$url = route('users.show', [
    'user' => 123,
]);
```

The package automatically encodes and signs the numeric parameter.

Conceptually:

```text
/users/{sqids-value}~{hmac-signature}
```

## Request

When the URL is requested, Laravel URL Security automatically:

```text
encoded value
      ↓
HMAC verification
      ↓
Sqids decoding
      ↓
original numeric ID
      ↓
controller
```

## Controller

```php
public function show($user)
{
    // Original numeric ID is available here.
}
```

No special decoding code is required.

---

# Security Considerations

## Sqids Is Not Encryption

Sqids is an encoding mechanism, not cryptographic encryption.

For example:

```text
123
```

may become:

```text
xxxxxxxx
```

This makes sequential numeric IDs less obvious in URLs, but it does not provide confidentiality.

**Do not use this package to protect sensitive or confidential data.**

If data must remain secret, use proper application-level encryption.

## HMAC Provides Integrity Protection

The HMAC signature is designed to detect modifications to encoded URL values.

Without the correct secret key, changing the encoded value will result in an invalid signature.

Keep your key private:

```env
URL_SECURITY_KEY=your-secret-key
```

or rely on Laravel's:

```env
APP_KEY
```

Never commit real secrets to Git.

---

# Third-Party Software

This package uses the following open-source software:

* [Laravel](https://laravel.com/) — Laravel Framework
* [Sqids](https://github.com/sqids/sqids-php) — Short ID encoding

These dependencies are installed separately through Composer and are not bundled with this package.

Please refer to the respective projects for their licenses and terms.

This package is not affiliated with, endorsed by, or sponsored by Laravel or Sqids.

---

# License

This package is open-sourced software licensed under the [MIT License](LICENSE).

See the [`LICENSE`](LICENSE) file for the full license text.

# Author

**TueTamSuPhu**

Package:

```text
tuetamsuphu/laravel-url-security
```

## Contributing

Contributions, bug reports, and feature requests are welcome.

Please open an issue or pull request on the GitHub repository.

## Disclaimer

Laravel URL Security is provided as open-source software and is intended to provide URL parameter encoding and integrity protection.

It should not be considered a substitute for authentication, authorization, encryption, or other application-level security controls.

