# Install gRPC for PHP

gRPC is a modern, open-source, high-performance remote procedure call framework.
If you want to use PHP client libraries for gRPC-enabled APIs, you must install
gRPC for PHP. This tutorial explains how to install and enable gRPC.

## Objectives

* Install the gRPC extension for PHP.
* Enable the gRPC extension for PHP.

## Requirements

* PHP 8.2 or later
* [PIE][pie] (PHP Installer for Extensions, unless you build from source)
* [Composer](https://getcomposer.org/)

Note: On Windows, download and enable pre-compiled DLLs from [PECL][pecl-grpc].

[pie]: https://github.com/php/pie

## Installing PIE

Follow the [PIE usage guide][pie-usage] to install the `pie` PHAR or standalone
executable. On Linux and macOS, you can install `pie` into `/usr/local/bin/pie`
(requires the [GitHub CLI](https://cli.github.com/) to verify the attestation):

```sh
curl -fL --output /tmp/pie.phar \
  https://github.com/php/pie/releases/latest/download/pie.phar \
  && gh attestation verify --owner php /tmp/pie.phar \
  && sudo mv /tmp/pie.phar /usr/local/bin/pie \
  && sudo chmod +x /usr/local/bin/pie
```

When compiling extensions from source on Linux or macOS, ensure your system has
a C/C++ compiler, `autoconf`, `zlib` development headers, and `phpize` (for
example, `php-dev` on Ubuntu/Debian or `php-devel` on Fedora/RHEL).

### Windows

Windows does not require PIE for gRPC or Protobuf while pre-compiled DLLs are
distributed through [PECL][pecl-grpc].

[pie-usage]: https://github.com/php/pie/blob/main/docs/usage.md
[pecl-grpc]: https://pecl.php.net/package/grpc

## Installing the gRPC extension

### Using PIE

```sh
pie install grpc/grpc-php-ext
```

This installs the gRPC PHP extension into the standard PHP extension directory
and enables it in your `php.ini`. PIE may prompt for elevated privileges if
needed.

### Build from source

Follow these instructions to compile the gRPC core library and PHP extension
from source.

1. Clone the gRPC repository from GitHub.

        git clone https://github.com/grpc/grpc

2. Build and install the gRPC C core library.

    ```
    cd grpc
    git submodule update --init
    make
    sudo make install
    ```

    It can take a few minutes to download and execute the library.
    If you have git version 1.8.4 or greater, you can speed up
    the `git submodule update --init` command by adding the `--depth=1`
    flag.

3. Compile the gRPC PHP extension.
    ```
    cd src/php/ext/grpc
    phpize
    ./configure
    make
    sudo make install
    ```

#### Windows

Windows users can download the pre-compiled gRPC directly from the
[PECL website][pecl-grpc].

Read the [PHP documentation for installing extensions][php-win-ext] on Windows.

[php-win-ext]: https://www.php.net/manual/en/install.pecl.windows.php

### Enable the gRPC extension in php.ini

PIE enables the extension automatically during installation. If you built from
source or are installing manually on Windows, add the extension to your
`php.ini` file (you can find it by running `php --ini`).

#### Linux / macOS

```ini
extension=grpc.so
```

#### Windows

```ini
extension=php_grpc.dll
```

### Add gRPC as a Composer dependency

Use Composer to add the `grpc/grpc` package to your PHP project:

```sh
composer require "grpc/grpc:^1.38"
```

## Installing the protobuf runtime library

You can choose from two protobuf runtime libraries. The APIs they offer are
identical. The C implementation performs better than the PHP (native)
implementation, while the native implementation installs easier than the
C implementation.

### C implementation

For better performance with gRPC, enable the protobuf C-extension.

**Linux / macOS**

Install the `protobuf` extension using PIE:

```sh
pie install google/protobuf-ext
```

PIE enables the extension automatically. If you need to enable it manually, add
this line to your `php.ini` file:

```ini
extension=protobuf.so
```

**Windows**

Download the pre-compiled protobuf extension directly from the
[PECL website][pecl-protobuf], then add this line to your `php.ini` file:

```ini
extension=php_protobuf.dll
```

[pecl-protobuf]: https://pecl.php.net/package/protobuf

### PHP implementation

For easier installation, require the `google/protobuf` package by using
Composer.

```sh
composer require "google/protobuf:^3.17"
```

## What's next

Now that you've installed gRPC and the gRPC PHP extension, try out gRPC-enabled
APIs such as
[Google Cloud Spanner](https://cloud.google.com/php/docs/reference/cloud-spanner/latest).
