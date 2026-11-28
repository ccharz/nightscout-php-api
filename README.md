# Nightscout PHP API

> [!WARNING]  
> This package is not ready for production use

## About

This package provides wrapper methods to access a [Nightscout](https://nightscout.github.io/) server.

## Installation

```bash
composer require ccharz/nightscout-php-api
```

## Usage

```php
$api = new \Ccharz\NightscoutPhpApi\NightscoutApi(
    \Symfony\Component\HttpClient\HttpClient::create(),
    'https://your-nightscout.example',
    'your-access-token'
);
```

The access token is sent in the `api-secret` request header and never appears in a URL, so it does not end up in exception messages or server access logs. This needs a Nightscout version that accepts access tokens in the `api-secret` header.

## License

Nightscout PHP API is licensed under [The MIT License (MIT)](LICENSE).

## Acknowledgments

Thanks to the whole nightscout community for making a difficult and life-changing situation a little bit easier!
