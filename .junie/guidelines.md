### Project Guidelines

#### Build/Configuration Instructions
- **PHP Version**: This project requires PHP 8.3.0 or higher.
- **Dependencies**: Use [Composer](https://getcomposer.org/) to manage dependencies.
    - Run `composer install` to install production dependencies.
    - Run `composer update` to update dependencies and ensure `require-dev` (like PHPUnit) are installed.
- **Extensions**: `ext-gd` is required.

#### Testing Information
- **Testing Framework**: [PHPUnit 11](https://phpunit.de/) is recommended for testing.
- **Configuration**:
    - To set up the testing environment, run:
      ```bash
      composer require --dev phpunit/phpunit:^11.0
      ```
    - Add the following to your `composer.json` to enable test autoloading:
      ```json
      "autoload-dev": {
          "psr-4": {
              "Dionysopoulos\\A6Booklet\\Tests\\": "tests/"
          }
      }
      ```
    - Run `composer dump-autoload` after modifying `composer.json`.
- **Running Tests**:
    - To run all tests, execute:
      ```bash
      ./vendor/bin/phpunit tests
      ```
- **Example Test**:
    - Create a file `tests/ConverterTest.php`:
      ```php
      <?php
      namespace Dionysopoulos\A6Booklet\Tests;
      use Dionysopoulos\A6Booklet\Converter;
      use PHPUnit\Framework\TestCase;

      class ConverterTest extends TestCase
      {
          public function testCreateBooklet()
          {
              $converter = new Converter();
              $this->assertInstanceOf(Converter::class, $converter);
          }
      }
      ```
- **Adding New Tests**:
    - Place new test files in the `tests/` directory.
    - Ensure test classes follow the PSR-4 autoloading standard under the `Dionysopoulos\A6Booklet\Tests` namespace.
    - Test files should end with `Test.php`.

#### Additional Development Information
- **Code Style**: 
    - The project follows PSR-4 for autoloading.
    - Use tabs for indentation in PHP files (as seen in `src/Converter.php`).
    - Use 4 spaces for indentation in `composer.json`.
- **Key Libraries**:
    - `setasign/fpdi`: Used for importing existing PDF documents.
    - `tecnickcom/tcpdf`: Used for generating new PDF documents.
    - `spipu/html2pdf`: Used for HTML to PDF conversion.
- **Structure**:
    - `src/`: Contains the source code.
    - `tests/`: Contains the test suite.
