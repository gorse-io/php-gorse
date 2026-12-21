# php-gorse

PHP SDK for Gorse recommender system.

[![CI](https://github.com/gorse-io/php-gorse/actions/workflows/ci.yml/badge.svg)](https://github.com/gorse-io/php-gorse/actions/workflows/ci.yml)
[![Packagist Version](https://img.shields.io/packagist/v/gorse/php-gorse)](https://packagist.org/packages/gorse/php-gorse)
[![Packagist Downloads](https://img.shields.io/packagist/dt/gorse/php-gorse)](https://packagist.org/packages/gorse/php-gorse)

## Install

Install via composer:

```bash
composer require gorse/php-gorse
```

## Usage

Create a Gorse client:

```php
$client = new Gorse("http://127.0.0.1:8088/", "api_key");
```

Insert users:

```php
$user = new User("100", ["gender" => "M", "age" => "25"], "my_comment");
$rowsAffected = $client->insertUser($user);
```

Insert multiple users at once:

```php
$users = [
    new User("100", ["gender" => "M", "age" => "25"], "user1"),
    new User("101", ["gender" => "F", "age" => "30"], "user2"),
    new User("102", ["gender" => "M", "age" => "28"], "user3"),
];
$rowsAffected = $client->insertUsers($users);
```

Insert items:

```php
$item = new Item(
    "2000", 
    true, 
    ["Comedy", "Animation"], 
    "2022-11-20T13:55:27Z", 
    ["embedding" => [0.1, 0.2, 0.3]], 
    "Minions (2015)"
);
$rowsAffected = $client->insertItem($item);
```

Insert multiple items at once:

```php
$items = [
    new Item(
        "2000",
        false,
        ["Comedy", "Animation"],
        "2022-11-20T13:55:27Z",
        ["comedy", "movie"],
        "Minions (2015)"
    ),
    new Item(
        "2001",
        false,
        ["Action", "Adventure"],
        "2022-11-21T13:55:27Z",
        ["action", "movie"],
        "The Matrix (1999)"
    ),
];
$rowsAffected = $client->insertItems($items);
```

Insert feedback:

```php
$feedback = [
    new Feedback("read", "100", "2000", "2022-11-20T13:55:27Z", 1.0, ["device" => "smartphone"]),
    new Feedback("read", "100", "2001", "2022-11-20T13:55:27Z", 1.0),
];
$rowsAffected = $client->insertFeedback($feedback);
```

Get recommendations:

```php
$items = $client->getRecommend('100', 10);
```
