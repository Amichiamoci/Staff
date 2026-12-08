<?php
namespace Amichiamoci\Utils;
class Link
{
    public static function InstallationPath(): string
    {
        $root = rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/');
        $installation = dirname(__DIR__);
        if ($root === '' || $root === $installation) {
            return '';
        }
        if (!str_starts_with($installation, $root . '/')) {
            throw new \RuntimeException('Installation is outside the document root.');
        }
        return substr($installation, strlen($root));
    }

    public static function AssetVersion(): string
    {
        static $version = rawurlencode(json_decode(
            file_get_contents(dirname(__DIR__) . '/composer.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        )['version']);
        return $version;
    }

    public static function Geo(string|float|null $lat, string|float|null $lon): string
    {
        if (!isset($lat) || !isset($lon))
            return "";

        //$link = "geo:0,0?q=$lat,$lon";
        return "geo:$lat,$lon";
    }
    public static function Address2Maps(?string $addr): string
    {
        if (!isset($addr))
            return "";

        return "https://www.google.com/maps/place/" . str_replace(search: " ", replace: "+", subject: $addr);
    }

    public static function Number2WhatsApp(string|int|null $number): string
    {
        if (!isset($number))
            return "";
        $number = (string)$number;
        if (str_starts_with(haystack: $number, needle: "+39")) {
            $number = substr(string: $number, offset: 3);
        }
        return "https://wa.me/$number";
    }
}