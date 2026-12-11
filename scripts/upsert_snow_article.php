<?php

declare(strict_types=1);

$root = dirname(__DIR__);
require $root . '/bootstrap.php';

use App\Config;
use App\Repositories\BlogPostRepository;
use App\Services\SearchPingService;

Config::load($root);

/** @var array{slug:string,title:string,description:string,keywords:string,cover_image:string,content:string} $payload */
$payload = require $root . '/content/snow-roof-article.php';

$posts = new BlogPostRepository();
$existing = $posts->findBySlug($payload['slug']);

if ($existing) {
    $post = $posts->update(
        $existing->id,
        $payload['title'],
        $payload['slug'],
        $payload['description'],
        $payload['keywords'],
        $payload['content'],
        $existing->coverImage ?: $payload['cover_image'],
        $existing->videoPath,
        'published',
    );
    $action = 'updated';
} else {
    $post = $posts->create(
        $payload['title'],
        $payload['slug'],
        $payload['description'],
        $payload['keywords'],
        $payload['content'],
        $payload['cover_image'],
        null,
        'published',
    );
    $action = 'created';
}

if ($post === null) {
    fwrite(STDERR, "Не удалось сохранить статью\n");
    exit(1);
}

SearchPingService::submitUrls([
    'https://skyclin.ru/article/' . $payload['slug'],
    'https://skyclin.ru/blog',
    'https://skyclin.ru/sitemap.xml',
]);

echo $action . ' #' . $post->id . ' ' . $post->slug . PHP_EOL;
echo 'cover ' . $post->coverImage . PHP_EOL;
