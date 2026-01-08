# A6 Booklet Converter

A PHP tool to convert a PDF of A6 pages into a set of A4 pages suitable for printing, cutting, and binding into a booklet.

## Overview

This tool takes an input PDF consisting of A6-sized pages and rearranges them onto A4 pages in landscape orientation. The arrangement ensures that when printed double-sided, cut, and folded, the pages will be in the correct order for a booklet.

The booklet is automatically padded to a multiple of 8 pages to ensure a complete layout.

## Requirements

- **PHP**: 8.3.0 or higher.
- **Extensions**: `ext-gd` is required.

## Installation

1. Clone the repository.
2. Install dependencies:
   ```bash
   composer install
   ```

## Usage

You can run the converter using the provided CLI script:

```bash
php bin/a6booklet input.pdf [output.pdf]
```

### Arguments

- `input`: The path to the input PDF file containing A6 pages.
- `output` (optional): The path to the output PDF file. If omitted, `_A4_booklet.pdf` will be appended to the input filename.

### Example

```bash
php bin/a6booklet my_document.pdf
```
This will create `my_document_A4_booklet.pdf`.

## Development

### Setup

To set up the development environment:

```bash
composer install
composer require --dev phpunit/phpunit:^11.0
```

### Running Tests

The project uses PHPUnit 11 for testing.

```bash
./vendor/bin/phpunit tests
```

### Building a PHAR

The project includes `humbug/box` for building a PHAR archive.

```bash
./vendor/bin/box compile
```

## Project Structure

- `bin/`: Contains the executable CLI script `a6booklet`.
- `src/`: Contains the core logic in the `Converter` class.
- `tests/`: Contains PHPUnit tests.
- `vendor/`: Composer dependencies.

## License

This project is licensed under the **GNU General Public License version 3, or later (GPL-3.0+)**. See the `composer.json` file for more details.

## Authors

- **Nicholas K. Dionysopoulos** - [dionysopoulos.me](https://www.dionysopoulos.me)
