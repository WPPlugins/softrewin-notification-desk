<?php

namespace SoftrewinNotificationDeskVendor\Http\Discovery\Strategy;

use SoftrewinNotificationDeskVendor\Psr\Http\Message\RequestFactoryInterface;
use SoftrewinNotificationDeskVendor\Psr\Http\Message\ResponseFactoryInterface;
use SoftrewinNotificationDeskVendor\Psr\Http\Message\ServerRequestFactoryInterface;
use SoftrewinNotificationDeskVendor\Psr\Http\Message\StreamFactoryInterface;
use SoftrewinNotificationDeskVendor\Psr\Http\Message\UploadedFileFactoryInterface;
use SoftrewinNotificationDeskVendor\Psr\Http\Message\UriFactoryInterface;
/**
 * @internal
 *
 * @author Tobias Nyholm <tobias.nyholm@gmail.com>
 *
 * Don't miss updating src/Composer/Plugin.php when adding a new supported class.
 */
final class CommonPsr17ClassesStrategy implements DiscoveryStrategy
{
    /**
     * @var array
     */
    private static $classes = [RequestFactoryInterface::class => ['SoftrewinNotificationDeskVendor\Phalcon\Http\Message\RequestFactory', 'SoftrewinNotificationDeskVendor\Nyholm\Psr7\Factory\Psr17Factory', 'SoftrewinNotificationDeskVendor\GuzzleHttp\Psr7\HttpFactory', 'SoftrewinNotificationDeskVendor\Http\Factory\Diactoros\RequestFactory', 'SoftrewinNotificationDeskVendor\Http\Factory\Guzzle\RequestFactory', 'SoftrewinNotificationDeskVendor\Http\Factory\Slim\RequestFactory', 'SoftrewinNotificationDeskVendor\Laminas\Diactoros\RequestFactory', 'SoftrewinNotificationDeskVendor\Slim\Psr7\Factory\RequestFactory', 'SoftrewinNotificationDeskVendor\HttpSoft\Message\RequestFactory'], ResponseFactoryInterface::class => ['SoftrewinNotificationDeskVendor\Phalcon\Http\Message\ResponseFactory', 'SoftrewinNotificationDeskVendor\Nyholm\Psr7\Factory\Psr17Factory', 'SoftrewinNotificationDeskVendor\GuzzleHttp\Psr7\HttpFactory', 'SoftrewinNotificationDeskVendor\Http\Factory\Diactoros\ResponseFactory', 'SoftrewinNotificationDeskVendor\Http\Factory\Guzzle\ResponseFactory', 'SoftrewinNotificationDeskVendor\Http\Factory\Slim\ResponseFactory', 'SoftrewinNotificationDeskVendor\Laminas\Diactoros\ResponseFactory', 'SoftrewinNotificationDeskVendor\Slim\Psr7\Factory\ResponseFactory', 'SoftrewinNotificationDeskVendor\HttpSoft\Message\ResponseFactory'], ServerRequestFactoryInterface::class => ['SoftrewinNotificationDeskVendor\Phalcon\Http\Message\ServerRequestFactory', 'SoftrewinNotificationDeskVendor\Nyholm\Psr7\Factory\Psr17Factory', 'SoftrewinNotificationDeskVendor\GuzzleHttp\Psr7\HttpFactory', 'SoftrewinNotificationDeskVendor\Http\Factory\Diactoros\ServerRequestFactory', 'SoftrewinNotificationDeskVendor\Http\Factory\Guzzle\ServerRequestFactory', 'SoftrewinNotificationDeskVendor\Http\Factory\Slim\ServerRequestFactory', 'SoftrewinNotificationDeskVendor\Laminas\Diactoros\ServerRequestFactory', 'SoftrewinNotificationDeskVendor\Slim\Psr7\Factory\ServerRequestFactory', 'SoftrewinNotificationDeskVendor\HttpSoft\Message\ServerRequestFactory'], StreamFactoryInterface::class => ['SoftrewinNotificationDeskVendor\Phalcon\Http\Message\StreamFactory', 'SoftrewinNotificationDeskVendor\Nyholm\Psr7\Factory\Psr17Factory', 'SoftrewinNotificationDeskVendor\GuzzleHttp\Psr7\HttpFactory', 'SoftrewinNotificationDeskVendor\Http\Factory\Diactoros\StreamFactory', 'SoftrewinNotificationDeskVendor\Http\Factory\Guzzle\StreamFactory', 'SoftrewinNotificationDeskVendor\Http\Factory\Slim\StreamFactory', 'SoftrewinNotificationDeskVendor\Laminas\Diactoros\StreamFactory', 'SoftrewinNotificationDeskVendor\Slim\Psr7\Factory\StreamFactory', 'SoftrewinNotificationDeskVendor\HttpSoft\Message\StreamFactory'], UploadedFileFactoryInterface::class => ['SoftrewinNotificationDeskVendor\Phalcon\Http\Message\UploadedFileFactory', 'SoftrewinNotificationDeskVendor\Nyholm\Psr7\Factory\Psr17Factory', 'SoftrewinNotificationDeskVendor\GuzzleHttp\Psr7\HttpFactory', 'SoftrewinNotificationDeskVendor\Http\Factory\Diactoros\UploadedFileFactory', 'SoftrewinNotificationDeskVendor\Http\Factory\Guzzle\UploadedFileFactory', 'SoftrewinNotificationDeskVendor\Http\Factory\Slim\UploadedFileFactory', 'SoftrewinNotificationDeskVendor\Laminas\Diactoros\UploadedFileFactory', 'SoftrewinNotificationDeskVendor\Slim\Psr7\Factory\UploadedFileFactory', 'SoftrewinNotificationDeskVendor\HttpSoft\Message\UploadedFileFactory'], UriFactoryInterface::class => ['SoftrewinNotificationDeskVendor\Phalcon\Http\Message\UriFactory', 'SoftrewinNotificationDeskVendor\Nyholm\Psr7\Factory\Psr17Factory', 'SoftrewinNotificationDeskVendor\GuzzleHttp\Psr7\HttpFactory', 'SoftrewinNotificationDeskVendor\Http\Factory\Diactoros\UriFactory', 'SoftrewinNotificationDeskVendor\Http\Factory\Guzzle\UriFactory', 'SoftrewinNotificationDeskVendor\Http\Factory\Slim\UriFactory', 'SoftrewinNotificationDeskVendor\Laminas\Diactoros\UriFactory', 'SoftrewinNotificationDeskVendor\Slim\Psr7\Factory\UriFactory', 'SoftrewinNotificationDeskVendor\HttpSoft\Message\UriFactory']];
    public static function getCandidates($type)
    {
        $candidates = [];
        if (isset(self::$classes[$type])) {
            foreach (self::$classes[$type] as $class) {
                $candidates[] = ['class' => $class, 'condition' => [$class]];
            }
        }
        return $candidates;
    }
}
